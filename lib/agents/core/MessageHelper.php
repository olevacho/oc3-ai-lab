<?php

/**
 * Message helper that stores task chat history in the existing oc3ailab_debug_log table.

 */
class Oc3ailab_MessageHelper {

    /**
     * Cache of detected columns per blog/table.
     *
     * @var array<string, array<string, bool>>
     */
    
    private static $columns_cache = array();

    /**
     * Return the debug log table name for the current site.
     *
     * @return string
     */
    private static function table_name(): string {
        global $wpdb;
        return $wpdb->prefix . 'oc3ailab_debug_log';
    }

    /**
     * Whether the current execution context is allowed to read/write messages.
     * - Allows cron/background (no logged-in user).
     * - Allows admins with manage_options in wp-admin.
     *
     * @return bool
     */
    private static function can_access(): bool {
        if (defined('DOING_CRON') && DOING_CRON) {
            return true;
        }
        if (defined('WP_CLI') && WP_CLI) {
            return true;
        }
        if (is_admin() && function_exists('current_user_can') && current_user_can('manage_options')) {
            return true;
        }

        return false;
    }

    /**
     * Detect whether a column exists (cached).
     *
     * @param string $column Column name.
     * @return bool
     */
    private static function has_column(string $column): bool {
        global $wpdb;

        $table = self::table_name();
        $cache_key = $wpdb->blogid . ':' . $table;

        if (!isset(self::$columns_cache[$cache_key])) {
            self::$columns_cache[$cache_key] = array();
        }

        if (array_key_exists($column, self::$columns_cache[$cache_key])) {
            return (bool) self::$columns_cache[$cache_key][$column];
        }

        // SHOW COLUMNS cannot be parameterized for identifiers; column name is a hardcoded known string.
        $sql = "SHOW COLUMNS FROM `{$table}` LIKE %s";
        $row = $wpdb->get_row($wpdb->prepare($sql, $column), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepare used; identifier part is table name.

        self::$columns_cache[$cache_key][$column] = !empty($row);

        return (bool) self::$columns_cache[$cache_key][$column];
    }

    /**
     * Build a compact metadata string to store in legacy fields when new columns are missing.
     *
     * @param string      $role
     * @param string|null $tool_call_id
     * @return string
     */
    private static function build_legacy_meta(string $role, ?string $tool_call_id): string {
        $parts = array();
        $parts[] = 'role=' . $role;

        if (!empty($tool_call_id)) {
            $parts[] = 'tool_call_id=' . $tool_call_id;
        }

        return implode(';', $parts);
    }

    /**
     * Extract a value from a legacy meta string, e.g. "role=user;tool_call_id=abc".
     *
     * @param string $meta
     * @param string $key
     * @return string|null
     */
    private static function extract_legacy_meta_value(string $meta, string $key): ?string {
        if ('' === $meta) {
            return null;
        }

        // Very simple parser; safe and sufficient.
        $needle = $key . '=';
        $pos = strpos($meta, $needle);
        if (false === $pos) {
            return null;
        }

        $start = $pos + strlen($needle);
        $end = strpos($meta, ';', $start);
        if (false === $end) {
            $end = strlen($meta);
        }

        $value = substr($meta, $start, $end - $start);
        $value = trim((string) $value);

        return ('' === $value) ? null : $value;
    }

    /**
     * Get current user id if available, else 0 (cron/background).
     *
     * @return int
     */
    private static function current_user_id_safe(): int {
        if (function_exists('get_current_user_id')) {
            $uid = (int) get_current_user_id();
            return $uid > 0 ? $uid : 0;
        }
        return 0;
    }

    /**
     * Store a message into oc3ailab_debug_log (typeof_message=2).
     *
     * Backward compatibility behavior:
     * - If task_id column missing: store task id into event_id (varchar) so we can still query.
     * - If role column missing: store role into comments as "role=...".
     * - If tool_call_id column missing: store it into comments as "tool_call_id=...".
     * - If created_at column missing: fill legacy created varchar.
     *
     * @param int         $task_id
     * @param string      $role         'user'|'assistant'|'tool'
     * @param string      $content      Stored in messages LONGTEXT
     * @param string|null $tool_call_id Optional tool call id (OpenAI)
     * @return int Inserted row ID (0 on failure or access denied)
     */
    public static function append_message(int $task_id, string $role, string $content, ?string $tool_call_id = null): int {
        global $wpdb;

        if (!self::can_access()) {
            return 0;
        }

        $table = self::table_name();
        $now = current_time('mysql'); // WordPress-local time.

        $data = array(
            'id_user' => self::current_user_id_safe(),
            'typeof_message' => 2,
            'messages' => $content,
            'sourcetable' => 'oc3ailab_tasks',
            'created' => $now, // legacy varchar; always fill.
            'updated' => $now, // legacy varchar; always fill.
        );

        $formats = array(
            '%d', // id_user
            '%d', // typeof_message
            '%s', // messages
            '%s', // sourcetable
            '%s', // created
            '%s', // updated
        );

        // Prefer new task_id column; else fall back to event_id for queryability.
        if (self::has_column('task_id')) {
            $data['task_id'] = (int) $task_id;
            $formats[] = '%d';
        } elseif (self::has_column('event_id')) {
            $data['event_id'] = (string) $task_id;
            $formats[] = '%s';
        }

        // Prefer new role column; else store in legacy comments.
        $legacy_meta = self::build_legacy_meta($role, $tool_call_id);

        if (self::has_column('role')) {
            $data['role'] = $role;
            $formats[] = '%s';
        } elseif (self::has_column('comments') && '' !== $legacy_meta) {
            // Do not overwrite existing comments; keep it short and deterministic.
            $data['comments'] = $legacy_meta;
            $formats[] = '%s';
        }

        // Prefer tool_call_id column; else ensure it is in comments.
        if (!empty($tool_call_id)) {
            if (self::has_column('tool_call_id')) {
                $data['tool_call_id'] = $tool_call_id;
                $formats[] = '%s';
            } elseif (self::has_column('comments')) {
                // If we already set comments above, do nothing; else set it now.
                if (empty($data['comments'])) {
                    $data['comments'] = $legacy_meta;
                    $formats[] = '%s';
                }
            }
        }

        // Prefer created_at datetime column if present (no default; filled here).
        if (self::has_column('created_at')) {
            $data['created_at'] = $now;
            $formats[] = '%s';
        }

        $inserted = $wpdb->insert($table, $data, $formats);
        if (false === $inserted) {
            return 0;
        }

        return (int) $wpdb->insert_id;
    }

    
    public static function upsert_user_payload(int $task_id, array $payload, string $run_id = ''): int {
	global $wpdb;

	$table = $wpdb->prefix . 'oc3ailab_debug_log';
	$now   = current_time('mysql');

	$payload_json = wp_json_encode($payload, JSON_UNESCAPED_SLASHES);

	// Stable marker values
	$marker_context = wp_json_encode(array('kind' => 'input_payload'), JSON_UNESCAPED_SLASHES);
	$marker_comment = 'kind=input_payload';

	// --- Build base WHERE (task scope + role=user + typeof=2) ---

        $existing_id = self::find_existing_payload_row_id($task_id, $run_id);




	// --- Update if found ---
	if ($existing_id > 0) {
		$update = array(
			'messages' => $payload_json,
			'updated'  => $now,
		);
		$uf = array('%s', '%s');

		if (self::has_column('context')) {
			$update['context'] = $marker_context;
			$uf[] = '%s';
		} elseif (self::has_column('comments')) {
			$update['comments'] = $marker_comment;
			$uf[] = '%s';
		}

		if (self::has_column('created_at')) {
			$update['created_at'] = $now;
			$uf[] = '%s';
		}

		$wpdb->update($table, $update, array('id' => $existing_id), $uf, array('%d'));
		return $existing_id;
	}

	// --- Insert new row ---
	$data = array(
		'id_user'        => (int) get_current_user_id(),
		'typeof_message' => 2,
		'role'           => 'user',
		'messages'       => $payload_json,
		'sourcetable'    => 'oc3ailab_tasks',
		'created'        => $now,
		'updated'        => $now,
	);

	$formats = array('%d','%d','%s','%s','%s','%s','%s');

	if (self::has_column('task_id')) {
		$data['task_id'] = $task_id;
		$formats[] = '%d';
	} elseif (self::has_column('event_id')) {
		$data['event_id'] = (string) $task_id;
		$formats[] = '%s';
	}

	if ($run_id !== '' && self::has_column('run_id')) {
		$data['run_id'] = $run_id;
		$formats[] = '%s';
	}

	if (self::has_column('context')) {
		$data['context'] = $marker_context;
		$formats[] = '%s';
	} elseif (self::has_column('comments')) {
		$data['comments'] = $marker_comment;
		$formats[] = '%s';
	}

	if (self::has_column('created_at')) {
		$data['created_at'] = $now;
		$formats[] = '%s';
	}

	$ok = $wpdb->insert($table, $data, $formats);
	return $ok ? (int) $wpdb->insert_id : 0;
}



private static function find_existing_payload_row_id( int $task_id, string $run_id = '' ): int {
    global $wpdb;

    $table = $wpdb->prefix . 'oc3ailab_debug_log';

    $has_run_id   = ( $run_id !== '' && self::has_column( 'run_id' ) );
    $has_context  = self::has_column( 'context' );
    $has_comments = self::has_column( 'comments' );

    $marker_context = wp_json_encode( [ 'kind' => 'input_payload' ], JSON_UNESCAPED_SLASHES );
    $marker_comment = 'kind=input_payload';

    // Base fixed conditions (structure is fixed; values via placeholders).
    $base_where = ' WHERE task_id = %d AND typeof_message = %d AND role = %s';
    $base_args  = [ (int) $task_id, 2, 'user' ];

    // 1) Try marked row first.
    if ( $has_context ) {

        if ( $has_run_id ) {
            $sql  = 'SELECT id FROM ' . $table;
            $sql .= $base_where . ' AND run_id = %s AND context = %s';
            $sql .= ' ORDER BY id DESC LIMIT 1';

            $args = array_merge( $base_args, [ $run_id, $marker_context ] );

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared with placeholders; table name is internal.
            return (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$args ) );
        }

        $sql  = 'SELECT id FROM ' . $table;
        $sql .= $base_where . ' AND context = %s';
        $sql .= ' ORDER BY id DESC LIMIT 1';

        $args = array_merge( $base_args, [ $marker_context ] );

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared with placeholders; table name is internal.
        $found = (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$args ) );

        if ( $found > 0 ) {
            return $found;
        }

    } elseif ( $has_comments ) {

        if ( $has_run_id ) {
            $sql  = 'SELECT id FROM ' . $table;
            $sql .= $base_where . ' AND run_id = %s AND comments = %s';
            $sql .= ' ORDER BY id DESC LIMIT 1';

            $args = array_merge( $base_args, [ $run_id, $marker_comment ] );

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared with placeholders; table name is internal.
            $found = (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$args ) );

            if ( $found > 0 ) {
                return $found;
            }
        } else {
            $sql  = 'SELECT id FROM ' . $table;
            $sql .= $base_where . ' AND comments = %s';
            $sql .= ' ORDER BY id DESC LIMIT 1';

            $args = array_merge( $base_args, [ $marker_comment ] );

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared with placeholders; table name is internal.
            $found = (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$args ) );

            if ( $found > 0 ) {
                return $found;
            }
        }
    }

    // 2) Fallback: latest user row for this task.
    if ( $has_run_id ) {
        $sql  = 'SELECT id FROM ' . $table;
        $sql .= $base_where . ' AND run_id = %s';
        $sql .= ' ORDER BY id DESC LIMIT 1';

        $args = array_merge( $base_args, [ $run_id ] );

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared with placeholders; table name is internal.
        return (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$args ) );
    }

    $sql  = 'SELECT id FROM ' . $table;
    $sql .= $base_where;
    $sql .= ' ORDER BY id DESC LIMIT 1';

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared with placeholders; table name is internal.
    return (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$base_args ) );
}



    /**
     * Retrieve messages formatted for OpenAI chat/tool calling.
     *
     * Query rule:
     * - WHERE task_id=%d AND typeof_message=2 ORDER BY id ASC
     * Backward compat:
     * - If task_id missing: uses event_id=%s (task_id as string) if available.
     * - If role/tool_call_id missing: parse from comments.
     *
     * @param int $task_id
     * @return array<int, array<string, mixed>>
     */
    public static function get_message_history(int $task_id): array {
        global $wpdb;

        if (!self::can_access()) {
            return array();
        }

        $table = self::table_name();

        $where_sql = 'WHERE typeof_message = 2';
        $args = array();

        if (self::has_column('task_id')) {
            $where_sql .= ' AND task_id = %d';
            $args[] = (int) $task_id;
        } elseif (self::has_column('event_id')) {
            $where_sql .= ' AND event_id = %s';
            $args[] = (string) $task_id;
        } else {
            // No way to reliably scope to one task.
            return array();
        }

        // Select only what we need; role/tool_call_id may be absent.
        $select_cols = array('id', 'messages', 'comments', 'created');

        if (self::has_column('role')) {
            $select_cols[] = 'role';
        }
        if (self::has_column('tool_call_id')) {
            $select_cols[] = 'tool_call_id';
        }
        if (self::has_column('created_at')) {
            $select_cols[] = 'created_at';
        }

        $select_sql = implode(', ', array_map('sanitize_key', $select_cols)); // column names are fixed known strings.
        $sql = "SELECT {$select_sql} FROM {$table} {$where_sql} ORDER BY id ASC";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $select_sql contains only fixed known column names; values are prepared.
        $rows = $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);

        $messages = array();

        foreach ($rows as $row) {
            $content = isset($row['messages']) ? (string) $row['messages'] : '';
            $comments = isset($row['comments']) ? (string) $row['comments'] : '';

            $role = '';
            if (isset($row['role'])) {
                $role = (string) $row['role'];
            } else {
                $role = (string) self::extract_legacy_meta_value($comments, 'role');
            }

            $tool_call_id = null;
            if (isset($row['tool_call_id'])) {
                $tool_call_id = $row['tool_call_id'] !== '' ? (string) $row['tool_call_id'] : null;
            } else {
                $tool_call_id = self::extract_legacy_meta_value($comments, 'tool_call_id');
            }

            $role = strtolower(trim($role));

            // Normalize unknown role.
            if (!in_array($role, array('user', 'assistant', 'tool'), true)) {
                $role = 'user';
            }

            /**
             * NOTE on OpenAI tool calling:
             * - For modern tool-calling, assistant messages that *request* tool calls usually include "tool_calls".
             * -  legacy code used "function_call" with tool_call_id as "name".
             *   to avoid breaking existing runtime expectations.
             */
            if ('assistant' === $role && !empty($tool_call_id)) {
                $messages[] = array(
                    'role' => 'assistant',
                    'function_call' => array(
                        'name' => $tool_call_id,
                        'arguments' => $content,
                    ),
                );
            } elseif ('tool' === $role) {
                $messages[] = array(
                    'role' => 'tool',
                    'tool_call_id' => $tool_call_id,
                    'content' => $content,
                );
            } else {
                $messages[] = array(
                    'role' => $role,
                    'content' => $content,
                );
            }
        }

        return $messages;
    }

    /**
     * Reads user messages (role=user) and returns the first valid JSON object/array found.
     *
     * Backward compat:
     * - If role column missing, parse from comments.
     *
     * @param int $task_id
     * @return array
     */
    public static function get_input_args_from_messages(int $task_id): array {
        global $wpdb;

        if (!self::can_access()) {
            return array();
        }

        $table = self::table_name();

        $where_sql = 'WHERE typeof_message = 2';
        $args = array();

        if (self::has_column('task_id')) {
            $where_sql .= ' AND task_id = %d';
            $args[] = (int) $task_id;
        } elseif (self::has_column('event_id')) {
            $where_sql .= ' AND event_id = %s';
            $args[] = (string) $task_id;
        } else {
            return array();
        }

        $select_cols = array('messages', 'comments');
        if (self::has_column('role')) {
            $select_cols[] = 'role';
        }

        $select_sql = implode(', ', array_map('sanitize_key', $select_cols));
        $sql = "SELECT {$select_sql} FROM {$table} {$where_sql} ORDER BY id ASC";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed known column names; values prepared.
        $rows = $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);

        foreach ($rows as $row) {
            $comments = isset($row['comments']) ? (string) $row['comments'] : '';

            $role = '';
            if (isset($row['role'])) {
                $role = (string) $row['role'];
            } else {
                $role = (string) self::extract_legacy_meta_value($comments, 'role');
            }

            $role = strtolower(trim($role));
            if ('user' !== $role) {
                continue;
            }

            $content = isset($row['messages']) ? trim((string) $row['messages']) : '';
            if ('' === $content) {
                continue;
            }

            $decoded = json_decode($content, true);
            if (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) {
                return $decoded;
            }
        }

        return array();
    }

    /**
     * Checks if a message exists for a given (task_id, role, tool_call_id) under typeof_message=2.
     *
     * Backward compat:
     * - If tool_call_id column missing, searches in comments for "tool_call_id=...".
     * - If role column missing, searches in comments for "role=...".
     * - If task_id column missing, uses event_id=%s (task_id as string).
     *
     * @param int         $task_id
     * @param string      $role
     * @param string|null $tool_call_id
     * @return bool
     */
    public static function message_exists(int $task_id, string $role, ?string $tool_call_id): bool {
        global $wpdb;

        if (!self::can_access()) {
            return false;
        }

        if (empty($tool_call_id)) {
            return false;
        }

        $table = self::table_name();

        $where_sql = 'WHERE typeof_message = 2';
        $args = array();

        if (self::has_column('task_id')) {
            $where_sql .= ' AND task_id = %d';
            $args[] = (int) $task_id;
        } elseif (self::has_column('event_id')) {
            $where_sql .= ' AND event_id = %s';
            $args[] = (string) $task_id;
        } else {
            return false;
        }

        // Role filter.
        if (self::has_column('role')) {
            $where_sql .= ' AND role = %s';
            $args[] = $role;
        } elseif (self::has_column('comments')) {
            $where_sql .= ' AND comments LIKE %s';
            $args[] = '%' . $wpdb->esc_like('role=' . $role) . '%';
        }

        // Tool call filter.
        if (self::has_column('tool_call_id')) {
            $where_sql .= ' AND tool_call_id = %s';
            $args[] = $tool_call_id;
        } elseif (self::has_column('comments')) {
            $where_sql .= ' AND comments LIKE %s';
            $args[] = '%' . $wpdb->esc_like('tool_call_id=' . $tool_call_id) . '%';
        } else {
            // Nowhere to check tool_call_id.
            return false;
        }

        $sql = "SELECT COUNT(*) FROM {$table} {$where_sql}";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- values prepared; table is identifier.
        $count = (int) $wpdb->get_var($wpdb->prepare($sql, $args));

        return $count > 0;
    }

    public static function get_latest_input_args(int $task_id): array {
        global $wpdb;

        $table = self::table_name();

        $where_sql = 'WHERE typeof_message = 2';
        $args = array();

        // task_id or fallback to event_id
        if (self::has_column('task_id')) {
            $where_sql .= ' AND task_id = %d';
            $args[] = $task_id;
        } elseif (self::has_column('event_id')) {
            $where_sql .= ' AND event_id = %s';
            $args[] = (string) $task_id;
        } else {
            return array();
        }

        // role=user if available, else fallback to comments meta
        if (self::has_column('role')) {
            $where_sql .= ' AND role = %s';
            $args[] = 'user';
        } elseif (self::has_column('comments')) {
            $where_sql .= ' AND comments LIKE %s';
            $args[] = '%' . $wpdb->esc_like('role=user') . '%';
        } else {
            // Cannot reliably filter to user role.
            return array();
        }

        // Only need messages column.
        $sql = "SELECT messages FROM {$table} {$where_sql} ORDER BY id DESC LIMIT 20";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- values prepared; table is identifier.
        $rows = $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);

        foreach ($rows as $row) {
            $content = isset($row['messages']) ? trim((string) $row['messages']) : '';
            if ($content === '') {
                continue;
            }

            $decoded = json_decode($content, true);
            if (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) {
                return $decoded;
            }
        }

        return array();
    }

    /**
     * Get latest user input payload for a task.
     *
     * Intended for restoring agent UI state (forms),
     * not for building LLM message history.
     *
     * @param int $task_id
     * @return array<string,mixed>
     */
    public static function get_latest_user_payload(int $task_id): array {
        global $wpdb;

        $table = $wpdb->prefix . 'oc3ailab_debug_log';

        $where = 'WHERE typeof_message = 2';
        $args = array();

        // Task scope
        if (self::has_column('task_id')) {
            $where .= ' AND task_id = %d';
            $args[] = $task_id;
        } elseif (self::has_column('event_id')) {
            $where .= ' AND event_id = %s';
            $args[] = (string) $task_id;
        } else {
            return array();
        }

        // User messages only
        if (self::has_column('role')) {
            $where .= ' AND role = %s';
            $args[] = 'user';
        } elseif (self::has_column('comments')) {
            $where .= ' AND comments LIKE %s';
            $args[] = '%' . $wpdb->esc_like('role=user') . '%';
        } else {
            return array();
        }

        $sql = "
		SELECT messages
		FROM {$table}
		{$where}
		ORDER BY id DESC
		LIMIT 10
	";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $rows = $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);

        foreach ($rows as $row) {
            $raw = trim((string) ($row['messages'] ?? ''));

            if ($raw === '') {
                continue;
            }

            $decoded = json_decode($raw, true);
            if (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) {
                return $decoded;
            }
        }

        return array();
    }
}

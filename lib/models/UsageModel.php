<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_UsageModel')) {

    class OC3AiLab_UsageModel {

         /**
     * Search & paginate usage rows.
     *
     * @param string $search           Free text (optional). Matches: model, user display_name, chatbot hash, id_resource, details.
     * @param int    $page             1-based page index.
     * @param int    $records_per_page Items per page.
     * @return array { rows: array<array>, total_items: int, page: int, per_page: int }
     */
    public function searchUsageRecords($search = '', $page = 1, $records_per_page = 20) {
        global $wpdb;



        $page           = max(1, (int) $page);
        $per_page       = max(5, min(200, (int) $records_per_page));
        $offset         = ($page - 1) * $per_page;

        // --- WHERE (optional search) ---
        $where_sql = '1=1';
        $where_args = [];

        if (is_string($search) && $search !== '') {
            // Use one placeholder repeated; wrap in %term%
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where_sql .= " AND (
                u.model LIKE %s
                OR usr.display_name LIKE %s
                OR cb.hash_code LIKE %s
                OR CAST(u.id_resource AS CHAR) LIKE %s
                OR u.details LIKE %s
            )";
            // order of args must match placeholders
            $where_args = array_fill(0, 5, $like);
        }

        // --- Totals (COUNT) ---

        if ( ! empty( $where_args ) ) {
            $total_items = (int) $wpdb->get_var( /* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM {$wpdb->prefix}oc3ailab_usage u
                LEFT JOIN {$wpdb->users} usr ON usr.ID = u.id_user
                LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots cb
                    ON cb.id = u.id_resource
                   AND u.type_of_resource = 1
                WHERE {$where_sql}
                ",
                $where_args
            ) );
        }else{
            
            $total_items = (int) $wpdb->get_var( /* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM {$wpdb->prefix}oc3ailab_usage u
                LEFT JOIN {$wpdb->users} usr ON usr.ID = u.id_user
                LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots cb
                    ON cb.id = u.id_resource
                   AND u.type_of_resource = 1
                WHERE 1 = %d
                ",[1]
            ) );
        }

        // --- Data query ---
       // Build the SQL with placeholders, then PREPARE at assignment-time.

	// WHERE args first, then LIMIT/OFFSET
	$prepared_args = array_merge( $where_args, [ (int) $per_page, (int) $offset ] );

	// Prepare at assignment (this satisfies WordPress.DB.PreparedSQL.NotPrepared)
	//$sql = $wpdb->prepare( $query, $prepared_args );

	// Execute
	$rows =  $wpdb->get_results( $wpdb->prepare(  /* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
	"
		    SELECT
			u.id,
			u.type_of_resource,

			u.id_resource,
			u.id_user,
			u.model,
			u.date_updated,
			u.time_updated,
			u.input_tokens,
			u.output_tokens,
			(COALESCE(u.input_tokens,0) + COALESCE(u.output_tokens,0)) AS total_tokens,
			u.details,
			usr.display_name   AS user_display_name,
			cb.hash_code       AS chatbot_hash,
			cb.bot_options     AS chatbot_options
		    FROM {$wpdb->prefix}oc3ailab_usage u
		    LEFT JOIN {$wpdb->users} usr ON usr.ID = u.id_user
		    LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots cb
			ON cb.id = u.id_resource
		       AND u.type_of_resource = 1
		    WHERE {$where_sql}
		    ORDER BY u.date_updated DESC, u.time_updated DESC, u.id DESC
		    LIMIT %d OFFSET %d
		", $prepared_args ), ARRAY_A );


        // --- Enrich rows (labels + formatted date) ---
        foreach ($rows as &$r) {
            // format date/time (date + seconds → HH:MM:SS)
            $sec = isset($r['time_updated']) ? (int) $r['time_updated'] : 0;
            $hh  = str_pad((string) floor($sec / 3600), 2, '0', STR_PAD_LEFT);
            $mm  = str_pad((string) floor(($sec % 3600) / 60), 2, '0', STR_PAD_LEFT);
            $ss  = str_pad((string) ($sec % 60), 2, '0', STR_PAD_LEFT);
            $r['_date_time'] = trim( (isset($r['date_updated']) ? $r['date_updated'] : '') . ' ' . "$hh:$mm:$ss" );

            // chatbot_name from JSON
            $chatbot_name = '';
            if (!empty($r['chatbot_options'])) {
                $decoded = json_decode($r['chatbot_options'], true);
                if (is_array($decoded) && isset($decoded['chatbot_name'])) {
                    $chatbot_name = (string) $decoded['chatbot_name'];
                }
            }

            // Resource label: "ID {id_resource} — {hash_code} — {chatbot_name}" (skip empty parts)
            $parts = [];
            $parts[] = 'ID ' . (string) $r['id_resource'];
            if (!empty($r['chatbot_hash']))  { $parts[] = (string) $r['chatbot_hash']; }
            if ($chatbot_name !== '')        { $parts[] = $chatbot_name; }
            $r['_resource_label'] = implode(' — ', $parts);

            // User label: "Display Name (ID N)"
            $user_bits = [];
            if (!empty($r['user_display_name'])) { $user_bits[] = $r['user_display_name']; }
            $user_bits[] = '(ID ' . (string) $r['id_user'] . ')';
            $r['_user_label'] = implode(' ', $user_bits);
        }
        unset($r);

        return [
            'rows'        => $rows,
            'total_items' => $total_items,
            'page'        => $page,
            'per_page'    => $per_page,
        ];
    }


    }

}

<?php
if (!defined('ABSPATH')) { exit; }

class Oc3ailab_AgentDebugLog {

    const TYPE_CRON = 3;

    public static function is_enabled(): bool {
        // default OFF
        return (bool) get_option('oc3ailab_agent_cron_debug', 1) && false;
    }

    public static function cron(
        string $message,
        int $task_id = 0,
        array $context = [],
        string $run_id = '',
        string $event_id = ''
    ): void {

        if (!self::is_enabled()) {
            return; // ✅ totally off
        }

        global $wpdb;

        $table = $wpdb->prefix . 'oc3ailab_debug_log';

        $row = [
            'id_user'        => 0,
            'typeof_message' => self::TYPE_CRON,
            'id_actor'       => 0,
            'messages'       => $message,
            'sourcetable'    => 'oc3ailab_tasks',
            'ipaddress'      => '',
            'event_id'       => $event_id ?: sanitize_text_field($message),
            'comments'       => '',
            'created'        => '',
            'updated'        => '',
            'selected'       => 0,
            'task_id'        => (int) $task_id,
            'run_id'         => (string) $run_id,
            'role'           => 'system',
            'provider'       => '',
            'context'        => !empty($context) ? wp_json_encode($context) : null,
            'tool_call_id'   => null,
            'tool_name'      => null,
            'created_at'     => current_time('mysql'),
        ];

        $wpdb->insert($table, $row);
    }
}


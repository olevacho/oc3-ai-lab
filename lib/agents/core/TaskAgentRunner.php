<?php


class Oc3ailab_TaskAgentRunner {
    
    public static $last_time_to_fail = 30;
    

    public static function get_agent_instance($task_row) {
        $oc3ailab_registered_agents = Oc3ailab_AgentSubsystem::$registered_agents;

        $class = $task_row->agent_class;
        $task_id = $task_row->id;

        if (isset($oc3ailab_registered_agents[$class])) {
            require_once $oc3ailab_registered_agents[$class];
        } else {
            $file_path = plugin_dir_path(__FILE__) . $class . '.php';
            if (file_exists($file_path)) {
                require_once $file_path;
            }
        }

        if (!class_exists($class)) {
            //error_log("[OC3AILAB] Agent class $class not found. Registered agents: " . implode(', ', array_keys($oc3ailab_registered_agents)));
            return null;
        }

        return new $class($task_id);
    }

    public static function run_task_step($agent, $task_row) {
        try {
            $agent->execute();
        } catch (Throwable $e) {
            self::mark_failed($task_row->id, $e->getMessage());
        }
    }

    public static function run_pending_tasks($limit = 5) {
        
        global $wpdb;

        // Step 0: Mark long-stuck tasks as failed
        $minutes = (int) self::$last_time_to_fail;

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query uses placeholders and is prepared; table name is internal.
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->prefix}oc3ailab_tasks
                 SET status = %s, progress = %s, updated_at = NOW()
                 WHERE status = %s
                   AND in_queue = %d
                   AND updated_at < DATE_SUB(NOW(), INTERVAL %d MINUTE)",
                'failed',
                'timeout',
                'running',
                1,
                $minutes
            )
        );


        // Step 1: Atomically claim tasks
        $wpdb->query($wpdb->prepare("
            UPDATE {$wpdb->prefix}oc3ailab_tasks
            SET status = 'running', updated_at = NOW()
            WHERE status = 'queued'
              AND in_queue = 1
            ORDER BY id ASC
            LIMIT %d
        ", $limit));

        // Step 2: Fetch just-claimed tasks
        $tasks = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$wpdb->prefix}oc3ailab_tasks
            WHERE status = 'running'
              AND in_queue = 1
            ORDER BY updated_at DESC
            LIMIT %d
        ", $limit));

        // Step 3: Execute each agent step
        foreach ($tasks as $task_row) {
            $agent = self::get_agent_instance($task_row);
            if ($agent) {
                self::run_task_step($agent, $task_row);
            }
        }
    }

    public static function mark_failed(int $task_id, string $error_message): void {
        
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'oc3ailab_tasks',
            [
                'status'      => 'failed',
                'progress'    => 'error',
                'updated_at'  => current_time('mysql'),
                'result'      => wp_json_encode(['error' => $error_message]),
            ],
            ['id' => $task_id]
        );
    }


    
    
    public static function run_next_batch(int $limit = 5, string $run_id = ''): void {

    global $wpdb;

    if ($run_id === '') {
        $run_id = wp_generate_uuid4();
    }

    $tasks_table = $wpdb->prefix . 'oc3ailab_tasks';
    $core_agents = Oc3ailab_AgentSubsystem::$registered_agents;

    // Pick tasks that are queued AND in_queue=1 ( have an index for that)
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$tasks_table}
         WHERE in_queue = 1 AND status = %s
         ORDER BY updated_at ASC
         LIMIT %d",
        'queued',
        $limit
    ));

    Oc3ailab_AgentDebugLog::cron('batch_selected', 0, [
        'found' => is_array($rows) ? count($rows) : 0,
        'limit' => $limit,
    ], $run_id, 'batch_selected');

    if (empty($rows)) {
        return;
    }

    foreach ($rows as $row) {

        $task_id = (int) $row->id;

        try {
            $agent_class = sanitize_text_field($row->agent_class ?? '');

            Oc3ailab_AgentDebugLog::cron('task_picked', $task_id, [
                'agent_class' => $agent_class,
                'status' => $row->status ?? null,
                'step_index' => (int) ($row->step_index ?? 0),
                'progress' => $row->progress ?? null,
            ], $run_id, 'task_picked');

            if ($agent_class === '' || !class_exists($agent_class)) {
                Oc3ailab_AgentDebugLog::cron('task_skip_missing_class', $task_id, [
                    'agent_class' => $agent_class,
                ], $run_id, 'task_skip_missing_class');
                continue;
            }

            $tos_checked = !empty($row->accepted_agreement);
            $in_core     = array_key_exists($agent_class, $core_agents);
            $can_continue = ($tos_checked || $in_core);

            if (!$can_continue) {
                Oc3ailab_AgentDebugLog::cron('task_skip_no_agreement', $task_id, [
                    'accepted_agreement' => (int) $tos_checked,
                    'in_core' => (int) $in_core,
                ], $run_id, 'task_skip_no_agreement');
                continue;
            }

            // --- Optional but strongly recommended: lock it (avoid double-run) ---
            $locked = $wpdb->query($wpdb->prepare(
                "UPDATE {$tasks_table}
                 SET status = %s, in_queue = 1, run_id = %s, updated_at = %s
                 WHERE id = %d AND status = %s",
                'running',
                $run_id,
                current_time('mysql'),
                $task_id,
                'queued'
            ));

            if (!$locked) {
                Oc3ailab_AgentDebugLog::cron('task_skip_lock_failed', $task_id, [
                    'reason' => 'status changed before lock',
                ], $run_id, 'task_skip_lock_failed');
                continue;
            }

            Oc3ailab_AgentDebugLog::cron('task_execute_start', $task_id, [
                'agent_class' => $agent_class,
            ], $run_id, 'task_execute_start');

            $t0 = microtime(true);

            $agent = self::get_agent_instance($row);
            $agent->execute();

            $ms = (int) round((microtime(true) - $t0) * 1000);

            Oc3ailab_AgentDebugLog::cron('task_execute_end', $task_id, [
                'duration_ms' => $ms,
                // You can optionally re-read status/step_index after execute if needed
            ], $run_id, 'task_execute_end');

        } catch (Throwable $e) {

            // No LLM content stored. Only error type + short message.
            Oc3ailab_AgentDebugLog::cron('task_failed', $task_id, [
                'exception' => get_class($e),
                'error' => $e->getMessage(),
            ], $run_id, 'task_failed');

            // Optionally update task status here if  lifecycle expects it
            // $wpdb->update($tasks_table, ['status' => 'failed', 'in_queue' => 0], ['id' => $task_id], ['%s','%d'], ['%d']);
        }
    }
}


        public static function run_selected_tasks(array $task_ids): array {
            
            global $wpdb;
            $oc3ailab_core_agents = Oc3ailab_AgentSubsystem::$registered_agents;
            $results = [];

            if (empty($task_ids)) return $results;

            $placeholders = implode(',', array_fill(0, count($task_ids), '%d'));
            $query = "SELECT * FROM {$wpdb->prefix}oc3ailab_tasks WHERE id IN ($placeholders)";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic IN() placeholders are generated safely from ints; values are passed via prepare().
            $tasks = $wpdb->get_results($wpdb->prepare($query, ...$task_ids));
            
            foreach ($tasks as $task_row) {
                
                $task_result = [
                    'id_task'   => $task_row->id,
                    'result'    => false,
                    'task_step' => 'unknown',
                    'step_message' => '',
                ];
                
                $agent_class_name = sanitize_text_field($task_row->agent_class);
                $tos_checked = $task_row->accepted_agreement;
                $in_core = array_key_exists($agent_class_name, $oc3ailab_core_agents);

                $can_continue = $tos_checked || $in_core;
                if(!$can_continue ){
                    self::log_task_error($task_row->id, "TOS not accepted for class {$task_row->agent_class} for ". get_current_user_id());
                    $results[] = $task_result;
                    continue;
                }
                
                $has_access = Oc3ailab_AgentUtils::check_task_access($task_row->id);
                if(!$has_access ){
                    self::log_task_error($task_row->id, "Access denied to class {$task_row->agent_class} for ". get_current_user_id());
                    $results[] = $task_result;
                    continue;
                }
                
                $agent = self::get_agent_instance($task_row);
                if (!$agent) {
                    self::log_task_error($task_row->id, "Agent class {$task_row->agent_class} not found.");
                    $results[] = $task_result;
                    continue;
                }

                // Extract step name from JSON plan
                $step_plan = json_decode($task_row->step_plan ?? '[]', true);
                $step_index = (int)($task_row->step_index ?? 0);
                $step_name = is_array($step_plan) && isset($step_plan[$step_index]) ? $step_plan[$step_index] : 'unknown';
                $task_result['task_step'] = $step_name;

                try {
                    $res = $agent->execute(); // handles internal step logic
                    if(is_array($res) && array_key_exists('can_continue', $res)  && array_key_exists('step_message', $res)  && $res['can_continue'] == false ){
                        $task_result['result'] = false;
                        $task_result['step_message'] = $res['step_message'];
                    }else{
                        $task_result['result'] = true;
                    }

                } catch (Throwable $e) {
                    $wpdb->update($wpdb->prefix . 'oc3ailab_tasks', [
                        'status'     => 'failed',
                        'progress'   => 'error',
                        'result'     => wp_json_encode([
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]),
                        'updated_at' => current_time('mysql'),
                    ], ['id' => $task_row->id]);
                }

                $results[] = $task_result;
                
            }

            return $results;
        }



        public static function log_task_error($task_id, $message): void {
            global $wpdb;
            $wpdb->update($wpdb->prefix . 'oc3ailab_tasks', [
                'status'     => 'failed',
                'progress'   => 'agent_error',
                'result'     => wp_json_encode(['error' => $message]),
                'updated_at' => current_time('mysql'),
            ], ['id' => $task_id]);
        }



}


<?php
defined('ABSPATH') || exit;

class Oc3ailab_TaskAgent {

    
    public static $default_prompt = '';
    public static $slug = 'oc3ailab_taskagent';
    public static $step_plan = [];
    protected $task_id;
    protected $task;
    protected $wpdb;

    public function __construct($task_id) {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->task_id = $task_id;
        $this->task = $this->load_task($task_id);
    }

    public function execute() {

        if (!$this->task) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception("Task $this->task_id not found.");
        }

        if ($this->task->status === 'completed' || $this->task->status === 'failed') {
            return ['can_continue' => false,'step_message'=>esc_html__('Task finished or failed. Click Restart Task button.', 'oc3-ai-lab')];
        }

        $step_plan = json_decode($this->task->step_plan, true);
        $step_index = (int) $this->task->step_index; //((int) $this->task->step_index -1);//??? (int) $this->task->step_index;//

        if (!is_array($step_plan) || !isset($step_plan[$step_index])) {
            $this->mark_complete(['message' => 'All steps completed.']);
            return;
        }
        if ($this->task->progress === 'queued' ) {
            $can_continue = $this->can_start();
            if(is_array($can_continue) && array_key_exists('can_continue', $can_continue)  && array_key_exists('step_message', $can_continue)  && $can_continue['can_continue'] == false ){
                        return $can_continue;
            }
        }
        
        $step_name = $step_plan[$step_index];
        $this->update_status('running');
        $this->update_progress($step_name);

        try {
            $result = $this->run_step($step_name);
            $this->append_step_result($step_name, $result);
            $this->advance_step();

            if (isset($step_plan[$step_index + 1])) {
                $this->update_status('queued'); // For re-queueing
            } else {
                $this->mark_complete($result);
            }
            return $result;
        } catch (Exception $e) {
            $this->mark_failed($e->getMessage());
        }
    }

    public function can_start(){
        return ['can_continue' => true,
                'step_message' => ''
        ];
    }
    
    public static function render_result($task): string {
        ob_start();
        ?>
        <h5>Generic Result Output</h5>
        <pre><?php echo esc_html(print_r($task->result, true)); ?></pre>
        <?php
        return ob_get_clean();
    }

    protected function run_step(string $step_name): array {
        $method = 'run_step_' . str_replace('-', '_', $step_name);
        if (!method_exists($this, $method)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception("No method for step: $step_name");
        }
        return $this->$method();
    }

    protected function advance_step() {
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL uses placeholders; 
        $this->wpdb->query($this->wpdb->prepare("UPDATE {$this->wpdb->prefix}oc3ailab_tasks SET step_index = step_index + 1 WHERE id = %d", $this->task_id ));
    }

    protected function update_status(string $status) {
        $this->wpdb->update("{$this->wpdb->prefix}oc3ailab_tasks", ['status' => $status], ['id' => $this->task_id]);
    }

    protected function update_progress(string $progress) {
        $this->wpdb->update("{$this->wpdb->prefix}oc3ailab_tasks", ['progress' => $progress], ['id' => $this->task_id]);
    }

    protected function mark_complete(array $result) {
        $this->wpdb->update(
                "{$this->wpdb->prefix}oc3ailab_tasks",
                [
                    'status' => 'completed',
                    'progress' => 'done',
                    'result' => wp_json_encode($result),
                    'updated_at' => current_time('mysql')
                ],
                ['id' => $this->task_id]
        );
    }

    protected function mark_failed(string $error_msg) {
        $this->wpdb->update(
                "{$this->wpdb->prefix}oc3ailab_tasks",
                [
                    'status' => 'failed',
                    'progress' => 'error',
                    'error' => $error_msg,
                    'updated_at' => current_time('mysql')
                ],
                ['id' => $this->task_id]
        );
    }

    protected function load_task($task_id) {
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL uses placeholders; table name is internal.
        return $this->wpdb->get_row($this->wpdb->prepare("SELECT * FROM {$this->wpdb->prefix}oc3ailab_tasks WHERE id = %d", $task_id));
    }

    protected function append_step_result(string $step_name, array $step_result): void {

        global $wpdb;

        $existing = json_decode($this->task->result ?? '{}', true);

        if (!isset($existing['steps'])) {
            $existing['steps'] = [];
        }

        $existing['steps'][$step_name] = $step_result;

        $wpdb->update(
                $wpdb->prefix . 'oc3ailab_tasks',
                ['result' => wp_json_encode($existing)],
                ['id' => $this->task_id]
        );

        // Also update the local object to reflect new state in memory
        $this->task->result = wp_json_encode($existing);
    }

    protected function get_step_data(string $step_name): ?array {
        $result_json = $this->task->result ?? '{}';
        $decoded = json_decode($result_json, true);

        return $decoded['steps'][$step_name] ?? null;
    }

    public static function get_all_agents(): array {
        return Oc3ailab_AgentSubsystem::$registered_agents;
    }

    public static function get_all_slugs(): array {
        global $oc3ailab_registered_agent_slugs;
        return $oc3ailab_registered_agent_slugs;
    }

    public static function get_agent_slug() {
        return self::$slug;
    }

    public static function get_display_name(): string {
        return 'Basic Agent';
    }

    public static function get_agent_label() {
        return esc_html__('Basic agent', 'oc3-ai-lab');
    }

    public static function get_meta(): array {

        $manifest = Oc3ailab_AgentUtils::read_manifest(dirname(__FILE__) . 'manifest.json');
        return [
            'description' => esc_html__('This is basic agent.', 'oc3-ai-lab'),
            'agent_class' => self::class,
            'step_plan' => self::$step_plan,
            'display_name' => self::get_display_name(),
            'label' => self::get_agent_label(),
            'options' => [],
            'slug' => self::get_agent_slug(),
            'tools' => [],
            'manifest_json' => $manifest,
            'tosagreed' => 1,
            'base_dir' => dirname(__FILE__),
            'id' => '0'
        ];
    }

    public static function register_hooks() {

        add_action('wp_ajax_oc3ailab_delete_task', [self::class, 'handle_delete_task']);
        add_action('wp_ajax_oc3ailab_agent_toggle_in_queue', [self::class, 'handle_ajax_toggle_in_queue']);
        add_action('wp_ajax_oc3ailab_run_task_now', [self::class, 'handle_ajax_run_task_now']);
        add_action('wp_ajax_nopriv_oc3ailab_run_task_now', [self::class, 'handle_ajax_run_task_now']);

        add_action('wp_ajax_oc3ailab_fetch_task_result', [self::class, 'handle_fetch_task_result']);
        add_action('wp_ajax_oc3ailab_fetch_task_details', [self::class, 'handle_fetch_task_details']);

        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
        //add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_ajax_oc3ailab_requeue_task', [self::class, 'handle_ajax_requeue_task']);
    }

    public static function handle_ajax_run_task_now() {
        $task_id = absint($_POST['task_id'] ?? 0);
        $nonce = $_POST['nonce'] ?? '';

        if (!$task_id || !wp_verify_nonce($nonce, 'oc3ailab_run_task_now')) {
            wp_send_json_error(['error' => 'Security check failed.']);
        }

        try {
            if (!class_exists('Oc3ailab_TaskAgentRunner')) {
                $file = plugin_dir_path(__FILE__) . 'TaskAgentRunner.php';
                if (!file_exists($file)) {

                    wp_send_json_error(['error' => 'Runner Agent file not found.']);
                }
            }
            //Oc3ailab_AgentUtils::get_agent_by_class($class_name);
            $results = \Oc3ailab_TaskAgentRunner::run_selected_tasks([$task_id]);
            $result = $results[0] ?? null;
            
            if(is_array($result) && isset($result['result']) && $result['result'] === false){
                if(isset($result['step_message'])){
                    wp_send_json_error(['error' => esc_html($result['step_message'])]);
                }
                wp_send_json_error(['error' => 'Some error happened. Check logs.']);
            }
            
            global $wpdb;
            $task = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}oc3ailab_tasks WHERE id = %d", $task_id));

            if (!$task) {
                wp_send_json_error(['error' => 'Task not found.']);
            }
            
            ob_start();
            require OC3AILAB_PATH . '/lib/agents/views/backend/row-template.php'; // renders single <tr>
            $html = ob_get_clean();

                //$html = Oc3ailab_AgentUtils::render_task_card( $task, []);
            $is_done = in_array($task->status, ['completed', 'failed'], true);

            wp_send_json_success([
                    'updated_row_html' => $html,
                    'updated_card_html' => $html,
                    'is_done' => $is_done,
                    'is_frontend' => 0,
                ]);

        } catch (Throwable $e) {
            wp_send_json_error(['error' => 'Error: ' . $e->getMessage()]);
        }
    }

    public static function handle_ajax_toggle_in_queue() {
        global $wpdb;

        $task_id = absint($_POST['task_id'] ?? 0);
        $in_queue = ($_POST['in_queue'] ?? '1') === '1' ? 1 : 0;

        if (!$task_id) {
            wp_send_json_error(['error' => 'Missing task ID']);
        }
        $has_access = Oc3ailab_AgentUtils::check_task_access($task_id);
        if (!$has_access) {
            wp_send_json_error(['error' => 'Permission denied.']);
        }
        $updated = $wpdb->update(
                $wpdb->prefix . 'oc3ailab_tasks',
                [
                    'in_queue' => $in_queue,
                    'updated_at' => current_time('mysql'),
                ],
                ['id' => $task_id],
                ['%d', '%s'],
                ['%d']
        );

        if ($updated === false) {
            wp_send_json_error(['error' => 'Failed to update in_queue']);
        }

        wp_send_json_success(['task_id' => $task_id, 'new_in_queue' => $in_queue]);
    }

    public static function handle_ajax_requeue_task() {
        global $wpdb;

        $task_id = absint($_POST['task_id'] ?? 0);
        if (!$task_id) {
            wp_send_json_error(['error' => 'Invalid task ID.']);
        }
        $has_access = Oc3ailab_AgentUtils::check_task_access($task_id);
        if (!$has_access) {
            wp_send_json_error(['error' => 'Permission denied.']);
        }
        $updated = $wpdb->update(
                $wpdb->prefix . 'oc3ailab_tasks',
                [
                    'status' => 'queued',
                    'step_index' => 0,
                    'progress' => 'queued',
                    'updated_at' => current_time('mysql'),
                    'result' => '',
                ],
                ['id' => $task_id],
                ['%s', '%d', '%s', '%s', '%s'],
                ['%d']
        );

        if ($updated === false) {
            wp_send_json_error(['error' => 'Database error during re-queue.']);
        }

        wp_send_json_success(['task_id' => $task_id]);
    }

    public static function reset_task_data() {
        global $wpdb;
        //$agent_class = 'Oc3ailab_SeoComparePostUrlAgent';

        $existing = self::get_first_task_by_agent_class(static::class);
        $table = $wpdb->prefix . 'oc3ailab_tasks';

        $data = [
            'error' => '',
        ];

        // UPDATE existing
        if ($existing && !empty($existing->id)) {
            $wpdb->update(
                    $table,
                    $data,
                    ['id' => (int) $existing->id],
                    [
                        '%s', // error
                    ],
                    ['%d']
            );
        }
    }

    public static function handle_delete_task() {
        global $wpdb;

        //if (!current_user_can('manage_options')) {
        //    wp_send_json_error(['error' => 'Permission denied.']);
        //}

        $task_id = absint($_POST['task_id'] ?? 0);

        if (!$task_id) {
            wp_send_json_error(['error' => 'Missing task ID']);
        }


        $has_access = Oc3ailab_AgentUtils::check_task_access($task_id);
        if (!$has_access) {
            wp_send_json_error(['error' => 'Permission denied.']);
        }

        $deleted = $wpdb->delete(
                $wpdb->prefix . 'oc3ailab_tasks',
                ['id' => $task_id],
                ['%d']
        );

        if ($deleted !== false) {
            wp_send_json_success(['deleted' => true]);
        } else {
            wp_send_json_error(['error' => 'Task could not be deleted.']);
        }
    }

    public static function enqueue_assets() {////<<<CARDS>>> !!!!!!!!!!!!!!!
        if (OC3AiLab_Utils::is_pro()) {
            //return ;
        }
        wp_enqueue_script(
                'oc3ailab-task-agent',
                OC3AILAB_URL . '/lib/agents/assets/js/task-agent.js',
                ['jquery'],
                '1.8.8',
                true
        );

        $context = is_admin() ? 'admin' : 'frontend';

        wp_localize_script('oc3ailab-task-agent', 'OC3AILAB_TaskAgent', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce_admin' => wp_create_nonce(Oc3ailab_AgentUtils::$nonce_action_admin),
            'nonce_frontend' => wp_create_nonce(Oc3ailab_AgentUtils::$nonce_action_frontend),
            'context' => $context,
            'nonce' => wp_create_nonce('oc3ailab_create_task_admin'), /* Temporary  */
            'oc3ailab_copy_clipboard_sucess' => esc_html__('Copied successfully', 'oc3-ai-lab'),
            'oc3ailab_copy_clipboard_fail' => esc_html__('Copy error', 'oc3-ai-lab')
        ]);
    }

    public static function handle_fetch_task_result() {
        //check_ajax_referer('oc3ailab_show_result_nonce');

        $task_id = intval($_POST['task_id'] ?? 0);
        if (!$task_id)
            wp_send_json_error(['message' => 'Invalid task ID']);
        check_ajax_referer('oc3ailab_show_result_nonce_' . (int) $task_id);
        global $wpdb;
        $table = $wpdb->prefix . 'oc3ailab_tasks';
        $task = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $task_id));
        if (!$task) {
            wp_send_json_error(['message' => 'Task not found']);
        }
        $has_access = Oc3ailab_AgentUtils::check_task_access($task_id);
        if (!$has_access) {
            wp_send_json_error(['error' => 'Permission denied.']);
        }
        //require_once __DIR__ . '/../agents/core/TaskAgentRunner.php'; // adjust path as needed

        $agent = Oc3ailab_TaskAgentRunner::get_agent_instance($task);
        if (!is_object($agent) || !method_exists($agent, 'render_result')) {
            wp_send_json_error(['message' => 'render_result() not defined in agent']);
        }

        $task->result = json_decode($task->result ?? '{}');
        $task->error = $task->error ?? null;

        $content = $agent->render_result($task);
        $content = preg_replace('/(### .+)/', '<span class="md-h3">$1</span>', $content);
        $content = preg_replace('/\*\*(.+?)\*\*/', '<span class="md-bold">$1</span>', $content);
        $content = preg_replace('/(`.+?`)/', '<span class="md-code">$1</span>', $content);
        $content = preg_replace('/^(\s*[-*]\s+)/m', '<span class="md-list">$1</span>', $content);
        $html = preg_replace('/^(\s*\d+\.)/m', '<span class="md-number">$1</span>', $content);

        $meta = [];
        if (method_exists($agent, 'get_result_meta')) {
            try {
                $meta = $agent->get_result_meta($task);
                if (!is_array($meta)) {
                    $meta = [];
                }
            } catch (Exception $e) {
                $meta = [];
            }
        }

        wp_send_json_success([
            'html' => $html,
            'agent_class' => get_class($agent),
            'meta' => $meta,
        ]);
    }

    public static function handle_fetch_task_details() {
        //check_ajax_referer('oc3ailab_show_result_nonce');

        $task_id = intval($_POST['task_id'] ?? 0);
        if (!$task_id)
            wp_send_json_error(['message' => 'Invalid task ID']);
        check_ajax_referer('oc3ailab_show_details_nonce_' . (int) $task_id);
        $has_access = Oc3ailab_AgentUtils::check_task_access($task_id);
        if (!$has_access) {
            wp_send_json_error(['error' => 'Permission denied.']);
        }
        global $wpdb;
        $table = $wpdb->prefix . 'oc3ailab_tasks';
        $task = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $task_id));
        if (!$task) {
            wp_send_json_error(['message' => 'Task not found']);
        }

        //require_once __DIR__ . '/../agents/core/TaskAgentRunner.php'; // adjust path as needed

        $agent = Oc3ailab_TaskAgentRunner::get_agent_instance($task);
        if (!is_object($agent) || !method_exists($agent, 'render_details')) {
            wp_send_json_error(['message' => 'render_details() not defined in agent']);
        }

        $task->result = json_decode($task->result ?? '{}');
        $task->error = $task->error ?? null;

        $html = $agent->render_details($task);
        wp_send_json_success(['html' => $html, 'agent_class' => get_class($agent)]);
    }

    public static function get_task_step_result($task_id, $step) {
        global $wpdb;

        $row = $wpdb->get_row(
                $wpdb->prepare("SELECT result FROM {$wpdb->prefix}oc3ailab_tasks WHERE id = %d", $task_id),
                ARRAY_A
        );

        if (!$row || empty($row['result'])) {
            return null;
        }

        $result = json_decode($row['result'], true);
        return $result['steps'][$step] ?? null;
    }

    public static function get_chat_id() {
        return isset($_POST['chat_id']) ? sanitize_text_field($_POST['chat_id']) : uniqid('chat_', true);
    }

    public static function get_chat_bot_id() {
        return isset($_POST['chat_bot_id']) ? (int) $_POST['chat_bot_id'] : 0;
    }

    /**
     * Get the first task record for a given agent class.
     *
     * “First” means the lowest ID (oldest created task).
     *
     * @param string $agent_class Fully-qualified agent class name.
     * @return object|null Task row object or null if not found.
     */
    public static function get_first_task_by_agent_class(string $agent_class) {
        global $wpdb;

        if ($agent_class === '') {
            return null;
        }

        // Trusted internal table name.
        $table = $wpdb->prefix . 'oc3ailab_tasks';

        $sql = 'SELECT *';
        $sql .= ' FROM ' . $table;
        $sql .= ' WHERE agent_class = %s';
        $sql .= ' ORDER BY id ASC';
        $sql .= ' LIMIT 1';

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL uses placeholders; table name is internal.
        $row = $wpdb->get_row($wpdb->prepare($sql, $agent_class));

        return $row ?: null;
    }

    /**
     * Retrieve the result of a previous step by name.
     */
    protected function get_last_step_result(string $step): ?array {
        $history = json_decode($this->task->result ?? '{}', true);
        return $history['steps'][$step] ?? null;
    }
    
    
    /**
     * Helper: get agent_options decoded.
     */
    protected function get_agent_options(): array {
        $opts = [];
        if (!empty($this->task->agent_options) && is_string($this->task->agent_options)) {
            $decoded = json_decode($this->task->agent_options, true);
            if (is_array($decoded)) {
                $opts = $decoded;
            }
        }
        return $opts;
    }
}

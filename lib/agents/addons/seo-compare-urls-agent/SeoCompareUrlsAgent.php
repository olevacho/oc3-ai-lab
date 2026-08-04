<?php
defined('ABSPATH') || exit;
define('OC3AILAB_SEOURLS_PREFIX_', 'oc3ailabseourls_');
require_once OC3AILAB_PATH . '/lib/agents/core/TaskAgent.php';
require_once OC3AILAB_PATH . '/lib/agents/core/MessageHelper.php';


class Oc3ailab_SeoCompareUrlsAgent extends Oc3ailab_TaskAgent {

    const NONCE_ACTION_ADMIN = 'oc3ailab_create_task_admin';
    const NONCE_ACTION_FRONTEND = 'oc3ailab_create_task_frontend';
    public static $default_prompt = '';
    public static $step_plan = ['fetch_url1', 'fetch_url2', 'compare_seo'];
    public static $slug = 'oc3ailab_seocompareurlsagent';
    
    
    
    protected function run_step_fetch_url1(): array {
    	//$args = json_decode($this->task->step_args ?? '{}', true);
        $args = Oc3ailab_MessageHelper::get_input_args_from_messages($this->task->id);

        $url = $args['external_url1'] ?? '';
        $res = self::fetch_url($url);
        return [
        	'fetched_url1' => $url,
            	'extracted_text1' => $res['extracted_text'], // Limit length
        ];
    }
    
    
    protected function run_step_fetch_url2(): array {
    	$args = Oc3ailab_MessageHelper::get_input_args_from_messages($this->task->id);

        $url = $args['external_url2'] ?? '';
        $res = self::fetch_url($url);
        return [
        	'fetched_url2' => $url,
            	'extracted_text2' => $res['extracted_text'], // Limit length
        ];
    }
    
    protected function fetch_url($url): array {
        

        if (empty($url)) {
            throw new Exception("Missing URL for SEO comparison.");
        }

        $html = wp_remote_get($url);
        if (is_wp_error($html)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception("Failed to fetch URL: " . esc_html($html->get_error_message()));
        }

        $html_body = wp_remote_retrieve_body($html);
        if (!$html_body) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            throw new Exception("Empty body from external page.");
        }

        // Basic extraction, can be replaced with DOM parsing or tool
        $text = wp_strip_all_tags($html_body);

        return [
            'fetched_url' => $url,
            'extracted_text' => $text, // Limit length
        ];
    }

    protected function run_step_compare_seo(): array {

        $fetched_text1 = $this->get_last_step_result('fetch_url1')['extracted_text1'] ?? '';
        $fetched_text2 = $this->get_last_step_result('fetch_url2')['extracted_text2'] ?? '';

        if (empty($fetched_text1) || empty($fetched_text2)) {
            throw new Exception('Missing external page content.');
        }

        // Preferred: payload helper
        $payload = [];
        if (method_exists('Oc3ailab_MessageHelper', 'get_latest_user_payload')) {
            $payload = Oc3ailab_MessageHelper::get_latest_user_payload((int) $this->task->id);
            if (!is_array($payload)) { $payload = []; }
        } else {
            // Fallback: scan history, decode JSON content
            $messages = Oc3ailab_MessageHelper::get_message_history($this->task->id);
            if (!empty($messages)) {
                foreach ($messages as $msg) {
                    if (($msg['role'] ?? '') !== 'user') { continue; }
                    $raw = $msg['content'] ?? '';
                    if (is_string($raw) && $raw !== '') {
                        $decoded = json_decode($raw, true);
                        if (is_array($decoded)) {
                            $payload = $decoded;
                            break;
                        }
                    }
                }
            }
        }

        $external_url1 = isset($payload['external_url1']) ? esc_url_raw((string) $payload['external_url1']) : '';
        $external_url2 = isset($payload['external_url2']) ? esc_url_raw((string) $payload['external_url2']) : '';
        $prompt_raw    = isset($payload['prompt']) ? (string) $payload['prompt'] : '';

        $prompt_raw = sanitize_textarea_field($prompt_raw);
        if ($prompt_raw === '') {
            $prompt_raw = self::$default_prompt;
        }

        // Substitute placeholders (LLM input, no HTML escaping)
        $prompt_user = str_replace(
            ['{{external_url1}}', '{{external_url2}}'],
            [$external_url1 !== '' ? $external_url1 : '(unknown url1)', $external_url2 !== '' ? $external_url2 : '(unknown url2)'],
            $prompt_raw
        );

        // Model/timeout
        $opt_model = '';
        $opt_timeout = 0;

        if (is_string($this->task->agent_options)) {
            $agent_options = json_decode($this->task->agent_options ?? '{}', true);
            if (is_array($agent_options)) {
                if (!empty($agent_options['model'])) {
                    $opt_model = sanitize_text_field((string) $agent_options['model']);
                }
                if (isset($agent_options['timeout']) && is_numeric($agent_options['timeout'])) {
                    $opt_timeout = (int) $agent_options['timeout'];
                }
            }
        }

        $model   = ($opt_model !== '') ? $opt_model : 'gpt-4o-mini';
        $timeout = ($opt_timeout > 0) ? $opt_timeout : 50;

        $this->task->model = $model;

        $limit      = Oc3ailab_AgentUtils::$openai_model_max_chars[$model] ?? 32000;
        $char_limit = (int) round($limit * 0.9);

        // ONE final prompt: instruction + both URL contents
        $final_prompt =
            $prompt_user .
            "\n\nURL1 content:\n" . $fetched_text1 .
            "\n\nURL2 content:\n" . $fetched_text2;

        $total_chars = mb_strlen($final_prompt);
        if ($total_chars > $char_limit) {
            return [
                'error' => "Maximum character count exceeded.\n\nSelected model: `{$model}`\nMax allowed (90% buffer): {$char_limit}\nActual total: {$total_chars}\n\nPlease select a different model or reduce the content length.",
            ];
        }

        $call_obj = new stdClass();
        $call_obj->prompt  = $final_prompt;
        $call_obj->model   = $model;
        $call_obj->timeout = $timeout;

        $result = Oc3ailab_ToolRunner::run_tool('call_openai', $call_obj);

        return [
            'seo_comparison_result' => $result['response'] ?? '',
        ];
    }


    

        public static function create_task(
            $id_user,
            $post_id,
            $chat_bot_id = 0,
            $chat_id = '',
            $provider = 'openaichatcompletions',
            $view = 'default',
            $in_queue = 1,
            $agent_options = []
    ) {
        global $wpdb;

        $table = $wpdb->prefix . 'oc3ailab_tasks';

        // Prefer: static::class if this method lives in the agent class itself.
        // For now keep  current behavior:
        $agent_class = self::class;

        $label = self::get_agent_label();
        $now = current_time('mysql');

        $existing = self::get_first_task_by_agent_class($agent_class);

        $data = [
            'post_id' => (int) $post_id,
            'agent_class' => $agent_class,
            'step_plan' => wp_json_encode(self::$step_plan),
            'step_index' => 0,
            'id_user' => (int) $id_user,
            'chat_bot_id' => (int) $chat_bot_id,
            'chat_id' => sanitize_text_field($chat_id),
            'provider' => sanitize_text_field($provider),
            'view' => sanitize_text_field($view),
            'in_queue' => (int) $in_queue,
            'updated_at' => $now,
            'agent_options' => wp_json_encode($agent_options),
            'agent_label' => $label
        ];

        // UPDATE existing
        if ($existing && !empty($existing->id)) {
            
            $updated = $wpdb->update(
                    $table,
                    $data,
                    ['id' => (int) $existing->id],
                    [
                        '%d', // post_id
                        '%s', // agent_class
                        '%s', // step_plan
                        '%d', // step_index
                        '%d', // id_user
                        '%d', // chat_bot_id
                        '%s', // chat_id
                        '%s', // provider
                        '%s', // view
                        '%d', // in_queue
                        '%s', // updated_at
                        '%s', // agent_options
                        '%s' // agent_label
                        
                    ],
                    ['%d']
            );

            // if update fails ($updated === false), return 0; else return existing id
            return ($updated === false) ? 0 : (int) $existing->id;
        }

        // INSERT new
        $data['created_at'] = $now;
        $data['status'] = $data['progress'] = 'queued';           
        $inserted = $wpdb->insert(
                $table,
                $data,
                [
                    '%d', // post_id
                    '%s', // agent_class
                    '%s', // step_plan
                    '%d', // step_index
                    '%s', // status
                    '%s', // progress
                    '%d', // id_user
                    '%d', // chat_bot_id
                    '%s', // chat_id
                    '%s', // provider
                    '%s', // view
                    '%d', // in_queue
                    '%s', // updated_at
                    '%s', // agent_options
                    '%s', // agent_label
                    '%s', // created_at
                ]
        );

        return $inserted ? (int) $wpdb->insert_id : 0;
    }




    /**
     * Retrieve the result of a previous step by name.
     */
    protected function get_last_step_result(string $step): ?array {
        $history = json_decode($this->task->result ?? '{}', true);
        return $history['steps'][$step] ?? null;
    }

    // Render admin form
    public static function render_admin_form($nonce_action = 'admin') {

        // Nonce generation
        if ($nonce_action === 'admin') {
            $nonce = wp_create_nonce(Oc3ailab_AgentUtils::$nonce_action_admin);
        } else {
            return '';
        }

        $agent_class = static::class;

        // Pull last known task ( used "first";  may want "latest" later)
        $task = self::get_first_task_by_agent_class($agent_class);
        
        // Defaults
        $selected_post_id = 0;
        $external_url = '';
        $in_queue = 1;
        $model = 'gpt-4o-mini';
        $timeout = 100;

        $payload = array();

        if ($task) {
                $payload = Oc3ailab_MessageHelper::get_latest_user_payload((int) $task->id);
        }

        // Populate agent-specific fields safely
        $external_url1  = isset($payload['external_url1']) ? (string) $payload['external_url1'] : '';
        $external_url2  = isset($payload['external_url2']) ? (string) $payload['external_url2'] : '';
        $prompt       = isset($payload['prompt']) ? (string) $payload['prompt'] : '';

        // If empty (first run), show default prompt
        if ($prompt === '') {
            $prompt = self::$default_prompt;
        }
        // Populate from DB if task exists
        if ($task) {
            $selected_post_id = isset($task->post_id) ? (int) $task->post_id : 0;
            $in_queue = isset($task->in_queue) ? (int) $task->in_queue : 1;

            // agent_options is JSON string like {"model":"gpt-4o","timeout":100}
            $opts = array();
            if (!empty($task->agent_options) && is_string($task->agent_options)) {
                $decoded = json_decode($task->agent_options, true);
                if (JSON_ERROR_NONE === json_last_error() && is_array($decoded)) {
                    $opts = $decoded;
                }
            }

            if (!empty($opts['model']) && is_string($opts['model'])) {
                $model = $opts['model'];
            }
            if (isset($opts['timeout']) && is_numeric($opts['timeout'])) {
                $timeout = (int) $opts['timeout'];
            }

            
        }
        ?>
        <form id="oc3ailab-seo-urls-form" class="container p-3 bg-light rounded shadow-sm">
            <div class="oc3ailab-ui row g-3">

                <!-- External URL 1 -->
                <div class="col-12 col-md-6">
                    <label for="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>external_url1" class="form-label fw-bold">External URL 1</label>
                    <input type="url" name="external_url1" id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>external_url1" class="form-control" placeholder="Enter external URL 1" required value="<?php echo esc_attr($external_url1); ?>">
                </div>

                <!-- External URL 2 -->
                <div class="col-12 col-md-6">
                    <label for="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>external_url2" class="form-label fw-bold">External URL 2</label>
                    <input type="url" name="external_url2" id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>external_url2" class="form-control" placeholder="Enter external URL 2" required  value="<?php echo esc_attr($external_url2); ?>">
                </div>

               <!-- Prompt -->

                <div class="col-12">
                  <label for="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_ . 'prompt'); ?>" class="form-label fw-bold">
                    <?php echo esc_html__('Prompt', 'oc3-ai-lab'); ?>
                  </label>

                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="text-muted">
                      <?php echo esc_html__('Use placeholders:', 'oc3-ai-lab'); ?>
                      <code>{{external_url1}}</code>, <code>{{external_url2}}</code>
                    </small>

                    <button
                      type="button"
                      class="btn btn-sm btn-outline-secondary"
                      data-oc3ailab-use-default-prompt="1"
                      data-default-prompt="<?php echo esc_attr(self::$default_prompt); ?>"
                    >
                      <?php echo esc_html__('Switch to default', 'oc3-ai-lab'); ?>
                    </button>
                  </div>

                  <textarea
                    name="prompt"
                    id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_ . 'prompt'); ?>"
                    class="form-control"
                    rows="4"
                    placeholder="<?php echo esc_attr__('Enter prompt (supports {{external_url1}} and {{external_url2}})', 'oc3-ai-lab'); ?>"
                  ><?php echo esc_textarea($prompt); ?></textarea>
                </div>


                <!-- Queue Option -->
                <div class="col-12 form-check">
                    <input type="checkbox" id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>in_queue" name="in_queue" value="1" class="form-check-input" <?php checked(1, (int) $in_queue); ?>>
                    <label for="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>in_queue" class="form-check-label"><?php esc_html_e('Queue the task (recommended). Requires agent cron processing to be enabled. ', 'oc3-ai-lab'); ?></label>
                </div>

                <!-- Model Selection -->
                <div class="col-md-12">
                    <label for="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>seourls_model" class="form-label fw-bold">Select Model</label>
                    <select name="oc3ailab_seo_model" id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>seourls_model" class="form-select">
        <?php
        $models = Oc3ailab_AgentUtils::get_models();
        foreach ($models as $m) :
            ?>
                            <option value="<?php echo esc_attr($m); ?>" <?php selected($m, $model); ?>>
                            <?php echo esc_html($m); ?>
                            </option>
                            <?php endforeach; ?>
                    </select>
                </div>

                <!-- Response Timeout -->
                <div class="col-md-12">
                    <label for="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>seourls_response_timeout" class="form-label fw-bold">Response Timeout (seconds)</label>
                    <input type="number" name="oc3ailab_seo_response_timeout" id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>seourls_response_timeout" class="form-control" step="1" max="200" value="<?php echo  esc_attr($timeout); ?>">
                </div>

                <!-- Submit Button -->
                <div class="col-12 text-end">
                    <button type="submit" id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>submit_btn" class="btn btn-primary px-4">Compare SEO</button>
                </div>

                <!-- Output -->
                <div class="col-12 mt-3">
                    <div id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>-seo-urls-output" class="alert alert-secondary d-none"></div>
                </div>

                <!-- Hidden Nonce -->
                <input type="hidden" id="<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>nonce" value="<?php echo esc_attr($nonce); ?>" />

            </div>
        </form>
<style>
    #<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>seourls_model,
    #<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>external_url1,
    #<?php echo esc_attr(OC3AILAB_SEOURLS_PREFIX_); ?>external_url2 {
        max-width: calc(100% - 1%);
    }
    
    #oc3ailab-seo-urls-form input,#oc3ailab-seo-urls-form select{
        max-width: calc(100% - 1%);
    }
    
</style>
    <?php
}





    // Render frontend form
    public static function render_frontend_form() {
        ob_start();
        self::render_admin_form(Oc3ailab_AgentUtils::$nonce_action_frontend);
        return ob_get_clean();
    }



    public static function handle_ajax_create_task() {
        
        
        $handled = apply_filters('oc3ailab_ajax_create_task_takeover', false, self::class);

        if ($handled) {
            // The handler should have called wp_send_json_*() and exited.
            wp_die();
        }
        
        $is_admin     = is_admin();
        $nonce_action = $is_admin ? Oc3ailab_AgentUtils::$nonce_action_admin : Oc3ailab_AgentUtils::$nonce_action_frontend;

        if (!Oc3ailab_AgentUtils::check_tasks_access()) {
            wp_send_json_error(['error' => esc_html__('Access denied', 'oc3-ai-lab')]);
        }

        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], $nonce_action)) {
            wp_send_json_error(['error' => esc_html__('Security issue (invalid nonce)', 'oc3-ai-lab')]);
        }

        $external_url1 = esc_url_raw(wp_unslash($_POST['external_url1'] ?? ''));
        $external_url2 = esc_url_raw(wp_unslash($_POST['external_url2'] ?? ''));

        $prompt_raw = isset($_POST['prompt'])
            ? sanitize_textarea_field(wp_unslash($_POST['prompt']))
            : '';

        $seo_model = sanitize_text_field(wp_unslash($_POST['model'] ?? 'gpt-4o-mini'));

        $response_timeout = isset($_POST['timeout']) ? (int) $_POST['timeout'] : 50;
        if ($response_timeout <= 0) { $response_timeout = 50; }

        $in_queue = (isset($_POST['in_queue']) && $_POST['in_queue'] === '1') ? 1 : 0;

        if ($external_url1 === '' || $external_url2 === '') {
            wp_send_json_error(['error' => esc_html__('Missing URL1 or URL2', 'oc3-ai-lab')]);
        }

        if ($prompt_raw === '') {
            $prompt_raw = (string) self::$default_prompt;
        }

        try {
            $id_user     = get_current_user_id();
            $chat_bot_id = self::get_chat_bot_id();
            $chat_id     = self::get_chat_id();

            $agent_opts = [
                'model'   => $seo_model,
                'timeout' => $response_timeout,
            ];

            $task_id = self::create_task(
                $id_user,
                0,
                $chat_bot_id,
                $chat_id,
                'openaichatcompletions',
                'default',
                $in_queue,
                $agent_opts
            );

            //  normalized payload storage
            Oc3ailab_MessageHelper::upsert_user_payload($task_id, array(
                'external_url1' => $external_url1,
                'external_url2' => $external_url2,
                'prompt'        => $prompt_raw,
            ));

            wp_send_json_success(['task_id' => $task_id]);

        } catch (Throwable $e) {
            wp_send_json_error([
                'error' => 'Task creation failed: ' . $e->getMessage(),
                'trace' => WP_DEBUG ? $e->getTraceAsString() : '',
            ]);
        }
    }



    public static function get_agent_label() {
        return esc_html__('SEO Compare URLs', 'oc3-ai-lab');
    }

    public static function get_agent_slug() {
        return 'oc3ailab_ext_seocompareyeahurls';
    }
    

    // AJAX handler: poll for result. Is it needed?

    public static function handle_ajax_poll_result() {
        check_ajax_referer('oc3ailab_create_task_admin', 'nonce'); // same for frontend if shared

        $task_id = absint($_POST['task_id'] ?? 0);
        if (!$task_id) {
            wp_send_json_error(['error' => 'Missing task_id']);
        }
        $has_access = Oc3ailab_AgentUtils::check_task_access($task_id);
        if (!$has_access) {
                wp_send_json_error(['error' => 'Permission denied.']);
            }
        $result = self::get_task_result($task_id);
        if (!$result) {
            wp_send_json_error(['error' => 'No result found']);
        }

        wp_send_json_success(['result' => $result]);
    }

    // Fetch stored result ( can override this to support views/formatting)
    public static function get_task_result($task_id) {
        global $wpdb;

        $row = $wpdb->get_row(
                $wpdb->prepare("SELECT result FROM {$wpdb->prefix}oc3ailab_tasks WHERE id = %d", $task_id),
                ARRAY_A
        );

        if (!$row || empty($row['result'])) {
            return null;
        }

        $result = json_decode($row['result'], true);
        return $result['steps']['compare_seo'] ?? null;
    }

    public static function register_hooks() {
        
       self::$default_prompt = 'Given url1 {{external_url1}} and Given url2 {{external_url2}} Compare their SEO and give recommendations how to improve SEO of url2.';
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_ajax_'.OC3AILAB_SEOURLS_PREFIX_.'create_compare_task', [self::class, 'handle_ajax_create_task']);
        add_action('wp_ajax_nopriv_'.OC3AILAB_SEOURLS_PREFIX_.'create_compare_task', [self::class, 'handle_ajax_create_task']);

        
        add_action('wp_ajax_oc3ailab_poll_compare_result', [self::class, 'handle_ajax_poll_result']);
        add_action('wp_ajax_nopriv_oc3ailab_poll_compare_result', [self::class, 'handle_ajax_poll_result']);
        
        //add_action('wp_ajax_oc3ailab_fetch_task_result', [self::class, 'handle_fetch_task_result']);
        
    }

    public static function render_result($task): string {
        
        ob_start();
        ?>
        <div class="seo-result-modal-content">
            <h5>Result Output</h5>
            <pre class="bg-light p-2" style="max-height: 400px; overflow-y: auto;" id='oc3ailab_seo_compare_result_<?php echo (int)$task->id; ?>'>
    <?php echo  esc_html(print_r($task->result, true)) ?>
            </pre>
            <div class="alert  mt-3">
                <a href='#' onclick="oc3ailabCopyToClipboard(event,'oc3ailab_seo_compare_result_<?php echo (int)$task->id; ?>');" >Copy to clipboard</a>
               
            </div>
            <?php if (!empty($task->error)): ?>
            <div class="alert alert-danger mt-3">
                <strong>Error:</strong>
                <pre><?php echo  esc_html($task->error) ?></pre>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
        
    }

    public static function render_details($task): string {
        $agent_option = [];
        $model = '';
        $timeout = 0;
        $task_id = 0;
        if(is_object($task) && isset($task->id)){
            $task_id = $task->id;
            
        }
        if(is_object($task) && isset($task->agent_options)){
            $agent_option = json_decode($task->agent_options);
            if(is_array($agent_option)){
                if(isset($agent_option['model'])){
                    $model = sanitize_text_field($agent_option['model']);
                    $timeout = (int)$agent_option['timeout'];
                }
            }
        }
        $message_history = [];
        $message_history = Oc3ailab_MessageHelper::get_message_history($task_id);
        
        ob_start();
        ?>
        <div class="seo-result-modal-content">
            <h4>Task #:<?php echo  esc_html($task->id); ?></h4>
            <h5>Details</h5>
            <div class="alert  mt-3">
                <strong>Agent:</strong>
                <span ><?php echo  esc_html($task->agent_label); ?></span>
            </div>
            <div class="alert  mt-3">
                <strong>Created at:</strong>
                <span ><?php echo  esc_html($task->created_at); ?></span>
            </div>
            <div class="alert  mt-3">
                <strong>Updated at:</strong>
                <span ><?php echo  esc_html($task->updated_at); ?></span>
            </div>
            <?php if (!empty($model)): ?>
            <div class="alert  mt-3">
                <strong>Model:</strong>
                <pre><?php echo  esc_html($model) ?></pre>
            </div>
            <?php endif; ?>
            
            
            <?php if ($timeout > 0): ?>
            <div class="alert  mt-3">
                <strong>Timeout:</strong>
                <pre><?php echo  esc_html($timeout) ?></pre>
            </div>
            <?php endif; ?>
            <h6>Agent Options:</h6>
            <pre class="bg-light p-2" style="max-height: 400px; overflow-y: auto;">
    <?php echo  esc_html(print_r($task->agent_options, true)) ?>
            </pre>
            <?php foreach($message_history as $msg_h){ 
                $found_prompt = false;
                
                if(is_array($msg_h) && isset($msg_h['content']) && is_string($msg_h['content'])){
                    $content_arr = json_decode($msg_h['content']?? '{}',true);
                    if(is_array($content_arr) && isset($content_arr['external_url1'])){
                        $found_prompt = true;
                    }
                }
                
                if($found_prompt){
                    $content_arr = json_decode($msg_h['content']?? '{}',true);
                    if(is_array($content_arr) && isset($content_arr['custom_prompt'])){
                        
                        ?>
                        <div class="alert  mt-3">
                            <strong>Custom Prompt:</strong>
                            <div><?php echo  esc_html($content_arr['custom_prompt']) ?></div>
                        </div>
                        <?php
            
                    }
                if(is_array($content_arr) && isset($content_arr['external_url1'])){
                        
                        ?>
                        <div class="alert  mt-3">
                            <strong>External Url 1:</strong>
                            <a href="<?php echo  esc_html($content_arr['external_url1']) ?>" target="blank"><?php echo  esc_html($content_arr['external_url1']) ?></a>
                        </div>
                        <?php
                    }    
                    
                    if(is_array($content_arr) && isset($content_arr['external_url2'])){
                        
                        ?>
                        <div class="alert  mt-3">
                            <strong>External Url 2:</strong>
                            <a href="<?php echo  esc_html($content_arr['external_url2']) ?>" target="blank"><?php echo  esc_html($content_arr['external_url2']) ?></a>
                        </div>
                        <?php
                    }  

             ?>
            
            <?php
                }else{
                ?>
                    <pre class="bg-light p-2" style="max-height: 400px; overflow-y: auto;">
                        <?php echo  esc_html(print_r($msg_h, true)) ?>
                    </pre>
            <?php 
            }
                } ?>
        </div>
        <?php
        return ob_get_clean();
        
    }

    


    public static function enqueue_assets() {
        
        wp_enqueue_script(
                'oc3ailab-seo-compare-urls',
                OC3AILAB_URL . '/lib/agents/addons/seo-compare-urls-agent/assets/js/seo-compare-urls.js',
                ['jquery'],
                '1.0.3',
                true
        );
        
        wp_enqueue_style(
                        'oc3-ai-labs-frontend-style',
                        OC3AILAB_URL . '/lib/agents/addons/seo-compare-urls-agent/assets/css/seo-compare-urls.css',
                        array(),
                        '1.06'
                );

    }
    
    public static function get_display_name(): string {
        return 'SeoCompareUrls Agent';
    }
    
    public static function get_meta():array {
        return [ 
            'description' => esc_html__('This agent compares SEO of two urls and gives report.', 'oc3-ai-lab'),
            'agent_class' => self::class,
            'step_plan' => self::$step_plan,
            'display_name' => self::get_display_name(),
            'label' => self::get_agent_label(),
            'options'=> [],
            'slug' => self::get_agent_slug(),
            'tools' => []
            ];
    }
    
    /**
    * Validate whether the agent can start (has required user inputs).
    *
    * Required fields:
    *  - external_url1 (agent_options['external_url1'])
    *  - external_url2 (agent_options['external_url2'])
    *  - model (agent_options['model'])
    *
    * @return array{can_continue:bool,step_message:string}
    */
   public function can_start(): array {
       $errors = [];

       // Agent options
       $opts = Oc3ailab_MessageHelper::get_input_args_from_messages($this->task->id);
       if (!is_array($opts)) {
           $opts = [];
       }

       /**
        * 1) external_url1
        */
       $external_url1 = trim((string) ($opts['external_url1'] ?? ''));
       if ($external_url1 === '') {
           $errors[] = esc_html__('External URL 1 is required.', 'oc3-ai-lab');
       } elseif (!filter_var($external_url1, FILTER_VALIDATE_URL)) {
           $errors[] = esc_html__('External URL 1 is not a valid URL.', 'oc3-ai-lab');
       }

       /**
        * 2) external_url2
        */
       $external_url2 = trim((string) ($opts['external_url2'] ?? ''));
       if ($external_url2 === '') {
           $errors[] = esc_html__('External URL 2 is required.', 'oc3-ai-lab');
       } elseif (!filter_var($external_url2, FILTER_VALIDATE_URL)) {
           $errors[] = esc_html__('External URL 2 is not a valid URL.', 'oc3-ai-lab');
       }
       
       $opts2 = $this->get_agent_options();
       /**
        * 3) model
        */
       $model = trim((string) ($opts2['model'] ?? ''));
       if ($model === '') {
           $errors[] = esc_html__('Model is required.', 'oc3-ai-lab');
       }

       /**
        * Final decision
        */
       if (!empty($errors)) {
           $msg = esc_html__('Cannot start: ', 'oc3-ai-lab')
                . implode(' ', $errors) . ' '
                . esc_html__('Click edit button to finish task configuration.', 'oc3-ai-lab');

           return [
               'can_continue' => false,
               'step_message' => $msg,
           ];
       }

       return [
           'can_continue' => true,
           'step_message' => '',
       ];
   }



}

<?php
defined('ABSPATH') || exit;

require_once OC3AILAB_PATH . '/lib/agents/core/TaskAgent.php';
require_once OC3AILAB_PATH . '/lib/agents/core/MessageHelper.php';

class Oc3ailab_SeoComparePostUrlAgent extends Oc3ailab_TaskAgent {

    const NONCE_ACTION_ADMIN = 'oc3ailab_create_task_admin';
    const NONCE_ACTION_FRONTEND = 'oc3ailab_create_task_frontend';

    
    public static $default_prompt = '';
    public static $slug = 'oc3ailab_seocompareposturlagent';
    public static $step_plan = ['fetch_url', 'compare_seo'];

    protected function run_step_fetch_url(): array {
        //$args = json_decode($this->task->step_args ?? '{}', true);
        self::reset_task_data();
        $args = Oc3ailab_MessageHelper::get_input_args_from_messages($this->task->id);

        $url = $args['external_url'] ?? '';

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

        $fetched_text = $this->get_last_step_result('fetch_url')['extracted_text'] ?? '';
        $post_id      = (int) ($this->task->post_id ?? 0);

        if (empty($fetched_text) || !$post_id) {
            throw new Exception('Missing external page content or post ID.');
        }

        $post = get_post($post_id);
        if (!$post) {
            throw new Exception('Post not found.');
        }

        $post_text = wp_strip_all_tags($post->post_content ?? '');

        // Pull latest UI payload
        $payload = Oc3ailab_MessageHelper::get_latest_user_payload((int) $this->task->id);

        $external_url = isset($payload['external_url'])
            ? esc_url_raw((string) $payload['external_url'])
            : '';

        // Single user prompt field
        $prompt_raw = isset($payload['prompt'])
            ? sanitize_textarea_field((string) $payload['prompt'])
            : '';

        if ($prompt_raw === '') {
            $prompt_raw = self::$default_prompt;
        }

        // Substitute placeholders (no HTML escaping here; this is LLM input, not browser output)
        $prompt_user = str_replace(
            array('{{external_url}}', '{{post_id}}'),
            array($external_url !== '' ? $external_url : '(unknown url)', (string) $post_id),
            $prompt_raw
        );

        // Read model/timeout from task agent_options (keep  existing code)
        $opt_model   = '';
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

        $this->task->model   = $model;
        $this->task->timeout = $timeout;

        $limit      = Oc3ailab_AgentUtils::$openai_model_max_chars[$model] ?? 32000;
        $char_limit = (int) round($limit * 0.9);

        // Build ONE final prompt (instruction + content blocks)
        $final_prompt =
            $prompt_user .
            "\n\nURL ({{external_url}}) content:\n" . $fetched_text .
            "\n\nPOST (ID {{post_id}}) content:\n" . $post_text;

        // Optional: replace the braces in labels too (cosmetic, but nice)
        $final_prompt = str_replace(
            array('{{external_url}}', '{{post_id}}'),
            array($external_url !== '' ? $external_url : '(unknown url)', (string) $post_id),
            $final_prompt
        );

        $total_chars = mb_strlen($final_prompt);
        if ($total_chars > $char_limit) {
            return array(
                'error' => "Maximum character count exceeded.\n\nSelected model: `{$model}`\nMax allowed (90% buffer): {$char_limit}\nActual total: {$total_chars}\n\nPlease select a different model or reduce the content length.",
            );
        }

        $call_obj          = new stdClass();
        $call_obj->prompt  = $final_prompt;
        $call_obj->model   = $model;
        $call_obj->timeout = $timeout;

        $result = Oc3ailab_ToolRunner::run_tool('call_openai', $call_obj);

        return array(
            'seo_comparison_result' => $result['response'] ?? '',
        );
    }



    protected function call_openai(string $prompt, string $provider = 'openaichatcompletions'): string {

        $api_key = get_option('oc3ailab_openai_key');
        if (empty($api_key)) {
            throw new Exception("OpenAI API key is not set.");
        }
        $model = $this->task->model ?? 'gpt-4o-mini';
        $body = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are an SEO assistant.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
        ]);
        $timeout = get_option('oc3ailab_request_openai_timeout', 50);
        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => $body,
            'timeout' => $timeout,
        ]);

        if (is_wp_error($response)) {
            throw new Exception("OpenAI error: " . esc_html($response->get_error_message()));
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        return $data['choices'][0]['message']['content'] ?? 'No response.';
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
        $agent_class = 'Oc3ailab_SeoComparePostUrlAgent';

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


    
   

    // Render admin form
    public static function render_admin_form($nonce_action = 'admin') {
        $agent_class = static::class;

        // Pull last known task ( used "first";  may want "latest" later)
        $task = self::get_first_task_by_agent_class($agent_class);
        
        
        // Nonce
        if ($nonce_action === 'admin') {
            $nonce = wp_create_nonce(Oc3ailab_AgentUtils::$nonce_action_admin);
        } else {
            $nonce = wp_create_nonce(Oc3ailab_AgentUtils::$nonce_action_frontend);
        }
        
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
        $external_url  = isset($payload['external_url']) ? (string) $payload['external_url'] : '';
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

        // Fetch posts/pages
        $posts = get_posts(array(
            'post_type' => array('post', 'page'),
            'numberposts' => -1,
            'post_status' => array('publish', 'draft', 'private'),
            'orderby' => 'title',
            'order' => 'ASC',
            'suppress_filters' => false,
        ));
        ?>
        <form id="oc3ailab-seo-form" class="container p-3 bg-light rounded shadow-sm">
            <div class="oc3ailab-ui row g-3">

                <!-- Post Selection -->
                <div class="col-12">
                    <label for="oc3ailab_post_id" class="form-label fw-bold">Select Post/Page</label>
                    <select name="post_id" id="oc3ailab_post_id" class="form-select">
        <?php foreach ($posts as $post): ?>
                            <option value="<?php echo esc_attr($post->ID); ?>"
                            <?php selected((int) $post->ID, (int) $selected_post_id); ?>>
                                    <?php
                                    $title = (string) $post->post_title;
                                    echo esc_html(strlen($title) > 100 ? substr($title, 0, 97) . '...' : $title);
                                    ?>
                            </option>
                                    <?php endforeach; ?>
                    </select>
                </div>

                <!-- External URL -->
                <div class="col-12">
                    <label for="oc3ailab_external_url" class="form-label fw-bold">External URL</label>
                    <input
                        type="url"
                        name="external_url"
                        id="oc3ailab_external_url"
                        class="form-control"
                        placeholder="Enter external URL"
                        required
                        value="<?php echo esc_attr($external_url); ?>"
                        >
                </div>

                <!-- Prompt -->
                <div class="col-12">
                    <label for="oc3ailab_prompt" class="form-label fw-bold">Prompt</label>

                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-muted">
                            Use placeholders: <code>{{external_url}}</code>, <code>{{post_id}}</code>
                        </small>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary"
                            data-oc3ailab-use-default-prompt="1"
                            data-default-prompt="<?php echo esc_attr(self::$default_prompt); ?>"
                          >
                            Switch to default
                        </button>

                    </div>

                    <textarea
                        name="prompt"
                        id="oc3ailab_prompt"
                        class="form-control"
                        rows="4"
                        placeholder="Enter your prompt (supports {{external_url}} and {{post_id}})"
                    ><?php echo esc_textarea($prompt); ?></textarea>
                </div>

                <!-- Queue Option -->
                <div class="col-12 form-check" >
                    <input
                        type="checkbox"
                        id="oc3ailab_in_queue"
                        name="in_queue"
                        value="1"
                        class="form-check-input"
        <?php checked(1, (int) $in_queue); ?>
                        >
                    <label for="oc3ailab_in_queue" class="form-check-label"><?php esc_html_e('Queue the task (recommended). Requires agent cron processing to be enabled. ', 'oc3-ai-lab'); ?></label>
                </div>

                <!-- Model Selection -->
                <div class="col-md-12">
                    <label for="oc3ailab_seo_model" class="form-label fw-bold">Select Model</label>
                    <select name="oc3ailab_seo_model" id="oc3ailab_seo_model" class="form-select">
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
                    <label for="oc3ailab_seo_response_timeout" class="form-label fw-bold">Response Timeout (seconds)</label>
                    <input
                        type="number"
                        name="oc3ailab_seo_response_timeout"
                        id="oc3ailab_seo_response_timeout"
                        class="form-control"
                        step="1"
                        max="200"
                        value="<?php echo esc_attr((string) $timeout); ?>"
                        >
                </div>

                <!-- Submit Button -->
                <div class="col-12 text-end">
                    <button type="submit" id="oc3ailab_submit_btn" class="btn btn-primary px-4">Compare SEO</button>
                </div>

                <!-- Output -->
                <div class="col-12 mt-3">
                    <div id="oc3ailab-seo-output" class="alert alert-secondary d-none"></div>
                </div>

                <!-- Hidden Nonce -->
                <input type="hidden" id="oc3ailab_nonce" value="<?php echo esc_attr($nonce); ?>" />

            </div>
        </form>


        <style>
            #oc3ailab-seo-form input, #oc3ailab-seo-form select {
                max-width: calc(100% - 1%);
            }
            #oc3ailab_seo_model {
                width: calc(100% - 1%);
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

        $has_access = Oc3ailab_AgentUtils::check_tasks_access();
        if (!$has_access) {
            wp_send_json_error(['error' => esc_html__('Access denied', 'oc3-ai-lab')]);
        }

        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], $nonce_action)) {
            wp_send_json_error(['error' => esc_html__('Security issue (invalid nonce)', 'oc3-ai-lab')]);
        }

        $post_id      = absint($_POST['post_id'] ?? 0);
        $external_url = esc_url_raw(wp_unslash($_POST['external_url'] ?? ''));

        // Single prompt field
        $prompt_raw = isset($_POST['prompt'])
            ? sanitize_textarea_field(wp_unslash($_POST['prompt']))
            : '';

        // Model + timeout
        $seo_model = sanitize_text_field(wp_unslash($_POST['model'] ?? 'gpt-4o-mini'));

        // Be defensive: timeout might be missing or invalid
        $response_timeout = isset($_POST['timeout']) ? (int) $_POST['timeout'] : 50;
        if ($response_timeout <= 0) {
            $response_timeout = 50;
        }

        $in_queue = (isset($_POST['in_queue']) && $_POST['in_queue'] === '1') ? 1 : 0;

        $agent_opts = [
            'model'   => $seo_model,
            'timeout' => $response_timeout,
        ];

        if (!$post_id || !$external_url) {
            wp_send_json_error(['error' => esc_html__('Missing post ID or URL', 'oc3-ai-lab')]);
        }

        // Default prompt if user left it empty
        if ($prompt_raw === '') {
            // IMPORTANT: this is LLM prompt content; do NOT esc_html__() it.
            $prompt_raw = self::$default_prompt;
        }

        try {
            $id_user     = get_current_user_id();
            $chat_bot_id = self::get_chat_bot_id();
            $chat_id     = self::get_chat_id();

            $task_id = self::create_task(
                $id_user,
                $post_id,
                $chat_bot_id,
                $chat_id,
                'openaichatcompletions',
                'default',
                $in_queue,
                $agent_opts
            );

            // Store ONLY what user sees/edits.
            Oc3ailab_MessageHelper::upsert_user_payload($task_id, array(
                'post_id'      => $post_id,      // optional, but harmless and useful for debugging
                'external_url' => $external_url,
                'prompt'       => $prompt_raw,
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
        return esc_html__('SEO Compare (Post vs URL)', 'oc3-ai-lab');
    }

    public static function get_agent_slug() {
        return self::$slug;
    }

    /*
      public static function get_chat_id() {
      return isset($_POST['chat_id']) ? sanitize_text_field($_POST['chat_id']) : uniqid('chat_', true);
      }

      public static function get_chat_bot_id() {
      return isset($_POST['chat_bot_id']) ? (int) $_POST['chat_bot_id'] : 0;
      }
     */

    // AJAX handler: poll for result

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

    // Fetch stored result (it can be overrided  to support views/formatting)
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
        self::$default_prompt = esc_html__("Given url ", "oc3-ai-lab") . '{{external_url}}' .
                esc_html__(" and post id=", "oc3-ai-lab") . '{{post_id}}' . " " .
                esc_html__("Compare their SEO and give recommendations how to improve SEO of post.", "oc3-ai-lab");
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_ajax_oc3ailab_create_compare_task', [self::class, 'handle_ajax_create_task']);
        add_action('wp_ajax_nopriv_oc3ailab_create_compare_task', [self::class, 'handle_ajax_create_task']);

        add_action('wp_ajax_oc3ailab_poll_compare_result', [self::class, 'handle_ajax_poll_result']);
        add_action('wp_ajax_nopriv_oc3ailab_poll_compare_result', [self::class, 'handle_ajax_poll_result']);

        //add_action('wp_ajax_oc3ailab_fetch_task_result', [self::class, 'handle_fetch_task_result']);
    }

    public static function render_result($task): string {

        ob_start();
        ?>
        <div class="seo-result-modal-content">
            <h5>Result Output</h5>
            <pre class="bg-light p-2" style="max-height: 400px; overflow-y: auto;" id='oc3ailab_seo_compare_result_<?php echo (int) $task->id; ?>'>
        <?php echo  esc_html(print_r($task->result, true)) ?>
            </pre>
            <div class="alert  mt-3">
                <a href='#' onclick="oc3ailabCopyToClipboard(event, 'oc3ailab_seo_compare_result_<?php echo (int) $task->id; ?>');" >Copy to clipboard</a>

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
            if (is_object($task) && isset($task->id)) {
                $task_id = $task->id;
            }
            if (is_object($task) && isset($task->agent_options)) {
                $agent_option = json_decode($task->agent_options);
                if (is_array($agent_option)) {
                    if (isset($agent_option['model'])) {
                        $model = sanitize_text_field($agent_option['model']);
                        $timeout = (int) $agent_option['timeout'];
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
            <div class="alert  mt-3">
                <strong>Post:</strong>
                <a href="<?php echo  esc_html(get_permalink($task->post_id)) ?>" target="blank"><?php echo  esc_html(get_the_title($task->post_id)); ?></a>
            </div>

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
                <?php
                foreach ($message_history as $msg_h) {
                    $found_prompt = false;

                    if (is_array($msg_h) && isset($msg_h['content']) && is_string($msg_h['content'])) {
                        $content_arr = json_decode($msg_h['content'] ?? '{}', true);
                        if (is_array($content_arr) && isset($content_arr['custom_prompt'])) {
                            $found_prompt = true;
                        }
                    }

                    if ($found_prompt) {
                        $content_arr = json_decode($msg_h['content'] ?? '{}', true);
                        if (is_array($content_arr) && isset($content_arr['custom_prompt'])) {
                            ?>
                        <div class="alert  mt-3">
                            <strong>Custom Prompt:</strong>
                            <div><?php echo  esc_html($content_arr['custom_prompt']) ?></div>
                        </div>
                    <?php
                }
                if (is_array($content_arr) && isset($content_arr['external_url'])) {
                    ?>
                        <div class="alert  mt-3">
                            <strong>External Url:</strong>
                            <a href="<?php echo esc_html($content_arr['external_url']) ?>" target="blank"><?php echo  esc_html($content_arr['external_url']) ?></a>
                        </div>
                    <?php
                }
                ?>

                    <?php
                } else {
                    ?>
                    <pre class="bg-light p-2" style="max-height: 400px; overflow-y: auto;">
                    <?php echo esc_html( print_r( $msg_h, true ) ); ?>
                    </pre>
                        <?php
                    }
                }
                ?>
        </div>
            <?php
            return ob_get_clean();
        }

        public static function enqueue_assets() {
            if (!isset($_GET['page']) || strpos((string) $_GET['page'], 'oc3ailab_agent') !== 0) {
                return;
            }
            wp_enqueue_script(
                    'oc3ailab-seo-compare',
                    OC3AILAB_URL . '/lib/agents/assets/js/seo-compare.js',
                    ['jquery'],
                    '1.8.6',
                    true
            );
        }

        public static function get_display_name(): string {
            return 'SEO Compare (Post vs URL)';
        }

        public static function get_meta(): array {

            $manifest = Oc3ailab_AgentUtils::read_manifest(dirname(__FILE__) . 'manifest.json');
            return [
                'description' => esc_html__('This agent compares SEO of post with external url and gives report.', 'oc3-ai-lab'),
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
                'id' => '1'
            ];
        }
        
        /**
        * Validate whether the agent can start (has required user inputs).
        *
        * Required fields:
        *  - post_id (task->post_id)
        *  - external_url (latest user payload)
        *  - model (agent_options['model'])
        *
        * @return array{can_continue:bool,step_message:string}
        */
       public function can_start(): array {
           $errors = [];

           /**
            * 1) Post ID validation
            */
           $post_id = (int) ($this->task->post_id ?? 0);
           if ($post_id <= 0) {
               $errors[] = esc_html__('Post/Page is required.', 'oc3-ai-lab');
           } else {
               $post = get_post($post_id);
               if (!$post) {
                   $errors[] = esc_html__('Selected post/page was not found.', 'oc3-ai-lab');
               } elseif (!current_user_can('edit_post', $post_id)) {
                   $errors[] = esc_html__('You do not have permission to edit the selected post/page.', 'oc3-ai-lab');
               }
           }

           /**
            * 2) External URL validation (from payload)
            */
           $payload = Oc3ailab_MessageHelper::get_latest_user_payload((int) ($this->task->id ?? 0));
           if (!is_array($payload)) {
               $payload = [];
           }

           $external_url = trim((string) ($payload['external_url'] ?? ''));
           if ($external_url === '') {
               $errors[] = esc_html__('External URL is required.', 'oc3-ai-lab');
           } elseif (!filter_var($external_url, FILTER_VALIDATE_URL)) {
               $errors[] = esc_html__('External URL is not a valid URL.', 'oc3-ai-lab');
           }

           /**
            * 3) Model validation (from agent_options)
            */
           $opts = $this->get_agent_options();
           if (!is_array($opts)) {
               $opts = [];
           }

           $model = trim((string) ($opts['model'] ?? ''));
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
    

<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/Endpoint.php';

class OC3AiLab_N8n {
    private const PROVIDER = 'n8n';
    private const FORM_KEY = 'oc3ailab_n8n';
    private const LOAD_ACTION = 'oc3ailab_load_n8n_settings';
    private const LOG_ACTION = 'oc3ailab_n8n_error_logs';
    private const LOG_TYPE = 1;
    private const LOG_PAGE_SIZE = 20;
    private const TEST_ACTION = 'oc3ailab_test_n8n_connection';

    private $pending_settings = null;

    public function __construct() {
        add_filter('oc3ailab_extra_chatbot_providers', [$this, 'getProviders']);
        add_filter('oc3ailab_extra_chatbot_left_blocks', [$this, 'configBlock']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);
        add_filter('oc3ailab_get_bot_provider', [$this, 'getProvider'], 10, 3);
        add_filter('oc3ailab_store_chatbot_options', [$this, 'storeChatBotOptions'], 10, 4);
        add_filter('oc3ailab_chat_submit_request', [$this, 'chatSubmitRequest'], 10, 6);
        add_filter('oc3ailab_chatbot_render_view', [$this, 'getView'], 10, 4);
        add_action('wp_ajax_' . self::LOAD_ACTION, [$this, 'loadSettings']);
        add_action('wp_ajax_' . self::LOG_ACTION, [$this, 'errorLogs']);
        add_action('wp_scheduled_delete', [$this, 'cleanupErrorLogs']);
        add_action('wp_ajax_' . self::TEST_ACTION, [$this, 'testConnection']);
        add_action('wp_ajax_oc3al_store_chatbot', [$this, 'validateChatBotSubmit'], 5);
    }

    private function defaults() {
        return [
            'webhook_url' => '',
            'enable_error_logging' => false,
            'security_acknowledged' => false,
            'disable_endpoint_security' => false,
            'allow_private_endpoints' => false,
            'verify_tls_certificate' => true,
            'allow_http_redirects' => false,
            'auth_type' => 'header',
            'header_name' => 'X-API-Key',
            'header_value' => '',
            'basic_username' => '',
            'basic_password' => '',
            'bearer_token' => '',
            'message_field' => 'chatInput',
            'session_id_field' => 'sessionId',
            'response_field' => 'output',
            'timeout' => 60,
            'memory' => 'n8n',
            'max_history_messages' => 20,
        ];
    }

    private function credentialFields() {
        return [
            'header' => 'header_value',
            'basic' => 'basic_password',
            'bearer' => 'bearer_token',
        ];
    }

    public function getProviders($providers) {
        $providers[self::PROVIDER] = 'n8n';
        return $providers;
    }

    public function getProvider($provider, $bot, $type) {
        if ((int) $type < 10000 || !isset($bot->bot_options)) {
            return $provider;
        }
        $options = is_string($bot->bot_options) ? json_decode($bot->bot_options, true) : (array) $bot->bot_options;
        return ($options['botprovider_label'] ?? '') === self::PROVIDER ? self::PROVIDER : $provider;
    }

    public function configBlock($blocks) {
        $blocks[] = [
            'id' => 'oc3ailab-n8n-settings',
            'title' => __('n8n settings', 'oc3-ai-lab'),
            'callback' => [$this, 'renderSettings'],
        ];
        return $blocks;
    }

    public function renderSettings() {
        $defaults = $this->defaults();
        require __DIR__ . '/settings.php';
    }

    public function enqueueScripts() {
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'oc3-ai-lab_page_oc3ailab_chatbot') {
            return;
        }
        wp_enqueue_script('oc3ailab-n8n-admin', OC3AILAB_URL . '/lib/integrations/n8n/admin.js', ['oc3ailab_backendv2'], OC3AILAB_VERSION, true);
    }

    private function model() {
        require_once OC3AILAB_PATH . '/lib/models/ChatBotModel.php';
        return new OC3AiLab_ChatBotModel();
    }

    public function loadSettings() {
        if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST'
            || !isset($_POST['nonce']) || !is_string($_POST['nonce'])
            || !check_ajax_referer(self::LOAD_ACTION, 'nonce', false)
            || !OC3AiLab_Utils::checkEditInstructionAccess()) {
            wp_send_json_error(null, 403);
        }

        $hash = isset($_POST['hash']) && is_string($_POST['hash']) ? sanitize_text_field(wp_unslash($_POST['hash'])) : '';
        $model = $this->model();
        $bot = $model->getChatBotSettings($hash);
        if (empty($bot->id) || $bot->hash_code !== $hash || (int) $bot->type_of_chatbot === 2) {
            wp_send_json_error(null, 404);
        }

        $options = $model->getRawChatBotOptions($hash);
        $stored = $options[self::FORM_KEY] ?? [];
        $settings = array_intersect_key((array) $stored, $this->defaults());
        $credentials = [];
        foreach ($this->credentialFields() as $field) {
            $credentials[$field] = isset($settings[$field]) && $settings[$field] !== '';
            unset($settings[$field]);
        }
        $configured = $this->hasSavedConfiguration($bot, $options);
        wp_send_json_success([
            'settings' => $settings,
            'credentials' => $credentials,
            'can_view_logs' => $configured,
            'can_test' => $configured && !empty($settings['webhook_url']) && $this->canTestSettings($settings),
        ]);
    }

    private function hasSavedConfiguration($bot, array $options) {
        return (int) $bot->type_of_chatbot === 10000
            && ($options['botprovider_label'] ?? '') === self::PROVIDER
            && is_array($options[self::FORM_KEY] ?? null);
    }

    private function canTestSettings(array $settings) {
        return (empty($settings['disable_endpoint_security']) && empty($settings['allow_private_endpoints']))
            || $this->canAllowPrivateEndpoints();
    }

    public function errorLogs() {
        if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST'
            || !isset($_POST['nonce']) || !is_string($_POST['nonce'])
            || !check_ajax_referer(self::LOG_ACTION, 'nonce', false)
            || !OC3AiLab_Utils::checkEditInstructionAccess()) {
            wp_send_json_error(null, 403);
        }
        $hash = isset($_POST['hash']) && is_string($_POST['hash']) ? sanitize_text_field(wp_unslash($_POST['hash'])) : '';
        $model = $this->model();
        $bot = $hash !== '' && $hash !== 'generatenew' ? $model->getChatBotSettings($hash) : null;
        if (empty($bot->id) || $bot->hash_code !== $hash || !$this->hasSavedConfiguration($bot, $model->getRawChatBotOptions($hash))) {
            wp_send_json_error(null, 404);
        }

        $operation = isset($_POST['operation']) && is_string($_POST['operation'])
            ? sanitize_text_field(wp_unslash($_POST['operation'])) : '';
        global $wpdb;
        if ($operation === 'clear') {
            $deleted = $wpdb->delete($wpdb->prefix . 'oc3ailab_debug_log', [
                'typeof_message' => self::LOG_TYPE,
                'sourcetable' => self::FORM_KEY,
                'id_actor' => (int) $bot->id,
            ], ['%d', '%s', '%d']);
            if ($deleted === false) {
                wp_send_json_error(null, 500);
            }
            wp_send_json_success();
        }
        $page = isset($_POST['page']) && is_string($_POST['page'])
            ? filter_var(sanitize_text_field(wp_unslash($_POST['page'])), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, self::LOG_PAGE_SIZE)],
            ]) : false;
        if ($operation !== 'list' || $page === false) {
            wp_send_json_error(null, 400);
        }

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT created, messages FROM {$wpdb->prefix}oc3ailab_debug_log
             WHERE typeof_message = %d AND sourcetable = %s AND id_actor = %d
             ORDER BY id DESC LIMIT %d OFFSET %d",
            self::LOG_TYPE, self::FORM_KEY, (int) $bot->id, self::LOG_PAGE_SIZE + 1, ($page - 1) * self::LOG_PAGE_SIZE
        ));
        if (!is_array($rows) || $wpdb->last_error !== '') {
            wp_send_json_error(null, 500);
        }
        $records = [];
        foreach (array_slice($rows, 0, self::LOG_PAGE_SIZE) as $row) {
            $entry = json_decode($row->messages, true);
            $records[] = [
                'created' => sanitize_text_field($row->created),
                'request_type' => sanitize_key($entry['request_type'] ?? ''),
                'error_code' => sanitize_key($entry['error_code'] ?? ''),
                'upstream_status' => $this->upstreamStatus($entry['upstream_status'] ?? null),
                'description' => sanitize_text_field($entry['description'] ?? ''),
            ];
        }
        wp_send_json_success(['records' => $records, 'has_next' => count($rows) > self::LOG_PAGE_SIZE]);
    }

    public function cleanupErrorLogs() {
        global $wpdb;
        // The shared writer uses the legacy UTC created column for these records.
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}oc3ailab_debug_log WHERE typeof_message = %d AND sourcetable = %s AND created < %s",
            self::LOG_TYPE, self::FORM_KEY, gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)
        ));
    }

    private function upstreamStatus($status) {
        return is_int($status) && $status >= 100 && $status <= 599 ? $status : null;
    }

    private function logError(array $settings, $hash, $request_type, WP_Error $error) {
        if (($settings['enable_error_logging'] ?? false) !== true) {
            return;
        }

        global $wpdb;
        $previous = $wpdb->suppress_errors();
        try {
            $bot = $this->model()->getChatBotSettings($hash);
            if (empty($bot->id) || $bot->hash_code !== $hash || (int) $bot->type_of_chatbot !== 10000) {
                return;
            }
            require_once OC3AILAB_PATH . '/lib/models/DebugModel.php';
            $diagnostic = $error->get_error_data();
            $status = $this->upstreamStatus($diagnostic['upstream_status'] ?? null);
            (new OC3AiLab_DebugModel())->insertDebugRecord([
                'id_user' => 0,
                'typeof_message' => self::LOG_TYPE,
                'id_actor' => (int) $bot->id,
                'messages' => [
                    'request_type' => $request_type,
                    'error_code' => $error->get_error_code(),
                    'upstream_status' => $status,
                    'description' => $diagnostic['description'],
                ],
                'sourcetable' => self::FORM_KEY,
                'ipaddress' => '',
                'event_id' => '',
                'comments' => '',
            ]);
        } catch (Throwable $exception) {
            // Diagnostics must not change the outcome of the request.
        } finally {
            $wpdb->suppress_errors($previous);
        }
    }

    public function testConnection() {
        if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST'
            || !isset($_POST['nonce']) || !is_string($_POST['nonce'])
            || !check_ajax_referer(self::TEST_ACTION, 'nonce', false)
            || !OC3AiLab_Utils::checkEditInstructionAccess()) {
            wp_send_json_error(['message' => __('Access denied.', 'oc3-ai-lab')], 403);
        }

        $hash = isset($_POST['hash']) && is_string($_POST['hash']) ? sanitize_text_field(wp_unslash($_POST['hash'])) : '';
        $model = $this->model();
        $bot = $hash !== '' && $hash !== 'generatenew' ? $model->getChatBotSettings($hash) : null;
        $options = !empty($bot->id) && $bot->hash_code === $hash ? $model->getRawChatBotOptions($hash) : [];
        if (!$options || !$this->hasSavedConfiguration($bot, $options)) {
            wp_send_json_error(['message' => __('Select a saved n8n chatbot.', 'oc3-ai-lab')], 404);
        }

        $settings = $options[self::FORM_KEY] + $this->defaults();
        if (!$this->canTestSettings($settings)) {
            wp_send_json_error(['message' => __('You cannot test this endpoint security configuration.', 'oc3-ai-lab')], 403);
        }

        $payload = $this->messagePayload($settings, 'Test connection from OC3 AI Lab.', 'test-' . wp_generate_uuid4());
        if ($settings['memory'] === 'oc3') {
            $payload['history'] = [];
        }
        $reply = $this->readReply($settings, (new OC3AiLab_N8n_Endpoint())->post($settings, $payload), true);
        if (is_wp_error($reply)) {
            $this->logError($settings, $hash, 'test_connection', $reply);
            wp_send_json_error(['message' => $reply->get_error_message()], $reply->get_error_data()['plugin_status']);
        }
        wp_send_json_success(['message' => __('Connection successful. The workflow returned a valid chatbot reply.', 'oc3-ai-lab')]);
    }

    public function validateChatBotSubmit() {
        if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST' || !isset($_POST['oc3ailab_botprovider'])
            || !is_string($_POST['oc3ailab_botprovider'])
            || sanitize_text_field(wp_unslash($_POST['oc3ailab_botprovider'])) !== self::PROVIDER) {
            return;
        }
        $this->pending_settings = null;
        $nonce = OC3AILAB_PREFIX_SHORT . 'chatbot_nonce';
        if (!isset($_POST[$nonce]) || !is_string($_POST[$nonce]) || !check_ajax_referer($nonce, $nonce, false)
            || !OC3AiLab_Utils::checkEditInstructionAccess()) {
            wp_send_json(['result' => 10, 'msg' => __('Access denied', 'oc3-ai-lab')]);
        }

        $hash = isset($_POST['oc3al_chatbot_hash']) && is_string($_POST['oc3al_chatbot_hash'])
            ? sanitize_text_field(wp_unslash($_POST['oc3al_chatbot_hash'])) : '';
        if ($hash === '' || ($hash !== 'generatenew' && !$this->isEditableBot($hash))) {
            wp_send_json(['result' => 422, 'msg' => __('Select an existing chatbot or create a new chatbot first.', 'oc3-ai-lab')]);
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each submitted field is validated below.
        $input = isset($_POST[self::FORM_KEY]) && is_array($_POST[self::FORM_KEY]) ? wp_unslash($_POST[self::FORM_KEY]) : [];
        $previous = $hash === 'generatenew' ? [] : $this->model()->getRawChatBotOptions($hash);
        if (($previous[self::FORM_KEY]['security_acknowledged'] ?? false) !== true
            && ($input['security_acknowledged'] ?? null) !== '1') {
            wp_send_json(['result' => 422, 'msg' => __('Review Security Tips and check the acknowledgement box before saving.', 'oc3-ai-lab')]);
        }
        $settings = $this->validateSettings($input);
        if (is_wp_error($settings)) {
            wp_send_json(['result' => 422, 'msg' => $settings->get_error_message()]);
        }
        $settings['security_acknowledged'] = true;
        $this->pending_settings = $settings;
    }

    private function isEditableBot($hash) {
        $bot = $this->model()->getChatBotSettings($hash);
        return !empty($bot->id) && $bot->hash_code === $hash && (int) $bot->type_of_chatbot !== 2;
    }

    private function canAllowPrivateEndpoints() {
        // A site administrator in multisite does not control the shared server or network.
        return current_user_can('manage_options') && (!is_multisite() || is_super_admin());
    }

    private function validateSettings($input) {
        $defaults = $this->defaults();
        foreach (array_keys($defaults) as $key) {
            if (array_key_exists($key, $input) && !is_string($input[$key])) {
                return new WP_Error('n8n_setting', __('An n8n setting has an invalid value.', 'oc3-ai-lab'));
            }
        }
        if (!isset($input['auth_type'], $input['memory'])) {
            return new WP_Error('n8n_settings_unavailable', __('Open the n8n settings and wait for them to load before saving.', 'oc3-ai-lab'));
        }

        $settings = array_intersect_key($input, $defaults) + $defaults;
        $auth = $settings['auth_type'];
        $memory = $settings['memory'];
        if (!in_array($auth, ['none', 'header', 'basic', 'bearer'], true) || !in_array($memory, ['n8n', 'oc3'], true)) {
            return new WP_Error('n8n_mode', __('Select a valid n8n authentication and conversation memory mode.', 'oc3-ai-lab'));
        }

        foreach (['enable_error_logging', 'disable_endpoint_security', 'allow_private_endpoints', 'verify_tls_certificate', 'allow_http_redirects'] as $key) {
            $value = $input[$key] ?? ($defaults[$key] ? '1' : '0');
            if (!in_array($value, ['0', '1'], true)) {
                return new WP_Error('n8n_setting', __('An n8n setting has an invalid value.', 'oc3-ai-lab'));
            }
            $settings[$key] = $value === '1';
        }
        if ($settings['disable_endpoint_security'] && !$this->canAllowPrivateEndpoints()) {
            return new WP_Error('n8n_unrestricted_forbidden', __('Only a trusted administrator can disable n8n endpoint security checks. On multisite, this requires a network super administrator.', 'oc3-ai-lab'));
        }
        if ($settings['allow_private_endpoints'] && !$this->canAllowPrivateEndpoints()) {
            return new WP_Error('n8n_private_forbidden', __('Only a trusted administrator can enable private n8n endpoints. On multisite, this requires a network super administrator.', 'oc3-ai-lab'));
        }

        $url = trim($settings['webhook_url']);
        if ($url !== '') {
            $endpoint = (new OC3AiLab_N8n_Endpoint())->validate($url, $settings['allow_private_endpoints'], $settings['disable_endpoint_security']);
            if (is_wp_error($endpoint)) {
                return $endpoint;
            }
        }
        $settings['webhook_url'] = $url;

        foreach (['message_field', 'session_id_field', 'response_field'] as $field) {
            $settings[$field] = sanitize_text_field($settings[$field]);
            if ($settings[$field] === '' || $settings[$field] !== trim($input[$field] ?? $defaults[$field])) {
                return new WP_Error('n8n_field', __('Enter valid names for the n8n message, session ID, and response fields.', 'oc3-ai-lab'));
            }
        }
        if ($settings['message_field'] === $settings['session_id_field']
            || in_array('history', [$settings['message_field'], $settings['session_id_field']], true)) {
            return new WP_Error('n8n_field_collision', __('Message and session ID must use distinct field names. The history field is reserved.', 'oc3-ai-lab'));
        }

        $settings['timeout'] = filter_var($settings['timeout'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($settings['timeout'] === false) {
            return new WP_Error('n8n_timeout', __('Enter a positive whole number for the request timeout.', 'oc3-ai-lab'));
        }
        if ($memory === 'oc3') {
            $settings['max_history_messages'] = filter_var($settings['max_history_messages'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($settings['max_history_messages'] === false) {
                return new WP_Error('n8n_history', __('Enter a positive whole number for the maximum history messages.', 'oc3-ai-lab'));
            }
        } else {
            unset($settings['max_history_messages']);
        }

        if ($auth === 'header' && !OC3AiLab_N8n_Endpoint::isCredentialHeader($settings['header_name'])) {
            return new WP_Error('n8n_header', __('Enter a valid authentication header name that does not control HTTP routing or framing.', 'oc3-ai-lab'));
        }
        if ($auth === 'basic' && preg_match('/[:\x00-\x1f\x7f]/', $settings['basic_username'])) {
            return new WP_Error('n8n_basic_username', __('The Basic Auth username cannot contain a colon or control characters.', 'oc3-ai-lab'));
        }

        foreach ($this->credentialFields() as $mode => $field) {
            if ($mode !== $auth) {
                $settings[$field] = '';
            } elseif (preg_match('/[\x00-\x1f\x7f]/', $settings[$field])) {
                return new WP_Error('n8n_credential', __('Authentication credentials cannot contain control characters.', 'oc3-ai-lab'));
            }
        }

        if ($auth !== 'header') {
            unset($settings['header_name']);
        }
        if ($auth !== 'basic') {
            unset($settings['basic_username']);
        }
        return $settings;
    }

    public function storeChatBotOptions($stored, $provider, $hash, $data) {
        if ($provider !== self::PROVIDER || !$stored) {
            return $stored;
        }
        if ($this->pending_settings === null) {
            return false;
        }
        $settings = $this->pending_settings;
        $this->pending_settings = null;

        $model = $this->model();
        $options = $model->getRawChatBotOptions($hash);
        if (!$options) {
            return false;
        }
        $previous = (array) ($options[self::FORM_KEY] ?? []);

        // Keep blank credentials only when the saved webhook URL is unchanged.
        $credential = $this->credentialFields()[$settings['auth_type']] ?? null;
        if ($credential !== null && $settings[$credential] === ''
            && $settings['webhook_url'] === ($previous['webhook_url'] ?? '')) {
            $settings[$credential] = $previous[$credential] ?? '';
        }

        // Use the raw options so settings owned by other extensions keep their original types.
        return $model->updateChatBotOptions($hash, [
            'botprovider' => self::PROVIDER,
            'botprovider_label' => self::PROVIDER,
            self::FORM_KEY => array_replace($this->defaults(), $previous, $settings),
        ], $options, true) !== false;
    }

    public function chatSubmitRequest($result, $history, $params, $bot_id, $provider, $new_message) {
        if ($provider !== self::PROVIDER) {
            return $result;
        }

        // Visitor parameters never participate in destination, credential, or policy selection.
        $options = $this->model()->getRawChatBotOptions($bot_id);
        if (($options['botprovider_label'] ?? '') !== self::PROVIDER || !is_array($options[self::FORM_KEY] ?? null)) {
            return $this->chatError(503, __('This n8n chatbot has no webhook configuration.', 'oc3-ai-lab'));
        }
        $settings = $options[self::FORM_KEY] + $this->defaults();
        $payload = $this->messagePayload($settings, $new_message, $this->sessionId($bot_id));
        if ($settings['memory'] === 'oc3') {
            $turns = [];
            foreach ((array) $history as $turn) {
                if (is_array($turn) && in_array($turn['role'] ?? '', ['user', 'assistant'], true)
                    && is_string($turn['content'] ?? null)) {
                    $turns[] = ['role' => $turn['role'], 'content' => $turn['content']];
                }
            }
            // The classic view includes the current user message in its submitted history.
            if (end($turns) === ['role' => 'user', 'content' => $new_message]) {
                array_pop($turns);
            }
            $payload['history'] = array_slice($turns, -max(1, (int) $settings['max_history_messages']));
        }

        $reply = $this->readReply($settings, (new OC3AiLab_N8n_Endpoint())->post($settings, $payload));
        if (is_wp_error($reply)) {
            $this->logError($settings, $bot_id, 'chatbot', $reply);
            if ($reply->get_error_data()['plugin_status'] === 200) {
                return ['msg' => $reply->get_error_data()['empty_reply'], 'code' => 200, 'result' => 200];
            }
            return $this->chatError($reply->get_error_data()['plugin_status'], $reply->get_error_message());
        }
        $this->logDiscussionReply($bot_id, $new_message, $reply);
        return ['msg' => $reply, 'code' => 200, 'result' => 200];
    }

    private function logDiscussionReply($bot_hash, $message, $reply) {
        if (get_option('oc3ailab_log_conversation', 0) <= 0) {
            return;
        }

        $cookie = (int) get_option('oc3ailab_exclude_chatid_onshortcode', 0) === 1
            ? 'oc3ailab_chatid_' . $bot_hash : 'oc3ailab_chatid';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the complete opaque token without normalizing malformed values into valid IDs.
        $chat_id = isset($_COOKIE[$cookie]) && is_string($_COOKIE[$cookie]) ? wp_unslash($_COOKIE[$cookie]) : '';
        if (!preg_match('/\A[a-zA-Z0-9]{20}\z/', $chat_id)) {
            return;
        }

        global $wpdb;
        $previous = $wpdb->suppress_errors();
        try {
            $bot = $this->model()->getChatBotSettings($bot_hash);
            if (empty($bot->id) || $bot->hash_code !== $bot_hash || (int) $bot->type_of_chatbot !== 10000) {
                return;
            }

            require_once OC3AILAB_PATH . '/lib/models/ChatBotLogModel.php';
            $log = new OC3AiLab_ChatBotLogModel();
            $record = $log->getLogRecordByChatId($chat_id);
            if (empty($record->id)) {
                return;
            }
            $record = $log->getLogRecord($record->id, true);
            if (!$record || $record->chat_id !== $chat_id || (int) $record->id_assistant !== (int) $bot->id) {
                return;
            }

            // Read stored values before the model's display sanitization, and preserve the record metadata.
            $messages = json_decode((string) $record->messages);
            $parameters = json_decode((string) $record->parameters);
            if (!is_array($messages) || json_last_error() !== JSON_ERROR_NONE) {
                return;
            }
            $messages[] = ['role' => 'user', 'content' => $message];
            $messages[] = ['role' => 'assistant', 'content' => $reply];
            $log->updateLogRecord($record->id, array_replace((array) $record, [
                'messages' => $messages,
                'parameters' => $parameters,
            ]));
        } catch (Throwable $exception) {
            // Discussion logging must not change the successful chatbot reply.
        } finally {
            $wpdb->suppress_errors($previous);
        }
    }

    private function messagePayload(array $settings, $message, $session_id) {
        return [
            $settings['message_field'] => $message,
            $settings['session_id_field'] => $session_id,
        ];
    }

    private function replyError($status, $message, $code, $upstream_status = null, $description = null) {
        return new WP_Error($code, $message, [
            'plugin_status' => $status,
            'upstream_status' => $upstream_status,
            'description' => $description ?? $message,
        ]);
    }

    private function readReply(array $settings, $response, $test = false) {
        if (is_wp_error($response)) {
            $code = $response->get_error_code();
            $details = $response->get_error_data();
            $status = $this->upstreamStatus($details['upstream_status'] ?? null);
            switch ($code) {
                case 'n8n_url_policy':
                case 'n8n_private_disabled':
                    return $this->replyError(403, __('The n8n webhook was blocked by the outbound URL policy.', 'oc3-ai-lab'), $code, $status,
                        !empty($details['redirect']) ? __('The webhook redirect was blocked.', 'oc3-ai-lab') : $response->get_error_message());
                case 'n8n_unconfigured':
                case 'n8n_transport':
                    return $this->replyError(503, __('The n8n webhook is unavailable.', 'oc3-ai-lab'), $code, $status, $response->get_error_message());
                case 'n8n_dns':
                case 'n8n_network':
                    return $this->replyError(502, __('Could not connect to the n8n webhook.', 'oc3-ai-lab'), $code, $status, $response->get_error_message());
                default:
                    return $this->replyError(502, __('The n8n webhook request failed.', 'oc3-ai-lab'), $code, $status, $response->get_error_message());
            }
        }
        $status = $response['status'];
        if ($status < 200 || $status >= 300) {
            $message = $test && in_array($status, [401, 403], true)
                ? __('The n8n webhook rejected the configured authentication or denied access.', 'oc3-ai-lab')
                : __('The n8n webhook returned an unsuccessful status.', 'oc3-ai-lab');
            $reason = $this->upstreamStatus($status) !== null ? get_status_header_desc($status) : '';
            $description = $reason !== '' ? sprintf('HTTP %d %s', $status, $reason) : $message;
            return $this->replyError(502, $message, 'n8n_http_status', $status, $description);
        }
        $body = json_decode($response['body'], true);
        $invalid_reply = __('The n8n webhook did not return a valid reply.', 'oc3-ai-lab');
        if (json_last_error() !== JSON_ERROR_NONE) {
            $invalid_json = __('The n8n webhook returned invalid JSON.', 'oc3-ai-lab');
            return $this->replyError(502, $test ? $invalid_json : $invalid_reply, 'n8n_invalid_json', $status, $invalid_json);
        }
        if (!is_array($body) || !array_key_exists($settings['response_field'], $body)) {
            return $this->replyError(502, $invalid_reply, 'n8n_missing_output', $status,
                __('The response is missing the configured output field.', 'oc3-ai-lab'));
        }
        $reply = $body[$settings['response_field']];
        if (!is_string($reply) || trim($reply) === '') {
            return $this->replyError(502, $invalid_reply, is_string($reply) ? 'n8n_empty_output' : 'n8n_output_type', $status,
                __('The configured output must be a nonempty string.', 'oc3-ai-lab'));
        }
        $credential = $this->credentialFields()[$settings['auth_type']] ?? null;
        if ($credential !== null && is_string($settings[$credential]) && $settings[$credential] !== '') {
            $secrets = [$settings[$credential]];
            if ($settings['auth_type'] === 'basic') {
                $secrets[] = base64_encode($settings['basic_username'] . ':' . $settings[$credential]);
            }
            $reply = str_replace($secrets, '[redacted]', $reply);
        }
        // The classic view can render replies directly as HTML when Markdown is disabled.
        $reply = wp_kses($reply, []);
        if (trim($reply) === '') {
            $error = $this->replyError($test ? 502 : 200, __('The n8n webhook did not return a usable chatbot reply.', 'oc3-ai-lab'), 'n8n_empty_output', $status);
            $error->add_data($error->get_error_data() + ['empty_reply' => $reply]);
            return $error;
        }
        return $reply;
    }

    private function sessionId($bot_id) {
        $key = (int) get_option('oc3ailab_exclude_chatid_onshortcode', 0) === 1
            ? 'oc3ailab_chatid_' . $bot_id : 'oc3ailab_chatid';
        $chat_id = isset($_COOKIE[$key]) && is_string($_COOKIE[$key]) ? sanitize_text_field(wp_unslash($_COOKIE[$key])) : '';
        if (!preg_match('/\A[a-zA-Z0-9]{20}\z/', $chat_id)) {
            $chat_id = wp_generate_uuid4();
        }
        return hash_hmac('sha256', wp_json_encode([get_current_blog_id(), $bot_id, get_current_user_id(), $chat_id]), wp_salt('auth'));
    }

    private function chatError($status, $message) {
        return ['msg' => $message, 'code' => $status, 'result' => $status, 'response_api_error' => true];
    }

    public function getView($view, $data_par, $data_parameters, $provider) {
        if ($provider !== self::PROVIDER) {
            return $view;
        }
        require_once OC3AILAB_PATH . '/lib/models/ChatBotConversationModel.php';
        require_once OC3AILAB_PATH . '/views/frontend/chatbot/ChatBotClassicHistoryView.php';
        return (new OC3AiLab_ChatBotClassicHistoryView())->render($data_par, $data_parameters);
    }
}

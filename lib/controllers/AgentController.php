<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_AgentController')) {

    class OC3AiLab_AgentController extends OC3AiLab_BaseController {

        const OPT_KEY = OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key';

        public function __construct() {

            add_shortcode('oc3ailab_chatkit_widget', array($this, 'chatkitShortcode'));
            add_action('rest_api_init', [$this, 'registerRoutes']);
            add_action('wp_enqueue_scripts', [$this, 'registerScripts']);
        }

        public function registerRoutes() {
            register_rest_route('oc3ailabchatkit/v1', '/token', [
                'methods' => 'POST',
                'permission_callback' => '__return_true',
                'callback' => [$this, 'issueClientToken'],
            ]);
        }

        public function issueClientToken(WP_REST_Request $req) {
            // Optional hardening: check a nonce from headers/body, throttle, restrict origin, etc.
            $session = $this->openaiChatkitSessionCreate($req);
            if (is_wp_error($session))
                return $session;

            return rest_ensure_response([
                'client_secret' => $session['client_secret'] ?? null,
                'client_token' => $session['client_token'] ?? null,
                'expires_at' => $session['expires_at'] ?? null,
            ]);
        }

        private function openaiChatkitSessionCreate($req) {
            $api_key = get_option(self::OPT_KEY, '');

            if (!$api_key) {
                return new WP_Error('no_api_key', 'OpenAI API key not configured', ['status' => 500]);
            }
            $params = $req->get_json_params();
            if (empty($params)) {
                $params = $req->get_body_params();
            }
            $workflow_id = isset($params['workflow_id']) ? sanitize_text_field($params['workflow_id']) : '';
            $allow_upload = !empty($params['allow_upload']) ? (int) $params['allow_upload'] : 0;

            $endpoint = 'https://api.openai.com/v1/chatkit/sessions'; // 
            $wp_user = wp_get_current_user();
            if ($wp_user && $wp_user->ID) {
                $user_id = 'wp:' . (int) $wp_user->ID;
            } else {
                $token = function_exists('wp_get_session_token') ? (wp_get_session_token() ?: wp_generate_password(20)) : wp_generate_password(20);
                $remote_addr = '';
                if (isset($_SERVER['REMOTE_ADDR'])) {
                    $remote_addr = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
                }

                $user_agent = '';
                if (isset($_SERVER['HTTP_USER_AGENT'])) {
                    $user_agent = sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']));
                }

                $finger = $token . '|' . $remote_addr . '|' . $user_agent;

                $user_id = 'anon:' . substr(hash_hmac('sha256', $finger, wp_salt()), 0, 16);
            }

            $payload = [
                'user' => $user_id,
                'workflow' => ['id' => $workflow_id],
            ];

            if ($allow_upload === 1) {
                $payload['chatkit_configuration'] = [
                    'file_upload' => [
                        'enabled' => true,
                    ],
                ];
            }


            $args = [
                'method' => 'POST',
                'headers' => [
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type' => 'application/json',
                    'OpenAI-Beta' => 'chatkit_beta=v1',
                ],
                'body' => wp_json_encode($payload),
                'timeout' => 20,
            ];

            $resp = wp_remote_post($endpoint, $args);

            if (is_wp_error($resp)) {
                return new WP_Error('http_error', $resp->get_error_message(), ['status' => 500]);
            }

            $code = wp_remote_retrieve_response_code($resp);
            $body = wp_remote_retrieve_body($resp);

            if ($code < 200 || $code >= 300) {
                return new WP_Error('openai_error', $body ?: 'Non-2xx from OpenAI', ['status' => $code]);
            }

            $json = json_decode($body, true);
            if (!is_array($json)) {
                return new WP_Error('json_error', 'Invalid JSON from OpenAI', ['status' => 500]);
            }

            // Expect fields like client_secret / client_token / expires_at, per the ChatKit auth guide.
            return $json;
        }

        public function registerScripts() {
            // ChatKit web component
            wp_enqueue_script('openai-chatkit', 'https://cdn.platform.openai.com/deployments/chatkit/chatkit.js', [], null, true);

            wp_register_script('chatkit-widget', OC3AILAB_URL . '/views/frontend/resources/js/chatkit-widget.js', [], '1.18', true);
            wp_localize_script('chatkit-widget', 'CHATKIT_WIDGET', [
                'tokenEndpoint' => rest_url('oc3ailabchatkit/v1/token'), //
                'defaults' => get_option('oc3al_chatkit_widget_default_options', ''),
            ]);
            wp_register_style(
                    'chatkit-widget',
                    OC3AILAB_URL . '/views/frontend/resources/css/chatkit-widget.css',
                    [],
                    '1.0.0'
            );
            // Optional custom CSS from admin (ONE option, ONE handle)
            $css = trim(get_option('oc3al_chatkit_widget_custom_css', ''));
            if ($css !== '') {
                wp_add_inline_style('chatkit-widget', $css);
            }
        }

        public function chatkitShortcode($atts = [], $content = '') {

            wp_enqueue_script('chatkit-widget');
            wp_enqueue_style('chatkit-widget');

            $defaults = [
                'mode' => 'inline', // inline | bubble | modal
                'position' => 'br', // tl | tr | bl | br (for bubble)
                'label' => 'Chat', // launcher text (bubble + modal)
                'icon' => '', // optional icon URL
                'panel_width' => '380px', // bubble panel size
                'panel_height' => '560px',
                'workflow' => null,
                // host-shell tuning
                'launcher_bg' => '',
                'launcher_color' => '',
                'launcher_shadow' => '', // "0" to disable box-shadow
                'start_open' => '', // "1" to auto-open bubble/modal
                'hide_on_mobile' => '', // "1" to hide on small screens
                'z_index' => '',
                'id' => 'chatkit-root-' . wp_generate_uuid4(),
                'allow_upload' => '',
                'class' => 'chatkit-wrapper',
                    // we no longer accept per-shortcode options; global JSON only
            ];

            $atts = shortcode_atts($defaults, $atts, 'chatkit_widget');

            // Load JSON from settings (already JSON or JS-like converted to JSON)
            $global_json = (string) get_option('oc3al_chatkit_widget_default_options', '');
            $options_json = null;

            if ($global_json !== '') {
                $decoded = json_decode($global_json, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $options_json = wp_json_encode(
                            $decoded,
                            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                    );
                }
            }

            // Build data payload
            $data = [
                'options' => $options_json,
                'mode' => $atts['mode'],
                'position' => $atts['position'],
                'label' => $atts['label'],
                'icon' => $atts['icon'],
                'panelWidth' => $atts['panel_width'],
                'panelHeight' => $atts['panel_height'],
                'workflow' => $atts['workflow'] ? trim((string) $atts['workflow']) : null,
                'launcherBg' => $atts['launcher_bg'],
                'launcherColor' => $atts['launcher_color'],
                'launcherShadow' => $atts['launcher_shadow'],
                'startOpen' => $atts['start_open'],
                'hideOnMobile' => $atts['hide_on_mobile'],
                'allowUpload' => $atts['allow_upload'],
                'zIndex' => $atts['z_index'],
            ];

            // Remove empty/null values (same logic as you had)
            $data = array_filter($data, function ($v) {
                return $v !== null && $v !== '';
            });

            /**
             * Filter: allow modifying the payload before encoding.
             *
             * @param array  $data   The payload to be JSON encoded.
             * @param array  $atts   Parsed shortcode attributes.
             * @param string $content Shortcode content (usually empty).
             */
            $data = apply_filters('oc3al_chatkit_widget_shortcode_data', $data, $atts, $content);

            // Encode for HTML attribute
            $html_data = esc_attr(wp_json_encode($data));

            // Default HTML (as today)
            $html = '<div id="' . esc_attr($atts['id']) . '" class="' . esc_attr($atts['class']) . '" data-chatkit-options="' . $html_data . '"></div>';

            /**
             * Filter: allow overriding the final HTML output.
             *
             * @param string $html       Final HTML string.
             * @param array  $data       Payload array (already filtered).
             * @param array  $atts       Parsed shortcode attributes.
             * @param string $content    Shortcode content.
             * @param string $html_data  Encoded JSON attribute (escaped).
             */
            $html = apply_filters('oc3al_chatkit_widget_shortcode_html', $html, $data, $atts, $content, $html_data);

            return $html;
        }
    }

}

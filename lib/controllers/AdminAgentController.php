<?php
if ( ! defined( 'ABSPATH' ) ) exit;




if (!class_exists('OC3AiLab_AdminAgentController')) {

    class OC3AiLab_AdminAgentController extends OC3AiLab_BaseController {


        
        public function __construct() {
            
            if (!class_exists('OC3AiLab_ChatBotUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/ChatBotUtils.php';
            }
            $this->load_model('AgentModel');
            
            add_action('wp_ajax_oc3al_save_presets', [$this, 'processPreset']);
            add_action('admin_post_oc3al_store_chatkit', [$this, 'processChatkitSubmit']);
            
        }

        public function registerAdminMenu() {

            
        }
        
        
        public function processChatkitSubmit() {
            
            $redirect_url = admin_url('admin.php?page=oc3ailab_agent');
            $r = ['code'=>404,'error_msg'=>'','id'=>''
            ,'created_at' =>'','name' =>'','description'=>''];
            
            if (!isset($_SERVER['REQUEST_METHOD']) || ('POST' !== $_SERVER['REQUEST_METHOD'])) {
                wp_redirect(esc_url($redirect_url));
                exit;
            }

            
            
            $nonce = OC3AILAB_PREFIX_SHORT . 'chatbot_chatkit_nonce';

            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 0) {
                $r['code'] = 403;
                $r['error_msg'] = 'Access denied';
                $resp = serialize($r);
                $this->updateChatkitInfoDb($resp);
                wp_redirect(esc_url($redirect_url));
                exit;
            }
            
            $chatkit_widget_default_options = isset($_POST['chatkit_widget_default_options']) || strlen(sanitize_textarea_field(wp_unslash($_POST['chatkit_widget_default_options']))) > 0?$this->sanitizeDefaultOptions(sanitize_textarea_field(wp_unslash($_POST['chatkit_widget_default_options']))):'{}';
            update_option('oc3al_chatkit_widget_default_options', $chatkit_widget_default_options);
                
            //[chatkit_widget_custom_css]	string	"openai-chatkit{display:block;min-height:560px;border-radius:14px;overflow:hidden;}"	
            $chatkit_widget_custom_css = isset($_POST['chatkit_widget_custom_css']) || strlen(sanitize_text_field(wp_unslash($_POST['chatkit_widget_custom_css']))) > 0?$this->sanitizeCustomCss($_POST['chatkit_widget_custom_css']):'';
            update_option('oc3al_chatkit_widget_custom_css', $chatkit_widget_custom_css);
                
            //chatkit_widget_presets
            //$chatkit_widget_presets = isset($_POST['chatkit_widget_presets']) || strlen(sanitize_text_field(wp_unslash($_POST['chatkit_widget_presets']))) > 0?$this->sanitizeCustomCss($_POST['chatkit_widget_presets']):'[]';
            //update_option('oc3al_chatkit_widget_presets', $chatkit_widget_presets);
            
            
            wp_redirect(esc_url($redirect_url));
            exit;
            
        }
        
        function sanitizeCustomCss($value){
            
            if ( is_array( $value ) ) {
                $value = implode( "\n", $value );
            }
            $value = (string) $value;

            // No stripslashes() – use wp_unslash if WordPress has magic quotes involved.
            $value = wp_unslash( $value );

            return trim( $value );
            
        }
        
        public function sanitizeDefaultOptions($value){
            
            $value = trim((string)$value);

            if ($value === '') {
                return '';
            }

            // 1) FIRST TRY: is it already valid JSON?
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                // Strip unwanted "api" key
                if (isset($decoded['api'])) {
                    unset($decoded['api']);
                }

                return wp_json_encode(
                    $decoded,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                );
            }

            // 2) OTHERWISE: treat it as JS-like object → convert
            $json = $this->chatkitJsObjectToJson($value);
            //var_dump($json);
            //die();
            $decoded = json_decode($json, true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                add_settings_error(
                    'oc3al_chatkit_widget_default_options',
                    'oc3al_chatkit_widget_default_options_json_error',
                    'Invalid ChatKit options (neither JSON nor JS-like object). Last change was not saved.',
                    'error'
                );
                return get_option('oc3al_chatkit_widget_default_options', '');
            }

            // Strip unwanted api
            if (isset($decoded['api'])) {
                unset($decoded['api']);
            }

            return wp_json_encode(
                $decoded,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }
        
        function  chatkitJsObjectToJson(string $js): string {
        // 1. Remove JS comments
        // Line comments
        $js = preg_replace('#//.*#', '', $js);
        // Block comments
        $js = preg_replace('#/\*.*?\*/#s', '', $js);

        // 2. Replace single-quoted strings with double-quoted strings
        // This is a simple heuristic, good enough for Playground snippets.
        $js = preg_replace_callback(
            "/'([^'\\\\]*(?:\\\\.[^'\\\\]*)*)'/",
            function ($m) {
                $str = $m[1];
                // Escape existing double quotes inside the string
                $str = str_replace('"', '\"', $str);
                return '"' . $str . '"';
            },
            $js
        );

        // 3. Quote unquoted keys: theme: { ... } → "theme": { ... }
        // We try to avoid touching already-quoted keys.
        $js = preg_replace('/([a-zA-Z0-9_]+)\s*:/', '"$1":', $js);

        // 4. Remove trailing commas in objects/arrays: { "a": 1, } → { "a": 1 }
        $js = preg_replace('/,\s*([}\]])/', '$1', $js);

        // 5. Trim whitespace
        $js = trim($js);

        return $js;
    }
    
        function sanitizeWidgetPresets($raw) {

            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
            } else {
                $decoded = $raw;
            }
            if (!is_array($decoded)) {
                return [];
            }

            $clean = [];
            foreach ($decoded as $key => $preset) {
                $key = sanitize_key($key);
                if (!$key) continue;

                $label = isset($preset['label']) ? sanitize_text_field($preset['label']) : '';
                $json  = isset($preset['json']) ? (string) $preset['json'] : '';

                if ($label === '' || $json === '') continue;
                $clean[$key] = [
                    'label' => $label,
                    'json'  => $json,
                ];
            }
            return $clean;
        }
        
        public function updateChatkitInfoDb($info){
            
        }
        
        public function processPreset() {
            
            if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( $_POST['nonce'], 'chatkit_save_presets' ) ) {
        wp_send_json_error( [
            'message' => 'Invalid nonce.',
        ], 400 );
    }
    
    // Capability check
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error( [
            'message' => 'You do not have permission to save presets.',
        ], 403 );
    }
    
    $name = isset($_POST['name']) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
    $json = isset($_POST['json']) ? wp_unslash( $_POST['json'] ) : '';
    
    if ( $name === '' ) {
        wp_send_json_error( [
            'message' => 'Preset name is required.',
        ], 400 );
    }

    if ( $json === '' ) {
        wp_send_json_error( [
            'message' => 'JSON is empty.',
        ], 400 );
    }

    // Optional: validate JSON (do NOT modify, just check)
    $decoded = json_decode( $json, true );
    if ( json_last_error() !== JSON_ERROR_NONE ) {
        // You could reject here instead of allowing
        // wp_send_json_error( [ 'message' => 'Invalid JSON: ' . json_last_error_msg() ], 400 );
    }

    // Existing custom presets from DB
    $presets = get_option( 'oc3al_chatkit_widget_presets', [] );
    if ( ! is_array( $presets ) ) {
        $presets = [];
    }


    $builtin = OC3AiLab_Utils::chatkitGetBuiltinPresets();

    $builtin_keys = array_keys( $builtin );

    // Slugify name -> base key
    $base_key = sanitize_key( preg_replace( '/[^a-z0-9]+/i', '-', strtolower( $name ) ) );
    if ( $base_key === '' ) {
        $base_key = 'preset';
    }

    // Ensure uniqueness among builtin + existing presets
    $all_keys = array_merge( $builtin_keys, array_keys( $presets ) );
    $key      = $base_key;
    $i        = 2;

    while ( in_array( $key, $all_keys, true ) ) {
        $key = $base_key . '-' . $i;
        $i++;
    }

    // Store/overwrite in custom presets
    $presets[ $key ] = [
        'label' => $name,
        'json'  => $json,
    ];

    update_option( 'oc3al_chatkit_widget_presets', $presets );

    wp_send_json_success( [
        'key'     => $key,
        'label'   => $name,
        'json'    => $json,
        'presets' => $presets,
    ] );
            
        }
        
        


        function showMainView(){
            $this->showChatbotSettings();
        }
        
        function showChatbotSettings() {
            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                return;
            }
            

            $conf_contr = $this;
            $default_bot = [];
            $conf_contr->load_view('backend/agent/agent', ['default_bot' => $default_bot]);
            
            $conf_contr->render();
        }

        

    }

}

<?php
if (!defined('ABSPATH'))
    exit;

if (!class_exists('Oc3ailab_AgentUtils')) {

    class Oc3ailab_AgentUtils {
        /*
          retrieves list of models from option table that are used in Edit tab of metabox
         * returns models in format [1=>'gpt-4o',2=>'gpt-3.5-turbo-16k'....];
         *          */

        public static $nonce_action_admin = 'oc3ailab_create_task_admin';
        public static $nonce_action_frontend = 'oc3ailab_create_task_frontend';
        // These limits are meant for MAX *OUTPUT* size (completion), not context window.
// They are stored as "max words" because  code converts words -> tokens.
// Assumption: English tokens ≈ words * 1.33  (so words ≈ floor(tokens / 1.33))

        
        public static $openai_model_max_words = [
            // GPT-5 family (128,000 max output tokens)
            'gpt-5' => 96240,
            'gpt-5-mini' => 96240,
            'gpt-5-nano' => 96240,
            // GPT-4o family (16,384 max output tokens)
            'gpt-4o' => 12318,
            'gpt-4o-mini' => 12318,
            // GPT-4 Turbo (commonly 4,096 max output tokens)
            'gpt-4-turbo' => 3079,
            // GPT-4 (8,192 max output tokens)
            'gpt-4' => 6159,
            'gpt-4-32k' => 6159,
            // GPT-3.5 Turbo (4,096 max output tokens)
            'gpt-3.5-turbo' => 3079,
            'gpt-3.5-turbo-0301' => 3079,
            // Legacy completion models (conservative)
            'text-davinci-003' => 3079,
            'text-curie-001' => 1539,
            'text-babbage-001' => 1539,
            'text-ada-001' => 1539,
        ];
// Max chars derived from the old ratio  used (~5.33 chars/word).
// This is an estimate, but it stays consistent with  previous approach.
        public static $openai_model_max_chars = [
            'gpt-5' => 512959,
            'gpt-5-mini' => 512959,
            'gpt-5-nano' => 512959,
            'gpt-4o' => 65654,
            'gpt-4o-mini' => 65654,
            'gpt-4-turbo' => 16411,
            'gpt-4' => 32827,
            'gpt-4-32k' => 32827,
            'gpt-3.5-turbo' => 16411,
            'gpt-3.5-turbo-0301' => 16411,
            'text-davinci-003' => 16411,
            'text-curie-001' => 8202,
            'text-babbage-001' => 8202,
            'text-ada-001' => 8202,
        ];
        public static $language_token_ratio = [
            'English' => 1.00,
            'Spanish' => 1.05,
            'Portuguese' => 1.05,
            'French' => 1.10,
            'German' => 1.10,
            'Italian' => 1.10,
            'Turkish' => 1.15,
            'Polish' => 1.20,
            'Russian' => 1.30,
            'Ukrainian' => 1.30,
            'Hindi' => 1.35,
            'Urdu' => 1.35,
            'Vietnamese' => 1.40,
            'Javanese' => 1.50,
            'Korean' => 1.60,
            'Chinese' => 1.70, // Simplified Mandarin
            'Japanese' => 1.80,
            'Arabic' => 1.80,
            'Bengali' => 1.90,
            'Punjabi' => 1.90,
            'Telugu' => 1.90,
            'Marathi' => 1.90,
            'Tamil' => 1.90,
            'Malayalam' => 1.90,
            'Indonesian' => 1.10,
            'Thai' => 1.60,
        ];

        public static $xai_model_max_tokens = [
            'grok-3' => 131072,
            'grok-2-vision-1212' => 32768,
            'grok-3-mini' => 131072,
            'grok-4-fast-non-reasoning' => 1500000,
            'grok-4-fast-reasoning' => 1500000,
            'grok-4-1-fast-non-reasoning' => 1500000,
            'grok-4-1-fast-reasoning' => 1500000,
            ];
        
        public static $xai_model_max_words = [
            'grok-3' => 90000,
            'grok-2-vision-1212' => 28000,
            'grok-3-mini' => 90000,
            'grok-4-fast-non-reasoning' => 1000000,
            'grok-4-fast-reasoning' => 1000000,
            'grok-4-1-fast-non-reasoning' => 1000000,
            'grok-4-1-fast-reasoning' => 1000000,
            ];
        
        public static $claude_model_max_words = [
            'claude-opus-4-6' => 90000,
            'claude-opus-4-5' =>  45000,
            'claude-opus-4-20250514' =>  22000,
            'claude-sonnet-4-5' => 45000,
            'claude-sonnet-4-20250514' =>  45000,
            'claude-haiku-4-5'  => 45000,
            'claude-3-7-sonnet-latest' =>  45000,
            'claude-3-5-sonnet-latest' =>   3000,
            'claude-3-5-sonnet-20241022' => 3000,
            'claude-3-5-sonnet-20240620' => 3000,
            'claude-3-sonnet-20240229' => 3000,
            'claude-3-opus-latest' => 3000,
            'claude-3-5-haiku-20241022' => 6000,
            'claude-3-haiku-20240307' => 3000,
            ];
        
        public static $claude_model_max_tokens = [
            'claude-opus-4-6' => 128000,
            'claude-opus-4-5' =>  64000,
            'claude-opus-4-20250514' => 32000,
            'claude-sonnet-4-5' => 64000,
            'claude-sonnet-4-20250514' =>  64000,
            'claude-haiku-4-5'  => 64000,
            'claude-3-7-sonnet-latest' => 64000,
            'claude-3-5-sonnet-latest' =>  4096,
            'claude-3-5-sonnet-20241022' =>  4096,
            'claude-3-5-sonnet-20240620' =>  4096,
            'claude-3-sonnet-20240229' =>  4096,
            'claude-3-opus-latest' => 4096,
            'claude-3-5-haiku-20241022' => 8192,
            'claude-3-haiku-20240307' =>  4096];
    
        
        
        public static $deepseek_model_max_words = [
            'deepseek-chat' => 22000
            ];
        
        public static $deepseek_model_max_tokens = [
            'deepseek-chat' => 32000
            ];
        public static function get_models() {

            return OC3AiLab_ChatBotUtils::getModels();
        }
        
        public static function get_models_by_provider($pid = 1) {
            switch($pid){
                case 1:
                    return OC3AiLab_ChatBotUtils::getModels();

                case 2:
                    return [
            'grok-3' => 'grok-3',
            'grok-2-vision-1212' => 'grok-2-vision-1212',
            'grok-3-mini' => 'grok-3-mini',
            'grok-4-fast-non-reasoning' => 'grok-4-fast-non-reasoning',
            'grok-4-fast-reasoning' => 'grok-4-fast-reasoning',
            'grok-4-1-fast-non-reasoning' => 'grok-4-1-fast-non-reasoning',
            'grok-4-1-fast-reasoning' => 'grok-4-1-fast-reasoning'
                        ];

                case 3:
                    return ['deepseek-chat'];
                    

                case 4:
                    return ['claude-opus-4-6' =>  'claude-opus-4-6',
                            'claude-opus-4-5' =>  'claude-opus-4-5',
                            'claude-opus-4-20250514' =>  'claude-opus-4-20250514',
                            'claude-sonnet-4-5' =>  'claude-sonnet-4-5',
                            'claude-sonnet-4-20250514' =>  'claude-sonnet-4-20250514',
                            'claude-haiku-4-5' =>  'claude-haiku-4-5',
                            'claude-3-7-sonnet-latest' =>  'claude-3-7-sonnet-latest',
                            'claude-3-5-sonnet-latest' =>   'claude-3-5-sonnet-latest',
                            'claude-3-5-sonnet-20241022' => 'claude-3-5-sonnet-20241022',
                            'claude-3-5-sonnet-20240620' => 'claude-3-5-sonnet-20240620',
                            'claude-3-sonnet-20240229' => 'claude-3-sonnet-20240229',
                            'claude-3-opus-latest' => 'claude-3-opus-latest',
                            'claude-3-5-haiku-20241022' => 'claude-3-5-haiku-20241022',
                            'claude-3-haiku-20240307' => 'claude-3-haiku-20240307'];

            }
            
            return ['0'=>'unknown'];
        }
        
        public static function get_providers(){
            return ['1'=>'OpenAI','2'=>'xAI','3'=>'DeepSeek','4'=>'Claude'];
        }

        public static function call_llm_request($call_obj,$provider){
            
            if(!class_exists('Oc3ailab_ToolRunner')){
                require_once OC3AILAB_PATH . '/lib/agents/core/ToolRunner.php';
            }
            switch($provider){
                case 1:return Oc3ailab_ToolRunner::run_tool('call_openai', $call_obj);
                case 2:return Oc3ailab_ToolRunner::run_tool('call_xai', $call_obj);
                case 3:return Oc3ailab_ToolRunner::run_tool('call_deepseek', $call_obj);
                case 4:return Oc3ailab_ToolRunner::run_tool('call_claude', $call_obj);
                    
            }
            
            return Oc3ailab_ToolRunner::run_tool('call_openai', $call_obj);

        }
        
        
        /*
          retrieves list of models from option table that are used in Edit tab of metabox
         * returns models in format ['gpt-3.5-turbo','gpt-3.5-turbo-16k'];;
         *          */

        public static function get_model_texts() {

            $edit_models = [];
            $gpt_models = unserialize(get_option('oc3ailab_chatgpt_models', []));
            foreach ($gpt_models as $mkey => $mval) {
                if ($mval == 3) {
                    $edit_models[] = sanitize_text_field($mkey);
                }
            }
            return $edit_models; //['gpt-3.5-turbo','gpt-3.5-turbo-16k'];
        }

        public static function update_agent_meta($meta, $update = false) {
            
        }

        public static function get_manifest_json($json_file = '') {

            require_once dirname(__DIR__) . '/classes/class-oc3ailab-json-validator-service.php';
            // e.g., in  admin import handler:
            if (strtolower(pathinfo($json_file, PATHINFO_EXTENSION)) !== 'json') {
                return new WP_Error('wpjson.bad_ext', 'Manifest must have a .json extension.');
            }

            $schema = self::get_manifest_schema();

            $validator = new Oc3ailab_JsonValidatorService();
            $manifest_path = $json_file;

            $result = $validator->read_and_sanitize($manifest_path, $schema, [
                'max_bytes' => 256 * 1024,
                'require_mime' => false,
                'assoc' => true,
            ]);

            // Ensure the ToS text file exists and is inside the agent dir



            if (is_wp_error($result)) {
                wp_die('Manifest error: ' . esc_html($result->get_error_message()));
            }

            $tos_path = $validator->assert_tos_text_file_exists($result, $manifest_path);
            /* if ( is_wp_error($tos_path) ) {
              wp_die('TOS file error: ' . $tos_path->get_error_message());
              } */

            /*
              $result = $validator->fill_tos_hash($result, $manifest_path);
              if ( is_wp_error($result) ) {
              wp_die('ToS error: ' . $result->get_error_message());
              } */


            return $result;
        }

        public static function read_manifest(string $path): array {
            if (!file_exists($path) || !is_readable($path)) {
                return [];
            }

            $json = file_get_contents($path);
            if ($json === false) {
                return [];
            }

            $data = json_decode($json, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return [];
            }

            return $data;
        }

        public static function validate_manifest(array $m): bool {
            return
                    isset($m['agent_class'], $m['version'], $m['step_plan']) && is_array($m['step_plan']);
        }

        public static function get_manifest_schema() {
            return [
                'type' => 'object',
                'required' => ['agent_class', 'agent_label', 'version', 'step_plan', 'tos', 'scopes', 'risk_notes'],
                'additionalProperties' => true,
                'properties' => [
                    'agent_class' => ['type' => 'string', 'pattern' => '^Oc3ailab_[A-Za-z][A-Za-z0-9_]*$'],
                    'agent_label' => ['type' => 'string'],
                    'version' => ['type' => 'string', 'pattern' => '^\d+\.\d+\.\d+$'],
                    'step_plan' => ['type' => 'array', 'items' => ['type' => 'string', 'pattern' => '^[a-z][a-z0-9_]*$']],
                    'tos' => [
                        'type' => 'object', 'required' => ['version', 'content_file'],
                        'properties' => [
                            'version' => ['type' => 'string', 'pattern' => '^\d+\.\d+\.\d+$'],
                            'hash' => ['type' => 'string', 'pattern' => '^$|^[0-9a-fA-F]{64}$'],
                            'content_file' => ['type' => 'string', 'pattern' => '^[\w\-/\.]+\.txt$'],
                        ],
                        'additionalProperties' => false,
                    ],
                    'scopes' => ['type' => 'array', 'items' => ['type' => 'string', 'pattern' => '^(read:(posts|external_url)|net:outbound\[[^\]]+\]|fs:write\[[^\]]+\])$']],
                    'risk_notes' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
            ];
        }

        public static function get_agent_by_class($class_name = '') {
            if (class_exists($class_name) && method_exists($class_name, 'get_meta')) {
                return $class_name::get_meta();
            }
            return [];
        }

        /**
         * Safe filepath resolver limited to a base directory.
         * Returns absolute realpath or WP_Error.
         */
        public static function sanitize_filepath2(string $path, string $base_dir) {
            $path = wp_normalize_path($path);
            $path = str_replace("\0", '', $path);
            $path = trim($path);
            $path = preg_replace('#/+#', '/', $path);

            $base = wp_normalize_path(untrailingslashit($base_dir));
            $real = realpath($base . '/' . ltrim($path, '/'));
            if (!$real) {
                return new WP_Error('invalid_path', 'Path does not exist.');
            }
            $real = wp_normalize_path($real);
            if (strpos($real, $base . '/') !== 0 && $real !== $base) {
                return new WP_Error('invalid_path', 'Path is outside the allowed directory.');
            }
            return $real;
        }

        public static function sanitize_filepath($path, $base_dir = null) {
            // Normalize directory separators
            $path = wp_normalize_path($path);

            // Remove any null bytes
            $path = str_replace("\0", '', $path);

            // Trim leading/trailing whitespace
            $path = trim($path);

            // Collapse multiple slashes
            $path = preg_replace('#/+#', '/', $path);

            // Resolve to absolute path if base_dir provided
            if ($base_dir) {
                $base_dir = wp_normalize_path(untrailingslashit($base_dir));
                $real = realpath($base_dir . '/' . ltrim($path, '/'));

                if (!$real) {
                    return ''; // new WP_Error( 'invalid_path', 'Path does not exist.' );
                }

                // Make sure it stays inside base_dir
                if (strpos($real, $base_dir) !== 0) {
                    return ''; // new WP_Error( 'invalid_path', 'Path is outside the allowed directory.' );
                }

                return $real;
            }

            return $path;
        }

        public static function get_wpadmin_roles() {

            $oc3ailab_users_with_caps = get_editable_roles();
            $oc3ailab_user_roles = [];
            foreach ($oc3ailab_users_with_caps as $role_n => $role_obj) {
                if (!get_role($role_n)->has_cap('edit_posts')) {
                    continue;
                }
                $oc3ailab_user_roles[] = $role_n;
            }
            return $oc3ailab_user_roles;
        }

        public static function get_frontend_roles() {

            $oc3ailab_users_with_caps = get_editable_roles();
            $oc3ailab_user_roles = [];
            foreach ($oc3ailab_users_with_caps as $role_n => $role_obj) {

                $oc3ailab_user_roles[] = $role_n;
            }
            return $oc3ailab_user_roles;
        }

        public static function check_task_access($id_task = 0, $id_user = 0) {

            if (current_user_can('manage_options')) {
                return true;
            }
            return self::check_access();
        }

        public static function check_tasks_access() {

            if (current_user_can('manage_options')) {
                return true;
            }
            return self::check_access();
        }

        public static function check_is_fronend_ajax_request() {

            if (defined('DOING_AJAX') && DOING_AJAX) {
                return true;
            }
            return false;
        }

        public static function check_access() {
            // Always allow admins
            if (current_user_can('manage_options')) {
                return true;
            }

            // Case: AJAX request
            if (defined('DOING_AJAX') && DOING_AJAX) {
                // Determine if it's a frontend AJAX call
                if (self::is_ajax_from_frontend()) {
                    return self::check_frontend_access();
                } else {
                    return self::check_admin_access();
                }
            }

            // Case: Admin screen
            if (is_admin()) {
                return self::check_admin_access();
            }

            // Case: Frontend screen
            return self::check_frontend_access();
        }

        public static function is_ajax_from_frontend(): bool {
            // Heuristic: no referer or referer points outside wp-admin
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            return strpos($referer, '/wp-admin/') === false;
        }

        public static function check_admin_access() {

            $edrole = get_option('oc3ailab_admin_tasks_queue_access', 'editor');

            return self::check_caps($edrole);
        }

        public static function check_frontend_access() {

            $role = get_option('oc3ailab_front_tasks_queue_access', 'contributor');

            return self::check_caps($role);
        }

        /* checks if current user has necessary role */

        public static function check_caps($neccesary_role) {


            $curuser = wp_get_current_user();
            $curroles = (array) $curuser->roles;
            if (!is_array($curroles) || count($curroles) <= 0) {
                return false;
            }
            $curcaps = get_role($curroles[0])->capabilities;
            $caps = get_role($neccesary_role)->capabilities;

            foreach ($caps as $cap => $val) {
                if ($val == false) {
                    continue;
                }
                if (!array_key_exists($cap, $curcaps)) {
                    return false;
                }
                if ($curcaps[$cap] == false) {
                    return false;
                }
            }
            return true;
        }

        public static function sanitize_array_models(&$models_array = []) {

            $models_array = array_map('sanitize_text_field', $models_array);
            foreach ($models_array as $key => $iv) {
                $models_array[$key] = (int) $iv;
            }

            return $models_array;
        }

        public static function get_token($length) {
            $token = "";
            $codeAlphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
            $codeAlphabet .= "abcdefghijklmnopqrstuvwxyz";
            $codeAlphabet .= "0123456789";
            $max = strlen($codeAlphabet); // edited

            for ($i = 0; $i < $length; $i++) {
                $token .= $codeAlphabet[self::crypto_rand_secure(0, $max - 1)];
            }

            return $token;
        }

        public static function crypto_rand_secure($min, $max) {
            $range = $max - $min;
            if ($range < 1) {
                return $min; // not so random...
            }
            $log = ceil(log($range, 2));
            $bytes = (int) ($log / 8) + 1; // length in bytes
            $bits = (int) $log + 1; // length in bits
            $filter = (int) (1 << $bits) - 1; // set all lower bits to 1
            do {
                $rnd = hexdec(bin2hex(openssl_random_pseudo_bytes($bytes)));
                $rnd = $rnd & $filter; // discard irrelevant bits
            } while ($rnd > $range);
            return $min + $rnd;
        }

        public static function store_file($targetDir) {
            global $wp_filesystem;

            // Initialize WP_Filesystem
            if (!function_exists('request_filesystem_credentials')) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            if (!WP_Filesystem()) {
                return '';
            }

            if (!isset($_FILES) || !is_array($_FILES) || !isset($_FILES['oc3ailab_chatbot_config_database'])) {
                return '';
            }


            if (!isset($_FILES['oc3ailab_chatbot_config_database']['error']) || !isset($_FILES['oc3ailab_chatbot_config_database']['name']) || !isset($_FILES['oc3ailab_chatbot_config_database']['size']) || !isset($_FILES['oc3ailab_chatbot_config_database']['tmp_name'])) {
                return '';
            }

            $chunk = isset($_REQUEST["chunk"]) ? (int) $_REQUEST["chunk"] : 0;
            $name = sanitize_file_name($_FILES['oc3ailab_chatbot_config_database']['name']);
            if (strlen($name) == 0) {
                return '';
            }

            $finfo = pathinfo($name);

            if (is_array($finfo)) {
                $fname = sanitize_file_name($finfo['filename']);
                $fext = $finfo['extension'];
                if (!self::check_allowed_filesearch_extensions($fext)) {
                    return '';
                }
                if ($wp_filesystem->exists($targetDir . DIRECTORY_SEPARATOR . $name)) {
                    $timest = time();
                    $name = $fname . '_' . $timest . '_' . random_int(1000, 9999) . '.' . $fext;
                }
            }

            $tmp_name = sanitize_text_field($_FILES['oc3ailab_chatbot_config_database']['tmp_name']);
            $outfile = $targetDir . DIRECTORY_SEPARATOR . $name;

            // Open the output file and write contents using WP_Filesystem
            if ($chunk === 0) {
                $wp_filesystem->put_contents($outfile, '', FS_CHMOD_FILE);
            }

            // Read the temporary file and append its contents to the output file
            $file_content = $wp_filesystem->get_contents($tmp_name);
            if ($file_content === false) {
                return '';
            }

            // Append content to the file
            if (!$wp_filesystem->put_contents($outfile, $file_content, FS_CHMOD_FILE)) {
                return '';
            }

            // Delete the temporary file using WordPress method
            wp_delete_file($tmp_name);

            return $targetDir . DIRECTORY_SEPARATOR . $name;
        }

        public static function check_allowed_filesearch_extensions($ext) {
            switch ($ext) {
                case 'c':
                case 'cs':
                case 'cpp':
                case 'doc':
                case 'docx':
                case 'html':
                case 'java':
                case 'json':
                case 'md':
                case 'pdf':
                case 'php':
                case 'pptx':
                case 'py':
                case 'rb':
                case 'tex':
                case 'txt':
                case 'css':
                case 'js':
                case 'sh':
                case 'ts':

                    return true;

                default:
                    return false;
            }
            return false;
        }

        public static function get_ip_address($params = null) {

            $ip = '127.0.0.1';
            $headers = [
                'HTTP_TRUE_CLIENT_IP',
                'HTTP_CF_CONNECTING_IP',
                'HTTP_X_REAL_IP',
                'HTTP_CLIENT_IP',
                'HTTP_X_FORWARDED_FOR',
                'HTTP_X_FORWARDED',
                'HTTP_X_CLUSTER_CLIENT_IP',
                'HTTP_FORWARDED_FOR',
                'HTTP_FORWARDED',
                'REMOTE_ADDR',
            ];

            if (isset($params) && isset($params['ip'])) {
                $ip = (string) $params['ip'];
            } else {
                foreach ($headers as $header) {
                    if (array_key_exists($header, $_SERVER) && !empty($_SERVER[$header] && $_SERVER[$header] != '::1')) {
                        $address_chain = explode(',', sanitize_text_field(wp_unslash($_SERVER [$header])));
                        $ip = filter_var(trim($address_chain[0]), FILTER_VALIDATE_IP);
                        break;
                    }
                }
            }

            return $ip;
        }

        public static function scan_all_agents() {//TODO decide perhaps unnecessary
            //global $oc3ailab_all_agents;
            $all_agents = [];
            $agents_dir = OC3AILAB_PATH . '/agents/';
            $agent_files = glob($agents_dir . '*.php');
            foreach ($agent_files as $agf) {
                $base = basename($agf, '.php'); // e.g., SeoRewriteAgent
                $class = 'Oc3ailab_' . $base;
                if (class_exists($class)) {
                    $all_agents[$class] = $agf;
                }
            }
            //var_dump($all_agents);

            $oc3ailab_registered_agents = Oc3ailab_AgentSubsystem::$registered_agents;
            //var_dump($oc3ailab_registered_agents);
            //die();
            foreach ($oc3ailab_registered_agents as $rga => $rgapath) {
                if (array_key_exists($rga, $all_agents)) {
                    continue;
                }
                $all_agents[$rga] = $rgapath;
                //if(class_exists($rga)){
                //    $all_agents[$rga] = $rgapath;
                //}
            }
            return $all_agents;
        }

        public static function safe_json_decode($string, $assoc = true) {
            if (!is_string($string)) {
                return false; // or false, or throw exception depending on  use case
            }

            $decoded = json_decode($string, $assoc);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return false; // or log error, or handle differently
            }

            return $decoded;
        }

        public static function get_statuses() {
            return ['queued', 'running', 'failed', 'completed'];
        }

        public static function render_task_card($task, $raw_tasks = [], $highlight = false) {

            $access_ids = '';
            if (isset($raw_tasks[$task->id]['user_access_ids'])) {
                $access_ids = ' / (' . implode(',', $raw_tasks[$task->id]['user_access_ids']) . ')';
            }

            $step_plan = json_decode($task->step_plan, true);
            $step_label = is_array($step_plan) && isset($step_plan[$task->step_index]) ? $step_plan[$task->step_index] : '—';

            $title = get_the_title($task->post_id);
            $ntitle = strlen($title) > 40 ? substr($title, 0, 39) . '…' : $title;
            $link = $task->post_id ? sprintf(
                            '<a href="%s" target="_blank">%s</a>',
                            esc_url(get_permalink($task->post_id)),
                            esc_html($ntitle)
                    ) : '—';

            ob_start();
            ?>

            <div class="col-12 col-sm-6 col-md-6 col-lg-6 col-xl-4 mb-4">
                <div class="card h-100 <?php echo $highlight ? 'oc3ailab-new-task' : ''; ?>"
                     id="task-card-<?php echo esc_attr($task->id); ?>"
                     data-task-id="<?php echo esc_attr($task->id); ?>">

                    <div class="card-header d-flex justify-content-between align-items-start">
                        <span class="h6 mb-0">#<?php echo (int) $task->id . esc_html($access_ids); ?></span>
                        <span class="badge badge-<?php
            echo $task->status === 'completed' ? 'success' : ($task->status === 'failed' ? 'danger' : 'secondary');
            ?>">
            <?php echo esc_html(ucfirst($task->status)); ?>
                        </span>
                    </div>

                    <div class="card-body pb-2">
                        <p class="card-title font-weight-bold mb-1"><?php echo esc_html($link); ?></p>
                        <p class="mb-1"><strong><?php esc_html_e('Agent:', 'oc3-ai-lab'); ?></strong>
                            <code><?php echo esc_html($task->agent_label); ?></code></p>
                        <p class="mb-1"><strong><?php esc_html_e('Step:', 'oc3-ai-lab'); ?></strong>
            <?php echo esc_html($step_label); ?></p>
                        <p class="mb-1"><strong><?php esc_html_e('Progress:', 'oc3-ai-lab'); ?></strong>
                        <?php echo esc_html($task->progress); ?></p>
                        <p class="mb-1"><strong><?php esc_html_e('In Queue:', 'oc3-ai-lab'); ?></strong>
                              <?php
                                  echo $task->in_queue ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-secondary">No</span>';
                                  ?>
                        </p>
                        <p class="mb-0 text-muted small"><strong><?php esc_html_e('Updated:', 'oc3-ai-lab'); ?></strong>
            <?php echo esc_html($task->updated_at); ?></p>
                    </div>

                    <div class="card-footer bg-white border-top-0 pt-0">
                        <!-- buttons identical to earlier snippet -->
                            <?php
                            /* Show-Details button */
                            echo '<button class="btn btn-success btn-sm show-details-btn mr-1" ' .
                            'data-task-id="' . esc_attr($task->id) . '" ' .
                            'data-nonce="' . esc_attr(wp_create_nonce('oc3ailab_show_details_nonce_' . (int) $task->id)) . '" ' .
                            'data-toggle="tooltip" title="Show Details">' .
                            '<span class="dashicons dashicons-visibility"></span></button>';

                            /* Delete */
                            echo '<button class="btn btn-danger btn-sm oc3ailab-delete-task mr-1" ' .
                            'data-task-id="' . esc_attr($task->id) . '" data-toggle="tooltip" title="Delete">' .
                            '<span class="dashicons dashicons-trash"></span></button>';

                            /* Re-queue */
                            if ($task->status !== 'queued') {
                                echo '<button class="btn btn-outline-secondary btn-sm oc3ailab-requeue-task mr-1" ' .
                                'data-task-id="' . esc_attr($task->id) . '" data-toggle="tooltip" title="To Start">' .
                                '<span class="dashicons dashicons-backup"></span></button>';
                            }

                            /* Cron toggle */
                            $toggle_class = $task->in_queue ? 'btn-warning' : 'btn-success';
                            $toggle_label = $task->in_queue ? 'Remove from Cron' : 'Add to Cron';
                            $toggle_icon = $task->in_queue ? 'dashicons-no-alt' : 'dashicons-clock';
                            echo '<button class="btn btn-sm ' . esc_attr($toggle_class) . ' oc3ailab-toggle-inqueue mr-1" ' .
                            'data-task-id="' . esc_attr($task->id) . '" data-in-queue="' . esc_attr($task->in_queue) . '" ' .
                            'data-toggle="tooltip" title="' . esc_attr($toggle_label) . '">' .
                            '<span class="dashicons ' . esc_attr($toggle_icon) . '"></span></button>';

                            /* Run now (only if not in queue) */
                            if ((int) $task->in_queue === 0) {
                                echo '<button class="btn btn-info btn-sm oc3ailab-run-task mr-1" ' .
                                'data-task-id="' . esc_attr($task->id) . '" ' .
                                'data-nonce="' . esc_attr(wp_create_nonce('oc3ailab_run_task_now')) . '" ' .
                                'data-toggle="tooltip" title="Run Task">' .
                                '<span class="dashicons dashicons-controls-play"></span></button>';
                            }

                            /* Result (completed / failed) */
                            if (in_array($task->status, ['completed', 'failed'], true)) {
                                echo '<button class="btn btn-info btn-sm oc3ailab-show-result-btn" ' .
                                'data-task-id="' . esc_attr($task->id) . '" ' .
                                'data-nonce="' . esc_attr(wp_create_nonce('oc3ailab_show_result_nonce_' . (int) $task->id)) . '" ' .
                                'data-toggle="tooltip" title="Show Result">' .
                                '<span class="dashicons dashicons-visibility"></span></button>';
                            }
                            ?>
                    </div>
                </div>
            </div>

                        <?php
                        return ob_get_clean();
                    }

                    public static function get_max_tokens_for_model($model = '') {
                        // Fallback = gpt-4 words limit from  array
                        $default_max_words = 6144;

                        // English conversion (tokens ≈ words * 1.33)
                        $words_to_tokens_coef = 1.33;

                        $model = trim((string) $model);
                        if ($model === '') {
                            return (int) ceil($default_max_words * $words_to_tokens_coef);
                        }

                        $max_words = $default_max_words;

                        if (!empty(self::$openai_model_max_words) && isset(self::$openai_model_max_words[$model])) {
                            $max_words = (int) self::$openai_model_max_words[$model];
                        }

                        return (int) ceil($max_words * $words_to_tokens_coef*0.85);
                    }
                    
                    
                    /**
 * Reset tasks + related debug log, then seed 3 default tasks.
 *
 * - Deletes ALL rows from {$wpdb->prefix}oc3ailab_tasks
 * - Deletes debug rows from updp_oc3ailab_debug_log where typeof_message IN (2,3)
 * - Inserts 3 default queued tasks
 *
 * @return array{deleted_tasks:int, deleted_debug:int, inserted:int}
 * @throws Exception When DB operations fail.
 */
public static function reset_tasks_table_and_seed(): array {
	global $wpdb;

	$tasks_table = $wpdb->prefix . 'oc3ailab_tasks';
	$debug_table = $wpdb->prefix . 'oc3ailab_debug_log'; //  schema shows updp_ prefix, but WP best practice uses $wpdb->prefix

	// Safety: only allow admins (adjust capability if want).
	if ( ! current_user_can( 'manage_options' ) ) {
		// Keep it strict; callers can catch.
		throw new Exception( esc_html__( 'Access denied', 'oc3-ai-lab' ) );
	}

	$deleted_tasks = 0;
	$deleted_debug = 0;
	$inserted      = 0;
        wp_clear_scheduled_hook('oc3ailab_cron_run_batch');
	// Wrap in a transaction if supported (InnoDB yes). If it fails, we still proceed safely.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( 'START TRANSACTION' );

	try {
		// 1) Delete all tasks
		// TRUNCATE is faster but requires higher privileges in some setups; DELETE is safer for shared hosting.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$res1 = $wpdb->query( "DELETE FROM {$tasks_table}" );
		if ( false === $res1 ) {
			throw new Exception( esc_html__( 'Failed to clear tasks table.', 'oc3-ai-lab' ) );
		}
		$deleted_tasks = (int) $res1;

		// 2) Delete debug logs by typeof_message 2/3 (easiest way as requested)
		// Use prepare to satisfy WP.org sniffers.
		$sql_debug = $wpdb->prepare(
			"DELETE FROM {$debug_table} WHERE typeof_message IN (%d, %d)",
			2,
			3
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$res2 = $wpdb->query( $sql_debug );
		if ( false === $res2 ) {
			throw new Exception( esc_html__( 'Failed to clear debug log table.', 'oc3-ai-lab' ) );
		}
		$deleted_debug = (int) $res2;

		// 3) Seed tasks (3 inserts)

		// Task #1: SEO Compare URLs
		$ok = $wpdb->insert(
			$tasks_table,
			array(
				'post_id'             => 0,
				'agent_class'         => 'Oc3ailab_SeoCompareUrlsAgent',
				'status'              => 'queued',
				'progress'            => 'queued',
				'step_index'          => 0,
				'step_plan'           => wp_json_encode( array( 'fetch_url1', 'fetch_url2', 'compare_seo' ) ),
				'tool_calls'          => null,
				'result'              => null,
				'error'               => null,
				'id_user'             => 0,
				'accepted_agreement'  => 1,
				'chat_bot_id'         => 0,
				'chat_id'             => '',
				'provider'            => 'openaichatcompletions',
				'view'                => 'default',
				'in_queue'            => 0,
				'agent_options'       => wp_json_encode(
					array(
						'model'   => 'gpt-4o',
						'timeout' => 100,
					)
				),
				'agent_label'         => __( 'SEO Compare URLs', 'oc3-ai-lab' ),
			),
			array(
				'%d', // post_id
				'%s', // agent_class
				'%s', // status
				'%s', // progress
				'%d', // step_index
				'%s', // step_plan
				'%s', // tool_calls
				'%s', // result
				'%s', // error
				'%d', // id_user
				'%d', // accepted_agreement
				'%d', // chat_bot_id
				'%s', // chat_id
				'%s', // provider
				'%s', // view
				'%d', // in_queue
				'%s', // agent_options
				'%s', // agent_label
			)
		);
		if ( false === $ok ) {
			throw new Exception( esc_html__( 'Failed to insert seed task: SEO Compare URLs.', 'oc3-ai-lab' ) );
		}
		$inserted++;

		// Task #2: SEO Compare Post vs URL
		$ok = $wpdb->insert(
			$tasks_table,
			array(
				'post_id'             => 0,
				'agent_class'         => 'Oc3ailab_SeoComparePostUrlAgent',
				'status'              => 'queued',
				'progress'            => 'queued',
				'step_index'          => 0,
				'step_plan'           => wp_json_encode( array( 'fetch_url', 'compare_seo' ) ),
				'tool_calls'          => null,
				'result'              => null,
				'error'               => null,
				'id_user'             => 0,
				'accepted_agreement'  => 1,
				'chat_bot_id'         => 0,
				'chat_id'             => '',
				'provider'            => 'openaichatcompletions',
				'view'                => 'default',
				'in_queue'            => 0,
				'agent_options'       => wp_json_encode(
					array(
						'model'   => 'gpt-4o',
						'timeout' => 100,
					)
				),
				'agent_label'         => __( 'SEO Compare (Post vs URL)', 'oc3-ai-lab' ),
			),
			array(
				'%d',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
				'%s',
				'%s',
				'%s',
				'%d',
				'%d',
				'%d',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
				'%s',
			)
		);
		if ( false === $ok ) {
			throw new Exception( esc_html__( 'Failed to insert seed task: SEO Compare (Post vs URL).', 'oc3-ai-lab' ) );
		}
		$inserted++;

		// Task #3: SEO Readability Rewrite
		$ok = $wpdb->insert(
			$tasks_table,
			array(
				'post_id'             => 0,
				'agent_class'         => 'Oc3ailab_SeoReadabilityRewriteAgent',
				'status'              => 'queued',
				'progress'            => 'queued',
				'step_index'          => 0,
				'step_plan'           => wp_json_encode( array( 'detect_language', 'assess_readability', 'rewrite_if_needed' ) ),
				'tool_calls'          => null,
				'result'              => null,
				'error'               => null,
				'id_user'             => 0,
				'accepted_agreement'  => 1,
				'chat_bot_id'         => 0,
				'chat_id'             => '',
				'provider'            => 'openaichatcompletions',
				'view'                => 'default',
				'in_queue'            => 0,
				'agent_options'       => wp_json_encode(
					array(
						'model'               => 'gpt-4o',
						'timeout'             => 100,
						'threshold'           => 60,
						'dry_run'             => 1,
						'create_preview_draft' => 0,
					)
				),
				'agent_label'         => __( 'SEO Readability Rewrite (Safe HTML)', 'oc3-ai-lab' ),
			),
			array(
				'%d',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
				'%s',
				'%s',
				'%s',
				'%d',
				'%d',
				'%d',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
				'%s',
			)
		);
		if ( false === $ok ) {
			throw new Exception( esc_html__( 'Failed to insert seed task: SEO Readability Rewrite.', 'oc3-ai-lab' ) );
		}
		$inserted++;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'COMMIT' );

	} catch ( Exception $e ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'ROLLBACK' );
		throw $e;
	}

	return array(
		'deleted_tasks' => $deleted_tasks,
		'deleted_debug' => $deleted_debug,
		'inserted'      => $inserted,
	);
}

                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                }
                
                
                
                
                
                
                
                
                
                
                
                
                

            }

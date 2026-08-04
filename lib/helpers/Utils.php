<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_Utils')) {

    class OC3AiLab_Utils {
        /*
          retrieves list of models from option table that are used in Edit tab of metabox
         * returns models in format [1=>'gpt-4o',2=>'gpt-3.5-turbo-16k'....];
         *          */

        public static $global_logger = false;
        public static $log_id = '';
        
        public static function getEditModels() {

            $edit_models = [];
            $gpt_models = unserialize(get_option('oc3ailab_chatgpt_models', []));
            $i = 1;
            foreach ($gpt_models as $mkey => $mval) {
                if ($mval == 3) {
                    $edit_models[$i] = $mkey;
                    $i++;
                }
            }
            return $edit_models; //in format [1=>'gpt-3.5-turbo',2=>'gpt-3.5-turbo-16k'];
        }

        /*
          retrieves list of models from option table that are used in Expert tab of metabox
         * returns models in format [1=>'gpt-3.5-turbo',2=>'gpt-3.5-turbo-16k'....];
         *          */

        public static function getExpertModels() {

            $expert_models = [];
            $gpt_models = unserialize(get_option('oc3ailab_chatgpt_expert_models', []));
            $i = 1;
            foreach ($gpt_models as $mkey => $mval) {
                if ($mval == 3 || $mval == 1) {
                    $expert_models[$i] = $mkey;
                    $i++;
                }
            }
            return $expert_models; // [1=>'gpt-3.5-turbo',2=>'gpt-3.5-turbo-16k'];
        }

        /*
          retrieves list of models from option table that are used in Edit tab of metabox
         * returns models in format ['gpt-3.5-turbo','gpt-3.5-turbo-16k'];;
         *          */

        public static function getEditModelTexts() {

            $edit_models = [];
            $gpt_models = unserialize(get_option('oc3ailab_chatgpt_models', []));
            foreach ($gpt_models as $mkey => $mval) {
                if ($mval == 3) {
                    $edit_models[] = sanitize_text_field($mkey);
                }
            }
            return $edit_models; //['gpt-3.5-turbo','gpt-3.5-turbo-16k'];
        }

        /*
          retrieves list of models from option table that are used in Expert tab of metabox
         * returns models in format ['gpt-3.5-turbo','gpt-3.5-turbo-16k'];;
         *          */

        public static function getExpertModelTexts() {

            $expert_models = [];
            $gpt_models = unserialize(get_option('oc3ailab_chatgpt_expert_models', []));
            foreach ($gpt_models as $mkey => $mval) {
                if ($mval == 3 || $mval == 1) {
                    $expert_models[] = sanitize_text_field($mkey);
                }
            }
            return $expert_models; //return ['gpt-3.5-turbo','gpt-3.5-turbo-16k'];
        }

        //checks if user has access to plugin

        public static function checkChatGPTAccess() {//TO-DO add capability and/or usermeta
            return self::checkEditAccess();
        }

        public static function getChatGptMaxTokens() {
            return get_option(OC3AILAB_PREFIX_LOW . 'max_tokens', 2048);
        }

        public static function getUsername($user_id) {

            $created_by = get_userdata($user_id);
            if (is_object($created_by) && isset($created_by->ID)) {
                $author = $created_by->user_login;
            } else {
                $author = esc_html__('System', 'oc3-ai-lab');
            }
            return $author;
        }

        public static function checkDeleteInstructionAccess() {
            if (current_user_can('manage_options')) {//if admin then allow access anyway
                return true;
            }
            $user_role = get_option(OC3AILAB_PREFIX_LOW . 'config_delete_instructions');
            return self::checkCaps($user_role);
        }

        public static function checkEditInstructionAccess() {
            //if admin then allow access anyway
            if (current_user_can('manage_options')) {
                return true;
            }
            $edrole = get_option(OC3AILAB_PREFIX_LOW . 'config_edit_instructions', 'editor');
            
            return self::checkCaps($edrole);
        }

        public static function checkCaps($neccesary_role) {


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

        /* Returns roles allowed to do manipilations with instructions */

        public static function getInstructionRoles() {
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

        public static function checkEditAccess() {
            if (current_user_can('manage_options')) {//if admin then allow access anyway
                return true;
            }
            $mbuserrole = get_option(OC3AILAB_PREFIX_LOW . 'config_meta_instructions', 'editor');
            return self::checkCaps($mbuserrole);
        }

        public static function sanitizeArrayModels(&$models_array = []) {

            $models_array = array_map('sanitize_text_field', $models_array);
            foreach ($models_array as $key => $iv) {
                $models_array[$key] = (int) $iv;
            }

            return $models_array;
        }

        //used in such constructions wp_kses($data['instruction'], OC3AiLab_Utils::getInstructionAllowedTags());

        public static function getInstructionAllowedTags() {
            return [];
        }

        public static function getToken($length) {
            $token = "";
            $codeAlphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
            $codeAlphabet .= "abcdefghijklmnopqrstuvwxyz";
            $codeAlphabet .= "0123456789";
            $max = strlen($codeAlphabet); // edited

            for ($i = 0; $i < $length; $i++) {
                $token .= $codeAlphabet[self::cryptoRandSecure(0, $max - 1)];
            }

            return $token;
        }

        public static function cryptoRandSecure($min, $max) {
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


        
        public static function storeFile($targetDir) {
            global $wp_filesystem;

            // Initialize WP_Filesystem
            if (!function_exists('request_filesystem_credentials')) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            if (!WP_Filesystem()) {
                return '';
            }

            if (empty($_FILES['oc3ailab_chatbot_config_database']) || !is_array($_FILES['oc3ailab_chatbot_config_database'])) {
                return '';
            }

            $file = $_FILES['oc3ailab_chatbot_config_database'];

            // Basic structure check
            if (
                !isset($file['error'], $file['name'], $file['size'], $file['tmp_name'])
            ) {
                return '';
            }

            // Upload error?
            if ($file['error'] !== UPLOAD_ERR_OK) {
                return '';
            }

            // Make sure this is an uploaded file
            if (!is_uploaded_file($file['tmp_name'])) {
                return '';
            }

            $chunk = isset($_REQUEST['chunk']) ? (int) $_REQUEST['chunk'] : 0;

            // Original name (sanitized)
            $original_name = sanitize_file_name($file['name']);
            if ($original_name === '') {
                return '';
            }

            $tmp_name = $file['tmp_name']; // do NOT sanitize this

            // 1) Validate extension + MIME using WordPress helper
            $allowed_mimes = self::getAllowedFilesearchMimes();

            // This checks both the file content (magic bytes) and the extension
            $checked = wp_check_filetype_and_ext(
                $tmp_name,
                $original_name,
                $allowed_mimes
            );

            // If ext or type is empty, file is invalid or disallowed
            if (empty($checked['ext']) || empty($checked['type'])) {
                return '';
            }

            // Use the validated extension
            $ext  = $checked['ext'];
            $base = pathinfo($original_name, PATHINFO_FILENAME);
            $base = sanitize_file_name($base);

            // Optional: double-check against your “extensions allowlist”
            if (!self::checkAllowedFilesearchExtensions($ext)) {
                return '';
            }

            // Construct final filename from safe base + validated ext
            $name = $base . '.' . $ext;

            // Avoid collisions
            if ($wp_filesystem->exists($targetDir . DIRECTORY_SEPARATOR . $name)) {
                $timest = time();
                $name   = $base . '_' . $timest . '_' . random_int(1000, 9999) . '.' . $ext;
            }

            $outfile = $targetDir . DIRECTORY_SEPARATOR . $name;

            // 2) Write content (note: your chunk logic currently overwrites, not appends)
            if ($chunk === 0) {
                // Start new file
                if (!$wp_filesystem->put_contents($outfile, '', FS_CHMOD_FILE)) {
                    return '';
                }
            }

            $file_content = $wp_filesystem->get_contents($tmp_name);
            if ($file_content === false) {
                return '';
            }

            // IMPORTANT: for real chunking need to append, e.g. FILE_APPEND.
            // WP_Filesystem::put_contents has no FILE_APPEND flag, so you’d have to
            // read existing contents and concatenate. For now you are effectively
            // overwriting the file with the last chunk.
            if (!$wp_filesystem->put_contents($outfile, $file_content, FS_CHMOD_FILE)) {
                return '';
            }

            wp_delete_file($tmp_name);

            return $outfile;
    }

        public static function checkAllowedFilesearchExtensions($ext) {
                switch (strtolower($ext)) {
                    case 'txt':
                    case 'md':
                    case 'json':
                    case 'pdf':
                    case 'doc':
                    case 'docx':
                    case 'pptx':
                        return true;

                    default:
                        return false;
                }
            }

        
        public static function getAllowedFilesearchMimes() {
            return array(
                'txt'  => 'text/plain',
                'md'   => 'text/markdown', // WP may treat this as text/plain internally; both are fine
                'json' => 'application/json',
                'pdf'  => 'application/pdf',
                'doc'  => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            );
        }

        
        public static function getIpAddress($params = null) {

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
        
        public static function insertDebugRecord($data = []) {

            global $wpdb;
            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_debug_log',
                    array(
                        'id_user' => (int) $data['id_user'],
                        'typeof_message' => (int) $data['typeof_message'],
                        'id_actor' => (int) $data['id_actor'],/*id_assistant*/
                        'messages' => wp_json_encode($data['messages']),
                        'sourcetable' => $data['sourcetable'],
                        'ipaddress' => $data['ipaddress'],
                        'event_id' => $data['event_id'],/*chat_id*/
                        'comments' => $data['comments'],
                        'created' => gmdate('Y-m-d H:i:s'),
                        'updated' => gmdate('Y-m-d H:i:s')
                    ),
                    array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );

            return $wpdb->insert_id;
        }
        
        public static function getDefaultXaiModel(){
            return 'grok-3-mini';
        }
        
        public static function chatkitGetAllPresets() {
            
            $builtins = self::chatkitGetBuiltinPresets();
            $stored   = get_option('oc3al_chatkit_widget_presets', []);
            if (!is_array($stored)) {
                $stored = [];
            }

            // builtins first, then user presets (user keys win if same slug)
            return $builtins + $stored;
        }

        public static function chatkitGetBuiltinPresets() {
            
            return [
                'soft_light' => [
                    'label' => 'Soft light (default)',
                    'json'  => wp_json_encode([
                        'theme' => [
                            'colorScheme' => 'light',
                            'radius'      => 'round',
                            'density'     => 'normal',
                            'color'       => [
                                'grayscale' => [
                                    'hue'  => 219,
                                    'tint' => 0,
                                ],
                                'accent' => [
                                    'primary' => '#204a87',
                                    'level'   => 1,
                                ],
                                'surface' => [
                                    'background' => '#e9b96e',
                                    'foreground' => '#202020',
                                ],
                            ],
                        ],
                    ], JSON_PRETTY_PRINT),
                ],
                'soft_dark' => [
                    'label' => 'Soft dark',
                    'json'  => wp_json_encode([
                        'theme' => [
                            'colorScheme' => 'dark',
                            'radius'      => 'round',
                            'density'     => 'normal',
                            'color'       => [
                                'grayscale' => [
                                    'hue'  => 219,
                                    'tint' => 10,
                                ],
                                'accent' => [
                                    'primary' => '#38bdf8',
                                    'level'   => 1,
                                ],
                                'surface' => [
                                    'background' => '#020617',
                                    'foreground' => '#e5e7eb',
                                ],
                            ],
                        ],
                    ], JSON_PRETTY_PRINT),
                ],
            ];
        }
        
        public static function is_pro() {
            return defined('OC3AILAB_IS_PRO') && OC3AILAB_IS_PRO;
        }

    }

}
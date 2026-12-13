<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_ChatBotModel')) {

    class OC3AiLab_ChatBotModel {
        private const N8N_OPTIONS_KEY = 'oc3ailab_n8n';
        public $exclude_default_assistant = true;
        
                
        public function getChatBotSettings($chatbot_hash = '') {
            global $wpdb;

            //get_row
            $row = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_chatbots WHERE hash_code LIKE %s  ", [$chatbot_hash]));
            if (is_object($row) ) {
                $row->bot_options = is_string($row->bot_options)?json_decode($row->bot_options):['model'=>'gpt-4o-mini'];
                if (json_last_error() == JSON_ERROR_NONE){
                $bot_options = $row->bot_options;
                $new_bot_options = [];
                foreach ($bot_options as $idx => $b_opt) {
                    if ($idx === self::N8N_OPTIONS_KEY) {
                        continue;
                    }
                    if ($idx == 'compliance_text') {
                        $allowed = array(
                            'a' => array(
                                'href' => array(),
                                'title' => array(),
                                'target' => array(),
                                'style' => array()   
                            )
                        );
                        $new_bot_options[sanitize_text_field($idx)] = wp_kses($b_opt,$allowed);
                        continue;
                    }
                    $new_bot_options[sanitize_text_field($idx)] = sanitize_text_field($b_opt);
                }
                $row->bot_options = $new_bot_options;
            }else{
               $row->bot_options = []; 
            }
                
            } else {
                $row = new stdClass();
                $row->bot_options = [];
                $row->comment = '';
                $row->id_author = 0;
                $row->datetimecreated = 0;
                $row->id = 0;
                $row->hash_code = '';
                $row->type_of_chatbot = 1;
            }
            if (!class_exists('OC3AiLab_ChatBotUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/ChatBotUtils.php';
            }
            $providers = OC3AiLab_ChatBotUtils::getProviders();
            
            if(isset($providers[$row->type_of_chatbot])){
                if($row->type_of_chatbot == 10000 ){
                    if(isset($row->bot_options) && is_array($row->bot_options) && isset($row->bot_options['botprovider'])){
                        $row->provider_label =  $row->bot_options['botprovider'];
                    }else{
                        $row->provider_label = 'unknown';
                    }
                }else{
                    $row->provider_label = esc_html($providers[$row->type_of_chatbot]);
                }
            }else{
                if($row->type_of_chatbot == 10000 ){
                    if(isset($row->bot_options) && is_array($row->bot_options) && isset($row->bot_options['botprovider'])){
                        $row->provider_label =  $row->bot_options['botprovider'];
                    }else{
                        $row->provider_label = 'unknown';
                    }
                }else{
                    $row->provider_label = 'unknown';
                }
            }
                $row->model_label = '';
                if(is_array($row->bot_options)){
                    switch((int)$row->type_of_chatbot){
                        case 3:
                            $row->model_label = isset($row->bot_options['model_xai'])? esc_html($row->bot_options['model_xai']):'';
                            break;
                        case 10000:
                            $row->model_label = isset($row->bot_options['model_custom'])? esc_html($row->bot_options['model_custom']):'';
                            break;
                        default :
                            $row->model_label = isset($row->bot_options['model'])? esc_html($row->bot_options['model']):'';
                    }
                }
            $row->id_author = (int) $row->id_author;
            $row->comment = sanitize_text_field($row->comment);
            $row->datetimecreated = sanitize_text_field($row->datetimecreated);
            
            return $row;
        }
        
        
        public function getChatBotById($chatbot_id = 0) {
            global $wpdb;

            //get_row
            $row = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_chatbots WHERE id = %d  ", [$chatbot_id]));
            if (is_object($row) && isset($row->bot_options) && strlen($row->bot_options) > 1 && $row->bot_options != null) {
                $row->bot_options = json_decode($row->bot_options);
                $bot_options = $row->bot_options;
                $new_bot_options = [];
                foreach ($bot_options as $idx => $b_opt) {
                    if ($idx === self::N8N_OPTIONS_KEY) {
                        continue;
                    }
                    if ($idx == 'compliance_text') {
                        $allowed = array(
                            'a' => array(
                                'href' => array(),
                                'title' => array(),
                                'target' => array(),
                                'style' => array()   
                            )
                        );
                        $new_bot_options[sanitize_text_field($idx)] = wp_kses($b_opt,$allowed);
                        continue;
                    }
                    $new_bot_options[sanitize_text_field($idx)] = sanitize_text_field($b_opt);
                }
                $row->bot_options = $new_bot_options;
                
            } else {
                $row = new stdClass();
                $row->bot_options = [];
                $row->comment = '';
                $row->id_author = 0;
                $row->datetimecreated = 0;
                $row->id = 0;
                $row->hash_code = '';
            }
            $row->id_author = (int) $row->id_author;
            $row->comment = sanitize_text_field($row->comment);
            $row->datetimecreated = sanitize_text_field($row->datetimecreated);

            return $row;
        }
        
        public function parseBotOptions($bot_options_str = '') {
            if (!class_exists('OC3AiLab_ChatBotUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/ChatBotUtils.php';
            }
            $bot_options = json_decode($bot_options_str);
            if (!is_object($bot_options)) {
                return OC3AiLab_ChatBotUtils::getDefaultAssistant();
            }
            return $bot_options;
        }

        public function parseAssistantFile($bot_options) {//TO DO delete
            $uploaded_f = '';
            if (isset($bot_options['assistant_file']) && strlen($bot_options['assistant_file']) > 0) {
                $uploaded_f = sanitize_text_field($bot_options['assistant_file']);
            }
            $uploaded_default_file = ['code' => 0, 'error_msg' => '', 'id' => '', 'filename' => '', 'assistant_file' => ''];
            if (is_string($uploaded_f) && strlen($uploaded_f) > 0) {
                $uploaded_f_arr = unserialize(base64_decode($uploaded_f));
                if (is_array($uploaded_f_arr)) {
                    $uploaded_file = $uploaded_f_arr;
                } else {
                    $uploaded_file = $uploaded_default_file;
                }
            } else {
                $uploaded_file = $uploaded_default_file;
            }
            if ($uploaded_f == FALSE) {
                $uploaded_file = $uploaded_default_file;
            }
            return $uploaded_file;
        }

        public function getRawChatBotOptions($chatbot_hash = '') {
            global $wpdb;

            $encoded = $wpdb->get_var($wpdb->prepare(
                "SELECT bot_options FROM {$wpdb->prefix}oc3ailab_chatbots WHERE hash_code = %s",
                $chatbot_hash
            ));
            $decoded = json_decode((string) $encoded, true);

            return is_array($decoded) ? $decoded : [];
        }

        public function storeChatBotOptions($chatbot_hash = '', $data = []) {

            $current_chat_bot = $this->getChatBotSettings($chatbot_hash);
            if (is_object($current_chat_bot) && isset($current_chat_bot->id) && $current_chat_bot->id > 0) {
                $old_options = $this->getRawChatBotOptions($chatbot_hash);
                $integrationchatbot = (int) $current_chat_bot->type_of_chatbot === 10000
                    && !isset($data['botprovider']);
                $res = $this->updateChatBotOptions($chatbot_hash, $data, $old_options, $integrationchatbot);
            } else {
                $res = $this->insertChatBotSettingsOptions($chatbot_hash, $data);
            }
            return $res !== false;
        }

        public function insertChatBotSettingsOptions($chatbot_hash = '', $data = []) {

            global $wpdb;
            $botprovider = (int)$data['botprovider'];
            unset($data['botprovider']);
            $encoded = wp_json_encode($data);
            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_chatbots',
                    array(
                        'hash_code' => $chatbot_hash,
                        'bot_options' => $encoded,
                        'type_of_chatbot' => $botprovider
                    ),
                    array('%s', '%s','%d')
            );

            return $wpdb->insert_id;
        }

        public function updateChatBotOptions($chatbot_hash = '', $data = [], $old_data = [], $integrationchatbot = false) {

            global $wpdb;
            $donottouched = [];
            if ($integrationchatbot) {
                $botprovider = 10000;
            } else {
                $botprovider = isset($data['botprovider']) && (int) $data['botprovider'] > 0 ? (int) $data['botprovider'] : 1;
                unset($data['botprovider']);
            }
            foreach ($old_data as $key => $value) {
                if (!array_key_exists($key, $data)) {
                    $donottouched[$key] = $value;
                }
            }
            $new = array_merge($donottouched, $data);
            $encoded = wp_json_encode($new);
            $res = $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_chatbots',
                            array(
                                'bot_options' => $encoded,
                                'type_of_chatbot' => $botprovider
                                ),
                            array('hash_code' => $chatbot_hash),
                            array('%s','%d'),
                            array('%s'));
            return $res;
        }
        
        public function updateTypeOFChatBot($chatbot_hash = '', $type_of_chatbot = 1) {

            global $wpdb;

            
            $res = $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_chatbots',
                            array(
                                'type_of_chatbot' => $type_of_chatbot
                                ),
                            array('hash_code' => $chatbot_hash),
                            array('%d'),
                            array('%s'));
            return $res;
        }
        
        public function deleteChatBot($hash_code = '') {
            global $wpdb;
            $res =  $wpdb->delete(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_chatbots', 
                    array(
                        'hash_code' => $hash_code
                    ),
                    array(
                        '%s'
                    ));
            return $res;
        }
        
        public function getLogRecords($load_disabled = false){
            global $wpdb;
            if (!$load_disabled) {
                return $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_messages_log WHERE selected = %d ",0));
            }
            
            return $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    "SELECT * FROM " . $wpdb->prefix . "oc3ailab_messages_log");
        }
        
        public function searchChatBotRecords($search = '', $page = 1, $records_per_page = 20, $show_selected_only = false) {
            
            global $wpdb;
            $par_arr = [0, 100]; 
            $search_present = false;
            $limit_part_present = false;


            // Handle search condition
            if (!empty($search)) {
                $search_present = true;
                $search = sanitize_text_field($search);
            }

            // Handle pagination
            if ($records_per_page > 0 && $page > 0) {
                $limit_part_present = true;
                $par_arr[0] = ($page - 1) * $records_per_page;
                $par_arr[1] = $records_per_page;
            }

            // Count and rows query based on conditions
            if ($search_present && $limit_part_present && $show_selected_only && $this->exclude_default_assistant) {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot IN (1,3,10000) AND (bot_options LIKE %s OR hash_code LIKE %s)   AND disabled = 1 AND hash_code <> 'assistant'",
                         '%' . $search . '%','%' . $search . '%'
                    )
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot  IN (1,3,10000)  AND ( bot_options LIKE %s OR hash_code LIKE %s)   AND disabled = 1 AND hash_code <> 'assistant' LIMIT %d, %d",
                         '%' . $search . '%', '%' . $search . '%', $par_arr[0], $par_arr[1]
                    )
                );

            } elseif ($search_present && $limit_part_present) {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot  IN (1,3,10000)  AND (bot_options LIKE %s OR hash_code LIKE %s)  AND hash_code <> 'assistant'",
                         '%' . $search . '%','%' . $search . '%'
                    )
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot  IN (1,3,10000) AND (bot_options LIKE %s OR hash_code LIKE %s)   AND hash_code <> 'assistant' LIMIT %d, %d",
                        '%' . $search . '%', '%' . $search . '%', $par_arr[0], $par_arr[1]
                    )
                );

            }  elseif ($limit_part_present) {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE 1 AND type_of_chatbot  IN (1,3,10000) AND hash_code <> 'assistant' "
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot  IN (1,3,10000) AND hash_code <> 'assistant' LIMIT %d, %d",
                        $par_arr[0], $par_arr[1]
                    )
                );

            } else {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE 1"
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots"
                );
            }
            if (!class_exists('OC3AiLab_ChatBotUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/ChatBotUtils.php';
            }
            $providers = OC3AiLab_ChatBotUtils::getProviders();
            $new_rows = [];
            foreach($rows as $row){
                
                $bot_options = json_decode($row->bot_options);
                $new_bot_opts = new stdClass();
                foreach($bot_options as $idx => $bot_opt){
                    if ($idx === self::N8N_OPTIONS_KEY) {
                        continue;
                    }
                    $iidx = sanitize_text_field($idx);
                    if($idx == 'custom_css'){
                        $new_bot_opts->$iidx = wp_strip_all_tags($bot_opt);
                    }else{
                        $new_bot_opts->$iidx = sanitize_text_field($bot_opt);
                    }
                }
                if(is_object($new_bot_opts) && !isset($new_bot_opts->html_id_closed_bot)){
                    $new_bot_opts->html_id_closed_bot = '';
                }
                if(is_object($new_bot_opts) && !isset($new_bot_opts->html_id_open_bot)){
                    $new_bot_opts->html_id_open_bot = '';
                }
                if(is_object($new_bot_opts) && !isset($new_bot_opts->custom_css)){
                    $new_bot_opts->custom_css = '';
                }
                $row->bot_options = $new_bot_opts;
                $row->id_author = (int)$row->id_author;
                $row->type_of_chatbot = (int)$row->type_of_chatbot;
                if(isset($providers[$row->type_of_chatbot])){
                    if($row->type_of_chatbot == 10000 ){
                        if(isset($row->bot_options) && is_object($row->bot_options) && isset($row->bot_options->botprovider)){
                            $row->provider_label =  $row->bot_options->botprovider;
                        }else{
                            $row->provider_label = 'unknown';
                        }
                    }else{
                        $row->provider_label = esc_html($providers[$row->type_of_chatbot]);
                    }
                }else{
                    if($row->type_of_chatbot == 10000 ){
                        if(isset($row->bot_options) && is_object($row->bot_options) && isset($row->bot_options->botprovider)){
                            $row->provider_label =  $row->bot_options->botprovider;
                        }else{
                            $row->provider_label = 'unknown';
                        }
                    }else{
                        $row->provider_label = 'unknown';
                    }
                }
                //$row->provider_label = isset($providers[$row->type_of_chatbot])?$providers[$row->type_of_chatbot]:'unknown';
                $row->model_label = '';
                if(is_object($row->bot_options)){
                    switch($row->type_of_chatbot){
                        case 3:
                            $row->model_label = isset($row->bot_options->model_xai)? esc_html($row->bot_options->model_xai):'';
                            break;
                        case 10000:
                            $row->model_label = isset($row->bot_options->model_custom)? esc_html($row->bot_options->model_custom):'';
                            break;
                        default :
                            $row->model_label = isset($row->bot_options->model)? esc_html($row->bot_options->model):'';
                    }
                }
                $row->hash_code = sanitize_text_field($row->hash_code);
                
                $new_rows[(int)$row->id] = $row;
            }
            return ['cnt' => $cnt, 'rows' => $new_rows];
        }
        
        public function searchBotRecords($type = 0, $search = '', $page = 1, $records_per_page = 20, $show_selected_only = false) {
            
            global $wpdb;
            $par_arr = [0, 100]; 
            $search_present = false;
            $type_present = false;
            $limit_part_present = false;

            // Handle type condition
            if ($type > 0) {
                $type_present = true;
                $type = (int) $type;
            }

            // Handle search condition
            if (!empty($search)) {
                $search_present = true;
                $search = sanitize_text_field($search);
            }

            // Handle pagination
            if ($records_per_page > 0 && $page > 0) {
                $limit_part_present = true;
                $par_arr[0] = ($page - 1) * $records_per_page;
                $par_arr[1] = $records_per_page;
            }

            // Count and rows query based on conditions
            if ($type_present && $search_present && $limit_part_present && $show_selected_only && $this->exclude_default_assistant) {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot = %d AND bot_options LIKE %s AND disabled = 1 AND hash_code <> 'assistant'",
                        $type, '%' . $search . '%'
                    )
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot = %d AND bot_options LIKE %s AND disabled = 1 AND hash_code <> 'assistant' LIMIT %d, %d",
                        $type, '%' . $search . '%', $par_arr[0], $par_arr[1]
                    )
                );

            } elseif ($type_present && $search_present && $limit_part_present) {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot = %d AND bot_options LIKE %s  AND hash_code <> 'assistant'",
                        $type, '%' . $search . '%'
                    )
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot = %d AND bot_options LIKE %s  AND hash_code <> 'assistant' LIMIT %d, %d",
                        $type, '%' . $search . '%', $par_arr[0], $par_arr[1]
                    )
                );

            } elseif ($type_present && $limit_part_present) {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot = %d  AND hash_code <> 'assistant'",
                        $type
                    )
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots WHERE type_of_chatbot = %d  AND hash_code <> 'assistant' LIMIT %d, %d",
                        $type, $par_arr[0], $par_arr[1]
                    )
                );

            } elseif ($limit_part_present) {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE 1  AND hash_code <> 'assistant' "
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots  AND hash_code <> 'assistant' LIMIT %d, %d",
                        $par_arr[0], $par_arr[1]
                    )
                );

            } else {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_chatbots WHERE 1"
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        "SELECT * FROM {$wpdb->prefix}oc3ailab_chatbots"
                );
            }
            
            $new_rows = [];
            foreach($rows as $row){
                
                $bot_options = json_decode($row->bot_options);
                $new_bot_opts = new stdClass();
                foreach($bot_options as $idx => $bot_opt){
                    if ($idx === self::N8N_OPTIONS_KEY) {
                        continue;
                    }
                    $iidx = sanitize_text_field($idx);
                    if($idx == 'custom_css'){
                        $new_bot_opts->$iidx = wp_strip_all_tags($bot_opt);
                    }else{
                        $new_bot_opts->$iidx = sanitize_text_field($bot_opt);
                    }
                }
                if(is_object($new_bot_opts) && !isset($new_bot_opts->html_id_closed_bot)){
                    $new_bot_opts->html_id_closed_bot = '';
                }
                if(is_object($new_bot_opts) && !isset($new_bot_opts->html_id_open_bot)){
                    $new_bot_opts->html_id_open_bot = '';
                }
                if(is_object($new_bot_opts) && !isset($new_bot_opts->custom_css)){
                    $new_bot_opts->custom_css = '';
                }
                $row->bot_options = $new_bot_opts;
                $row->id_author = (int)$row->id_author;
                $row->type_of_chatbot = (int)$row->type_of_chatbot;
                $row->hash_code = sanitize_text_field($row->hash_code);
                
                $new_rows[(int)$row->id] = $row;
            }
            return ['cnt' => $cnt, 'rows' => $new_rows];
        }
        
    }

}

<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_DeepSeek')) {

    class OC3AiLab_DeepSeek {

        public  $deepseek_key = '';
        public  $model = 'deepseek-chat';
        public  $chat_completion_endpoint = 'https://api.deepseek.com/v1/chat/completions';
        public $view = '';
        public $provider_idx = 'deepseek';
        
        public function __construct() {
            
            add_filter('oc3ailab_chat_submit_request', [$this, 'chatSubmitRequest'], 10, 6 );
            add_filter('oc3ailab_extra_config_tabs', [$this, 'configTab'], 10, 1 );
            add_action('wp_ajax_oc3al_store_deepseek_tab', [$this, 'processSubmit']);//stores apikey
            add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);
            add_filter('oc3ailab_extra_chatbot_providers_info', [$this, 'providerParameters'], 10, 1);
            add_filter('oc3ailab_extra_chatbot_providers', [$this, 'getProviders'], 10, 1);
            add_filter('oc3ailab_store_chatbot_options', [$this, 'storeChatBotOptions'], 10, 4);
            add_filter('oc3ailab_get_bot_provider', [$this, 'getProvider'], 10, 3);
            //oc3ailab_chatbot_render_view
            add_filter('oc3ailab_chatbot_render_view', [$this, 'getView'], 10, 4);
        }
      
        
        public function getView($view, $data_par,$data_parameters, $provider){
            
            if($provider != 'deepseek'){
                return $view;
            }
            if (!class_exists('OC3AiLab_ChatBotConversationModel')) {
                                $classmodel_path = OC3AILAB_PATH . "/lib/models/ChatBotConversationModel.php";
                                include_once $classmodel_path;
                            }
            $view_class = 'OC3AiLab_ChatBotClassicHistoryView';
            if (!class_exists($view_class)) {
                                $classview_path = OC3AILAB_PATH . "/views/frontend/chatbot/ChatBotClassicHistoryView.php";
                                include_once $classview_path;
                            }
                $this->view = new $view_class();
                return    $this->view->render($data_par,$data_parameters);
                


            
        }
        public function getProvider($chatbot_provider_label, $bot, $type_of_chatbot ){
            //each plugin should check if $type_of_chatbot > 10000 and  $bot_options['botprovider_label'] contains its provider value
            //but if its value == 10000 then it will be shown on chatbots tab 
            
            if($type_of_chatbot <10000){
                return $chatbot_provider_label;//we do not change provider
            }
            if(!is_object($bot) || !isset($bot->bot_options)){
                return $chatbot_provider_label;
            }
            $bot_options = [];
            if(is_string($bot->bot_options)){
                $bot_options = json_decode($bot->bot_options);
            }elseif(is_object($bot->bot_options)){
                $bot_options = (array)$bot->bot_options;
            }elseif(is_array($bot->bot_options)){
                $bot_options = $bot->bot_options;
            }
            
            if (json_last_error() != JSON_ERROR_NONE){
                  return $chatbot_provider_label;  
            }
            if(!is_array($bot_options) || !isset($bot_options['botprovider_label'])){
                return $chatbot_provider_label;
            }
            $botprovider_label = sanitize_text_field($bot_options['botprovider_label']);
            if($botprovider_label == $this->provider_idx){
                return $this->provider_idx;
            }
            return $chatbot_provider_label;
        }
        
        
        
        public function storeChatBotOptions($stored_result, $oc3ailab_botprovider , $chatbot_hash = '', $data = []) {
            
            if($oc3ailab_botprovider != $this->provider_idx){
                return $stored_result;
            }
            if(!isset($_POST)){
                return $stored_result;
            }
            
            global $wpdb;
            
            $row = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_chatbots WHERE hash_code LIKE %s  ", [$chatbot_hash]));
            if (!is_object($row) ) {
                return $stored_result;
                
            } 
            $new_bot_options = [];
            $row->bot_options = json_decode($row->bot_options);
                if (json_last_error() == JSON_ERROR_NONE){
                $bot_options = $row->bot_options;
                
                foreach ($bot_options as $idx => $b_opt) {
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

            }
                
            $new_bot_options['botprovider'] = sanitize_text_field($oc3ailab_botprovider);
            $new_bot_options['botprovider_label'] = sanitize_text_field($oc3ailab_botprovider);

                //oc3ailab_chatbot_config_chat_model
            if (isset($_POST[ 'oc3ailab_chatbot_chat_model_deepseek'])) {//--
                $new_bot_options['model_deepseek']  = sanitize_text_field(wp_unslash($_POST[ 'oc3ailab_chatbot_chat_model_deepseek']));
                $new_bot_options['model_custom']  = sanitize_text_field(wp_unslash($_POST[ 'oc3ailab_chatbot_chat_model_deepseek']));
                    
            }else{
                $new_bot_options['model_deepseek']  = $this->getDefaultDeepSeekModel();
                $new_bot_options['model_custom']  = $this->getDefaultDeepSeekModel();
            }
                //--
                
            $new_bot_options['context'] = isset($_POST['oc3ailab_chatbot_context']) ? sanitize_text_field(wp_unslash($_POST['oc3ailab_chatbot_context'])) : '';
                
            if (isset($_POST[ 'oc3ailab_rag_index'])) {//--
                    $new_bot_options['rag_index']  = sanitize_text_field(wp_unslash($_POST[ 'oc3ailab_rag_index']));
            }
                
            if (isset($_POST[ 'oc3ailab_chatbot_rag_keywords'])) {//--
                    $new_bot_options['rag_keywords']  = sanitize_text_field(wp_unslash($_POST[ 'oc3ailab_chatbot_rag_keywords']));
            }
            


            $encoded = wp_json_encode($new_bot_options);
            $res = $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_chatbots',
                            array(
                                'bot_options' => $encoded,
                                'type_of_chatbot' => 10000/*if >= 10000 are custom providers. Only those which has 10000 are displayed in chatbots tab. If value >= 10000 then it does not matter what is it. Plugin should check botprovider_label option */
                                ),
                            array('hash_code' => $chatbot_hash),
                            array('%s','%d'),
                            array('%s'));

            return $stored_result ;
        }
        
        public function getProviders($providers){
            
            $providers[$this->provider_idx] = 'Deepseek';
            //var_dump($providers);
            //die();
            return $providers;
        }
        
        public function enqueueScripts() {
            $screen = get_current_screen();

            if ($screen && $screen->id === 'oc3-ai-lab_page_oc3ailab_chatbot' || $screen && $screen->id === 'oc3-ai-lab_page_oc3ailab_settings') {
                wp_enqueue_script('oc3ailab_backend_ds', OC3AILAB_URL . '/lib/integrations/deepseek/oc3ailab-deepseek-admin.js', [], '2.47', true);
            }
        }

        public function providerParameters($parameters){
            //var_dump($parameters);
            //die();
            $parameters[] = [
                'id' => 'oc3ailab-deepseek',
                'provider_idx' => $this->provider_idx,
                'feature_label' => 'Model',
                'feature_html' => '<select id="oc3ailab_chatbot_chat_model_deepseek" name="oc3ailab_chatbot_chat_model_deepseek"> <option value="deepseek-chat">deepseek-chat</option> </select>',
                'feature_description' => 'Select Model' 
            ];
            return $parameters;
            
        }
        
        public function processSubmit(){
            
            if (!isset($_SERVER['REQUEST_METHOD']) || ('POST' !== $_SERVER['REQUEST_METHOD'])) {
                return;
            }

            $r = ['result' => 0, 'msg' => __('Unknow problem', 'oc3-ai-lab')];
            $nonce = OC3AILAB_PREFIX_SHORT . 'configdeepseek_nonce';
            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                $r['result'] = 10;
                $r['msg'] = __('Access denied', 'oc3-ai-lab');
                wp_send_json($r);
                exit;
            }

            if (isset($_POST['oc3ailab_deepseek_key'])) {
                $api_key = sanitize_text_field(wp_unslash($_POST['oc3ailab_deepseek_key']));
                update_option(OC3AILAB_PREFIX_LOW . 'deepseek_key', $api_key);
            }

            
            $r['result'] = 200;
            $r['msg'] = __('OK', 'oc3-ai-lab');
            wp_send_json($r);
            exit;
            
        }
        
        
        
        public function configTab($tabs){
            $tabs[] = [
                'id' => 'oc3ailab-deepseek',
                'title' => __('DeepSeek', 'oc3-ai-lab'),
                'callback' => OC3AILAB_PATH . "/lib/integrations/deepseek/config_tab.php"
            ];
            return $tabs;

            
            
        }
        
        
        
        public function getDefaultDeepSeekModel(){
            return 'deepseek-chat';
        }
        
        public function chatSubmitRequest($result, $conversation_history, $params, $bot_id, $provider,$new_message) {
            
            if(empty($provider) || $provider != 'deepseek'){
                if(is_array($result) && isset($result['msg']) && isset($result['code']) && isset($result['result']) ){
                    return $result;
                }
                return ['msg'=>'','code'=>404,'result'=>404];
            }
            $model = '';
            if (isset($params['model_deepseek']) && strlen($params['model_deepseek']) > 0) {
                $model = sanitize_text_field($params['model_deepseek']);
            } elseif (isset($params['oc3ailab_chatbot_opt_model_deepseek']) && strlen($params['oc3ailab_chatbot_opt_model_deepseek']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_model_deepseek']);
            } elseif (isset($params['oc3ailab_chatbot_opt_chat_model_deepseek']) && strlen($params['oc3ailab_chatbot_opt_chat_model_deepseek']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_chat_model_deepseek']);
            } else {
                $model = $this->getDefaultDeepSeekModel();
            }
            
            
            $selected_model = $model;
            $this->deepseek_key = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'deepseek_key', ''));;

    try {
        

        if (!is_array($conversation_history)) {
            $conversation_history = array();
        }

        
        $system_instructions = '';
            if (isset($params['context']) && strlen($params['context']) > 0) {
                $system = sanitize_text_field($params['context']);
            } elseif (isset($params['oc3ailab_chatbot_opt_context']) && strlen($params['oc3ailab_chatbot_opt_context']) > 0) {
                $system = sanitize_text_field($params['oc3ailab_chatbot_opt_context']);
            } else {
                $system = '';
            }
        $system_instructions = $system;

        $msg_conversation = array();
                // Add system message 
        $msg_conversation[] = array(
            'role' => 'system',
            'content' => $system_instructions 
        );


        foreach ($conversation_history as $message) {
            if (is_array($message) && isset($message['role']) && isset($message['content'])) {
                $role = $message['role'];


                if ($role === 'bot' || $role === 'agent') {
                    $role = 'assistant';
                }
                if (!in_array($role, ['system', 'assistant', 'function', 'tool'])) {
                    $role = 'user';
                }

                $msg_conversation[] = array(
                    'role' => $role,
                    'content' => $message['content']
                );
            }
        }

        $data = [];
        $messages = [];
        if (OC3AiLab_RagUtils::checkRagCanBeUsed($params)) {
                $use_rag = false;
                if (isset($params['oc3ailab_chatbot_opt_use_rag']) && $params['oc3ailab_chatbot_opt_use_rag'] == 1 && isset($params['oc3ailab_chatbot_opt_rag_index'])) {
                    $rag_provider = sanitize_text_field($params['oc3ailab_chatbot_opt_rag_index']);
                    $use_rag = true;
                    $search_content_success = false;
                    $oc3ailab_config_embedding_break_not_found = (int) get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found', 0);
                    $oc3ailab_config_embedding_context_not_found_msg = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_context_not_found_msg', ''));

                    $pinecone_api_key = get_option('oc3ailab_pinecone_key', '');
                    $oc3ailab_config_pinecone_index = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index', ''));
                    $namespace = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_namespace', ''));
                    $config_pinecone_topk = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_topk', 2));
                    $config_pinecone_confidence = (int) (get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_confidence', 50));
                    $config_pinecone_namespace = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_namespace', ''));
                    $emb_new_msg = $new_message;
                    $rag_keywords = sanitize_text_field($params['oc3ailab_chatbot_opt_rag_keywords']);
                    if(strlen($rag_keywords) > 0){
                        $emb_new_msg =  $new_message.' '.$rag_keywords;
                    }
                    $embedded_res = OC3AiLab_RagUtils::makeEmbedingCall($emb_new_msg);
                    if (isset($embedded_res['status']) && $embedded_res['status'] == 200) {
                        $embedded_question = $embedded_res['embedding'];
                        if (!empty($embedded_question)) {

                            $headers = array(
                                'Content-Type' => 'application/json',
                                'Api-Key' => $pinecone_api_key
                            );
                            $pinecone_body = array(
                                'vector' => $embedded_question,
                                'topK' => $config_pinecone_topk
                            );
                            if (isset($config_pinecone_namespace) && strlen($config_pinecone_namespace) > 0) {
                                $pinecone_body['namespace'] = $namespace;
                            }
                            $response = wp_remote_post('https://' . $oc3ailab_config_pinecone_index . '/query', array(
                                'headers' => $headers,
                                'body' => wp_json_encode($pinecone_body)
                            ));

                            $context = '';
                            $log_result = [];
                            if (is_wp_error($response)) {
                                $log_result['data'] = esc_html($response->get_error_message());
                            } else {
                                $body_content = wp_remote_retrieve_body($response);
                                $body = json_decode($response['body'], true);
                                if (is_array($body)) {
                                    if (isset($body['matches']) && is_array($body['matches']) && count($body['matches'])) {
                                        $model = $this->loadModel('ChunksModel');//????

                                        foreach ($body['matches'] as $match) {
                                            if ($match['score'] >= $config_pinecone_confidence / 100) {


                                                $chunk = $model->getChunkById($match['id']);
                                                if (is_object($chunk) && isset($chunk->chunk_content)) {
                                                    $context .= empty($context) ? $chunk->chunk_content : "\n" . $chunk->chunk_content;
                                                    $search_content_success = true;
                                                }
                                            }
                                        }
                                        $log_result['data'] = $context;
                                        $log_result['status'] = 'success';
                                    } else {
                                        $log_result['status'] = 'empty';
                                    }
                                } else {
                                    $log_result['status'] = 'empty';
                                }
                            }
                        }
                    }
                    
                    if ($search_content_success) {
                        array_pop($msg_conversation);
                        $msg_conversation[] = array(
                            'role' => 'system',
                            'content' => get_option('oc3ailab_config_pinecone_system_message', esc_html__('Answer the question based on the context below', 'oc3-ai-lab')) 
                        );
                        $msg_conversation[] = ['role' => 'user', 'content' => sanitize_text_field("Context:" . $context . "\n\n---\n\n Question:" . $new_message)];
                            //$data['system'] = get_option('oc3ailab_config_pinecone_system_message', esc_html__('Answer the question based on the context below', 'oc3-ai-lab'));
                            //$data['messages'] = [['role' => 'user', 'content' => sanitize_text_field("Context:" . $context . "\n\n---\n\n Question:" . $new_message)]];
                        
                    }
                }

                if ($use_rag && !$search_content_success && $oc3ailab_config_embedding_break_not_found == 1) {
                    $r['result'] = 200;
                    $r['code'] = 200;
                    if (strlen($oc3ailab_config_embedding_context_not_found_msg) > 0) {
                        $r['msg'] = esc_html($oc3ailab_config_embedding_context_not_found_msg);
                    } else {
                        $r['msg'] = esc_html__('Content not found', 'oc3-ai-lab');
                    }
                    return $r;
                }
            }
            

        $body = json_encode([
            'model' => $selected_model,
            'messages' => $msg_conversation,
            'temperature' => 0.8,
            'stream' => false
        ]);

        $args = [
            'body'        => $body,
            'headers'     => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->deepseek_key,
            ],
            'timeout'     => 60,
            'redirection' => 5,
            'blocking'    => true,
            'httpversion' => '1.0',
            'sslverify'   => true,
        ];

        $response = wp_remote_post($this->chat_completion_endpoint, $args);

        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();

            return [
                'msg' => esc_html__('DeepSeek Connection error  : ', 'oc3-ai-lab') . esc_html($error_message),
                'code' => 501,
                'result' => 0
            ];
        }

        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            $decoded_response = json_decode($response_body, true);

            $error_message = isset($decoded_response['error']['message']) 
                ? $decoded_response['error']['message'] 
                : 'HTTP Error ' . $status_code;
                
            $error_type = isset($decoded_response['error']['type']) 
                ? $decoded_response['error']['type'] 
                : 'unknown';
                

            switch ($status_code) {
                case 401:
                    return [
                        'msg' => esc_html__('DeepSeek Authentication failed . Please check your API key.', 'oc3-ai-lab'),
                        'code' => 401,
                        'result' => 401
                    ];
                
                case 400:
                    if (strpos($error_message, 'API key') !== false) {
                        return [
                            'msg' => esc_html__('Invalid DeepSeek API key. Please check your API key configuration.', 'oc3-ai-lab'),
                            'code' => $status_code,
                            'result' => $status_code
                        ];
                    }
                    break;
                    
                case 429:
                    if (strpos($error_message, 'quota') !== false) {
                        return [
                            'msg' => esc_html__('DeepSeek API quota exceeded.', 'oc3-ai-lab'),
                            'code' => $status_code,
                            'result' => $status_code
                        ];
                    } else {
                        return [
                            'msg' => esc_html__('DeepSeek rate limit exceeded. Please try again later.', 'oc3-ai-lab'),
                            'code' => $status_code,
                            'result' => $status_code
                        ];
                    }
                    
                case 500:
                case 502:
                case 503:
                case 504:
                    return [
                        'msg' => esc_html__('DeepSeek service is currently unavailable. Please try later.', 'oc3-ai-lab'),
                        'code' => $status_code,
                        'result' => $status_code
                    ];
            }


            return [
                'msg' => esc_html__('DeepSeek API error: ', 'oc3-ai-lab') . esc_html($error_message),
                'code' => $status_code,
                'result' => $status_code
            ];
        }

        $response_body = wp_remote_retrieve_body($response);
        $decoded_response = json_decode($response_body, true);
        $oc3ailab_use_usage = get_option('oc3ailab_use_usage', 0);
        if ($oc3ailab_use_usage && isset($decoded_response['usage'])) {
            if (is_array($decoded_response['usage']) && isset($decoded_response['usage']['prompt_tokens']) && isset($decoded_response['usage']['completion_tokens'])) {
                if (!class_exists('OC3AiLab_UsageUtils')) {
                            $pp = OC3AILAB_PATH . '/lib/helpers/UsageUtils.php';
                            include_once $pp;

                        }
                        $user_id = get_current_user_id();
                        $model = false;
                        $path = OC3AILAB_PATH . "/lib/models/ChatBotModel.php";
                        if (file_exists($path)) {
                            $model_name = OC3AILAB_CLASS_PREFIX . ucfirst('ChatBotModel');
                            $model = new $model_name();
                            //ucfirst()
                        }

                        $bot = $model->getChatBotSettings($bot_id);
                        if(is_object($bot) && isset($bot->id) && $bot->id > 0){
                            OC3AiLab_UsageUtils::recordUsage($selected_model, $user_id, 1, $bot->id, $decoded_response['usage']['prompt_tokens'] , $decoded_response['usage']['completion_tokens']);
                        }
            }
        }
        if (isset($decoded_response['choices'][0]['message']['content'])) {
            return  [
                'msg' => trim($decoded_response['choices'][0]['message']['content']),
                'code' => 200,
                'result' => 200
            ];
        } else {
            
            return [
                'msg' => esc_html__('Unexpected response format from DeepSeek.', 'oc3-ai-lab'),
                'code' => $status_code,
                'result' => $status_code
            ];
        }
    } catch (Exception $e) {

        return [
            'msg' => esc_html__('Error when processing DeepSeek request: ', 'oc3-ai-lab') . esc_html($e->getMessage()),
            'code' => 500,
            'result' => 500
        ];
    }
}
        
        

public function loadModel($name) {
            $path = OC3AILAB_PATH . "/lib/models/" . $name . ".php";
            if (file_exists($path)) {
                include_once $path;
                $model_name = OC3AILAB_CLASS_PREFIX . ucfirst($name);

                $model = new $model_name();
                return $model;
            } else {
                return false;
            }
        }
        
       function verifyPostRequest($r, $nonce = '', $action = '') {

            $r['result'] = 0;
            if (!isset($_POST)) {
                $r['result'] = 1;
                $r['msg'] = __('Invalid request','oc3-ai-lab');
                return $r;
            }

            if (!array_key_exists($nonce, $_POST)) {
                $r['result'] = 2;
                $r['msg'] = __('Security issues','oc3-ai-lab');
                return $r;
            }

            $verify_nonce = check_ajax_referer($action, $nonce, false);

            if (!$verify_nonce) {
                $r['result'] = 3;
                $r['msg'] = __('Security issues','oc3-ai-lab');
                return($r);
            }


            return $r;
        } 
        
        public function sendRequest($conversation_history, $params, $bot_id) {
            
            $model = '';
            if (isset($params['model_deepseek']) && strlen($params['model_deepseek']) > 0) {
                $model = sanitize_text_field($params['model_deepseek']);
            } elseif (isset($params['oc3ailab_chatbot_opt_model_deepseek']) && strlen($params['oc3ailab_chatbot_opt_model_deepseek']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_model_deepseek']);
            } elseif (isset($params['oc3ailab_chatbot_opt_chat_model_deepseek']) && strlen($params['oc3ailab_chatbot_opt_chat_model_deepseek']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_chat_model_deepseek']);
            } else {
                $model = $this->getDefaultDeepSeekModel();
            }
            $max_tokens = 4096; // Default value
            
            if (isset($params['max_tokens']) && is_numeric($params['max_tokens']) && $params['max_tokens'] > 0) {
                $max_tokens = intval($params['max_tokens']);
            } elseif (isset($params['oc3ailab_chatbot_opt_max_tokens']) && is_numeric($params['oc3ailab_chatbot_opt_max_tokens']) && $params['oc3ailab_chatbot_opt_max_tokens'] > 0) {
                $max_tokens = intval($params['oc3ailab_chatbot_opt_max_tokens']);
            }

            
            $selected_model = $model;
            $this->deepseek_key = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'deepseek_key', ''));;

            try {


                if (!is_array($conversation_history)) {
                    $conversation_history = array();
                }


                $system_instructions = '';
                    if (isset($params['context']) && strlen($params['context']) > 0) {
                        $system = sanitize_text_field($params['context']);
                    } elseif (isset($params['oc3ailab_chatbot_opt_context']) && strlen($params['oc3ailab_chatbot_opt_context']) > 0) {
                        $system = sanitize_text_field($params['oc3ailab_chatbot_opt_context']);
                    } else {
                        $system = '';
                    }
                $system_instructions = $system;

                $msg_conversation = array();
                        // Add system message 
                $msg_conversation[] = array(
                    'role' => 'system',
                    'content' => $system_instructions 
                );


                foreach ($conversation_history as $message) {
                    if (is_array($message) && isset($message['role']) && isset($message['content'])) {
                        $role = $message['role'];


                        if ($role === 'bot' || $role === 'agent') {
                            $role = 'assistant';
                        }
                        if (!in_array($role, ['system', 'assistant', 'function', 'tool'])) {
                            $role = 'user';
                        }

                        $msg_conversation[] = array(
                            'role' => $role,
                            'content' => $message['content']
                        );
                    }
                }

                //$data = [];
                //$messages = [];

                $body = json_encode([
                    'model' => $selected_model,
                    'messages' => $msg_conversation,
                    'temperature' => 0.8,
                    'stream' => false,
                    'max_tokens' => $max_tokens,
                ]);

                $args = [
                    'body'        => $body,
                    'headers'     => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $this->deepseek_key,
                    ],
                    'timeout'     => 220,
                    'redirection' => 5,
                    'blocking'    => true,
                    'httpversion' => '1.0',
                    'sslverify'   => true,
                ];

                $response = wp_remote_post($this->chat_completion_endpoint, $args);

                if (is_wp_error($response)) {
                    $error_message = $response->get_error_message();

                    return [
                        'msg' => esc_html__('DeepSeek Connection error  : ', 'oc3-ai-lab') . esc_html($error_message),
                        'code' => 501,
                        'result' => 0
                    ];
                }

                $status_code = wp_remote_retrieve_response_code($response);
                if ($status_code !== 200) {
                    $response_body = wp_remote_retrieve_body($response);
                    $decoded_response = json_decode($response_body, true);

                    $error_message = isset($decoded_response['error']['message']) 
                        ? $decoded_response['error']['message'] 
                        : 'HTTP Error ' . $status_code;

                    $error_type = isset($decoded_response['error']['type']) 
                        ? $decoded_response['error']['type'] 
                        : 'unknown';


                    switch ($status_code) {
                        case 401:
                            return [
                                'msg' => esc_html__('DeepSeek Authentication failed . Please check your API key.', 'oc3-ai-lab'),
                                'code' => 401,
                                'result' => 401
                            ];

                        case 400:
                            if (strpos($error_message, 'API key') !== false) {
                                return [
                                    'msg' => esc_html__('Invalid DeepSeek API key. Please check your API key configuration.', 'oc3-ai-lab'),
                                    'code' => $status_code,
                                    'result' => $status_code
                                ];
                            }
                            break;

                        case 429:
                            if (strpos($error_message, 'quota') !== false) {
                                return [
                                    'msg' => esc_html__('DeepSeek API quota exceeded.', 'oc3-ai-lab'),
                                    'code' => $status_code,
                                    'result' => $status_code
                                ];
                            } else {
                                return [
                                    'msg' => esc_html__('DeepSeek rate limit exceeded. Please try again later.', 'oc3-ai-lab'),
                                    'code' => $status_code,
                                    'result' => $status_code
                                ];
                            }

                        case 500:
                        case 502:
                        case 503:
                        case 504:
                            return [
                                'msg' => esc_html__('DeepSeek service is currently unavailable. Please try later.', 'oc3-ai-lab'),
                                'code' => $status_code,
                                'result' => $status_code
                            ];
                    }


                    return [
                        'msg' => esc_html__('DeepSeek API error: ', 'oc3-ai-lab') . esc_html($error_message),
                        'code' => $status_code,
                        'result' => $status_code
                    ];
                }

                $response_body = wp_remote_retrieve_body($response);
                $decoded_response = json_decode($response_body, true);
                $oc3ailab_use_usage = get_option('oc3ailab_use_usage', 0);
                if ($oc3ailab_use_usage && isset($decoded_response['usage'])) {
                    if (is_array($decoded_response['usage']) && isset($decoded_response['usage']['prompt_tokens']) && isset($decoded_response['usage']['completion_tokens'])) {
                        if (!class_exists('OC3AiLab_UsageUtils')) {
                                    $pp = OC3AILAB_PATH . '/lib/helpers/UsageUtils.php';
                                    include_once $pp;

                                }
                                $user_id = get_current_user_id();
                                $model = false;
                                $path = OC3AILAB_PATH . "/lib/models/ChatBotModel.php";
                                if (file_exists($path)) {
                                    $model_name = OC3AILAB_CLASS_PREFIX . ucfirst('ChatBotModel');
                                    $model = new $model_name();
                                    //ucfirst()
                                }
                                
                                if($bot_id > 0){
                                    $bot = $model->getChatBotSettings($bot_id);
                                    if(is_object($bot) && isset($bot->id) && $bot->id > 0){
                                        OC3AiLab_UsageUtils::recordUsage($selected_model, $user_id, 1, $bot->id, $decoded_response['usage']['prompt_tokens'] , $decoded_response['usage']['completion_tokens']);
                                    }
                                }
                    }
                }
                if (isset($decoded_response['choices'][0]['message']['content'])) {
                    return  [
                        'msg' => trim($decoded_response['choices'][0]['message']['content']),
                        'code' => 200,
                        'result' => 200
                    ];
                } else {

                    return [
                        'msg' => esc_html__('Unexpected response format from DeepSeek.', 'oc3-ai-lab'),
                        'code' => $status_code,
                        'result' => $status_code
                    ];
                }
            } catch (Exception $e) {

                return [
                    'msg' => esc_html__('Error when processing DeepSeek request: ', 'oc3-ai-lab') . esc_html($e->getMessage()),
                    'code' => 500,
                    'result' => 500
                ];
            }
        }    
        
        


    }

}

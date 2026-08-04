<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_XAi')) {

    class OC3AiLab_XAi {

        public  $gpt_key = '';
        public  $model = '';
        public  $chat_completion_endpoint = 'https://api.x.ai/v1/chat/completions';
        public  $http_client = 'wp';
        public  $headers = [];
        public $timeout = 50;
        
        
        
        
        public function __construct() {
            $this->model = OC3AiLab_Utils::getDefaultXaiModel();
            $api_key = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'xai_key', ''));
            $this->headers['Authorization'] = 'Bearer ' . $api_key;
        }
        

        /* tests if response from ChatGPT API has correct fromat and contains all respected fields
         * $response - json decoded response from ChatGPT API
         *  */

        public  function testResponse($response) {
            if (is_object($response) && isset($response->choices) && is_array($response->choices) && count($response->choices) > 0) {
                $choice = $response->choices[0];
                if (is_object($choice) && isset($choice->message) && is_object($choice->message) && isset($choice->message->content)) {
                    return true;
                }
            }
            return false;
        }
        
        /*
          method parses response from ChatGPT chat completion API and gets message
         *  $response - json decoded response from ChatGPT API
         *          */

        public function getResponseMessage($response) {

            if (is_object($response) && isset($response->choices) && is_array($response->choices) && count($response->choices) > 0) {
                $choice = $response->choices[0];
                if (is_object($choice) && isset($choice->message) && is_object($choice->message) && isset($choice->message->content)) {
                    $resp_text = $choice->message->content;
                    return $resp_text;
                }
            }
            return '';
        }

        
        
        
         /* sends request to chatGPT API and returns response in format:       [error_code,response]
        @param $body_str     string  that is json encoded array in format 
         * defined  */
        
        public  function sendChatRequest($body_str = '', $method = 'POST', $url = '') {
            
            $r_url = is_string($url) && strlen($url) > 0? $url: $this->chat_completion_endpoint;
            if (strlen($this->gpt_key) == 0) {
                $this->gpt_key = get_option(OC3AILAB_PREFIX_LOW . 'xai_key', ''); //oc3ailab_open_ai_gpt_key
            }
            $headers = [
                "Content-Type" => "application/json",
                "Authorization" => "Bearer " . $this->gpt_key
            ];
            global $wp_version;
            $response_timeout = (int) get_option(OC3AILAB_PREFIX_LOW . 'response_timeout', 120);

            $request_options = array(
                'method' => $method,
                'body' => $body_str,
                'headers' => $headers,
                'user-agent' => $wp_version . '; ' . home_url(),
                'httpversion' => '1.1',
                'timeout' => $response_timeout,
                'sslverify' => false,
                'stream' => false);
            if($body_str == '[]'){
                unset($request_options['body']);
            }
            $response = wp_remote_request($r_url,$request_options);
            if(is_wp_error($response)){
                return array(0, [$response->get_error_code(), $response->get_error_message()]);
            }
            else{
                if(is_array($response) && array_key_exists('response', $response) && is_array($response['response']) && array_key_exists('code', $response['response'])){
                    $code = $response['response']['code'];
                    if($code == 200){
                        return [1, wp_remote_retrieve_body($response)];
                    }else{
                        if(array_key_exists('body', $response) && is_string($response['body'])){
                            $resp_body = json_decode($response['body']);
                            if(isset($resp_body->error) && isset($resp_body->error->message)){
                                return [0, $resp_body->error->message];
                            }
                        }
                        return [0, $response['response']['message']  ];
                    }
                }else{
                    return [0, wp_remote_retrieve_body($response)];
                }    
            }
            
            return array(0, [0, 'unknown error']);
        }
        
        
        public  function sendCompletion($data) {

            $model = isset($data['model']) ? $data['model'] : $this->model;
            if($model == 'grok-2-1212'){//deprecated
                $model = OC3AiLab_Utils::getDefaultXaiModel();
            }
            $temperature = isset($data['temperature']) ? (float)$data['temperature'] : 1.0;
            $max_tokens = isset($data['max_tokens']) ? (int)$data['max_tokens'] : 4096;

            if ($temperature < 0 || $temperature > 2) {
                return [0, "Error: Temperature must be between 0 and 2"];
            }
            if ($max_tokens <= 0) {
                return [0, "Error: max_tokens must be positive"];
            }
            $valid_roles = ['system', 'user', 'assistant'];
            if(trim($data['system']) > 0){
                $msgs = [["role" => "system", "content" => $data['system']]];
            }else{
                $msgs = [];
            }
            if (isset($data["messages"])) {
                foreach ($data["messages"] as $msg) {
                    $content = trim($msg['content']);
                    if(strlen($content) == 0){
                        continue;
                    }
                    $role = $msg['role'];
                    if (!in_array($role, $valid_roles)) {
                        return [0, "Error: Invalid role '$role' provided"];
                    }
                    $msgs[] = ['role' => $msg['role'], 'content' => $msg['content']];
                }
            }
            // Filter out empty content messages
            /*$msgs = array_filter($msgs, function($msg) {
                return !empty(trim($msg['content']));
            });*/
            // Check if messages array is empty
            if (empty($msgs)) {
                
		return [0, esc_html__('Error: No valid messages provided', 'oc3-ai-lab')];
            }
            $body = ["model" => $model, "temperature" => $temperature, "max_tokens" => $max_tokens,
                "messages" => $msgs
            ];
            $body_str = wp_json_encode($body);
            if ($body_str === false) {
                
                return [0, esc_html__('Error: Failed to encode request body', 'oc3-ai-lab')];
            }
            $result = $this->sendChatRequest($body_str);
            //var_dump($result);
            return $result;
        }

    }

}

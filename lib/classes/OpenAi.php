<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_OpenAi')) {

    class OC3AiLab_OpenAi {

        public  $gpt_key = '';
        public  $model = 'gpt-4o-mini';
        public  $files_api_url = 'https://api.openai.com/v1/files';
        public  $chat_completion_endpoint = 'https://api.openai.com/v1/chat/completions';
        public  $assistant_api = 'https://api.openai.com/v1/assistants';
        public  $thread_url = "https://api.openai.com/v1/threads";
        public  $http_client = 'wp';
        public  $embeddings_api_url = 'https://api.openai.com/v1/embeddings';
        public  $headers = [];
        public $timeout = 50;
        
        public  $o1_models = [
            'o1-preview' => 'O1 Preview',
            'o1-mini' => 'O1 Mini',
            'o1-preview-2024-09-12' => 'o1-preview-2024-09-12',
            'o1-2024-12-17' => 'o1-2024-12-17',
            'o1-mini-2024-09-12' => 'o1-mini-2024-09-12',
            'o1' => 'o1',
            'o3-mini' => 'o3-mini',
            'o3-mini-2025-01-31' => 'o3-mini-2025-01-31',
            
        ];
        
        
        public function __construct() {
            
            $api_key = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', ''));
            $this->headers['Authorization'] = 'Bearer ' . $api_key;
        }
        

        public function checkNewModel($model = ''){
            
            $o1_models = $this->o1_models;
            if (isset($model) && array_key_exists($model, $o1_models)) {
                return true;
            }
            
            return false;
            
        }
        
        public function check5Model($model = ''){

            
            if (strpos($model,'pt-5')> 0) {
                return true;
            }
            
            return false;
            
        }
        /**
         * @param $opts
         * @return bool|string
         */
        public function doEmbeddings($opts)
        {
            $url = $this->embeddings_api_url;

            return $this->sendRequest($url, 'POST', $opts);
        }
        
         /**
         new send method
         */
        private function sendRequest(string $url, string $method, array $opts = [])
        {
            // Handle model-specific adjustments (like for o1-mini)
            $opts = $this->processO1Models($opts);

            $post_fields = wp_json_encode($opts);

            $this->headers['Content-Type'] = 'application/json';
 
            $stream = false;
            if (array_key_exists('stream', $opts) && $opts['stream']) {
                $stream = true;
            }
            $request_options = array(
                'timeout' => $this->timeout,
                'headers' => $this->headers,
                'method' => $method,
                'body' => $post_fields,
                'stream' => $stream
            );
            if($post_fields == '[]'){
                unset($request_options['body']);
            }
            $response = wp_remote_request($url,$request_options);
            if(is_wp_error($response)){
                return wp_json_encode(array('error' => array('message' => $response->get_error_message())));
            }
            else{
                if ($stream){
                    return $this->response;
                }
                else{
                    return wp_remote_retrieve_body($response);
                }
            }
        }
        
        
        private function processO1Models(array $opts): array
        {

            $o1_models = $this->o1_models;
            if (isset($opts['model']) && array_key_exists($opts['model'], $o1_models)) {
                //  'max_completion_tokens' instead of 'max_tokens'
                if (array_key_exists('max_tokens', $opts)) {
                    $opts['max_completion_tokens'] = $opts['max_tokens'];
                    unset($opts['max_tokens']);
                }
        
                if (isset($opts['top_p']) && $opts['top_p'] != 1) {
                    $opts['top_p'] = 1;
                }
        
                if (isset($opts['presence_penalty']) && $opts['presence_penalty'] != 0) {
                    $opts['presence_penalty'] = 0;
                }
        

                if (isset($opts['frequency_penalty']) && $opts['frequency_penalty'] != 0) {
                    $opts['frequency_penalty'] = 0;
                }

                if (isset($opts['temperature']) && $opts['temperature'] != 1) {
                    $opts['temperature'] = 1;
                }
            }
        
            return $opts;
        }


    }

}
<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_AiRequest')) {

    class OC3AiLab_AiRequest {

        public static $gpt_key = '';
        public static $model = 'gpt-4o-mini';
        public static $files_api_url = 'https://api.openai.com/v1/files';
        public static $chat_completion_endpoint = 'https://api.openai.com/v1/chat/completions';
        public static $assistant_api = 'https://api.openai.com/v1/assistants';
        public static $thread_url = "https://api.openai.com/v1/threads";
        public static $http_client = 'curl';
        public static $default_headers = null;
        
        /* prepares chat completion chatGPT API request and calls :sendChatGptRequest
          @param $data     array  received from Edit&Extend metabox form
         * see https://platform.openai.com/docs/api-reference/chat/create 
          Returns the array in format  [error_code,response] see sendChatGptRequest
         *          */

        public static function sendChatGptEdit($data) {

            $model = $data['model'];
            if (!class_exists('OC3AiLab_OpenAi')) {
                require_once OC3AILAB_PATH . '/lib/classes/OpenAi.php';
            }
            $open_ai = new OC3AiLab_OpenAi();
            $if_new_model = $open_ai->checkNewModel($data['model']);
            $max_tokens = $data['max_tokens'];
            $instruction = $data['instruction'];
            if ($if_new_model) {

                $body = ["model" => $model, "temperature" => 1, "max_completion_tokens" => $max_tokens,
                    "messages" => [
                        ["role" => "user", "content" => "Help to change user\'s text according to such instruction:" . $instruction . ' User text: ' . $data['text']]
                    ]
                ];
            } else {


                $temperature = $data['temperature'];

                $body = ["model" => $model, "temperature" => $temperature, "max_tokens" => $max_tokens,
                    "messages" => [
                        ["role" => "system", "content" => "Help to change user\'s text according to such instruction:" . $instruction],
                        ["role" => "user", "content" => $data['text']]
                    ]
                ];
            }
            $body_str = wp_json_encode($body);
            $result = self::sendChatGptRequest($body_str);
            return $result;
        }

        /* prepares chat completion chatGPT API request and calls :sendChatGptRequest
          @param $data     array  received from client side form
         * see https://platform.openai.com/docs/api-reference/chat/create 
          Returns the array in format  [error_code,response] see sendChatGptRequest
         *          */

        public static function sendChatGptCompletion($data) {

            $model = $data['model'];
            $temperature = $data['temperature'];

            $max_tokens = $data['max_tokens'];
            if (!class_exists('OC3AiLab_OpenAi')) {
                require_once OC3AILAB_PATH . '/lib/classes/OpenAi.php';
            }
            $open_ai = new OC3AiLab_OpenAi();
            $if_new_model = $open_ai->checkNewModel($data['model']);
            $if_5_model = $open_ai->check5Model($data['model']);
            if (!$if_new_model) {
                $msgs = [["role" => "system", "content" => $data['system']]];
            }

            if (isset($data["messages"])) {
                foreach ($data["messages"] as $msg) {
                    $msgs[] = ['role' => $msg['role'], 'content' => $msg['content']];
                }
            }
            if($if_5_model){
                $temperature = 1;
            }
            $body = ["model" => $model, "temperature" => $temperature,
                "top_p" => $data['top_p'], "presence_penalty" => $data['presence_penalty'],
                "frequency_penalty" => $data['frequency_penalty'],
                "messages" => $msgs
            ];
            
            if($if_5_model){
                $body["max_completion_tokens"] = $max_tokens;
            }
            elseif ($if_new_model) {
                $body["max_completion_tokens"] = $max_tokens;
            } else {
                $body["max_tokens"] = $max_tokens;
            }
            if ($if_new_model) {
                if (isset($body['top_p']) && $body['top_p'] != 1) {
                    $body['top_p'] = 1;
                }

                if (isset($body['presence_penalty']) && $body['presence_penalty'] != 0) {
                    $body['presence_penalty'] = 0;
                }


                if (isset($body['frequency_penalty']) && $body['frequency_penalty'] != 0) {
                    $body['frequency_penalty'] = 0;
                }

                if (isset($body['temperature']) && $body['temperature'] != 1) {
                    $body['temperature'] = 1;
                }
            }
            $body_str = wp_json_encode($body);
            $result = self::sendChatGptRequest($body_str);
            //var_dump($result);
            return $result;
        }

        /* sends request to chatGPT API and returns response in format:       [error_code,response]
          @param $body_str     string  that is json encoded array in format
         * defined https://platform.openai.com/docs/api-reference/chat/create */

        public static function sendChatGptRequest($body_str = '', $method = 'POST', $url = '') {

            $r_url = is_string($url) && strlen($url) > 0 ? $url : self::$chat_completion_endpoint;
            if (strlen(self::$gpt_key) == 0) {
                self::$gpt_key = get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', ''); //oc3ailab_open_ai_gpt_key
            }
            $headers = [
                "Content-Type" => "application/json",
                "Authorization" => "Bearer " . self::$gpt_key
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
            $response = wp_remote_request($r_url, $request_options);
            if (is_wp_error($response)) {
                return array(0, [$response->get_error_code(), $response->get_error_message()]);
            } else {
                if (is_array($response) && array_key_exists('response', $response) && is_array($response['response']) && array_key_exists('code', $response['response'])) {
                    $code = $response['response']['code'];
                    if ($code == 200) {
                        return [1, wp_remote_retrieve_body($response)];
                    } else {
                        if (array_key_exists('body', $response) && is_string($response['body'])) {
                            $resp_body = json_decode($response['body']);
                            if (isset($resp_body->error) && isset($resp_body->error->message)) {
                                return [0, $resp_body->error->message];
                            }
                        }
                        return [0, $response['response']['message']];
                    }
                } else {
                    return [0, wp_remote_retrieve_body($response)];
                }
            }

            return array(0, [0, 'unknown error']);
        }

        /* sends GET request to chatGPT API . It is used for example when getting all list of models
          @param $url     string  that is url of API Endpoint
         */

        public static function getFromUrl($url) {

            return self::sendChatGptRequest('', 'GET', $url);
        }

        /* tests if response from ChatGPT API has correct fromat and contains all respected fields
         * $response - json decoded response from ChatGPT API
         *  */

        public static function testChatGptResponse($response) {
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

        public static function getChatGptResponseEditMessage($response) {

            if (is_object($response) && isset($response->choices) && is_array($response->choices) && count($response->choices) > 0) {
                $choice = $response->choices[0];
                if (is_object($choice) && isset($choice->message) && is_object($choice->message) && isset($choice->message->content)) {
                    $resp_text = $choice->message->content;
                    return $resp_text;
                }
            }
            return '';
        }
        
        public static function getUsage($response) {
            $usage = [0, 0];
            if (is_object($response) && isset($response->usage) && is_object($response->usage) && isset($response->usage->prompt_tokens)) {
                $usage[0] = $prompt_tokens = $response->usage->prompt_tokens;
                $usage[1] = $completion_tokens = $response->usage->completion_tokens; //completion_tokens
                
            }
            return $usage;
        }


        public static function createAssistantRetrievalV2($options) {

           
        }

        public static function updateAssistantRetrievalV2($options) {


        }

        public static function updateAssistantRetrievalFileV2($options) {


        }

        public static function removeAssistantV2($assistant_id = '') {


        }

        public static function createThread($user_msg = '') {


        }

        public static function addAssistantMessage($thread_id, $user_msg) {


        }

        public static function retryRequest() {
            // API endpoint

        }

        public static function processOpenaiResponse($response) {

            if (isset($response['data'])) {
                $assistant_responses = array_filter($response['data'], function ($message) {
                    return $message['role'] === 'assistant';
                });

                if (!empty($assistant_responses)) {
                    // Get the latest assistant message
                    $latest_response = end($assistant_responses);
                    return $latest_response['content'][0]['text']['value'];
                }
            }
            
            return __('A response to your submission is still not received, please continue to be patient or reword your question.', 'oc3-ai-lab');
        }

        public static function runAssistantV1($thread_id, $assistant_id, $instruction) {


        }

        private static function oa_headers($api_key = null) {
            $key = $api_key ?: (self::$gpt_key ?: get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', ''));
            return [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $key,
                'OpenAI-Beta'  => 'assistants=v2',
            ];
        }

        // Small helper: fetch a single run
        public static function getRun($thread_id, $run_id, $api_key = null) {
            $url = "https://api.openai.com/v1/threads/{$thread_id}/runs/{$run_id}";
            $resp = wp_remote_get($url, [
                'headers' => self::oa_headers($api_key),
                'timeout' => 60,
            ]);
            if (is_wp_error($resp)) {
                return ['error' => $resp->get_error_message()];
            }
            return json_decode(wp_remote_retrieve_body($resp), true);
        }

        // Wait/poll until run reaches a terminal state or timeout
        private static function waitForRunUsage($thread_id, $run_id, $api_key = null, $max_wait_sec = 60) {
            $started   = time();
            $sleep     = 0.6;  // start interval
            $max_sleep = 2.5;  // cap interval

            while (true) {
                $run = self::getRun($thread_id, $run_id, $api_key);
                if (!is_array($run)) {
                    return ['error' => 'Unexpected run payload'];
                }
                $status = $run['status'] ?? 'unknown';

                // Terminal states
                if (in_array($status, ['completed', 'failed', 'cancelled', 'expired'], true)) {
                    return [
                        'status' => $status,
                        'usage'  => $run['usage'] ?? null,
                        'model'  => $run['model'] ?? null,
                        'run'    => $run,
                    ];
                }

                // Timeout?
                if ((time() - $started) >= $max_wait_sec) {
                    return [
                        'status' => $status,
                        'usage'  => $run['usage'] ?? null,
                        'model'  => $run['model'] ?? null,
                        'timeout' => true,
                        'run'    => $run,
                    ];
                }

                // Backoff then continue
                usleep((int)($sleep * 1000));
                $sleep = min($max_sleep, $sleep * 1.4);
            }
        }
        
        public static function runAssistant($thread_id, $assistant_id, $instruction, $collect_usage = true, $max_wait_sec = 60) {


        }

        
        public static function uploadFile($file_path) {
            $http_client = self::$http_client;
            if (strlen(self::$gpt_key) == 0) {
                self::$gpt_key = get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', '');
            }
            switch ($http_client) {
                case 'curl':
                    if (!class_exists('OC3AiLab_CurlClient')) {
                        require_once OC3AILAB_PATH . '/lib/helpers/CurlClient.php';
                    }
                    return OC3AiLab_CurlClient::uploadFile($file_path, self::$files_api_url, self::$gpt_key);
                    break;

                default:
                    if (!class_exists('OC3AiLab_CurlClient')) {
                        require_once OC3AILAB_PATH . '/lib/helpers/CurlClient.php';
                    }
                    return OC3AiLab_CurlClient::uploadFile($file_path, self::$files_api_url, self::$gpt_key);
            }
        }

        public static function removeFileV2($id_file) {


        }

        public static function listAssistantMessages($thread_id) {


        }

        public static function getRunStepsStatus($thread_id, $run_id) {

        }

        public static function runAssistantStream($thread_id, $assistant_id, $instruction) {//TO-DO add 


        }

        public static function runAssistantStream2($thread_id, $assistant_id, $instruction) {

        }
    }

}

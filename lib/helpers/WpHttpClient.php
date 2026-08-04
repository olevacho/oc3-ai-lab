<?php

if (!class_exists('OC3AiLab_WpHttpClient')) {

    class OC3AiLab_WpHttpClient {

        public static $stream_answer = '';
        public static $partial_file_path = ''; // Store partial file paths
        public static $thread_message = false;
        public static $annotations = [];

        public static $run_id = null;
        public static $run_usage = null;

        public static function sendWpRequest($url, $args) {
            $response = wp_remote_request($url, $args);

            if (is_wp_error($response)) {
                return "Error: " . $response->get_error_message();
            }

            return wp_remote_retrieve_body($response);
        }

        

        public static function handleEvent($data) {
            $debugger = OC3AiLab_Utils::$global_logger;
            $debug_log = (get_option( 'oc3ailab_debug', 0 ) > 0) && is_object($debugger) && strlen(OC3AiLab_Utils::$log_id) > 0;
            
            
            
            if (!empty($data)) {
                $obj = json_decode($data, true);
                if (!$obj) {
                    return $data; // keep old behavior
                }
                // --- NEW: unwrap Assistants v2 SSE envelope if present ---------------
                // Many lines look like: {"event":"thread.run.created","data":{...}}
                $event   = $obj['event'] ?? null;
                $payload = $obj['data']  ?? null;
                if ($event && is_array($payload)) {
                    // Capture run_id / usage from run lifecycle events
                    switch ($event) {
                        case 'thread.run.created':
                        case 'thread.run.in_progress':
                        case 'thread.run.queued':
                        case 'thread.run.requires_action':
                        case 'thread.run.completed':
                        case 'thread.run.failed':
                        case 'thread.run.cancelled':
                        case 'thread.run.expired':
                            if (!empty($payload['id'])) {
                                self::$run_id = $payload['id'];
                            }
                            if (!empty($payload['usage']) && is_array($payload['usage'])) {
                                // usage = { prompt_tokens, completion_tokens, total_tokens }
                                self::$run_usage = $payload['usage'];
                            }
                            break;
                    }

                    // For downstream legacy logic, operate on the inner payload
                    $obj = $payload;
                }

                // --- NEW: also catch bare run objects (in case stream sends them) ----
                if (($obj['object'] ?? '') === 'thread.run') {
                    if (!empty($obj['id'])) {
                        self::$run_id = $obj['id'];
                    }
                    if (!empty($obj['usage']) && is_array($obj['usage'])) {
                        self::$run_usage = $obj['usage'];
                    }
                }
                
                
                
                if (!class_exists('OC3AiLab_FileExtender')) {
                    require_once OC3AILAB_PATH . '/lib/classes/FileExtender.php';
                }

                $fext = new OC3AiLab_FileExtender();
                
                // 🔹 Handle Regular Text Responses
                if ($obj && isset($obj['delta']['content'])) {
                    foreach ($obj['delta']['content'] as $content) {
                        if ($content['type'] === 'text' && isset($content['text']['value'])) {
                            $text_value = $content['text']['value'];
                            $annotations = isset($content['text']['annotations']) ? $content['text']['annotations'] : [];
                            foreach ($annotations as $annotation) {
                                self::$annotations[] = $annotation;
                            }
                            // Process text with annotations (e.g., file citations)
                            $filtered_text = $text_value; //$fext->assistantapiFilterResponseStream($text_value, $annotations, $obj,self::$annotations);
                            self::$stream_answer .= $filtered_text;
                        }
                    }
                }
                // 🔹 2. Handle `tool_calls` from Final API Response
                if ($obj && isset($obj['step_details']['tool_calls'])) {
                    $fl2 = __DIR__ . "/tool_calls" . wp_rand(10000, 99999) . ".txt";
                    $logvar = $obj;

                    if($debug_log){
                        $ldata = [];
                        $ldata['id_user'] = get_current_user_id();
                        $ldata['typeof_message'] = 1;
                        $ldata['id_actor'] = '';
                        $ldata['messages'] = wp_json_encode($obj);
                        $ldata['sourcetable'] = 'oc3ailab_messages_log';
                        $ldata['ipaddress'] = sanitize_text_field(OC3AiLab_Utils::getIpAddress());
                        $ldata['event_id'] = sanitize_text_field(OC3AiLab_Utils::$log_id);
                        $ldata['comments'] = sanitize_text_field('handleEvent debug $object');
                        $debugger->insertDebugRecord($ldata);
                    }
                    foreach ($obj['step_details']['tool_calls'] as $tool_call) {
                        if ($tool_call['type'] === 'code_interpreter' && isset($tool_call['code_interpreter']['outputs'])) {
                            foreach ($tool_call['code_interpreter']['outputs'] as $output) {
                                if (isset($output['file_id'])) {
                                    $file_id = $output['file_id'];

                                    // 🔹 Handle the file link properly
                                    $filtered_text = $fext->assistantapiFilterResponseStream("", [], ["file_id" => $file_id, "file_name" => basename($file_id)]);
                                    self::$stream_answer .= $filtered_text;
                                }
                            }
                        }

                        if ($tool_call['type'] === 'code_interpreter' && isset($tool_call['code_interpreter']['input'])) {
                            $input_text = trim($tool_call['code_interpreter']['input']);
                            //self::$partial_file_path .= $input_text;
                            // 🔹 Check if the input contains a file path instead of Python code
                            $matches = [];
                            if (preg_match('/\/mnt\/data\/.*\.(docx|pdf|txt|csv)$/', self::$partial_file_path, $matches)) {
                                $file_id = $matches[0]; // Extract full file path
                                self::$partial_file_path = ''; // Reset buffer
                                // 🔹 Process only actual filenames (ignore Python code)
                                $filtered_text = $fext->assistantapiFilterResponseStream("", [], ["file_id" => $file_id, "file_name" => basename($file_id)]);
                                self::$stream_answer .= $filtered_text;
                            } else {
                                // 🔹 Ignore Python execution commands (they are not file paths)
                                self::$partial_file_path .= $input_text;
                            }
                        }
                    }
                }

                
                if ($obj && isset($obj['object']) && $obj['object'] == 'thread.message' && isset($obj['status']) && $obj['status'] == 'completed' && isset($obj['content'])) {
                    $fl2 = __DIR__ . "/response_assistant_message_completed" . wp_rand(10000, 99999) . ".txt";
                    $logvar = $obj;

                    if($debug_log){
                        $ldata = [];
                        $ldata['id_user'] = get_current_user_id();
                        $ldata['typeof_message'] = 1;
                        $ldata['id_actor'] = '';
                        $ldata['messages'] = wp_json_encode($obj);
                        $ldata['sourcetable'] = 'oc3ailab_messages_log';
                        $ldata['ipaddress'] = sanitize_text_field(OC3AiLab_Utils::getIpAddress());
                        $ldata['event_id'] = sanitize_text_field(OC3AiLab_Utils::$log_id);
                        $ldata['comments'] = sanitize_text_field('handleEvent debug $object');
                        $debugger->insertDebugRecord($ldata);
                    }
                    $content = $obj['content'];
                    if (is_array($content) && count($content) > 0) {

                        $content = $content[0];
                        if (isset($content['type']) && $content['type'] == 'text' && is_array($content['text'])) {
                            $text = $content['text'];
                            if (is_array($text) && isset($text['value']) && isset($text['annotations'])) {
                                $annotations = $text['annotations'];
                                foreach ($annotations as $annotation) {
                                    self::$annotations[] = $annotation;
                                }
                                $text_value = $text['value'];
                                //$filtered_text = $fext->assistantapiFilterResponseStream($text_value, $annotations, $content,self::$annotations);
                                //self::$stream_answer .= $filtered_text;
                                self::$thread_message = $obj;
                            }
                        }
                    }
                }

                return $obj;
            }
            return $data;
        }

        

        public static function openStreamFast($url, $args) {
            self::$stream_answer = ''; // Reset buffer
            //
            // Make request
            $response = wp_remote_request($url, $args);

            if (is_wp_error($response)) {
                return ["Error: " . $response->get_error_message(), false];
            }

            $body = wp_remote_retrieve_body($response);
            $lines = explode("\n", $body);

            foreach ($lines as $line) {
                if (strpos($line, 'data:') === 0) {
                    $data = trim(substr($line, strlen('data:')));
                    self::handleEvent($data);
                }
            }

            return [self::$stream_answer, self::$annotations, self::$thread_message]; // Return final accumulated response
        }
        
        public static function openStream($url, $args,  $thread_id) {
            self::$stream_answer  = '';
            self::$annotations    = [];
            self::$thread_message = null;
            self::$run_id         = null;
            self::$run_usage      = null;

            $response = wp_remote_request($url, $args);
            if (is_wp_error($response)) {
                return [["error" => $response->get_error_message()], false];
            }

            $body  = wp_remote_retrieve_body($response);
            $lines = explode("\n", $body);

            foreach ($lines as $line) {
                if (strpos($line, 'data:') === 0) {
                    $data = trim(substr($line, strlen('data:')));
                    self::handleEvent($data); // will fill answer + run_id + usage
                }
            }
            
            // If usage wasn't present in the stream, fetch it from the final run
            if (!self::$run_usage && self::$run_id) {
                $api_key = get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', '');
                $usage = self::fetchRunUsage($thread_id, self::$run_id, $api_key);
                if ($usage) {
                    self::$run_usage = $usage;
                }
            }

            // Return also the usage + run_id so you can record cost
            return [self::$stream_answer, self::$annotations, self::$thread_message, self::$run_usage, self::$run_id];
        }
        
        // Separate GET to fetch run usage if the stream didn’t include it
        public static function fetchRunUsage($thread_id, $run_id, $api_key) {
            $url = "https://api.openai.com/v1/threads/$thread_id/runs/$run_id";
            $resp = wp_remote_get($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $api_key,
                    'OpenAI-Beta'   => 'assistants=v2', // keep if you’re on Assistants v2
                    'Content-Type'  => 'application/json',
                ],
                'timeout' => 60,
            ]);

            if (is_wp_error($resp)) return null;

            $body = json_decode(wp_remote_retrieve_body($resp), true);
            return $body['usage'] ?? null;
        }

        public static function generateDownloadLink($file_id) {
            // Create a proper URL for file downloads
            return home_url("/download-file?file_id=" . urlencode($file_id));
        }
    }

}

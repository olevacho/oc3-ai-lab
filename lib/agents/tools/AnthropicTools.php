<?php

class Oc3ailab_AnthropicTools {


    public static function call_claude($args) {
        if (is_object($args)) {
            $new_arg = (array) $args;
        } else {
            $new_arg = $args;
        }
        if (!class_exists('OC3AiLab_Anthropic')) {
            require_once OC3AILAB_PATH . '/lib/integrations/anthropic/Anthropic.php';
        }
        $anthropic = new OC3AiLab_Anthropic();
        if (!is_array($new_arg)) {
            return  ['response' => 'wrong parameter'];
        }
        $prompt = $new_arg['prompt'] ?? null;
        if (!$prompt)
            return  ['response' => 'Missing prompt'];
        $model = isset($new_arg['model'])? $new_arg['model']: $anthropic->getDefaultAnthropicModel();//$new_arg['model'] ?? $anthropic->getDefaultAnthropicModel();
        $timeout = $new_arg['timeout'] ?? 100;
        $temperature = 0.7;
        $max_tokens = 1024;

        $selected_model = $model;
        $anthropic->anthropic_key = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'anthropic_key', ''));;
            
    try {
        
        $conversation_history = array();

        
       $system_instructions = $system = 'You are an SEO assistant.';

        $msg_conversation = array();
                // Add system message 
        $msg_conversation[] = array(
                    'role' => 'user',
                    'content' => $prompt
                );



        $data = [];
        $messages = [];
        $max_tokens = array_key_exists($model, Oc3ailab_AgentUtils::$claude_model_max_tokens)?Oc3ailab_AgentUtils::$claude_model_max_tokens[$model]:4000;
        $temperature = 0.8;
        $body = json_encode([
            'system' => $system_instructions,
            'model' => $selected_model,
            'messages' => $msg_conversation,
            'temperature' => $temperature,
            'stream' => false,
            'max_tokens' => $max_tokens,
        ]);

        $args = [
            'body'        => $body,
            'headers'     => [
                'Content-Type' => 'application/json',
                'x-api-key' => $anthropic->anthropic_key,
                'anthropic-version' => '2023-06-01',
                'anthropic-beta' => 'tools-2024-04-04, pdfs-2024-09-25, mcp-client-2025-04-04',
                'User-Agent' => 'AI Assistant'
            ],
            'timeout'     => 90,
            'httpversion' => '1.0',
            'sslverify'   => false,
            'method' => 'POST',
        ];

        $response = wp_remote_get($anthropic->chat_completion_endpoint, $args);

        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();

            return  ['response' => esc_html__('anthropic Connection error  : ', 'oc3-ai-lab') . esc_html($error_message)];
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
                    return  ['response' => esc_html__('Authentication failed . Please check your API key.', 'oc3-ai-lab')];
                
                case 400:

                        return  ['response' => esc_html__('Invalid  API key. Please check your API key configuration.', 'oc3-ai-lab')];

                    break;
                    
                case 429:
                    if (strpos($error_message, 'quota') !== false) {
                        return  ['response' => esc_html__(' API quota exceeded.', 'oc3-ai-lab')];
                    } else {
                        return  ['response' => esc_html__('rate limit exceeded. Please try again later.', 'oc3-ai-lab')];
                    }
                    
                case 500:
                case 502:
                case 503:
                case 504:
                    return  ['response' => esc_html__('service is currently unavailable. Please try later.', 'oc3-ai-lab')];
            }


            return  ['response' => esc_html__('API error: ', 'oc3-ai-lab').$status_code];
        }

        $response_body = wp_remote_retrieve_body($response);
        $decoded_response = json_decode($response_body, true);

        $text_content = '';
        if (isset($decoded_response['content'])) {
            foreach ( $decoded_response['content'] as $content ) {
            
            if ( $content['type'] === 'text' ) {
              $text_content .= $content['text'];
            }
          }
            
            return  ['response' =>  trim($text_content)];
        } else {
            
            return  ['response' =>  esc_html__('Unexpected response format.', 'oc3-ai-lab')];
        }
    } catch (Exception $e) {
        return   ['response' => esc_html__('Error when processing request: ', 'oc3-ai-lab') . ' 500'];
       
    }
        
    }
}

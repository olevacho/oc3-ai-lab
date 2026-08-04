<?php

class Oc3ailab_XAITools {


    public static function call_xai($args) {
        if (is_object($args)) {
            $new_arg = (array) $args;
        } else {
            $new_arg = $args;
        }
        if (!class_exists('OC3AiLab_XAi')) {
                require_once OC3AILAB_PATH . '/lib/classes/xAi.php';
        }
        $xaiclass = new OC3AiLab_XAi();
        if (!is_array($new_arg)) {
            return ['response' => 'wrong parameter'];
        }
        $prompt = $new_arg['prompt'] ?? null;
        if (!$prompt)
            return ['response' => 'Missing prompt'];
        $model = $new_arg['model'] ?? 'grok-3';
        $timeout = $new_arg['timeout'] ?? 100;
        $temperature = 0.7;

        $max_tokens = array_key_exists($model, Oc3ailab_AgentUtils::$xai_model_max_tokens)?Oc3ailab_AgentUtils::$xai_model_max_tokens[$model]:8000;
        $data = [];
        $data['model'] = $model;
        $data['max_tokens'] = $max_tokens;    
        $system = 'You are an SEO assistant.';
        $data['system'] = $system;
        $data['temperature'] = $temperature;
        $messages = [];
        $messages[] = ['role' => 'user', 'content' => $prompt];    
        $r = '';
        $data['messages'] = $messages;
        $res = $xaiclass->sendCompletion($data);
            if ($res[0] == 1) {
                $response = json_decode($res[1]);
                if ($xaiclass->testResponse($response)) {
                    $msg = $xaiclass->getResponseMessage($response);
                    return  ['response' => $msg];
                }
            } else {
                if (is_array($res) && count($res) > 0 && is_string($res[1])) {
                    $response = $res[1];
                } else {
                    $response = is_array($res) && count($res) > 0 && is_array($res[1]) && count($res[1]) > 0 ? esc_html__('Error', 'oc3-ai-lab') . ' ' . $res[1][0] . ' ' . $res[1][1] : esc_html__('Unknown error', 'oc3-ai-lab');
                }
                $r = wp_kses($response, OC3AiLab_Utils::getInstructionAllowedTags());
            }
            if (isset($response->error) && isset($response->error->message)) {
                $r = wp_kses($response->error->message, OC3AiLab_Utils::getInstructionAllowedTags());
            }

            return  ['response' => $r];
    }
}

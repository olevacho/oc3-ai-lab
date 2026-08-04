<?php

class Oc3ailab_DeepseekTools {


    public static function call_deepseek($args) {
        if (is_object($args)) {
            $new_arg = (array) $args;
        } else {
            $new_arg = $args;
        }
        if (!class_exists('OC3AiLab_XAi')) {
                require_once OC3AILAB_PATH . '/lib/integrations/deepseek/DeepSeek.php';
        }
        $dsclass = new OC3AiLab_DeepSeek();
        if (!is_array($new_arg)) {
            return ['response' => 'wrong parameter'];
        }
        $prompt = $new_arg['prompt'] ?? null;
        if (!$prompt)
            return ['response' => 'Missing prompt'];
        $model = $dsclass->getDefaultDeepSeekModel();
        $timeout = $new_arg['timeout'] ?? 100;
        $temperature = 0.7;
        $max_tokens = 8000 ;
        
        $data = [];
        $data['model_deepseek'] = $model;
        $data['max_tokens'] = $max_tokens;    
        $system = 'You are an SEO assistant.';
        $data['context'] = $system;
        $data['temperature'] = $temperature;
        $messages = [];
        $messages[] = ['role' => 'user', 'content' => $prompt];    
        $r = '';
        $data['messages'] = $messages;
        $res = $dsclass->sendRequest($messages,$data,0);
            if (is_array($res) && isset($res['code']) && $res['code'] == 200) {
                //$response = json_decode($res['msg']);
                    return  ['response' => $res['msg']];

            } else {

                    return  ['response' => $res['msg']];
            }

    }
}

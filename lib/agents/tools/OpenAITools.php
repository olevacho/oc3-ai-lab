<?php

class Oc3ailab_OpenAITools {

    public static function demo_call_openai1($args) { // string $prompt, string $provider = 'openaichatcompletions'
        if (!class_exists('OC3AiLab_OpenAi')) {
            require_once OC3AILAB_PATH . '/lib/classes/OpenAi.php';
        }
        $open_ai = new OC3AiLab_OpenAi();

        if (is_object($args)) {
            $new_arg = (array) $args;
        } else {
            $new_arg = $args;
        }
        if (!is_array($new_arg)) {
            return ['response' => 'wrong parameter'];
        }

        $prompt = $new_arg['prompt'] ?? null;
        if (!$prompt)
            return ['response' => 'Missing prompt'];
        $provider = $new_arg['provider'] ?? 'openaichatcompletions';
        $model = $new_arg['model'] ?? 'gpt-4o-mini';
        $timeout = $new_arg['timeout'] ?? 100;
        $temperature = 0.7;
        $if_new_model = $open_ai->checkNewModel($model);
        $if_5_model = $open_ai->check5Model($model);
        if ($if_5_model || $if_new_model) {
            $temperature = 1;
        }

        $api_key = get_option('oc3ailab_open_ai_gpt_key');
        if (empty($api_key)) {
            return ['response' => "OpenAI API key is not set."];
        }
        $body = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are an SEO assistant.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => $temperature,
        ]);

        //$timeout = get_option('oc3ailab_default_timeout', 100);
        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => $body,
            'timeout' => $timeout,
        ]);

        if (is_wp_error($response)) {
            return ['response' => "OpenAI error: " . $response->get_error_message()];
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        return ['response' => $data['choices'][0]['message']['content'] ?? 'No response.'];
    }

    public static function demo_call_openai($args) {
        if (!class_exists('OC3AiLab_OpenAi')) {
            require_once OC3AILAB_PATH . '/lib/classes/OpenAi.php';
        }
        if (!class_exists('Oc3ailab_AgentUtils')) {
            require_once OC3AILAB_PATH . '/lib/agents/core/Utils.php';
        }
        
        $open_ai = new OC3AiLab_OpenAi();

        // Normalize args
        $new_arg = is_object($args) ? (array) $args : $args;
        if (!is_array($new_arg)) {
            return ['response' => 'wrong parameter'];
        }

        // Only supported inputs
        $prompt = $new_arg['prompt'] ?? null;
        if (!$prompt) {
            return ['response' => 'Missing prompt'];
        }
        $provider = $new_arg['provider'] ?? 'openaichatcompletions';
        $model = $new_arg['model'] ?? 'gpt-4o-mini';
        $timeout = (int) ($new_arg['timeout'] ?? 100);

        // API key
        $api_key = get_option('oc3ailab_open_ai_gpt_key');
        if (empty($api_key)) {
            return ['response' => "OpenAI API key is not set."];
        }

        // Detect model families
        $if_new_model = $open_ai->checkNewModel($model);

        //  .
        // make the demo call robust without requiring  to change the class.
        $if_5_model = $open_ai->check5Model($model);
        if (!$if_5_model) {
            $if_5_model = (strpos($model, 'gpt-5') !== false);
        }

        // Defaults (tune these once, centrally)
        $system_prompt = 'You are an SEO assistant.';
        $max_tokens_default = Oc3ailab_AgentUtils::get_max_tokens_for_model($model); // sensible demo default; 
        // For new/5 models  previously force temperature=1 and zero-out penalties.
        $temperature = 0.7;
        $top_p = 1;
        $presence_penalty = 0;
        $frequency_penalty = 0;

        if ($if_new_model || $if_5_model) {
            $temperature = 1;
            $top_p = 1;
            $presence_penalty = 0;
            $frequency_penalty = 0;
        }

        // Messages: mimic  existing behavior:
        // - For classic models: include system message
        // - For "new" models:  previously skipped adding system message
        $messages = [];
        if (!$if_new_model) {
            $messages[] = ['role' => 'system', 'content' => $system_prompt];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        // Build body
        $body = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
            'top_p' => $top_p,
            'presence_penalty' => $presence_penalty,
            'frequency_penalty' => $frequency_penalty,
        ];
        
        
        // Token parameter differs by model family (based on  current logic)
        if ($if_new_model || $if_5_model) {
            $body['max_completion_tokens'] = $max_tokens_default;
        } else {
            $body['max_tokens'] = $max_tokens_default;
        }

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($body),
            'timeout' => $timeout,
        ]);

        if (is_wp_error($response)) {
            return ['response' => "OpenAI error: " . $response->get_error_message()];
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        // Basic hardening: show useful error if API returns one
        if (!empty($data['error']['message'])) {
            return ['response' => 'OpenAI API error: ' . $data['error']['message']];
        }
        
        return ['response' => $data['choices'][0]['message']['content'] ?? 'No response.'];
    }
}

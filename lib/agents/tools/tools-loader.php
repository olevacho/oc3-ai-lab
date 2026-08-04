<?php
defined('ABSPATH') || exit;

require_once OC3AILAB_PATH . '/lib/agents/tools/OpenAITools.php';
require_once OC3AILAB_PATH . '/lib/agents/tools/AnthropicTools.php';
require_once OC3AILAB_PATH . '/lib/agents/tools/xAITools.php';
require_once OC3AILAB_PATH . '/lib/agents/tools/DeepseekTools.php';

Oc3ailab_ToolRegistry::register_tool(
    'call_openai', [
    'label' => 'OpenAI prompt',
    'callback' => ['Oc3ailab_OpenAITools','demo_call_openai'],
    'description' => 'OpenAI prompt',
    'input_schema' => [
        'type' => 'object',
        'properties' => [
            'prompt' => ['type' => 'string'],
        'provider' => ['type' => 'string'],
            'model' => ['type' => 'string'],
            'timeout' => ['type' => 'integer']
            ],
        'required' => ['prompt']
    ]
]
);

Oc3ailab_ToolRegistry::register_tool(
    'call_claude', [
    'label' => 'Claude prompt',
    'callback' => ['Oc3ailab_AnthropicTools','call_claude'],
    'description' => 'Claude prompt',
    'input_schema' => [
        'type' => 'object',
        'properties' => [
            'prompt' => ['type' => 'string'],
        'provider' => ['type' => 'string'],
            'model' => ['type' => 'string'],
            'timeout' => ['type' => 'integer']
            ],
        'required' => ['prompt']
    ]
]
);

Oc3ailab_ToolRegistry::register_tool(
    'call_xai', [
    'label' => 'xAI prompt',
    'callback' => ['Oc3ailab_XAITools','call_xai'],
    'description' => 'xAI prompt',
    'input_schema' => [
        'type' => 'object',
        'properties' => [
            'prompt' => ['type' => 'string'],
        'provider' => ['type' => 'string'],
            'model' => ['type' => 'string'],
            'timeout' => ['type' => 'integer']
            ],
        'required' => ['prompt']
    ]
]
);

Oc3ailab_ToolRegistry::register_tool(
    'call_deepseek', [
    'label' => 'DeepSeek prompt',
    'callback' => ['Oc3ailab_DeepseekTools','call_deepseek'],
    'description' => 'DeepSeek prompt',
    'input_schema' => [
        'type' => 'object',
        'properties' => [
            'prompt' => ['type' => 'string'],
        'provider' => ['type' => 'string'],
            'model' => ['type' => 'string'],
            'timeout' => ['type' => 'integer']
            ],
        'required' => ['prompt']
    ]
]
);
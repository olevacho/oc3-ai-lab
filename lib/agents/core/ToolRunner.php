<?php

require_once __DIR__ . '/ToolRegistry.php';

class Oc3ailab_ToolRunner {

    public static function run_tool(string $tool_slug, $task): array {
        // Try in-memory registered tools
        $registered = Oc3ailab_ToolRegistry::get_all_tools();

        if (isset($registered[$tool_slug])) {
            $tool = $registered[$tool_slug];

            // Determine callback based on registration
            $callback = null;

            if (!empty($tool['function_name']) && function_exists($tool['function_name'])) {
                $callback = $tool['function_name'];
            } elseif (!empty($tool['class_name']) && !empty($tool['method_name']) && class_exists($tool['class_name'])) {
                $callback = [$tool['class_name'], $tool['method_name']];
            } elseif (!empty($tool['callback']) && is_callable($tool['callback'])) {
                $callback = $tool['callback'];
            }

            if (is_callable($callback)) {
                return call_user_func($callback, $task);
            }
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception("Callback for tool '$tool_slug' is not callable.");
        }

        // Fallback: load PHP file from tools/ directory
        $tool_file = OC3AILAB_PATH . "/lib/agents/tools/{$tool_slug}.php";
        if (!file_exists($tool_file)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception("Tool '$tool_slug' not found in registry or file.");
        }

        $task_args = [
            'task_id' => $task->id,
            'post_id' => $task->post_id,
            'task' => $task,
        ];

        $result = include $tool_file;

        if (!is_array($result)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception("Tool '$tool_slug' must return an array.");
        }

        return $result;
    }

    /**
     * Execute a single tool_call from OpenAI tool calling.
     *
     * @param array $tool_call One element from tool_calls[]
     * @param object $task
     * @return array{tool_call_id:string, output:array, output_json:string}
     * @throws Exception
     */
    public static function run_tool_call(array $tool_call, $task): array {
        $tool_call_id = (string) ($tool_call['id'] ?? '');
        $fn = $tool_call['function'] ?? [];
        $tool_slug = (string) ($fn['name'] ?? '');
        $args_json = (string) ($fn['arguments'] ?? '{}');

        if ('' === $tool_call_id || '' === $tool_slug) {
            throw new Exception('Invalid tool_call (missing id or function.name).');
        }

        $args = json_decode($args_json, true);
        if (JSON_ERROR_NONE !== json_last_error() || !is_array($args)) {
            $args = [];
        }

        // BC-friendly: tools can read $task->args, $task->tool_call_id, etc.
        $task->args = $args;
        $task->tool_call_id = $tool_call_id;
        $task->tool_slug = $tool_slug;
        $task->raw_arguments = $args_json;

        $result = self::run_tool($tool_slug, $task);

        if (!is_array($result)) {
            $result = ['result' => $result];
        }

        return [
            'tool_call_id' => $tool_call_id,
            'tool_name' => $tool_slug,
            'result' => $result,
            'result_json' => wp_json_encode($result),
        ];
    }
}

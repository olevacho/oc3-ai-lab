<?php

class Oc3ailab_ToolRegistry {
    protected static $tools = [];



    public static function register_tool(string $slug, $config_or_callback, string $description = '') {
    
	    global $wpdb;

	    // Normalize to full config array
	    $tool = is_callable($config_or_callback)
		? ['callback' => $config_or_callback, 'description' => $description]
		: $config_or_callback;

	    

	    // Extract callback-related fields
	    $callback = $tool['callback'] ?? null;
	    $label    = $tool['label'] ?? ucfirst(str_replace('_', ' ', $slug));
	    $desc     = $tool['description'] ?? '';
	    //$input_json  = isset($tool['input_schema']) ? wp_json_encode($tool['input_schema']) : null;
            
            $normalized_input = isset($tool['input_schema']) ? self::normalize_schema($tool['input_schema']) : null;
            $input_json = $normalized_input ? wp_json_encode($normalized_input) : null;
            $tool['input_schema'] = $normalized_input; // Store for runtime
            
	    $output_json = isset($tool['output_schema']) ? wp_json_encode($tool['output_schema']) : null;

	    // Determine which DB fields to use
	    $function_name = null;
	    $class_name = null;
	    $method_name = null;

	    if (is_string($callback) && function_exists($callback)) {
		// Standalone function
		$function_name = $callback;
		$tool['class_name'] = '';
		$tool['method_name'] = '';
		$tool['function_name'] = $callback;
	    } elseif (is_array($callback) && count($callback) === 2) {
		if (is_object($callback[0])) {
                    // Object method — runtime only
                    //error_log("[Oc3ailab] Cannot persist object method for tool '$slug'. Use static method instead.");
                    return;
                }

                // Static method
                $class_name = $callback[0];
                $method_name = $callback[1];
                $tool['class_name'] = $class_name;
                $tool['method_name'] = $method_name;
                $tool['function_name'] = '';
                
	    } elseif ($callback instanceof Closure) {
		// Skip DB insert for closures — warn
		//error_log("[Oc3ailab] Cannot register closure-based tool '$slug' in DB.");
		return;
	    } else {
		//error_log("[Oc3ailab] Unsupported callback format for tool '$slug'.");
		return;
	    }
	    
	    if ($function_name && !is_callable($function_name)) {
		    //error_log("[Oc3ailab] Function '$function_name' for tool '$slug' is not callable.");
		    return;
	    }
	    if ($class_name && $method_name && !is_callable([$class_name, $method_name])) {
		    //error_log("[Oc3ailab] Method {$class_name}::{$method_name} for tool '$slug' is not callable.");
		    return;
		}
	    
	    // Store in-memory for runtime usage
	    self::$tools[$slug] = $tool;

	}





    public static function get_all_tools(): array {
        return self::$tools;
    }

    public static function run_tool(string $slug, $task): array {
        if (!isset(self::$tools[$slug])) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception("Tool $slug not registered.");
        }

        return call_user_func(self::$tools[$slug]['callback'], $task);
    }
    
    
    public static function export_openai_function_schemas(): array {
        $functions = [];

        foreach (self::$tools as $slug => $tool) {
            if (empty($tool['input_schema'])) continue;

            $functions[] = [
                'type' => 'function', //  REQUIRED FIELD
                'function' => [
                    'name' => $slug,
                    'description' => $tool['description'] ?? '',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => self::convert_schema_to_properties($tool['input_schema']),
                        'required' => array_keys($tool['input_schema']),
                    ]
                ]
            ];
        }

        return $functions;
    }


	private static function convert_schema_to_properties(array $schema): array {
            $properties = [];

            if (!isset($schema['type']) || $schema['type'] !== 'object' || !isset($schema['properties'])) {
                throw new Exception("Invalid schema: expected top-level object with properties.");
            }

            foreach ($schema['properties'] as $key => $definition) {
                if (!isset($definition['type'])) {
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    throw new Exception("Missing type for property '$key'");
                }

                $properties[$key] = [
                    'type' => self::map_type($definition['type']),
                    'description' => $definition['description'] ?? ''
                ];
            }

            return $properties;
        }

	private static function map_type(string $type): string {
	    $map = [
		'string' => 'string',
		'int' => 'integer',
		'integer' => 'integer',
		'float' => 'number',
		'bool' => 'boolean',
		'boolean' => 'boolean',
		'array' => 'array',
		'object' => 'object',
	    ];

	    return $map[strtolower($type)] ?? 'string';
	}
        
        private static function normalize_schema(array $raw): array {
    // If already OpenAI compatible, return as-is
    if (isset($raw['type']) && $raw['type'] === 'object' && isset($raw['properties'])) {
        return $raw;
    }

    // Legacy format: flat key => type
    $properties = [];
    foreach ($raw as $key => $type) {
        $properties[$key] = ['type' => self::map_type($type)];
    }

    return [
        'type' => 'object',
        'properties' => $properties,
        'required' => array_keys($properties),
    ];
}




}


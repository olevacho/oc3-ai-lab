<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_AccessRegistry')) {

    class OC3AiLab_AccessRegistry {

        private static $chatbot_accessors = [];
        
        public static function registerChatbotAccessor($name, $callback, $priority = 10) {
            self::$chatbot_accessors[] = [
                'name' => $name,
                'callback' => $callback,
                'priority' => $priority
            ];

            // Sort by priority (lower number = higher priority)
            usort(self::$chatbot_accessors, function($a, $b) {
                return $a['priority'] - $b['priority'];
            });
        }
        
        // Debug method
        public static function getChatbotAccessors() {
            return self::$chatbot_accessors;
        }

        // Method to check if any providers are registered
        public static function hasChatbotAccessor() {
            return !empty(self::$chatbot_accessors);
        }
        
        public static function defaultCheckChatbotAccess($user_id, $data_parameters){
            $access_for_guest = isset($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'access_for_guests'])?(int)$data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'access_for_guests']:1;
            if($access_for_guest < 1 && $user_id < 1){
                return false;
            }
            return true;
        }
        
        public static function checkChatbotAccess($user_id, $data_parameters) {
            // Try each provider in priority order - EARLY TERMINATION
            $usedefault = true;
            foreach (self::$chatbot_accessors as $provider) {
                $result = call_user_func($provider['callback'], $user_id, $data_parameters);
                $usedefault = false;
                // If provider returns valid result, use it and stop
                if ($result !== null && isset($result) && $result) {
                    return true;
                }
            }

            if($usedefault){
                // Default implementation if no provider handled it
                return self::defaultCheckChatbotAccess($user_id, $data_parameters);
            }
            return false;
        }
    
    }

}

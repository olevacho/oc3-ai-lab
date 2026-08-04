<?php

if ( ! defined( 'ABSPATH' ) ) exit;


if (!class_exists('OC3AiLab_FrontendDispatcher')) {

    class OC3AiLab_FrontendDispatcher{
        
        public $chatbot_controller;
        public $agent_controller;

        public function __construct() {
            if (!class_exists('OC3AiLab_ChatBotController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/ChatBotController.php";
                include_once $contr_path;
            }
            $this->chatbot_controller = new OC3AiLab_ChatBotController();
            if (!class_exists('OC3AiLab_AgentController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/AgentController.php";
                include_once $contr_path;
            }
            $this->agent_controller = new OC3AiLab_AgentController();
        }
        
        

    }

}

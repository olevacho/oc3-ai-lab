<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab')) {

    class OC3AiLab {
        public static $database_version = 2;
        public $admin_controller;
        public $frontend_dispatcher;
        public $integrations = [];

        public function __construct() {
            $this->admin_controller = new OC3AiLab_AdminController();
            $this->frontend_dispatcher = new OC3AiLab_FrontendDispatcher();
            add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);
            add_filter('plugin_action_links', [$this, 'actionLinks'], 10, 2);
            include_once OC3AILAB_PATH . "/lib/integrations/deepseek/DeepSeek.php";
            $ds = new OC3AiLab_DeepSeek();
            $this->integrations['deepseek'] = $ds;
            include_once OC3AILAB_PATH . "/lib/integrations/anthropic/Anthropic.php";
            $anth = new OC3AiLab_Anthropic();
            $this->integrations['anthropic'] = $anth;
            require_once OC3AILAB_PATH . '/lib/integrations/n8n/N8n.php';
            $this->integrations['n8n'] = new OC3AiLab_N8n();
        }

        public function enqueueScripts() {
            wp_enqueue_script('oc3ailab_backend', OC3AILAB_URL . '/views/resources/js/oc3ailab-admin.js', [], OC3AILAB_VERSION, true);
            wp_enqueue_script('oc3ailab_backendv2', OC3AILAB_URL . '/views/resources/js/oc3ailab-admin-v2.js', [], OC3AILAB_VERSION, true);
        }

        public function actionLinks($links, $file) {
            $fl2 = plugin_basename(dirname(dirname(__FILE__))) . '/oc3-ai-lab.php';
            if ($file == $fl2) {
                $mylinks[] = '<a href="' . esc_url(get_admin_url(null, 'admin.php?page=oc3ailab_settings')) . '">' . __('Settings', 'oc3-ai-lab') . '</a>';

                return $mylinks + $links;
            }
            return $links;
        }

        public static function install() {
            $models = ['gpt-4o' => 3, 'gpt-4o-mini' => 3, 'gpt-4' => 3]; // 1-not text selected, 2-text not selected, 3-text selected
            update_option('oc3ailab_chatgpt_models', serialize($models));
            update_option('oc3ailab_chatgpt_expert_models', serialize($models));
        }

        public static function deactivate() {
            wp_clear_scheduled_hook('oc3ailab_cron_run_batch');
        }

        public static function uninstall() {
            wp_clear_scheduled_hook('oc3ailab_cron_run_batch');
        }

        public function bootstrap() {
            
        }
    }

}

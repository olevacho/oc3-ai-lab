<?php
if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_AdminController')) {

    class OC3AiLab_AdminController extends OC3AiLab_BaseController {

        const ADMIN_MENU = OC3AILAB_PREFIX_LOW . 'image'; //
        const ADMIN_MENU_CALLBACK = null; //can be view file or some callback function

        public $config_controller = false;
        public $image_controller = false;
        public $chatbot_controller = false;
        public $rag_controller = false;
        public $usage_controller = false;
        public $agent_controller = false;
        public $admlogo = '';

        public function __construct() {
            if (!class_exists('OC3AiLab_AdminConfigController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/AdminConfigController.php";
                include_once $contr_path;
            }
            $this->config_controller = new OC3AiLab_AdminConfigController();
            if (!class_exists('OC3AiLab_AdminImageController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/AdminImageController.php";
                include_once $contr_path;
            }
            if (!class_exists('OC3AiLab_UpdateUtils')) {
                $upd_path = OC3AILAB_PATH . "/lib/helpers/UpdateUtils.php";
                include_once $upd_path;
            }
            $this->image_controller = new OC3AiLab_AdminImageController();

            if (!class_exists('OC3AiLab_AdminChatBotController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/AdminChatBotController.php";
                include_once $contr_path;
            }
            $this->chatbot_controller = new OC3AiLab_AdminChatBotController();

            if (!class_exists('OC3AiLab_AdminRagController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/AdminRagController.php";
                include_once $contr_path;
            }
            $this->rag_controller = new OC3AiLab_AdminRagController();
            
            if (!class_exists('OC3AiLab_AdminUsageController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/AdminUsageController.php";
                include_once $contr_path;
            }
            $this->usage_controller = new OC3AiLab_AdminUsageController();
            
            if (!class_exists('OC3AiLab_AdminAgentController')) {
                $contr_path = OC3AILAB_PATH . "/lib/controllers/AdminAgentController.php";
                include_once $contr_path;
            }
            $this->agent_controller = new OC3AiLab_AdminAgentController();

            add_action('admin_menu', array($this, 'registerAdminMenu'));

 
            add_action('admin_enqueue_scripts', [$this, 'enqueueStyles']);

            add_action('wp_ajax_oc3al_gpt_generate', [$this, 'oc3alGptGenerate']);
            add_action('plugins_loaded', ['OC3AiLab_UpdateUtils', 'upgrade']);
        }





        function oc3alGptGenerate() {

            $r = ['result' => 1, 'msg' => __('Unknow problem', 'oc3-ai-lab')];
            if (!isset($_POST)) {
                wp_send_json($r);
                exit;
            }

            if (!array_key_exists('oc3al_gpt_nonce', $_POST)) {
                $r['result'] = 2;
                $r['msg'] = __('Security issues', 'oc3-ai-lab');
                wp_send_json($r);
                exit;
            }

            $verify_nonce = check_ajax_referer('oc3al_gpt_nonce', 'oc3al_gpt_nonce', false);

            if (!$verify_nonce) {
                $r['result'] = 3;
                $r['msg'] = __('Security issues', 'oc3-ai-lab');
                wp_send_json($r);
                exit;
            }

            $user_can_chat_gpt = OC3AiLab_Utils::checkChatGPTAccess();
            if (!$user_can_chat_gpt) {
                $r['result'] = 10;
                $r['msg'] = __('Access denied', 'oc3-ai-lab');
                wp_send_json($r);
            }

            if (!class_exists('OC3AiLab_AiRequest')) {
                require_once OC3AILAB_PATH . '/lib/helpers/AiRequest.php';
            }
            $data = [];
            $mod_id = isset($_POST['model']) ? sanitize_text_field(wp_unslash($_POST['model'])) : 'gpt-4o';
            $models_allowed = OC3AiLab_Utils::getExpertModelTexts();
            if (!in_array($mod_id, $models_allowed)) {
                $r['result'] = 5;
                $r['msg'] = __('Model is not allowed', 'oc3-ai-lab');
                wp_send_json($r);
            }
            $data['model'] = $mod_id;

            $data['max_tokens'] = isset($_POST['max_tokens']) ? (int) $_POST['max_tokens'] : 1024;

            $data['temperature'] = isset($_POST['temperature']) && is_numeric($_POST['temperature']) ? floatval($_POST['temperature']) : 1;

            $data['top_p'] = isset($_POST['top_p']) && is_numeric($_POST['top_p']) ? floatval($_POST['top_p']) : 1;

            $data['presence_penalty'] = isset($_POST['presence_penalty']) && is_numeric($_POST['presence_penalty']) ? floatval($_POST['presence_penalty']) : 0;
            $data['frequency_penalty'] = isset($_POST['frequency_penalty']) && is_numeric($_POST['frequency_penalty']) ? floatval($_POST['frequency_penalty']) : 0;

            $data['system'] = isset($_POST['system']) ? sanitize_text_field(wp_unslash($_POST['system'])) : '';
            $messages = [];
            if (isset($_POST['actors']) && is_array($_POST['actors']) && isset($_POST['msgs']) && is_array($_POST['msgs'])) {
                //sanitize actors
                $actors = array_map('sanitize_text_field', wp_unslash($_POST['actors']));
                //sanitize msgs
                $msgs = array_map('sanitize_text_field', wp_unslash($_POST['msgs']));

                if (count($actors) > 0 && count($actors) == count($msgs)) {
                    foreach ($actors as $idx => $actor) {
                        if ($actor == 'User') {
                            $messages[] = ['role' => 'user', 'content' => $msgs[$idx]];
                        } elseif ($actor == 'Assistant') {
                            $messages[] = ['role' => 'assistant', 'content' => $msgs[$idx]];
                        }
                    }
                }
            }
            $data['messages'] = $messages;
            $res = OC3AiLab_AiRequest::sendChatGptCompletion($data);
            if ($res[0] == 1) {
                $response = json_decode($res[1]);
                if (OC3AiLab_AiRequest::testChatGptResponse($response)) {
                    $msg = OC3AiLab_AiRequest::getChatGptResponseEditMessage($response);
                    $r['result'] = 200;
                    $r['msg'] = wp_kses($msg, OC3AiLab_Utils::getInstructionAllowedTags());
                    wp_send_json($r);
                    exit;
                }
            } else {
                if (is_array($res) && count($res) > 0 && is_string($res[1])) {
                    $response = $res[1];
                } else {
                    $response = is_array($res) && count($res) > 0 && is_array($res[1]) && count($res[1]) > 0 ? esc_html__('Error', 'oc3-ai-lab') . ' ' . $res[1][0] . ' ' . $res[1][1] : esc_html__('Unknown error', 'oc3-ai-lab');
                }
                $r['result'] = 404;
                $r['msg'] = wp_kses($response, OC3AiLab_Utils::getInstructionAllowedTags());
            }
            if (isset($response->error) && isset($response->error->message)) {
                $r['result'] = 404;
                $r['msg'] = wp_kses($response->error->message, OC3AiLab_Utils::getInstructionAllowedTags());
            }
            wp_send_json($r);
            exit;
        }

        function enqueueStyles() {

            $screen = get_current_screen();

            $selected_p_types = unserialize(get_option(OC3AILAB_PREFIX_LOW . 'selected_types'));

            if (!is_array($selected_p_types) || count($selected_p_types) == 0) {
                $selected_p_types = ['post', 'page'];
            }

            if (in_array($screen->id, $selected_p_types) || strpos($screen->id, 'oc3ailab_settings') !== false || strpos($screen->id, 'oc3ailab_image') !== false || strpos($screen->id, OC3AILAB_PREFIX_LOW . 'chatbot') !== false || strpos($screen->id, OC3AILAB_PREFIX_LOW . 'rag') !== false || strpos($screen->id, OC3AILAB_PREFIX_LOW . 'agent') !== false) {
                wp_enqueue_style(
                        'jquery-ui',
                        OC3AILAB_URL . '/views/resources/css/jquery-ui.css',
                        array(),
                        '1.02'
                );
                wp_enqueue_script('jquery-ui-tabs');
            }

            wp_enqueue_style(
                    'oc3ailab',
                    OC3AILAB_URL . '/views/resources/css/oc3ailab.css',
                    array(), '2.49'
            );
        }




        public function registerAdminMenu() {
            // Diagnostic for capability/role issues
            if (isset($_GET['plugin_debug']) && current_user_can('edit_posts')) {
                echo '<div class="notice notice-info" style="margin-left:50px;"><pre>';
                echo 'Plugin loaded successfully.' . "\n";
                echo esc_html('Current user: ' . wp_get_current_user()->user_login . "\n");
                echo esc_html('Roles: ' . implode(', ', wp_get_current_user()->roles) . "\n");
                echo 'Capabilities:' . "\n";
                print_r(wp_get_current_user()->allcaps);
                echo '</pre></div>';
                
                echo '<div class="notice notice-info" style="margin-left:50px;"><pre>';
                echo "Edit role:". esc_html(get_option(OC3AILAB_PREFIX_LOW . 'config_edit_instructions', 'editor'));
                $curuser = wp_get_current_user();
                $curroles = (array) $curuser->roles;
                echo "<br>Current User:curroles";
                print_r($curroles);
                $curcaps = get_role($curroles[0])->capabilities;
                echo "Current Caps:curcaps <br>";
                print_r($curcaps);
                $caps = get_role(get_option(OC3AILAB_PREFIX_LOW . 'config_edit_instructions', 'editor'))->capabilities;
                echo "Necessary caps<br>";
                print_r($caps);
                echo '</pre></div>';
                
            }

            // Main parent menu
            add_menu_page(
                    'Settings',
                    'OC3 AI Lab',
                    'edit_posts',
                    self::ADMIN_MENU,
                    function () {
                        echo '<div class="wrap"><h2>OC3 AI Lab Dashboard.</h2></div>';
                    },
                    $this->admlogo
            );

            // Safe submenu registration with fallback rendering
            $this->registerSafeSubmenu(
                    __('Image', 'oc3-ai-lab'),
                    OC3AILAB_PREFIX_LOW . 'image',
                    $this->image_controller,
                    'showMainView'
            );

            $this->registerSafeSubmenu(
                    __('Chatbot', 'oc3-ai-lab'),
                    OC3AILAB_PREFIX_LOW . 'chatbot',
                    $this->chatbot_controller,
                    'showMainView'
            );

            $this->registerSafeSubmenu(
                    __('Rag', 'oc3-ai-lab'),
                    OC3AILAB_PREFIX_LOW . 'rag',
                    $this->rag_controller,
                    'showMainView'
            );
            
            $this->registerSafeSubmenu(
                    __('Usage', 'oc3-ai-lab'),
                    OC3AILAB_PREFIX_LOW . 'usage',
                    $this->usage_controller,
                    'showMainView'
            );

            $this->registerSafeSubmenu(
                    __('AI Agents', 'oc3-ai-lab'),
                    OC3AILAB_PREFIX_LOW . 'agent',
                    $this->agent_controller,
                    'showMainView'
            );
            
            // Additional menu items if allowed
            if (method_exists('OC3AiLab_Utils', 'checkEditInstructionAccess') && OC3AiLab_Utils::checkEditInstructionAccess()) {
                $this->config_controller->registerAdminMenu();
            } else {
                echo '<div class="notice notice-info" style="margin-left:50px;"><pre>';
                echo 'OC3AILAB: Capability/role issues detected or method not found.<br>';
                echo '</pre></div>';
                
            }
                                    //  Let other plugins  hook in here
            do_action('oc3ailab_register_submenus');

    $this->maybe_register_pro_submenu();
        }






// Helper to safely register submenus
        private function registerSafeSubmenu($title, $slug, $controller, $method) {
            $callback = function () use ($controller, $method, $title) {
                if ($controller && method_exists($controller, $method)) {
                    try {
                        call_user_func([$controller, $method]);
                    } catch (Throwable $e) {
                        echo esc_html("<div class='notice notice-error'><p>Error rendering $title page. Check logs.</p></div>");
                    }
                } else {
                    error_log("OC3AILAB: Controller or method missing for ".esc_html($title));
                    echo "<div class='notice notice-error'><p>Missing view for". esc_html($title)."</p></div>";
                }
            };

            add_submenu_page(
                    self::ADMIN_MENU,
                    $title,
                    $title,
                    'edit_posts',
                    $slug,
                    $callback
            );
        }



/**
 * Detect whether the Pro extension is active.
 * extend this via the 'oc3ailab_is_pro_active' filter.
 */
private function is_pro_active(): bool {
    $active = true;

    /**
     * Allow other code to override detection.
     */
    return (bool) apply_filters('oc3ailab_is_pro_active', $active);
}

/**
 * Render the Pro Features info page.
 */
public function render_pro_features_page() {

}

/**
 * Register submenu items (call inside  existing registerAdminMenu()).
 * Shows "Pro Features" only if Pro is not active.
 */
private function maybe_register_pro_submenu(): void {
    if ( $this->is_pro_active()  ) {
        return; // 
    }

    add_submenu_page(
        self::ADMIN_MENU,                // Parent slug from  class
        __('Pro Features', 'oc3-ai-lab'),  // Page title
        __('Pro Features', 'oc3-ai-lab'),  // Menu label (neutral)
        'edit_posts',                    // Capability — matches  other pages
        OC3AILAB_PREFIX_LOW . 'pro-features', // Menu slug
        [$this, 'render_pro_features_page']    // Callback
    );
}





        function showSettings() {
            
        }


    }

}

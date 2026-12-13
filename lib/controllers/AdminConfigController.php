<?php

if (!defined('ABSPATH'))
    exit;




if (!class_exists('OC3AiLab_AdminConfigController')) {

    class OC3AiLab_AdminConfigController extends OC3AiLab_BaseController {

        public $security_mode = 1;

        public function __construct() {
            add_action('wp_ajax_oc3al_gpt_conf_models', [$this, 'gptGetModels']);



            add_action('wp_ajax_oc3al_store_general_tab', [$this, 'processSettingsSubmit']);
            add_action('wp_ajax_oc3al_store_models_tab', [$this, 'processModelsSubmit']);
            add_action('wp_ajax_oc3al_store_xai_tab', [$this, 'processXaiSubmit']);
        }

        public function registerAdminMenu() {

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                return false;
            }

            $settings_hook = add_submenu_page(OC3AILAB_PREFIX_LOW . 'image', __('Settings', 'oc3-ai-lab'), __('Settings', 'oc3-ai-lab'), 'edit_posts', OC3AILAB_PREFIX_LOW . 'settings', [$this, 'showSettings']);

            add_action('load-' . $settings_hook, [$this, 'processSettingsSubmit']);
        }

        public function processSettingsSubmit() {

            if (!isset($_SERVER['REQUEST_METHOD']) || ('POST' !== $_SERVER['REQUEST_METHOD'])) {
                return;
            }

            $r = ['result' => 0, 'msg' => __('Unknow problem', 'oc3-ai-lab')];
            $nonce = OC3AILAB_PREFIX_SHORT . 'config_nonce';
            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                $r['result'] = 10;
                $r['msg'] = __('Access denied', 'oc3-ai-lab');
                wp_send_json($r);
                exit;
            }

            if (isset($_POST['oc3ailab_open_ai_gpt_key'])) {
                $api_key = sanitize_text_field(wp_unslash($_POST['oc3ailab_open_ai_gpt_key']));
                update_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', $api_key);
            }


            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'response_timeout'])) {
                $response_timeout = (int) $_POST[OC3AILAB_PREFIX_LOW . 'response_timeout'];
                if ($response_timeout <= 0) {
                    $response_timeout = 50;
                }
                if ($response_timeout > 300) {
                    $response_timeout = 200;
                }
                update_option(OC3AILAB_PREFIX_LOW . 'response_timeout', $response_timeout);
            }

            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'max_tokens'])) {
                $max_tokens = (int) $_POST[OC3AILAB_PREFIX_LOW . 'max_tokens'];
                if ($max_tokens <= 0) {
                    $max_tokens = 1024;
                }
                update_option(OC3AILAB_PREFIX_LOW . 'max_tokens', $max_tokens);
            }

            
            update_option(OC3AILAB_PREFIX_LOW . 'use_entersend',
                ($_POST['oc3ailab_chatbot_use_entersend'] ?? '') === 'on' ? 1 : 0);

            if (isset($_POST['oc3ailab_debug'])) {
                if($_POST['oc3ailab_debug'] == 'on'){
                   update_option(OC3AILAB_PREFIX_LOW . 'debug', 1);
                }else{
                   update_option(OC3AILAB_PREFIX_LOW . 'debug', 0);
                }
            }else{
                update_option(OC3AILAB_PREFIX_LOW . 'debug', 0);
            }
            $res = [];
            apply_filters('oc3ailab_store_config', $res);
            $r['result'] = 200;
            $r['msg'] = __('OK', 'oc3-ai-lab');
            wp_send_json($r);
            exit;
        }

        function processXaiSubmit(){
            
            if (!isset($_SERVER['REQUEST_METHOD']) || ('POST' !== $_SERVER['REQUEST_METHOD'])) {
                return;
            }

            $r = ['result' => 0, 'msg' => __('Unknow problem', 'oc3-ai-lab')];
            $nonce = OC3AILAB_PREFIX_SHORT . 'configxai_nonce';
            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                $r['result'] = 10;
                $r['msg'] = __('Access denied', 'oc3-ai-lab');
                wp_send_json($r);
                exit;
            }

            if (isset($_POST['oc3ailab_xai_key'])) {
                $api_key = sanitize_text_field(wp_unslash($_POST['oc3ailab_xai_key']));
                update_option(OC3AILAB_PREFIX_LOW . 'xai_key', $api_key);
            }

            
            $r['result'] = 200;
            $r['msg'] = __('OK', 'oc3-ai-lab');
            wp_send_json($r);
            exit;
        }
        
        function processModelsSubmit() {

            if (!isset($_SERVER['REQUEST_METHOD']) || ('POST' !== $_SERVER['REQUEST_METHOD'])) {
                return;
            }

            $r = ['result' => 0, 'msg' => __('Unknow problem', 'oc3-ai-lab')];
            $nonce = OC3AILAB_PREFIX_SHORT . 'models_nonce';
            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                $r['result'] = 10;
                $r['msg'] = __('Access denied', 'oc3-ai-lab');
                wp_send_json($r);
                exit;
            }


            if (!isset($_POST[OC3AILAB_PREFIX_LOW . 'models'])) {
                $r['result'] = 404;
                $r['msg'] = __('Models not sent', 'oc3-ai-lab');
                wp_send_json($r);
                exit;
            }
            $umodels = unserialize(get_option('oc3ailab_chatgpt_models', []));
            $local_models = OC3AiLab_Utils::sanitizeArrayModels($umodels);
            //sanitize models
            //$sent_models = isset($_POST[OC3AILAB_PREFIX_LOW . 'models']) ? array_map('sanitize_text_field', array_keys(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'models']))) : [];
            $sent_models = [];
            if(isset($_POST[OC3AILAB_PREFIX_LOW . 'models']) && is_array($_POST[OC3AILAB_PREFIX_LOW . 'models'])){
                $sent_models = array_keys(array_map('sanitize_text_field', wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'models'])));
            }
            
            $new_models = [];
            foreach ($local_models as $lmkey => $lmval) {
                if (in_array($lmkey, $sent_models)) {

                    if ($lmval == 0 || $lmval == 2) {
                        $new_models[$lmkey] = ($lmval + 1);
                    } else {
                        $new_models[$lmkey] = (int) $lmval;
                    }
                } else {

                    if ($lmval == 1 || $lmval == 3) {
                        $new_models[$lmkey] = ($lmval - 1);
                    } else {
                        $new_models[$lmkey] = (int) $lmval;
                    }
                }
            }
            if (count($new_models)) {
                update_option('oc3ailab_chatgpt_models', serialize($new_models));
            }

            //update models that are displayed in Expert tab

            $local_models_e = unserialize(get_option('oc3ailab_chatgpt_expert_models', []));
            //sanitize array keys expert_models
            //$sent_models_e = isset($_POST[OC3AILAB_PREFIX_LOW . 'expert_models']) ? array_map('sanitize_text_field', array_keys(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'expert_models']))) : [];
            $sent_models_e = [];
            if(isset($_POST[OC3AILAB_PREFIX_LOW . 'expert_models']) && is_array($_POST[OC3AILAB_PREFIX_LOW . 'expert_models'])){
                $sent_models_e = array_keys(array_map('sanitize_text_field', wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'expert_models'])));
            }
            $new_models_e = [];
            foreach ($local_models_e as $lmkey => $lmval) {
                if (in_array($lmkey, $sent_models_e)) {

                    if ($lmval == 0 || $lmval == 2) {
                        $new_models_e[$lmkey] = ($lmval + 1);
                    } else {
                        $new_models_e[$lmkey] = (int) $lmval;
                    }
                } else {

                    if ($lmval == 1 || $lmval == 3) {
                        $new_models_e[$lmkey] = ($lmval - 1);
                    } else {
                        $new_models_e[$lmkey] = (int) $lmval;
                    }
                }
            }
            if (count($new_models_e)) {
                update_option('oc3ailab_chatgpt_expert_models', serialize($new_models_e));
            }

            $r['result'] = 200;
            $r['msg'] = __('OK', 'oc3-ai-lab');
            $r['new_models'] = $new_models;
            $r['new_models_expert'] = $new_models_e;
            wp_send_json($r);
            exit;
        }

        public function showSettings() {

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                return;
            }
            $oc3ailab_open_ai_gpt_key = get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', '');
            $oc3ailab_xai_key = get_option(OC3AILAB_PREFIX_LOW . 'xai_key', '');
            $conf_contr = $this;
            $conf_contr->load_view('backend/config', ['oc3ailab_open_ai_gpt_key' => $oc3ailab_open_ai_gpt_key
                    ,'oc3ailab_xai_key' => $oc3ailab_xai_key]);
            $conf_contr->render();
        }

        public function gptGetModels() {

            $r = ['result' => 0, 'msg' => __('Unknow problem', 'oc3-ai-lab')];

            $nonce = 'oc3al_gpt_confnonce';
            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 1) {
                wp_send_json($r);
                exit;
            }

            $user_can_chat_gpt = OC3AiLab_Utils::checkEditInstructionAccess();
            if (!$user_can_chat_gpt) {
                $r['result'] = 4;
                $r['msg'] = __('Access denied', 'oc3-ai-lab');
                wp_send_json($r);
            }

            if (!class_exists('OC3AiLab_AiRequest')) {
                require_once OC3AILAB_PATH . '/lib/helpers/AiRequest.php';
            }
            $response = OC3AiLab_AiRequest::getFromUrl('https://api.openai.com/v1/models');
            if ($response[0] != 1) {
                $r['result'] = 401;
                $r['msg'] = __('Network error', 'oc3-ai-lab');
            } else {
                $resp = json_decode($response[1]);
                $umodels = unserialize(get_option('oc3ailab_chatgpt_models', []));
                $local_models = OC3AiLab_Utils::sanitizeArrayModels($umodels);
                $uemodels = unserialize(get_option('oc3ailab_chatgpt_expert_models', []));
                $local_expert_models = OC3AiLab_Utils::sanitizeArrayModels($uemodels);

                if (isset($resp->data) && is_array($resp->data)) {
                    $models = $resp->data;

                    foreach ($models as $model) {
                        $parsed_model = $this->parseModelResponseObject($model);

                        if (!array_key_exists($parsed_model['id'], $local_models)) {
                            if ($parsed_model['textmodel']) {
                                $local_models[$parsed_model['id']] = 2;
                            } else {
                                $local_models[$parsed_model['id']] = 0;
                            }
                        }

                        if (!array_key_exists($parsed_model['id'], $local_expert_models)) {
                            if ($parsed_model['textmodel']) {
                                $local_expert_models[$parsed_model['id']] = 2;
                            } else {
                                $local_expert_models[$parsed_model['id']] = 0;
                            }
                        }
                    }
                }

                $r['result'] = 200;
                $r['msg'] = 'OK';
                $r['models'] = $local_models;
                $r['expert_models'] = $local_expert_models;
                //update_option('oc3ailab_chatgpt_models', serialize([]));
                //update_option('oc3ailab_chatgpt_expert_models', serialize([]));
                update_option('oc3ailab_chatgpt_models', serialize($local_models));
                update_option('oc3ailab_chatgpt_expert_models', serialize($local_expert_models));
            }

            wp_send_json($r);
            exit;
        }





        function parseModelResponseObject($model) {

            $model_id = isset($model->id) ? sanitize_text_field($model->id) : '';

            return ['id' => $model_id, 'textmodel' => strlen($model->id) > 0];
        }
    }

}
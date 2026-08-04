<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_ChatBotUtils')) {

    class OC3AiLab_ChatBotUtils {

        //$data_parameters
        public static function getChatBotStyles($data_parameters) {
            $icon_size = $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_icon_size'];

            $styles = '';  		
            if ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'position'] == 'center') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container {
							left: 50%;
							transform: translateX(-50%);
						}
			';
            } elseif ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'position'] == 'left') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container {
							left: 0;
							right: unset;
						}
			';
            } else {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container {
							right: 0;
						}
			';
            }

            if ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'icon_position'] == 'bottom-center') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-closed-view {
							left: 50%;
						}




			';
            } elseif ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'icon_position'] == 'bottom-left') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-closed-view {
							left: 20px;
							right: unset;
						}


			';
            } elseif ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'icon_position'] == 'top-right') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-closed-view {
							right: 20px;
                            top: 20px;
						}



			';
            } elseif ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'icon_position'] == 'top-center') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-closed-view {
							left: 50%;
                            top: 20px;
						}


			';
            } elseif ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'icon_position'] == 'top-left') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-closed-view {
							left: 20px;
							right: unset;
                            top: 20px;
						}


			';
            } else {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-closed-view {
							right: 20px;
						}



			';
            }

            $styles .= '
                                                div.oc3ailab-bot-chatbot-main-container button.oc3ailab-bot-chatbot-send-button{
                                                    background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_color'] . ';
                                                    color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_text_color'] . ';    
                                                }
                                                div.oc3ailab-bot-chatbot-main-container button.oc3ailab-bot-chatbot-send-button:hover{
                                                    background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_hover_color'] . '; 
                                                }
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-header-row,
						div.oc3ailab-bot-chatbot-main-container button.oc3ailab-bot-chatbot-regenerate-response-button {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'header_color'] . ';
						}
						div.oc3ailab-bot-chatbot-main-container button.oc3ailab-bot-chatbot-send-button:disabled,
						div.oc3ailab-bot-chatbot-main-container button.oc3ailab-bot-chatbot-regenerate-response-button:disabled {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'color'] . '2b;
						}
						.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-main-chat-box,
                        .oc3ailab-bot-chatbot-shortcode div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-main-chat-box {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'background_color'] . ';
							border-radius: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chatbot_border_radius'] . 'px;
						}
						.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-input-box,
                        .oc3ailab-bot-chatbot-shortcode div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-input-box {
							border-radius: 0 0 ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chatbot_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chatbot_border_radius'] . 'px;
						}
                        .oc3ailab-bot-chatbot-shortcode div.oc3ailab-bot-chatbot-main-container p.oc3ailab-bot-chatbot-header-text,
                        .oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container p.oc3ailab-bot-chatbot-header-text {
							color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'header_text_color'] . ' !important;
						}
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-ai-message-box,
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-loading-box {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_bg_color'] . ';
							color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_text_color'] . ';
						}
                        div.oc3ailab-bot-chatbot-main-container .oc3ailab-bot-chatbot-ai-message-buttons svg {
							fill: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_icons_color'] . ' !important;
						}
                        div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-ai-message-box,
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box .oc3ailab-bot-chatbot-ai-response-message {
							border-radius: 0 ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px;
						}
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-user-message-box {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_bg_color'] . ';
							color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_text_color'] . ';
							border-radius: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px 0 ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px;
						}
                        
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-user-message-box,
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-ai-message-box,
						div.oc3ailab-bot-chatbot-main-container div.oc3ailab-bot-chatbot-messages-box .oc3ailab-bot-chatbot-ai-response-message{
							font-size: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_font_size'] . 'px;
							margin-bottom: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_margin'] . 'px;
						}



                        div.oc3ailab-bot-chatbot .oc3ailab-bot-chatbot-closed-view {
                            width: ' . $icon_size . 'px !important;
                            height: ' . $icon_size . 'px !important;
                        }

                        .oc3ailab-bot-chatbot .oc3ailab-bot-chatbot-main-container {
                            width: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_width'] . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_width_metrics'] . ';
                            height: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height'] . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height_metrics'] . ';
                        }



                        
			';

            return $styles;
        }

        public static function getChatBotDefaultStyles() {
            $styles = [
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_icon_size' => 70,
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'position' => 'right',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'background_color' => '#ffffff',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'icon_position' => 'bottom-right',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'header_color' => '#0C476E',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_color' => '#0E5381',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_text_color' => '#ffffff',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_hover_color' => '#126AA5',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'color' => '#ffefea',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chatbot_border_radius' => 10,
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'header_text_color' => '#ffffff',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_bg_color' => '#5AB2ED',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_text_color' => '#000000',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_icons_color' => '#000',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius' => 10,
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_bg_color' => '#1476B8',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_text_color' => '#fff',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_font_size' => 16,
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_margin' => 5,
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_width' => 25,
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_width_metrics' => '%',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height' => 55,
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height_metrics' => '%',
                OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'access_for_guests' => 1,
            ];
            return $styles;
        }

        public static function getPositionOptions() {
            return [
                'right' => esc_html('Right', 'oc3-ai-lab'),
                'left' => esc_html('Left', 'oc3-ai-lab'),
                'center' => esc_html('Center', 'oc3-ai-lab')
            ];
        }

        public static function getIconPositionOptions() {//bottom-center bottom-left top-right top-center top-left
            return [
                'bottom-right' => esc_html('Bottom right', 'oc3-ai-lab'),
                'bottom-left' => esc_html('Bottom left', 'oc3-ai-lab'),
                'bottom-center' => esc_html('Bottom center', 'oc3-ai-lab'),
                'top-right' => esc_html('Top right', 'oc3-ai-lab'),
                'top-left' => esc_html('Top left', 'oc3-ai-lab'),
                'top-center' => esc_html('Top center', 'oc3-ai-lab'),
            ];
        }

        public static function getMetrics() {
            return [
                'percent' => '%',
                'pixels' => 'px'
            ];
        }

        public static function generateBotHash() {

            return OC3AiLab_Utils::getToken(10);
        }

        public static function getModels() {
            return OC3AiLab_Utils::getEditModels();
        }

        public static function getXaiModels() {
            return [
                    4=>'grok-2-vision-1212',
                    5=>'grok-3', 
                    6=>'grok-3-mini', 
                    7=>'grok-4-fast-non-reasoning', 
                    8=> 'grok-4-fast-reasoning', 
                    9 => 'grok-4-1-fast-non-reasoning', 
                    10 => 'grok-4-1-fast-reasoning'
                ];
        }
        
        public static function getProviders($full = false) {
            if($full){
                return [1=>'OpenAI', 2=>'OpenAI Assistant',3=>'xAI'];
            }else{
                return [1=>'OpenAI', 3=>'xAI'];
            }
        }
        
        public static function getProviderLabels() {
            return [1=>'OpenAI', 2=>'OpenAI Assistant',3=>'xAI'];
        }
        
        public static function getDefaultAssistant() {
            $assistant_opts_default = ['code' => 0, 'error_msg' => '', 'id' => '', 'model' => ''
                , 'created_at' => '', 'instruction' => '', 'name' => '', 'description' => '', 'assistant_timeout' => 3];
            return $assistant_opts_default;
        }
    }

}
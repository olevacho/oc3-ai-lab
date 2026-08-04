<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if (!class_exists('OC3AiLab_ChatBotEmbeddedView')) {

    class OC3AiLab_ChatBotEmbeddedView {
        /*
         * $data_par - string that represents array encoded to json
         * $data_parameters - 
         */
        public function render($data_par,$data_parameters){
            
                ob_start();
                //var_dump($data_parameters);
                wp_enqueue_style('oc3ailab-custom-css');
                $use_markdown =  (int) get_option(OC3AILAB_PREFIX_LOW . 'use_markdown', 0);
                $use_entersend =  (int) get_option(OC3AILAB_PREFIX_LOW . 'use_entersend', 0);
                $imm = 'img';
                $display_custom_css = false;
                $chatbot_picture_url = isset($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_picture_url']) && strlen($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_picture_url']) > 0?esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_picture_url']): OC3AILAB_URL."/views/resources/img/chatbot.svg";
		$oc3ailab_log_conversation = (int)get_option('oc3ailab_log_conversation',0);
                $oc3ailab_log_alert = sanitize_text_field(get_option('oc3ailab_chatbot_log_alert',''));
                $show_alert = false;
                if($oc3ailab_log_conversation == 1 && strlen($oc3ailab_log_alert) > 0){
                    $show_alert = true;
                }
                $display_open_bot_id = false;
                if(isset($data_parameters['oc3ailab_chatbot_opt_html_id_open_bot']) && strlen($data_parameters['oc3ailab_chatbot_opt_html_id_open_bot']) > 0){
                    $id_open_bot = $data_parameters['oc3ailab_chatbot_opt_html_id_open_bot'];
                    $display_open_bot_id = true;
                }
                $data_version = 'na';
                if ( defined('OC3AILAB_VERSION') ) {
                    $data_version = OC3AILAB_VERSION;
                }   
                if(isset($data_parameters['oc3ailab_chatbot_opt_custom_css']) && strlen($data_parameters['oc3ailab_chatbot_opt_custom_css']) > 0){
                    $custom_css = $data_parameters['oc3ailab_chatbot_opt_custom_css'];
                    $display_custom_css = true;
                }
                ?>
        <?php  

                    $container_style = '';
                    $container_calss = ' oc3ailab-bot-chatbot-main-container-maximized-view';
                    $icon_style = 'display: none;';
        
        ?>
	<div class="oc3ailab-bot-chatbot" style="" data-parameters='<?php echo esc_attr($data_par);?>' >
        <div class="oc3ailab-bot-chatbot-closed-view" style="<?php echo esc_attr($icon_style); ?>"> 
            <div class="oc3ailab-bot-closed-ic-container">
                <?php
                echo '<'.esc_html($imm).' class="oc3ailab-bot-chatbot-logo-img" src="'. esc_url($chatbot_picture_url).'" alt="Chat Assistant Icon"/>';
                ?>
            </div>
        </div>
            
        <div class="oc3ailab-bot-chatbot-maximized-bg2" style="<?php echo esc_attr($container_style); ?>"></div>
        <?php
        if($display_open_bot_id){
        ?>
        
            <div class="oc3ailab-bot-chatbot-main-container-embedd <?php  echo esc_html($container_calss); ?>"   id="<?php echo esc_html($id_open_bot);  ?>"  style="margin:auto;<?php echo esc_attr($container_style); ?>">
        <?php
        }else{
        ?>
          <div class="oc3ailab-bot-chatbot-main-container-embedd <?php  echo esc_html($container_calss); ?>" style="margin:auto;<?php echo esc_attr($container_style); ?>">
        <?php
        }
        ?>
        
            <div class="oc3ailab-bot-chatbot-main-chat-modal" style="display: none;">
                
            </div>
            <div class="oc3ailab-bot-chatbot-main-chat-box">
                <div class="oc3ailab-bot-chatbot-header-row"> 

                    <div class="oc3ailab-bot-header-row-logo-row">
                        <div class="oc3ailab-bot-header-row-logo">
                            <?php 
                            
                            echo '<'.esc_html($imm).'  class="oc3ailab-bot-header-row-logo-image" src="'.esc_url($chatbot_picture_url).'" alt="Chat Assistant Icon"/>';
                            ?>
                            
                        
                        </div>
                        <p class="oc3ailab-bot-chatbot-header-text"><?php echo isset($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_name'])?esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_name']):esc_html__('AI Assistant','oc3-ai-lab'); ?></p>
                    </div>
                    <div class="oc3ailab-bot-chatbot-logo">
                        <?php
                            echo '<'. esc_html($imm).' src="'. esc_url(OC3AILAB_URL).'/views/resources/img/maximize.svg" alt="Maximize" class="oc3ailab-bot-chatbot-resize-bttn" style="'.esc_attr($icon_style).'">';
                        ?>
                    </div>
                </div>
                <div class="oc3ailab-bot-chatbot-messages-box" style=" min-height:150px;<?php echo  'height: ' . esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height']) . esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height_metrics']) . ';'; ?>"> 
                    <div class="oc3ailab-bot-chatbot-loading-box" style=" display: none;"> 
                        <div class="oc3ailab-bot-chatbot-loader-ball-2">
                            <div></div>
                            <div></div>
                            <div></div>
                        </div>
                    </div>
                    <?php
                    if($show_alert){
                    ?>
                    <div class="oc3ailab-bot-chatbot-ai-message-box"><span class="oc3ailab-bot-chatbot-ai-response-message"><?php
                            echo esc_html($oc3ailab_log_alert);
                            ?>
                        </span><div class="oc3ailab-bot-chatbot-ai-message-buttons"></div></div>
                    <?php
                    }
                    ?>
                </div>
                <?php
                $send_btn_key = OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'send_button_text';
                $clear_btn_key = OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'clear_button_text';
                if(isset($data_parameters[$send_btn_key])){
                    $send_button_text = $data_parameters[$send_btn_key];
                }else{
                    $send_button_text = __('Send','oc3-ai-lab');
                }
                if(isset($data_parameters[$send_btn_key])){
                    $clear_button_text = $data_parameters[$clear_btn_key];
                }else{
                    $clear_button_text = __('Clear','oc3-ai-lab');
                }
                
                
                
                ?>
                <div class="oc3ailab-bot-chatbot-input-box"> 
                    <textarea style="overflow: hidden scroll; overflow-wrap: break-word; height: 60px;" rows="1" id="oc3ailabbotchatbotpromptinput" class="oc3ailab-bot-chatbot-prompt-input oc3ailab-bot-chatbot-prompt-inputs-all" name="oc3ailab_bot_chatbot_prompt" id="oc3ailab-bot-chatbot-prompt" placeholder="<?php echo esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'message_placeholder']); ?>"></textarea>
                    <button class="oc3ailab-bot-chatbot-send-button"  onclick="oc3ailabSendMessage(event);">
                        <span><?php echo esc_html($send_button_text);  ?></span>	
                    </button>
                </div>
                <?php
                $compliance_text = isset($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'compliance_text'])?$data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'compliance_text']:'';
                if(strlen($compliance_text) > 0){
                ?>
                    <div class="oc3ailab-bot-chatbot-compliance-text" style="padding:4px 20px">
                                                                    <span><?php 
                $allowed = array(
                            'a' => array(
                                'href' => array(),
                                'title' => array(),
                                'target' => array(),
                                'style' => array()   
                            )
                        );                                                    
                                                                    echo wp_kses($compliance_text,$allowed); ?></span>
                    </div>
                <?php
                }
                ?>
                <input type="hidden" id="oc3ailabidbot" value="<?php echo esc_html($data_parameters['bot_id']); ?>"/>
                <input type="hidden" id="oc3daigchatid" value="<?php echo isset($data_parameters['chat_id'])?esc_html($data_parameters['chat_id']):''; ?>"/>
                <input type="hidden" id="oc3daigbotview" value="<?php echo esc_html($data_parameters['bot_view']); ?>"/>
                <input type="hidden" id="oc3ailabnoisv" value="<?php echo esc_html($data_version); ?>"/>
            </div>
        </div>
    </div>
 <?php
    if($display_custom_css){
        $embcss = esc_html(wp_strip_all_tags( $custom_css ));
        //var_dump($embcss);
        
        wp_add_inline_style('oc3ailab-custom-css', $embcss);
        /*
        echo '<style type="text/css">';
		echo esc_html(wp_strip_all_tags( $custom_css ));
	echo '</style>';
        */
    }
?>
    <script>
    let oc3ailab_button_config_general_send = '<?php echo esc_html($send_button_text); ?>';
    let oc3ailab_button_config_general_clear = '<?php echo esc_html($clear_button_text); ?>';
    let oc3ailab_bot_view = '<?php echo (int)$data_parameters['bot_view']; ?>';
    let oc3ailab_chat_id = '<?php echo esc_html($data_parameters['chat_id']); ?>';
    let oc3ailab_alert_log_msg_exist = <?php echo $show_alert?'true':'false'; ?>;
    let oc3ailab_use_markdown = <?php echo (int)$use_markdown; ?>;
    let oc3ailab_use_entersend = <?php echo (int)$use_entersend; ?>;
    </script>

				<?php
                                $config_css = esc_html($this->getChatBotStyles($data_parameters));
                //echo  '<style>'.esc_html($this->getChatBotStyles($data_parameters)).'</style>'  ;
                                wp_add_inline_style('oc3ailab-custom-css', $config_css);
		$content = ob_get_clean();
                return $content;
        }
        
        function getChatBotStyles($data_parameters) {
            $icon_size = $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_icon_size'];

            $styles = '';  		
            if ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'position'] == 'center') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container-embedd {
							left: 50%;
							transform: translateX(-50%);
						}
			';
            } elseif ($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'position'] == 'left') {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container-embedd {
							left: 0;
							right: unset;
						}
			';
            } else {
                $styles .= '
						div.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container-embedd {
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
                                                div.oc3ailab-bot-chatbot-main-container-embedd button.oc3ailab-bot-chatbot-send-button{
                                                    background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_color'] . ';
                                                    color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_text_color'] . ';    
                                                }
                                                div.oc3ailab-bot-chatbot-main-container-embedd button.oc3ailab-bot-chatbot-send-button:hover{
                                                    background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'send_button_hover_color'] . '; 
                                                }
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-header-row,
						div.oc3ailab-bot-chatbot-main-container-embedd button.oc3ailab-bot-chatbot-regenerate-response-button {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'header_color'] . ';
						}
						div.oc3ailab-bot-chatbot-main-container-embedd button.oc3ailab-bot-chatbot-send-button:disabled,
						div.oc3ailab-bot-chatbot-main-container-embedd button.oc3ailab-bot-chatbot-regenerate-response-button:disabled {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'color'] . '2b;
						}
						.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-main-chat-box,
                        .oc3ailab-bot-chatbot-shortcode div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-main-chat-box {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'background_color'] . ';
							border-radius: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chatbot_border_radius'] . 'px;
						}
						.oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-input-box,
                        .oc3ailab-bot-chatbot-shortcode div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-input-box {
							border-radius: 0 0 ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chatbot_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chatbot_border_radius'] . 'px;
						}
                        .oc3ailab-bot-chatbot-shortcode div.oc3ailab-bot-chatbot-main-container-embedd p.oc3ailab-bot-chatbot-header-text,
                        .oc3ailab-bot-chatbot div.oc3ailab-bot-chatbot-main-container-embedd p.oc3ailab-bot-chatbot-header-text {
							color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'header_text_color'] . ' !important;
						}
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-ai-message-box,
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-loading-box {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_bg_color'] . ';
							color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_text_color'] . ';
						}
                        div.oc3ailab-bot-chatbot-main-container-embedd .oc3ailab-bot-chatbot-ai-message-buttons svg {
							fill: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'response_icons_color'] . ' !important;
						}
                        div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-ai-message-box,
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box .oc3ailab-bot-chatbot-ai-response-message {
							border-radius: 0 ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px;
						}
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-user-message-box {
							background-color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_bg_color'] . ';
							color: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_text_color'] . ';
							border-radius: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px 0 ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_border_radius'] . 'px;
						}
                        
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-user-message-box,
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box div.oc3ailab-bot-chatbot-ai-message-box,
						div.oc3ailab-bot-chatbot-main-container-embedd div.oc3ailab-bot-chatbot-messages-box .oc3ailab-bot-chatbot-ai-response-message{
							font-size: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_font_size'] . 'px;
							margin-bottom: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'message_margin'] . 'px;
						}



                        div.oc3ailab-bot-chatbot .oc3ailab-bot-chatbot-closed-view {
                            width: ' . $icon_size . 'px !important;
                            height: ' . $icon_size . 'px !important;
                        }

                        .oc3ailab-bot-chatbot .oc3ailab-bot-chatbot-main-container-embedd {
                            width: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_width'] . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_width_metrics'] . ';
                            height: ' . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height'] . $data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX . 'chat_height_metrics'] . ';
                        }



                        
			';

            return $styles;
        }
        
    }
    
}

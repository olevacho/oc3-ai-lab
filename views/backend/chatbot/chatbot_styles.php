<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$oc3ailab_wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'chatbot_styles_nonce');
$oc3ailab_chatbot_hash_styles = isset($default_chat_bot->hash_code)  && strlen($default_chat_bot->hash_code) > 0 ? $default_chat_bot->hash_code : 'default';//hash_code;    
?>
<div id="oc3ailab-tabs-2" class="oc3ailab_tab_panel" data-oc3ailab="2">
<div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <?php
            //var_dump($default_chat_bot);
if(true){
?>
            <form action="" method="post" id="oc3ailab_styles_form">    
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>chatbot_styles_nonce" value="<?php echo esc_html($oc3ailab_wp_nonce); ?>"/>
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>chatbot_hash" value="<?php echo esc_html($oc3ailab_chatbot_hash_styles); ?>"/>
                <input type="hidden" name="action" value="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>store_chatbot_styles_tab"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" name="oc3ailab_submit" id="oc3ailab_submit" class="button button-primary button-large" onclick="oc3ailabSaveChatbotStyles(event);" >

                            </div>

                            <div class="oc3ailab-custom-loader oc3ailab-general-loader" style="display: none;"></div>
                        </div>
                    </div>
                </div>
                <h3 class="oc3ailab_instruction" style="text-align: center;">
                                                    <?php echo esc_html__('These options are used for default chatbot', 'oc3-ai-lab'); ?>  <?php echo esc_html__('which will be used for creating new chatbots. Go to Chatbots tab to create new.', 'oc3-ai-lab'); ?> 
                </h3>
                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Colors', 'oc3-ai-lab'); ?></h3>
                                </div>
                                <?php
                                if(false){
                                ?>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_color"><?php esc_html_e('ChatBot Widget Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_color = isset($chat_bot_options['color'])?esc_html($chat_bot_options['color']):'#ffefea';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_color" 
                                                   id="oc3ailab_chatbot_config_color" 
                                                   value="<?php echo esc_html($oc3ailab_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php  ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php
                                }
                                ?>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_header_text_color"><?php esc_html_e('Header Text Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_header_text_color = isset($chat_bot_options['header_text_color'])?esc_html($chat_bot_options['header_text_color']):'#ffffff';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_header_text_color" 
                                                   id="oc3ailab_chatbot_config_header_text_color" 
                                                   value="<?php echo esc_html($oc3ailab_header_text_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php echo esc_html('Specify the color of the chat widget header text.', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                        
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_header_color"><?php esc_html_e('Header Background Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_header_color = isset($chat_bot_options['header_color'])?esc_html($chat_bot_options['header_color']):'#0C476E';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_header_color" 
                                                   id="oc3ailab_chatbot_config_header_color" 
                                                   value="<?php echo esc_html($oc3ailab_header_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php  echo esc_html('Color of background of Header', 'oc3-ai-lab');?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_send_button_color"><?php esc_html_e('Send Button Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_send_button_color = isset($chat_bot_options['send_button_color'])?esc_html($chat_bot_options['send_button_color']):'#0E5381';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_send_button_color" 
                                                   id="oc3ailab_chatbot_config_send_button_color" 
                                                   value="<?php echo esc_html($oc3ailab_send_button_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of background of Send button', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_send_button_hover_color"><?php esc_html_e('Send Button Hover Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_send_button_hover_color = isset($chat_bot_options['send_button_hover_color'])?esc_html($chat_bot_options['send_button_hover_color']):'#126AA5';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_send_button_hover_color" 
                                                   id="oc3ailab_chatbot_config_send_button_hover_color" 
                                                   value="<?php echo esc_html($oc3ailab_send_button_hover_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of background of Send button when cursor over it', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_send_button_text_color"><?php esc_html_e('Send Button Text Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_send_button_text_color = isset($chat_bot_options['send_button_text_color'])?esc_html($chat_bot_options['send_button_text_color']):'#ffffff';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_send_button_text_color" 
                                                   id="oc3ailab_chatbot_config_send_button_text_color" 
                                                   value="<?php echo esc_html($oc3ailab_send_button_text_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of text on Send button', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_message_bg_color"><?php esc_html_e('Message background color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_message_bg_color = isset($chat_bot_options['message_bg_color'])?esc_html($chat_bot_options['message_bg_color']):'#1476B8';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_message_bg_color" 
                                                   id="oc3ailab_chatbot_config_message_bg_color" 
                                                   value="<?php echo esc_html($oc3ailab_message_bg_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of background of user message', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_message_text_color"><?php esc_html_e('Message text color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_message_text_color = isset($chat_bot_options['message_text_color'])?esc_html($chat_bot_options['message_text_color']):'#ffffff';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_message_text_color" 
                                                   id="oc3ailab_chatbot_config_message_text_color" 
                                                   value="<?php echo esc_html($oc3ailab_message_text_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of text of user message', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                            </div>
                          
                        
                        
                        <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_response_bg_color"><?php esc_html_e('Message responce color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_response_bg_color = isset($chat_bot_options['response_bg_color'])?esc_html($chat_bot_options['response_bg_color']):'#5AB2ED';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_response_bg_color" 
                                                   id="oc3ailab_chatbot_config_response_bg_color" 
                                                   value="<?php echo esc_html($oc3ailab_response_bg_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of background of response message', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                        
                        <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_response_text_color"><?php esc_html_e('Responce text color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_response_text_color = isset($chat_bot_options['response_text_color'])?esc_html($chat_bot_options['response_text_color']):'#000000';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_response_text_color" 
                                                   id="oc3ailab_chatbot_config_response_text_color" 
                                                   value="<?php echo esc_html($oc3ailab_response_text_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of text of response message', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                        </div>
                        
                        <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_response_text_color"><?php esc_html_e('Responce icon color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_response_icons_color = isset($chat_bot_options['response_icons_color'])?esc_html($chat_bot_options['response_icons_color']):'#000000';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_config_response_icons_color" 
                                                   id="oc3ailab_chatbot_config_response_icons_color" 
                                                   value="<?php echo esc_html($oc3ailab_response_icons_color); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Color of icons in response message', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div> 
                    </div>
                    
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Geometry', 'oc3-ai-lab'); ?></h3>
                                </div>
                                
                            </div> 
                            
                            <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_message_font_size">
                                            <?php esc_html_e('Message font size', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_message_font_size = isset($chat_bot_options['message_font_size'])?(int)$chat_bot_options['message_font_size']:16; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_message_font_size"  
                                                   id="oc3ailab_chatbot_config_message_font_size" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   value="<?php echo (int)$oc3ailab_message_font_size; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Message font size in pixels.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                            </div>
                            
                            <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_message_margin">
                                            <?php esc_html_e('Message margin', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_message_margin = isset($chat_bot_options['message_margin'])?(int)$chat_bot_options['message_margin']:7; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_message_margin"  
                                                   id="oc3ailab_chatbot_config_message_margin" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   value="<?php echo (int)$oc3ailab_message_margin; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Bottom margin in pixels of user and response messages.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                            </div>
                            
                            
                            <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_message_border_radius">
                                            <?php esc_html_e('Message border radius', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_message_border_radius = isset($chat_bot_options['message_border_radius'])?(int)$chat_bot_options['message_border_radius']:10; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_message_border_radius"  
                                                   id="oc3ailab_chatbot_config_message_border_radius" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   value="<?php echo (int)$oc3ailab_message_border_radius; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Radius of user and response messages in pixels.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                            </div>
                            
                            <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_chatbot_border_radius">
                                            <?php esc_html_e('Chatbot widget border radius', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chatbot_border_radius = isset($chat_bot_options['chatbot_border_radius'])?(int)$chat_bot_options['chatbot_border_radius']:10; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_chatbot_border_radius"  
                                                   id="oc3ailab_chatbot_config_chatbot_border_radius" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   value="<?php echo (int)$oc3ailab_chatbot_border_radius; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Chatbot widget border radius in pixels.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                            </div>
                            
                            
                    </div>
                    
                    
                        </div> 
                
                    </div>
                 </form>   

                </div>
<?php
}
?>
            
        </div>
</div>
<script>
    let oc3ailab_message_config_styles_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_styles_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';

</script>
<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$oc3ailab_display_pagination = true;
$oc3ailab_chatbots_per_page = 10;
$oc3ailab_search_string = '';
$oc3ailab_current_page = 1;
$oc3ailab_wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'chatbot_nonce');
$oc3ailab_load_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'chatbot_loadnonce');
$oc3ailab_wp_del_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'bot_dellognonce');
$oc3ailab_wp_toggle_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'bot_togglenonce');
$oc3ailab_icon_positions = OC3AiLab_ChatBotUtils::getIconPositionOptions();
$oc3ailab_chatbot_positions = OC3AiLab_ChatBotUtils::getPositionOptions();
$oc3ailab_metrics = OC3AiLab_ChatBotUtils::getMetrics();
//var_dump($chat_bot_options);
$oc3ailab_xai_key = get_option(OC3AILAB_PREFIX_LOW . 'xai_key', '');
$oc3ailab_apikey_populated = false;
if(strlen($oc3ailab_xai_key) > 2){
    $oc3ailab_apikey_populated = true;
}
$oc3ailab_max_tokens = (int) get_option(OC3AILAB_PREFIX_LOW . 'max_tokens', 1024);
$oc3ailab_count_of_instructions = (int) get_option(OC3AILAB_PREFIX_LOW . 'count_of_instructions', 10);
$oc3ailab_models = OC3AiLab_ChatBotUtils::getModels();
$oc3ailab_xai_models = OC3AiLab_ChatBotUtils::getXaiModels();
//var_dump($oc3ailab_models);
$oc3ailab_providers = OC3AiLab_ChatBotUtils::getProviders();
$oc3ailab_providers = apply_filters('oc3ailab_extra_chatbot_providers', $oc3ailab_providers);
//$provider_labels = OC3AiLab_ChatBotUtils::getProviderLabels();
$oc3ailab_total_chatbots = $chat_bots['cnt'];
$oc3ailab_chat_bots_rows = $chat_bots['rows'];
$oc3ailab_provider = is_object($default_chat_bot) && isset($default_chat_bot->type_of_chatbot) && $default_chat_bot->type_of_chatbot > 0? (int)esc_html($default_chat_bot->type_of_chatbot) : 1;
//var_dump($oc3ailab_provider);
//$oc3ailab_provider = isset($chat_bot_options['provider']) ? (int)esc_html($chat_bot_options['provider']) : 1;
$oc3ailab_extra_left_blocks = apply_filters('oc3ailab_extra_chatbot_left_blocks', []);
$oc3ailab_extra_right_blocks = apply_filters('oc3ailab_extra_chatbot_right_blocks', []);
$oc3ailab_extra_providers_info = apply_filters('oc3ailab_extra_chatbot_providers_info', []);
?>
<div id="oc3ailab-tabs-3" class="oc3ailab_tab_panel" data-oc3ailab="3">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <?php
            //var_dump($default_chat_bot);
            $oc3ailab_need_key_enter = true;
            $oc3ailab_api_key = get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', '');
            if(strlen($oc3ailab_api_key) > 0){
                $oc3ailab_need_key_enter = false;
            }
if(true){
?>
            <form action="" method="post" id="oc3ailab_chatbot_edit_form">    
                <input type="hidden" id="oc3ailab_randpar" name="oc3ailab_randpar" value="45"/>
                <input type="hidden" id="oc3ailab_idbot" name="oc3ailab_idbot" value=""/>
                <input type="hidden" name='oc3al_chatbot_nonce' value="<?php echo esc_html($oc3ailab_wp_nonce); ?>"/>
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>chatbot_hash"  id="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>chatbot_hash" value="<?php echo esc_html($chatbot_hash); ?>"/>
                <input type="hidden" name="action" value="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>store_chatbot"/>
                <input type="hidden" id="oc3ailab_botprovider" name="oc3ailab_botprovider" value="<?php echo (int)$oc3ailab_provider; ?>"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" 
                                       name="oc3ailab_submit" 
                                       id="oc3ailab_submit" class="button button-primary button-large" 
                                       onclick="oc3al_chatbot_list.saveChatbot(event);" >
                                
                                <button 
                                    value="<?php echo esc_html__('Clear & New', 'oc3-ai-lab') ?>" 
                                    name="oc3ailab_new_chatbot" 
                                    id="oc3ailab_new_chatbot" class="button button-primary button-large" style=""
                                    onclick="oc3al_chatbot_list.newBot(event,oc3ailab_default_chatbot_options,'');">
                                        <?php echo esc_html__('Clear & New', 'oc3-ai-lab'); ?>
                                </button>

                            </div>

                            <div class="oc3ailab-custom-loader oc3ailab-general-loader" style="display: none;"></div>
                        </div>
                    </div>
                </div>
                <?php
                if($oc3ailab_need_key_enter){
                
                ?>
                <h1 style="color:red;text-align: center;"><?php echo esc_html__('You need to enter Open I API Key before configurations start working', 'oc3-ai-lab'); ?>. <?php echo esc_html__('Please open', 'oc3-ai-lab'); ?>  <a href="<?php echo esc_url(admin_url()) . 'admin.php?page=oc3ailab_settings'; ?>"><?php echo esc_html__('this page', 'oc3-ai-lab'); ?></a> <?php esc_html__('and enter Open AI key', 'oc3-ai-lab'); ?>.</h1>
                <?php
                }
                
                ?>
                
                <h3 class="oc3ailab_instruction2" style="text-align: center;">
                    <span id="oc3ailab_selected_chatbot_name" hidden></span>
                                                    <?php echo esc_html__('Just put', 'oc3-ai-lab'); ?> <span id="oc3ailab_shortcode" style="cursor: pointer;" onClick="oc3al_utils.CopyToClipboardInnerHtml(event,'oc3ailab_shortcode',true);">[oc3ailab_chatbot]</span> <?php echo esc_html__('into any page or post to display chatbot.', 'oc3-ai-lab'); ?> 
                </h3>
                <h4 class="oc3ailab_instruction" style="text-align: center;">
                                                    <?php echo esc_html__('Important and required fields are marked by *  ', 'oc3-ai-lab'); ?> 
                </h4>
                
                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Appearance', 'oc3-ai-lab'); ?></h3>
                                </div>
                                
                                <?php
                                if(true){
                                ?>
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_chatbot_name" style="color: #ae1000; font-weight: 700;"><?php esc_html_e('Chatbot Name', 'oc3-ai-lab'); ?> *:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $oc3ailab_chatbot_name = isset($chat_bot_options['chatbot_name']) ? $chat_bot_options['chatbot_name'] : 'GPT Assistant'; ?>
                                                    <input type="text" id="oc3ailab_chatbot_chatbot_name" 
                                                           name="oc3ailab_chatbot_chatbot_name" 
                                                           value="<?php echo esc_html($oc3ailab_chatbot_name); ?>" />
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Name of the chatbot', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                                </div>
                                <?php
                                }
                                ?>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_position"><?php esc_html_e('ChatBot Position', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <select id="oc3ailab_chatbot_position" name="oc3ailab_chatbot_position">
                                            <?php
                                            $oc3ailab_position = isset($chat_bot_options['position'])?esc_html($chat_bot_options['position']):'right';
                                            foreach($oc3ailab_chatbot_positions as $oc3ailab_idx => $oc3ailab_posit){
                                                if($oc3ailab_position == $oc3ailab_idx){
                                                    $oc3ailab_sel_opt = 'selected';
                                                }else{
                                                    $oc3ailab_sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($oc3ailab_idx); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($oc3ailab_posit); ?> </option>
                                                <?php
                                            }
                                            ?>
                                            </select>
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Position of chatbot on browser screen', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_icon_position"><?php esc_html_e('Icon Position', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <select id="oc3ailab_chatbot_icon_position" name="oc3ailab_chatbot_icon_position">
                                            <?php
                                            $oc3ailab_iposition = isset($chat_bot_options['icon_position'])?esc_html($chat_bot_options['icon_position']):'bottom-right';
                                            
                                            foreach($oc3ailab_icon_positions as $oc3ailab_idx => $oc3ailab_pos){
                                                if($oc3ailab_iposition == $oc3ailab_idx){
                                                    $oc3ailab_sel_opt = 'selected';
                                                }else{
                                                    $oc3ailab_sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($oc3ailab_idx); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($oc3ailab_pos); ?> </option>
                                                <?php
                                            }
                                            ?>
                                            </select>
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Position of icon on browser screen', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chat_icon_size">
                                            <?php esc_html_e('Chat icon size', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_icon_size = isset($chat_bot_options['chat_icon_size'])?(int)$chat_bot_options['chat_icon_size']:70; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_chat_icon_size"  
                                                   id="oc3ailab_chatbot_chat_icon_size" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   placeholder="<?php esc_html_e('Enter number pixels or percent', 'oc3-ai-lab'); ?>"
                                                   value="<?php echo (int)$oc3ailab_icon_size; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Icon size in pixels.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chat_width">
                                            <?php esc_html_e('Bot window width', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chat_width = isset($chat_bot_options['chat_width'])?(int)$chat_bot_options['chat_width']:25; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  
                                                   name="oc3ailab_chatbot_chat_width"  
                                                   id="oc3ailab_chatbot_chat_width" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   placeholder="<?php  ?>" value="<?php echo (int)$oc3ailab_chat_width; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select width of Chatbot window.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chat_width_metrics = isset($chat_bot_options['chat_width_metrics'])?$chat_bot_options['chat_width_metrics']:'%'; ?>
                                        
                                            <select id="oc3ailab_chatbot_width_metrics" name="oc3ailab_chatbot_width_metrics">
                                                <?php

                                                foreach($oc3ailab_metrics as $oc3ailab_idx => $oc3ailab_met_val){

                                                    if($oc3ailab_chat_width_metrics == $oc3ailab_met_val){
                                                        $oc3ailab_sel_opt = 'selected';
                                                    }else{
                                                        $oc3ailab_sel_opt = '';
                                                    }
                                                    ?>
                                                    <option value="<?php echo esc_html($oc3ailab_met_val); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($oc3ailab_met_val); ?> </option>
                                                    <?php
                                                }
                                                ?>
                                            </select>                                        
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select units of measurement.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                    
                                    
                                    
                                    
                                </div>
                                
                                <div class="oc3ailab_block_content">
                                        <div class="oc3ailab_row_header">
                                            <label for="oc3ailab_chatbot_chat_height"><?php esc_html_e('Chat Height', 'oc3-ai-lab'); ?>:</label>
                                        </div>
                                        <div class="oc3ailab_row_content oc3ailab_pr">
                                            <div style="position: relative;">
                                                <?php $oc3ailab_chat_height = isset($chat_bot_options['chat_height']) ? (int) $chat_bot_options['chat_height'] : 55; ?>
                                                <input class="oc3ailab_input oc3ailab_20pc" name="oc3ailab_chatbot_chat_height" 
                                                       id="oc3ailab_chatbot_chat_height" type="number" 
                                                       step="1" maxlength="4" autocomplete="off"  
                                                       placeholder="<?php ?>" value="<?php echo (int) $oc3ailab_chat_height; ?>">
                                            </div>
                                            <p class="oc3ailab_input_description">
                                                <span style="display: inline;">
                                                    <?php esc_html_e('Select height of Chatbot window.', 'oc3-ai-lab'); ?>
                                                </span>
                                            </p>
                                        </div>
                                        
                                        <div class="oc3ailab_row_content oc3ailab_pr">
                                            <div style="position: relative;">
                                                <?php $oc3ailab_chat_height_metrics = isset($chat_bot_options['chat_height_metrics']) ? $chat_bot_options['chat_height_metrics'] : '%'; ?>
                                                
                                                <select id="oc3ailab_chatbot_height_metrics" name="oc3ailab_chatbot_height_metrics">
                                                    <?php

                                                    foreach($oc3ailab_metrics as $oc3ailab_idx => $oc3ailab_met_val){

                                                        if($oc3ailab_chat_height_metrics == $oc3ailab_met_val){
                                                            $oc3ailab_sel_opt = 'selected';
                                                        }else{
                                                            $oc3ailab_sel_opt = '';
                                                        }
                                                        ?>
                                                        <option value="<?php echo esc_html($oc3ailab_met_val); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($oc3ailab_met_val); ?> </option>
                                                        <?php
                                                    }
                                                    ?>
                                                </select> 
                                                
                                            </div>
                                            <p class="oc3ailab_input_description">
                                                <span style="display: inline;">
                                                    <?php esc_html_e('Select units of measurement for chatbot height.', 'oc3-ai-lab'); ?>
                                                </span>
                                            </p>
                                        </div>
                                    
                                </div>
                                
                                <div class="oc3ailab_block_content">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chatbot_picture_url"><?php esc_html_e('Url of chatbot picture', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $oc3ailab_chatbot_picture_url = isset($chat_bot_options['chatbot_picture_url']) ? $chat_bot_options['chatbot_picture_url'] : ''; ?>
                                            <input type="text" id="oc3ailab_chatbot_chatbot_picture_url" 
                                                   name="oc3ailab_chatbot_chatbot_picture_url" 
                                                   
                                                   value="<?php echo esc_html($oc3ailab_chatbot_picture_url); ?>" />
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Caution!!! Leave this field empty for default picture or enter full url of picture with protocol and domain name. Otherwise error wil be generated.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_send_button_text"><?php esc_html_e('Send button text', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $oc3ailab_send_button_text = isset($chat_bot_options['send_button_text']) ? $chat_bot_options['send_button_text'] : esc_html__('Send','oc3-ai-lab'); ?>
                                            <input type="text" id="oc3ailab_chatbot_send_button_text" 
                                                   name="oc3ailab_chatbot_send_button_text" 
                                                   
                                                   value="<?php echo esc_html($oc3ailab_send_button_text); ?>" />
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Text displayed on send button.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_clear_button_text"><?php esc_html_e('Clear button text', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $oc3ailab_clear_button_text = isset($chat_bot_options['clear_button_text']) ? $chat_bot_options['clear_button_text'] : esc_html__('Clear','oc3-ai-lab'); ?>
                                            <input type="text" id="oc3ailab_chatbot_clear_button_text" 
                                                   name="oc3ailab_chatbot_clear_button_text" 
                                                   
                                                   value="<?php echo esc_html($oc3ailab_clear_button_text); ?>" />
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Text displayed on clear button.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="oc3ailab_block_content">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_message_placeholder"><?php esc_html_e('Message Placeholder', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $oc3ailab_message_placeholder = isset($chat_bot_options['message_placeholder']) ? $chat_bot_options['message_placeholder'] : 'Ctrl+Enter to send request'; ?>
                                            <input type="text" id="oc3ailab_chatbot_message_placeholder" 
                                                   name="oc3ailab_chatbot_message_placeholder" 
                                                   
                                                   value="<?php echo esc_html($oc3ailab_message_placeholder); ?>" />
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Placeholder text for the message input field.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_compliance_text"><?php esc_html_e('Compliance Text', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php 
                                                            $oc3ailab_allowed = array(
                                                                'a' => array(
                                                                    'href' => array(),
                                                                    'title' => array(),
                                                                    'target' => array(),
                                                                    'style' => array()   
                                                                )
                                                            );
                                                            $oc3ailab_compliance_text = isset($chat_bot_options['compliance_text']) ? wp_kses($chat_bot_options['compliance_text'], $oc3ailab_allowed): '';
                                                            ?>
                                                    <input type="text" id="oc3ailab_chatbot_compliance_text" 
                                                           name="oc3ailab_chatbot_compliance_text" 
                                                           value="<?php echo esc_html($oc3ailab_compliance_text); ?>" />
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Compliance text for the chatbot. Text will not be displayed if you leave this field blank. Links with <a  html tags are allowed. For example <a href="http:example.com" target="blank" style="color:red;">link</a>', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                                </div>
                                

                                
                                
                                
                                
                                
                            </div>
                        </div>   
                              
                    </div>
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Chatbot behavior', 'oc3-ai-lab'); ?></h3>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_access_for_guests" style="color: #ae1000; font-weight: 700;">
                                            <?php esc_html_e('Access for guests', 'oc3-ai-lab'); ?> *:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_checked = '';
                                            $oc3ailab_access_for_guests = isset($chat_bot_options['access_for_guests'])?(int)$chat_bot_options['access_for_guests']:1; 
                                            if ($oc3ailab_access_for_guests == 1) {
                                                    $oc3ailab_checked = ' checked ';
                                                }
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_access_for_guests" 
                                                   name="oc3ailab_access_for_guests" 
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Check box if you want to make chatbot accessible for anonymous visitors.  ', 'oc3-ai-lab'); ?> 
                                            </span>
                                            
                                            
                                        </p>
                                    </div>
                                </div>
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_context"><?php esc_html_e('Context', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $oc3ailab_context = isset($chat_bot_options['context']) ? $chat_bot_options['context'] : ''; ?>
                                                    <textarea id="oc3ailab_chatbot_context" 
                                                              name="oc3ailab_chatbot_context"><?php echo esc_html($oc3ailab_context); ?></textarea>
                                                    
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('The text that you will write in the Context field will be added to the beginning of the prompt. Note, in case you want to use the default message, you will need to leave the field blank.', 'oc3-ai-lab'); ?> 
                                                       
                                                    </span>
                                                </p>
                                            </div>
                                </div>
                                <?php 
                                if(false){
                                ?>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_greeting_message"><?php esc_html_e('Greeting message', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_greeting_message = isset($chat_bot_options['greeting_message'])?(int)$chat_bot_options['greeting_message']:1; 
                                            $oc3ailab_checked = '';
                                                if ($oc3ailab_greeting_message == 1) {
                                                    $oc3ailab_checked = ' checked ';
                                                }
                                                
                                            ?>
                                           <input type="checkbox" id="oc3ailab_chatbot_greeting_message" 
                                                  name="oc3ailab_chatbot_greeting_message" 
                                                      <?php echo esc_html($oc3ailab_checked); ?>  >
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select box if you want display greeting message', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                    
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_greeting_message_text">
                                            <?php esc_html_e('Greeting message text', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_greeting_message_text = isset($chat_bot_options['greeting_message_text'])?$chat_bot_options['greeting_message_text']:''; 
                                              ?>
                                           <input type="text" name="oc3ailab_chatbot_greeting_message_text" 
                                                  id="oc3ailab_chatbot_greeting_message_text" 
                                                  value="<?php echo esc_html($oc3ailab_greeting_message_text); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Enter greeting message', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php 
                                }
                                ?>
                                
                                <?php
                                if(false){
                                ?>
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_language"><?php esc_html_e('Language', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $oc3ailab_language = isset($chat_bot_options['language']) ? $chat_bot_options['language'] : 'english'; ?>
                                                    <input type="text" id="oc3ailab_chatbot_language" 
                                                           name="oc3ailab_chatbot_language" 
                                                           value="<?php echo esc_html($oc3ailab_language); ?>" />
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Language setting for the chatbot', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                                </div>
                                <?php
                                }
                                ?>      
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_chat_provider"  style="color: #ae1000; font-weight: 700;"><?php esc_html_e('API Provider', 'oc3-ai-lab'); ?> *:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                    <select id="oc3ailab_chatbot_chat_provider" name="oc3ailab_chatbot_chat_provider" onchange="oc3al_chatbot_list.turnProvider('oc3ailab_chatbot_chat_provider','');">
                                                        <?php
                                                        

                                                        foreach ($oc3ailab_providers as $oc3ailab_value=>$oc3ailab_label) {
                                                            if ($oc3ailab_provider == $oc3ailab_value) {
                                                                $oc3ailab_sel_opt = 'selected';
                                                            } else {
                                                                $oc3ailab_sel_opt = '';
                                                            }
                                                            ?>
                                                            <option value="<?php echo esc_html($oc3ailab_value); ?>" <?php echo esc_html($oc3ailab_sel_opt); ?>><?php echo esc_html($oc3ailab_label); ?></option>
                                                            <?php
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;"><?php esc_html_e('Select chatbot API Provider', 'oc3-ai-lab'); ?></span>
                                                </p>
                                            </div>
                                </div>
                                <?php
                                $oc3ailab_default_visible = '';
                                if($oc3ailab_provider != 1){
                                    $oc3ailab_default_visible = 'display:none';
                                }
                                if($oc3ailab_provider != 3){
                                    $oc3ailab_xai_visible = 'display:none';
                                }
                                
                                ?>
                                <div class="oc3ailab_block_content oc3al_provider_1" style="<?php echo  esc_html($oc3ailab_default_visible); ?>">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_chat_model"  style="color: #ae1000; font-weight: 700;"><?php esc_html_e('Model', 'oc3-ai-lab'); ?> *:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                    <select id="oc3ailab_chatbot_chat_model" name="oc3ailab_chatbot_chat_model">
                                                        <?php
                                                        $oc3ailab_model = isset($chat_bot_options['model']) ? esc_html($chat_bot_options['model']) : 'gpt-4o';

                                                        foreach ($oc3ailab_models as $oc3ailab_value) {
                                                            if ($oc3ailab_model == $oc3ailab_value) {
                                                                $oc3ailab_sel_opt = 'selected';
                                                            } else {
                                                                $oc3ailab_sel_opt = '';
                                                            }
                                                            ?>
                                                            <option value="<?php echo esc_html($oc3ailab_value); ?>" <?php echo esc_html($oc3ailab_sel_opt); ?>><?php echo esc_html($oc3ailab_value); ?></option>
                                                            <?php
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;"><?php esc_html_e('You can select any model that is accessible for your OpenAI account. You just need to open ', 'oc3-ai-lab'); ?><a class="oc3ailab_instruction" href="<?php echo esc_url(admin_url()) . 'admin.php?page=oc3ailab_settings'; ?>" target="blank"><?php echo esc_html__('settings page', 'oc3-ai-lab'); ?></a> <?php esc_html_e(' and switch to Models OPenAI tab. After click "Refresh from OpenAI". All models will be attached to plugin. Then just select models you want to use.', 'oc3-ai-lab'); ?></span>
                                                </p>
                                            </div>
                                </div>
                                <?php if($oc3ailab_apikey_populated){  ?>
                                <div class="oc3ailab_block_content oc3al_provider_3" style="<?php echo  esc_html($oc3ailab_xai_visible); ?>">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_chat_model_xai"  style="color: #ae1000; font-weight: 700;"><?php esc_html_e('Model', 'oc3-ai-lab'); ?> *:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                    <select id="oc3ailab_chatbot_chat_model_xai" name="oc3ailab_chatbot_chat_model_xai">
                                                        <?php
                                                        $oc3ailab_model_xai = isset($chat_bot_options['model_xai']) ? esc_html($chat_bot_options['model_xai']) : OC3AiLab_Utils::getDefaultXaiModel();

                                                        foreach ($oc3ailab_xai_models as $oc3ailab_value) {
                                                            if ($oc3ailab_model_xai == $oc3ailab_value) {
                                                                $oc3ailab_sel_opt = 'selected';
                                                            } else {
                                                                $oc3ailab_sel_opt = '';
                                                            }
                                                            ?>
                                                            <option value="<?php echo esc_html($oc3ailab_value); ?>" <?php echo esc_html($oc3ailab_sel_opt); ?>><?php echo esc_html($oc3ailab_value); ?></option>
                                                            <?php
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;"><?php esc_html_e('Select model', 'oc3-ai-lab'); ?></span>
                                                </p>
                                            </div>
                                </div>
                                    <?php }else{ ?>
                                
                                <div class="oc3ailab_block_content oc3al_provider_3" style="<?php echo  esc_html($oc3ailab_xai_visible); ?>">
                                            <div class="oc3ailab_row_header">
                                                
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                    <h4 style="display: inline;"><?php esc_html_e('xAI API KEY is not filled. Please go to ', 'oc3-ai-lab'); ?> <a href="<?php echo esc_url(admin_url()) . 'admin.php?page=oc3ailab_settings'; ?>"><?php echo esc_html__('settings page', 'oc3-ai-lab'); ?></a>   <?php esc_html_e('and fill xAI Key field to add Grok provider to chat bot.', 'oc3-ai-lab'); ?></h4>
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    
                                                </p>
                                            </div>
                                </div>
                                
                                    <?php } ?>
                                <div class="oc3ailab_block_content oc3al_provider_1"   style="<?php echo  esc_html($oc3ailab_default_visible); ?>">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chat_temperature">
                                            <?php esc_html_e('Temperature', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chat_temperature = isset($chat_bot_options['chat_temperature'])?$chat_bot_options['chat_temperature']:0.8; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_chat_temperature"  
                                                   id="oc3ailab_chatbot_chat_temperature" type="number" 
                                                   step="0.1" min="0" max="2" maxlength="4" autocomplete="off"  
                                                   placeholder="<?php esc_html_e('Enter number pixels or percent', 'oc3-ai-lab'); ?>"
                                                   value="<?php echo esc_html($oc3ailab_chat_temperature); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Input temperature from 0 to 2.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php if($oc3ailab_apikey_populated){  ?>
                                <div class="oc3ailab_block_content oc3al_provider_3"   style="<?php echo  esc_html($oc3ailab_xai_visible); ?>">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chat_temperature_xai">
                                            <?php esc_html_e('Temperature', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chat_temperature_xai = isset($chat_bot_options['chat_temperature_xai'])?$chat_bot_options['chat_temperature_xai']:1; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_chat_temperature_xai"  
                                                   id="oc3ailab_chatbot_chat_temperature_xai" type="number" 
                                                   step="0.1" min="0" max="2" maxlength="4" autocomplete="off"  
                                                   placeholder="<?php esc_html_e('Enter temperature', 'oc3-ai-lab'); ?>"
                                                   value="<?php echo esc_html($oc3ailab_chat_temperature_xai); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Input temperature from 0 to 2.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php }  ?>
                              
                                <div class="oc3ailab_block_content oc3al_provider_1"  style="<?php echo  esc_html($oc3ailab_default_visible); ?>">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chat_top_p">
                                            <?php esc_html_e('Top P', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chat_top_p = isset($chat_bot_options['chat_top_p'])?$chat_bot_options['chat_top_p']:1; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_chat_top_p"  
                                                   id="oc3ailab_chatbot_chat_top_p" type="number" 
                                                   step="0.1" min="0" max="1" maxlength="4" autocomplete="off"  
                                                   value="<?php echo esc_html($oc3ailab_chat_top_p); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('With this option, the model considers only the most probable tokens, based on a specified probability threshold. For example, if the top_p value is set to 0.1, only the tokens with the highest probability mass that make up the top 10% of the distribution will be considered for output. This can help generate more focused and coherent responses, while still allowing for some level of randomness and creativity in the generated text.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content oc3al_provider_1"  style="<?php echo  esc_html($oc3ailab_default_visible); ?>">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_max_tokens">
                                            <?php esc_html_e('Maximum tokens', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_max_tokens = isset($chat_bot_options['max_tokens'])?$chat_bot_options['max_tokens']:2048; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_max_tokens"  
                                                   id="oc3ailab_chatbot_max_tokens" type="number" 
                                                   step="1" min="0" max="256000" maxlength="4" autocomplete="off"  
                                                   value="<?php echo esc_html($oc3ailab_max_tokens); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Specifies the maximum number of tokens (words or word-like units) that the chatbot will generate in response to a prompt. This can be used to control the length of the generated text.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php if($oc3ailab_apikey_populated){  ?>
                                <div class="oc3ailab_block_content oc3al_provider_3"  style="<?php echo  esc_html($oc3ailab_xai_visible); ?>">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_max_tokens_xai">
                                            <?php esc_html_e('Maximum tokens', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_max_tokens_xai = isset($chat_bot_options['max_tokens_xai'])?$chat_bot_options['max_tokens_xai']:16384; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_max_tokens_xai"  
                                                   id="oc3ailab_chatbot_max_tokens_xai" type="number" 
                                                   step="1" min="0" max="256000" maxlength="4" autocomplete="off"  
                                                   value="<?php echo esc_html($oc3ailab_max_tokens_xai); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Specifies the maximum number of tokens (words or word-like units) that the chatbot will generate in response to a prompt. This can be used to control the length of the generated text.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php }  ?>
                                <div class="oc3ailab_block_content oc3al_provider_1"  style="<?php echo  esc_html($oc3ailab_default_visible); ?>">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_frequency_penalty">
                                            <?php esc_html_e('Frequency penalty', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_frequency_penalty = isset($chat_bot_options['frequency_penalty'])?$chat_bot_options['frequency_penalty']:0; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_frequency_penalty"  
                                                   id="oc3ailab_chatbot_frequency_penalty" type="number" 
                                                   step="0.01" min="-2" max="2" maxlength="4" autocomplete="off"  
                                                   value="<?php echo esc_html($oc3ailab_frequency_penalty); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Encourages the chatbot to generate text with a more diverse vocabulary. A higher frequency penalty value will reduce the likelihood of the chatbot repeating words that have already been used in the generated text. Number between -2.0 and 2.0.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content oc3al_provider_1"  style="<?php echo  esc_html($oc3ailab_default_visible); ?>">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_presence_penalty">
                                            <?php esc_html_e('Presence penalty', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_presence_penalty = isset($chat_bot_options['presence_penalty'])?$chat_bot_options['presence_penalty']:0; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_presence_penalty"  
                                                   id="oc3ailab_chatbot_presence_penalty" type="number" 
                                                   step="0.01" min="-2" max="2" maxlength="4" autocomplete="off"  
                                                   value="<?php echo esc_html($oc3ailab_presence_penalty); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Encourages the chatbot to generate text that includes specific phrases or concepts. A higher presence penalty value will reduce the likelihood of the chatbot repeating the same phrases or concepts multiple times in the generated text. Number between -2.0 and 2.0.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php 
                                foreach($oc3ailab_extra_providers_info as $oc3ailab_extra_provider){
                                ?>
                                <div class="oc3ailab_block_content oc3al_provider_<?php  echo esc_attr($oc3ailab_extra_provider['provider_idx']); ?>"   style="display:none;">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chat_temperature">
                                            <?php echo esc_html($oc3ailab_extra_provider['feature_label']); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_allowedmodels = array(
                                                                'select' => array(
                                                                'id' => array(),
                                                                'name' => array(),    
                                                                    'class' => array(),
                                                                    'style' => array()   
                                                                ),
                                                            'option' => array(
                                                                'id' => array(),
                                                                    'class' => array(),
                                                                    'style' => array()   
                                                                ),
                                                            'input' => array(
                                                                'id' => array(),
                                                                'name' => array(),
                                                                    'class' => array(),
                                                                    'style' => array(),
                                                                    'type'=>array(),
                                                                    'value'=>array(),
                                                                    'min'=>array(),
                                                                    'max'=>array(),
                                                                    'placeholder'=>array(),
                                                                'step' => array(),
                                                                )
                                                            );
                                            echo wp_kses($oc3ailab_extra_provider['feature_html'],$oc3ailab_allowedmodels);
                                            ?>
                                            

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php echo esc_html($oc3ailab_extra_provider['feature_description']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <?php
                                }
                                
                                ?>
                                
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('RAG/Semantic search before answer', 'oc3-ai-lab'); ?></h3>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_use_rag">
                                            <?php esc_html_e('Use semantic (RAG)', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_checked = '';
                                            //var_dump($chat_bot_options['use_rag']);
                                            $oc3ailab_use_rag = isset($chat_bot_options['use_rag'])?(int)$chat_bot_options['use_rag']:0; 
                                            if ($oc3ailab_use_rag == 1) {
                                                    //$oc3ailab_checked = ' checked ';
                                                }
                                                
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_use_rag" 
                                                   name="oc3ailab_use_rag" 
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Check box if you want chatbot to use semantic search of content in (RAG) database before send requests to chat bot API. It another way to create content aware feature besides Assistant API. See RAG page for setup this feature.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_rag_index"><?php esc_html_e('Select index (RAG)', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                    <select id="oc3ailab_rag_index" name="oc3ailab_rag_index">
                                                        <?php

                                                            ?>
                                                            <option value="<?php echo esc_html('pinecone'); ?>" <?php echo ''; ?>><?php echo esc_html('pinecone'); ?></option>
                                                            <?php
                                                       
                                                        ?>
                                                    </select>
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;"><?php esc_html_e('Select embedding index', 'oc3-ai-lab'); ?></span>
                                                </p>
                                            </div>
                                </div>
                                
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_rag_keywords"  font-weight: 700;"><?php esc_html_e('Additional Keywords', 'oc3-ai-lab'); ?> *:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $oc3ailab_rag_keywords = isset($chat_bot_options['rag_keywords']) ? $chat_bot_options['rag_keywords'] : ''; ?>
                                                    <input type="text" id="oc3ailab_chatbot_rag_keywords" 
                                                           name="oc3ailab_chatbot_rag_keywords" 
                                                           value="<?php echo esc_html($oc3ailab_rag_keywords); ?>" />
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Additional keywords will be added to each user requests which are sent to semantic database. This is useful when for example user enters question: Which attributes of order item? But when you add Woocommerce as Additional keyword then next text will be sent to semantic database: "Which attributes of order item? Woocommerce". So additional keywords improve context. Note that additional keywords are not sent to chat bot provider. They are only sent to semantic search database. ', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                                </div>
                                
                            </div>
                        </div> 
                    </div>

                </div>
<?php
}
?>
            
                <?php
                if(count($oc3ailab_extra_left_blocks) > 0 || count($oc3ailab_extra_right_blocks) > 0){
                
                ?>
                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column">
                        <?php 
                        foreach($oc3ailab_extra_left_blocks as $oc3ailab_lblock){
                        ?>
                        <div class="oc3ailab_block " id="<?php echo esc_html($oc3ailab_lblock['id']) ?>">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php echo esc_html($oc3ailab_lblock['title']); ?></h3>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <?php
                                    if (is_callable($oc3ailab_lblock['callback'])) {
                                        call_user_func($oc3ailab_lblock['callback']);
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                        <?php 
                        }
                        ?>
                    </div>
                    <div class="oc3ailab_data_column">
                        <?php 
                        foreach($oc3ailab_extra_right_blocks as $oc3ailab_rblock){
                        ?>
                        <div class="oc3ailab_block " id="<?php echo esc_html($oc3ailab_rblock['id']) ?>">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php echo esc_html($oc3ailab_rblock['title']); ?></h3>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <?php
                                    if (is_callable($oc3ailab_rblock['callback'])) {
                                        call_user_func($oc3ailab_rblock['callback']);
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                        <?php 
                        }
                        ?>
                    </div>
                </div>    
                
                <?php
                }
                
                ?>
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
                                        <label for="oc3ailab_chatbot_header_text_color"><?php esc_html_e('Header Text Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_header_text_color = isset($chat_bot_options['header_text_color'])?esc_html($chat_bot_options['header_text_color']):'#ffffff';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_header_text_color" 
                                                   id="oc3ailab_chatbot_header_text_color" 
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
                                        <label for="oc3ailab_chatbot_header_color"><?php esc_html_e('Header Background Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_header_color = isset($chat_bot_options['header_color'])?esc_html($chat_bot_options['header_color']):'#0C476E';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_header_color" 
                                                   id="oc3ailab_chatbot_header_color" 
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
                                                   name="oc3ailab_chatbot_send_button_color" 
                                                   id="oc3ailab_chatbot_send_button_color" 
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
                                                   name="oc3ailab_chatbot_send_button_hover_color" 
                                                   id="oc3ailab_chatbot_send_button_hover_color" 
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
                                        <label for="oc3ailab_chatbot_send_text_color"><?php esc_html_e('Send Button Text Color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_send_button_text_color = isset($chat_bot_options['send_button_text_color'])?esc_html($chat_bot_options['send_button_text_color']):'#ffffff';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_send_text_color" 
                                                   id="oc3ailab_chatbot_send_text_color" 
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
                                        <label for="oc3ailab_chatbot_message_bg_color2"><?php esc_html_e('Message background color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_message_bg_color = isset($chat_bot_options['message_bg_color'])?esc_html($chat_bot_options['message_bg_color']):'#1476B8';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_message_bg_color2" 
                                                   id="oc3ailab_chatbot_message_bg_color2" 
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
                                        <label for="oc3ailab_chatbot_message_text_color2"><?php esc_html_e('Message text color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_message_text_color = isset($chat_bot_options['message_text_color'])?esc_html($chat_bot_options['message_text_color']):'#ffffff';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_message_text_color2" 
                                                   id="oc3ailab_chatbot_message_text_color2" 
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
                                        <label for="oc3ailab_chatbot_response_bg_color2"><?php esc_html_e('Message responce color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_response_bg_color = isset($chat_bot_options['response_bg_color'])?esc_html($chat_bot_options['response_bg_color']):'#5AB2ED';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_response_bg_color2" 
                                                   id="oc3ailab_chatbot_response_bg_color2" 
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
                                        <label for="oc3ailab_chatbot_response_text_color2"><?php esc_html_e('Responce text color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_response_text_color = isset($chat_bot_options['response_text_color'])?esc_html($chat_bot_options['response_text_color']):'#000000';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_response_text_color2" 
                                                   id="oc3ailab_chatbot_response_text_color2" 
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
                                        <label for="oc3ailab_chatbot_response_icons_color2"><?php esc_html_e('Responce icon color', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php
                                            $oc3ailab_response_icons_color = isset($chat_bot_options['response_icons_color'])?esc_html($chat_bot_options['response_icons_color']):'#000000';

                                            ?>
                                            <input type="color" 
                                                   name="oc3ailab_chatbot_response_icons_color2" 
                                                   id="oc3ailab_chatbot_response_icons_color2" 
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
                                        <label for="oc3ailab_chatbot_message_font_size">
                                            <?php esc_html_e('Message font size', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_message_font_size = isset($chat_bot_options['message_font_size'])?(int)$chat_bot_options['message_font_size']:16; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_message_font_size"  
                                                   id="oc3ailab_chatbot_message_font_size" type="number" 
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
                                        <label for="oc3ailab_chatbot_message_margin">
                                            <?php esc_html_e('Message margin', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_message_margin = isset($chat_bot_options['message_margin'])?(int)$chat_bot_options['message_margin']:7; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_message_margin"  
                                                   id="oc3ailab_chatbot_message_margin" type="number" 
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
                                        <label for="oc3ailab_chatbot_message_border_radius">
                                            <?php esc_html_e('Message border radius', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_message_border_radius = isset($chat_bot_options['message_border_radius'])?(int)$chat_bot_options['message_border_radius']:10; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_message_border_radius"  
                                                   id="oc3ailab_chatbot_message_border_radius" type="number" 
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
                                        <label for="oc3ailab_chatbot_chatbot_border_radius">
                                            <?php esc_html_e('Chatbot widget border radius', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chatbot_border_radius = isset($chat_bot_options['chatbot_border_radius'])?(int)$chat_bot_options['chatbot_border_radius']:10; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_chatbot_border_radius"  
                                                   id="oc3ailab_chatbot_chatbot_border_radius" type="number" 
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
                    
                    <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Deep customization', 'oc3-ai-lab'); ?></h3>
                                </div>
                                
                            </div> 
                            
                            <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_html_id_closed_bot"><?php esc_html_e('Closed bot html ID', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php 
                                                            
                                                            $oc3ailab_html_id_closed_bot = isset($chat_bot_options['html_id_closed_bot']) ? esc_html($chat_bot_options['html_id_closed_bot']): '';
                                                            ?>
                                                    <input type="text" id="oc3ailab_chatbot_html_id_closed_bot" 
                                                           name="oc3ailab_chatbot_html_id_closed_bot" 
                                                           value="<?php echo esc_html($oc3ailab_html_id_closed_bot); ?>" />
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Enter ID of html element of closed chatbot . It allows you to assign your own css styles.', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                            </div>
                        
                            <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_html_id_open_bot"><?php esc_html_e('Open bot html ID', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php 
                                                            
                                                            $oc3ailab_html_id_open_bot = isset($chat_bot_options['html_id_open_bot']) ? esc_html($chat_bot_options['html_id_open_bot']): '';
                                                            ?>
                                                    <input type="text" id="oc3ailab_chatbot_html_id_open_bot" 
                                                           name="oc3ailab_chatbot_html_id_open_bot" 
                                                           value="<?php echo esc_html($oc3ailab_html_id_open_bot); ?>" />
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Enter ID of html element of open chatbot . It allows you to assign your own css styles.', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                            </div>
                            
                        <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_custom_css"><?php esc_html_e('Custom CSS', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $oc3ailab_custom_css = isset($chat_bot_options['custom_css']) ? $chat_bot_options['custom_css'] : ''; ?>
                                                    <textarea id="oc3ailab_chatbot_custom_css" 
                                                              name="oc3ailab_chatbot_custom_css"><?php echo esc_html(wp_strip_all_tags($oc3ailab_custom_css)); ?></textarea>
                                                    
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Enter custom CSS rules which will be applied to chatbot. You can use id of html elements pointed on above fields or other css selectors that are related with chatbot.', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                        </div>
                        <input type="hidden" name="oc3alfinishplug" value="dk(4ds4fd5">

                            
                            
                    </div>    
                    
                        </div> 

                    </div>    
                
                
            </form>
           
            <h3 class="oc3ailab_instruction" style="text-align: center; min-height: 30px;">
                <span  class="oc3ailab_selected_bot_info">
                    
                </span>
            </h3>            

        <div class="tablenav-pages">
            <?php
            if ($oc3ailab_display_pagination) {
                ?>
                <div class="tablenav top">
                    <div class="alignleft ">
                        <label><?php esc_html_e('Items per page', 'oc3-ai-lab'); ?>:</label>
                        <select name="bots_per_page" id="bots_per_page" onchange="oc3al_chatbot_list.changeRowPerPage(this);">
                            <option <?php echo $oc3ailab_chatbots_per_page == 10 ? 'selected="selected"' : ''; ?> value="10">10</option>
                            <option  <?php echo $oc3ailab_chatbots_per_page == 20 ? 'selected="selected"' : ''; ?>  value="20">20</option>
                            <option  <?php echo $oc3ailab_chatbots_per_page == 50 ? 'selected="selected"' : ''; ?>  value="50">50</option>
                            <option  <?php echo $oc3ailab_chatbots_per_page == 100 ? 'selected="selected"' : ''; ?>  value="100">100</option>
                        </select>
                        <input type="hidden" id="oc3ailab_page" name="oc3ailab_page" value="1"/>

                    </div>
                </div> 

                <div class="oc3ailab_pagination">
                    <?php
                    echo '<span class="oc3ailab_page_lbl" style=""> ' . esc_html__('Page', 'oc3-ai-lab') . ':</span>';

                    echo '<span aria-current="page" class="page-numbers2 current page-numbers2gpt" >' . esc_html($oc3ailab_current_page) . '</span>';
                    echo '<a class="oc3alprevious page-numbers2 page-numbers2gpt" href="#" onclick="oc3al_chatbot_list.prevRowPage(event);" style="display:none;" >&lt;&lt;</a>';
                    if ($oc3ailab_current_page * $oc3ailab_chatbots_per_page < $oc3ailab_total_chatbots) {
                        echo '<a class="oc3alnext page-numbers2 page-numbers2gpt" href="#" style="" onclick="oc3al_chatbot_list.nextRowPage(event);" >&gt;&gt;</a>';
                    }
                    echo '<span class="oc3ailab_total_rows oc3ailab_totals" style="padding-left:20px;"> ';
                    /* translators: placeholder mean total count of chatbot records */
                    printf(esc_html__( 'Total: %s items', 'oc3-ai-lab' ),esc_html($oc3ailab_total_chatbots));
                    echo '</span>   ';
                    echo '';
                    echo '';
                    ?>    
                </div>
                <div class="oc3ailab_load_container" style="position:relative;">
                    <div class="oc3ailab-custom-loader oc3ailab-instructions-loader" style="position:fixed;"></div>
                </div>
                <?php
            }
            ?>
            <p class="search-box">
                <span title="clear" id="oc3ailabclear" class="dashicons dashicons-no" onclick="oc3al_chatbot_list.clearSearch(event);"></span>
                <input type="search" id="oc3ailab_search_bots" name="oc3ailab_search" value="<?php echo esc_html($oc3ailab_search_string); ?>" onkeyup="oc3al_chatbot_list.searchRowKeyUp(event);" >
                <input type="submit" id="oc3ailab_search_submit" class="button" value="Search chatbots" onclick="oc3al_chatbot_list.loadRowsE(event);">
            </p>
        </div>                    
        <?php
        if (true) {
            ?>
            <div id="oc3ailab_container2" class="  ">

                <table id="oc3ailab_bots" class="wp-list-table widefat fixed striped pages">
                    <thead>

                    <th class="manage-column id_column" style="width: 5%;"><?php esc_html_e('ID', 'oc3-ai-lab'); ?></th>

                    <th class="manage-column"  style="width: 15%;"><?php esc_html_e('Hash', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column mvertical"  style="width: 10%;"><?php esc_html_e('Provider', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column mvertical"  style="width: 10%;"><?php esc_html_e('Model', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column " style="width: 30%; "><?php esc_html_e('Chatbot Name', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column mvertical"  style="width: 20%;"><?php esc_html_e('Position', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column"  style="width: 10%;"><?php esc_html_e('Actions', 'oc3-ai-lab'); ?></th>

                    </thead>
                    <tbody id="oc3ailab-bots-list">
                        <?php
                        $oc3ailab_js_bots = [];
                        $oc3ailab_current_row = 0;
                        foreach ($oc3ailab_chat_bots_rows as $oc3ailab_row) {

                            $oc3ailab_bot_options = $oc3ailab_row->bot_options;
                            //var_dump($oc3ailab_bot_options);
                            $oc3ailab_row->bot_options = $oc3ailab_bot_options;
                            if(is_object($oc3ailab_row->bot_options) && isset($oc3ailab_row->bot_options->custom_css)){
                                $oc3ailab_row->bot_options->custom_css = esc_html(wp_strip_all_tags($oc3ailab_row->bot_options->custom_css));
                            }else{
                                $oc3ailab_row->bot_options->custom_css = '';
                            }
                            $oc3ailab_js_bots[(int) $oc3ailab_row->id] = $oc3ailab_row;
                            //oc3ailab_disabled_text
                            $oc3ailab_disabled_text = '';
                            if ($oc3ailab_row->disabled) {
                                $oc3ailab_disabled_text = 'oc3ailab_disabled_text';
                            }
                            ?>
                            <tr class="<?php echo esc_attr($oc3ailab_disabled_text); ?>">
                                <td class="id_column">
                                    <?php
                                    $oc3ailab_displayed_id = (int) $oc3ailab_row->id;
                                    ?>

                                    <?php
                                    echo esc_html($oc3ailab_displayed_id);
                                    ?>

                                </td>
                                <?php ?> 
                                <td>
                                    <a href="<?php echo '#'; ?>" onclick="oc3al_chatbot_list.editBot(event,<?php echo (int) $oc3ailab_row->id; ?>,'')" id="oc3ailab_bot_href_<?php echo (int) $oc3ailab_row->id; ?>">
                                        <?php
                                        echo esc_html($oc3ailab_row->hash_code);//wp_kses($oc3ailab_row->hash_code, OC3AiLab_Utils::getInstructionAllowedTags());
                                        ?>
                                    </a>


                                </td>
                                <td class="mvertical">
                                    <span id="oc3ailab_provider_span_<?php echo (int) $oc3ailab_row->id; ?>">

                                        <?php
                                        $oc3ailab_bot_provider = 1;
                                        if(isset($oc3ailab_row->type_of_chatbot)){
                                            $oc3ailab_bot_provider = (int)$oc3ailab_row->type_of_chatbot;
                                            if($oc3ailab_bot_provider == 10000){
                                                echo esc_html($oc3ailab_providers[$oc3ailab_bot_options->botprovider]);
                                            }else{
                                                echo esc_html($oc3ailab_providers[$oc3ailab_bot_provider]);
                                            }
                                        }else{
                                            echo '';
                                        }
                                        ?>
                                    </span>              
                                </td>
                                <td class="mvertical">
                                    <span id="oc3ailab_model_span_<?php echo (int) $oc3ailab_row->id; ?>">

                                        <?php
                                        if($oc3ailab_bot_provider == 1){
                                            if(isset($oc3ailab_bot_options->model)){
                                                echo esc_html($oc3ailab_bot_options->model);
                                            }else{
                                                echo '';
                                            }
                                        }else{
                                            if(isset($oc3ailab_bot_options->model_xai)){
                                                echo esc_html($oc3ailab_bot_options->model_xai);
                                            }elseif($oc3ailab_bot_provider == 10000){
                                                echo esc_html($oc3ailab_bot_options->model_custom);
                                            }
                                        }
                                        ?>
                                    </span>              
                                </td>
                                <td class="mvertical">
                                    <span id="oc3ailab_chatbotname_span_<?php echo (int) $oc3ailab_row->id; ?>">
                                        <?php
                                        if (isset($oc3ailab_bot_options->chatbot_name)) {
                                            echo esc_html($oc3ailab_bot_options->chatbot_name);
                                        } else {
                                            echo esc_html__('Unknown', 'oc3-ai-lab');
                                        }
                                        ?>
                                    </span>  
                                </td>
                                <td class="oc3ailab_user">
                                    <span id="oc3ailab_position_span_<?php echo (int) $oc3ailab_row->id; ?>">
                                        <?php
                                        echo esc_html($oc3ailab_bot_options->position);
                                        ?>
                                    </span>
                                </td>


                                <td class="oc3ailab_flags_td">
                                    <?php
                                    if ($oc3ailab_row->disabled) {
                                        $oc3ailab_dashiconsclass = 'dashicons-insert';
                                    } else {
                                        $oc3ailab_dashiconsclass = 'dashicons-remove';
                                    }
                                    ?>
                                    <span title="edit" class="dashicons dashicons-edit"  onclick="oc3al_chatbot_list.editBot(event,<?php echo (int) $oc3ailab_row->id; ?>,'')" ></span>
                                    <span title="remove"  class="dashicons dashicons-trash" onclick="oc3al_chatbot_list.removeRow(event,'<?php echo esc_html($oc3ailab_row->id); ?>')"></span>

                                </td>


                            </tr>
                            <?php
                            $oc3ailab_current_row++;
                            if($oc3ailab_current_row >= $oc3ailab_chatbots_per_page){
                                break;
                            }
                        }
                        ?>

                    </tbody>
                </table>


                <?php
            }
            ?>            
            <?php
            if ($oc3ailab_display_pagination) {
                ?>                    
                <div class="oc3ailab_pagination">
                    <?php
                    echo '<span class="oc3ailab_page_lbl" style=""> ' . esc_html__('Page', 'oc3-ai-lab') . ':</span>';

                    echo '<span aria-current="page" class="page-numbers2 current page-numbers2gpt" >' . esc_attr($oc3ailab_current_page) . '</span>';
                    echo '<a class="oc3alprevious page-numbers2 page-numbers2gpt" href="#" onclick="oc3al_chatbot_list.prevRowPage(event);" style="display:none;" >&lt;&lt;</a>';
                    if ($oc3ailab_current_page * $oc3ailab_chatbots_per_page < $oc3ailab_total_chatbots) {
                        echo '<a class="oc3alnext page-numbers2 page-numbers2gpt" href="#" style="" onclick="oc3al_chatbot_list.nextRowPage(event);" >&gt;&gt;</a>';
                    }
                    echo '<span class="oc3ailab_total_rows oc3ailab_totals" style="padding-left:20px;"> '; 
                    /* translators: placeholder mean total count of chatbot records */
                    printf(esc_html__( 'Total: %s items', 'oc3-ai-lab' ),esc_html($oc3ailab_total_chatbots));
                    echo '</span>   ';
                    echo '';
                    echo '';
                    ?>   

                </div>
                <?php
            }
            ?>                    
        </div>

            
            
        </div>

    </div>
</div>

<script>
    let oc3al_chatbot_list = null;
    let oc3ailab_edited_chatbot_id = '';
    
    
    let oc3ailab_bots = <?php echo wp_json_encode($oc3ailab_js_bots,JSON_HEX_TAG); ?>;
    console.log(oc3ailab_bots);
    jQuery(document).ready(function () {
        oc3ailabRowsOptions['bot_Togglenonce'] = '<?php echo esc_html($oc3ailab_wp_toggle_nonce) ?>';
        oc3ailabRowsOptions['bot_EdidtedBot'] = 0;
        oc3ailabRowsOptions['ajax_Action'] = oc3alaajaxAction;
        oc3ailabRowsOptions['delete_RowsAction'] = 'oc3al_remove_chatbot';
        oc3ailabRowsOptions['row_DellogNonce'] = '<?php echo esc_html($oc3ailab_wp_del_nonce) ?>';
        oc3ailabRowsOptions['message_LogConfirmDelete'] = '<?php echo esc_html__('Do you want to delete bot with ID', 'oc3-ai-lab'); ?>';
        oc3ailabRowsOptions['table_Row_Href_Prefix'] = 'oc3ailab_bot_href_';
        oc3ailabRowsOptions['row_Loadnonce'] = '<?php echo esc_html($oc3ailab_load_nonce) ?>';
        oc3ailabRowsOptions['message_Update_Success'] = '<?php echo esc_html__('Bot updated successfully', 'oc3-ai-lab'); ?>';
        oc3ailabRowsOptions['message_New_Success'] = '<?php echo esc_html__('Bot created successfully', 'oc3-ai-lab'); ?>';
        oc3ailabRowsOptions['load_RowsAction'] = 'oc3al_load_chatbots';
        oc3ailabRowsOptions['rows_PerPageId'] = '#bots_per_page';
        oc3ailabRowsOptions['row_PageId'] = '#oc3ailab_page';
        oc3ailabRowsOptions['table_ElementId'] = '#oc3ailab_bots';
        oc3ailabRowsOptions['search_InputId'] = '#oc3ailab_search_bots';
        oc3ailabRowsOptions['table_Container'] = '#oc3ailab_container2';
        oc3ailabRowsOptions['page_Numbers'] = '.page-numbers2gpt';
        oc3ailabRowsOptions['row_items'] = oc3ailab_bots;
        oc3ailabRowsOptions['app_suffix'] = '';
        oc3ailabRowsOptions['total_Rows'] = '.oc3ailab_totals';
        
        oc3al_chatbot_list = new Oc3ailabChatGptManager(oc3ailabRowsOptions);
        oc3al_chatbot_list.turnProvider('oc3ailab_chatbot_chat_provider', '');
        
        console.log(oc3ailab_default_chatbot_options);
        });
</script>

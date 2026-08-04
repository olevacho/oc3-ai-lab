<?php
if ( ! defined( 'ABSPATH' ) ) exit;
if(true){
$chatbot_hash_default = isset($default_chat_bot->hash_code)  && strlen($default_chat_bot->hash_code) > 0 ? $default_chat_bot->hash_code : 'default';//hash_code;    
$wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'chatbot_config_nonce');
$icon_positions = OC3AiLab_ChatBotUtils::getIconPositionOptions();
$chatbot_positions = OC3AiLab_ChatBotUtils::getPositionOptions();
$metrics = OC3AiLab_ChatBotUtils::getMetrics();
//var_dump($chat_bot_options);

$oc3ailab_max_tokens = (int) get_option(OC3AILAB_PREFIX_LOW . 'max_tokens', 1024);
$count_of_instructions = (int) get_option(OC3AILAB_PREFIX_LOW . 'count_of_instructions', 10);
$oc3ailab_models = OC3AiLab_ChatBotUtils::getModels();


?>
<div id="oc3ailab-tabs-1" class="oc3ailab_tab_panel" data-oc3ailab="1">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <?php
            //var_dump($default_chat_bot);
            $need_key_enter = true;
            $api_key = get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', '');
            if(strlen($api_key) > 0){
                $need_key_enter = false;
            }
if(true){
?>
            <form action="" method="post" id="oc3ailab_chatbot_gen_form">    
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>chatbot_config_nonce" value="<?php echo esc_html($wp_nonce); ?>"/>
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>chatbot_hash" value="<?php echo esc_html($chatbot_hash_default); ?>"/>
                <input type="hidden" name="action" value="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>store_chatbot_general_tab"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" 
                                       name="oc3ailab_submit" 
                                       id="oc3ailab_submit" class="button button-primary button-large" 
                                       onclick="oc3ailabSaveChatbotGeneral(event);" >

                            </div>

                            <div class="oc3ailab-custom-loader oc3ailab-general-loader" style="display: none;"></div>
                        </div>
                    </div>
                </div>
                <?php
                if($need_key_enter){
                
                ?>
                <h1 style="color:red;text-align: center;"><?php echo esc_html__('You need to enter Open I API Key before configurations start working', 'oc3-ai-lab'); ?>. <?php echo esc_html__('Please open', 'oc3-ai-lab'); ?>  <a href="<?php echo esc_url(admin_url()) . 'admin.php?page=oc3ailab_settings'; ?>"><?php echo esc_html__('this page', 'oc3-ai-lab'); ?></a> <?php esc_html__('and enter Open AI key', 'oc3-ai-lab'); ?>.</h1>
                <?php
                }
                
                ?>
                
                <h3 class="oc3ailab_instruction" style="text-align: center;">
                                                    <?php echo esc_html__('These options are used for default chatbot', 'oc3-ai-lab'); ?>  <?php echo esc_html__('which will be used for creating new chatbots. Go to Chatbots or Assistants tab to create new.', 'oc3-ai-lab'); ?> 
                </h3>
                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Appearance', 'oc3-ai-lab'); ?></h3>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_position"><?php esc_html_e('ChatBot Position', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <select id="oc3ailab_chatbot_config_position" name="oc3ailab_chatbot_config_position">
                                            <?php
                                            $position = isset($chat_bot_options['position'])?esc_html($chat_bot_options['position']):'right';
                                            foreach($chatbot_positions as $idx => $posit){
                                                if($position == $idx){
                                                    $oc3ailab_sel_opt = 'selected';
                                                }else{
                                                    $oc3ailab_sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($idx); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($posit); ?> </option>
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
                                        <label for="oc3ailab_chatbot_config_icon_position"><?php esc_html_e('Icon Position', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <select id="oc3ailab_chatbot_config_icon_position" name="oc3ailab_chatbot_config_icon_position">
                                            <?php
                                            $iposition = isset($chat_bot_options['icon_position'])?esc_html($chat_bot_options['icon_position']):'bottom-right';
                                            
                                            foreach($icon_positions as $idx => $pos){
                                                if($iposition == $idx){
                                                    $oc3ailab_sel_opt = 'selected';
                                                }else{
                                                    $oc3ailab_sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($idx); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($pos); ?> </option>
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
                                        <label for="oc3ailab_chatbot_config_chat_icon_size">
                                            <?php esc_html_e('Chat icon size', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $icon_size = isset($chat_bot_options['chat_icon_size'])?(int)$chat_bot_options['chat_icon_size']:70; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_chat_icon_size"  
                                                   id="oc3ailab_chatbot_config_chat_icon_size" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   placeholder="<?php esc_html_e('Enter number pixels or percent', 'oc3-ai-lab'); ?>"
                                                   value="<?php echo (int)$icon_size; ?>">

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
                                        <label for="oc3ailab_chatbot_config_chat_width">
                                            <?php esc_html_e('Bot window width', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $chat_width = isset($chat_bot_options['chat_width'])?(int)$chat_bot_options['chat_width']:25; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  
                                                   name="oc3ailab_chatbot_config_chat_width"  
                                                   id="oc3ailab_chatbot_config_chat_width" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   placeholder="<?php  ?>" value="<?php echo (int)$chat_width; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select width of Chatbot window.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $chat_width_metrics = isset($chat_bot_options['chat_width_metrics'])?$chat_bot_options['chat_width_metrics']:'%'; ?>
                                        
                                            <select id="oc3ailab_chatbot_config_width_metrics" name="oc3ailab_chatbot_config_width_metrics">
                                                <?php

                                                foreach($metrics as $idx => $met_val){

                                                    if($chat_width_metrics == $met_val){
                                                        $oc3ailab_sel_opt = 'selected';
                                                    }else{
                                                        $oc3ailab_sel_opt = '';
                                                    }
                                                    ?>
                                                    <option value="<?php echo esc_html($met_val); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($met_val); ?> </option>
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
                                            <label for="oc3ailab_chatbot_config_chat_height"><?php esc_html_e('Chat Height', 'oc3-ai-lab'); ?>:</label>
                                        </div>
                                        <div class="oc3ailab_row_content oc3ailab_pr">
                                            <div style="position: relative;">
                                                <?php $chat_height = isset($chat_bot_options['chat_height']) ? (int) $chat_bot_options['chat_height'] : 55; ?>
                                                <input class="oc3ailab_input oc3ailab_20pc" name="oc3ailab_chatbot_config_chat_height" 
                                                       id="oc3ailab_chatbot_config_chat_height" type="number" 
                                                       step="1" maxlength="4" autocomplete="off"  
                                                       placeholder="<?php ?>" value="<?php echo (int) $chat_height; ?>">
                                            </div>
                                            <p class="oc3ailab_input_description">
                                                <span style="display: inline;">
                                                    <?php esc_html_e('Select height of Chatbot window.', 'oc3-ai-lab'); ?>
                                                </span>
                                            </p>
                                        </div>
                                        
                                        <div class="oc3ailab_row_content oc3ailab_pr">
                                            <div style="position: relative;">
                                                <?php $chat_height_metrics = isset($chat_bot_options['chat_height_metrics']) ? $chat_bot_options['chat_height_metrics'] : '%'; ?>
                                                
                                                <select id="oc3ailab_chatbot_config_height_metrics" name="oc3ailab_chatbot_config_height_metrics">
                                                    <?php

                                                    foreach($metrics as $idx => $met_val){

                                                        if($chat_height_metrics == $met_val){
                                                            $oc3ailab_sel_opt = 'selected';
                                                        }else{
                                                            $oc3ailab_sel_opt = '';
                                                        }
                                                        ?>
                                                        <option value="<?php echo esc_html($met_val); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($met_val); ?> </option>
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
                                        <label for="oc3ailab_chatbot_config_chatbot_picture_url"><?php esc_html_e('Url of chatbot picture', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $chatbot_picture_url = isset($chat_bot_options['chatbot_picture_url']) ? $chat_bot_options['chatbot_picture_url'] : ''; ?>
                                            <input type="text" id="oc3ailab_chatbot_config_chatbot_picture_url" 
                                                   name="oc3ailab_chatbot_config_chatbot_picture_url" 
                                                   
                                                   value="<?php echo esc_html($chatbot_picture_url); ?>" />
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
                                        <label for="oc3ailab_chatbot_config_send_button_text"><?php esc_html_e('Send button text', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $send_button_text = isset($chat_bot_options['send_button_text']) ? $chat_bot_options['send_button_text'] : esc_html__('Send','oc3-ai-lab'); ?>
                                            <input type="text" id="oc3ailab_chatbot_config_send_button_text" 
                                                   name="oc3ailab_chatbot_config_send_button_text" 
                                                   
                                                   value="<?php echo esc_html($send_button_text); ?>" />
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
                                        <label for="oc3ailab_chatbot_config_clear_button_text"><?php esc_html_e('Clear button text', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $clear_button_text = isset($chat_bot_options['clear_button_text']) ? $chat_bot_options['clear_button_text'] : esc_html__('Clear','oc3-ai-lab'); ?>
                                            <input type="text" id="oc3ailab_chatbot_config_clear_button_text" 
                                                   name="oc3ailab_chatbot_config_clear_button_text" 
                                                   
                                                   value="<?php echo esc_html($clear_button_text); ?>" />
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
                                        <label for="oc3ailab_chatbot_config_message_placeholder"><?php esc_html_e('Message Placeholder', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position: relative;">
                                            <?php $message_placeholder = isset($chat_bot_options['message_placeholder']) ? $chat_bot_options['message_placeholder'] : 'Ctrl+Enter to send request'; ?>
                                            <input type="text" id="oc3ailab_chatbot_config_message_placeholder" 
                                                   name="oc3ailab_chatbot_config_message_placeholder" 
                                                   
                                                   value="<?php echo esc_html($message_placeholder); ?>" />
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Placeholder text for the message input field.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php
                                if(true){
                                ?>
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_config_chatbot_name"><?php esc_html_e('Chatbot Name', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $chatbot_name = isset($chat_bot_options['chatbot_name']) ? $chat_bot_options['chatbot_name'] : 'GPT Assistant'; ?>
                                                    <input type="text" id="oc3ailab_chatbot_config_chatbot_name" 
                                                           name="oc3ailab_chatbot_config_chatbot_name" 
                                                           value="<?php echo esc_html($chatbot_name); ?>" />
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
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_config_compliance_text"><?php esc_html_e('Compliance Text', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php 
                                                            $allowed = array(
                                                                'a' => array(
                                                                    'href' => array(),
                                                                    'title' => array(),
                                                                    'target' => array(),
                                                                    'style' => array()   
                                                                )
                                                            );
                                                            $compliance_text = isset($chat_bot_options['compliance_text']) ? wp_kses($chat_bot_options['compliance_text'], $allowed): '';
                                                            ?>
                                                    <input type="text" id="oc3ailab_chatbot_config_compliance_text" 
                                                           name="oc3ailab_chatbot_config_compliance_text" 
                                                           value="<?php echo esc_html($compliance_text); ?>" />
                                                </div>
                                                <p class="oc3ailab_input_description">
                                                    <span style="display: inline;">
                                                        <?php esc_html_e('Compliance text for the chatbot. Text will not be displayed if you leave this field blank. Links with <a  html tags are allowed. For example <a href="http:example.com" target="blank" style="color:red;">link</a>', 'oc3-ai-lab'); ?>
                                                    </span>
                                                </p>
                                            </div>
                                </div>
                                
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_access_for_guests">
                                            <?php esc_html_e('Use Markdown', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $mchecked = '';
                                            $use_markdown =  (int) get_option(OC3AILAB_PREFIX_LOW . 'use_markdown', 0);
                                            $use_markdown_vals = [0=>'No Markdown',1=>'Minimal Markdown',2=>'Extended Markdown'];
                                            ?>
                                            
                                            <select id="oc3ailab_chatbot_use_markdown" name="oc3ailab_chatbot_use_markdown">
                                                        <?php
                                                        foreach($use_markdown_vals as $midx=>$mval){
                                                            if ($midx == $use_markdown) {
                                                                $oc3ailab_sel_opt = 'selected';
                                                            } else {
                                                                $oc3ailab_sel_opt = '';
                                                            }
                                                            ?>
                                                <option value="<?php echo esc_html($midx); ?>" <?php echo esc_html($oc3ailab_sel_opt); ?>><?php echo esc_html($mval); ?></option>
                                                <?php
                                                        }
                                                        ?>
                                                    </select>

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Minimal markdown formatting of text supports only: bold, italic and urls. Extended Markdown supports more elements like headings, tables etc.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_access_for_guests">
                                            <?php esc_html_e('Use Enter to send messages', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_schecked = '';
                                            $use_entersend =  (int) get_option(OC3AILAB_PREFIX_LOW . 'use_entersend', 0);
                                            if ($use_entersend == 1) {
                                                    $oc3ailab_schecked = ' checked ';
                                                }
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_chatbot_use_entersend" 
                                                   name="oc3ailab_chatbot_use_entersend" 
                                                       <?php echo esc_html($oc3ailab_schecked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('When checked then pressing Enter key will cause sending messages to chat API and Shift+Enter inserts newline in the textarea. If this checkbox is unchecked then Ctrl + Enter - causes sending messages.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                    

                                    
                                </div>
                                
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_chat_persistent">
                                            <?php esc_html_e('Use chat persistence', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>

                                    
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_schecked = '';
                                            $oc3ailab_chat_persistent = (int) get_option( 'oc3ailab_chat_persistent', 0 );

                                            if ($oc3ailab_chat_persistent == 1) {
                                                    $oc3ailab_schecked = ' checked ';
                                                }
                                                

                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_chatbot_chat_persistent" 
                                                   name="oc3ailab_chatbot_chat_persistent" 
                                                       <?php echo esc_html($oc3ailab_schecked); ?>  >

                                        </div>
                                        
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('When enabled, the chatbot keeps the user’s session as they navigate between pages. For example, a visitor can start a conversation, browse other pages, return to the first page, and continue the same conversation.', 'oc3-ai-lab'); ?>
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
                                    <h3><?php esc_html_e('Default Chatbot behavior', 'oc3-ai-lab'); ?></h3>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_access_for_guests">
                                            <?php esc_html_e('Access for guests', 'oc3-ai-lab'); ?>:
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
                                            
                                            <input type="checkbox" id="oc3ailab_chatbot_access_for_guests" 
                                                   name="oc3ailab_chatbot_access_for_guests" 
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            
                                            
                                        </p>
                                    </div>
                                </div>
                                
                                
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_config_context"><?php esc_html_e('Context', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $oc3ailab_context = isset($chat_bot_options['context']) ? $chat_bot_options['context'] : ''; ?>
                                                    <textarea id="oc3ailab_chatbot_config_context" 
                                                              name="oc3ailab_chatbot_config_context"><?php echo esc_html($oc3ailab_context); ?></textarea>
                                                    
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
                                        <label for="oc3ailab_chatbot_config_greeting_message"><?php esc_html_e('Greeting message', 'oc3-ai-lab'); ?>:</label>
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
                                           <input type="checkbox" id="oc3ailab_chatbot_config_greeting_message" 
                                                  name="oc3ailab_chatbot_config_greeting_message" 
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
                                        <label for="oc3ailab_chatbot_config_greeting_message_text">
                                            <?php esc_html_e('Greetin message text', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_greeting_message_text = isset($chat_bot_options['greeting_message_text'])?$chat_bot_options['greeting_message_text']:''; 
                                              ?>
                                           <input type="text" name="oc3ailab_chatbot_config_greeting_message_text" 
                                                  id="oc3ailab_chatbot_config_greeting_message_text" 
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
                                                <label for="oc3ailab_chatbot_config_language"><?php esc_html_e('Language', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position: relative;">
                                                    <?php $oc3ailab_language = isset($chat_bot_options['language']) ? $chat_bot_options['language'] : 'english'; ?>
                                                    <input type="text" id="oc3ailab_chatbot_config_language" 
                                                           name="oc3ailab_chatbot_config_language" 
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
                                                <label for="oc3ailab_chatbot_config_chat_model"><?php esc_html_e('Model', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                    <select id="oc3ailab_chatbot_config_chat_model" name="oc3ailab_chatbot_config_chat_model">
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
                                                    <span style="display: inline;"><?php esc_html_e('Select model', 'oc3-ai-lab'); ?></span>
                                                </p>
                                            </div>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_chat_temperature">
                                            <?php esc_html_e('Temperature', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chat_temperature = isset($chat_bot_options['chat_temperature'])?$chat_bot_options['chat_temperature']:0.8; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_chat_temperature"  
                                                   id="oc3ailab_chatbot_config_chat_temperature" type="number" 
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
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_chat_top_p">
                                            <?php esc_html_e('Top P', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_chat_top_p = isset($chat_bot_options['chat_top_p'])?$chat_bot_options['chat_top_p']:1; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_chat_top_p"  
                                                   id="oc3ailab_chatbot_config_chat_top_p" type="number" 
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
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_max_tokens">
                                            <?php esc_html_e('Maximum tokens', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_max_tokens = isset($chat_bot_options['max_tokens'])?$chat_bot_options['max_tokens']:2048; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_max_tokens"  
                                                   id="oc3ailab_chatbot_config_max_tokens" type="number" 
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
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_frequency_penalty">
                                            <?php esc_html_e('Frequency penalty', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $frequency_penalty = isset($chat_bot_options['frequency_penalty'])?$chat_bot_options['frequency_penalty']:0; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_frequency_penalty"  
                                                   id="oc3ailab_chatbot_config_frequency_penalty" type="number" 
                                                   step="0.01" min="-2" max="2" maxlength="4" autocomplete="off"  
                                                   value="<?php echo esc_html($frequency_penalty); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Encourages the chatbot to generate text with a more diverse vocabulary. A higher frequency penalty value will reduce the likelihood of the chatbot repeating words that have already been used in the generated text. Number between -2.0 and 2.0.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_config_presence_penalty">
                                            <?php esc_html_e('Presence penalty', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_presence_penalty = isset($chat_bot_options['presence_penalty'])?$chat_bot_options['presence_penalty']:0; ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_chatbot_config_presence_penalty"  
                                                   id="oc3ailab_chatbot_config_presence_penalty" type="number" 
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
                                if(true){
                                ?>
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Assistant Defaults', 'oc3-ai-lab'); ?></h3>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_open_stream">
                                            <?php esc_html_e('Stream', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_checked = '';
                                            $oc3ailab_open_stream = isset($chat_bot_options['open_stream'])?(int)$chat_bot_options['open_stream']:0; 
                                            if ($oc3ailab_open_stream == 1) {
                                                    $oc3ailab_checked = ' checked ';
                                                }
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_chatbot_open_stream" 
                                                   name="oc3ailab_chatbot_open_stream" 
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('This is native way of communication with Assistant API. https://platform.openai.com/docs/api-reference/streaming Selecting of it sometimes helps when you have issues with default behavior of Assistants added to this plugin. Please do not confuse this  with streaming behavior of chatbot when it displays answer step by step on screen! Checking of it makes sense when you have issues with conversation between your visitors and Assistants. Consider it as just alternative funtion. ', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Common Defaults', 'oc3-ai-lab'); ?></h3>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_use_usage">
                                            <?php esc_html_e('Log Usage', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_checked = '';
                                            $oc3ailab_usage_used = get_option('oc3ailab_use_usage', 0); 
                                            if ($oc3ailab_usage_used == 1) {
                                                    $oc3ailab_checked = ' checked ';
                                                }
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_chatbot_use_usage" 
                                                   name="oc3ailab_chatbot_use_usage" 
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Check this if you want to collect statistic of tokens usage by chatbots', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_exclude_chatid_onshortcode">
                                            <?php esc_html_e('Exclude caching of chat', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_checked = '';
                                            $oc3ailab_exclude_chatid_onshortcode = get_option('oc3ailab_exclude_chatid_onshortcode', 0); 
                                            if ($oc3ailab_exclude_chatid_onshortcode == 1) {
                                                    $oc3ailab_checked = ' checked ';
                                                }
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_exclude_chatid_onshortcode" 
                                                   name="oc3ailab_exclude_chatid_onshortcode" 
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Check this to exclude possible caching chats', 'oc3-ai-lab'); ?>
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
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_open_stream2">
                                            <?php esc_html_e('Stream2', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_checked = '';
                                            $oc3ailab_open_stream2 = isset($chat_bot_options['open_stream2'])?(int)$chat_bot_options['open_stream2']:0; 
                                            if ($oc3ailab_open_stream2 == 1) {
                                                    $oc3ailab_checked = ' checked ';
                                                }
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_chatbot_open_stream2" 
                                                   name="oc3ailab_chatbot_open_stream2" 
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('If checked, it overrides the Stream option above.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <?php
                                }
                                ?>
                            </div>
                        </div> 
                    </div>

                </div>
<?php
}
?>
            </form>
        </div>

    </div>
</div>

<script>
    let oc3ailab_message_config_general_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_general_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';

</script>
<?php
}
if(false){
?>

<div id="oc3ailab-tabs-1" class="oc3ailab_tab_panel" data-oc3ailab="1">
<h2>Tab 1</h2>
</div>

<?php
}
?>

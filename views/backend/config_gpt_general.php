<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'config_nonce');
$menu_page = OC3AILAB_PREFIX_LOW . 'settings';

$response_timeout = (int) get_option(OC3AILAB_PREFIX_LOW . 'response_timeout', 120);
$max_tokens = (int) get_option(OC3AILAB_PREFIX_LOW . 'max_tokens', 1024);
$models = [];
$extra_left_blocks = apply_filters('oc3ailab_extra_config_left_blocks', []);
$extra_right_blocks = apply_filters('oc3ailab_extra_config_right_blocks', []);
?>
<div id="oc3ailab-tabs-1" class="oc3ailab_tab_panel" data-oc3ailab="1">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <form action="" method="post" id="oc3ailab_gen_form">    
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>config_nonce" value="<?php echo esc_html($wp_nonce); ?>"/>
                <input type="hidden" name="action" value="oc3al_store_general_tab"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" name="oc3ailab_submit" id="oc3ailab_submit" class="button button-primary button-large" onclick="oc3ailabSaveGeneral(event);" >

                            </div>

                            <div class="oc3ailab-custom-loader oc3ailab-general-loader" style="display: none;"></div>
                        </div>
                    </div>
                </div>

                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('ChatGPT general', 'oc3-ai-lab'); ?></h3>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_open_ai_gpt_key"><?php esc_html_e('Open AI Key', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <input type="text"  name="oc3ailab_open_ai_gpt_key"   id="oc3ailab_open_ai_gpt_key"  value="<?php echo esc_html($oc3ailab_open_ai_gpt_key); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('You can get your API Keys in your', 'oc3-ai-lab'); ?> <a href="https://beta.openai.com/account/api-keys" target="_blank"><?php esc_html_e('OpenAI Account', 'oc3-ai-lab'); ?></a>.
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_response_timeout">
                                            <?php esc_html_e('Response Timeout (sec)', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_response_timeout"  id="oc3ailab_response_timeout" type="number" 
                                                   step="1"  max="200" maxlength="3" autocomplete="off"  
                                                   placeholder="<?php esc_html_e('Response Timeout', 'oc3-ai-lab'); ?>" value="<?php echo (int)$response_timeout; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Make this value higher for bad internet connection.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc3ailab_block_content">
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_chatbot_use_entersend"><?php esc_html_e('Use Enter to send messages', 'oc3-ai-lab'); ?></label>
                                    </div>
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <input type="checkbox" id="oc3ailab_chatbot_use_entersend"
                                               name="oc3ailab_chatbot_use_entersend" value="on"
                                               <?php checked((int) get_option(OC3AILAB_PREFIX_LOW . 'use_entersend', 1), 1); ?>>
                                        <p class="oc3ailab_input_description">
                                            <?php esc_html_e('When enabled, Enter sends the message and Shift+Enter inserts a new line. When disabled, Ctrl+Enter sends the message.', 'oc3-ai-lab'); ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_response_timeout">
                                            <?php esc_html_e('Default request text length (tokens)', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_max_tokens"  id="oc3ailab_max_tokens" type="number" 
                                                   step="1" maxlength="4" autocomplete="off"  
                                                   placeholder="<?php esc_html_e('Max tokens', 'oc3-ai-lab'); ?>" value="<?php echo esc_html($max_tokens); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Make this value higher for larger text.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>




                            </div>
                        </div>   
                       <?php if (current_user_can('manage_options')) {

                           $oc3ailab_user_roles = OC3AiLab_Utils::getInstructionRoles();
                           
                           ?> 

                <?php
                 
                        
                        ?>      
                        
                 <?php
                    foreach($extra_left_blocks as $lblock){
                    ?>
                    <div class="oc3ailab_block " id="<?php echo esc_html($lblock['id']) ?>">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php echo esc_html($lblock['title']); ?></h3>
                                </div>
                                
                                    <?php
                                    if (is_callable($lblock['callback'])) {
                                        call_user_func($lblock['callback']);
                                    }else{
                                        if(file_exists($lblock['callback'])){
                                            include_once $lblock['callback'];
                                        }
                                    }
                                    ?>
                                
                            </div>
                        </div>
                    <?php
                    }
                        
                        ?>       
                        
                        
                <?php }  ?>        
                    </div>
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                    <div style="position:relative;">
                        <div class="oc3ailab_block_header">
                            <h3><?php esc_html_e('User roles', 'oc3-ai-lab'); ?>:</h3>
                        </div>

                        <div class="oc3ailab_block_content" >

                            <div  class="oc3ailab_row_content ">
                                <div  class="oc3ailab_block_header">
                                    <h4><?php esc_html_e('Select minimal user roles you want to allow access to different functions of plugin.', 'oc3-ai-lab'); ?></h4>
                                </div> 
                                

                            </div>
                        </div>
                        <div class="oc3ailab_block_content" >
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <select id="oc3ailab_config_delete_instructions" name="oc3ailab_config_delete_instructions">
                                            <?php
                                            $oc3ailab_config_delete_instructions = get_option(OC3AILAB_PREFIX_LOW . 'config_delete_instructions', 'administrator');

                                            foreach($oc3ailab_user_roles as $u_role){
                                                if($oc3ailab_config_delete_instructions == $u_role){
                                                    $sel_opt = 'selected';
                                                }else{
                                                    $sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($u_role); ?>" <?php echo esc_html($sel_opt);  ?>> <?php echo esc_html($u_role); ?> </option>
                                                <?php
                                            }
                                            ?>
                                            </select>

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select lowest user role which will be available to delete instructions and full access to configure chatbots. For example if you select author then such roles as administrator and editor will have access to delete instructions.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                        </div>
                        <div class="oc3ailab_block_content" >
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <select id="oc3ailab_config_edit_instructions" name="oc3ailab_config_edit_instructions">
                                            <?php
                                            $oc3ailab_config_edit_instructions = get_option(OC3AILAB_PREFIX_LOW . 'config_edit_instructions', 'editor');

                                            foreach($oc3ailab_user_roles as $u_role){
                                                if($oc3ailab_config_edit_instructions == $u_role){
                                                    $sel_opt = 'selected';
                                                }else{
                                                    $sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($u_role); ?>" <?php echo esc_html($sel_opt);  ?>> <?php echo esc_html($u_role); ?> </option>
                                                <?php
                                            }
                                            ?>
                                            </select>

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select lowest user role which has access to plugin configurations. For example if you select author then such roles as administrator and editor will have access to plugin configurations.', 'oc3-ai-lab'); ?>
                                            </span>
                                            <span style="display: inline;" class="oc3ailab_instruction">
                                                <?php esc_html_e('This role is the lowest one that allows access to Image generation and configure chatbot functions!!!', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                        </div>
                        <div class="oc3ailab_block_content" >
                            <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <select id="oc3ailab_config_meta_instructions" name="oc3ailab_config_meta_instructions">
                                            <?php
                                            $oc3ailab_config_meta_instructions = get_option(OC3AILAB_PREFIX_LOW . 'config_meta_instructions', 'editor');
                                            foreach($oc3ailab_user_roles as $u_role){
                                                if($oc3ailab_config_meta_instructions == $u_role){
                                                    $sel_opt = 'selected';
                                                }else{
                                                    $sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($u_role); ?>" <?php echo esc_html($sel_opt);  ?>> <?php echo esc_html($u_role); ?> </option>
                                                <?php
                                            }
                                            ?>
                                            </select>

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select lowest user role which has access to plugin metabox. For example if you select author then such roles as administrator and editor will have access to plugin metabox.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                            
                            
                            </div>
                    </div>
                </div> 
                    </div>
                    
                        

                    
                </div>

            </form>
        </div>

    </div>
</div>

<script>
    let oc3ailab_message_config_general_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_general_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';

</script>

<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$oc3ailab_wp_nonce_anthropic = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'configanthropic_nonce');
$oc3ailab_anthropic_key = get_option('oc3ailab_anthropic_key', '');
$oc3ailab_anthropicmodels = [];
?>
<div id="oc3ailab-tabs-4" class="oc3ailab_tab_panel" data-oc3ailab="4">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <form action="" method="post" id="oc3ailab_anthropic_form">    
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>configanthropic_nonce" value="<?php echo esc_html($oc3ailab_wp_nonce_anthropic); ?>"/>
                <input type="hidden" name="action" value="oc3al_store_anthropic_tab"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" name="oc3ailab_submitanthropic" id="oc3ailab_submitanthropic" class="button button-primary button-large" onclick="oc3al_anthropic_cnf.saveAnthropicSettings(event);" >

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
                                   
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_anthropic_key"><?php esc_html_e('Anthropic Key', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <input type="password" style="width:100%;" name="oc3ailab_anthropic_key"   id="oc3ailab_anthropic_key"  value="<?php echo esc_html($oc3ailab_anthropic_key); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('You can get your API Keys in your', 'oc3-ai-lab'); ?> <a href="https://console.anthropic.com/settings/keys" target="_blank"><?php esc_html_e('Anthropic Account', 'oc3-ai-lab'); ?></a>.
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
    let oc3ailab_message_config_anthropic_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_anthropic_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';
    let oc3al_anthropic_cnf = null;
    jQuery(document).ready(function () {
         oc3al_anthropic_cnf = new Oc3ailabAnthropicConfigManager();
         oc3al_anthropic_cnf.ajaxAction =  oc3alaajaxAction;
    });
</script>

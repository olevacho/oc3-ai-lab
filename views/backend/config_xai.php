<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$wp_nonce_xai = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'configxai_nonce');

$xaimodels = [];
?>
<div id="oc3ailab-tabs-4" class="oc3ailab_tab_panel" data-oc3ailab="4">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <form action="" method="post" id="oc3ailab_xai_form">    
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>configxai_nonce" value="<?php echo esc_html($wp_nonce_xai); ?>"/>
                <input type="hidden" name="action" value="oc3al_store_xai_tab"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" name="oc3ailab_submitxai" id="oc3ailab_submitxai" class="button button-primary button-large" onclick="oc3ailabSaveXaiSettings(event);" >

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
                                        <label for="oc3ailab_xai_key"><?php esc_html_e('xAI Key', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <input type="password" style="width:100%;" name="oc3ailab_xai_key"   id="oc3ailab_xai_key"  value="<?php echo esc_html($oc3ailab_xai_key); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('You can get your API Keys in your', 'oc3-ai-lab'); ?> <a href="https://console.x.ai/team/default/api-keys" target="_blank"><?php esc_html_e('xAI Account', 'oc3-ai-lab'); ?></a>.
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
    let oc3ailab_message_config_xai_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_xai_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';

</script>

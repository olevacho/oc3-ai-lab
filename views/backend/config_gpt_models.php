<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$models_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'models_nonce');
$models = unserialize(get_option('oc3ailab_chatgpt_models', ''));
$expert_models = unserialize(get_option('oc3ailab_chatgpt_expert_models', ''));
$cnt_em = is_array($expert_models) ? count($expert_models) : 0;
$cnt_m = is_array($models) ? count($models) : 0;
if (!is_array($expert_models) || $cnt_em < $cnt_m) {
    update_option('oc3ailab_chatgpt_expert_models', serialize($models));
    $expert_models = unserialize(get_option('oc3ailab_chatgpt_expert_models', ''));
}
?>
<div id="oc3ailab-tabs-2" class="oc3ailab_tab_panel" data-oc3ailab="2">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <form action="" method="post" id="oc3ailab_models_form">  
                <input type="hidden" name="action" value="oc3al_store_models_tab"/>
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>models_nonce" value="<?php echo esc_html($models_nonce); ?>"/>
                <div class="oc3ailab_block_content" >

                    <div  class="oc3ailab_row_content oc3ailab_pr">
                        <div  style="position:relative;">
                        </div>
                        <div class="oc3ailab_bloader">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" name="oc3ailab_submit_models" id="oc3ailab_submit_models" class="button button-primary button-large" onclick="oc3ailabSaveModels(event);" >

                                <button 
                                    name="oc3ailab_refresh_models" 
                                    id="oc3ailab_refresh_models" class="button button-primary button-large" onclick="oc3ailabGetModels(event);" >
                                        <?php echo esc_html__('Refresh from OpenAI', 'oc3-ai-lab') ?>
                                </button>
                            </div>

                            <div class="oc3ailab-custom-loader oc3ailab-models-loader"></div>
                        </div>
                    </div>
                </div>  


                <div class="oc3ailab_block ">
                    <div style="position:relative;">
                        <div class="oc3ailab_block_header">
                            <h3><?php esc_html_e('Models', 'oc3-ai-lab'); ?>:</h3>
                        </div>

                        <div class="oc3ailab_block_content" >

                            <div  class="oc3ailab_row_content ">
                                <div  class="oc3ailab_block_header">
                                    <h4><?php esc_html_e('Select models which you want to be in models selection box in AI assistant. Models marked by * - are not type of text. Check edit to show model in correct tab of meta box or expert on expert tab.', 'oc3-ai-lab'); ?></h4>
                                </div> 
                                <div class="oc3ailab_data_column_container oc3ailab_pl20" id="oc3ailab_models_container">
                                    <?php
                                    foreach ($models as $mdl => $mdlstatus) {
                                        $striped_mdl = wp_kses($mdl, []);
                                        $checked = '';
                                        if ($mdlstatus == 1 || $mdlstatus == 3) {
                                            $checked = ' checked ';
                                        }
                                        $echo_lbl = $striped_mdl;
                                        if ($mdlstatus < 2) {
                                            $echo_lbl = $striped_mdl . ' *';
                                        }
                                        if ($cnt_em) {
                                            $mdlstatus2 = $expert_models[$striped_mdl];
                                            $checked2 = '';
                                            if ($mdlstatus2 == 1 || $mdlstatus2 == 3) {
                                                $checked2 = ' checked ';
                                            }
                                            $echo_lbl2 = '';
                                            if ($mdlstatus2 < 2) {
                                                $echo_lbl2 = ' *';
                                            }
                                        }
                                        ?>
                                        <div class="oc3ailab_c_opt">
                                            <label><?php echo esc_html($echo_lbl); ?></label>
                                            <input type="checkbox" id="<?php echo esc_html($striped_mdl); ?>" name="<?php echo esc_html(OC3AILAB_PREFIX_LOW) . "models[" . esc_html($striped_mdl) . "]"; ?>" <?php echo esc_html($checked); ?>  >
                                            <label for="<?php echo esc_html($striped_mdl); ?>"><?php echo esc_html__('edit', 'oc3-ai-lab'); ?></label>
                                            <?php if ($cnt_em > 0) { ?>
                                                <input type="checkbox" id="<?php echo "expert" . esc_html($striped_mdl); ?>" name="<?php echo esc_html(OC3AILAB_PREFIX_LOW) . "expert_models[" . esc_html($striped_mdl) . "]"; ?>" <?php echo esc_html($checked2); ?>  >
                                                <label for="<?php echo "expert" . esc_html($striped_mdl); ?>"><?php echo esc_html__('expert', 'oc3-ai-lab') . esc_html($echo_lbl2); ?></label>
                                            <?php } ?>
                                        </div>
                                        <?php
                                    }
                                    ?>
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
    let oc3ailab_message_config_models_error1 = '<?php esc_html_e('There were errors during store models.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_models_succes1 = '<?php esc_html_e('Models stored successfully.', 'oc3-ai-lab'); ?>';

    let oc3ailab_message_config_models_error2 = '<?php esc_html_e('There were errors during update models.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_models_succes2 = '<?php esc_html_e('Models updated successfully.', 'oc3-ai-lab'); ?>';

</script>



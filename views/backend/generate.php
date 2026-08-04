<?php
if ( ! defined( 'ABSPATH' ) ) exit;

?>
<div id="oc3ailab-tabs-3" class="oc3ailab_tab_panel"  data-oc3ailab="2">
    <h3><?php esc_html_e('Expert', 'oc3-ai-lab'); ?></h3>
    <h4 class="oc3ailab_instruction" style="text-align: center;">
                <?php esc_html_e('Warning', 'oc3-ai-lab'); ?>!!! <?php esc_html_e('o1 models like o1-mini, o1-preview and others do not support System parameter! So we do not encourage to use them with Expert feature.', 'oc3-ai-lab'); ?>                        
                                    </h4>
    <div class="oc3ailab_form_row">
<?php
?>

<div class="oc3ailabwrap">     
            
        <table  class="oc3ailab_edit_tbl">
            <tbody >
                <tr>
                    <td id="oc3ailab_model_td_expert" class="oc3ailab_td" style="">
                        <label for="oc3ailab_model" class="oc3ailab_lbl oc3ailab_block"><?php esc_html_e('Model', 'oc3-ai-lab'); ?></label>
                        <select id="oc3ailab_model_e" name="oc3ailab_model_e" class="oc3ailab_selection">
<?php
foreach ($expert_models as $ei => $em) {
    ?>
                                <option value="<?php echo wp_kses($em, OC3AiLab_Utils::getInstructionAllowedTags()); ?>"><?php echo wp_kses($em, OC3AiLab_Utils::getInstructionAllowedTags()); ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </td>
                    <td id="newmetaleft" class="oc3ailab_td">
                        <label for="oc3ailab_temperature_e" class="oc3ailab_lbl oc3ailab_block "><?php esc_html_e('Temperature', 'oc3-ai-lab'); ?></label>
                        <input class="oc3ailab_input oc3ailab_select_ch" id="oc3ailab_temperature_e" name="oc3ailab_temperature_e" type="number" step="0.1" min="0" max="2" maxlength="3" autocomplete="off"  placeholder="temperature" value="0.8">

                    </td>
                    <td id="newmetaleft" class="oc3ailab_td">
                        <label for="oc3ailab_max_tokens_e" class="oc3ailab_lbl oc3ailab_block"><?php esc_html_e('Maximum length', 'oc3-ai-lab'); ?></label>
                        <input class="oc3ailab_input oc3ailab_select_ch" id="oc3ailab_max_tokens_e" name="oc3ailab_max_tokens_e" type="number" step="1"  value="<?php echo (int)$mx_tokens; ?>" maxlength="3" autocomplete="off"  >

                    </td>

                </tr>
</tbody>
        </table>
    </div>
<div class="oc3ailabwrap">     
            <table  class="oc3ailab_edit_tbl">
            <tbody>   
                <tr>
                    <td id="oc3ailab_model_td_expert" class="oc3ailab_td" style="">
                        <label for="oc3ailab_top_p_edit" class="oc3ailab_lbl oc3ailab_block"><?php esc_html_e('Top P', 'oc3-ai-lab'); ?></label>
                        <input class="oc3ailab_input oc3ailab_select_ch" id="oc3ailab_top_p_edit" name="oc3ailab_top_p_edit" type="number" step="0.1" min="0" max="1" maxlength="3" autocomplete="off"  placeholder="temperature" value="1">

                    </td>
                    <td id="newmetaleft" class="oc3ailab_td">
                        <label for="oc3ailab_presence_penalty_e" class="oc3ailab_lbl oc3ailab_block"><?php esc_html_e('Presence penalty (from -2 to 2)', 'oc3-ai-lab'); ?></label>
                        <input class="oc3ailab_input oc3ailab_select_ch" id="oc3ailab_presence_penalty_e" name="oc3ailab_presence_penalty_e" type="number" step="0.1" min="-2" max="2" maxlength="3" autocomplete="off"  placeholder="temperature" value="0">

                    </td>
                    <td id="newmetaleft" class="oc3ailab_td">
                        <label for="oc3ailab_frequency_penalty_e" class="oc3ailab_lbl oc3ailab_block"><?php esc_html_e('Frequency penalty (from -2 to 2)', 'oc3-ai-lab'); ?></label>
                        <input class="oc3ailab_input oc3ailab_select_ch" id="oc3ailab_frequency_penalty_e" name="oc3ailab_frequency_penalty_e" type="number" step="0.1" min="-2" max="2" maxlength="3" autocomplete="off"  placeholder="temperature" value="0">
                    </td>

                </tr> 
                </tbody>
        </table>
    </div>
<div class="oc3ailabwrap">     
            <table class="oc3ailab_edit_tbl">
            <tbody>    
                <tr>
                    <td colspan="3" class="">
                        <label for="oc3ailab_system_e" class="oc3ailab_lbl"><?php esc_html_e('System', 'oc3-ai-lab'); ?></label>

                        <textarea id="oc3ailab_system_e" name="oc3ailab_system_e" rows="2" cols="25"  class=""></textarea>

                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    
            <div class="oc3ailabwrap">     
            <table id="oc3ailab_expert_tbl"  class="oc3ailab_edit_tbl">
            <tbody id="oc3ailab_expert_tbody">    
                <tr class="oc3ailab_field">
                    <td colspan="3" class="">
                        <div class="oc3ailab_halfscreen">
                            <input type="radio" id="oc3ailab_actor_ae_1" name="oc3ailab_actor[]" value="<?php esc_html_e('Assistant', 'oc3-ai-lab'); ?>"
                                   onchange="oc3ailabRadioChange(1, 'ae');" >
                            <label for="oc3ailab_message_e_1"><?php esc_html_e('Assistant', 'oc3-ai-lab'); ?></label>
                        </div>
                        <div class="oc3ailab_halfscreen">
                            <input type="radio" id="oc3ailab_actor_ue_1" name="oc3ailab_actor[]" value="<?php esc_html_e('User', 'oc3-ai-lab'); ?>"
                                   checked onchange="oc3ailabRadioChange(1, 'ue');">
                            <label for="oc3ailab_message_ue_1"><?php esc_html_e('User', 'oc3-ai-lab'); ?></label>
                        </div>

                        <div class="oc3ailab_2actor">
                            <textarea id="oc3ailab_message_e_1" name="oc3ailab_message_e_1" rows="2" cols="55"  class=""></textarea>
                        </div>
                        <div class="oc3ailab_actor">
                            <span onclick="oc3ailabAddField(this)">+</span>
                            <span onclick="oc3ailabRemoveField(this)">-</span>
                        </div>

                    </td>
                </tr>
                
                <tr id="oc3ailab_response_td">
                    <td colspan="3">
                        <label for="oc3ailab_response_e" class="oc3ailab_lbl"><?php esc_html_e('Response', 'oc3-ai-lab'); ?></label>
                        <textarea id="oc3ailab_response_e" name="oc3ailab_response_e" rows="10" cols="25"></textarea>
                        <a href="#" onclick="oc3ailabMetaCopyToClipboard(event,'oc3ailab_response_e');"  class="oc3ailab_copy_link"><?php esc_html_e('Copy to clipboard', 'oc3-ai-lab'); ?></a>
                        <a href="#" onclick="oc3ailabMetaClearText(event,'oc3ailab_response_e');" class="oc3ailab_clear_link"><?php esc_html_e('Clear text', 'oc3-ai-lab'); ?></a>
                    </td>    
                </tr>
            </tbody>
        </table>
</div>    
        <div class="oc3ailab_bloader">
            <div style="padding: 1em 1.4em;"><button   name="oc3ailab_submit" id="oc3ailab_submit" class="oc3ailab_submit_meta button button-primary button-large"><?php echo esc_html__('Send', 'oc3-ai-lab') ?></button></div>

            <div class="oc3ailab-custom-loader"></div>
        </div>
    </div>

</div>



<script>
    let oc3ailab_generate_assistant = '<?php esc_html_e('Assistant', 'oc3-ai-lab'); ?>';
    let oc3ailab_generate_user = '<?php esc_html_e('User', 'oc3-ai-lab'); ?>';
    

</script>

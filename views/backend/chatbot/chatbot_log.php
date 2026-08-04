<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$display_pagination = true;

$log_records_per_page = $records_per_page;
$current_page = $curr_page;
$search_string = '';
$log_records = $arr_logrecords['rows'];
$total_rows = $arr_logrecords['cnt'];
$wp_nonce = esc_html(wp_create_nonce('oc3al_gpt_loadnonce'));
//var_dump($log_records);
?>



<div id="oc3ailab-tabs-6" class="oc3ailab_tab_panel" data-oc3ailab="6">
    <div class="inside">
    <div class="oc3ailab_config_items_wrapper">
            <form action="" method="post" id="oc3ailab_gen_form">    
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>gpt_loadnonce" value="<?php echo esc_html($wp_nonce); ?>"/>
                <input type="hidden" name="action" value="oc3al_gpt_load_log"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">
                        
                        <?php 
                                if(true){
                                    $oc3ailab_log_conversation = (int)get_option('oc3ailab_log_conversation',0);
                                    $checked = '';
                                    if ($oc3ailab_log_conversation == 1) {
                                            $checked = ' checked ';
                                    }
                                ?>
                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="checkbox" id="oc3ailab_log_conversation" name="oc3ailab_log_conversation" <?php echo esc_html($checked); ?> onchange="oc3alChangeLogConversation(this)" >
                                <label for="oc3ailab_log_conversation"><?php echo esc_html__('Log discussion', 'oc3-ai-lab'); ?>  <b><?php echo esc_html__('This chatbot records interactions with users to gain insights and improve user experience. By default, the conversation logging feature is disabled. See Support TAB where you can find table structure and its purpose can be found.', 'oc3-ai-lab'); ?></b></label>
                                 
                            </div>
                            <?php 
                            $hidden_log_text = '';
                                if ($oc3ailab_log_conversation != 1) {
                                    $hidden_log_text = 'display:none;';        
                                ?>
                            <div style="padding: 1em 1.4em;">
                                <h4 class="oc3ailab_instruction" id="oc3ailab_turn_log">
                                    <?php echo esc_html__('You have turned OFF logging! New records will NOT be added to log.', 'oc3-ai-lab'); ?> 
                                </h4>
                                 
                            </div>
                            <?php 
                                }else{
                                ?>
                            <div style="padding: 1em 1.4em;">
                                <h4 class="oc3ailab_instruction" id="oc3ailab_turn_log">
                                    <?php echo esc_html__('You have turned ON logging! New records will  be added to log.', 'oc3-ai-lab'); ?> 
                                </h4>
                                
                        
                            </div>
                            <?php 
                                }
                                ?>
                            <div style="min-height:130px;">
                                <div style="padding: 1em 1.4em;<?php echo esc_html($hidden_log_text); ?>" id="oc3ailab_turn_log_container">
                                
                                <?php 
                                $oc3ailab_log_alert = sanitize_text_field(get_option('oc3ailab_chatbot_log_alert',''));
                                ?>
                                <div>
                                    <textarea id="oc3ailab_chatbot_log_alert" 
                                              name="oc3ailab_chatbot_log_alert" style="width:50%;"><?php  echo esc_html($oc3ailab_log_alert);  ?></textarea>
                                    <button 
                                        value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" 
                                        name="oc3ailab_store_log_alert" 
                                        id="oc3ailab_store_log_alert" class="button button-primary button-large" style=""
                                        onclick="oc3ailabStoreLogAlert(event);">
                                            <?php echo esc_html__('Save', 'oc3-ai-lab'); ?>
                                    </button>
                                </div>
                                <p><?php echo esc_html__('Enter text that will be displayed users to inform them that your conversation is logged. When empty then no alerts will be displayed users.', 'oc3-ai-lab'); ?> </p>
                                
                        
                            </div>
                            </div>
                        </div>
                        <?php
                                }
                                ?>
                    </div>
                </div>

                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column" style="flex:3;">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Discussion Log', 'oc3-ai-lab'); ?></h3>
                                </div>

                                

                                <div class="oc3ailab_block_content" >
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        

        <div class="tablenav-pages">
            <?php
            if ($display_pagination) {
                ?>
                <div class="tablenav top">
                    <div class="alignleft ">
                        <label><?php esc_html_e('Items per page', 'oc3-ai-lab'); ?>:</label>
                        <select name="logs_per_page" id="logs_per_page" onchange="oc3ailabChangeLogPerPage(this);">
                            <option <?php echo $log_records_per_page == 10 ? 'selected="selected"' : ''; ?> value="10">10</option>
                            <option  <?php echo $log_records_per_page == 20 ? 'selected="selected"' : ''; ?>  value="20">20</option>
                            <option  <?php echo $log_records_per_page == 50 ? 'selected="selected"' : ''; ?>  value="50">50</option>
                            <option  <?php echo $log_records_per_page == 100 ? 'selected="selected"' : ''; ?>  value="100">100</option>
                        </select>
                        <input type="hidden" id="oc3ailab_page_log" name="oc3ailab_page_log" value="1"/>

                    </div>
                </div> 

                <div class="oc3ailab_pagination">
                    <?php
                    echo '<span class="oc3ailab_page_lbl" style=""> ' . esc_html__('Page', 'oc3-ai-lab') . ':</span>';

                    echo '<span aria-current="page" class="page-numbers current" >' . esc_html($current_page) . '</span>';
                    echo '<a class="oc3alprevious page-numbers" href="#" onclick="oc3ailabPrevLogPage(event);" style="display:none;" >&lt;&lt;</a>';
                    if ($current_page * $log_records_per_page < $total_rows) {
                        echo '<a class="oc3alnext page-numbers" href="#" style="" onclick="oc3ailabNextLogPage(event);" >&gt;&gt;</a>';
                    }
                    echo '<span class="oc3ailab_total_instructions" style="padding-left:20px;"> ';
                    /* translators: placeholder mean total count of log records */
                    printf(esc_html__( 'Total: %s items', 'oc3-ai-lab' ),esc_html($total_rows));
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
                <span title="clear" id="oc3ailabclear" class="dashicons dashicons-no" onclick="oc3ailabLogsClearSearch(event);"></span>
                <input type="search" id="oc3ailab_search" name="oc3ailab_search" value="<?php echo esc_html($search_string); ?>" onkeyup="oc3ailabSearchLogKeyUp(event);" >
                <input type="submit" id="oc3ailab_search_submit" class="button" value="Search records" onclick="oc3ailabLoadLogsE(event);">
            </p>
        </div>                    
        <?php
        if (true) {
            ?>
                                        <div id="oc3ailab_container" class="  ">

                                                <table id="oc3ailab_instructions" class="wp-list-table widefat fixed striped pages">
                                                    <thead>

                                                    <th class="manage-column id_column" style="width: 5%;"><?php esc_html_e('ID', 'oc3-ai-lab'); ?></th>

                                                    <th class="manage-column"  style="width: 55%;"><?php esc_html_e('Preview', 'oc3-ai-lab'); ?></th>
                                                    <th class="manage-column mvertical"  style="width: 10%;"><?php esc_html_e('User', 'oc3-ai-lab'); ?></th>
                                                    <th class="manage-column mvertical " style="width: 10%;"><?php esc_html_e('Chat', 'oc3-ai-lab'); ?></th>
                                                    <th class="manage-column"  style="width: 10%;"><?php esc_html_e('Time', 'oc3-ai-lab'); ?></th>
                                                    <th class="manage-column"  style="width: 10%;"><?php esc_html_e('Actions', 'oc3-ai-lab'); ?></th>

                                                    </thead>
                                                    <tbody id="oc3ailab-the-list">
                                                        <?php
                                                        $js_logmessages = [];
                                                        $js_loginfos = [];
                                                        foreach ($log_records as $row) {
                                                            $created_by = get_userdata($row->id_user);
                                                                if (is_object($created_by) && isset($created_by->ID)) {
                                                                    $visitor = $created_by->user_login;
                                                                } else {
                                                                    $visitor = esc_html__('Guest', 'oc3-ai-lab');
                                                                }
                                                            
                                                            
                                                            $oc3ailab_disabled_text = '';
                                                            if ($row->selected == 1) {
                                                                $oc3ailab_disabled_text = 'oc3ailab_selected_text';
                                                            }
                                                            ?>
                                                            <tr class="<?php echo esc_attr($oc3ailab_disabled_text); ?>">
                                                                <td class="id_column">
                                                                    <?php
                                                                    $displayed_id = (int) $row->id;
                                                                    ?>

                                                                    <?php
                                                                    echo esc_html($displayed_id);
                                                                    ?>

                                                                </td>
                                                                <?php 
                                                                $messages = json_decode($row->messages,true);
                                                                $preview = __('Click to see details', 'oc3-ai-lab');
                                                                $js_logmessages[(int) $row->id] = $log_model->parseMessages($row->typeof_message,$row->messages);
                                                                $js_loginfos[(int) $row->id] = $log_model->parseParameters($row);
                                                                if(is_array($messages) && count($messages) > 0){
                                                                    $firo = isset($messages[0])?$messages[0]:[];
                                                                    if(is_array($firo) && isset($firo['content'])){
                                                                        $preview = substr($firo['content'],0,100);
                                                                    }
                                                                }
                                                                ?> 
                                                                <td>
                                                                    <a href="<?php echo '#'; ?>" onclick="oc3ailabShowRecord(event,<?php echo (int) $row->id; ?>)" id="oc3ailab_selected_href_<?php echo (int) $row->id; ?>">
                                                                        <?php
                                                                        echo esc_html($preview);
                                                                        ?>
                                                                    </a>


                                                                </td>
                                                                <td class="mvertical">
                                                                    <span id="oc3ailab_type_instr_span_<?php echo (int) $row->id; ?>">

                                                                        <?php
                                                                        echo esc_html($visitor).'</br>'.esc_html($row->ipaddress);
                                                                        ?>
                                                                    </span>              
                                                                </td>
                                                                <td class="mvertical">
                                                                    <span id="oc3ailab_selected_span_<?php echo (int) $row->id; ?>">
                                                                        <?php
                                                                        $bot_h = '';
                                                                        if(strlen($row->hash_code) > 0){
                                                                            $bot_h = '<b>bot:</b>'.$row->hash_code;
                                                                        }
                                                                        $ch_id = '';
                                                                        if(strlen($row->chat_id) > 0){
                                                                            $ch_id = '<b>chat:</b>'.$row->chat_id;
                                                                        }
                                                                        echo wp_kses($bot_h,['b'=>[]]).'<br> '.wp_kses($ch_id,['b'=>[]]);
                                                                        ?>
                                                                    </span>  
                                                                </td>
                                                                <td class="oc3ailab_timecreated">
                                                                    <span>
                                                                        <?php
                                                                        $oc3altime = $row->created;
                                                                        $oc3almatches = [];
                                                                        
                                                                        echo esc_html($oc3altime);
                                                                        ?>
                                                                    </span>
                                                                </td>


                                                                <td class="oc3ailab_flags_td">
                                                                    <?php
                                                                    if ($row->selected) {
                                                                        $dashiconsclass = 'dashicons-remove';
                                                                    } else {
                                                                        $dashiconsclass = 'dashicons-insert';
                                                                    }
                                                                    ?>
                                                                    <span title="select"  class="dashicons <?php echo esc_attr($dashiconsclass); ?>" onclick="oc3ailabLogSelectRow(event,<?php echo (int) $row->id; ?>)"></span>
                                                                    <span title="remove"  class="dashicons dashicons-trash" onclick="oc3ailabLogsRemoveRow(event,<?php echo (int) $row->id; ?>)"></span>

                                                                </td>


                                                            </tr>
                                                            <?php
                                                        }
                                                        ?>

                                                    </tbody>
                                                </table>


                                                <?php
                                            }
                                            ?>            
                                            <?php
                                            if ($display_pagination) {
                                                ?>                    
                                                <div class="oc3ailab_pagination">
                                                    <?php
                                                    echo '<span class="oc3ailab_page_lbl" style=""> ' . esc_html__('Page', 'oc3-ai-lab') . ':</span>';

                                                    echo '<span aria-current="page" class="page-numbers current" >' . esc_attr($current_page) . '</span>';
                                                    echo '<a class="oc3alprevious page-numbers" href="#" onclick="oc3ailabPrevLogPage(event);" style="display:none;" >&lt;&lt;</a>';
                                                    if ($current_page * $log_records_per_page < $total_rows) {
                                                        echo '<a class="oc3alnext page-numbers" href="#" style="" onclick="oc3ailabNextLogPage(event);" >&gt;&gt;</a>';
                                                    }
                                                    echo '<span class="oc3ailab_total_instructions" style="padding-left:20px;"> ';
                                                    /* translators: placeholder mean total count of log records */
                                                    printf(esc_html__('Total: %s items', 'oc3-ai-lab'), esc_html($total_rows));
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
                        </div>   
                           
                    </div>
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header" id="oc3al_bot_thread_info_header"style="display: none;">
                                    <h3><?php esc_html_e('Information', 'oc3-ai-lab'); ?></h3>
                                </div>
                                <div class="oc3ailab_block_content2" id="oc3al_bot_thread_info">

                                    
                                </div>
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Selected Discussion', 'oc3-ai-lab'); ?></h3>
                                </div>

                                <div class="oc3ailab_block_content2" id="oc3al_bot_thread_history">

                                    <div class="oc3al-history" style="display: flex; flex-direction: column; margin-bottom: 5px;">
                                        <span><?php esc_html_e('No discussion selected', 'oc3-ai-lab'); ?></span>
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
    let oc3ailab_edited_instruction_id = 0;
    let oc3ailab_log_messages = <?php echo wp_json_encode($js_logmessages,JSON_HEX_TAG); ?>;
    let oc3ailab_log_infos = <?php echo wp_json_encode($js_loginfos,JSON_HEX_TAG); ?>;
    
    
    let oc3ailab_toggleselectionnonce = "<?php echo esc_html(wp_create_nonce('oc3al_gpt_toggleselectionnonce')); ?>";
    let oc3al_bot_dellognonce = "<?php echo esc_html(wp_create_nonce('oc3al_bot_dellognonce')); ?>";
    let oc3al_changemode_lognonce = "<?php echo esc_html(wp_create_nonce('oc3al_changemode_lognonce')); ?>";
    
    let oc3al_gpt_loadnonce = "<?php echo esc_html($wp_nonce); ?>";
    let oc3al_bot_turnoff_msg = "<?php echo esc_html('You have turned off logging! New records will NOT be added to log.','oc3-ai-lab')  ?>";
    let oc3al_bot_turnon_msg = "<?php echo esc_html('You have turned ON logging! New records will be added to log.','oc3-ai-lab')  ?>";
    let oc3al_message_log_confirm_delete = '<?php esc_html_e('Are you sure you want to remove log record with ID', 'oc3-ai-lab'); ?>';
    
    
    let oc3al_gpt_confinstructnonce = "<?php echo esc_html(wp_create_nonce('oc3al_gpt_confinstructnonce')); ?>"
    let oc3al_message_instruction_store_error = '<?php esc_html_e('Some issues happened during instruction store.', 'oc3-ai-lab'); ?>';
    let oc3al_message_instruction_store_success = '<?php esc_html_e('Instruction added with ID', 'oc3-ai-lab'); ?>';
    
    let oc3al_message_instruction_access_denied = '<?php esc_html_e('only admin has acces to this operation', 'oc3-ai-lab'); ?>';
    

    

    
    function oc3ailabShowRecord(e,id_row){
        e.preventDefault();
        let row = oc3ailab_log_messages[id_row];
        let info_row = oc3ailab_log_infos[id_row];
        let oc3al_thread_info = document.querySelector('#oc3al_bot_thread_info');
        let oc3al_thread_history = document.querySelector('#oc3al_bot_thread_history');
        let oc3al_bot_thread_info_header  = document.querySelector('#oc3al_bot_thread_info_header');
        if(!oc3al_thread_info || !oc3al_thread_history || !oc3al_bot_thread_info_header){
            return;
        }
        oc3al_thread_info.innerHTML = '<div class="oc3al-history" style="display: flex; flex-direction: column; margin-bottom: 5px;"><span>No data</span></div>';
        oc3al_thread_history.innerHTML = '<div class="oc3al-history" style="display: flex; flex-direction: column; margin-bottom: 5px;"><span>No data</span></div>';
        oc3al_bot_thread_info_header.style.display = 'block';
        if(Array.isArray(row) && row !== null){
            let divv = '';
            let role = '';
            let content = '';
            
            for(let ii2 in row){
                let subsub = row[ii2];
                divv = divv + '<div class="oc3al-history_block" style=" margin-bottom: 5px;">';
                role = '';
                content = '';
                for(let ii3 in subsub){

                    console.log(`${ii3}: ${subsub[ii3]}`);
                    if (ii3 === 'role'){
                        role = '<div class="oc3al_bot_history_row_header"><span>'+subsub[ii3]+'</span></div>';
                    }
                    if (ii3 === 'content'){
                        content = '<div class="oc3al_bot_history_row"><span>'+subsub[ii3]+'</span></div>';
                    }
                }
                divv = divv + role + content + '</div>';
                
            }
            oc3al_thread_history.innerHTML = divv;
        }
        
        divv = '';
        
        if(typeof info_row === 'object' && !Array.isArray(info_row) && info_row !== null){
            let part_div = '<div style="font-weight: bold;">';
            
            let model = part_div + 'Model:</div>';
            let botid = part_div + 'Bot ID:</div>';
            let chatid = part_div + 'Chat ID:</div>';
            let created = part_div + 'Created:</div>';
            let updated = part_div + 'Last update:</div>';
            for (ii in info_row){
                    switch(ii){
                        case 'model':
                            model = model + '<div>' + info_row[ii] + '</div>';
                            break;
                        case 'bot_id':
                            botid = botid + '<div>' + info_row[ii] + '</div>';
                            break;
                        case 'chat_id':
                            chatid = chatid + '<div>' + info_row[ii] + '</div>';
                            break;
                        case 'created':
                            created = created + info_row[ii] + '</div>';
                            break;
                        case 'updated':
                            updated = updated + '<div>' + info_row[ii] + '</div>';
                            break;    
                    }

            }
            divv = model + botid + chatid + created + updated;
        }
        oc3al_thread_info.innerHTML = divv;
    }
    
    function oc3alChangeLogConversation(checkboxElem) {
        
        oc3ailabLogConversation(checkboxElem.checked);
        if(checkboxElem.checked === true){
            document.querySelector('#oc3ailab_turn_log_container').style.display = 'block';
        }else{
            document.querySelector('#oc3ailab_turn_log_container').style.display = 'none';
        }
    }
    
    function oc3ailabStoreLogAlert(e){
        e.preventDefault();
        let text = document.querySelector('#oc3ailab_chatbot_log_alert').value;
        oc3ailabLogText(text);
    } 
       
    
  jQuery(document).ready(function () {
      
        


    });  

</script>


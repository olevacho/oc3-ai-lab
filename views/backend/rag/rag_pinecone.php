<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$oc3ailab_display_pagination = true;
$oc3ailab_chatbots_per_page = 20;
$oc3ailab_chunks_per_page = 10;
$oc3ailab_search_string = '';
$oc3ailab_current_page = 1;
$oc3ailab_wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'datasource_nonce');
$oc3ailab_load_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'datasource_loadnonce');
$oc3ailab_wp_del_nonce = wp_create_nonce('oc3al_row_dellognonce');

$oc3ailab_wp_embed_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'datasource_embednonce');


?>
<div id="oc3ailab-tabs-2" class="oc3ailab_tab_panel" data-oc3ailab="2">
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
                <input type="hidden" name='oc3al_chatbot_nonce' value="<?php echo esc_html($oc3ailab_wp_nonce); ?>"/>
                <input type="hidden" id="oc3ailab_source_post_type" name="oc3ailab_source_post_type" value="post"/>
                
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                

                            </div>

                            <div class="oc3ailab-custom-loader oc3sengine-general-loader" style="display: none;"></div>
                        </div>
                    </div>
                </div>
                <?php
                if($oc3ailab_need_key_enter){
                
                ?>
                <h1 style="color:red;text-align: center;"><?php echo esc_html__('You need to enter Open AI API Key before configurations start working', 'oc3-ai-lab'); ?>. <?php echo esc_html__('Please open', 'oc3-ai-lab'); ?>  <a href="<?php echo esc_url(admin_url()) . 'admin.php?page=oc3ailab_settings'; ?>"><?php echo esc_html__('this page', 'oc3-ai-lab'); ?></a> <?php esc_html__('and enter Open AI key', 'oc3-ai-lab'); ?>.</h1>
                <?php
                }
                
                ?>
  
                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Datasource', 'oc3-ai-lab'); ?></h3>
                                </div>
                                <?php
                                if(false){
                                ?>
                                <div class="oc3ailab_block_content">
                                            <div class="oc3ailab_row_header">
                                                <label for="oc3ailab_chatbot_chat_model"><?php esc_html_e('Source', 'oc3-ai-lab'); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                    <select id="oc3ailab_chatbot_chat_model" name="oc3ailab_chatbot_chat_model">
                                                        <?php
                                                        $oc3ailab_pinedatasources = ['Posts & Pages','Manual Entry'];

                                                        foreach ($oc3ailab_pinedatasources as $oc3ailab_pvalue) {
                                                            
                                                            ?>
                                                            <option value="<?php echo esc_html($oc3ailab_pvalue); ?>" ><?php echo esc_html($oc3ailab_pvalue); ?></option>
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
                                <?php
                                }
                                ?>
            <div class="oc3ailab_block_content2" >                    

                                        <div class="tablenav-pages">
            <?php
            if ($oc3ailab_display_pagination) {
                ?>
                <div class="tablenav top">
                    <div class="alignleft ">
                        <label><?php esc_html_e('Items per page', 'oc3-ai-lab'); ?>:</label>
                        <select name="rows_per_page" id="rows_per_page" onchange="oc3al_sources_list.changeRowPerPage(this);">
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

                    echo '<span aria-current="page" class="page-numbers current page-numbers2src" >' . esc_html($oc3ailab_current_page) . '</span>';
                    echo '<a class="oc3alprevious page-numbers page-numbers2src" href="#" onclick="oc3al_sources_list.prevRowPage(event);" style="display:none;" >&lt;&lt;</a>';
                    if ($oc3ailab_current_page * $oc3ailab_chatbots_per_page < $source_cnt) {
                        echo '<a class="oc3alnext page-numbers page-numbers2src" href="#" style="" onclick="oc3al_sources_list.nextRowPage(event);" >&gt;&gt;</a>';
                    }
                    echo '<span class="oc3ailab_total_rows oc3ailab_totals" style="padding-left:20px;"> ';
                    /* translators: placeholder mean total count of source records */
                    printf(esc_html__( 'Total: %s items', 'oc3-ai-lab' ),esc_html($source_cnt));
                    echo '</span>   ';
                    echo '';
                    echo '';
                    ?>    
                </div>
                <div class="oc3ailab_load_container" style="position:relative;">
                    <div class="oc3-custom-loader oc3sengine-instructions-loader" style="position:fixed;"></div>
                </div>
                <?php
            }
            ?>
            <p class="search-box2">
                <span title="clear" id="oc3ailabclear" class="dashicons dashicons-no" onclick="oc3al_sources_list.clearSearch(event);"></span>
                <input type="search" id="oc3ailab_search_source" name="oc3ailab_search" value="<?php echo esc_html($oc3ailab_search_string); ?>" onkeyup="oc3al_sources_list.searchRowKeyUp(event);" >
                <input type="button" id="oc3ailab_search_submit" class="button" value="Search" onclick="oc3al_sources_list.loadRowsE(event);">
            </p>
        </div>                    
        <?php
        if (true) {
            ?>
            <div id="oc3ailab_container2" class="  ">

                <table id="oc3ailab_sourceitems" class="wp-list-table widefat fixed striped pages">
                    <thead>

                    <th class="manage-column id_column" style="width: 10%;"><?php esc_html_e('ID', 'oc3-ai-lab'); ?></th>

                    <th class="manage-column"  style="width: 60%;"><?php esc_html_e('Title', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column"  style="width: 20%;"><?php esc_html_e('Post type', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column"  style="width: 10%;"><?php esc_html_e('Actions', 'oc3-ai-lab'); ?></th>

                    </thead>
                    <tbody id="oc3ailab-rows-list">
                        <?php
                        $oc3ailab_js_source_rows = [];
                        $oc3ailab_current_row = 0;
                        foreach ($source_rows as $oc3ailab_row) {

                            //var_dump($oc3ailab_row);

                            $oc3ailab_js_source_rows[(int) $oc3ailab_row->id] = $oc3ailab_row;

                            
                            ?>
                            <tr class="<?php  ?>">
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
                                    <a href="<?php echo esc_url($oc3ailab_row->post_editurl); ?>" target="blank" id="oc3ailab_bot_href_<?php echo (int) $oc3ailab_row->id; ?>">
                                        <?php
                                        echo esc_html($oc3ailab_row->post_title);
                                        ?>
                                    </a>


                                </td>
                                <td>
                                    <a href="<?php echo esc_url(get_edit_post_link($oc3ailab_row->id,'edit')); ?>" target="blank" id="oc3ailab_bot_href_<?php echo (int) $oc3ailab_row->id; ?>">
                                        <?php
                                        echo esc_html($oc3ailab_row->post_type);
                                        ?>
                                    </a>


                                </td>

                                <td class="oc3ailab_flags_td">
                                    <?php
                                    
                                    ?>
                                    <span title="edit" class="dashicons dashicons-controls-play"  onclick="oc3al_sources_list.indexRow(event,<?php echo (int) $oc3ailab_row->id; ?>,'')" ></span>
                                   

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
                
        </div>
                            </div>
                                <?php
                                if(false){
                                ?>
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
                                }
                                ?>

                                
                            </div>
                        </div>   
                              
                    </div>
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Indexed content', 'oc3-ai-lab'); ?></h3>
                                </div>

                                <div class="oc3ailab_block_content2" >                    

                                        <div class="tablenav-pages">
            <?php
            if ($oc3ailab_display_pagination) {
                ?>
                <div class="tablenav top">
                    <div class="alignleft ">
                        <label><?php esc_html_e('Items per page', 'oc3-ai-lab'); ?>:</label>
                        <select name="idxrows_per_page" id="idxrows_per_page" onchange="oc3al_indxed_list.changeRowPerPage(this);">
                            <option <?php echo $oc3ailab_chunks_per_page == 10 ? 'selected="selected"' : ''; ?> value="10">10</option>
                            <option  <?php echo $oc3ailab_chunks_per_page == 20 ? 'selected="selected"' : ''; ?>  value="20">20</option>
                            <option  <?php echo $oc3ailab_chunks_per_page == 50 ? 'selected="selected"' : ''; ?>  value="50">50</option>
                            <option  <?php echo $oc3ailab_chunks_per_page == 100 ? 'selected="selected"' : ''; ?>  value="100">100</option>
                        </select>
                        <input type="hidden" id="oc3sengineidx_page" name="oc3sengineidx_page" value="1"/>

                    </div>
                </div> 

                <div class="oc3ailab_pagination">
                    <?php
                    echo '<span class="oc3sengineidx_page_lbl" style=""> ' . esc_html__('Page', 'oc3-ai-lab') . ':</span>';

                    echo '<span aria-current="page" class="page-numbers2 current page-numbers2src2" >' . esc_html($oc3ailab_current_page) . '</span>';
                    echo '<a class="oc3alprevious page-numbers2 page-numbers2src2" href="#" onclick="oc3al_indxed_list.prevRowPage(event);" style="display:none;" >&lt;&lt;</a>';
                    if ($oc3ailab_current_page * $oc3ailab_chunks_per_page < $chunk_cnt) {
                        echo '<a class="oc3alnext page-numbers2 page-numbers2src2" href="#" style="" onclick="oc3al_indxed_list.nextRowPage(event);" >&gt;&gt;</a>';
                    }
                    echo '<span class="oc3ailab_total_rows oc3ailab_totals2" style="padding-left:20px;"> ';
                    /* translators: placeholder mean total count of chunks */
                    printf(esc_html__( 'Total: %s items', 'oc3-ai-lab' ),esc_html($chunk_cnt));
                    echo '</span>   ';
                    echo '';
                    echo '';
                    ?>    
                </div>
                <div class="oc3ailab_load_container" style="position:relative;">
                    <div class="oc3-custom-loader oc3sengine-instructions-loader" style="position:fixed;"></div>
                </div>
                <?php
            }
            ?>
            <p class="search-box2">
                <span title="clear" id="oc3ailabclear2" class="dashicons dashicons-no" onclick="oc3al_indxed_list.clearSearch(event);"></span>
                <input type="search" id="oc3ailab_search_indexed" name="oc3ailab_search" value="<?php echo esc_html($oc3ailab_search_string); ?>" onkeyup="oc3al_indxed_list.searchRowKeyUp(event);" >
                <input type="button" id="oc3ailab_search_submit2" class="button" value="Search" onclick="oc3al_indxed_list.loadRowsE(event);">
            </p>
        </div>                    
        <?php
        if (true) {
            ?>
            <div id="oc3ailab_container3" class="  ">

                <table id="oc3ailab_indexeditems" class="wp-list-table widefat fixed striped pages">
                    <thead>

                    <th class="manage-column id_column" style="width: 10%;"><?php esc_html_e('ID', 'oc3-ai-lab'); ?></th>

                    <th class="manage-column"  style="width: 30%;"><?php esc_html_e('Title', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column"  style="width: 30%;"><?php esc_html_e('Details', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column"  style="width: 10%;"><?php esc_html_e('Source', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column"  style="width: 10%;"><?php esc_html_e('Date', 'oc3-ai-lab'); ?></th>
                    <th class="manage-column"  style="width: 10%;"><?php esc_html_e('Actions', 'oc3-ai-lab'); ?></th>

                    </thead>
                    <tbody id="oc3ailab-indexed-list">
                        <?php
                        $oc3ailab_js_chunk_rows = [];
                        $oc3ailab_current_row = 0;
                        //var_dump($chunk_rows);
                        foreach ($chunk_rows as $oc3ailab_row) {

                            //var_dump($oc3ailab_row);
                            
                            $oc3ailab_js_chunk_rows[(int) $oc3ailab_row->id] = $oc3ailab_row;
   

                            ?>
                            <tr id="oc3al_indexedtblrow<?php echo (int) $oc3ailab_row->id; ?>">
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
                                    <a href="<?php echo '#'; ?>" onclick="oc3al_indxed_list.showRowDetails(event,<?php echo (int) $oc3ailab_row->id; ?>,'')" id="oc3ailab_bot_href_<?php echo (int) $oc3ailab_row->id; ?>">
                                        <?php
                                        echo esc_html($oc3ailab_row->title);
                                        ?>
                                    </a>


                                </td>
                                
                                <td>
                                    
                                        <?php
                                        $oc3ailab_details = '';
                                        if(isset($oc3ailab_row->database) && strlen($oc3ailab_row->database) > 0){
                                            $oc3ailab_details .= esc_html__('Db', 'oc3-ai-lab').':'.$oc3ailab_row->database.'<br>';
                                        }
                                        if(isset($oc3ailab_row->project) && strlen($oc3ailab_row->project) > 0){
                                            $oc3ailab_details .= esc_html__('Project', 'oc3-ai-lab').':'.$oc3ailab_row->project.'<br>';
                                        }
                                        if(isset($oc3ailab_row->dbindex) && strlen($oc3ailab_row->dbindex) > 0){
                                            $oc3ailab_details .= esc_html__('Index', 'oc3-ai-lab').':'.$oc3ailab_row->dbindex.'<br>';
                                        }
                                        if(isset($oc3ailab_row->embedding_model) && strlen($oc3ailab_row->embedding_model) > 0){
                                            $oc3ailab_details .= esc_html__('Model', 'oc3-ai-lab').':'.$oc3ailab_row->embedding_model.'<br>';
                                        }
                                        if(isset($oc3ailab_row->embedding_ai) && strlen($oc3ailab_row->embedding_ai) > 0){
                                            $oc3ailab_details .= esc_html__('AI', 'oc3-ai-lab').':'.$oc3ailab_row->embedding_ai.'<br>';
                                        }
                                        
                                        if(isset($oc3ailab_row->embedding_tokens) && strlen($oc3ailab_row->embedding_tokens) > 0){
                                            $oc3ailab_details .= 'Tokens:'.$oc3ailab_row->embedding_tokens.'<br>';
                                        }
                                        if(isset($oc3ailab_row->embedding_cost) && strlen($oc3ailab_row->embedding_cost) > 0){
                                            $oc3ailab_details .= 'Cost:'.$oc3ailab_row->embedding_cost.'<br>';
                                        }
                                        
                                        echo wp_kses($oc3ailab_details,['br'=>[]]);
                                        ?>

                                </td>
                                <td>
                                        <?php
                                        if($oc3ailab_row->typeof_chunk == 2){
                                            $oc3ailab_source = __('Manual', 'oc3-ai-lab');
                                        }else{
                                            $oc3ailab_source = __('Post/Page', 'oc3-ai-lab').':'.$oc3ailab_row->id_sourcepost;
                                        }
                                        echo esc_html($oc3ailab_source);
                                        ?>



                                </td>
                                <td>
                                        <?php
                                        echo esc_html($oc3ailab_row->dateupdated);
                                        ?>
                                </td>
                                <td class="oc3ailab_flags_td">
                                    <?php
                                   
                                    ?>
                                    
                                    <span title="remove"  class="dashicons dashicons-trash" onclick="oc3al_indxed_list.removeIdxRow(event,'<?php echo esc_html($oc3ailab_row->id); ?>')"></span>

                                </td>


                            </tr>
                            <?php
                            $oc3ailab_current_row++;
                            if($oc3ailab_current_row >= $oc3ailab_chunks_per_page){
                                break;
                            }
                        }
                        ?>

                    </tbody>
                </table>


                <?php
            }
            ?>            
                 
        </div>
                            </div>
                                

                                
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
    let oc3al_sources_list = null;
    let oc3ailab_edited_chatbot_id = '';
    let oc3al_indxed_list = null;
    
    let oc3ailab_source_rows = <?php echo wp_json_encode($oc3ailab_js_source_rows,JSON_HEX_TAG); ?>;
    let oc3ailab_indexed_rows = <?php echo wp_json_encode($oc3ailab_js_chunk_rows,JSON_HEX_TAG); ?>;
    let oc2sengine_error_1 = '<?php echo esc_html__('Unknown Index Error!', 'oc3-ai-lab'); ?>';
    jQuery(document).ready(function () {
        let oc3albotRowsOptions = [];
        oc3albotRowsOptions['ajax_Action'] = oc3alaajaxAction;
        oc3albotRowsOptions['delete_RowsAction'] = '';
        oc3albotRowsOptions['row_DellogNonce'] = '<?php echo esc_html($oc3ailab_wp_del_nonce) ?>';
        oc3albotRowsOptions['message_LogConfirmDelete'] = '';
        oc3albotRowsOptions['table_Row_Href_Prefix'] = '';
        oc3albotRowsOptions['row_Loadnonce'] = '<?php echo esc_html($oc3ailab_load_nonce) ?>';
        oc3albotRowsOptions['message_Update_Success'] = '<?php echo esc_html__('Bot updated successfully', 'oc3-ai-lab'); ?>';
        oc3albotRowsOptions['message_New_Success'] = '<?php echo esc_html__('Bot created successfully', 'oc3-ai-lab'); ?>';
        oc3albotRowsOptions['load_RowsAction'] = 'oc3al_load_source';
        oc3albotRowsOptions['rows_PerPageId'] = '#rows_per_page';
        oc3albotRowsOptions['row_PageId'] = '#oc3ailab_page';
        oc3albotRowsOptions['table_ElementId'] = '#oc3ailab_sourceitems';
        oc3albotRowsOptions['search_InputId'] = '#oc3ailab_search_source';
        oc3albotRowsOptions['table_Container'] = '#oc3ailab_container2';
        oc3albotRowsOptions['page_Numbers'] = '.page-numbers2src';
        oc3albotRowsOptions['row_items'] = oc3ailab_source_rows;
        oc3albotRowsOptions['app_suffix'] = '';
        oc3albotRowsOptions['total_Rows'] = '.oc3ailab_totals';
        oc3albotRowsOptions['post_type'] = document.querySelector('#oc3ailab_source_post_type').value;
        oc3albotRowsOptions['index_action'] = 'oc3ailab_embed';
        oc3albotRowsOptions['row_Embednonce'] = '<?php echo esc_html($oc3ailab_wp_embed_nonce) ?>';
        oc3albotRowsOptions['indexed_Manager'] = oc3al_indxed_list;
        oc3albotRowsOptions['source_RowsProp'] = 'source_rows';
        oc3albotRowsOptions['tbody_Element'] = 'oc3ailab-rows-list';
        oc3al_sources_list = new Oc3ailabBotSourceManager(oc3albotRowsOptions);
        
        let oc3albotIndexedOptions = {
            row_Loadnonce: '<?php echo esc_html($oc3ailab_load_nonce) ?>',
            selected_Span: '',
            selected_Href:'',
            table_ElementId:'#oc3ailab_indexeditems',
            search_SubmitElementId:'#oc3ailab_search_submit2',
            message_LogConfirmDelete:'<?php echo esc_html__('Do you want to delete indexed chunk ?', 'oc3-ai-lab'); ?>',/*oc3wp_message_log_confirm_delete,*/
            row_DellogNonce:'<?php echo esc_html($oc3ailab_wp_del_nonce) ?>',/**/
            table_Row_Href_Prefix:'oc3al_indexedtblrow',
            row_PageId:'#oc3sengineidx_page',
            rows_PerPageId:'#idxrows_per_page',
            rows_ContainerId:'#oc3ailab_container3',
            search_InputId:'#oc3ailab_search_indexed',
            load_RowsAction:'oc3al_load_indexed',
            delete_RowsAction:'oc3al_delete_indexed',
            row_items:oc3ailab_indexed_rows,
            loader_Selector: null,
            ajax_Action: oc3alaajaxAction,
            app_suffix:'',
            page_Numbers:'.page-numbers2src2',
            total_Rows: '.oc3ailab_totals2',
            source_RowsProp:'index_rows',
            tbody_Element:'oc3ailab-indexed-list'
        };          
        
        oc3al_indxed_list = new Oc3ailabBotIndexedManager(oc3albotIndexedOptions);
        oc3al_sources_list.indexedManager = oc3al_indxed_list;
        });
        
        
        
        
</script>

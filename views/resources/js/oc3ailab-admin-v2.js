let oc3ailabRowsOptions = {
    row_Loadnonce: 'variable oc3al_gpt_loadnoncec',
    selected_Span: '#oc3ailab_selected_span_',
    selected_Href:'#oc3ailab_selected_href_',
    table_ElementId:'#oc3ailab_instructions',
    search_SubmitElementId:'#oc3ailab_search_submit',
    message_LogConfirmDelete:'',/*oc3al_message_log_confirm_delete,*/
    row_DellogNonce:'',/*oc3al_bot_dellognonce*/
    row_Href_Prefix:'',
    row_PageId:'#oc3ailab_page_log',
    rows_PerPageId:'#logs_per_page',
    rows_ContainerId:'#oc3ailab_container',
    search_InputId:'#oc3ailab_search',
    load_RowsAction:'oc3al_gpt_load_log',
    delete_RowsAction:'oc3al_gpt_delete_log',
    bot_Provider:1,
    loader_Selector: null
};



//typeof oc3ailabRowsOptions === 'object' && !Array.isArray(oc3ailabRowsOptions) && oc3ailabRowsOptions !== null


class Oc3ailabRowsManager {

    constructor(options) {
        this.rowPageId = options.row_PageId;//'#oc3ailab_page_log';
        this.rowsPerPageId = options.rows_PerPageId;//'#logs_per_page';
        this.rowsContainerId = options.rows_ContainerId;//'#oc3ailab_container';
        this.searchInputId = options.search_InputId;//'#oc3ailab_search';
        this.loadRowsAction = options.load_RowsAction;//'oc3al_gpt_load_log';
        this.deleteRowsAction = options.delete_RowsAction;//'oc3al_gpt_delete_log';
        
        this.rowLoadnonce = options.row_Loadnonce;//variable oc3al_gpt_loadnoncec
        this.selectedRowSpan = options.selected_Span;//#oc3ailab_selected_span_'
        this.selectedRowHref = options.selected_Href;//'#oc3ailab_selected_href_'
        this.tableElementId = options.table_ElementId;//this is because many table elements can be in one page //'#oc3ailab_instructions'
        this.searchSubmitElementId = options.search_SubmitElementId;// '#oc3ailab_search_submit'
        this.messageLogConfirmDelete = options.message_LogConfirmDelete; //oc3al_message_log_confirm_delete
        this.rowDellogNonce = options.row_DellogNonce;//oc3al_bot_dellognonce
        this.ajaxAction = options.ajax_Action;//oc3al_bot_dellognonce
        this.tableRowHrefPrefix = options.table_Row_Href_Prefix;
        this.messageUpdateSuccess = options.message_Update_Success;
        this.messageNewSuccess = options.message_New_Success;
        this.tableContainer = options.table_Container;
        this.pageNumbers = options.page_Numbers;
        this.totalRows = options.total_Rows;
        this.rowItems = options.row_items;
        this.appSuffix = options.app_suffix;
        this.botProvider = options.bot_Provider;
        this.loaderSelector = options.loader_Selector;
        //#oc3ailab_selected_span_' + modifiedInstructionId);
        //'#oc3ailab_selected_href_' + modifiedInstructionId);
        
        this.oc3alRows = {};
        this.oc3ailabRowInfos = {};
        this.oc3ailabRowMessages = {};

        this.initialize();
    }

    initialize() {
        document.querySelector(this.rowPageId).value = 0;
    }

    showLoader(loaderSelector) {
        if (!jQuery) {
            return;

        }

        if (typeof loaderSelector === 'string') {
            jQuery(loaderSelector).css('display', 'grid');
        } else {
            if(typeof this.loaderSelector === 'string'){
                jQuery(this.loaderSelector).css('display', 'grid');
            }else{
                jQuery('.oc3ailab-custom-loader').css('display', 'grid');
            }
        }
    }

    hideLoader() {
        if (jQuery) {
            jQuery('.oc3ailab-custom-loader').hide();
        }
    }

    toggleSelectedRow(oc3aldata) {
        this.performRequestCall(this.toggleSelectedRowCallbacks(), oc3aldata);
    }

    loadRows(elementSelector, side, distance,successcallback) {//oc3ailabLoadLogs
        const oc3aldata = this.collectRowData();
        this.putLoader(elementSelector, side, distance);
        this.performRequestCall(this.loadRowCallbacks(successcallback), oc3aldata);
    }

    deleteRow(oc3aldata) {
        oc3aldata.sendAjax = 1;
        oc3aldata.sendJson = 1;
        this.performRequestCall(this.deleteRowCallbacks(), oc3aldata);
    }

    collectRowData() {
        return {
            oc3al_gpt_loadnonce: this.rowLoadnonce,
            action: this.loadRowsAction,
            provider: this.botProvider,
            rows_per_page: document.querySelector(this.rowsPerPageId).value,
            search: document.querySelector(this.searchInputId).value,
            page: document.querySelector(this.rowPageId).value,
            sendAjax:1
        };
    }

    ajaxSuccessUpdateRow(res) {//Object specific. Override in child classes.
        if (!('result' in res) || res.result != 200) {
            return;
        }
        console.log(res);
        
    }

    putLoader(elementSelector, side, distance, loaderSelector) {
        let targetelement = document.querySelector(elementSelector);// '.oc3ailab_button_container.oc3ailab_bloader'
        //let loader = document.querySelector('.oc3ailab-instructions-loader');
        let loader = null;
        if (loaderSelector) {
            loader = document.querySelector(loaderSelector);
        } else {
            loader = document.querySelector('.oc3ailab-instructions-loader');
        }
        if (targetelement && loader) {

            let rect = targetelement.getBoundingClientRect();
            let rght = rect.right - rect.left;
            console.log(rect);
            console.log(rght);
            if (rect) {
                if (side === 'left') {
                    loader.style.left = (Math.round(rect.left) - Math.round(distance)) + 'px';
                    loader.style.top = (Math.round(rect.top) - 5) + 'px';
                }
                if (side === 'right') {
                    loader.style.left = (Math.round(rect.right) + Math.round(distance)) + 'px';
                    loader.style.top = (Math.round(rect.top) - 5) + 'px';
                }

            }
            //console.log('left = ' + loader.style.left);
            //console.log('top = ' + loader.style.top);
        }

    }

    performRequestCall(callbacks, data) {
        //callbackFn = callbacks;
        this.showLoader();
        if(typeof data === 'object' && !Array.isArray(data) && data !== null && 'sendAjax' in data && data.sendAjax === 1){
            this.performAjax(callbacks, data);
        }else{
            this.performFetch(callbacks, data);
        }
    }
    
    performAjax(callbacks,data){
        jQuery.ajax({
            url: this.ajaxAction,
            type: 'POST',
            dataType: 'json',
            context: this,
            data: data,
            beforeSend: null,
            success: callbacks.ajaxSuccess,
            complete: callbacks.ajaxComplete
        });
    }
    
    performFetch(callbacks, data){
        let bdy = null;
        if(typeof data === 'object' && !Array.isArray(data) && data !== null && 'sendRaw' in data && data.sendRaw === 1){
            bdy = data;
        }else{
            bdy = JSON.stringify(data);
        }
        let hdrs = {};
        if(typeof data === 'object' && !Array.isArray(data) && data !== null && 'sendJson' in data && data.sendJson === 1){
            hdrs = {'Accept': 'application/json',
                    'Content-Type': 'application/json'
                };
        }else{
            hdrs = {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'Accept': 'application/json, text/javascript, */*; q=0.01'
            };
        }
        fetch(this.ajaxAction, {
            method: 'POST',
            body: bdy,
            headers: hdrs
        })
        .then(response => response.json())
        .then(callbacks.ajaxSuccess)
        .finally(callbacks.ajaxComplete);
    }

    toggleSelectedRowCallbacks() {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessUpdateRow(res),
            ajaxComplete: this.hideLoader
        };
    }

    loadRowCallbacks(successcallback) {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => successcallback(res),
            ajaxComplete: this.hideLoader
        };
    }

    deleteRowCallbacks() {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessUpdateRow(res),
            ajaxComplete: this.hideLoader
        };
    }


    loadRowsE(e) {//oc3ailabLoadLogsE
        e.preventDefault();
        document.querySelector(this.rowPageId).value = 0;
        let boundajaxSuccessUpdateRow = this.ajaxSuccessUpdateRow.bind(this);
        this.loadRows(this.rowsContainerId,'right', -70,boundajaxSuccessUpdateRow);
    }

    nextRowPage(e) {
        e.preventDefault();
        let currentPage = document.querySelector(this.rowPageId).value;
        document.querySelector(this.rowPageId).value = (+currentPage) + 1;
        this.disablePointerEvents('.oc3alnext'+ this.pageNumbers);
        let boundajaxSuccessUpdateRow = this.ajaxSuccessUpdateRow.bind(this);
        this.loadRows(this.rowsContainerId,'left', -70,boundajaxSuccessUpdateRow);
    }

    changeRowPerPage(el) {
        document.querySelector(this.rowPageId).value = 0;
        let boundajaxSuccessUpdateRow = this.ajaxSuccessUpdateRow.bind(this);
        this.loadRows(this.rowsContainerId, 'left', -70,boundajaxSuccessUpdateRow);
    }

    prevRowPage(e) {
        e.preventDefault();
        let currentPage = document.querySelector(this.rowPageId).value;
        document.querySelector(this.rowPageId).value = (+currentPage) - 1;
        this.disablePointerEvents('.oc3alprevious'+ this.pageNumbers);
        let boundajaxSuccessUpdateRow = this.ajaxSuccessUpdateRow.bind(this);
        this.loadRows(this.rowsContainerId, 'left', -70,boundajaxSuccessUpdateRow);
    }

    searchRowKeyUp(e) {
        e.preventDefault();
        if (e.key === 'Enter' || e.keyCode === 13) {
            document.querySelector(this.rowPageId).value = 0;
            let boundajaxSuccessUpdateRow = this.ajaxSuccessUpdateRow.bind(this);
            this.loadRows('.oc3ailab_button_container.oc3ailab_bloader','left', -70,boundajaxSuccessUpdateRow);
        }
    }

    clearSearch(e) {
        e.preventDefault();
        let search = document.querySelector(this.searchInputId);
        if (search) {
            search.value = '';
            document.querySelector(this.rowPageId).value = 0;
            let boundajaxSuccessUpdateRow = this.ajaxSuccessUpdateRow.bind(this);
            this.loadRows(this.rowsContainerId,'right', -70,boundajaxSuccessUpdateRow);
        }
    }
    
    removeRow(e, row_id) {
        e.preventDefault();
        let wantRemove = confirm(this.messageLogConfirmDelete + ':' + row_id);
        if (!wantRemove) return;

        let oc3aldata = {
            oc3al_bot_dellognonce: this.rowDellogNonce,
            action: this.deleteRowsAction,
            id: row_id
        };
        document.querySelector(this.rowPageId).value = 1;
        this.putLoader(this.rowsContainerId, 'left', -70);
        this.deleteRow(oc3aldata);
    }

    
    
    disablePointerEvents(classes = '') {
        let els = document.querySelectorAll(classes);
        let els_l = els.length;
        for (let i = 0; i < els_l; i++) {
            els[i].style.pointerEvents = 'none';//
        }
    }

    showPagination(data) {//
        
        let total_instructions = data['total'];
        let page = data['page'];
        let items_per_page = data['items_per_page'];
        let prev_page = page - 1;

        let show_next = true;
        if ((page * items_per_page) >= +total_instructions) {
            show_next = false;
        }

        let show_prev = true;
        if (prev_page < 1) {
            show_prev = false;
        }
        let prev_page_as = document.querySelectorAll('.oc3alprevious'+ this.pageNumbers);
        let next_page_as = document.querySelectorAll('.oc3alnext'+ this.pageNumbers);
        for (let i = 0; i < prev_page_as.length; i++) {
            let prev_page_a = prev_page_as[i];
            prev_page_a.style.pointerEvents = '';//
            if (show_prev) {
                prev_page_a.style.display = 'inline-block';
            } else {
                prev_page_a.style.display = 'none';
            }
        }

        for (let i = 0; i < next_page_as.length; i++) {
            let next_page_a = next_page_as[i];
            next_page_a.style.pointerEvents = '';//
            if (show_next) {

                next_page_a.style.display = 'inline-block';

            } else {
                next_page_a.style.display = 'none';
            }
        }



        let totals = document.querySelectorAll(this.totalRows);
        for (let i = 0; i < totals.length; i++) {
            let total = totals[i];
            total.innerHTML = 'Total: ' + total_instructions + ' items';
        }
        let page_numbers = document.querySelectorAll(this.pageNumbers + '.current');
        for (let i = 0; i < page_numbers.length; i++) {
            let page_number = page_numbers[i];
            page_number.innerHTML = page;
        }
    }

    setTableContainerHeight() {//
        let table_element = document.querySelector(this.tableElementId);
        if (!table_element) {
            return;
        }
        let table_height = table_element.offsetHeight;
        let table_element2 = document.querySelector(this.searchSubmitElementId);
        if (!table_element2) {
            return;
        }
        let search_submit_h = table_element2.offsetHeight;
        let pagination = document.querySelector('.oc3ailab_pagination');
        let pl = 0;
        if (pagination) {
            pl = pagination.offsetHeight;
        }
        let container_height = table_height + search_submit_h + pl + 20;

        return container_height;
    }

    removeTableRow(del_row){//remove table row by  having link in row <a id=''
        let link_to_delete = document.querySelector("#"+this.tableRowHrefPrefix + del_row);
        if (link_to_delete) {
            link_to_delete.parentElement.parentElement.remove();//remove tr
        }
    }
    
    displayAlert(msg){
        alert(msg);
    }

}

class Oc3ailabStyledBotManager extends Oc3ailabRowsManager{
    constructor(options) {
        super(options);
    }
    
    selectedStyledBot(e,bot_id,itmsuffix){
        e.preventDefault();
        let str_bot_id = bot_id + '';
        let oc3ailab_bots = this.rowItems;
        document.querySelector('#oc3ailab_chatbot_position'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['position'];
        document.querySelector('#oc3ailab_chatbot_icon_position'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['icon_position'];
        document.querySelector('#oc3ailab_chatbot_chat_icon_size'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['chat_icon_size'];

        document.querySelector('#oc3ailab_chatbot_chat_width'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['chat_width'];
        document.querySelector('#oc3ailab_chatbot_width_metrics'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['chat_width_metrics'];
        document.querySelector('#oc3ailab_chatbot_chat_height'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['chat_height'];

        document.querySelector('#oc3ailab_chatbot_height_metrics'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['chat_height_metrics'];
        document.querySelector('#oc3ailab_chatbot_chatbot_picture_url'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['chatbot_picture_url'];
        document.querySelector('#oc3ailab_chatbot_send_text_color'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['send_button_text_color'];

        
        document.querySelector('#oc3ailab_chatbot_message_font_size'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['message_font_size'];

        document.querySelector('#oc3ailab_chatbot_message_margin'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['message_margin'];
        document.querySelector('#oc3ailab_chatbot_message_border_radius'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['message_border_radius'];
        document.querySelector('#oc3ailab_chatbot_chatbot_border_radius'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['chatbot_border_radius'];

        document.querySelector('#oc3ailab_chatbot_header_text_color'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['header_text_color'];
        document.querySelector('#oc3ailab_chatbot_header_color'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['header_color'];
        document.querySelector('#oc3ailab_chatbot_send_button_color'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['send_button_color'];

        document.querySelector('#oc3ailab_chatbot_send_button_hover_color'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['send_button_hover_color'];
        //document.querySelector('#oc3ailab_chatbot_send_text_color').value = oc3ailab_bots[str_bot_id]['bot_options']['send_button_text_color'];
        document.querySelector('#oc3ailab_chatbot_message_bg_color2'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['message_bg_color'];

        document.querySelector('#oc3ailab_chatbot_message_text_color2'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['message_text_color'];
        document.querySelector('#oc3ailab_chatbot_response_bg_color2'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['response_bg_color'];
        document.querySelector('#oc3ailab_chatbot_response_text_color2'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['response_text_color'];
        document.querySelector('#oc3ailab_chatbot_response_icons_color2'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['response_icons_color'];
        
        document.querySelector('#oc3ailab_chatbot_html_id_closed_bot'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['html_id_closed_bot'];
        document.querySelector('#oc3ailab_chatbot_html_id_open_bot'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['html_id_open_bot'];
        document.querySelector('#oc3ailab_chatbot_custom_css'+itmsuffix).value = oc3ailab_bots[str_bot_id]['bot_options']['custom_css'];
        
    }
    
}

class Oc3ailabChatGptManager extends Oc3ailabStyledBotManager{
    
    constructor(options) {
        super(options);
        this.botTogglenonce = options.bot_Togglenonce;//variable oc3al_gpt_loadnoncec
        this.msgJqueryNotInstalled = options.msg_JqueryNotInstalled;//
        this.botEditedBot = options.bot_EdidtedBot;//oc3ailab_edited_instruction_id
    }
    
    editBot(e, bot_id,itmsuffix){
        let oc3ailab_bots = this.rowItems;
        e.preventDefault();
        let str_bot_id = bot_id + '';
        this.botEditedBot = bot_id;
        document.querySelector('#oc3ailab_idbot'+itmsuffix).value = bot_id;//
        console.log(str_bot_id);
        if (str_bot_id in oc3ailab_bots && 'bot_options' in oc3ailab_bots[str_bot_id]) {
            let bot_options = oc3ailab_bots[str_bot_id]['bot_options'];
            let context = bot_options['context'];
            console.log(context);
            document.querySelector('#oc3ailab_chatbot_context'+itmsuffix).value = context;
            document.querySelector('#oc3ailab_chatbot_chat_model'+itmsuffix).value = bot_options['model'];
            document.querySelector('#oc3ailab_chatbot_chat_temperature'+itmsuffix).value = bot_options['chat_temperature'];
            document.querySelector('#oc3ailab_chatbot_chat_top_p'+itmsuffix).value = bot_options['chat_top_p'];
            document.querySelector('#oc3ailab_chatbot_max_tokens'+itmsuffix).value = bot_options['max_tokens'];
            document.querySelector('#oc3ailab_chatbot_frequency_penalty'+itmsuffix).value = bot_options['frequency_penalty'];
            
            document.querySelector('#oc3ailab_chatbot_presence_penalty'+itmsuffix).value = bot_options['presence_penalty'];
            document.querySelector('#oc3al_chatbot_hash'+itmsuffix).value = oc3ailab_bots[str_bot_id]['hash_code'];
            document.querySelector('#oc3ailab_chatbot_send_button_text'+itmsuffix).value = bot_options['send_button_text'];

            document.querySelector('#oc3ailab_chatbot_clear_button_text'+itmsuffix).value = bot_options['clear_button_text'];
            document.querySelector('#oc3ailab_chatbot_message_placeholder'+itmsuffix).value = bot_options['message_placeholder'];
            document.querySelector('#oc3ailab_chatbot_chatbot_name'+itmsuffix).value = bot_options['chatbot_name'];
            document.querySelector('#oc3ailab_chatbot_compliance_text'+itmsuffix).value = bot_options['compliance_text'];
            
            this.renderChatbotShortcode(oc3ailab_bots[str_bot_id]['hash_code'],
                document.querySelector('#oc3ailab_chatbot_chatbot_name' + itmsuffix).value, bot_id);
            let oc3alaccessguest = document.querySelector('#oc3ailab_access_for_guests'+itmsuffix);
            
            if(oc3alaccessguest){
                if(bot_options['access_for_guests'] == 1){
                    oc3alaccessguest.checked = true;//setAttribute("checked", "");
                }else{
                    oc3alaccessguest.checked = false;//.setAttribute("checked", "");
                }
            }
            
            let oc3aluse_rag = document.querySelector('#oc3ailab_use_rag'+itmsuffix);
            
            if(oc3aluse_rag){
                if(bot_options['use_rag'] == 1){
                    oc3aluse_rag.checked = true;//
                }else{
                    oc3aluse_rag.checked = false;//
                }
            }
            
            document.querySelector('#oc3ailab_rag_index'+itmsuffix).value = bot_options['rag_index'];
            
            let oc3alrag_keywords = document.querySelector('#oc3ailab_chatbot_rag_keywords'+itmsuffix);
            if(oc3alrag_keywords){
                if(bot_options['rag_keywords']){
                    document.querySelector('#oc3ailab_chatbot_rag_keywords'+itmsuffix).value = bot_options['rag_keywords'];
                }else{
                    document.querySelector('#oc3ailab_chatbot_rag_keywords'+itmsuffix).value = '';
                }
            }
            
            let buttons = {'oc3ailab_submit_edit_instruction': [1, 1, 'Save'], 'oc3ailab_saveasnew_instruction': [1, 1, ''],
                'oc3ailab_new_instruction': [1, 1, ''], 'oc3ailab_remove_instruction': [1, 1, '']};
            this.toggleButtons(buttons);
            this.selectedStyledBot(e, bot_id,itmsuffix);
            let oc3albot = oc3ailab_bots[str_bot_id];
            if('type_of_chatbot' in oc3albot){
                let type_of_chatbot = parseInt(oc3albot.type_of_chatbot, 10);
                let oc3ailab_chatbot_chat_provider = document.querySelector('#oc3ailab_chatbot_chat_provider'+itmsuffix);
                if (isNaN(type_of_chatbot)) type_of_chatbot = 1;
                if(type_of_chatbot != 10000){
                    document.querySelector('#oc3ailab_botprovider'+itmsuffix).value = type_of_chatbot;
                    if(oc3ailab_chatbot_chat_provider){
                        oc3ailab_chatbot_chat_provider.value = type_of_chatbot;
                        this.turnProvider('oc3ailab_chatbot_chat_provider',itmsuffix);
                    }
                }else{//custom bot provider
                    if('botprovider' in bot_options){
                        let select = document.querySelector('#oc3ailab_botprovider' + itmsuffix);
                        select.value = bot_options['botprovider'];
                        oc3ailab_chatbot_chat_provider.value = bot_options['botprovider'];
                        this.turnProvider('oc3ailab_chatbot_chat_provider',itmsuffix);
                        console.log('vv'+document.querySelector('#oc3ailab_botprovider'+itmsuffix).value+'vv');
                        let functionName = bot_options['botprovider'] + 'OnChangeProvider';

                        if (typeof window[functionName] === 'function') {
                            window[functionName](bot_options);
                        }
                    }
                }
                
                
            }
            let oc3ailab_chatbot_chat_model_xai = document.querySelector('#oc3ailab_chatbot_chat_model_xai'+itmsuffix);
            if(oc3ailab_chatbot_chat_model_xai){
                    oc3ailab_chatbot_chat_model_xai.value = bot_options['model_xai'];
            }
            let oc3ailab_chatbot_chat_temperature_xai = document.querySelector('#oc3ailab_chatbot_chat_temperature_xai'+itmsuffix);
            if(oc3ailab_chatbot_chat_temperature_xai){
                    oc3ailab_chatbot_chat_temperature_xai.value = bot_options['chat_temperature_xai'];
            }
            let oc3ailab_chatbot_max_tokens_xai = document.querySelector('#oc3ailab_chatbot_max_tokens_xai'+itmsuffix);
            if(oc3ailab_chatbot_max_tokens_xai){
                    oc3ailab_chatbot_max_tokens_xai.value = bot_options['max_tokens_xai'];
            }

        }
    }
    
    renderChatbotShortcode(hash = '', name = '', id = '') {
        const nameSpan = document.getElementById('oc3ailab_selected_chatbot_name');
        const shortcodeSpan = document.getElementById('oc3ailab_shortcode');
        const references = {
            "'": '&#39;', '"': '&#34;', '&': '&#38;', '[': '&#91;', ']': '&#93;',
            '<': '&#60;', '>': '&#62;', '\\': '&#92;', '\u00a0': '&#160;', '\u200b': '&#8203;'
        };
        const label = name.replace(/['"&[\]<>\\\u00a0\u200b]/g, character => references[character]);
        const shortcode = hash ? '[oc3ailab_chatbot bot_id="' + hash + '" label="' + label + '"]' : '[oc3ailab_chatbot]';
        shortcodeSpan.textContent = shortcode;
        nameSpan.textContent = hash ? name : '';
        nameSpan.hidden = !hash || name === '';

        if (hash) {
            document.querySelectorAll('.oc3ailab_selected_bot_info').forEach(element => {
                element.textContent = 'Bot ID: ' + id + ' Bot Shortcode: ' + shortcode;
            });
        }
    }

    newBot(e,options,itmsuffix) {
        e.preventDefault();
        /*let submit_btn = document.querySelector('#oc3ailab_submit' + itmsuffix);
        if(submit_btn){
            submit_btn.removeAttribute("disabled");
        }*/
        document.querySelector('#oc3ailab_idbot' + itmsuffix).value = '0';
        document.querySelector('#oc3al_chatbot_hash' + itmsuffix).value = 'generatenew';
        this.renderChatbotShortcode();
        document.querySelector('#oc3ailab_chatbot_position' + itmsuffix).value = options.position;
        document.querySelector('#oc3ailab_chatbot_icon_position' + itmsuffix).value = options.icon_position;
        document.querySelector('#oc3ailab_chatbot_width_metrics' + itmsuffix).value = options.chat_width_metrics;
        document.querySelector('#oc3ailab_chatbot_height_metrics' + itmsuffix).value = options.chat_height_metrics;
        document.querySelector('#oc3ailab_chatbot_chat_model' + itmsuffix).value = options.model;
        document.querySelector('#oc3ailab_chatbot_context' + itmsuffix).value = options.context;
        document.querySelector('#oc3ailab_chatbot_chat_icon_size' + itmsuffix).value = options.chat_icon_size;
        document.querySelector('#oc3ailab_chatbot_chat_width' + itmsuffix).value = options.chat_width;
        document.querySelector('#oc3ailab_chatbot_chat_height' + itmsuffix).value = options.chat_height;
        document.querySelector('#oc3ailab_chatbot_chatbot_picture_url' + itmsuffix).value = options.chatbot_picture_url;
        document.querySelector('#oc3ailab_chatbot_send_button_text' + itmsuffix).value = options.send_button_text;
        document.querySelector('#oc3ailab_chatbot_clear_button_text' + itmsuffix).value = options.clear_button_text;
        document.querySelector('#oc3ailab_chatbot_message_placeholder' + itmsuffix).value = options.message_placeholder;
        document.querySelector('#oc3ailab_chatbot_chatbot_name' + itmsuffix).value = options.chatbot_name;
        document.querySelector('#oc3ailab_chatbot_compliance_text' + itmsuffix).value = options.compliance_text;
        document.querySelector('#oc3ailab_access_for_guests' + itmsuffix).checked = options.access_for_guests == 1;
        document.querySelector('#oc3ailab_chatbot_chat_temperature' + itmsuffix).value = options.chat_temperature;
        document.querySelector('#oc3ailab_chatbot_chat_top_p' + itmsuffix).value = options.chat_top_p;
        document.querySelector('#oc3ailab_chatbot_max_tokens' + itmsuffix).value = options.max_tokens;
        document.querySelector('#oc3ailab_chatbot_frequency_penalty' + itmsuffix).value = options.frequency_penalty;
        document.querySelector('#oc3ailab_chatbot_presence_penalty' + itmsuffix).value = options.presence_penalty;
        document.querySelector('#oc3ailab_chatbot_header_text_color' + itmsuffix).value = options.header_text_color;
        document.querySelector('#oc3ailab_chatbot_header_color' + itmsuffix).value = options.header_color;
        document.querySelector('#oc3ailab_chatbot_send_button_color' + itmsuffix).value = options.send_button_color;
        document.querySelector('#oc3ailab_chatbot_send_button_hover_color' + itmsuffix).value = options.send_button_hover_color;
        document.querySelector('#oc3ailab_chatbot_send_text_color' + itmsuffix).value = options.send_button_text_color;
        document.querySelector('#oc3ailab_chatbot_message_bg_color2' + itmsuffix).value = options.message_bg_color;
        document.querySelector('#oc3ailab_chatbot_message_text_color2' + itmsuffix).value = options.message_text_color;
        document.querySelector('#oc3ailab_chatbot_response_bg_color2' + itmsuffix).value = options.response_bg_color;
        document.querySelector('#oc3ailab_chatbot_response_text_color2' + itmsuffix).value = options.response_text_color;
        document.querySelector('#oc3ailab_chatbot_response_icons_color2' + itmsuffix).value = options.response_icons_color;
        document.querySelector('#oc3ailab_chatbot_message_font_size' + itmsuffix).value = options.message_font_size;
        document.querySelector('#oc3ailab_chatbot_message_margin' + itmsuffix).value = options.message_margin;
        document.querySelector('#oc3ailab_chatbot_message_border_radius' + itmsuffix).value = options.message_border_radius;
        document.querySelector('#oc3ailab_chatbot_chatbot_border_radius' + itmsuffix).value = options.chatbot_border_radius;
        
        if('html_id_closed_bot' in options ){
            document.querySelector('#oc3ailab_chatbot_html_id_closed_bot' + itmsuffix).value = options.html_id_closed_bot;
        }else{
            document.querySelector('#oc3ailab_chatbot_html_id_closed_bot' + itmsuffix).value = '';
        }
        
        if('html_id_open_bot' in options ){
            document.querySelector('#oc3ailab_chatbot_html_id_open_bot' + itmsuffix).value = options.html_id_open_bot;
        }else{
            document.querySelector('#oc3ailab_chatbot_html_id_open_bot' + itmsuffix).value  = '';
        }
        
        if('custom_css' in options ){
            document.querySelector('#oc3ailab_chatbot_custom_css' + itmsuffix).value = options.custom_css;
        }else{
            document.querySelector('#oc3ailab_chatbot_custom_css' + itmsuffix).value  = '';
        }
        
        
        
        let oc3ailab_selected_bot_info = document.querySelectorAll('.oc3ailab_selected_bot_info');						
	Array.from(oc3ailab_selected_bot_info).forEach((oc3alelement, index) => {
                oc3alelement.innerHTML = ' You are going to create new bot ';
        });
        
        let buttons = {'oc3ailab_submit_edit_instruction': [1, 1, 'Save'], 'oc3ailab_saveasnew_instruction': [1, 1, ''],
                'oc3ailab_new_instruction': [1, 1, ''], 'oc3ailab_remove_instruction': [1, 1, '']};
        this.toggleButtons(buttons);
    }

    
    toggleButtons(buttons) {
        for (let bid in buttons) {
            let btn = document.querySelector('#' + bid);
            if (!btn) {
                continue;
            }
            if (buttons[bid][0] === 1) {
                btn.style.display = 'inline-block';
            } else {
                btn.style.display = 'none';
            }
            if (buttons[bid][1] === 1) {
                btn.disabled = false;
            } else {
                btn.disabled = true;
            }
            let btncaption = buttons[bid][2];
            if (btncaption.length > 0) {
                btn.innerHTML = btncaption;
            }
        }
    }
    

    saveChatbot(e) {
        e.preventDefault();

        if(!jQuery){
            this.displayAlert(this.msgJqueryNotInstalled);
            return;
        }
        let genForm = jQuery('#oc3ailab_chatbot_edit_form');
        let data = genForm.serialize();
        this.putLoader(this.rowsContainerId, 'left', -70);
        this.performRequestCall(this.saveBotCallbacks(), data);
        //oc3al_performAjax.call(oc3al_chatbot_general_tab_dynamic, data);

    }
    
    saveBotCallbacks() {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessUpdateBotRow(res),
            ajaxComplete: this.hideLoader
        };
    }
    
    ajaxSuccessUpdateBotRow(res){
        console.log('ajaxSuccessUpdateBotRow');
        console.log(res);
        if (!('result' in res) ) {
            return;
        }
        
        //check if was created new bot. If yes then we need update appropriate hidden fields
        //and after this we need call this.loadRows('.oc3ailab_bloader.oc3ailab_gbutton_container', 'left', -70,this.ajaxSuccessUpdateBot);
        let new_bot = false;
        
        let bot_hash = document.querySelector('#oc3al_chatbot_hash'+this.appSuffix).value;
        if(bot_hash === 'generatenew'){
            new_bot = true;
        }
        //set new hash
        if(!('bot' in res)){
            return;
        }
        if(!('id' in res.bot)){
            return;
        }
        if(!('hash_code' in res.bot)){
            return;
        }
        let id_bot = res.bot.id;
        let bothash_code = res.bot.hash_code;
        document.querySelector('#oc3ailab_idbot'+this.appSuffix).value = id_bot;
        document.querySelector('#oc3al_chatbot_hash'+this.appSuffix).value = bothash_code;
        //set new id
        if (res.result === 200) {
            this.renderChatbotShortcode(bothash_code, res.bot.bot_options?.chatbot_name ?? '', id_bot);
        }

        if(new_bot){
            document.querySelector(this.searchInputId).value = '';//set search field t empty string
            document.querySelector(this.rowPageId).value = 1;//set page 1
            let boundAjaxSuccessUpdate = this.ajaxSuccessUpdateBot.bind(this);
            this.displayAlert(this.messageNewSuccess);
            this.loadRows('.oc3ailab_bloader.oc3ailab_gbutton_container', 'left', -70,boundAjaxSuccessUpdate);
            return;
        }
        
        this.updateBotLine(res);
        if(('type_of_chatbot' in res.bot)){
            let provider = res.bot.type_of_chatbot;
            let oc3ailab_chatbot_chat_provider = document.querySelector('#oc3ailab_chatbot_chat_provider');
                /*if(oc3ailab_chatbot_chat_provider){
                    oc3ailab_chatbot_chat_provider.value = provider;
                    this.turnProvider('oc3ailab_chatbot_chat_provider','');
                }*/
            if(provider != 10000){
                    document.querySelector('#oc3ailab_botprovider').value = provider;
                    if(oc3ailab_chatbot_chat_provider){
                        oc3ailab_chatbot_chat_provider.value = provider;
                        this.turnProvider('oc3ailab_chatbot_chat_provider','');
                    }
                }else{//custom bot provider
                    let bot_options = res.bot.bot_options;
                    if('botprovider' in bot_options){
                        let select = document.querySelector('#oc3ailab_botprovider');
                        select.value = bot_options['botprovider'];
                        oc3ailab_chatbot_chat_provider.value = bot_options['botprovider'];
                        this.turnProvider('oc3ailab_chatbot_chat_provider','');
                        console.log('vv'+document.querySelector('#oc3ailab_botprovider').value+'vv');
                        let functionName = bot_options['botprovider'] + 'OnChangeProvider';

                        if (typeof window[functionName] === 'function') {
                            window[functionName](bot_options);
                        }
                    }
                }    
        }
        this.displayAlert(this.messageUpdateSuccess);
        
    }
    
    updateBotLine(res){
        
        let id_bot = res.bot.id;
        let bothash_code = res.bot.hash_code;
        
        if(!('bot_options' in res.bot)){
            return;
        }
        let botoptions = res.bot.bot_options;
        if(!('chatbot_name' in botoptions)){
            return;
        }
        if(!('model' in botoptions)){
            return;
        }
        if(!('position' in botoptions)){
            return;
        }
        
        let oc3ailab_bot_href = document.querySelector('#oc3ailab_bot_href_' + id_bot);
        if (!oc3ailab_bot_href) {
            return;
        }
        oc3ailab_bot_href.innerHTML = bothash_code;
        
        let oc3ailab_provider_span = document.querySelector('#oc3ailab_provider_span_' + id_bot);
        if (!oc3ailab_provider_span) {
            return;
        }
        let oc3ailab_model_span = document.querySelector('#oc3ailab_model_span_' + id_bot);
        if (!oc3ailab_model_span) {
            return;
        }
        if(res.bot.type_of_chatbot != 10000){
            oc3ailab_provider_span.innerHTML = res.bot.provider_label;
            //oc3ailab_model_span.innerHTML = botoptions.model;
            oc3ailab_model_span.innerHTML = res.bot.model_label;
        }else{
            if(('botprovider' in botoptions)){
                oc3ailab_provider_span.innerHTML = botoptions['botprovider'];
            }
            if(('model_custom' in botoptions)){
                oc3ailab_model_span.innerHTML = botoptions['model_custom'];
            }
        }
        
        
        
        
        let oc3ailab_chatbotname_span = document.querySelector('#oc3ailab_chatbotname_span_' + id_bot);
        if (!oc3ailab_chatbotname_span) {
            return;
        }
        oc3ailab_chatbotname_span.innerHTML = botoptions.chatbot_name;
        
        let oc3ailab_position_span = document.querySelector('#oc3ailab_position_span_' + id_bot);
        if (!oc3ailab_position_span) {
            return;
        }
        oc3ailab_position_span.innerHTML = botoptions.position;
        
        this.rowItems[id_bot].bot_options = botoptions;
        if(('type_of_chatbot' in res.bot)){
            let provider = res.bot.type_of_chatbot;
            this.rowItems[id_bot].type_of_chatbot = provider;
        }
    }
    
    deleteRowCallbacks() {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessDeleteRow(res),
            ajaxComplete: this.hideLoader
        };
    }
    
    ajaxSuccessDeleteRow(res){
        console.log('ajaxSuccessDeleteRow');
        console.log(res);
        if (!'result' in res ) {
            return;
        }
        
        if(res.result != 200){
            if('msg' in res){
                this.displayAlert(res.msg );
            }
            return;
        }
        
        let del_row = res.del_row;

        this.removeTableRow(del_row);
        
        //edit parts start
        delete oc3ailab_instructions[del_row];//remove row from array
        if (+oc3ailab_edited_instruction_id === +del_row) {//if deleted instruction equals edited instruction
            oc3ailab_edited_instruction_id = 0;
        }

        let oc3ailab_idinstruction = document.querySelector('#oc3ailab_idbot'+this.appSuffix).value;
        if (+del_row === +oc3ailab_idinstruction && false) {
            
            let buttons = {'oc3ailab_submit_edit_instruction': [1, 0, 'Add'], 'oc3ailab_saveasnew_instruction': [0, 1, ''],
                'oc3ailab_new_instruction': [0, 1, ''], 'oc3ailab_remove_instruction': [0, 1, '']};
            oc3ailabToggleButtons(buttons);
        }
        //edit parts end
        let boundAjaxSuccessUpdate = this.ajaxSuccessUpdateBot.bind(this);
        this.loadRows('.oc3ailab_bloader.oc3ailab_gbutton_container', 'left', -70,boundAjaxSuccessUpdate);

        
        
    }
    
    ajaxSuccessUpdateRow(res) {//
        this.ajaxSuccessUpdateBot(res); 
    }
    
    ajaxSuccessUpdateBot(res){//redraw rows table
        console.log('ajaxSuccessUpdateBot chatbots');
        console.log(res);
        if (!('result' in res) || res.result != 200) {
            if('msg' in res){
                this.displayAlert(res.msg);
            }
            return;
        }
        
        if(!('chat_bots' in res )){
            return;
        }
        
        
        this.rowItems = res.chat_bots;
        let pagidata = {'page': res.page, 'items_per_page': res.rows_per_page, 'total': res.total};
        //oc3ailab_edited_instruction_id = 0;
        let tbody = document.querySelector('#oc3ailab-bots-list'+this.appSuffix);
        if (!tbody) {
            return 0;
        }
        tbody.innerHTML = '';
        let rows = '';
        for (let idx in this.rowItems) {
            let bot_o = this.rowItems[idx];
            let bot_options = bot_o.bot_options;//JSON.parse();
            console.log(bot_options);
            //JSON.parse()
            let tr = '<tr class="';
            if (bot_o.disabled === '1') {
                tr += 'oc3ailab_disabled_text';
            }
            tr += '">';
            let td1 = '<td class="id_column">' + bot_o.id + '</td>';
            let td2 = '<td><a href="#" onclick="oc3al_chatbot_list.editBot(event,' + bot_o.id + ",'"+this.appSuffix+'\' )" id="oc3ailab_bot_href_' + bot_o.id + '">' + bot_o.hash_code + '</a></td>';
            
            let td2_2 = '<td class="mvertical"><span id="oc3ailab_provider_span_' + bot_o.id + '">' + bot_o.provider_label + '</span></td>';
            
            //let td3 = '<td class="mvertical"><span id="oc3ailab_model_span_' + bot_o.id + '">' + bot_options.model + '</span></td>';
            let td3 = '<td class="mvertical"><span id="oc3ailab_model_span_' + bot_o.id + '">' + bot_o.model_label + '</span></td>';
            
            let td4 = '<td class=""><span id="oc3ailab_chatbotname_span_' + bot_o.id + '">' + bot_options.chatbot_name + '</span></td>';
            let td5 = '<td class="oc3ailab_user mvertical"><span id="oc3ailab_position_span_'+bot_o.id+'">' + bot_options.position + '</span></td>';
            
            
            let td6 = '<td class="oc3ailab_flags_td"><span title="edit" class="dashicons dashicons-edit" onclick="oc3al_chatbot_list.editBot(event,' + bot_o.id + ",'"+this.appSuffix+'\' )"></span> ';
            
            td6 += '<span title="remove" class="dashicons dashicons-trash"  onclick="oc3al_chatbot_list.removeRow(event,' + bot_o.id + ')"></span></td>';
            tr = tr + td1 + td2 + td2_2 + td3 + td4 + td5 + td6 + '</tr>';
            rows = rows + tr;
        }
        tbody.innerHTML = rows;

        this.showPagination(pagidata);
        let totals = document.querySelectorAll(this.totalRows);
        for (let i = 0; i < totals.length; i++) {
            let total = totals[i];
            total.innerHTML = 'Total: ' + res.total + ' items';
        }

        let new_table_container_height = this.setTableContainerHeight();//
        if (new_table_container_height > oc3ailab_instruction_table_height) {
            oc3ailab_instruction_table_height = new_table_container_height;
            let  tbl_div = document.querySelector(this.tableContainer);
            if (tbl_div) {
                tbl_div.style.height = oc3ailab_instruction_table_height + 'px';
            }
        }

        
    }
    
    turnProvider(elid,itmsuffix) {
        //e.preventDefault();

        let el = document.getElementById(elid);
        let selectedvalue = el.value;
        //let text = el.options[el.selectedIndex].text;
        let classnametoshow = 'oc3al_provider_' + selectedvalue;
        //var x = document.getElementById("mySelect");
        let optval = "";
        let i;
        for (i = 0; i < el.length; i++) {
            optval = el.options[i].value;
            if(optval === selectedvalue){
                continue;
            }
            let classtohide = 'oc3al_provider_' + optval;
            var ellstohide = document.getElementsByClassName(classtohide);
            let j;
            for (j = 0; j < ellstohide.length; j ++) {
                ellstohide[j].style.display = 'none';
            }
        }
        
        var ellstoshow = document.getElementsByClassName(classnametoshow);

        for (i = 0; i < ellstoshow.length; i ++) {
                ellstoshow[i].style.display = 'flex';
        }
        document.querySelector('#oc3ailab_botprovider'+itmsuffix).value = selectedvalue;
    }
    
}


class Oc3ailabUtils{
    CopyToClipboardInnerHtml(e,elementid,asText = false){
        e.preventDefault();
        let tarea = document.querySelector('#'+elementid);
        if(!tarea){
            return;
        }
        let lxt = asText ? tarea.textContent : tarea.innerHTML;
        if (!navigator.clipboard) {
            return;
        }

        navigator.clipboard.writeText(lxt).then(function() {
        alert(oc3ailab_copy_clipboard_sucess);
      }, function(err) {
        alert(oc3ailab_copy_clipboard_fail + ': '+ err);
      });

    }
}


class Oc3ailabBotSourceManager extends Oc3ailabRowsManager{
    
    constructor(options) {
        super(options);
        this.postType = options.post_type;//variable oc3al_gpt_loadnoncec
        this.indexPostAction = options.index_action;
        this.rowEmbednonce = options.row_Embednonce;
        this.indexedManager = options.indexed_Manager;
        this.sourceRowsProp = options.source_RowsProp;
        this.tbodyElement = options.tbody_Element;
    }
    
    populateTBody(){
        
        let rows = '';
        for (let idx in this.rowItems) {
            let row_o = this.rowItems[idx];
            let bot_options = row_o.bot_options;//JSON.parse();
            console.log(bot_options);
            //JSON.parse()
            let tr = '<tr class="';
            if (row_o.disabled === '1') {
                tr += 'oc3ailab_disabled_text';
            }
            tr += '">';
            let td1 = '<td class="id_column">' + row_o.id + '</td>';
            let td2 = '<td><a href="'+row_o.post_editurl+'" id="oc3ailab_bot_href_' + row_o.id + '"  target="blank">' + row_o.post_title + '</a></td>';
            
            let td3 = '<td class="mvertical"><span id="oc3ailab_model_span_' + row_o.id + '">' + row_o.post_type + '</span></td>';
            
            
            
            let td6 = '<td class="oc3ailab_flags_td"><span title="edit" class="dashicons  dashicons-controls-play" onclick="oc3al_sources_list.indexRow(event,' + row_o.id + ",'"+this.appSuffix+'\' )"></span></td> ';
            
            tr = tr + td1 + td2 + td3 + td6 + '</tr>';
            rows = rows + tr;
        }
        return rows;
    }
    loadRows(elementSelector, side, distance,successcallback) {//oc3sengineLoadLogs
        const oc3ailabdata = this.collectRowData();
        oc3ailabdata.postType = this.postType;
        this.putLoader(elementSelector, side, distance);
        this.performRequestCall(this.loadRowCallbacks(successcallback), oc3ailabdata);
    }
 
    indexRow(e, post_id){
        e.preventDefault();
        let oc3ailabdata = {
            oc3al_embednonce: this.rowEmbednonce,
            action: this.indexPostAction,
            id: post_id
        };
        //document.querySelector(this.rowPageId).value = 1;
        this.putLoader(this.rowsContainerId, 'left', -70);
        oc3ailabdata.sendAjax = 1;
        oc3ailabdata.sendJson = 1;
        this.performRequestCall(this.indexRowCallbacks(), oc3ailabdata);
        
    }
    
    indexRowCallbacks(){
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessIndexRow(res),
            ajaxComplete: this.hideLoader
        };
        //this.ajaxSuccessUpdateRow(res)
    }
    
    ajaxSuccessIndexRow(res){
        console.log('ajaxSuccessIndexRow');//console.log('ajaxSuccessUpdateBot');
        console.log(res);
        if(!('result' in res)){
            alert(oc2sengine_error_1);//variable should be initialized in php file
        }
        if(res.result == 200){
            let indexer = this.indexedManager;
            
            if(indexer){
                indexer.loadRowsI();
            }
            
        }else if('msg' in res){
            alert(res.msg);
        }
    }
    
    ajaxSuccessUpdateRow(res) {//Object specific. Override in child classes.

        console.log(res);
        

        if (!('result' in res) || res.result != 200) {
            if('msg' in res){
                this.displayAlert(res.msg);
            }
            return;
        }
        
        if(!(this.sourceRowsProp in res )){
            return;
        }
        
        let srows = this.sourceRowsProp;
        this.rowItems = res[srows];//.source_rows;
        let pagidata = {'page': res.page, 'items_per_page': res.rows_per_page, 'total': res.total};
        //oc3ailab_edited_instruction_id = 0;
        let tbody = document.querySelector('#'+this.tbodyElement + this.appSuffix);
        if (!tbody) {
            return 0;
        }
        tbody.innerHTML = '';
        
        let rows = this.populateTBody();
        tbody.innerHTML = rows;

        this.showPagination(pagidata);
        let totals = document.querySelectorAll(this.totalRows);
        for (let i = 0; i < totals.length; i++) {
            let total = totals[i];
            total.innerHTML = 'Total: ' + res.total + ' items';
        }

    }
    
}

class Oc3ailabBotIndexedManager extends Oc3ailabRowsManager{
    
    constructor(options) {
        super(options);
        this.sourceRowsProp = options.source_RowsProp;
        this.tbodyElement = options.tbody_Element;
    }
    
    loadRowsI(){
        document.querySelector(this.rowPageId).value = 1;
        let ocsearchdata = {
            oc3al_gpt_loadnonce: this.rowLoadnonce,
            action: this.loadRowsAction,
            rows_per_page: document.querySelector(this.rowsPerPageId).value,
            search: document.querySelector(this.searchInputId).value,
            page: document.querySelector(this.rowPageId).value,
            sendAjax:1
        };
        let boundajaxSuccessLoadRow = this.ajaxSuccessLoadRow.bind(this);
        this.putLoader(this.rowsContainerId, 'right', -70);
        this.performRequestCall(this.loadRowCallbacks(boundajaxSuccessLoadRow), ocsearchdata);

    }
    loadRows(elementSelector, side, distance,successcallback) {//oc3sengineLoadLogs
        const oc3ailabdata = this.collectRowData();
        this.putLoader(elementSelector, side, distance);
        this.performRequestCall(this.loadRowCallbacks(successcallback), oc3ailabdata);
    }
    populateTBody(){
        let rows = '';
        for (let idx in this.rowItems) {
            
     
            let row_o = this.rowItems[idx];

            //JSON.parse()
            let tr = '<tr id="oc3al_indexedtblrow'+row_o.id+'">';

            //tr += '">';
            let td1 = '<td class="id_column">' + row_o.id + '</td>';
            let td2 = '<td><a href="#" onclick="oc3al_indxed_list.showRowDetails(event,' + row_o.id + ',\'\')" id="oc3ailab_bot_href_' + row_o.id + '"  target="blank">' + row_o.title + '</a></td>';
            
            let td3 = '<td >' + row_o.details + '</td>';
            let td4 = '<td >' + row_o.source_type + '</td>';
            let td5 = '<td >'+ row_o.dateupdated + '</td>';
            
            
            let td6 = '<td class="oc3ailab_flags_td"><span title="remove" class="dashicons  dashicons-trash" onclick="oc3al_indxed_list.removeIdxRow(event,' + row_o.id + ",'"+this.appSuffix+'\' )"></span></td> ';
            
            tr = tr + td1 + td2 + td3 + td4 + td5+ td6 + '</tr>';
            rows = rows + tr;
            
        }
        return rows;
    }
    ajaxSuccessLoadRow(res){
        console.log('ajaxSuccessLoadRow');//console.log('ajaxSuccessUpdateBot');
        console.log(res);
        
        
        if (!('result' in res) || res.result != 200) {
            if('msg' in res){
                this.displayAlert(res.msg);
            }
            return;
        }
        
        if(!('index_rows' in res )){
            return;
        }
        
        
        this.rowItems = res.index_rows;
        let pagidata = {'page': res.page, 'items_per_page': res.rows_per_page, 'total': res.total};
        //oc3ailab_edited_instruction_id = 0;
        let tbody = document.querySelector('#oc3ailab-indexed-list'+this.appSuffix);
        if (!tbody) {
            return 0;
        }
        tbody.innerHTML = '';
        let rows = '';
        for (let idx in this.rowItems) {
            
     
            let row_o = this.rowItems[idx];

            //JSON.parse()
            let tr = '<tr id="oc3al_indexedtblrow'+row_o.id+'">';

            //tr += '">';
            let td1 = '<td class="id_column">' + row_o.id + '</td>';
            let td2 = '<td><a href="#" onclick="oc3al_indxed_list.showRowDetails(event,' + row_o.id + ',\'\')" id="oc3ailab_bot_href_' + row_o.id + '"  target="blank">' + row_o.title + '</a></td>';
            
            let td3 = '<td >' + row_o.details + '</td>';
            let td4 = '<td >' + row_o.source_type + '</td>';
            let td5 = '<td >'+ row_o.dateupdated + '</td>';
            
            
            let td6 = '<td class="oc3ailab_flags_td"><span title="remove" class="dashicons  dashicons-trash" onclick="oc3al_indxed_list.removeIdxRow(event,' + row_o.id + ",'"+this.appSuffix+'\' )"></span></td> ';
            
            tr = tr + td1 + td2 + td3 + td4 + td5+ td6 + '</tr>';
            rows = rows + tr;
        
        }
        tbody.innerHTML = rows;

        this.showPagination(pagidata);
        let totals = document.querySelectorAll(this.totalRows);
        for (let i = 0; i < totals.length; i++) {
            let total = totals[i];
            total.innerHTML = 'Total: ' + res.total + ' items';
        }
    }
    

   deleteIdxRow(oc3aldata) {
        oc3aldata.sendAjax = 1;
        oc3aldata.sendJson = 1;
        this.performRequestCall(this.deleteIdxRowCallbacks(), oc3aldata);
    }
   deleteIdxRowCallbacks() {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessDeleteIdxRow(res),
            ajaxComplete: this.hideLoader
        };
    }
   ajaxSuccessDeleteIdxRow(res){
        console.log('ajaxSuccessDeleteIdxRow');
        console.log(res);
        if (!'result' in res ) {
            return;
        }
        
        if(res.result != 200){
            if('msg' in res){
                this.displayAlert(res.msg );
            }
            return;
        }
        
        let del_row = res.del_row;
        let link_to_delete = document.querySelector("#"+this.tableRowHrefPrefix + del_row);
        if (link_to_delete) {
            link_to_delete.remove();//remove tr
            if('cnt' in res){
                
                let totals = document.querySelectorAll(this.totalRows);
                for (let i = 0; i < totals.length; i++) {
                    let total = totals[i];
                    total.innerHTML = 'Total: ' + res.cnt + ' items';
                }
            }
        }

    }
    
    removeIdxRow(e, row_id) {
        e.preventDefault();
        let wantRemove = confirm(this.messageLogConfirmDelete + ':' + row_id);
        if (!wantRemove) return;

        let oc3aldata = {
            oc3al_row_dellognonce: this.rowDellogNonce,
            action: this.deleteRowsAction,
            id: row_id
        };
        document.querySelector(this.rowPageId).value = 1;
        this.putLoader(this.rowsContainerId, 'left', -70);
        this.deleteIdxRow(oc3aldata);
    }
    
    ajaxSuccessUpdateRow(res) {//Object specific. Override in child classes.

        console.log(res);
        

        if (!('result' in res) || res.result != 200) {
            if('msg' in res){
                this.displayAlert(res.msg);
            }
            return;
        }
        
        if(!(this.sourceRowsProp in res )){
            return;
        }
        
        let srows = this.sourceRowsProp;
        this.rowItems = res[srows];//.source_rows;
        let pagidata = {'page': res.page, 'items_per_page': res.rows_per_page, 'total': res.total};
        //oc3ailab_edited_instruction_id = 0;
        let tbody = document.querySelector('#'+this.tbodyElement + this.appSuffix);
        if (!tbody) {
            return 0;
        }
        tbody.innerHTML = '';
        
        let rows = this.populateTBody();
        tbody.innerHTML = rows;

        this.showPagination(pagidata);
        let totals = document.querySelectorAll(this.totalRows);
        for (let i = 0; i < totals.length; i++) {
            let total = totals[i];
            total.innerHTML = 'Total: ' + res.total + ' items';
        }

    }
    showRowDetails(e,chunk_id){
        e.preventDefault();
        let oc3ailabdata = {chunk_id:chunk_id,oc3al_gpt_loadnonce: this.rowLoadnonce,
            action: 'oc3al_show_indexed_content'};
        oc3ailabdata.sendAjax = 1;
        oc3ailabdata.sendJson = 1;
        this.performRequestCall(this.showDetailsCallbacks(), oc3ailabdata);
    }
    
   showDetailsCallbacks() {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessShowDetails(res),
            ajaxComplete: this.hideLoader
        };
    }
   ajaxSuccessShowDetails(res){
        console.log('ajaxSuccessShowDetails');
        console.log(res);
        if (!'result' in res ) {
            return;
        }
        
        if(res.result != 200){
            if('msg' in res){
                this.displayAlert(res.msg );
            }
            return;
        }
        
        let row_content = res.content;

        document.querySelectorAll('.oc3ailab_modal_content')[0].innerHTML = row_content;
        document.querySelectorAll('.oc3ailab-overlay')[0].style.display = 'block';
        document.querySelectorAll('.oc3ailab_modal')[0].style.display = 'block';
        this.oc3ailabImageCloseModal();
    }
    oc3ailabImageCloseModal() {
        document.querySelectorAll('.oc3ailab_modal_close')[0].addEventListener('click', event => {
            document.querySelectorAll('.oc3ailab_modal_content')[0].innerHTML = '';
            document.querySelectorAll('.oc3ailab-overlay')[0].style.display = 'none';
            document.querySelectorAll('.oc3ailab_modal')[0].style.display = 'none';
        });
    }
}



















function oc3ailabDisablePointerEvents(classes = '') {
    let els = document.querySelectorAll(classes);
    let els_l = els.length;
    for (let i = 0; i < els_l; i++) {
        els[i].style.pointerEvents = 'none';//
    }
}








function oc3ailabShowPagination(data) {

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
    let prev_page_as = document.querySelectorAll('.oc3alprevious.page-numbers');
    let next_page_as = document.querySelectorAll('.oc3alnext.page-numbers');
    for (let i = 0; i < prev_page_as.length; i++) {
        prev_page_a = prev_page_as[i];
        prev_page_a.style.pointerEvents = '';//
        if (show_prev) {
            prev_page_a.style.display = 'inline-block';
        } else {
            prev_page_a.style.display = 'none';
        }
    }

    for (let i = 0; i < next_page_as.length; i++) {
        next_page_a = next_page_as[i];
        next_page_a.style.pointerEvents = '';//
        if (show_next) {

            next_page_a.style.display = 'inline-block';

        } else {
            next_page_a.style.display = 'none';
        }
    }



    let totals = document.querySelectorAll('.oc3ailab_total_instructions');
    for (let i = 0; i < totals.length; i++) {
        let total = totals[i];
        total.innerHTML = 'Total: ' + total_instructions + ' items';
    }
    let page_numbers = document.querySelectorAll('.page-numbers.current');
    for (let i = 0; i < page_numbers.length; i++) {
        let page_number = page_numbers[i];
        page_number.innerHTML = page;
    }
}










function oc3ailabToggleButtons(buttons) {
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


/*config models and general*/

function oc3ailabSetTableContainerHeight() {
    let table_element = document.querySelector('#oc3ailab_instructions');
    if(!table_element){
        return;
    }
    let table_height = table_element.offsetHeight;
    let table_element2 = document.querySelector('#oc3ailab_search_submit');
    if(!table_element2){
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


function oc3ailabSaveGeneral(e) {
    e.preventDefault();
    
    if(!jQuery){
        alert(oc3ailab_jquery_is_not_installed);
        return;
    }
    let genForm = jQuery('#oc3ailab_gen_form');
    let data = genForm.serialize();
    oc3ailabPutGeneralLoader();
    oc3al_performAjax.call(oc3al_general_tab_dynamic, data);

}

function oc3ailabSaveXaiSettings(e) {
    e.preventDefault();
    
    if(!jQuery){
        alert(oc3ailab_jquery_is_not_installed);
        return;
    }
    let genForm = jQuery('#oc3ailab_xai_form');
    let data = genForm.serialize();
    oc3ailabPutGeneralLoader();
    oc3al_performAjax.call(oc3al_xai_tab_dynamic, data);

}


function oc3ailabSaveModels(e) {
    e.preventDefault();
    if(!jQuery){
        alert(oc3ailab_jquery_is_not_installed);
        return;
    }
    let genForm = jQuery('#oc3ailab_models_form');
    let data = genForm.serialize();
    oc3ailabPutModelsLoader();
    oc3al_performAjax.call(oc3al_models_tab_dynamic, data);
}

function oc3ailabPutModelsLoader(){
    let targetelement = document.querySelector('#oc3ailab_refresh_models');// event.target;
    let loader = document.querySelector('.oc3ailab-models-loader');
    
    if(targetelement && loader){
        let parentel = targetelement.parentElement.parentElement;
        let rect = targetelement.getBoundingClientRect();
        if(rect && parentel){
            let parentelrect = parentel.getBoundingClientRect();
            let rght = rect.right - parentelrect.left;
            loader.style.left = (rght+20) + 'px';
        }
    }
}

function oc3ailabPutInstructionsLoader(element_selector,side,distance,loader_selector){

    let targetelement = document.querySelector(element_selector);// '.oc3ailab_button_container.oc3ailab_bloader'
    //let loader = document.querySelector('.oc3ailab-instructions-loader');
    let loader = null;
    if(loader_selector){
        loader = document.querySelector(loader_selector);
    }else{
        loader = document.querySelector('.oc3ailab-instructions-loader');
    }
    if(targetelement && loader){

        let rect = targetelement.getBoundingClientRect();
        let rght = rect.right - rect.left;
        console.log(rect);
        console.log(rght);
        if(rect){
            if(side === 'left'){
                loader.style.left = (Math.round(rect.left) - Math.round(distance)) +  'px';
                loader.style.top = (Math.round(rect.top) - 5) +  'px';
            }
            if(side === 'right'){
                loader.style.left = (Math.round(rect.right) + Math.round(distance)) +  'px';
                loader.style.top = (Math.round(rect.top) - 5) +  'px';
            }
            
        }
        //console.log('left = ' + loader.style.left);
        //console.log('top = ' + loader.style.top);
    }
}

function oc3ailabPutGeneralLoader(){
    let targetelement = document.querySelector('.oc3ailab_gbutton_container.oc3ailab_bloader');// event.target;
    let loader = document.querySelector('.oc3ailab-general-loader');
    if(targetelement && loader){

        let rect = targetelement.getBoundingClientRect();
       
        if(rect){
            loader.style.left =  '200px';

        }
    }
}

function oc3ailabGetModels(event) {
    event.preventDefault();
    
    if (event.keyCode && event.keyCode === 13) {
        return;
    }

    oc3ailabPutModelsLoader();
    
    let oc3aldata = {'oc3al_gpt_confnonce': oc3al_gpt_confnonce};
    oc3aldata['action'] = 'oc3al_gpt_conf_models';

    oc3al_performAjax.call(oc3al_model_list_dynamic, oc3aldata);
}

function oc3ailabShowLoader(loader_selector){

    if(!jQuery){
        return;
        
    }

    if(typeof loader_selector === 'string'){
        jQuery(loader_selector).css('display','grid');
    }else{
        jQuery('.oc3ailab-custom-loader').css('display','grid');
    }
    
}

function oc3ailabHideLoader(){

    if(jQuery){
        jQuery('.oc3ailab-custom-loader').hide();
    }
}

let oc3al_models_tab_dynamic = {
    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {
        
        oc3al_alertResultMessage(res, oc3ailab_message_config_models_error1, oc3ailab_message_config_models_succes1);
        
    },

    ajaxComplete: oc3ailabHideLoader
};

let oc3al_general_tab_dynamic = {
    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {
        
        oc3al_alertResultMessage(res, oc3ailab_message_config_general_error, oc3ailab_message_config_general_succes1);
        
    },

    ajaxComplete: oc3ailabHideLoader
};

let oc3al_xai_tab_dynamic = {
    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {
        
        oc3al_alertResultMessage(res, oc3ailab_message_config_xai_error, oc3ailab_message_config_xai_succes1);
        
    },

    ajaxComplete: oc3ailabHideLoader
};

let oc3al_model_list_dynamic = {
    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {
        if ('result' in res && res.result == 200) {
            if(!jQuery){
                alert(oc3ailab_jquery_is_not_installed);
                return;
            }
            jQuery('#oc3ailab_result_c').val(res.msg);
            let oc3ailab_models = res.models;
            let oc3ailab_expert_models = res.expert_models;
            let oc3ailab_models_container = document.querySelector('#oc3ailab_models_container');
            if (oc3ailab_models_container) {
                oc3ailab_models_container.innerHTML = '';
                for (let modelname in oc3ailab_models) {
                    let modelstatus = oc3ailab_models[modelname];
                    let expert_modelstatus = oc3ailab_expert_models[modelname];
                    let mdiv = document.createElement("div");
                    mdiv.setAttribute("class", "oc3ailab_c_opt");

                    let mcheckb = document.createElement("input");
                    mcheckb.setAttribute("type", "checkbox");
                    if (modelstatus == 1 || modelstatus == 3) {
                        mcheckb.setAttribute("checked", true);
                    }
                    mcheckb.setAttribute("name", 'oc3ailab_models[' + modelname + ']');
                    mcheckb.setAttribute("id", modelname);

                    let mcheckblbl1_edit = document.createElement("label");
                    mcheckblbl1_edit.innerHTML = 'edit';
                    mcheckblbl1_edit.setAttribute("for", modelname);

                    let expert_mcheckb = document.createElement("input");
                    expert_mcheckb.setAttribute("type", "checkbox");
                    if (expert_modelstatus == 1 || expert_modelstatus == 3) {
                        expert_mcheckb.setAttribute("checked", true);
                    }
                    expert_mcheckb.setAttribute("name", 'oc3ailab_expert_models[' + modelname + ']');
                    expert_mcheckb.setAttribute("id", 'expert' + modelname);

                    let mcheckblbl1_exp = document.createElement("label");
                    mcheckblbl1_exp.innerHTML = 'expert';
                    mcheckblbl1_exp.setAttribute("for", 'expert' + modelname);

                    let mcheckblbl1 = document.createElement("label");
                    mcheckblbl1.innerHTML = modelname;

                    oc3ailab_models_container.appendChild(mdiv);

                    mdiv.appendChild(mcheckblbl1);
                    mdiv.appendChild(document.createTextNode(" "));
                    mdiv.appendChild(mcheckb);
                    mdiv.appendChild(document.createTextNode(" "));
                    mdiv.appendChild(mcheckblbl1_edit);
                    mdiv.appendChild(document.createTextNode(" "));
                    mdiv.appendChild(expert_mcheckb);
                    mdiv.appendChild(document.createTextNode(" "));
                    mdiv.appendChild(mcheckblbl1_exp);
                }
            }
        }
        oc3al_alertResultMessage(res, oc3ailab_message_config_models_error2, oc3ailab_message_config_models_succes2);
         
    },

    ajaxComplete: oc3ailabHideLoader
};

function oc3al_alertResultMessage(res, default_error, default_success){
    if (!'result' in res || res.result != 200) {
            if( 'msg' in res){
                alert(res.msg);
            }else{
                alert(default_error);
            }
            return false;
        }
        alert(default_success);
}



function oc3ailabStoreConfig(e) {
    e.preventDefault();

}

function oc3ailab_preventDefault(event){
        if (event.key === "Enter") {
            event.preventDefault();
        }
    }

    function oc3al_performAjax(data) {
        jQuery.ajax({
            url: oc3alaajaxAction,
            type: 'POST',
            dataType: 'json',
            context: this,
            data: data,
            beforeSend: this.ajaxBefore,
            success: this.ajaxSuccess,
            complete: this.ajaxComplete
        });
    }



/* correction metabox */


function oc3ailabMetaSelectInstruction(e, instr_id) {
    e.preventDefault();

    oc3ailab_edited_instruction_id = instr_id;
    let instruction_element = document.querySelector('#oc3ailab_instruction');
    instruction_element.value = oc3ailab_instructions[instr_id]['instruction'];//
    instruction_element.scrollIntoView({behavior: "smooth"});

}

function oc3ailabMetaNextPageIn(e) {
    e.preventDefault();
    let current_page = document.querySelector('#oc3ailab_page').value;
    document.querySelector('#oc3ailab_page').value = (+current_page) + 1;
    oc3ailabDisablePointerEvents('.oc3alnext.page-numbers');

    oc3ailabMetaLoadInstructions();
}

function oc3ailabMetaPrevPageIn(e) {
    e.preventDefault();
    let current_page = document.querySelector('#oc3ailab_page').value;
    document.querySelector('#oc3ailab_page').value = (+current_page) - 1;
    oc3ailabDisablePointerEvents('.oc3alprevious.page-numbers');

    oc3ailabMetaLoadInstructions();
}

function oc3ailabMetaLoadInstructions() {



}





    let oc3al_correct_result_dynamic = {
        ajaxBefore: function () {
            oc3ailabShowLoader();
        },

        ajaxSuccess: function (res) {
            if ('result' in res && res.result == 200) {
                jQuery('#oc3ailab_result_c').val(res.msg);
            } else if ('result' in res && res.result == 404) {
                jQuery('#oc3ailab_result_c').val(res.msg);
            }
        },

        ajaxComplete: function () {
            oc3ailabHideLoader();
        }
    };

    let oc3al_generate_result_dynamic = {
        ajaxBefore: function () {
            oc3ailabShowLoader();
        },

        ajaxSuccess: function (res) {
            if ('result' in res && res.result == 200) {
                jQuery('#oc3ailab_response_e').val(res.msg);
            } else if ('result' in res && res.result == 404) {
                jQuery('#oc3ailab_response_e').val(res.msg);
            }
        },

        ajaxComplete: function () {
            oc3ailabHideLoader();
        }
    };


function oc3ailabMetaLoadInstructionsSearch(e) {
    e.preventDefault();
    document.querySelector('#oc3ailab_page').value = 0;
    oc3ailabMetaLoadInstructions();
}

function oc3ailabMetaClearSearch(e) {
    e.preventDefault();
    let search = document.querySelector('#oc3ailab_search');
    if (search && search.value.length > 0) {
        search.value = '';
        document.querySelector('#oc3ailab_page').value = 0;
        oc3ailabMetaLoadInstructions();

    }
}

function oc3ailabMetaClearText(e,elementid){
    e.preventDefault();
    let tarea = document.querySelector('#'+elementid);
    if(!tarea){
        return;
    }
    tarea.value = '';

}

function oc3ailabMetaCopyToClipboard(e,elementid){
    e.preventDefault();
    let tarea = document.querySelector('#'+elementid);
    if(!tarea){
        return;
    }
    let lxt = tarea.value;
    if (!navigator.clipboard) {
        return;
    }
    
    navigator.clipboard.writeText(lxt).then(function() {
    alert(oc3ailab_copy_clipboard_sucess);
  }, function(err) {
    alert(oc3ailab_copy_clipboard_fail + ': '+ err);
  });
  
}




function oc3ailabMetaSearchKeyUp(e) {
    e.preventDefault();
    if (e.key === 'Enter' || e.keyCode === 13) {
        document.querySelector('#oc3ailab_page').value = 0;
        oc3ailabMetaLoadInstructions();

    }

}


/*Metabox  Generate tab functions */


    
    let oc3ailab_radion_gen = 2;
    let oc3ailab_radion_lst2 = ['Deleted', 'User'];
    function oc3ailabAddField(plusElement) {

        let displayButton = document.querySelector("#oc3ailab_response_td");
        let tbody = document.querySelector('#oc3ailab_expert_tbody');

        let oc3aliaia_cur_role = 'User';
        // creating the div container.
        for (let i = oc3ailab_radion_gen - 1; i > 0; i--) {
            if (oc3ailab_radion_lst2[i] === 'User') {
                oc3aliaia_cur_role = 'Assistant';
                break;
            }
            if (oc3ailab_radion_lst2[i] === 'Assistant') {
                oc3aliaia_cur_role = 'User';
                break;
            }

        }

        let tr = document.createElement("tr");
        tr.setAttribute("class", "oc3ailab_field");

        let td = document.createElement("td");
        td.setAttribute("colspan", "3");
        // Creating the textarea element.

        let radiodiv = document.createElement("div");

        radiodiv.setAttribute("class", "oc3ailab_halfscreen");

        let radiolbl1 = document.createElement("label");
        radiolbl1.innerHTML = oc3ailab_generate_assistant;

        let radioel1 = document.createElement("input");
        radioel1.setAttribute("type", "radio");
        radioel1.setAttribute("class", "oc3ailab_act");
        radioel1.setAttribute("name", "oc3ailab_actor" + oc3ailab_radion_gen);
        radioel1.setAttribute("id", "oc3ailab_actor_ae_" + oc3ailab_radion_gen);
        radioel1.setAttribute("id_gen_val", oc3ailab_radion_gen);
        radioel1.setAttribute("value", "Assistant");
        radioel1.setAttribute("onchange", "oc3ailabRadioChange(" + oc3ailab_radion_gen + ", 'ae')");

        if (oc3aliaia_cur_role === 'Assistant') {
            radioel1.setAttribute("checked", true);
        }
        radiolbl1.setAttribute("for", "oc3ailab_actor_ae_" + oc3ailab_radion_gen);

        let radiodiv2 = document.createElement("div");
        radiodiv2.setAttribute("class", "oc3ailab_halfscreen");
        let radiolbl2 = document.createElement("label");
        radiolbl2.innerHTML = oc3ailab_generate_user;
        let radioel2 = document.createElement("input");
        radioel2.setAttribute("type", "radio");
        radioel2.setAttribute("class", "oc3ailab_act");
        radioel2.setAttribute("name", "oc3ailab_actor" + oc3ailab_radion_gen);
        radioel2.setAttribute("id", "oc3ailab_actor_ue_" + oc3ailab_radion_gen);
        radioel2.setAttribute("id_gen_val", oc3ailab_radion_gen);
        radioel2.setAttribute("value", "User");
        radioel2.setAttribute("onchange", "oc3ailabRadioChange(" + oc3ailab_radion_gen + ", 'ue')");

        if (oc3aliaia_cur_role === 'User') {
            radioel2.setAttribute("checked", true);
        }
        radiolbl2.setAttribute("for", "oc3ailab_actor_ue_" + oc3ailab_radion_gen);

        let textareadiv = document.createElement("div");//
        textareadiv.setAttribute("class", "oc3ailab_2actor");

        let textarea = document.createElement("textarea");

        textarea.setAttribute("name", "oc3ailab_message_e_" + oc3ailab_radion_gen);
        textarea.setAttribute("id", "oc3ailab_message_e_" + oc3ailab_radion_gen);

        // Creating the textarea element.

        let plusminusdiv = document.createElement("div");//
        plusminusdiv.setAttribute("class", "oc3ailab_actor");
        // Creating the plus span element.
        let plus = document.createElement("span");
        plus.setAttribute("onclick", "oc3ailabAddField(this)");
        let plusText = document.createTextNode("+");
        plus.appendChild(plusText);

        // Creating the minus span element.
        let minus = document.createElement("span");
        minus.setAttribute("onclick", "oc3ailabRemoveField(this," + oc3ailab_radion_gen + ")");
        let minusText = document.createTextNode("-");
        minus.appendChild(minusText);

        // Adding the elements to the DOM.
        tbody.insertBefore(tr, displayButton);
        tr.appendChild(td);


        radiodiv.appendChild(radioel1);
        radiodiv.appendChild(radiolbl1);
        td.appendChild(radiodiv);


        radiodiv2.appendChild(radioel2);
        radiodiv2.appendChild(radiolbl2);
        td.appendChild(radiodiv2);

        textareadiv.appendChild(textarea);
        td.appendChild(textareadiv);

        plusminusdiv.appendChild(plus);
        plusminusdiv.appendChild(minus);
        td.appendChild(plusminusdiv);




        // Un hiding the minus sign.
        plusElement.nextElementSibling.style.display = "inline-block"; // the minus sign
        // Hiding the plus sign.
        plusElement.style.display = "none"; // the plus sign

        oc3ailab_radion_lst2[oc3ailab_radion_gen] = oc3aliaia_cur_role;
        oc3ailab_radion_gen += 1;
    }

    function oc3ailabRadioChange(gen_id, suffix) {

        let el_id = 'oc3ailab_actor_' + suffix + '_' + gen_id;
        let el_clicked = document.querySelector('#' + el_id);
        if (el_clicked) {
            let e_c_value = el_clicked.value;
            console.log(e_c_value);
            oc3ailab_radion_lst2[gen_id] = e_c_value;
            console.log(oc3ailab_radion_lst2);

        }

    }

    function oc3ailabRemoveField(minusElement, rmidx) {
        minusElement.parentElement.parentElement.parentElement.remove();
        oc3ailab_radion_lst2[rmidx] = 'Deleted';
        console.log(oc3ailab_radion_lst2);
    }


/* config chatbot*/
/*general tab*/
function oc3ailabSaveChatbotGeneral(e) {
    e.preventDefault();
    
    if(!jQuery){
        alert(oc3ailab_jquery_is_not_installed);
        return;
    }
    let genForm = jQuery('#oc3ailab_chatbot_gen_form');
    let data = genForm.serialize();
    oc3ailabPutChatbotGeneralLoader();
    oc3al_performAjax.call(oc3al_chatbot_general_tab_dynamic, data);

}

function oc3ailabPutChatbotGeneralLoader(){
    let targetelement = document.querySelector('.oc3ailab_gbutton_container.oc3ailab_bloader');// event.target;
    let loader = document.querySelector('.oc3ailab-general-loader');
    if(targetelement && loader){

        let rect = targetelement.getBoundingClientRect();
       
        if(rect){
            loader.style.left =  '200px';

        }
    }
}

let oc3al_chatbot_general_tab_dynamic = {
    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {
        
        oc3al_alertResultMessage(res, oc3ailab_message_config_general_error, oc3ailab_message_config_general_succes1);
        
    },

    ajaxComplete: oc3ailabHideLoader
};

/*styles tab*/
function oc3ailabSaveChatbotStyles(e) {
    e.preventDefault();
    
    if(!jQuery){
        alert(oc3ailab_jquery_is_not_installed);
        return;
    }
    let genForm = jQuery('#oc3ailab_styles_form');
    let data = genForm.serialize();
    oc3ailabPutChatbotStylesLoader();
    oc3al_performAjax.call(oc3al_chatbot_styles_tab_dynamic, data);

}

function oc3ailabPutChatbotStylesLoader(){
    let targetelement = document.querySelector('.oc3ailab_gbutton_container.oc3ailab_bloader');// event.target;
    let loader = document.querySelector('.oc3ailab-general-loader');
    if(targetelement && loader){

        let rect = targetelement.getBoundingClientRect();
       
        if(rect){
            loader.style.left =  '200px';

        }
    }
}

let oc3al_chatbot_styles_tab_dynamic = {
    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {
        
        oc3al_alertResultMessage(res, oc3ailab_message_config_styles_error, oc3ailab_message_config_styles_succes1);
        
    },

    ajaxComplete: oc3ailabHideLoader
};

//Working with bot log records
let oc3al_log_page_id = '#oc3ailab_page_log';
let oc3al_logs_per_page_id = '#logs_per_page';

let oc3al_toggle_selectedlog_result_dynamic = {
    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {

        if (!'result' in res || res.result != 200) {

            return;

        }
        //update appropriate row in table
        let new_selection = res.new_selection;
        let modified_instruction_id = new_selection.id;
        let modified_instruction_id_str = modified_instruction_id + '';


        let oc3ailab_type_instr_disabled = document.querySelector('#oc3ailab_selected_span_' + modified_instruction_id);
        if (!oc3ailab_type_instr_disabled) {
            return;
        }
        let oc3ailab_instr_href = document.querySelector('#oc3ailab_selected_href_' + modified_instruction_id);
        if (!oc3ailab_instr_href) {
            return;
        }
        oc3ailab_log_infos[modified_instruction_id_str]['selected'] = new_selection.selected;

        let oc3ailab_tr = oc3ailab_instr_href.parentElement.parentElement;

        if (new_selection.selected === 1) {
            oc3ailab_type_instr_disabled.innerHTML = 'selected';
            oc3ailab_tr.classList.add("oc3ailab_selected_text");
            let insert_icon = oc3ailab_tr.querySelector('span.dashicons-insert');
            if (insert_icon) {
                insert_icon.classList.add('dashicons-remove');
                insert_icon.classList.remove('dashicons-insert');
            }
            
        } else {
            oc3ailab_type_instr_disabled.innerHTML = '';
            oc3ailab_tr.classList.remove("oc3ailab_selected_text");
            let remove_icon = oc3ailab_tr.querySelector('span.dashicons-remove');
            if (remove_icon) {
                remove_icon.classList.add('dashicons-insert');
                remove_icon.classList.remove('dashicons-remove');
            }
        }
    },

    ajaxComplete: oc3ailabHideLoader
};


function oc3ailabLoadLogsE(e) {
    e.preventDefault();
    document.querySelector(oc3al_log_page_id).value = 0;
    oc3ailabLoadLogs('#oc3ailab_container','right',-70);
}

function oc3ailabLoadLogs(element_selector,side,distance) {//side can have 
    //values: left , right; distance in pixels

    let oc3aldata = {'oc3al_gpt_loadnonce': oc3al_gpt_loadnonce};
    oc3aldata['action'] = 'oc3al_gpt_load_log';
    oc3aldata['logs_per_page'] = document.querySelector(oc3al_logs_per_page_id).value;
    oc3aldata['search'] = document.querySelector('#oc3ailab_search').value;
    oc3aldata['page'] = document.querySelector(oc3al_log_page_id).value;
    oc3ailabPutInstructionsLoader(element_selector,side,distance);
    oc3al_performAjax.call(oc3al_load_log_result, oc3aldata);

}


let oc3al_load_log_result = {

    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {

        if (!'result' in res || res.result != 200) {
            return;
        }
        let pagidata = {'page': res.page, 'items_per_page': res.logs_per_page, 'total': res.total};//

        //update appropriate row in table
        let oc3ailab_logs = res.log_records;

        let tbody = document.querySelector('#oc3ailab-the-list');
        if (!tbody) {
            return 0;
        }
        tbody.innerHTML = '';
        let rows = '';
        for (let idx in oc3ailab_logs) {
            let log_o = oc3ailab_logs[idx];
            let tr = '<tr class="';
            if (log_o.selected === '1') {
                tr += 'oc3ailab_selected_text';
            }
            tr += '">';
            let td1 = '<td class="id_column">' + log_o.id + '</td>';
            let td2 = '<td><a href="#" onclick="oc3ailabShowRecord(event,' + log_o.id + ' )" id="oc3ailab_selected_href_' + log_o.id + '">' + log_o.preview + '</a></td>';
          
            let td3 = '<td class="mvertical"><span id="oc3ailab_type_instr_span_' + log_o.id + '">' + log_o.visitor_info + '</span></td>';
            
            let td4 = '<td class=""><span id="oc3ailab_selected_span_' + log_o.id + '">' + log_o.chat_info + '</span></td>';
            let td5 = '<td class="oc3ailab_user mvertical"><span>' + log_o.created + '</span></td>';
            let td6 = '<td class="oc3ailab_flags_td"> ';//<span title="edit" class="dashicons dashicons-edit" onclick="oc3ailabEditInstruction(event,' + log_o.id + ')"></span>
            if (log_o.selected === '1') {
                td6 += '<span title="unselect" class="dashicons dashicons-remove" onclick="oc3ailabLogSelectRow(event,' + log_o.id + ')"></span> ';
            } else {
                td6 += '<span title="select" class="dashicons dashicons-insert" onclick="oc3ailabLogSelectRow(event,' + log_o.id + ')"></span> ';
            }
            td6 += '<span title="remove" class="dashicons dashicons-trash"  onclick="oc3ailabLogsRemoveRow(event,' + log_o.id + ')"></span></td>';
            tr = tr + td1 + td2 + td3 + td4 + td5 + td6 + '</tr>';
            rows = rows + tr;
        }
        tbody.innerHTML = rows;

        oc3ailabShowPagination(pagidata);
        let totals = document.querySelectorAll('.oc3ailab_total_instructions');
        for (let i = 0; i < totals.length; i++) {
            let total = totals[i];
            total.innerHTML = 'Total: ' + res.total + ' items';
        }

        let new_table_container_height = oc3ailabSetTableContainerHeight();//
        if (new_table_container_height > oc3ailab_instruction_table_height) {
            oc3ailab_instruction_table_height = new_table_container_height;
            let  tbl_div = document.querySelector('#oc3ailab_container');
            if (tbl_div) {
                tbl_div.style.height = oc3ailab_instruction_table_height + 'px';
            }
        }
        oc3ailab_log_messages = res.js_logmessages;
        oc3ailab_log_infos = res.js_loginfos;
        
        let oc3al_thread_info = document.querySelector('#oc3al_bot_thread_info');
        let oc3al_thread_history = document.querySelector('#oc3al_bot_thread_history');
        oc3al_thread_info.innerHTML = '<div class="oc3al-history" style="display: flex; flex-direction: column; margin-bottom: 5px;"><span>No data</span></div>';
        oc3al_thread_history.innerHTML = '<div class="oc3al-history" style="display: flex; flex-direction: column; margin-bottom: 5px;"><span>No data</span></div>';
        
    },

    ajaxComplete: oc3ailabHideLoader
};


let oc3al_delete_log = {

    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {

        if (!'result' in res ) {
            return;
        }
        
        if(res.result === 10){
            alert(res.msg + ' '+'only admin has acces to this operation');
            return;
        }
        
        let del_log = res.del_log;

        let link_to_delete = document.querySelector('#oc3ailab_selected_href_' + del_log);
        if (link_to_delete) {
            link_to_delete.parentElement.parentElement.remove();
        }
        delete oc3ailab_log_messages[del_log];
        delete oc3ailab_log_infos[del_log];
        oc3ailabLoadLogs('#oc3ailab_container','left',-70);



    },

    ajaxComplete: oc3ailabHideLoader
};

function oc3ailabNextLogPage(e) {
    e.preventDefault();
    let current_page = document.querySelector(oc3al_log_page_id).value;
    document.querySelector(oc3al_log_page_id).value = (+current_page) + 1;
    oc3ailabDisablePointerEvents('.oc3alnext.page-numbers');

    oc3ailabLoadLogs('#oc3ailab_container','left',-70);
}

function oc3ailabChangeLogPerPage(el) {
    document.querySelector(oc3al_log_page_id).value = 0;
    oc3ailabLoadLogs('#oc3ailab_container','left',-70);
}

function oc3ailabPrevLogPage(e) {
    e.preventDefault();
    let current_page = document.querySelector(oc3al_log_page_id).value;
    document.querySelector(oc3al_log_page_id).value = (+current_page) - 1;
    oc3ailabDisablePointerEvents('.oc3alprevious.page-numbers');

    oc3ailabLoadLogs('#oc3ailab_container','left',-70);
}

function oc3ailabSearchLogKeyUp(e) {
    e.preventDefault();
    if (e.key === 'Enter' || e.keyCode === 13) {
        document.querySelector(oc3al_log_page_id).value = 0;
        oc3ailabLoadLogs('.oc3ailab_button_container.oc3ailab_bloader');
    }

}


function oc3ailabLogsClearSearch(e) {
    e.preventDefault();
    let search = document.querySelector('#oc3ailab_search');
    if (search) {
        search.value = '';
        document.querySelector(oc3al_log_page_id).value = 0;
        oc3ailabLoadLogs('#oc3ailab_container','right',-70);

    }
}

function oc3ailabLogsRemoveRow(e, log_id) {

    e.preventDefault();
    let wantremove = confirm(oc3al_message_log_confirm_delete + ':' + log_id);
    if (!wantremove) {
        return 0;
    }

    //check input fields before store instruction
    let oc3aldata = {'oc3al_bot_dellognonce': oc3al_bot_dellognonce};
    oc3aldata['action'] = 'oc3al_gpt_delete_log';
    oc3aldata['id'] = log_id;
    document.querySelector('#oc3ailab_page_log').value = 1;
    oc3ailabPutInstructionsLoader('#oc3ailab_container','left',-70);
    oc3al_performAjax.call(oc3al_delete_log, oc3aldata);

}


function oc3ailabLogSelectRow(e, instr_id) {
    e.preventDefault();

    //check input fields before store instruction
    let oc3aldata = {'oc3al_gpt_toggleselectionnonce': oc3ailab_toggleselectionnonce};
    oc3aldata['action'] = 'oc3al_gpt_toggle_selectionlog';
    oc3aldata['id'] = instr_id;



    oc3al_performAjax.call(oc3al_toggle_selectedlog_result_dynamic, oc3aldata);

}



let oc3al_changemode_log = {

    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {

        if (!'cd' in res ) {
            return;
        }
        console.log(res);
        let oc3ailab_turn_log = document.querySelector('#oc3ailab_turn_log');
        if(!oc3ailab_turn_log ){
            return;
        }
        
        if(res.cd == 1){
            oc3ailab_turn_log.innerHTML = oc3al_bot_turnon_msg;
        }else{
            oc3ailab_turn_log.innerHTML = oc3al_bot_turnoff_msg;
        }

    },

    ajaxComplete: oc3ailabHideLoader
};



function oc3ailabLogConversation(allowlog) {
    let oc3aldata = {'oc3al_changemode_lognonce': oc3al_changemode_lognonce};
    oc3aldata['action'] = 'oc3al_bot_switchlogmode';
    oc3aldata['allow'] = allowlog;
    
    oc3al_performAjax.call(oc3al_changemode_log, oc3aldata);
}

let oc3al_bot_logtext = {

    ajaxBefore: oc3ailabShowLoader,

    ajaxSuccess: function (res) {

        if (!'cd' in res ) {
            return;
        }
        console.log(res);
    },

    ajaxComplete: oc3ailabHideLoader
};

function oc3ailabLogText(logtext) {
    let oc3aldata = {'oc3al_changemode_lognonce': oc3al_changemode_lognonce};
    oc3aldata['action'] = 'oc3al_bot_logtext';
    oc3aldata['oc3al_text'] = logtext;
    
    oc3al_performAjax.call(oc3al_bot_logtext, oc3aldata);
}


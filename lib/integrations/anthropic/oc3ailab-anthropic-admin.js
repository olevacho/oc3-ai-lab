


class Oc3ailabAnthropicConfigManager {

    constructor(options) {
        
        this.initialize();
    }

    initialize() {
        
    }

    saveAnthropicSettings(e) {
        
        e.preventDefault();

        if(!jQuery){
            alert(oc3ailab_jquery_is_not_installed);
            return;
        }
        let genForm = jQuery('#oc3ailab_anthropic_form');
        let data = genForm.serialize();
        //oc3ailabPutGeneralLoader();

        this.performAjax(this.saveConfigCallbacks(), data);

    }
    
    saveConfigCallbacks() {
        return {
            ajaxBefore: this.showLoader,
            ajaxSuccess: res => this.ajaxSuccessUpdateConfig(res),
            ajaxComplete: this.hideLoader
        };
    }
    
    ajaxSuccessUpdateConfig(res){
        console.log('ajaxSuccessUpdateConfig');
        console.log(res);
        if (!('result' in res) ) {
            return;
        }
        
        this.displayAlert('Config updated!');
        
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

    displayAlert(msg){
        alert(msg);
    }

}


function anthropicOnChangeProvider(bot_options){
    //alert('Hi, I am Anthropic');
    if('model_custom' in bot_options){
        //oc3ailab_chatbot_chat_model_anthropic
        let select = document.querySelector('#oc3ailab_chatbot_chat_model_anthropic' );
        if(select){
        	select.value = bot_options['model_custom'];
        }
        let temperature = document.querySelector('#oc3ailab_chatbot_chat_temperature_anthropic' );
        if(select){
        	temperature.value = bot_options['chat_temperature'];
        }
        let mtokens = document.querySelector('#oc3ailab_chatbot_max_tokens_anthropic' );
        if(select){
        	mtokens.value = bot_options['max_tokens'];
        }
        console.log('oc3ailab_chatbot_chat_model_anthropic changed');
    }
}

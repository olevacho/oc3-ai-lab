let oc3ailabImage = {  
  oc3ailabNumberImages: null,
  oc3ailabImageSaveBtn:null,
  oc3ailabImageGenerateBtn:null,
  oc3ailabImageConvertBar:null,
  oc3ailabImageLoading:null,
  oc3ailabImageGrid:null,
  /*oc3ailabImageSelectAll:null,*/
  oc3ailabStartTime:null,
  oc3ailabImageMessage:null,
  oc3ailabImageGenerated:null,
  init: function(){
      that = this;
      oc3ailabImageForm = document.querySelector("#oc3ailab_img_gen_form");
      this.oc3ailabImageGenerated = oc3ailabImageForm.getElementsByClassName('image-generated')[0];
            this.oc3ailabImageGrid = oc3ailabImageForm.getElementsByClassName('image-grid')[0];
            this.oc3ailabImageLoading = oc3ailabImageForm.getElementsByClassName('image-generate-loading')[0];
            this.oc3ailabImageSaveBtn = oc3ailabImageForm.getElementsByClassName('image-generator-save')[0];
            this.oc3ailabImageMessage = oc3ailabImageForm.getElementsByClassName('oc3ailab_message')[0];
            this.oc3ailabImageConvertBar = oc3ailabImageForm.getElementsByClassName('oc3ailab-convert-bar')[0];
            this.oc3ailabNumberImages = oc3ailabImageForm.querySelector('select[name=oc3ailab_images_count]');
            this.oc3ailabImageGenerateBtn = oc3ailabImageForm.querySelector('#oc3ailab_submit');

            
        oc3ailabImageForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var form_action = oc3ailabImageForm.querySelectorAll('input[name=action]')[0].value;
                
                var num_images = parseInt(that.oc3ailabNumberImages.value);
                if (num_images > 0) {
                        let imgform = new FormData(oc3ailabImageForm);
                        let urlpars = new URLSearchParams(imgform);
                        let queryString = urlpars.toString();
                        that.oc3ailabImageSaveBtn.style.display = 'none';
                        oc3ailabImageLoadingEffect(that.oc3ailabImageGenerateBtn);
                        that.oc3ailabImageConvertBar.style.display = 'none';
                        that.oc3ailabImageLoading.style.display = 'flex';
                        that.oc3ailabImageGrid.innerHTML = '';
                        //that.oc3ailabImageSelectAll.style.display = 'none';
                        let oc3ailabImageError = document.getElementsByClassName('oc3ailab-image-error');
                        if (oc3ailabImageError.length) {
                            oc3ailabImageError[0].remove();
                        }
                        
                        that.oc3ailabStartTime = new Date();
                        that.image_generator(queryString, 1, num_images, false, form_action);


                } else {
                    alert(oc3ailabParams.languages.error_image);
                }
                return false;
            });
            this.oc3ailabImageSaveBtn.addEventListener('click', function (e) {
                var items = [];
                document.querySelectorAll('.oc3ailab-image-item input[type=checkbox]').forEach(function (item) {
                    if (item.checked) {
                        items.push(item.getAttribute('data-id'));
                    }
                });
                if (items.length) {
                    that.oc3ailabImageConvertBar.style.display = 'block';
                    that.oc3ailabImageConvertBar.classList.remove('oc3ailab_error');
                    that.oc3ailabImageConvertBar.getElementsByTagName('small')[0].innerHTML = '0/' + items.length;
                    that.oc3ailabImageConvertBar.getElementsByTagName('span')[0].style.width = 0;
                    that.oc3ailabImageMessage.innerHTML = '';
                    oc3ailabImageLoadingEffect(that.oc3ailabImageSaveBtn,'.oc3ailab-img-loader2');
                    that.save_image(items, 0);
                } else {
                    alert(oc3ailabParams.languages.select_save_error);
                }
            });
  },
  image_generator : function(data, start, max, multi_steps,form_action){
        let that = this;
        const xhttp = new XMLHttpRequest();
        xhttp.open('POST', oc3ailabParams.ajax_url);
        xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        
        
        xhttp.send(data);
        xhttp.onreadystatechange = function(oEvent) {
            if (xhttp.readyState === 4) {
                if (xhttp.status === 200) {
                    var oc3ailab_response = this.responseText;
                    res = JSON.parse(oc3ailab_response);
                    if(res.status === 'success'){
                        for(var idx = 0; idx < res.imgs.length; idx++){
                            let idImageBox = idx;
                            if(multi_steps){
                                idImageBox = start -1;
                            }
                            var img = res.imgs[idx];
                            var html = '<div id="oc3ailab-image-item-'+idImageBox+'" class="oc3ailab-image-item oc3ailab-image-item-'+idx+'" data-id="'+idImageBox+'">';
                            if(oc3ailabParams.logged_in === '1') {
                                html += '<label><input data-id="' + idImageBox + '" class="oc3ailab-image-item-select" type="checkbox" name="image_url" value="' + img + '"></label>';
                            }
                            html += '<input value="'+res.title+'" class="oc3ailab-image-item-alt" type="hidden" name="image_alt">';
                            html += '<input value="'+res.title+'" class="oc3ailab-image-item-title" type="hidden" name="image_title">';
                            html += '<input value="'+res.title+'" class="oc3ailab-image-item-caption" type="hidden" name="image_caption">';
                            html += '<input value="'+res.title+'" class="oc3ailab-image-item-description" type="hidden" name="image_description">';
                            html += '<img  onclick="oc3ailabImage.imageZoom(' + idImageBox + ')" src="' + img + '">';
                            html += '</div>';
                            that.oc3ailabImageGrid.innerHTML += html;
                        }
                        if(multi_steps){
                            if(start === max){
                                oc3ailabImageRmLoading(that.oc3ailabImageGenerateBtn);
                                //that.oc3ailabImageSelectAll.classList.remove('selectall')
                                //that.oc3ailabImageSelectAll.innerHTML = oc3ailabSelectAllText;
                                //that.oc3ailabImageSelectAll.style.display = 'block';
                                that.oc3ailabImageLoading.style.display = 'none';
                                that.oc3ailabImageSaveBtn.style.display = 'block';
                            }
                            else{
                                that.image_generator(data, start+1, max, multi_steps,form_action)
                            }
                        }
                        else{
                            if(form_action === 'oc3ailab_image_generator'){
                                let endTime = new Date();
                                let timeDiff = endTime - that.oc3ailabStartTime;
                                timeDiff = timeDiff/1000;
                                data += '&action=oc3ailab_image_log&duration='+timeDiff+'&_wpnonce_image_log='+oc3ailabImageNonce+'';
                                const xhttp = new XMLHttpRequest();
                                xhttp.open('POST', oc3ailabParams.ajax_url);
                                xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
                                xhttp.send(data);
                                xhttp.onreadystatechange = function (oEvent) {
                                    if (xhttp.readyState === 4) {

                                    }
                                }
                            }
                            oc3ailabImageRmLoading(that.oc3ailabImageGenerateBtn);
                            //that.oc3ailabImageSelectAll.classList.remove('selectall');
                            //that.oc3ailabImageSelectAll.style.display = 'block';
                            that.oc3ailabImageLoading.style.display = 'none';
                            that.oc3ailabImageSaveBtn.style.display = 'block';
                        }
                    }
                    else{
                        oc3ailabImageRmLoading(that.oc3ailabImageGenerateBtn);
                        that.oc3ailabImageLoading.style.display = 'none';
                        let errorMessage = document.createElement('div');
                        errorMessage.style.color = '#f00';
                        errorMessage.classList.add('oc3ailab-image-error');
                        errorMessage.innerHTML = res.msg;
                        that.oc3ailabImageGenerated.prepend(errorMessage);
                        setTimeout(function (){
                            errorMessage.remove();
                        },3000);
                    }
                }
                else{
                    that.oc3ailabImageLoading.style.display = 'none';
                    oc3ailabImageRmLoading(that.oc3ailabImageGenerateBtn);
                    alert('Something went wrong');
                }
                
            }
        }
        
    

    },
    
        save_image : function(items,start){
        let that = this;
        if(start >= items.length){
            that.oc3ailabImageConvertBar.getElementsByTagName('small')[0].innerHTML = items.length+'/'+items.length;
            that.oc3ailabImageConvertBar.getElementsByTagName('span')[0].style.width = '100%';
            that.oc3ailabImageMessage.innerHTML = oc3ailabParams.languages.save_image_success;
            oc3ailabImageRmLoading(that.oc3ailabImageSaveBtn,'.oc3ailab-img-loader2');
            setTimeout(function (){
                that.oc3ailabImageMessage.innerHTML = '';
            },4000)
        }
        else{
            var id = items[start];
            var item = document.getElementById('oc3ailab-image-item-'+id);
            var data = 'action=oc3ailab_save_image_media';
            data += '&image_alt='+item.querySelectorAll('.oc3ailab-image-item-alt')[0].value;
            data += '&image_title='+item.querySelectorAll('.oc3ailab-image-item-title')[0].value;
            data += '&image_caption='+item.querySelectorAll('.oc3ailab-image-item-caption')[0].value;
            data += '&image_description='+item.querySelectorAll('.oc3ailab-image-item-description')[0].value;
            data += '&image_url='+encodeURIComponent(item.querySelectorAll('.oc3ailab-image-item-select')[0].value);
            data +='&nonce='+oc3ailabImageSaveNonce;
            const xhttp = new XMLHttpRequest();
            xhttp.open('POST', oc3ailabParams.ajax_url);
            xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
            xhttp.send(data);
            xhttp.onreadystatechange = function(oEvent) {
                if (xhttp.readyState === 4) {
                    if (xhttp.status === 200) {
                        var oc3ailab_response = this.responseText;
                        res = JSON.parse(oc3ailab_response);
                        if(res.status === 'success'){
                            var currentPos = start+1;
                            var percent = Math.ceil(currentPos*100/items.length);
                            that.oc3ailabImageConvertBar.getElementsByTagName('small')[0].innerHTML = currentPos+'/'+items.length;
                            that.oc3ailabImageConvertBar.getElementsByTagName('span')[0].style.width = percent+'%';
                            that.save_image(items, start+1);
                        }
                        else{
                            that.oc3ailabImageConvertBar.classList.add('oc3ailab_error');
                            oc3ailabImageRmLoading(that.oc3ailabImageSaveBtn,'.oc3ailab-img-loader2');
                            alert(res.msg);
                        }
                    } else {
                        alert(oc3ailabParams.languages.wrong);
                        that.oc3ailabImageConvertBar.classList.add('oc3ailab_error');
                        oc3ailabImageRmLoading(that.oc3ailabImageSaveBtn);
                    }
                }
                
                document.querySelectorAll('.oc3ailab_modal_content')[0].innerHTML = '';
                let lngth = 'length';
                let oc3ailab_overlay = document.querySelectorAll('.oc3ailab-overlay');
                console.log(typeof oc3ailab_overlay);
                if(oc3ailab_overlay &&  lngth in oc3ailab_overlay && oc3ailab_overlay.length > 0){
                    oc3ailab_overlay[0].style.display = 'none';
                }
                let oc3ailab_modal = document.querySelectorAll('.oc3ailab_modal');
                if(oc3ailab_modal && lngth in oc3ailab_modal && oc3ailab_modal.length > 0){
                    oc3ailab_modal[0].style.display = 'none';
                }
                
            }
        }
    },
    imageZoom: function (id){
        var item = document.getElementById('oc3ailab-image-item-'+id);
        var alt = item.querySelectorAll('.oc3ailab-image-item-alt')[0].value;
        var title = item.querySelectorAll('.oc3ailab-image-item-title')[0].value;
        var caption = item.querySelectorAll('.oc3ailab-image-item-caption')[0].value;
        var description = item.querySelectorAll('.oc3ailab-image-item-description')[0].value;
        var url = item.querySelectorAll('input[type=checkbox]')[0].value;
        document.querySelectorAll('.oc3ailab_modal_content')[0].innerHTML = '';
        document.querySelectorAll('.oc3ailab-overlay')[0].style.display = 'block';
        document.querySelectorAll('.oc3ailab_modal')[0].style.display = 'block';
        document.querySelectorAll('.oc3ailab_modal_title')[0].innerHTML = oc3ailabParams.languages.edit_image;
        var html = '<div class="oc3ailab_grid_form">';
        html += '<div class="oc3ailab_grid_form_2"><img src="'+url+'" style="width: 100%"></div>';
        html += '<div class="oc3ailab_grid_form_1">';
        html += '<p><label>'+oc3ailabParams.languages.alternative+'</label><input type="text" class="oc3ailab_edit_item_alt" style="width: 100%" value="'+alt+'"></p>';
        html += '<p><label>'+oc3ailabParams.languages.title+'</label><input type="text" class="oc3ailab_edit_item_title" style="width: 100%" value="'+title+'"></p>';
        html += '<p><label>'+oc3ailabParams.languages.caption+'</label><input type="text" class="oc3ailab_edit_item_caption" style="width: 100%" value="'+caption+'"></p>';
        html += '<p><label>'+oc3ailabParams.languages.description+'</label><textarea class="oc3ailab_edit_item_description" style="width: 100%">'+description+'</textarea></p>';
        html += '<p><div class="oc3ailab-custom-loader oc3ailab-modal-loader" style="display: none;"></div></p>';
        html += '<button onclick="oc3ailabSaveImageData('+id+')" data-id="'+id+'" class="button button-primary oc3ailab_edit_image_save" type="button">'+oc3ailabParams.languages.save+'</button>';
        html += '</div>';
        html += '</div>';
        document.querySelectorAll('.oc3ailab_modal_content')[0].innerHTML = html;
        oc3ailabImageCloseModal();
    }
    }
    
    window['oc3ailabImage'] = oc3ailabImage.init();
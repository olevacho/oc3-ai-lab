<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$dropdown_images = OC3AiLab_ImageUtils::getSettings();
?>
                    <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Settings', 'oc3-ai-lab'); ?></h3>
                    </div>


				<?php
				foreach ( $dropdown_images as $label => $image_options ) :
					?>
				<div class="oc3ailab_block_content oc3ailab_mt10">

                                            <div class="oc3ailab_row_header">
						<label for="<?php echo esc_attr( $image_options['id'] ); ?>" class="oc3ailab_lbl oc3ailab_block"><?php echo esc_html( $label ); ?>:</label>
                                            </div>
                                            <div class="oc3ailab_row_content oc3ailab_pr">
                                                <div style="position:relative;">
                                                <select class="oc3ailab_selection" id="<?php echo esc_attr( $image_options['id'] ); ?>" name="<?php echo esc_attr( $image_options['id'] ); ?>">
						<?php
						foreach ( $image_options['option'] as $option_key => $option ) :
							$selected = '';
							if ( $option_key === $image_options['option_selected'] ) {
								$selected = ' selected';
							}
							?>
							<option value="<?php echo esc_html( $option ); ?>" <?php echo esc_attr( $selected ); ?>><?php echo esc_html( $option ); ?></option>
						<?php endforeach; ?>
						</select>
                                            </div>
                                            </div>
                                        
                                            </div>
					<?php
				endforeach;
				?>

			<div class="oc3ailab_block_content">
                                    
                                    <div class="oc3ailab_row_content oc3ailab_pr">
                                        <div style="position:relative;">
				<button type="button" id="oc3ailab_set_default_setting" class="button button-primary button-large"><?php echo esc_html__( 'Save Settings', 'oc3-ai-lab' ); ?></button>
			</div>
                                        </div>
                            </div>
			

<script>
<?php
    if(is_admin()):
    ?>
    let oc3ailabSetDefault = document.getElementById('oc3ailab_set_default_setting');
    let oc3ailabImageForm = document.getElementById('oc3ailab_img_gen_form');
    if(oc3ailabSetDefault) {
        oc3ailabSetDefault.addEventListener('click', function () {

            oc3ailabImageLoadingEffect(oc3ailabSetDefault);
            let queryString = new URLSearchParams(new FormData(oc3ailabImageForm)).toString();
            queryString += '&action=oc3ailab_img_default_settings';
            const xhttp = new XMLHttpRequest();
            xhttp.open('POST', oc3ailabParams.ajax_url);
            xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
            xhttp.send(queryString);
            xhttp.onreadystatechange = function (ev) {
                if (xhttp.readyState === 4) {
                    if (xhttp.status === 200) {
                        let oc3ailabParentCol = oc3ailabSetDefault.parentElement;
                        let successMessage = document.createElement('div');
                        successMessage.style.color = '#AE1F00';
                        successMessage.style.fontWeight = 'bold';
                        successMessage.innerHTML = '<?php echo esc_html__('Settings updated successfully','oc3-ai-lab')?>';
                        oc3ailabParentCol.appendChild(successMessage);
                        setTimeout(function (){
                            successMessage.remove();
                        },4000);
                        oc3ailabImageRmLoading(oc3ailabSetDefault);
                    }
                }
            }
        });
    }
    <?php
    endif;
    ?>
</script>

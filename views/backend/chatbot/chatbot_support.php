<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$oc3ailab_wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'chatbot_styles_nonce');

?>
<div id="oc3ailab-tabs-7" class="oc3ailab_tab_panel" data-oc3ailab="7">
<div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <div style="padding: 1em 1.4em;">
                <h4 class="oc3ailab_instruction" id="">
                    <?php echo esc_html__('Privacy and User Notification', 'oc3-ai-lab'); ?> 
                </h4>
                <p class="oc3al-notification">
                    <?php echo esc_html__('Our dedication to safeguarding your and your visitors\' privacy is of utmost importance when using our chatbot. Here are the main points regarding how we handle privacy issues:', 'oc3-ai-lab'); ?> 
                </p>
                <h4 class="oc3ailab_instruction" id="">
                    <?php echo esc_html__('Transparent Communication', 'oc3-ai-lab'); ?> 
                </h4>
                <p class="oc3al-notification">
                    <?php echo esc_html__('Visitors should be made aware that their conversations with the chatbot are being recorded. This information should be displayed before they start using the chatbot. You can use Compliance Text on the General TAB for this purpose.', 'oc3-ai-lab'); ?> 
                </p>
                <h4 class="oc3ailab_instruction" id="">
                    <?php echo esc_html__('Purpose of Data Collection', 'oc3-ai-lab'); ?> 
                </h4>
                <p class="oc3al-notification">
                    <?php echo esc_html__('The data gathered might be utilized to enhance user experience and chatbot performance. It is important to make sure that all information is managed securely and in accordance with applicable privacy laws.', 'oc3-ai-lab'); ?> 
                </p>
                <h4 class="oc3ailab_instruction" id="">
                    <?php echo esc_html__('Data Storage and Use', 'oc3-ai-lab'); ?> 
                </h4>
                <p class="oc3al-notification">
                    <?php echo esc_html__('Details regarding the storage and utilization of the collected data are given, and they should comply with privacy regulations such as GDPR and CCPA.', 'oc3-ai-lab'); ?> 
                </p>
                <h4 class="oc3ailab_instruction" id="">
                    <?php echo esc_html__('Conversation Log Deletion', 'oc3-ai-lab'); ?> 
                </h4>
                <p class="oc3al-notification">
                    <?php echo esc_html__('You can delete logs by click delete icon near each log record.', 'oc3-ai-lab'); ?> 
                </p>                 
                
                <h4 class="oc3ailab_instruction" id="">
                    <?php echo esc_html__('Privacy Policy and Link', 'oc3-ai-lab'); ?> 
                </h4>
                <p class="oc3al-notification">
                    <?php echo esc_html__('We recommend adding a link to your privacy policy within the chatbot interface. This policy needs to outline how chatbot data is handled. A link to your site\'s privacy policy should be included in the Example Message below, which describes the details of chatbot data management. Please seek advice from qualified legal counsel and professionals to ensure your privacy policy adheres to all relevant laws and regulations.', 'oc3-ai-lab'); ?> 
                </p>
                
                
                <h4 class="oc3ailab_instruction" id="">
                    <?php echo esc_html__('Example Message', 'oc3-ai-lab'); ?> 
                </h4>
                <p class="oc3al-notification">
                    <?php echo esc_html__('"Please be aware that we record your interactions with our chatbot to enhance our services and offer superior support. We prioritize your privacy, and all information is managed following our privacy policy, accessible <a href=\'https//...url of your privacy page ...\'>here</a>.. By using the chatbot, you agree to these practices."', 'oc3-ai-lab'); ?> 
                </p>
            </div>
            
        </div>
</div>
</div>

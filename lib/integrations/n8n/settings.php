<?php
if (!defined('ABSPATH')) {
    exit;
}

$fields = [
    'webhook_url' => [__('Webhook URL', 'oc3-ai-lab'), 'url'],
    'auth_type' => [__('Authentication Type', 'oc3-ai-lab'), [
        'none' => __('None', 'oc3-ai-lab'),
        'header' => __('Header Auth', 'oc3-ai-lab'),
        'basic' => __('Basic Auth', 'oc3-ai-lab'),
        'bearer' => __('Bearer Token', 'oc3-ai-lab'),
    ]],
    'header_name' => [__('Header Name', 'oc3-ai-lab'), 'text', 'header'],
    'header_value' => [__('Header Value', 'oc3-ai-lab'), 'password', 'header'],
    'basic_username' => [__('Basic Auth Username', 'oc3-ai-lab'), 'text', 'basic'],
    'basic_password' => [__('Basic Auth Password', 'oc3-ai-lab'), 'password', 'basic'],
    'bearer_token' => [__('Bearer Token', 'oc3-ai-lab'), 'password', 'bearer'],
];
$advanced = [
    'message_field' => [__('Message Field', 'oc3-ai-lab'), 'text'],
    'session_id_field' => [__('Session ID Field', 'oc3-ai-lab'), 'text'],
    'response_field' => [__('Response Field', 'oc3-ai-lab'), 'text'],
    'timeout' => [__('Request Timeout (seconds)', 'oc3-ai-lab'), 'number'],
];
$memory_fields = [
    'memory' => [__('Conversation Memory', 'oc3-ai-lab'), [
        'n8n' => __('Managed by n8n', 'oc3-ai-lab'),
        'oc3' => __('Managed by OC3 AI Lab', 'oc3-ai-lab'),
    ]],
    'max_history_messages' => [__('Maximum History Messages', 'oc3-ai-lab'), 'number'],
];

$security_fields = [
    'disable_endpoint_security' => __('Disable additional endpoint security checks', 'oc3-ai-lab'),
    'allow_private_endpoints' => __('Allow private network endpoints', 'oc3-ai-lab'),
    'verify_tls_certificate' => __('Verify TLS certificate', 'oc3-ai-lab'),
    'allow_http_redirects' => __('Allow HTTP redirects', 'oc3-ai-lab'),
];
$can_allow_private = $this->canAllowPrivateEndpoints();

$render_field = static function ($key, $field) use ($defaults) {
    [$label, $type] = $field;
    $name = self::FORM_KEY . '[' . $key . ']';
    $id = 'oc3ailab-n8n-' . $key;
    ?>
    <p data-n8n-auth="<?php echo esc_attr($field[2] ?? ''); ?>" <?php if ($key === 'max_history_messages') { ?>data-n8n-history<?php } ?>>
        <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
        <?php if (is_array($type)) { ?>
            <select id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" data-n8n-field="<?php echo esc_attr($key); ?>">
                <?php foreach ($type as $value => $caption) { ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($defaults[$key], $value); ?>><?php echo esc_html($caption); ?></option>
                <?php } ?>
            </select>
        <?php } else { ?>
            <input id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" data-n8n-field="<?php echo esc_attr($key); ?>"
                type="<?php echo esc_attr($type); ?>" value="<?php echo esc_attr($defaults[$key]); ?>"
                <?php if ($type === 'number') { ?>min="1" step="1"<?php } ?>
                <?php if ($type === 'password') { ?>autocomplete="new-password"<?php } ?>>
        <?php } ?>
    </p>
    <?php
};
?>
<div id="oc3ailab-n8n-editor" hidden
    data-action="<?php echo esc_attr(self::LOAD_ACTION); ?>"
    data-nonce="<?php echo esc_attr(wp_create_nonce(self::LOAD_ACTION)); ?>"
    data-test-action="<?php echo esc_attr(self::TEST_ACTION); ?>"
    data-test-nonce="<?php echo esc_attr(wp_create_nonce(self::TEST_ACTION)); ?>"
    data-testing="<?php esc_attr_e('Testing n8n connection…', 'oc3-ai-lab'); ?>"
    data-test-error="<?php esc_attr_e('Could not complete the n8n connection test.', 'oc3-ai-lab'); ?>"
    data-log-action="<?php echo esc_attr(self::LOG_ACTION); ?>"
    data-log-nonce="<?php echo esc_attr(wp_create_nonce(self::LOG_ACTION)); ?>"
    data-log-error="<?php esc_attr_e('Could not complete the error log request.', 'oc3-ai-lab'); ?>"
    data-log-empty="<?php esc_attr_e('No errors recorded.', 'oc3-ai-lab'); ?>"
    data-log-loading="<?php esc_attr_e('Loading error logs…', 'oc3-ai-lab'); ?>"
    data-log-confirm="<?php esc_attr_e('Clear all n8n error logs for this chatbot?', 'oc3-ai-lab'); ?>"
    data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
    data-loading="<?php esc_attr_e('Loading n8n settings…', 'oc3-ai-lab'); ?>"
    data-load-error="<?php esc_attr_e('Could not load n8n settings. Select the chatbot again to retry.', 'oc3-ai-lab'); ?>"
    data-credential-saved="<?php esc_attr_e('Saved. Leave blank to keep it for the same webhook URL.', 'oc3-ai-lab'); ?>">
    <p role="status" hidden></p>
    <fieldset disabled>
        <?php foreach ($fields as $key => $field) {
            $render_field($key, $field);
        } ?>
        <?php foreach ($memory_fields as $key => $field) {
            $render_field($key, $field);
        } ?>
        <?php foreach ($security_fields as $key => $label) {
            $name = self::FORM_KEY . '[' . $key . ']';
            $restricted = in_array($key, ['disable_endpoint_security', 'allow_private_endpoints'], true);
            ?>
            <p>
                <?php if ($key === 'verify_tls_certificate' || $key === 'allow_private_endpoints') { ?>
                    <input type="hidden" name="<?php echo esc_attr($name); ?>" value="0"
                        <?php if ($key === 'allow_private_endpoints') { ?>data-n8n-private-value<?php } ?>>
                <?php } ?>
                <label>
                    <input name="<?php echo esc_attr($name); ?>" type="checkbox" value="1"
                        data-n8n-field="<?php echo esc_attr($key); ?>" <?php checked($defaults[$key]); ?>
                        aria-describedby="<?php echo esc_attr('oc3ailab-n8n-help-' . $key); ?>"
                        <?php disabled($restricted && !$can_allow_private); ?>>
                    <?php echo esc_html($label); ?>
                </label>
                <?php if ($key === 'allow_private_endpoints') { ?>
                    <span class="description" id="oc3ailab-n8n-help-allow_private_endpoints">
                        <?php esc_html_e('Enable this option if your n8n instance is hosted on localhost or within a private network. Only enable it for trusted destinations.', 'oc3-ai-lab'); ?>
                    </span>
                <?php } ?>
            </p>
        <?php } ?>
        <p id="oc3ailab-n8n-help-disable_endpoint_security" data-n8n-warning="unrestricted" hidden>
            <?php esc_html_e('Disabling endpoint security checks may expose your server to SSRF, DNS rebinding and access to internal network services.', 'oc3-ai-lab'); ?>
        </p>
        <p id="oc3ailab-n8n-help-verify_tls_certificate" data-n8n-warning="tls" hidden>
            <?php esc_html_e('Disabling TLS verification may expose credentials and messages to interception.', 'oc3-ai-lab'); ?>
        </p>
        <p id="oc3ailab-n8n-help-allow_http_redirects" data-n8n-warning="redirects" hidden>
            <?php esc_html_e('Redirects may expose credentials and messages to other servers.', 'oc3-ai-lab'); ?>
        </p>
        <details>
            <summary><?php esc_html_e('Advanced settings', 'oc3-ai-lab'); ?></summary>
            <?php foreach ($advanced as $key => $field) {
                $render_field($key, $field);
            } ?>
        </details>
        <p>
            <label>
                <input type="checkbox" name="oc3ailab_n8n[enable_error_logging]" value="1"
                    data-n8n-field="enable_error_logging" <?php checked($defaults['enable_error_logging']); ?>>
                <?php esc_html_e('Enable error logging', 'oc3-ai-lab'); ?>
            </label>
            <span class="description"><?php esc_html_e('Record n8n request errors in the plugin debug log.', 'oc3-ai-lab'); ?></span>
        </p>
        <details>
            <summary><?php esc_html_e('Security Tips', 'oc3-ai-lab'); ?></summary>
            <p><strong><?php esc_html_e('Workflow responses', 'oc3-ai-lab'); ?></strong> <?php esc_html_e('Configure your workflow so chatbot replies contain no credentials or other confidential information. The integration replaces exact, case-sensitive substrings matching selected configured credentials. It does not inspect webhook URL query values or recognize every form of a secret. Matching substrings can also be removed from ordinary text. Treat workflow output as the primary control for what visitors receive.', 'oc3-ai-lab'); ?></p>
            <p><strong><?php esc_html_e('HTTP redirects', 'oc3-ai-lab'); ?></strong> <?php esc_html_e('In Protected mode, configured authentication headers are removed on cross-origin redirects. The original webhook query is not automatically added to an unrelated destination, but query parameters supplied in the redirect URL are passed through as supplied. Consider this when configuring webhook URLs, authentication, and redirects.', 'oc3-ai-lab'); ?></p>
            <p><strong><?php esc_html_e('DNS validation and pinning', 'oc3-ai-lab'); ?></strong> <?php esc_html_e('Protected mode validates DNS answers and pins the destination when the transport and request configuration support it. Requests can proceed without pinning, so DNS can change between validation and connection.', 'oc3-ai-lab'); ?></p>
            <p><strong><?php esc_html_e('HTTP diagnostics', 'oc3-ai-lab'); ?></strong> <?php esc_html_e('WordPress and third-party HTTP diagnostics may see request URLs and responses. Configure external diagnostics and logs accordingly.', 'oc3-ai-lab'); ?></p>
            <p><strong><?php esc_html_e('Response size', 'oc3-ai-lab'); ?></strong> <?php esc_html_e('The response size limit applies to the response body.', 'oc3-ai-lab'); ?></p>
        </details>
        <p data-n8n-acknowledgement>
            <label>
                <input type="checkbox" name="oc3ailab_n8n[security_acknowledged]" value="1"
                    data-n8n-field="security_acknowledged" aria-describedby="oc3ailab-n8n-acknowledgement-error">
                <?php esc_html_e('I have reviewed the Security Tips for this chatbot.', 'oc3-ai-lab'); ?>
            </label>
            <span id="oc3ailab-n8n-acknowledgement-error" role="alert" style="color: #b32d2e;" hidden>
                <?php esc_html_e('Review Security Tips and check the acknowledgement box before saving.', 'oc3-ai-lab'); ?>
            </span>
        </p>
        <p data-n8n-acknowledged hidden><?php esc_html_e('Security considerations acknowledged.', 'oc3-ai-lab'); ?></p>
    </fieldset>
    <p><button type="button" class="button" data-n8n-test disabled><?php esc_html_e('Test Connection', 'oc3-ai-lab'); ?></button></p>
    <p class="description"><?php esc_html_e('This test executes your n8n workflow and may trigger external actions or API charges.', 'oc3-ai-lab'); ?></p>
    <p data-n8n-test-result role="status" hidden></p>
    <p>
        <button type="button" class="button" data-n8n-log-view disabled><?php esc_html_e('View Error Logs', 'oc3-ai-lab'); ?></button>
        <button type="button" class="button" data-n8n-log-clear disabled><?php esc_html_e('Clear Error Logs', 'oc3-ai-lab'); ?></button>
    </p>
    <div data-n8n-log-panel hidden>
        <p role="status" data-n8n-log-status></p>
        <div style="contain: inline-size; overflow-x: auto;">
            <table class="widefat striped" data-n8n-log-table hidden>
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('Date and time (UTC)', 'oc3-ai-lab'); ?></th>
                        <th scope="col"><?php esc_html_e('Request type', 'oc3-ai-lab'); ?></th>
                        <th scope="col"><?php esc_html_e('Error code', 'oc3-ai-lab'); ?></th>
                        <th scope="col"><?php esc_html_e('Upstream HTTP status', 'oc3-ai-lab'); ?></th>
                        <th scope="col"><?php esc_html_e('Description', 'oc3-ai-lab'); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <p>
            <button type="button" class="button" data-n8n-log-prev disabled><?php esc_html_e('Previous page', 'oc3-ai-lab'); ?></button>
            <button type="button" class="button" data-n8n-log-next disabled><?php esc_html_e('Next page', 'oc3-ai-lab'); ?></button>
        </p>
    </div>
    <section aria-labelledby="oc3ailab-n8n-workflow-templates">
        <h4 id="oc3ailab-n8n-workflow-templates"><?php esc_html_e('Workflow Templates', 'oc3-ai-lab'); ?></h4>
        <p><?php esc_html_e('Download a ready-to-use workflow and import it into your n8n instance.', 'oc3-ai-lab'); ?></p>
        <h5 id="oc3ailab-n8n-template-managed"><?php esc_html_e('Managed by n8n', 'oc3-ai-lab'); ?></h5>
        <p><?php esc_html_e('Conversation memory is managed by n8n.', 'oc3-ai-lab'); ?></p>
        <p><a class="button" href="<?php echo esc_url(OC3AILAB_URL . '/lib/integrations/n8n/templates/managed-by-n8n.json'); ?>"
            download aria-labelledby="oc3ailab-n8n-template-managed oc3ailab-n8n-download-managed"><span id="oc3ailab-n8n-download-managed"><?php esc_html_e('Download JSON', 'oc3-ai-lab'); ?></span></a></p>
        <h5 id="oc3ailab-n8n-template-oc3"><?php esc_html_e('Managed by OC3 AI Lab', 'oc3-ai-lab'); ?></h5>
        <p><?php esc_html_e('Conversation history is provided by WordPress.', 'oc3-ai-lab'); ?></p>
        <p><a class="button" href="<?php echo esc_url(OC3AILAB_URL . '/lib/integrations/n8n/templates/managed-by-oc3.json'); ?>"
            download aria-labelledby="oc3ailab-n8n-template-oc3 oc3ailab-n8n-download-oc3"><span id="oc3ailab-n8n-download-oc3"><?php esc_html_e('Download JSON', 'oc3-ai-lab'); ?></span></a></p>
        <p><?php esc_html_e('After importing a template, configure your credentials, activate the workflow, and copy its Production Webhook URL into the chatbot settings.', 'oc3-ai-lab'); ?></p>
    </section>
</div>

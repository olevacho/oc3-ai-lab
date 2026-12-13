(() => {
    function initialize() {
        const panel = document.getElementById('oc3ailab-n8n-editor');
        if (!panel) {
            return;
        }

        const block = document.getElementById('oc3ailab-n8n-settings');
        const provider = document.getElementById('oc3ailab_botprovider');
        const providerRow = document.getElementById('oc3ailab_chatbot_chat_provider').closest('.oc3ailab_block_content');
        // Keep the full PHP-rendered controls while using the shared provider visibility class.
        block.classList.add('oc3al_provider_n8n');
        block.style.display = provider.value === 'n8n' ? 'flex' : 'none';
        providerRow.after(block);
        const saveButton = document.getElementById('oc3ailab_submit');
        let adaptedManager;
        // The editor creates its manager on jQuery ready. Attach before its inline save handler runs.
        saveButton?.addEventListener('click', () => {
            if (provider.value !== 'n8n' || typeof oc3al_chatbot_list === 'undefined'
                || !oc3al_chatbot_list || adaptedManager === oc3al_chatbot_list) {
                return;
            }

            adaptedManager = oc3al_chatbot_list;
            const performRequestCall = adaptedManager.performRequestCall;
            adaptedManager.performRequestCall = function (callbacks, data) {
                if (provider.value === 'n8n' && typeof data === 'string') {
                    const formData = new URLSearchParams(data);
                    if (formData.get('action') === 'oc3al_store_chatbot' && formData.get('oc3ailab_botprovider') === 'n8n') {
                        // The shared fetch helper sends this body without JSON encoding.
                        formData.sendRaw = 1;
                        if (savePending) {
                            return;
                        }
                        if (!acknowledgement.disabled && formData.get('oc3ailab_n8n[security_acknowledged]') !== '1') {
                            showAcknowledgementError(true);
                            acknowledgement.focus();
                            return;
                        }
                        return performRequestCall.call(this, observeSave(callbacks, formData), formData);
                    }
                }
                return performRequestCall.call(this, callbacks, data);
            };
        }, true);
        const hash = document.getElementById('oc3al_chatbot_hash');
        const fieldset = panel.querySelector('fieldset');
        const status = panel.querySelector('[role="status"]');
        const testButton = panel.querySelector('[data-n8n-test]');
        const testResult = panel.querySelector('[data-n8n-test-result]');
        const logs = Object.fromEntries(['view', 'clear', 'panel', 'status', 'table', 'prev', 'next'].map(
            key => [key, panel.querySelector('[data-n8n-log-' + key + ']')]
        ));
        let canViewLogs = false;
        let logPage = 1;
        let hasNextLogPage = false;
        let logRequest = null;

        function updateLogControls() {
            const disabled = !canViewLogs || provider.value !== 'n8n' || loadedHash !== hash.value || logRequest !== null;
            logs.view.disabled = disabled;
            logs.clear.disabled = disabled;
            logs.prev.disabled = disabled || logPage <= 1;
            logs.next.disabled = disabled || !hasNextLogPage;
        }

        function resetLogs() {
            canViewLogs = false;
            logRequest = null;
            logPage = 1;
            hasNextLogPage = false;
            logs.panel.hidden = true;
            logs.table.tBodies[0].replaceChildren();
            updateLogControls();
        }

        async function requestLogs(operation, page = 1) {
            if (!canViewLogs || provider.value !== 'n8n' || loadedHash !== hash.value || logRequest !== null) {
                return;
            }
            const selectedHash = hash.value;
            const pending = {};
            logRequest = pending;
            const isCurrent = () => logRequest === pending && provider.value === 'n8n' && hash.value === selectedHash;
            updateLogControls();
            logs.panel.hidden = false;
            logs.table.hidden = true;
            logs.status.textContent = panel.dataset.logLoading;
            try {
                const response = await fetch(panel.dataset.ajaxUrl, {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: panel.dataset.logAction,
                        nonce: panel.dataset.logNonce,
                        hash: selectedHash,
                        operation,
                        page
                    })
                });
                const result = await response.json();
                if (!isCurrent()) {
                    return;
                }
                if (!response.ok || !result.success) {
                    throw new Error('Error log request failed');
                }
                if (operation === 'clear') {
                    logRequest = null;
                    await requestLogs('list');
                    return;
                }

                const body = logs.table.tBodies[0];
                body.replaceChildren();
                for (const record of result.data.records) {
                    const row = body.insertRow();
                    for (const value of [record.created, record.request_type, record.error_code, record.upstream_status, record.description]) {
                        row.insertCell().textContent = value ?? '';
                    }
                }
                logPage = page;
                hasNextLogPage = result.data.has_next === true;
                logs.table.hidden = result.data.records.length === 0;
                logs.status.textContent = logs.table.hidden ? panel.dataset.logEmpty : '';
            } catch (error) {
                if (isCurrent()) {
                    logs.status.textContent = panel.dataset.logError;
                }
            } finally {
                if (logRequest === pending) {
                    logRequest = null;
                    updateLogControls();
                }
            }
        }

        const fields = Object.fromEntries(
            Array.from(fieldset.querySelectorAll('[data-n8n-field]'), field => [field.dataset.n8nField, field])
        );
        const defaults = Object.fromEntries(Object.entries(fields).map(
            ([key, field]) => [key, field.type === 'checkbox' ? field.checked : field.value]
        ));
        const acknowledgement = fields.security_acknowledged;
        const acknowledgementRow = panel.querySelector('[data-n8n-acknowledgement]');
        const acknowledgedMessage = panel.querySelector('[data-n8n-acknowledged]');
        const acknowledgementError = panel.querySelector('#oc3ailab-n8n-acknowledgement-error');
        const privateEndpoints = fields.allow_private_endpoints;
        const privateRestricted = privateEndpoints.disabled;
        const privateValue = panel.querySelector('[data-n8n-private-value]');
        const warnings = Object.fromEntries(Array.from(
            panel.querySelectorAll('[data-n8n-warning]'), warning => [warning.dataset.n8nWarning, warning]
        ));
        let privatePreference = defaults.allow_private_endpoints;
        let loadedHash = null;
        let request = null;
        let settingsReady = false;
        let baseline = null;
        let savePending = false;
        let testPending = false;
        let revision = 0;
        let selectionRevision = 0;
        let handlingSaveResponse = false;

        function showAcknowledgementError(show) {
            acknowledgement.setAttribute('aria-invalid', String(show));
            acknowledgement.style.outline = show ? '2px solid #b32d2e' : '';
            acknowledgementError.hidden = !show;
        }

        function snapshot() {
            return JSON.stringify(Object.values(fields).map(field => {
                if (field === privateEndpoints) {
                    return privateRestricted ? null : privatePreference;
                }
                if (field.disabled) {
                    return null;
                }
                return field.type === 'checkbox' ? field.checked : field.value;
            }));
        }

        function updateAvailability() {
            fieldset.disabled = !settingsReady || savePending;
            testButton.disabled = fieldset.disabled || testPending || provider.value !== 'n8n'
                || baseline === null || loadedHash !== hash.value || snapshot() !== baseline;
        }

        function clearTest() {
            revision++;
            testResult.hidden = true;
            testResult.textContent = '';
        }

        function observeSave(callbacks, formData) {
            const submittedHash = formData.get('oc3al_chatbot_hash');
            const selectionAtSubmit = selectionRevision;
            let confirmedHash = null;
            let receivedResult = false;
            savePending = true;
            updateAvailability(); // Serialization has already happened.
            const sameSelection = () => selectionRevision === selectionAtSubmit && provider.value === 'n8n'
                && hash.value === submittedHash;

            return {
                ...callbacks,
                ajaxSuccess(result) {
                    if (!sameSelection()) {
                        return;
                    }
                    receivedResult = true;
                    // The shared OC3 save callback does not display validation errors.
                    if (result?.result === 422 && result.msg) {
                        window.alert(result.msg);
                        return;
                    }
                    const bot = result?.bot;
                    if (result?.result === 200 && Number(bot?.id) > 0 && Number(bot.type_of_chatbot) === 10000
                        && bot.bot_options?.botprovider === 'n8n' && typeof bot.hash_code === 'string'
                        && bot.hash_code !== '' && bot.hash_code !== 'generatenew'
                        && (submittedHash === 'generatenew' || bot.hash_code === submittedHash)) {
                        confirmedHash = bot.hash_code;
                    }
                    handlingSaveResponse = true;
                    try {
                        callbacks.ajaxSuccess(result);
                    } finally {
                        handlingSaveResponse = false;
                    }
                },
                ajaxComplete(...args) {
                    savePending = false;
                    if (confirmedHash !== null && hash.value === confirmedHash && provider.value === 'n8n'
                        && selectionRevision === selectionAtSubmit) {
                        loadedHash = null;
                        refresh(true);
                    } else {
                        // A missing response does not establish whether PHP committed the edit.
                        if (!receivedResult && sameSelection()) {
                            baseline = null;
                        }
                        updateAvailability();
                    }
                    callbacks.ajaxComplete(...args);
                }
            };
        }

        function updateFields() {
            panel.querySelectorAll('[data-n8n-auth]:not([data-n8n-auth=""])').forEach(row => {
                const visible = row.dataset.n8nAuth === fields.auth_type.value;
                row.hidden = !visible;
                row.querySelector('input').disabled = !visible;
            });
            const history = fields.max_history_messages;
            const managedByOC3 = fields.memory.value === 'oc3';
            history.closest('[data-n8n-history]').hidden = !managedByOC3;
            history.disabled = !managedByOC3;

            const unrestricted = fields.disable_endpoint_security.checked;
            privateEndpoints.checked = unrestricted || privatePreference;
            privateEndpoints.disabled = privateRestricted || unrestricted;
            privateValue.value = !privateRestricted && unrestricted && privatePreference ? '1' : '0';
            warnings.unrestricted.hidden = !unrestricted;
            warnings.tls.hidden = fields.verify_tls_certificate.checked;
            warnings.redirects.hidden = !unrestricted || !fields.allow_http_redirects.checked;
        }

        function populate(settings = {}, credentials = {}) {
            for (const [key, field] of Object.entries(fields)) {
                if (field.type === 'checkbox') {
                    field.checked = (settings[key] ?? defaults[key]) === true;
                } else {
                    field.value = settings[key] ?? defaults[key];
                }
                if (field.type === 'password') {
                    field.placeholder = credentials[key] ? panel.dataset.credentialSaved : '';
                }
            }
            privatePreference = privateEndpoints.checked;
            const acknowledged = settings.security_acknowledged === true;
            acknowledgement.disabled = acknowledged;
            acknowledgementRow.hidden = acknowledged;
            acknowledgedMessage.hidden = !acknowledged;
            showAcknowledgementError(false);
            updateFields();
        }

        async function refresh(keepDraft = false) {
            keepDraft = keepDraft === true;
            const active = provider.value === 'n8n';
            panel.hidden = !active;
            if (!active) {
                if (loadedHash !== null || settingsReady) {
                    selectionRevision++;
                    clearTest();
                }
                resetLogs();
                settingsReady = false;
                baseline = null;
                updateAvailability();
                request?.abort();
                request = null;
                loadedHash = null;
                populate();
                return;
            }

            const currentHash = hash.value;
            if (loadedHash === currentHash) {
                return;
            }
            selectionRevision++;
            clearTest();
            resetLogs();
            settingsReady = false;
            baseline = null;
            updateAvailability();
            request?.abort();
            request = null;
            loadedHash = currentHash;
            if (!keepDraft) {
                populate();
            }
            status.hidden = true;
            if (currentHash === 'generatenew') {
                settingsReady = true;
                updateAvailability();
                return;
            }

            status.textContent = panel.dataset.loading;
            status.hidden = false;
            const loading = new AbortController();
            request = loading;
            try {
                const response = await fetch(panel.dataset.ajaxUrl, {
                    method: 'POST',
                    body: new URLSearchParams({action: panel.dataset.action, nonce: panel.dataset.nonce, hash: currentHash}),
                    signal: loading.signal
                });
                const result = await response.json();
                if (request !== loading || hash.value !== currentHash || provider.value !== 'n8n') {
                    return;
                }
                if (!response.ok || !result.success) {
                    throw new Error('Settings unavailable');
                }
                populate(result.data.settings, result.data.credentials);
                settingsReady = true;
                canViewLogs = result.data.can_view_logs === true;
                updateLogControls();
                baseline = result.data.can_test === true ? snapshot() : null;
                updateAvailability();
                status.hidden = true;
            } catch (error) {
                if (request === loading) {
                    loadedHash = null;
                    settingsReady = keepDraft;
                    updateAvailability();
                    status.textContent = panel.dataset.loadError;
                }
            }
        }

        function handleSettingChange(event) {
            if (!event.target.dataset.n8nField) {
                return;
            }
            clearTest();
            if (event.target === acknowledgement && acknowledgement.checked) {
                showAcknowledgementError(false);
            }
            if (event.target === privateEndpoints) {
                privatePreference = privateEndpoints.checked;
            }
            updateFields();
            updateAvailability();
        }
        fieldset.addEventListener('input', handleSettingChange);
        fieldset.addEventListener('change', handleSettingChange);

        logs.view.addEventListener('click', () => requestLogs('list'));
        logs.clear.addEventListener('click', () => {
            if (!logs.clear.disabled && window.confirm(panel.dataset.logConfirm)) {
                requestLogs('clear');
            }
        });
        logs.prev.addEventListener('click', () => requestLogs('list', logPage - 1));
        logs.next.addEventListener('click', () => requestLogs('list', logPage + 1));

        testButton.addEventListener('click', async () => {
            if (testButton.disabled) {
                return;
            }
            const testedHash = hash.value;
            const testedRevision = revision;
            const stillCurrent = () => revision === testedRevision && hash.value === testedHash && provider.value === 'n8n';
            testPending = true;
            updateAvailability();
            testResult.textContent = panel.dataset.testing;
            testResult.hidden = false;
            try {
                const response = await fetch(panel.dataset.ajaxUrl, {
                    method: 'POST',
                    body: new URLSearchParams({action: panel.dataset.testAction, nonce: panel.dataset.testNonce, hash: testedHash})
                });
                const result = await response.json();
                if (stillCurrent()) {
                    const validStatus = result?.success === false || (response.ok && result?.success === true);
                    testResult.textContent = validStatus && typeof result.data?.message === 'string'
                        ? result.data.message : panel.dataset.testError;
                }
            } catch (error) {
                if (stillCurrent()) {
                    testResult.textContent = panel.dataset.testError;
                }
            } finally {
                testPending = false;
                updateAvailability();
            }
        });
        // The shared editor invokes this convention after loading or saving an n8n row.
        window.n8nOnChangeProvider = () => {
            if (handlingSaveResponse) {
                return;
            }
            loadedHash = null;
            refresh();
        };
        // The shared editor changes these hidden inputs when selecting, creating, or saving a chatbot.
        const selection = new MutationObserver(refresh);
        [hash, provider].forEach(field => selection.observe(field, {attributeFilter: ['value']}));
        refresh();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
})();

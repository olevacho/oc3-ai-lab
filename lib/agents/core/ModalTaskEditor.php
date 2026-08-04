<?php
defined('ABSPATH') || exit;
if (!class_exists('Oc3ailab_ModalTaskEditor')) {

    class Oc3ailab_ModalTaskEditor {

        /**
         * Output modal HTML.
         *
         * @param array $manifest Agents manifest (each agent can be a string or array with keys: display_name, description).
         */
        public static function paste_html($manifest = []) {
            ?>
            
            <div id="oc3ailab-task-modal-wrapper">
                <div class="oc3al_pro_modal_tools">
                <!-- Add Task Button -->
                            <button id="oc3al_freeAddTaskBtn" class="button button-primary" disabled="disabled">
                                
                                <?php 
                                esc_html_e('Add new task', 'oc3-ai-lab'); 
                                ?>
                                
                            </button> <a href="/oc3-ai-lab-pro/#oc3al_featured_price" style="color: #e8b52c; padding:1px; font-weight: 900; font-size: 14px; padding-left:10px; " target="blank">PRO feature</a>
                </div>

                <!-- Agent List Modal -->
                <div class="modal fade" id="oc3ailabAgentListModal" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                                <h5 class="modal-title" style="flex:0 0 100%;"><?php esc_html_e('Choose agent type', 'oc3-ai-lab'); ?></h5>
                                <div style="flex:1; display:flex; gap:8px;">
                                    <input type="text" id="oc3ailabAgentSearch" placeholder="<?php esc_attr_e('Search agents...', 'oc3-ai-lab'); ?>" style="flex:1; padding:4px 8px;">
                                    <button type="button" id="oc3ailabClearSearch" class="button">Clear</button>
                                </div>
                                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                            </div>
                            <div class="modal-body">
                                <ul id="oc3ailabAgentList" class="list-group"></ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Agent Form Modal -->
                <div class="modal fade oc3ailab-agent-form-modal" id="oc3ailabAgentFormModal" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="oc3ailabAgentFormLabel"></h5>
                                
                                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                            </div>
                            <div class="modal-body" id="oc3ailabAgentFormBody"></div>
                        </div>
                    </div>
                </div>

                <script>
                    window.OC3AILAB_AgentManifest = <?php echo wp_json_encode($manifest); ?>;
                    window.oc3ailab_nonce = '<?php echo esc_js(wp_create_nonce('oc3ailab_get_form')); ?>';
                </script>
            </div>
            <?php
        }

        /**
         * Output modal JavaScript.
         */
        public static function paste_js() {
            ?>
            <script>
            jQuery(function ($) {
                window.OC3AILAB_AgentFormHandlers = window.OC3AILAB_AgentFormHandlers || {};
                window.OC3AILAB_ModalHelper = window.OC3AILAB_ModalHelper || {};

                const manifest = window.OC3AILAB_AgentManifest || {};
                let filteredManifest = { ...manifest };

                const $wrapper = $('#oc3ailab-task-modal-wrapper');
                const $listModal = $wrapper.find('#oc3ailabAgentListModal');
                const $formModal = $wrapper.find('#oc3ailabAgentFormModal');
                const $formBody = $wrapper.find('#oc3ailabAgentFormBody');
                const $formTitle = $wrapper.find('#oc3ailabAgentFormLabel');

                /** Backdrop Handling **/
                function ensureBackdrop() {
                    if (!$wrapper.find('.custom-modal-backdrop').length) {
                        $('<div class="custom-modal-backdrop"></div>').appendTo($wrapper);
                    }
                    $wrapper.find('.custom-modal-backdrop').addClass('is-visible');
                }
                function removeBackdropIfNoModals() {
                    if (!$wrapper.find('.modal.is-visible').length) {
                        const $backdrop = $wrapper.find('.custom-modal-backdrop');
                        $backdrop.removeClass('is-visible');
                        setTimeout(() => $backdrop.remove(), 300);
                        $('body').css('overflow', 'auto'); // unlock scroll
                    }
                }

                function showModal($modal) {
                    ensureBackdrop();
                    $('body').css('overflow', 'hidden'); // lock scroll
                    $modal.css('display', 'block').addClass('is-visible');
                }

                window.OC3AILAB_ModalHelper.hideModal = function ($modal) {
                    $modal.removeClass('is-visible');
                    setTimeout(() => {
                        $modal.css('display', 'none');
                        removeBackdropIfNoModals();
                    }, 400);
                };

                function swapModals($fromModal, $toModal, speed = 400, sequential = false) {
                    if (!sequential) {
                        $fromModal.removeClass('is-visible').css('display', 'none');
                        showModal($toModal);
                    } else {
                        $fromModal.removeClass('is-visible');
                        setTimeout(() => {
                            $fromModal.css('display', 'none');
                            showModal($toModal);
                        }, speed);
                    }
                }






                /** Click Agent → Load Form **/
                $wrapper.find('#oc3ailabAgentList').on('click', '.list-group-item', function () {
                    const slug = $(this).data('slug');
                    $formTitle.text('Loading...');
                    $formBody.html('<div style="text-align:center; padding:20px;"><span class="spinner is-active"></span> Loading form...</div>');
                    swapModals($listModal, $formModal, 200, false);

                    $.post(OC3AILAB_TaskAgent.ajax_url, {
                        action: 'oc3ailab_get_agent_form',
                        _slug: slug,
                        _nonce: window.oc3ailab_nonce
                    }, function (res) {
                        if (!res.success) {
                            alert(res.data.msg || 'Could not load form.');
                            window.OC3AILAB_ModalHelper.hideModal($formModal);
                            return;
                        }

                        $formTitle.text(res.data.displayName);
                        $formBody.html(res.data.html + '<p><a href="#" id="oc3ailabBackToListLink">&laquo; Back to list</a></p>');

                        $formBody.find('form').off('submit.oc3ailab').on('submit.oc3ailab', function (e) {
                            e.preventDefault();
                            const agentClass = res.data.agent_class;
                            const handler = window.OC3AILAB_AgentFormHandlers?.[agentClass];
                            alert(agentClass);
                            if (typeof handler === 'function') {
                                console.log('handler fired!');
                                handler($(this), res);
                            } else {
                                console.log('default form post fired!');
                                $.post(OC3AILAB_TaskAgent.ajax_url, $(this).serialize(), function () {
                                    window.OC3AILAB_ModalHelper.hideModal($formModal);
                                }).fail(() => alert('Something went wrong.'));
                            }
                        });

                        $wrapper.find('#oc3ailabBackToListLink').on('click', function (e) {
                            e.preventDefault();
                            swapModals($formModal, $listModal, 400, true);
                        });
                    });
                });

                /** Back Button **/
                $wrapper.find('#oc3ailabBackToList').on('click', function (e) {
                    e.preventDefault();
                    swapModals($formModal, $listModal, 400, true);
                });

                /** Close Buttons **/
                $wrapper.find('.close').on('click', function () {
                    const $modal = $(this).closest('.modal');
                    window.OC3AILAB_ModalHelper.hideModal($modal);
                });
                
                
                $(document).on('click', '.oc3ailab-show-form-btn', function (e) {
                    e.preventDefault();

                    const $btn  = $(this);
                    const slug  = $btn.data('slug');   // <--  requirement
                    if (!slug) {
                      alert('Missing agent slug on button (data-slug).');
                      return;
                    }

                    // UI state
                    $btn.prop('disabled', true);

                    // Open the form modal immediately with a loading state
                    $formTitle.text('Loading...');
                    $formBody.html('<div style="text-align:center; padding:20px;"><span class="spinner is-active"></span> Loading form...</div>');
                    showModal($formModal);

                    // Load form HTML using the same endpoint as "Add new task"
                    $.post(OC3AILAB_TaskAgent.ajax_url, {
                      action: 'oc3ailab_get_agent_form',
                      _slug: slug,
                      _nonce: window.oc3ailab_nonce
                    }).done(function (res) {
                      $btn.prop('disabled', false);

                      if (!res || !res.success) {
                        alert(res?.data?.msg || 'Could not load form.');
                        window.OC3AILAB_ModalHelper.hideModal($formModal);
                        return;
                      }

                      // Render form
                      $formTitle.text(res.data.displayName || 'Edit task');
                      $formBody.html(
                        res.data.html +
                        '<p style="margin-top:12px;"><a href="#" class="oc3ailab-details-close-link">&laquo; Close</a></p>'
                      );

                      // Wire submit exactly like in  Add flow
                      const agentClass = res.data.agent_class;
                      $formBody.find('form')
                        .off('submit.oc3ailab_edit')
                        .on('submit.oc3ailab_edit', function (ev) {
                          ev.preventDefault();

                          const handler = window.OC3AILAB_AgentFormHandlers?.[agentClass];

                          if (typeof handler === 'function') {
                            handler($(this), res);
                          } else {
                            $.post(OC3AILAB_TaskAgent.ajax_url, $(this).serialize(), function () {
                              window.OC3AILAB_ModalHelper.hideModal($formModal);
                            }).fail(() => alert('Something went wrong.'));
                          }
                        });

                      // Close link inside modal
                      $formBody.find('.oc3ailab-details-close-link')
                        .off('click.oc3ailab_edit_close')
                        .on('click.oc3ailab_edit_close', function (ev) {
                          ev.preventDefault();
                          window.OC3AILAB_ModalHelper.hideModal($formModal);
                        });

                    }).fail(function () {
                      $btn.prop('disabled', false);
                      alert('AJAX error loading form.');
                      window.OC3AILAB_ModalHelper.hideModal($formModal);
                    });



                  });
                
      $wrapper.find('.close').off('click.oc3ailab_edit_x').on('click.oc3ailab_edit_x', function () {
    const $modal = $(this).closest('.modal');
    window.OC3AILAB_ModalHelper.hideModal($modal);
  });          
                
                
                
                
                
                
                
            });
            </script>
            <?php
        }

        /**
         * Output modal CSS.
         */
        public static function paste_css() {
            ?>
            <style>
                #oc3ailab-task-modal-wrapper .custom-modal-backdrop {
                    position: fixed;
                    top: 0; left: 0;
                    width: 100%; height: 100%;
                    background: rgba(0,0,0,0.5);
                    z-index: 1040;
                    opacity: 0;
                    transition: opacity 0.3s ease;
                }
                #oc3ailab-task-modal-wrapper .custom-modal-backdrop.is-visible {
                    opacity: 1;
                }

                #oc3ailab-task-modal-wrapper .modal {
                    display: none;
                    opacity: 0;
                    transition: opacity 0.4s ease;
                    z-index: 1050;
                }
                #oc3ailab-task-modal-wrapper .modal.is-visible {
                    display: block;
                    opacity: 1;
                }

                #oc3ailab-task-modal-wrapper .modal.is-visible {
                    position: fixed;
                    top: 0; left: 0;
                    width: 100%; height: 100%;
                    overflow: auto;
                }

                #oc3ailab-task-modal-wrapper .modal-dialog {
                    margin: 40px auto;
                    max-width: 700px;
                }

                #oc3ailab-task-modal-wrapper .modal-content {
                    max-height: 90vh;
                    overflow-y: auto;
                }

                #oc3ailab-task-modal-wrapper #oc3ailabAgentSearch {
                    border: 1px solid #ccc;
                    border-radius: 4px;
                    font-size: 14px;
                }

                #oc3ailab-task-modal-wrapper #oc3ailabClearSearch {
                    font-size: 12px;
                    padding: 4px 8px;
                }
                
                #oc3ailabAgentListModal .modal-content, #oc3ailabAgentFormModal .modal-content{
                    top:50px !important;
                }
                
                #oc3ailabAgentListModal .close{
                    position:absolute;
                    left:90%;
                    top:3%;
                }
                
                #oc3ailabAgentListModal .close:hover,#oc3ailabAgentListModal .close:focus{
                    background: none;
                }
                
                /* Agent List Responsive Grid */
                #oc3ailab-task-modal-wrapper #oc3ailabAgentList {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 10px;
                    padding: 0;
                    list-style: none;
                }

                #oc3ailab-task-modal-wrapper #oc3ailabAgentList .list-group-item {
                    border: 1px solid #ddd;
                    border-radius: 4px;
                    padding: 10px;
                    background: #fff;
                    cursor: pointer;
                    text-align: center;
                    transition: background 0.2s ease;
                }

                #oc3ailab-task-modal-wrapper #oc3ailabAgentList .list-group-item:hover {
                    background: #f8f9fa;
                }
                
                @media (min-width: 1400px) {
                    #oc3ailab-task-modal-wrapper #oc3ailabAgentList {
                        grid-template-columns: repeat(3, 1fr);
                    }
                }

                /* Responsive fallback for tablets and mobiles */
                @media (max-width: 768px) {
                    #oc3ailab-task-modal-wrapper #oc3ailabAgentList {
                        grid-template-columns: 1fr; /* Single column on small screens */
                    }
                }

                
                @media (max-width: 768px) {

                    #oc3ailabAgentListModal .close{
                        left:90%;
                        top:3%;
                    }
                }
                
                @media (max-width: 520px){

                    #oc3ailabAgentListModal .close{
                        left:85%;
                        top:3%;
                    }

                }
                
            </style>
            <?php
        }
    }
}

<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_ChatBotLogModel')) {

    class OC3AiLab_ChatBotLogModel {

        public function insertLogRecord($data = []) {

            global $wpdb;
            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_messages_log',
                    array(
                        'id_user' => (int) $data['id_user'],
                        'typeof_message' => (int) $data['typeof_message'],
                        'id_assistant' => (int) $data['id_assistant'],
                        'messages' => wp_json_encode($data['messages']),
                        'parameters' => wp_json_encode($data['parameters']),
                        'ipaddress' => $data['ipaddress'],
                        'chat_id' => $data['chat_id'],
                        'comments' => $data['comments'],
                        'created' => gmdate('Y-m-d H:i:s'),
                        'updated' => gmdate('Y-m-d H:i:s')
                    ),
                    array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );

            return $wpdb->insert_id;
        }

        public function updateLogRecord($id = 0, $data = [], $append_messages = false) {
            global $wpdb;
            $old_msgs = [];
            if ($append_messages) {
                $log_record = $this->getLogRecord($id);
                if (is_object($log_record) && isset($log_record->id) && $log_record->id > 0) {
                    $old_msgs = $log_record->messages;
                    $new_msgs = $data['messages'];
                    $data['messages'] = $old_msgs;
                    foreach ($new_msgs as $nm) {
                        $data['messages'][] = $mn;
                    }
                }
            }

            return $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_messages_log',
                            array(
                                'id_user' => (int) $data['id_user'],
                                'typeof_message' => (int) $data['typeof_message'],
                                'id_assistant' => (int) $data['id_assistant'],
                                'messages' => wp_json_encode($data['messages']),
                                'parameters' => wp_json_encode($data['parameters']),
                                'ipaddress' => $data['ipaddress'],
                                'chat_id' => $data['chat_id'],
                                'comments' => $data['comments'],
                                'updated' => gmdate('Y-m-d H:i:s')
                            ),
                            array('id' => (int) $id),
                            array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s'),
                            array('%d'));
        }

        /* append_mode == 0 - overwrite messages by values stored in  $data including stored in $data['messages']
         * 1 - append stored in $data['messages'] to old data ,
          2 - do not store values from  $data['messages'], but store other info from $data
         *          */

        public function updateLogRecordByChatId($chat_id = '', $data = [], $append_mode = 0) {
            global $wpdb;
            $old_msgs = []; 
            $found = false;
            if ($append_mode > 0) {
                $log_record = $this->getLogRecordByChatId($chat_id);
                if (is_object($log_record) && isset($log_record->id) && $log_record->id > 0) {
                    $old_msgs = $log_record->messages; 
                    $found = true;
                    if ($append_mode == 1) {
                        //$new_msgs = $data['messages'];
                        //$data['messages'] = $old_msgs;
                        //$data['messages'] = $new_msgs;
                        
                    } elseif ($append_mode == 2) {
                        $data['messages'] = $old_msgs;
                    }
                }
            }
            if($found){
                return $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        $wpdb->prefix . 'oc3ailab_messages_log',
                                array(
                                    'id_user' => (int) $data['id_user'],
                                    'typeof_message' => (int) $data['typeof_message'],
                                    'id_assistant' => (int) $data['id_assistant'],
                                    'messages' => wp_json_encode($data['messages']),
                                    'parameters' => wp_json_encode($data['parameters']),
                                    'ipaddress' => $data['ipaddress'],
                                    'comments' => $data['comments'],
                                    'updated' => gmdate('Y-m-d H:i:s')
                                ),
                                array('chat_id' => $chat_id),
                                array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s'),
                                array('%s'));
            }else{
                if(isset($data['messages']) && is_array($data['messages']) && isset($data['messages']['role'])  && isset($data['messages']['content'])){
                    $data['messages'] = [['role' => $data['messages']['role'], 'content' => $data['messages']['content']]];
                }
                return $this->insertLogRecord($data);
            }
        }

        public function getLogRecord($id = 0, $raw = false) {
            global $wpdb;
            $row = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_messages_log WHERE id = %d  ", [(int) $id]));
            if (!$raw) {
                $this->filterLogFields($row);
            }
            return $row;
        }

        public function getLogRecordByChatId($chat_id = '') {
            global $wpdb;
            $row = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_messages_log WHERE chat_id LIKE %s  ", [$chat_id]));
            $this->filterLogFields($row);
            return $row;
        }

        public function getLogRecords($load_disabled = false) {
            global $wpdb;
            if (!$load_disabled) {
                return $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                        $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_messages_log WHERE selected = %d AND typeof_message > 0", 0));
            }

            return $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    "SELECT * FROM " . $wpdb->prefix . "oc3ailab_messages_log WHERE  typeof_message > 0 ");
        }

        public function searchLogRecords($type = 0, $search = '', $page = 1, $records_per_page = 20, $show_selected_only = false) {

            global $wpdb;
            $par_arr = [0, 100]; // Default pagination values
            $type_present = false;
            $search_present = false;
            $limit_part_present = false;

            // Handle type condition
            if ($type > 0) {
                $type_present = true;
                $type = (int) $type;
            }

            // Handle search condition
            if (!empty($search)) {
                $search_present = true;
                $search = sanitize_text_field($search);
            }

            // Handle pagination
            if ($records_per_page > 0 && $page > 0) {
                $limit_part_present = true;
                $par_arr[0] = ($page - 1) * $records_per_page;
                $par_arr[1] = $records_per_page;
            }

            // Handle selected condition
            $selected_condition = $show_selected_only ? " AND selected = 1 " : "";

            if ($type_present && $search_present && $limit_part_present) {
                if ($show_selected_only) {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE typeof_message = %d AND messages LIKE %s  AND selected = 1 ",
                                    $type, '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE typeof_message = %d AND messages LIKE %s  AND selected = 1  LIMIT %d, %d",
                                    $type, '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                } else {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
                     LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
                     WHERE typeof_message = %d AND messages LIKE %s ",
                                    $type, '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
                     LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
                     WHERE typeof_message = %d AND messages LIKE %s  LIMIT %d, %d",
                                    $type, '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                }
            } elseif ($search_present && $limit_part_present) {
                if ($show_selected_only) {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE messages LIKE %s  AND selected = 1 ",
                                    '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE messages LIKE %s  AND selected = 1  LIMIT %d, %d",
                                    '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                } else {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE messages LIKE %s ",
                                    '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE messages LIKE %s  LIMIT %d, %d",
                                    '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                }
            } elseif ($limit_part_present) {
                if ($show_selected_only) {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE 1  AND selected = 1 "
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE 1  AND selected = 1  LIMIT %d, %d",
                                    $par_arr[0], $par_arr[1]
                            )
                    );
                } else {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE 1 "
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE 1  LIMIT %d, %d",
                                    $par_arr[0], $par_arr[1]
                            )
                    );
                }
            } else {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE 1 "
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_messages_log AS a 
             LEFT JOIN {$wpdb->prefix}oc3ailab_chatbots AS b ON a.id_assistant = b.id 
             WHERE 1 "
                );
            }

            return ['cnt' => $cnt, 'rows' => $rows];
        }

        public function filterLogFields(&$row) {
            if (!isset($row) || !is_object($row)) {
                return $row;
            }
            if (isset($row) && is_object($row) && strlen($row->messages) > 1 && $row->messages != null) {
                $row->messages = json_decode($row->messages, true);
                $messages = $row->messages;
                $new_messages = [];
                foreach ($messages as $idx => $b_msg) {
                    if (is_array($b_msg)) {
                        $keys = array_map('sanitize_text_field', array_keys($b_msg));
                        $vals = $b_msg;
                        $b_msg = [];
                        foreach ($keys as $i => $key) {
                            $b_msg[$key] = sanitize_text_field($vals[$key]);
                        }
                        $new_messages[sanitize_text_field($idx)] = $b_msg;
                    } else {
                        $new_messages[sanitize_text_field($idx)] = sanitize_text_field($b_msg);
                    }
                }
                $row->messages = $new_messages;
            } elseif(isset($row) && is_object($row)) {
                $row->messages = [];
            }
            if (strlen($row->parameters) > 1 && $row->parameters != null) {
                $row->parameters = json_decode($row->parameters, true);
                $parameters = $row->parameters;
                $new_parameters = [];
                foreach ($parameters as $idx => $b_opt) {
                    $new_parameters[sanitize_text_field($idx)] = sanitize_text_field($b_opt);
                }
                $row->parameters = $new_parameters;
            } else {
                $row->parameters = [];
            }
            $row->typeof_message = (int) $row->typeof_message;
            $row->id_assistant = (int) $row->id_assistant;
            $row->id_user = (int) $row->id_user;
            $row->ipaddress = sanitize_text_field($row->ipaddress);
            $row->chat_id = sanitize_text_field($row->chat_id);
            $row->comments = sanitize_text_field($row->comments);
            $row->created = sanitize_text_field($row->created);
            $row->updated = sanitize_text_field($row->updated);
            $row->selected = $row->selected == 1 ? $row->selected : 0;
            return $row;
        }

        public function toggleLogRecord($id, $selected) {
            global $wpdb;
            return $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_messages_log',
                            array(
                                'selected' => (int) $selected
                            ),
                            array('id' => (int) $id),
                            array('%d'),
                            array('%d')
                    );
        }

        public function toggleLogRecordByChatId($chat_id, $selected) {
            global $wpdb;
            return $wpdb->update(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_messages_log',
                            array(
                                'selected' => (int) $selected
                            ),
                            array('chat_id' => $chat_id),
                            array('%d'),
                            array('%s')
                    );
        }

        public function deleteLogRecord($id = 0) {
            global $wpdb;
            return $wpdb->delete(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_messages_log',
                            array(
                                'id' => (int) $id
                            ),
                            array(
                                '%d'
            ));
        }

        public function parseMessages($typeof_message, $messages_str) {

            if ($typeof_message == 1) {
                $messages = json_decode($messages_str, true);
                $new_messages = [];
                foreach ($messages as $idx => $b_msg) {
                    if (is_array($b_msg)) {
                        $keys = array_map('sanitize_text_field', array_keys($b_msg));
                        $vals = $b_msg;
                        $b_msg = [];
                        foreach ($keys as $i => $key) {
                            $b_msg[$key] = sanitize_text_field($vals[$key]);
                        }
                        $new_messages[sanitize_text_field($idx)] = $b_msg;
                    } else {
                        $new_messages[sanitize_text_field($idx)] = sanitize_text_field($b_msg);
                    }
                }
                return $new_messages;
            }
            return json_decode($messages_str, true);
        }

        public function parseParameters($row) {
            $pars = json_decode($row->parameters, true);
            if (isset($row->hash_code) && $row->hash_code != null) {
                $pars['bot_id'] = sanitize_text_field($row->hash_code);
            } else {
                $pars['bot_id'] = '';
            }
            if (isset($row->chat_id) && $row->chat_id != null) {
                $pars['chat_id'] = sanitize_text_field($row->chat_id);
            } else {
                $pars['chat_id'] = '';
            }
            if (isset($row->created) && $row->created != null) {
                $pars['created'] = sanitize_text_field($row->created);
            } else {
                $pars['created'] = '';
            }
            if (isset($row->updated) && $row->updated != null) {
                $pars['updated'] = sanitize_text_field($row->updated);
            } else {
                $pars['updated'] = '';
            }
            return $pars;
        }
    }

}

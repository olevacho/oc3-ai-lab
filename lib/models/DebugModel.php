<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_DebugModel')) {

    class OC3AiLab_DebugModel {

        public function insertDebugRecord($data = []) {

            global $wpdb;
            $wpdb->insert(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_debug_log',
                    array(
                        'id_user' => (int) $data['id_user'],
                        'typeof_message' => (int) $data['typeof_message'],
                        'id_actor' => (int) $data['id_actor'],/*id_assistant*/
                        'messages' => wp_json_encode($data['messages']),
                        'sourcetable' => $data['sourcetable'],
                        'ipaddress' => $data['ipaddress'],
                        'event_id' => $data['event_id'],/*chat_id*/
                        'comments' => $data['comments'],
                        'created' => gmdate('Y-m-d H:i:s'),
                        'updated' => gmdate('Y-m-d H:i:s')
                    ),
                    array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );

            return $wpdb->insert_id;
        }



        public function getDebugRecord($id = 0) {
            global $wpdb;
            $row = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_debug_log WHERE id = %d  ", [(int) $id]));
            $this->filterLogFields($row);
            return $row;
        }

        public function getLogRecordByEventId($event_id = '') {
            global $wpdb;
            $row = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare("SELECT * FROM " . $wpdb->prefix . "oc3ailab_debug_log WHERE event_id LIKE %s  ", [$event_id]));
            $this->filterLogFields($row);
            return $row;
        }

        public function getDebugRecords() {
            global $wpdb;

            return $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    "SELECT * FROM " . $wpdb->prefix . "oc3ailab_debug_log  ");
        }

        public function searchDebugRecords($type = 0, $search = '', $page = 1, $records_per_page = 20, $show_selected_only = false) {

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



            if ($type_present && $search_present && $limit_part_present) {
                if ($show_selected_only) {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE typeof_message = %d AND messages LIKE %s   ",
                                    $type, '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE typeof_message = %d AND messages LIKE %s   LIMIT %d, %d",
                                    $type, '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                } else {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
                     WHERE typeof_message = %d AND messages LIKE %s ",
                                    $type, '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
                     WHERE typeof_message = %d AND messages LIKE %s  LIMIT %d, %d",
                                    $type, '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                }
            } elseif ($search_present && $limit_part_present) {
                if ($show_selected_only) {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE messages LIKE %s  AND selected = 1 ",
                                    '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE messages LIKE %s  AND selected = 1  LIMIT %d, %d",
                                    '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                } else {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE messages LIKE %s ",
                                    '%' . $search . '%'
                            )
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE messages LIKE %s  LIMIT %d, %d",
                                    '%' . $search . '%', $par_arr[0], $par_arr[1]
                            )
                    );
                }
            } elseif ($limit_part_present) {
                if ($show_selected_only) {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE 1  AND selected = 1 "
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE 1  AND selected = 1  LIMIT %d, %d",
                                    $par_arr[0], $par_arr[1]
                            )
                    );
                } else {
                    $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE 1 "
                    );

                    $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                            $wpdb->prepare(
                                    "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE 1  LIMIT %d, %d",
                                    $par_arr[0], $par_arr[1]
                            )
                    );
                }
            } else {
                $cnt = $wpdb->get_var(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT COUNT(*) FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
             WHERE 1 "
                );

                $rows = $wpdb->get_results(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                                "SELECT a.*, b.hash_code FROM {$wpdb->prefix}oc3ailab_debug_log AS a 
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

            $row->typeof_message = (int) $row->typeof_message;
            $row->id_actor = (int) $row->id_actor;
            $row->id_user = (int) $row->id_user;
            $row->ipaddress = sanitize_text_field($row->ipaddress);
            $row->event_id = sanitize_text_field($row->event_id);
            $row->comments = sanitize_text_field($row->comments);
            $row->created = sanitize_text_field($row->created);
            $row->updated = sanitize_text_field($row->updated);
            $row->selected = $row->selected == 1 ? $row->selected : 0;
            return $row;
        }


        public function deleteDebugRecord($id = 0) {
            global $wpdb;
            return $wpdb->delete(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prefix . 'oc3ailab_debug_log',
                            array(
                                'id' => (int) $id
                            ),
                            array(
                                '%d'
            ));
        }

        

    }

}

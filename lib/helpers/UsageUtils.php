<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_UsageUtils')) {

    class OC3AiLab_UsageUtils {

        public static function recordUsage($model, $id_user = 0, $type_of_resource = 1, $id_resource = 0, $in_tokens = 0, $out_tokens = 0, $args = []) {
            global $wpdb;

            // Table name (use WP prefix, don't hardcode)
            $table = $wpdb->prefix . 'oc3ailab_usage';

            // Defaults + sanitize args
            $args = wp_parse_args($args, [
                'resource_session_id' => '',
                'details' => null, // string|array|null
            ]);

            // WP-local time
            $now_ts = current_time('timestamp');       // site timezone, as UNIX ts
            $today = gmdate('Y-m-d', $now_ts + (int) (get_option('gmt_offset') * HOUR_IN_SECONDS));
            $h = (int) gmdate('G', $now_ts + (int) (get_option('gmt_offset') * HOUR_IN_SECONDS));
            $i = (int) gmdate('i', $now_ts + (int) (get_option('gmt_offset') * HOUR_IN_SECONDS));
            $s = (int) gmdate('s', $now_ts + (int) (get_option('gmt_offset') * HOUR_IN_SECONDS));
            $sec_in_d = ($h * 3600) + ($i * 60) + $s;

            // Normalize fields
            $type_of_resource = (int) $type_of_resource;
            $id_user = (int) $id_user;
            $model = (string) $model;
            $id_resource = (string) $id_resource;
            $resource_session_id = (string) ($args['resource_session_id'] ?? '');
            $details_in = $args['details'];

            // Coerce details to a string (JSON if array/object)
            if (is_array($details_in) || is_object($details_in)) {
                $details_in = wp_json_encode($details_in);
            } elseif (!is_string($details_in)) {
                $details_in = null;
            }

            // Look for existing row for TODAY with same key tuple
            $existing = $wpdb->get_row(/* phpcs:ignore WordPress.DB.DirectDatabaseQuery */
                    $wpdb->prepare(
                            "SELECT * FROM {$wpdb->prefix}oc3ailab_usage
             WHERE type_of_resource = %d
               AND id_resource      = %s
               AND id_user          = %d
               AND model            = %s
               AND date_updated     = %s
             LIMIT 1",
                            $type_of_resource, $id_resource, $id_user, $model, $today
                    ),
                    ARRAY_A
            );

            if ($existing) {
                // Accumulate tokens; keep/override session id if provided
                $new_in = (int) ($existing['input_tokens'] ?? 0) + (int) $in_tokens;
                $new_out = (int) ($existing['output_tokens'] ?? 0) + (int) $out_tokens;

                // Merge details (append with newline if both present)
                $details = $existing['details'] ?? '';
                if (is_string($details_in) && $details_in !== '') {
                    $details = ($details ? ($details . "\n") : '') . $details_in;
                }

                $data = [
                    'time_updated' => $sec_in_d,
                    'input_tokens' => $new_in,
                    'output_tokens' => $new_out,
                    'details' => $details,
                ];

                // Only overwrite resource_session_id if caller provided one
                if ($resource_session_id !== '') {
                    $data['resource_session_id'] = $resource_session_id;
                }

                $updated = $wpdb->update(
                        $table,
                        $data,
                        [
                            'type_of_resource' => $type_of_resource,
                            'id_resource' => $id_resource,
                            'id_user' => $id_user,
                            'model' => $model,
                            'date_updated' => $today,
                        ],
                        [
                            '%d', // time_updated
                            '%d', // input_tokens
                            '%d', // output_tokens
                            '%s', // details
                        // resource_session_id (optional) handled below if present
                        ],
                        ['%d', '%s', '%d', '%s', '%s']
                );

                // If we did include resource_session_id above, $wpdb->update() format should match:
                if ($resource_session_id !== '') {
                    // Re-run with formats including session id to keep formats correct.
                    $updated = $wpdb->update(
                            $table,
                            [
                                'time_updated' => $sec_in_d,
                                'input_tokens' => $new_in,
                                'output_tokens' => $new_out,
                                'details' => $details,
                                'resource_session_id' => $resource_session_id,
                            ],
                            [
                                'type_of_resource' => $type_of_resource,
                                'id_resource' => $id_resource,
                                'id_user' => $id_user,
                                'model' => $model,
                                'date_updated' => $today,
                            ],
                            ['%d', '%d', '%d', '%s', '%s'],
                            ['%d', '%s', '%d', '%s', '%s']
                    );
                }

                return [
                    'action' => 'updated',
                    'rows' => (int) $updated,
                    'id' => isset($existing['id']) ? (int) $existing['id'] : null,
                ];
            }

            // Insert new row
            $inserted = $wpdb->insert(
                    $table,
                    [
                        'type_of_resource' => $type_of_resource,
                        'id_resource' => $id_resource,
                        'id_user' => $id_user,
                        'resource_session_id' => $resource_session_id,
                        'model' => $model,
                        'date_updated' => $today,
                        'time_updated' => $sec_in_d,
                        'input_tokens' => (int) $in_tokens,
                        'output_tokens' => (int) $out_tokens,
                        'details' => $details_in,
                    ],
                    ['%d', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%s']
            );

            return [
                'action' => 'inserted',
                'rows' => (int) $inserted,
                'id' => (int) $wpdb->insert_id,
            ];
        }
        
        
    }

}

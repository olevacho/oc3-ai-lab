<?php

if (!defined('ABSPATH'))
    exit;

if (!class_exists('OC3AiLab_FileExtender')) {

    class OC3AiLab_FileExtender {

        public function __construct() {
            add_filter('oc3ailab_assistantapi_filter_response_v2', array($this, 'assistantapiFilterResponse'), 10, 3);
        }

        function assistantapiFilterResponse($value, $annotations, $response) {
            foreach ($annotations as $annotation) {
                if (isset($annotation['file_path']['file_id']) && isset($annotation['text'])) {
                    $file_id = $annotation['file_path']['file_id'];
                    $file_name = 'answer_' . wp_rand(10000, 99999) . '_' . sanitize_file_name($annotation['text']);

                    $file_url = $this->downloadOpenaiFile($file_id, $file_name);

                    if ($file_url) {
                        $dlink = '<a  target="blank"  href="' . esc_url($file_url) . '">' . esc_html__('Download file', 'oc3-ai-lab') . '</a>';
                        $value = str_replace($annotation['text'], $dlink, $value);
                    }

                    // Set a transient that expires in 2 hours
                    set_transient('oc3al_delete_uploaded_file_' . $file_id, $file_id, HOUR_IN_SECONDS * 2);

                    // Set a cron job to delete the file in 1 hour 45 minutes
                    if (!wp_next_scheduled('delete_uploaded_file', array($file_id))) {
                        wp_schedule_single_event(time() + (HOUR_IN_SECONDS * 1.75), 'delete_uploaded_file', array($file_id));
                    }
                } elseif (isset($annotation['type']) && $annotation['type'] == 'file_citation' && isset($annotation['file_citation']) && is_array($annotation['file_citation']) && isset($annotation['file_citation']['file_id'])) {
                    $file_id = $annotation['file_citation']['file_id'];
                    $file_name = 'annotation_' . wp_rand(100000, 999999) . '_';
                    $file_url = $this->downloadOpenaiFile($file_id, $file_name);
                    if ($file_url) {
                        $dlink = '<a  target="blank"  href="' . esc_url($file_url) . '">' . esc_html__('Download annotation', 'oc3-ai-lab') . '</a>';
                        $value = str_replace($annotation['text'], $dlink, $value);
                    }
                    // Set a transient that expires in 2 hours
                    set_transient('oc3al_delete_uploaded_file_' . $file_id, $file_id, HOUR_IN_SECONDS * 2);

                    // Set a cron job to delete the file in 1 hour 45 minutes
                    if (!wp_next_scheduled('delete_uploaded_file', array($file_id))) {
                        wp_schedule_single_event(time() + (HOUR_IN_SECONDS * 1.75), 'delete_uploaded_file', array($file_id));
                    }
                }
            }
            return $value;
        }

        public function downloadOpenaiFile($file_id, $filename) {
            global $wp_filesystem;

            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }

            $uploads_dir = wp_upload_dir();
            $downloads_dir = trailingslashit($uploads_dir['basedir'] . '/oc3alext_files/');
            if (!$this->createDirectory($downloads_dir)) {
                return false;
            }

            $api_key = esc_attr(get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key'));
            if (empty($api_key)) {
                return false;
            }

            $api_file_url = "https://api.openai.com/v1/files/$file_id/content";
            $response = wp_remote_get($api_file_url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $api_key,
                ],
                'timeout' => 15,
            ]);

            if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
                return false;
            }

            $file_path = $downloads_dir . $filename;
            $file_contents = wp_remote_retrieve_body($response);

            if (!$wp_filesystem->put_contents($file_path, $file_contents, FS_CHMOD_FILE)) {
                return false;
            }

            return $uploads_dir['baseurl'] . '/oc3alext_files/' . $filename;
        }

        function createDirectory($dir_path) {
            global $wp_filesystem;

            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }

            if (!$wp_filesystem->mkdir($dir_path, FS_CHMOD_DIR) && !$wp_filesystem->is_dir($dir_path)) {
                return false;
            }

            $index_file_path = trailingslashit($dir_path) . 'index.php';
            if (!$wp_filesystem->exists($index_file_path)) {
                $file_content = "<?php echo 'Hello'; ?>";
                $wp_filesystem->put_contents($index_file_path, $file_content, FS_CHMOD_FILE);
            }

            return true;
        }

        function assistantapiFilterResponseStream($value, $annotations, $response) {

            $downloaded_files = [];

            // 🔹 1. Handle File Annotations (if they exist)
            foreach ($annotations as $annotation) {
                //$outputannotations[] = $annotation;
                if (isset($annotation['file_citation']['file_id']) && isset($annotation['text'])) {
                    $file_id = $annotation['file_citation']['file_id'];
                    $file_name = 'answer_' . wp_rand(10000, 99999) . '_' . sanitize_file_name($annotation['text']); // . '.docx';
                    // Download file
                    $file_url = $this->downloadOpenaiFileStream($file_id, $file_name);

                    if ($file_url) {
                        $downloaded_files[$file_id] = $file_url;
                        $dlink = '<a  target="blank"  href="' . esc_url($file_url) . '" download>' . esc_html__('Download File', 'oc3-ai-lab') . '</a>';
                        $value = str_replace($annotation['text'], $dlink, $value);
                    }
                }

                if (isset($annotation['type']) && isset($annotation['text']) && $annotation['type'] == 'file_path' && isset($annotation['file_path']) && isset($annotation['file_path']['file_id'])) {
                    $file_id = $annotation['file_path']['file_id'];
                    $file_name = 'answer_' . wp_rand(10000, 99999) . '_' . sanitize_file_name($annotation['text']);

                    // Download file
                    $file_url = $this->downloadOpenaiFileStream($file_id, $file_name);

                    if ($file_url) {
                        $downloaded_files[$file_id] = $file_url;
                        $dlink = '<a  target="blank"  href="' . esc_url($file_url) . '" download>' . esc_html__('Download File', 'oc3-ai-lab') . '</a>';
                        $value = str_replace($annotation['text'], $dlink, $value);
                    }
                }
            }

            // 🔹 2. Handle Direct `file_id` in `$response` (Files Sent Separately)
            if (isset($response['file_id']) && !isset($downloaded_files[$response['file_id']])) {
                $file_id = $response['file_id'];

                // Use provided file name or generate a default one
                $original_name = isset($response['file_name']) ? sanitize_file_name($response['file_name']) : 'file_from_openai';

                // Extract file extension dynamically
                $extension = pathinfo($original_name, PATHINFO_EXTENSION);
                if (empty($extension)) {
                    $extension = 'txt'; // Default to .txt if no extension is found
                }

                $file_name = 'answer_' . wp_rand(10000, 99999) . '_' . $original_name;

                // Download the file
                $file_url = $this->downloadOpenaiFileStream($file_id, $file_name);

                if ($file_url) {
                    $downloaded_files[$file_id] = $file_url;
                    $dlink = '<a target="blank" href="' . esc_url($file_url) . '" download>' . esc_html__('Download File', 'oc3-ai-lab') . '</a>';

                    // If `$value` is empty, just return the file link
                    if (empty($value)) {
                        $value = "<br><strong>Download:</strong> $dlink";
                    } else {
                        $value .= "<br><strong>Download:</strong> $dlink";
                    }
                }
            }

            return $value;
        }

        public function downloadOpenaiFileStream($file_id, $filename) {
            global $wp_filesystem;

            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }

            // Define upload directory
            $uploads_dir = wp_upload_dir();
            $downloads_dir = trailingslashit($uploads_dir['basedir'] . '/oc3alext_files/');

            if (!$this->createDirectoryStream($downloads_dir)) {
                return false;
            }

            $api_key = esc_attr(get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key'));
            if (empty($api_key)) {
                return false;
            }

            $api_file_url = "https://api.openai.com/v1/files/$file_id/content";
            $response = wp_remote_get($api_file_url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $api_key,
                ],
                'timeout' => 30, // Increase timeout for large files
            ]);

            if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
                return false;
            }

            // Save file to media directory
            $file_path = $downloads_dir . $filename;
            $file_contents = wp_remote_retrieve_body($response);

            if (!$wp_filesystem->put_contents($file_path, $file_contents, FS_CHMOD_FILE)) {
                return false;
            }

            // Get the publicly accessible URL
            $file_url = $uploads_dir['baseurl'] . '/oc3alext_files/' . $filename;

            return $file_url;
        }
        
        function createDirectoryStream($dir_path) {
            return $this->createDirectory($dir_path);
        }
        
        /*
        function createDirectoryStream($dir_path) {
            global $wp_filesystem;

            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }

            if (!$wp_filesystem->mkdir($dir_path, FS_CHMOD_DIR) && !$wp_filesystem->is_dir($dir_path)) {
                return false;
            }

            $index_file_path = trailingslashit($dir_path) . 'index.php';
            if (!$wp_filesystem->exists($index_file_path)) {
                $file_content = "<?php echo 'Hello'; ?>";
                $wp_filesystem->put_contents($index_file_path, $file_content, FS_CHMOD_FILE);
            }

            return true;
        }
        */
    }

}

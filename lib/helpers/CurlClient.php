<?php

if (!class_exists('OC3AiLab_CurlClient')) {

    class OC3AiLab_CurlClient {

        public static $stream_answer = '';

        public static function sendCurlRequest($url, $options) {//to Remove
        }

        

        public static function uploadFile($file_path, $url, $api_key) {
            global $wp_filesystem;

            // Initialize WP_Filesystem
            if (!function_exists('request_filesystem_credentials')) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            if (!WP_Filesystem()) {
                return [
                    'code' => 500,
                    'error_msg' => 'Unable to initialize WP_Filesystem.',
                    'id' => '',
                    'filename' => $file_path,
                ];
            }

            if (!$wp_filesystem->exists($file_path)) {
                return [
                    'code' => 400,
                    'error_msg' => 'File does not exist.',
                    'id' => '',
                    'filename' => $file_path,
                ];
            }

            // Read file contents using WP_Filesystem
            $file_data = $wp_filesystem->get_contents($file_path);
            if ($file_data === false) {
                return [
                    'code' => 400,
                    'error_msg' => 'Unable to read file contents.',
                    'id' => '',
                    'filename' => $file_path,
                ];
            }

            // Prepare headers
            $headers = [
                'Authorization' => 'Bearer ' . $api_key,
            ];

            // Prepare the file for multipart/form-data
            $boundary = wp_generate_password(24, false);
            $headers['Content-Type'] = 'multipart/form-data; boundary=' . $boundary;

            // Construct multipart body
            $body = "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"purpose\"\r\n\r\n";
            $body .= "assistants\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"file\"; filename=\"" . basename($file_path) . "\"\r\n";
            $body .= "Content-Type: application/octet-stream\r\n\r\n";
            $body .= $file_data . "\r\n";
            $body .= "--{$boundary}--\r\n";

            // Send the POST request using wp_remote_post
            $response = wp_remote_post($url, [
                'headers' => $headers,
                'body' => $body,
                'timeout' => 50
            ]);

            // Check for errors
            if (is_wp_error($response)) {
                return [
                    'code' => 400,
                    'error_msg' => $response->get_error_message(),
                    'id' => '',
                    'filename' => $file_path,
                ];
            }

            // Decode the response body
            $response_body = wp_remote_retrieve_body($response);
            $http_status = wp_remote_retrieve_response_code($response);

            $response_data = json_decode($response_body, true);

            if ($http_status !== 200 || isset($response_data['error'])) {
                $error_message = $response_data['error']['message'] ?? 'Unknown error.';
                return [
                    'error_msg' => $error_message,
                    'code' => $http_status,
                    'id' => '',
                    'filename' => $file_path,
                ];
            }

            // Successful response
            return [
                'code' => $http_status,
                'filename' => $file_path,
                'id' => $response_data['id'] ?? '',
                'error_msg' => '',
            ];
        }
        
        public static function openStream($url, $options){
            return false;
        }
        
    }

}
<?php

if (!defined('ABSPATH')) {
    exit;
}

final class OC3AiLab_N8n_Endpoint {
    private const MAX_RESPONSE_BYTES = 1048576;

    private const MAX_REDIRECTS = 5;

    public static function hostnameHttpsAvailable() {
        return function_exists('curl_setopt_array') && defined('CURLOPT_RESOLVE')
            && class_exists(\WpOrg\Requests\Transport\Curl::class)
            && \WpOrg\Requests\Transport\Curl::test(['ssl' => true]);
    }

    public function validate($url, $allow_private, $unrestricted = false) {
        $parts = wp_parse_url($url);
        if (!is_array($parts) || !preg_match('~\Ahttps?://[^/\x3f#]+(?:[/?][^#]*)?\z~i', $url)
            || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || sanitize_url($url, ['http', 'https']) !== $url
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return $this->policyError(__('Enter an absolute HTTP or HTTPS n8n webhook URL without credentials or a fragment.', 'oc3-ai-lab'));
        }

        if ($unrestricted) {
            return ['url' => $url];
        }

        $host = strtolower($parts['host']);
        $literal = trim($host, '[]');
        $is_ip = filter_var($literal, FILTER_VALIDATE_IP) !== false;
        if ($is_ip && $host !== (strpos($literal, ':') !== false ? '[' . $literal . ']' : $literal)) {
            return $this->policyError(__('Use brackets around IPv6 addresses only.', 'oc3-ai-lab'));
        }
        if (!$is_ip && (!preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/', $host)
            || preg_match('/(?:^|\.)(?:[0-9]+|0x[0-9a-f]+)\z/', $host)
            || preg_match('/(?:^|\.)(?:metadata|instance-data)(?:\.|$)/', $host))) {
            return $this->policyError(__('The n8n webhook hostname is blocked by the outbound URL policy.', 'oc3-ai-lab'));
        }

        $scheme = strtolower($parts['scheme']);
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        // Reject authorities that PHP and the HTTP transport could interpret differently.
        $authority = substr($url, strpos($url, '://') + 3);
        $authority = substr($authority, 0, strcspn($authority, '/?'));
        if ($port < 1 || $port > 65535
            || strtolower($authority) !== $host . (isset($parts['port']) ? ':' . $port : '')) {
            return $this->policyError(__('The n8n webhook authority is invalid.', 'oc3-ai-lab'));
        }

        $addresses = $is_ip ? [$literal] : $this->resolve($host);
        if (!$addresses) {
            return new WP_Error('n8n_dns', __('The n8n webhook hostname could not be resolved.', 'oc3-ai-lab'));
        }
        $scopes = [];
        foreach ($addresses as $address) {
            $scope = $this->scope($address);
            if ($scope === 'blocked') {
                return $this->policyError(__('The n8n webhook resolves to a blocked destination, such as a link-local, metadata, or reserved address.', 'oc3-ai-lab'));
            }
            $scopes[$scope] = true;
        }
        if (isset($scopes['private']) && !$allow_private) {
            return new WP_Error('n8n_private_disabled', __('The n8n webhook resolves to a private network address. A trusted administrator can enable “Allow private network endpoints” in n8n Advanced Security Settings for this chatbot.', 'oc3-ai-lab'));
        }
        if (count($scopes) !== 1 || ($scheme === 'http' && isset($scopes['public']))) {
            return $this->policyError(__('Public n8n webhooks require HTTPS. A webhook hostname must resolve exclusively to public or exclusively to private addresses.', 'oc3-ai-lab'));
        }

        return [
            'url' => $scheme . '://' . strtolower($authority) . substr($url, strlen($scheme) + 3 + strlen($authority)),
            'scheme' => $scheme,
            'authority' => strtolower($authority),
            'host' => $host,
            'port' => $port,
            'address' => reset($addresses),
            'literal' => $is_ip,
        ];
    }

    public static function isCredentialHeader($name) {
        return is_string($name) && preg_match('/\A[!#$%&\x27*+.^_`|~0-9A-Za-z-]+\z/', $name)
            && !preg_match('/\A(?:proxy-|sec-|x-forwarded-)/i', $name)
            && !in_array(strtolower($name), [
                'host', 'forwarded', 'connection', 'content-length', 'content-type', 'content-encoding',
                'transfer-encoding', 'accept-encoding', 'expect', 'upgrade', 'te', 'trailer', 'keep-alive',
            ], true);
    }

    /**
     * Send a JSON payload using persisted settings from the resolved chatbot.
     * Chat delivery and Test Connection can share this entry point.
     */
    public function post(array $settings, array $payload) {
        $url = $settings['webhook_url'] ?? '';
        if (!is_string($url) || $url === '') {
            return new WP_Error('n8n_unconfigured', __('Configure an n8n webhook URL first.', 'oc3-ai-lab'));
        }
        $unrestricted = ($settings['disable_endpoint_security'] ?? false) === true;
        $allow_private = ($settings['allow_private_endpoints'] ?? false) === true;
        $verify_tls = ($settings['verify_tls_certificate'] ?? true) === true;
        $allow_redirects = ($settings['allow_http_redirects'] ?? false) === true;
        $target = $this->validate($url, $allow_private, $unrestricted);
        if (is_wp_error($target)) {
            return $target;
        }

        $headers = $this->headers($settings);
        if (is_wp_error($headers)) {
            return $headers;
        }
        $body = wp_json_encode($payload);
        if ($body === false) {
            return new WP_Error('n8n_payload', __('The n8n request could not be encoded.', 'oc3-ai-lab'));
        }

        $timeout = max(1, (int) ($settings['timeout'] ?? 60));
        $method = 'POST';
        for ($hop = 0; ; ++$hop) {
            $response = $this->send($target, $headers, $body, $method, $timeout, $verify_tls, $unrestricted, $allow_redirects);
            if (is_wp_error($response)) {
                return $response;
            }
            $status = (int) wp_remote_retrieve_response_code($response);
            if ($status < 300 || $status >= 400) {
                return ['status' => $status, 'body' => wp_remote_retrieve_body($response)];
            }
            if (!$allow_redirects) {
                return $this->policyError(__('The n8n webhook returned a redirect. Enable redirects or configure the final webhook URL directly.', 'oc3-ai-lab'), ['upstream_status' => $status, 'redirect' => true]);
            }

            // Unrestricted redirects, including their credentials, belong to the WordPress HTTP API.
            $location = wp_remote_retrieve_header($response, 'location');
            if ($unrestricted || !is_string($location) || $location === '' || in_array($status, [304, 305, 306], true)) {
                return ['status' => $status, 'body' => wp_remote_retrieve_body($response)];
            }
            if ($hop >= self::MAX_REDIRECTS) {
                return $this->policyError(__('The n8n webhook exceeded the redirect limit.', 'oc3-ai-lab'), ['upstream_status' => $status, 'redirect' => true]);
            }

            $destination = \WpOrg\Requests\Iri::absolutize($target['url'], $location);
            $next = $this->validate($destination ? $destination->uri : '', $allow_private);
            if (is_wp_error($next)) {
                $next->add_data(['upstream_status' => $status, 'redirect' => true]);
                return $next;
            }
            if ([$target['scheme'], $target['host'], $target['port']] !== [$next['scheme'], $next['host'], $next['port']]) {
                // All authentication modes contribute exactly one header. A later hop cannot restore it.
                $headers = array_intersect_key($headers, ['Content-Type' => true, 'Accept-Encoding' => true]);
            }
            if (in_array($status, [302, 303], true)) {
                $method = 'GET';
                $body = '';
            }
            $target = $next;
        }
    }

    private function send($target, $headers, $body, $method, $timeout, $verify_tls, $unrestricted, $allow_redirects) {
        $scope = wp_generate_uuid4();
        $failure = null;
        $configure = static function (&$request_url, &$request_headers, &$data, &$request_method, &$options) use ($scope, $target, $headers, $body, $verify_tls, $unrestricted, &$failure) {
            if (($request_headers['X-OC3AILAB-Request-Scope'] ?? null) !== $scope) {
                return;
            }

            // Keep credentials and payload out of the outer HTTP API arguments and its debug action.
            $request_headers = $headers;
            $data = $body;
            $options['verify'] = $verify_tls ? ABSPATH . WPINC . '/certificates/ca-bundle.crt' : false;
            $options['verifyname'] = $verify_tls;
            if (!$unrestricted && !$target['literal'] && empty($options['proxy'])) {
                self::registerPin($options['hooks'], $target);
            }
            $abort = static function ($code) use (&$failure) {
                $failure = $code;
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The exception type is an internal literal selected by the response-limit hooks.
                throw new \WpOrg\Requests\Exception('The n8n HTTP response exceeded its processing limits.', $code);
            };
            $options['hooks']->register('request.progress', static function ($chunk, $received) use ($abort) {
                if ($received + strlen($chunk) > self::MAX_RESPONSE_BYTES) {
                    $abort('n8n_response_size');
                }
            });
            $options['hooks']->register('requests.before_parse', static function ($raw) use ($abort) {
                // Requests automatically decompresses when it sees this header.
                $end = strpos($raw, "\r\n\r\n");
                if ($end !== false && preg_match('/^content-encoding\s*:/im', substr($raw, 0, $end))) {
                    $abort('n8n_response_encoding');
                }
            });
        };

        add_action('requests-requests.before_request', $configure, PHP_INT_MAX, 5);
        try {
            // Protected validation covers private endpoints and ports that wp_safe_remote_* would reject.
            $args = [
                'headers' => ['X-OC3AILAB-Request-Scope' => $scope],
                'body' => '',
                'timeout' => $timeout,
                'redirection' => $unrestricted && $allow_redirects ? self::MAX_REDIRECTS : 0,
                'sslverify' => $verify_tls,
                'reject_unsafe_urls' => false,
                'decompress' => false,
                'limit_response_size' => self::MAX_RESPONSE_BYTES + 1,
            ];
            $response = $method === 'POST' ? wp_remote_post($target['url'], $args) : wp_remote_get($target['url'], $args);
        } finally {
            remove_action('requests-requests.before_request', $configure, PHP_INT_MAX);
        }

        $upstream_status = (int) wp_remote_retrieve_response_code($response);
        if ($failure === 'n8n_response_encoding') {
            return new WP_Error($failure, __('The n8n webhook returned an unsupported content encoding.', 'oc3-ai-lab'), ['upstream_status' => $upstream_status]);
        }
        if ($failure === 'n8n_response_size' || strlen(wp_remote_retrieve_body($response)) > self::MAX_RESPONSE_BYTES) {
            return new WP_Error('n8n_response_size', __('The n8n webhook response exceeded the size limit.', 'oc3-ai-lab'), ['upstream_status' => $upstream_status]);
        }
        if (is_wp_error($response)) {
            if ($response->get_error_code() === 'http_request_not_executed') {
                return $this->policyError(__('The n8n webhook is blocked by the WordPress outbound network policy.', 'oc3-ai-lab'));
            }
            return new WP_Error('n8n_network', __('Could not connect to the n8n webhook or complete the request.', 'oc3-ai-lab'));
        }
        return $response;
    }

    private static function registerPin($hooks, $target) {
        $address = $target['address'];
        if (strpos($address, ':') !== false) {
            $address = '[' . $address . ']';
        }
        $socket = $address . ':' . $target['port'];
        if ($target['scheme'] === 'http') {
            // The Streams hook preserves the Host header while connecting to the checked address.
            $hooks->register('fsockopen.remote_socket', static function (&$remote_socket) use ($socket) {
                $remote_socket = 'tcp://' . $socket;
            });
        }
        if (self::hostnameHttpsAvailable()) {
            $pin = $target['host'] . ':' . $target['port'] . ':' . $address;
            $hooks->register('curl.before_send', static function ($handle) use ($pin) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt_array -- Pin only the WordPress-owned handle when supported.
                curl_setopt_array($handle, [CURLOPT_PROXY => '', CURLOPT_RESOLVE => [$pin]]);
            });
        }
    }

    private function headers(array $settings) {
        $headers = ['Content-Type' => 'application/json', 'Accept-Encoding' => 'identity'];
        $name = 'Authorization';
        switch ($settings['auth_type'] ?? 'none') {
            case 'none':
                return $headers;
            case 'header':
                $name = $settings['header_name'] ?? '';
                $value = $settings['header_value'] ?? '';
                break;
            case 'basic':
                $value = 'Basic ' . base64_encode(($settings['basic_username'] ?? '') . ':' . ($settings['basic_password'] ?? ''));
                break;
            case 'bearer':
                $value = 'Bearer ' . ($settings['bearer_token'] ?? '');
                break;
            default:
                return new WP_Error('n8n_credential', __('Configure valid n8n authentication settings.', 'oc3-ai-lab'));
        }
        if (!self::isCredentialHeader($name) || !is_string($value) || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            return new WP_Error('n8n_credential', __('Configure valid n8n authentication settings.', 'oc3-ai-lab'));
        }
        $headers[$name] = $value;
        return $headers;
    }

    private function resolve($host) {
        if (function_exists('socket_addrinfo_lookup')) {
            $records = @socket_addrinfo_lookup($host, null, ['ai_socktype' => SOCK_STREAM]);
            $addresses = [];
            foreach ($records ?: [] as $record) {
                $addr = socket_addrinfo_explain($record)['ai_addr'];
                $addresses[] = $addr['sin_addr'] ?? $addr['sin6_addr'] ?? '';
            }
            return $addresses;
        }

        if ($host === 'localhost') {
            return ['127.0.0.1', '::1'];
        }
        if (!function_exists('dns_get_record')) {
            return [];
        }
        $addresses = [];
        foreach ([DNS_A => 'ip', DNS_AAAA => 'ipv6'] as $type => $key) {
            $records = @dns_get_record($host, $type);
            if ($records === false) {
                return [];
            }
            $addresses = array_merge($addresses, array_column($records, $key));
        }
        return $addresses;
    }

    private function scope($address) {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            if ($this->inRanges($address, ['10.0.0.0/8', '127.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'])) {
                return 'private';
            }
            return $this->inRanges($address, [
                '0.0.0.0/8', '100.64.0.0/10', '169.254.0.0/16', '168.63.129.16/32', '192.0.0.0/24',
                '192.0.2.0/24', '192.88.99.0/24', '198.18.0.0/15', '198.51.100.0/24',
                '203.0.113.0/24', '224.0.0.0/3',
            ]) ? 'blocked' : 'public';
        }
        if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
            || $this->inRanges($address, ['fd00:ec2::/32', 'fd20:ce::254/128'])) {
            return 'blocked';
        }
        if ($this->inRanges($address, ['::1/128', 'fc00::/7'])) {
            return 'private';
        }

        // Restrict public IPv6 to global unicast and exclude special-purpose blocks, including tunneling.
        return $this->inRanges($address, ['2000::/3'])
            && !$this->inRanges($address, ['2001::/23', '2001:db8::/32', '2002::/16', '3fff::/20'])
            ? 'public' : 'blocked';
    }

    private function inRanges($address, $ranges) {
        $packed = inet_pton($address);
        foreach ($ranges as $range) {
            [$network, $bits] = explode('/', $range);
            $prefix = inet_pton($network);
            $bytes = intdiv((int) $bits, 8);
            $remaining = (int) $bits % 8;
            if (substr($packed, 0, $bytes) === substr($prefix, 0, $bytes)
                && (!$remaining || ((ord($packed[$bytes]) ^ ord($prefix[$bytes])) >> (8 - $remaining)) === 0)) {
                return true;
            }
        }
        return false;
    }

    private function policyError($message, $diagnostic = null) {
        return new WP_Error('n8n_url_policy', $message, $diagnostic);
    }
}

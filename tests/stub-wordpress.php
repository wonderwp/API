<?php

declare(strict_types=1);

namespace {
    if (!function_exists('add_action')) {
        function add_action($hook, $callback, $priority = 10, $accepted_args = 1): void
        {
            $GLOBALS['wwp_test_actions'][$hook][] = $callback;
        }
    }

    if (!function_exists('register_rest_route')) {
        function register_rest_route($namespace, $route, $args = [], $override = false): bool
        {
            $GLOBALS['wwp_test_rest_routes'][] = [
                'namespace' => $namespace,
                'route' => $route,
                'args' => $args,
            ];

            return true;
        }
    }

    if (!function_exists('wp_die')) {
        function wp_die(...$args): void
        {
            $GLOBALS['wwp_test_wp_die'][] = $args[0] ?? '';
            $GLOBALS['wwp_test_wp_die_calls'][] = $args;
        }
    }

    if (!function_exists('__return_true')) {
        function __return_true(): bool
        {
            return true;
        }
    }

    if (!function_exists('__return_false')) {
        function __return_false(): bool
        {
            return false;
        }
    }

    if (!function_exists('_doing_it_wrong')) {
        function _doing_it_wrong($function, $message, $version): void
        {
            $GLOBALS['wwp_test_doing_it_wrong'][] = [
                'function' => $function,
                'message' => $message,
                'version' => $version,
            ];
        }
    }

    if (!function_exists('check_ajax_referer')) {
        function check_ajax_referer($action = -1, $query_arg = false, $die = true)
        {
            $GLOBALS['wwp_test_nonce_actions'][] = $action;

            return !empty($GLOBALS['wwp_test_nonce_ok']) ? 1 : false;
        }
    }

    if (!function_exists('current_user_can')) {
        function current_user_can($capability): bool
        {
            return in_array($capability, $GLOBALS['wwp_test_caps'] ?? [], true);
        }
    }

    if (!function_exists('status_header')) {
        function status_header($code): void
        {
            $GLOBALS['wwp_test_status_header'] = $code;
        }
    }

    if (!function_exists('get_option')) {
        function get_option($option, $default = false)
        {
            if ($option === 'blog_charset') {
                return 'UTF-8';
            }

            return $default;
        }
    }

    if (!function_exists('wp_json_encode')) {
        function wp_json_encode($data, $flags = 0, $depth = 512)
        {
            return json_encode($data, $flags | JSON_INVALID_UTF8_SUBSTITUTE, $depth);
        }
    }

    if (!class_exists('WP_Error')) {
        class WP_Error
        {
            public function __construct(private $code = '', private $message = '')
            {
            }

            public function get_error_code()
            {
                return $this->code;
            }

            public function get_error_message()
            {
                return $this->message;
            }
        }
    }

    if (!function_exists('wp_remote_request')) {
        function wp_remote_request($url, $args = [])
        {
            $GLOBALS['wwp_test_remote_requests'][] = ['url' => $url, 'args' => $args];

            return $GLOBALS['wwp_test_remote_response'] ?? [
                'response' => ['code' => 200, 'message' => 'OK'],
                'body' => '{}',
                'headers' => [],
            ];
        }
    }

    if (!function_exists('is_wp_error')) {
        function is_wp_error($thing): bool
        {
            return $thing instanceof WP_Error;
        }
    }

    if (!function_exists('wp_remote_retrieve_response_code')) {
        function wp_remote_retrieve_response_code($response)
        {
            return $response['response']['code'] ?? 0;
        }
    }

    if (!function_exists('wp_remote_retrieve_response_message')) {
        function wp_remote_retrieve_response_message($response)
        {
            return $response['response']['message'] ?? '';
        }
    }

    if (!function_exists('wp_remote_retrieve_body')) {
        function wp_remote_retrieve_body($response)
        {
            return $response['body'] ?? '';
        }
    }

    if (!function_exists('wp_remote_retrieve_headers')) {
        function wp_remote_retrieve_headers($response)
        {
            return $response['headers'] ?? [];
        }
    }
}

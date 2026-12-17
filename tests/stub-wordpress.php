<?php

declare(strict_types=1);

// Unit tests simulate a WordPress-loaded process: they are a legitimate caller of init.php and
// the fragments, unlike a direct HTTP request to vendor/ (TPL-009), which is tested separately,
// in a real subprocess with no bootstrap loaded (see DirectFileAccessTest).
if (!defined('ABSPATH')) {
    define('ABSPATH', sys_get_temp_dir() . '/wwp-test-abspath/');
}

/**
 * Minimal WordPress function stubs needed to unit-test the admin fragments in isolation,
 * without loading WordPress itself.
 *
 * Capabilities: current_user_can($cap) reads $GLOBALS['wwp_test_caps'][$cap] (bool, default false).
 * Nonces: a valid nonce for $action is the fixed string 'n-' . $action (as in other packages' stubs),
 * so tests stay focused on the fragment's own logic instead of reimplementing WordPress's algorithm.
 * Options: get_option()/update_option() are backed by $GLOBALS['wwp_test_options'][$id], and every
 * update_option() call is also recorded in $GLOBALS['wwp_test_update_calls'] for assertions.
 */

if (!function_exists('current_user_can')) {
    function current_user_can($capability)
    {
        return $GLOBALS['wwp_test_caps'][$capability] ?? false;
    }
}

if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce($nonce, $action = -1)
    {
        return $nonce === 'n-' . $action;
    }
}

if (!function_exists('wp_create_nonce')) {
    function wp_create_nonce($action = -1)
    {
        return 'n-' . $action;
    }
}

if (!function_exists('wp_nonce_field')) {
    function wp_nonce_field($action = -1, $name = '_wpnonce', $referer = true, $echo = true)
    {
        $field = '<input type="hidden" name="' . $name . '" value="' . wp_create_nonce($action) . '" />';
        if ($echo) {
            echo $field;
        }
        return $field;
    }
}

if (!function_exists('get_option')) {
    function get_option($name, $default = false)
    {
        return $GLOBALS['wwp_test_options'][$name] ?? $default;
    }
}

if (!function_exists('update_option')) {
    function update_option($name, $value)
    {
        $GLOBALS['wwp_test_update_calls'][] = ['name' => $name, 'value' => $value];
        $GLOBALS['wwp_test_options'][$name] = $value;
        return true;
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_html')) {
    function esc_html($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_textarea')) {
    function esc_textarea($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_html__')) {
    function esc_html__($text, $domain = 'default')
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr_e')) {
    function esc_attr_e($text, $domain = 'default')
    {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_url')) {
    function esc_url($url)
    {
        return (string) $url;
    }
}

// Every call is recorded in $GLOBALS['wwp_test_translate_calls'], so a test can assert that a
// given string was (or, for D4 bug 6, was deliberately NOT) passed through translation.
if (!function_exists('__')) {
    function __($text, $domain = 'default')
    {
        $GLOBALS['wwp_test_translate_calls'][] = $text;
        return (string) $text;
    }
}

if (!function_exists('_e')) {
    function _e($text, $domain = 'default')
    {
        $GLOBALS['wwp_test_translate_calls'][] = $text;
        echo (string) $text;
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($value)
    {
        return trim(str_replace(["\r", "\n", "\t"], ' ', strip_tags((string) $value)));
    }
}

if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($value)
    {
        return trim(strip_tags((string) $value));
    }
}

if (!function_exists('wp_kses_post')) {
    function wp_kses_post($value)
    {
        return (string) $value;
    }
}

if (!function_exists('sanitize_title')) {
    function sanitize_title($text)
    {
        $text = strtolower((string) $text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim((string) $text, '-');
    }
}

if (!function_exists('checked')) {
    function checked($checked, $current = true, $echo = true)
    {
        $result = ((string) $checked === (string) $current) ? ' checked="checked"' : '';
        if ($echo) {
            echo $result;
        }
        return $result;
    }
}

if (!function_exists('selected')) {
    function selected($selected, $current = true, $echo = true)
    {
        $result = ((string) $selected === (string) $current) ? ' selected="selected"' : '';
        if ($echo) {
            echo $result;
        }
        return $result;
    }
}

if (!function_exists('get_current_screen')) {
    function get_current_screen()
    {
        return $GLOBALS['wwp_test_screen'] ?? null;
    }
}

if (!function_exists('wp_redirect')) {
    function wp_redirect($location, $status = 302)
    {
        $GLOBALS['wwp_test_redirect_calls'][] = ['location' => $location, 'status' => $status];
        return true;
    }
}

if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $acceptedArgs = 1)
    {
        $GLOBALS['wwp_test_add_action_calls'][] = ['hook' => $hook, 'callback' => $callback];
    }
}

if (!function_exists('add_query_arg')) {
    function add_query_arg($key, $value = null)
    {
        return '?' . $key . '=' . $value;
    }
}

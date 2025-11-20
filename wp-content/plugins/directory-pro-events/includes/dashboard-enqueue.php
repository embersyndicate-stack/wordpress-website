<?php
namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function () {
    $post_id = \get_queried_object_id();
    if (!$post_id) {
        return;
    }

    $content = (string) \get_post_field('post_content', $post_id);
    if ($content === '' || stripos($content, '[dpro_dashboard') === false) {
        return;
    }

    if (!\has_shortcode($content, 'dpro_dashboard')) {
        return;
    }

    if (class_exists(__NAMESPACE__ . '\\Shortcodes')) {
        $shortcodes = Shortcodes::instance();
        if (method_exists($shortcodes, 'register_assets')) {
            $shortcodes->register_assets();
        }
    }

    $version    = defined('DPRO_EVENTS_VERSION') ? DPRO_EVENTS_VERSION : '1.0.0';
    $plugin_url = defined('DPRO_PLUGIN_URL') && DPRO_PLUGIN_URL ? DPRO_PLUGIN_URL : (defined('DPRO_EVENTS_URL') ? DPRO_EVENTS_URL : \plugin_dir_url(dirname(__DIR__) . '/directory-pro-events.php'));

    if (!\wp_style_is('dpro-events-dashboard-css', 'registered')) {
        \wp_register_style('dpro-events-dashboard-css', $plugin_url . 'assets/css/dpro-events-shortcodes.css', array(), $version);
    }
    if (!\wp_style_is('dpro-qr-scanner', 'registered')) {
        \wp_register_style('dpro-qr-scanner', $plugin_url . 'assets/css/qr-scanner.css', array(), $version);
    }
    if (!\wp_script_is('dpro-chartjs', 'registered')) {
        \wp_register_script('dpro-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', array(), '4.4.1', true);
    }
    if (!\wp_script_is('dpro-events-dashboard-js', 'registered')) {
        \wp_register_script('dpro-events-dashboard-js', $plugin_url . 'assets/js/dashboard.js', array('jquery', 'dpro-chartjs'), $version, true);
    }
    if (!\wp_script_is('dpro-ticket-editor', 'registered')) {
        \wp_register_script('dpro-ticket-editor', $plugin_url . 'assets/js/ticket-editor.js', array('dpro-events-dashboard-js'), $version, true);
    }
    if (!\wp_script_is('dpro-qr-scanner', 'registered')) {
        \wp_register_script('dpro-qr-scanner', $plugin_url . 'assets/js/qr-scanner/dpro-qr-scanner.js', array(), $version, true);
    }

    $styles = array('dpro-events-dashboard-css', 'dpro-qr-scanner');
    foreach ($styles as $handle) {
        if (\wp_style_is($handle, 'registered') && !\wp_style_is($handle, 'enqueued')) {
            \wp_enqueue_style($handle);
        }
    }

    $scripts = array('dpro-chartjs', 'dpro-events-dashboard-js', 'dpro-ticket-editor', 'dpro-qr-scanner');
    foreach ($scripts as $handle) {
        if (\wp_script_is($handle, 'registered') && !\wp_script_is($handle, 'enqueued')) {
            \wp_enqueue_script($handle);
        }
    }

    $scripts_global = \wp_scripts();
    if (\wp_script_is('dpro-events-dashboard-js', 'enqueued') && $scripts_global && !$scripts_global->get_data('dpro-events-dashboard-js', 'data')) {
        $payments = array(
            'stripe_key'       => '',
            'stripe_secret'    => '',
            'paypal_client_id' => '',
            'paypal_secret'    => '',
            'sandbox'          => 'yes',
        );
        if (class_exists(__NAMESPACE__ . '\\User_Payments')) {
            $payments = \wp_parse_args(User_Payments::get_user_settings(\get_current_user_id()), $payments);
        }
        \wp_localize_script('dpro-events-dashboard-js', 'DPRO_DASHBOARD', array(
            'ajax_url'        => \admin_url('admin-ajax.php'),
            'nonce'           => \wp_create_nonce('dpro_dashboard'),
            'settings_nonce'  => \wp_create_nonce('dpro_save_user_payments'),
            'payments'        => $payments,
            'current_user_id' => \get_current_user_id(),
            'media_restrict'  => true,
            'plugin_url'      => $plugin_url,
        ));
    }

    if (\wp_script_is('dpro-qr-scanner', 'enqueued') && $scripts_global && !$scripts_global->get_data('dpro-qr-scanner', 'data')) {
        \wp_localize_script('dpro-qr-scanner', 'DPRO_EVENTS', array(
            'rest_url' => \untrailingslashit(\rest_url('dpro-events/v1')),
            'nonce'    => \wp_create_nonce('wp_rest'),
        ));
    }

    if (function_exists('wp_enqueue_media')) {
        \wp_enqueue_media();
    }
});

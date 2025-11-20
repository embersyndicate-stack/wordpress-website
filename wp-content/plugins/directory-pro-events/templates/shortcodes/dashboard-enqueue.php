<?php
namespace DPRO;
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', function(){
    // Use plugins_url to reliably build asset URLs
    $base = plugins_url('assets/', plugin_dir_path(__FILE__) . '..');
    // Alternatively fallback to plugin_dir_url
    if (empty($base)) {
        $base = plugin_dir_url(__FILE__) . '../assets/';
    }

    wp_register_style('dpro-dashboard-tabs', $base . 'css/dashboard-tabs.css', array(), '1.1');
    wp_register_script('dpro-dashboard-tabs', $base . 'js/dashboard-tabs.js', array('jquery'), '1.1', true);

    // Enqueue only when shortcode is present in content - lightweight check
    global $post;
    if ( isset($post->post_content) && has_shortcode($post->post_content, 'dpro_dashboard') ) {
        wp_enqueue_style('dpro-dashboard-tabs');
        wp_enqueue_script('dpro-dashboard-tabs');
        wp_localize_script('dpro-dashboard-tabs', 'dpro_ajax', array('ajax_url' => admin_url('admin-ajax.php')));
    } else {
        // Fallback: enqueue anyway for compatibility
        wp_enqueue_style('dpro-dashboard-tabs');
        wp_enqueue_script('dpro-dashboard-tabs');
        wp_localize_script('dpro-dashboard-tabs', 'dpro_ajax', array('ajax_url' => admin_url('admin-ajax.php')));
    }
});

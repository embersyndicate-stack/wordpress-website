<?php
namespace DPRO;
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_dpro_save_user_payments', function(){
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'],'dpro_save_user_payments')) {
        wp_send_json_error('Invalid nonce', 400);
    }
    $data = array(
        'stripe_key' => isset($_POST['stripe_key']) ? sanitize_text_field($_POST['stripe_key']) : '',
        'stripe_secret' => isset($_POST['stripe_secret']) ? sanitize_text_field($_POST['stripe_secret']) : '',
        'paypal_client_id' => isset($_POST['paypal_client_id']) ? sanitize_text_field($_POST['paypal_client_id']) : '',
        'paypal_secret' => isset($_POST['paypal_secret']) ? sanitize_text_field($_POST['paypal_secret']) : '',
        'sandbox' => isset($_POST['sandbox']) ? sanitize_text_field($_POST['sandbox']) : 'yes',
    );
    require_once plugin_dir_path(__FILE__) . '/class-user-payments.php';
    User_Payments::update_user_settings($data);
    wp_send_json_success('Settings saved.');
});

add_action('wp_ajax_dpro_test_payflow', function(){
    dashboard_verify_nonce();

    // Simulated test flow - returns a sanitized message
    $user_id = get_current_user_id();
    require_once plugin_dir_path(__FILE__) . '/class-user-payments.php';
    $set = \DPRO\User_Payments::get_user_settings($user_id);
    $mode = (isset($set['sandbox']) && $set['sandbox'] === 'no') ? 'live' : 'sandbox';
    $msg = sprintf('Test payflow simulated for user %d using %s mode. Stripe Key set: %s', $user_id, $mode, $set['stripe_key'] ? 'yes' : 'no');
    wp_send_json_success($msg);
});

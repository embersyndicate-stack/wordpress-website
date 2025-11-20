<?php
namespace DPRO;

if (!defined('ABSPATH')) exit;

/**
 * Per-user payment settings manager.
 * Stores and retrieves Stripe/PayPal credentials in usermeta.
 */
class User_Payments {

    const META_KEY = 'dpro_payment_settings';

    public static function get_user_settings($user_id = 0) {
        if (!$user_id) $user_id = get_current_user_id();
        $defaults = array(
            'stripe_key' => '',
            'stripe_secret' => '',
            'paypal_client_id' => '',
            'paypal_secret' => '',
            'sandbox' => 'yes', // default to sandbox for safety
        );
        $stored = get_user_meta($user_id, self::META_KEY, true);
        if (!is_array($stored)) return $defaults;
        return wp_parse_args($stored, $defaults);
    }

    public static function update_user_settings($data, $user_id = 0) {
        if (!$user_id) $user_id = get_current_user_id();
        $allowed = array(
            'stripe_key','stripe_secret','paypal_client_id','paypal_secret','sandbox'
        );
        $san = array();
        foreach ($allowed as $k) {
            if (isset($data[$k])) $san[$k] = sanitize_text_field($data[$k]);
        }
        update_user_meta($user_id, self::META_KEY, $san);
        return true;
    }
}

<?php
if (!defined('ABSPATH')) exit;
$payments = array('stripe_key'=>'','stripe_secret'=>'','paypal_client_id'=>'','paypal_secret'=>'','sandbox'=>'yes');
if (class_exists('DPRO\\User_Payments')) {
    $payments = array_merge($payments, DPRO\User_Payments::get_user_settings());
}
$nonce = wp_create_nonce('dpro_save_user_payments');
?>
<div class="dpro-settings-panel">
    <?php do_action('dpro_dashboard_before_settings'); ?>
    <form id="dpro-settings-form" data-nonce="<?php echo esc_attr($nonce); ?>">
        <fieldset>
            <legend><?php esc_html_e('Stripe', 'dpro-events'); ?></legend>
            <label><?php esc_html_e('Publishable key', 'dpro-events'); ?>
                <input type="text" id="dpro_stripe_key" value="<?php echo esc_attr($payments['stripe_key']); ?>" autocomplete="off" />
            </label>
            <label><?php esc_html_e('Secret key', 'dpro-events'); ?>
                <input type="password" id="dpro_stripe_secret" value="<?php echo esc_attr($payments['stripe_secret']); ?>" autocomplete="off" />
            </label>
        </fieldset>
        <fieldset>
            <legend><?php esc_html_e('PayPal', 'dpro-events'); ?></legend>
            <label><?php esc_html_e('Client ID', 'dpro-events'); ?>
                <input type="text" id="dpro_paypal_client_id" value="<?php echo esc_attr($payments['paypal_client_id']); ?>" autocomplete="off" />
            </label>
            <label><?php esc_html_e('Secret', 'dpro-events'); ?>
                <input type="password" id="dpro_paypal_secret" value="<?php echo esc_attr($payments['paypal_secret']); ?>" autocomplete="off" />
            </label>
        </fieldset>
        <fieldset>
            <legend><?php esc_html_e('Mode', 'dpro-events'); ?></legend>
            <label class="dpro-toggle">
                <input type="checkbox" id="dpro_payments_sandbox" <?php checked($payments['sandbox'] !== 'no'); ?> />
                <span><?php esc_html_e('Use sandbox / test mode', 'dpro-events'); ?></span>
            </label>
        </fieldset>
        <p class="dpro-settings-actions">
            <button type="submit" class="dpro-button dpro-button--primary" id="dpro-save-settings"><?php esc_html_e('Save Payment Settings', 'dpro-events'); ?></button>
            <button type="button" class="dpro-button dpro-button--outline" id="dpro-test-payments"><?php esc_html_e('Run Test Transaction', 'dpro-events'); ?></button>
        </p>
        <div class="dpro-settings-feedback" role="status" aria-live="polite"></div>
    </form>
    <?php do_action('dpro_dashboard_after_settings'); ?>
</div>

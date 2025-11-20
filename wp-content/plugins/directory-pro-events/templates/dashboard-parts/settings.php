<?php
// Payment settings partial - expects current user context
if (!defined('ABSPATH')) exit;
use DPRO\User_Payments;

$user_id = get_current_user_id();
$settings = User_Payments::get_user_settings($user_id);
?>
<div id="dpro-dashboard-settings" class="dpro-dashboard-tabpane" data-tab="settings" style="display:none;">
    <h3>Payment Settings (per user)</h3>
    <form id="dpro-payment-settings-form" method="post" action="#">
        <?php wp_nonce_field('dpro_save_user_payments','dpro_user_payments_nonce'); ?>
        <table class="form-table">
            <tr>
                <th><label for="dpro_stripe_key">Stripe Publishable Key</label></th>
                <td><input type="text" id="dpro_stripe_key" name="stripe_key" value="<?php echo esc_attr($settings['stripe_key']); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="dpro_stripe_secret">Stripe Secret Key</label></th>
                <td><input type="text" id="dpro_stripe_secret" name="stripe_secret" value="<?php echo esc_attr($settings['stripe_secret']); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="dpro_paypal_client_id">PayPal Client ID</label></th>
                <td><input type="text" id="dpro_paypal_client_id" name="paypal_client_id" value="<?php echo esc_attr($settings['paypal_client_id']); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="dpro_paypal_secret">PayPal Secret</label></th>
                <td><input type="text" id="dpro_paypal_secret" name="paypal_secret" value="<?php echo esc_attr($settings['paypal_secret']); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="dpro_sandbox">Sandbox Mode</label></th>
                <td>
                    <select id="dpro_sandbox" name="sandbox">
                        <option value="yes" <?php selected('yes', $settings['sandbox']); ?>>Yes (Test)</option>
                        <option value="no" <?php selected('no', $settings['sandbox']); ?>>No (Live)</option>
                    </select>
                </td>
            </tr>
        </table>
        <p class="submit"><button id="dpro-save-payments" class="dpro-button dpro-button--primary">Save Payment Settings</button></p>
        <p class="dpro-payflow-test-note">After saving, use the Test Payflow button below to simulate a sandbox transaction.</p>
        <p><button id="dpro-test-payflow" class="dpro-button dpro-button--outline">Test Payflow (Sandbox)</button></p>
        <div id="dpro-payment-save-msg" style="margin-top:10px;"></div>
    </form>
</div>

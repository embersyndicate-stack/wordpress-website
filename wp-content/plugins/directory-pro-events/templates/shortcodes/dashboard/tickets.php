<?php
if (!defined('ABSPATH')) exit;
?>
<div class="dpro-tickets-panel">
    <?php do_action('dpro_dashboard_before_tickets'); ?>
    <p class="dpro-tickets-intro"><?php esc_html_e('Select an event to visually edit its ticket layout and pricing.', 'dpro-events'); ?></p>
    <div id="dpro-ticket-grid" class="dpro-ticket-grid" aria-live="polite">
        <div class="dpro-ticket-placeholder">
            <p><?php esc_html_e('Tickets load automatically once you have events.', 'dpro-events'); ?></p>
        </div>
    </div>
    <?php do_action('dpro_dashboard_after_tickets'); ?>
</div>

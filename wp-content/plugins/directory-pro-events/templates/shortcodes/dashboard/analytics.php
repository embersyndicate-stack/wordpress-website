<?php
if (!defined('ABSPATH')) exit;
?>
<div class="dpro-analytics-panel">
    <?php do_action('dpro_dashboard_before_analytics'); ?>
    <div class="dpro-analytics-controls">
        <label for="dpro-analytics-event-select" class="screen-reader-text"><?php esc_html_e('Select event for analytics', 'dpro-events'); ?></label>
        <select id="dpro-analytics-event-select">
            <option value=""><?php esc_html_e('Loading events…', 'dpro-events'); ?></option>
        </select>
    </div>
    <div class="dpro-analytics-grid">
        <div class="dpro-analytics-card">
            <canvas id="dpro-analytics-sales" width="320" height="320" role="img" aria-label="<?php esc_attr_e('Ticket sales breakdown', 'dpro-events'); ?>"></canvas>
        </div>
        <div class="dpro-analytics-card dpro-analytics-summary" id="dpro-analytics-summary">
            <p><?php esc_html_e('Select an event to see ticket performance.', 'dpro-events'); ?></p>
        </div>
    </div>
    <?php do_action('dpro_dashboard_after_analytics'); ?>
</div>

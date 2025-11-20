<?php
if (!defined('ABSPATH')) exit;
?>
<div class="dpro-events-listing">
    <?php do_action('dpro_dashboard_before_events'); ?>
    <div class="dpro-empty" data-empty-state="events" hidden>
        <p><?php esc_html_e('No events yet. Click “Create Event” to get started.', 'dpro-events'); ?></p>
    </div>
    <table id="dpro-events-table" class="dpro-table">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e('Event', 'dpro-events'); ?></th>
                <th scope="col"><?php esc_html_e('Start', 'dpro-events'); ?></th>
                <th scope="col"><?php esc_html_e('Status', 'dpro-events'); ?></th>
                <th scope="col" class="dpro-col-actions"><?php esc_html_e('Actions', 'dpro-events'); ?></th>
            </tr>
        </thead>
        <tbody>
            <tr class="dpro-loading">
                <td colspan="4"><?php esc_html_e('Loading events…', 'dpro-events'); ?></td>
            </tr>
        </tbody>
    </table>
    <?php do_action('dpro_dashboard_after_events'); ?>
</div>

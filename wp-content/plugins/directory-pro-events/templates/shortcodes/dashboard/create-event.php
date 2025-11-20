<?php
if (!defined('ABSPATH')) exit;
?>
<?php do_action('dpro_dashboard_before_create'); ?>
<div class="dpro-create-wrapper">
    <div class="dpro-create-wizard" data-step="1">
        <input type="hidden" id="dpro_event_id" value="" />

        <div class="dpro-wizard-step" data-step="1">
            <h3><?php esc_html_e('Event details', 'dpro-events'); ?></h3>
            <p class="dpro-step-intro"><?php esc_html_e('Add the essentials for your listing. These fields appear on the public event page.', 'dpro-events'); ?></p>
            <div class="dpro-grid">
                <label><?php esc_html_e('Title', 'dpro-events'); ?>
                    <input type="text" id="dpro_ev_title" required placeholder="<?php esc_attr_e('Summer Rooftop Party', 'dpro-events'); ?>" />
                </label>
                <label><?php esc_html_e('Venue', 'dpro-events'); ?>
                    <input type="text" id="dpro_ev_venue" placeholder="<?php esc_attr_e('123 Main Street, City', 'dpro-events'); ?>" />
                </label>
                <label><?php esc_html_e('Capacity', 'dpro-events'); ?>
                    <input type="number" id="dpro_ev_capacity" min="0" placeholder="<?php esc_attr_e('150', 'dpro-events'); ?>" />
                </label>
                <label><?php esc_html_e('Starts', 'dpro-events'); ?>
                    <input type="datetime-local" id="dpro_ev_start" required />
                </label>
                <label><?php esc_html_e('Ends', 'dpro-events'); ?>
                    <input type="datetime-local" id="dpro_ev_end" required />
                </label>
            </div>
            <label class="dpro-field-full">
                <?php esc_html_e('Description', 'dpro-events'); ?>
                <textarea id="dpro_ev_description" rows="6" placeholder="<?php esc_attr_e('Tell attendees what makes this event special.', 'dpro-events'); ?>"></textarea>
            </label>
            <div class="dpro-wizard-actions">
                <button type="button" class="dpro-button dpro-button--primary dpro-next" data-next="2"><?php esc_html_e('Next: Media', 'dpro-events'); ?></button>
            </div>
        </div>

        <div class="dpro-wizard-step" data-step="2" hidden>
            <h3><?php esc_html_e('Media & presentation', 'dpro-events'); ?></h3>
            <p class="dpro-step-intro"><?php esc_html_e('Upload a featured image to power cards, search results, and your ticket preview.', 'dpro-events'); ?></p>
            <div class="dpro-media-upload">
                <div class="dpro-media-preview">
                    <img id="dpro-featured-preview" src="" alt="<?php esc_attr_e('Featured image preview', 'dpro-events'); ?>" style="display:none;" />
                    <span class="dpro-media-placeholder"><?php esc_html_e('No image selected', 'dpro-events'); ?></span>
                </div>
                <div class="dpro-media-actions">
                    <input type="hidden" id="dpro_featured_image_id" value="" />
                    <button type="button" class="dpro-button dpro-button--outline" id="dpro-upload-featured"><?php esc_html_e('Choose Image', 'dpro-events'); ?></button>
                    <button type="button" class="dpro-button dpro-button--link" id="dpro-remove-featured"><?php esc_html_e('Remove', 'dpro-events'); ?></button>
                </div>
            </div>
            <div class="dpro-wizard-actions">
                <button type="button" class="dpro-button dpro-button--ghost dpro-back" data-prev="1"><?php esc_html_e('Back', 'dpro-events'); ?></button>
                <button type="button" class="dpro-button dpro-button--primary dpro-next" data-next="3"><?php esc_html_e('Next: Seating', 'dpro-events'); ?></button>
            </div>
        </div>

        <div class="dpro-wizard-step" data-step="3" hidden>
            <h3><?php esc_html_e('Seating chart', 'dpro-events'); ?></h3>
            <p class="dpro-step-intro"><?php esc_html_e('Enable an optional interactive seat chart. Launch the visual builder to drag, resize, and rotate seats on top of your floor plan.', 'dpro-events'); ?></p>
            <div class="dpro-seatmap-designer" data-seat-designer>
                <label class="dpro-seatmap-toggle">
                    <input type="checkbox" id="dpro-seatmap-enable" />
                    <span><?php esc_html_e('Enable seat selection for this event', 'dpro-events'); ?></span>
                </label>
                <p class="dpro-seatmap-helper" id="dpro-seatmap-helper" hidden><?php esc_html_e('Seat builder autosaves changes as you drag. Use the button below to make adjustments at any time.', 'dpro-events'); ?></p>
                <button type="button" class="dpro-button dpro-button--outline" id="dpro-seatmap-open" hidden><?php esc_html_e('Open visual seat builder', 'dpro-events'); ?></button>
                <textarea id="dpro-seatmap-json" name="seatmap_json" hidden></textarea>
            </div>
            <div class="dpro-wizard-actions">
                <button type="button" class="dpro-button dpro-button--ghost dpro-back" data-prev="2"><?php esc_html_e('Back', 'dpro-events'); ?></button>
                <button type="button" class="dpro-button dpro-button--primary dpro-next" data-next="4"><?php esc_html_e('Next: Tickets', 'dpro-events'); ?></button>
            </div>
        </div>

        <div class="dpro-wizard-step" data-step="4" hidden>
            <h3><?php esc_html_e('Ticketing', 'dpro-events'); ?></h3>
            <p class="dpro-step-intro"><?php esc_html_e('Set up the ticket types available for this event. You can always fine-tune them later in the Tickets tab.', 'dpro-events'); ?></p>
            <div class="dpro-ticket-builder">
                <div class="dpro-ticket-list" aria-live="polite"></div>
                <p><button type="button" class="dpro-button dpro-button--outline" id="dpro-add-ticket"><?php esc_html_e('Add Ticket Type', 'dpro-events'); ?></button></p>
            </div>
            <div class="dpro-wizard-actions">
                <button type="button" class="dpro-button dpro-button--ghost dpro-back" data-prev="3"><?php esc_html_e('Back', 'dpro-events'); ?></button>
                <button type="button" class="dpro-button dpro-button--primary" id="dpro-save-event"><?php esc_html_e('Save Event', 'dpro-events'); ?></button>
            </div>
        </div>
    </div>
</div>
<?php do_action('dpro_dashboard_after_create'); ?>

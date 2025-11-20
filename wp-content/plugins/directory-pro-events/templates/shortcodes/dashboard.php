<?php
if (!defined('ABSPATH')) exit;

/**
 * Dashboard shortcode shell.
 * Panels are rendered inline to match the dashboard.js workflow (events list,
 * event creation wizard, ticket designer, analytics, and vendor payments).
 */
?>
<div id="dpro-events-dashboard-shell" class="ch12-dashboard-legacy">
<div id="dpro-events-dashboard-wrapper">
<div id="dpro-events-dashboard-root" class="dpro-dashboard v5" aria-live="polite">
    <header class="dpro-dashboard-header">
        <div>
            <h2><?php esc_html_e('Event Manager', 'dpro-events'); ?></h2>
            <p class="dpro-dashboard-subtitle"><?php esc_html_e('Create events, design tickets, and manage vendor payments from one place.', 'dpro-events'); ?></p>
        </div>
        <button type="button" class="dpro-button dpro-button--primary dpro-tab" data-tab="create"><?php esc_html_e('New Event', 'dpro-events'); ?></button>
    </header>

    <div class="dpro-dashboard-alert" role="alert" hidden></div>

    <nav class="dpro-dashboard-tabs" role="tablist" aria-label="<?php esc_attr_e('Event dashboard navigation', 'dpro-events'); ?>">
        <button class="dpro-tab dpro-button dpro-button--ghost active" data-tab="events" role="tab" aria-selected="true" data-description="<?php esc_attr_e('Review and manage your published and draft events.', 'dpro-events'); ?>" data-icon="dashicons-calendar-alt"><?php esc_html_e('My Events', 'dpro-events'); ?></button>
        <button class="dpro-tab dpro-button dpro-button--ghost" data-tab="create" role="tab" aria-selected="false" data-description="<?php esc_attr_e('Design a new event listing complete with schedules and ticketing.', 'dpro-events'); ?>" data-icon="dashicons-plus-alt2"><?php esc_html_e('Create Event', 'dpro-events'); ?></button>
        <button class="dpro-tab dpro-button dpro-button--ghost" data-tab="tickets" role="tab" aria-selected="false" data-description="<?php esc_attr_e('Build ticket templates, assign pricing, and manage attendee limits.', 'dpro-events'); ?>" data-icon="dashicons-tickets-alt"><?php esc_html_e('Tickets', 'dpro-events'); ?></button>
        <button class="dpro-tab dpro-button dpro-button--ghost" data-tab="scanner" role="tab" aria-selected="false" data-description="<?php esc_attr_e('Check in attendees at the venue using the QR-enabled ticket scanner.', 'dpro-events'); ?>" data-icon="dashicons-camera-alt"><?php esc_html_e('Ticket Scanner', 'dpro-events'); ?></button>
        <button class="dpro-tab dpro-button dpro-button--ghost" data-tab="analytics" role="tab" aria-selected="false" data-description="<?php esc_attr_e('Track registrations, sales trends, and engagement metrics.', 'dpro-events'); ?>" data-icon="dashicons-chart-bar"><?php esc_html_e('Analytics', 'dpro-events'); ?></button>
        <button class="dpro-tab dpro-button dpro-button--ghost" data-tab="settings" role="tab" aria-selected="false" data-description="<?php esc_attr_e('Connect payout accounts and manage vendor payment details.', 'dpro-events'); ?>" data-icon="dashicons-money-alt"><?php esc_html_e('Payments', 'dpro-events'); ?></button>
    </nav>

    <div class="dpro-dashboard-content">
        <section id="dpro-panel-events" class="dpro-panel active" data-panel="events" role="tabpanel" aria-labelledby="events">
            <?php
            $events_path = DPRO_EVENTS_DIR . 'templates/shortcodes/dashboard/events-list.php';
            if (file_exists($events_path)) {
                include $events_path;
            }
            ?>
        </section>
        <section id="dpro-panel-create" class="dpro-panel" data-panel="create" role="tabpanel" aria-labelledby="create" hidden>
            <?php
            $create_path = DPRO_EVENTS_DIR . 'templates/shortcodes/dashboard/create-event.php';
            if (file_exists($create_path)) {
                include $create_path;
            }
            ?>
        </section>
        <section id="dpro-panel-tickets" class="dpro-panel" data-panel="tickets" role="tabpanel" aria-labelledby="tickets" hidden>
            <?php
            $tickets_path = DPRO_EVENTS_DIR . 'templates/shortcodes/dashboard/tickets.php';
            if (file_exists($tickets_path)) {
                include $tickets_path;
            }
            ?>
        </section>
        <section id="dpro-panel-scanner" class="dpro-panel" data-panel="scanner" role="tabpanel" aria-labelledby="scanner" hidden>
            <div class="dpro-scanner-panel">
                <h3><?php esc_html_e('Ticket Scanner', 'dpro-events'); ?></h3>
                <p class="dpro-scanner-intro"><?php esc_html_e('Scan attendee tickets with your device camera or enter codes manually. Select an event to begin.', 'dpro-events'); ?></p>
                <div class="dpro-scanner-controls">
                    <label for="dpro-scanner-event" class="screen-reader-text"><?php esc_html_e('Choose event to scan', 'dpro-events'); ?></label>
                    <select id="dpro-scanner-event" class="dpro-scanner-select" aria-label="<?php esc_attr_e('Choose event to scan', 'dpro-events'); ?>">
                        <option value=""><?php esc_html_e('Select an event', 'dpro-events'); ?></option>
                    </select>
                    <button type="button" class="dpro-button dpro-button--outline dpro-open-scanner" data-href="<?php echo esc_url(home_url('/?dpro_scanner=1')); ?>"><?php esc_html_e('Open full screen', 'dpro-events'); ?></button>
                </div>
                <div id="dpro-scanner-status" class="dpro-scanner-status" role="status" aria-live="polite"></div>
                <div id="dpro-scanner-mount" class="dpro-scanner-mount" aria-live="polite"></div>
                <p class="dpro-scanner-help"><?php esc_html_e('Tip: Allow camera access when prompted. The scanner also supports manual entry for fallback situations.', 'dpro-events'); ?></p>
            </div>
        </section>
        <section id="dpro-panel-analytics" class="dpro-panel" data-panel="analytics" role="tabpanel" aria-labelledby="analytics" hidden>
            <?php
            $analytics_path = DPRO_EVENTS_DIR . 'templates/shortcodes/dashboard/analytics.php';
            if (file_exists($analytics_path)) {
                include $analytics_path;
            }
            ?>
        </section>
        <section id="dpro-panel-settings" class="dpro-panel" data-panel="settings" role="tabpanel" aria-labelledby="settings" hidden>
            <?php
            $settings_path = DPRO_EVENTS_DIR . 'templates/shortcodes/dashboard/settings.php';
            if (file_exists($settings_path)) {
                include $settings_path;
            }
            ?>
        </section>
    </div>
 </div>

<div id="dpro-ticket-designer" class="dpro-ticket-modal" hidden aria-hidden="true" role="dialog" aria-label="<?php esc_attr_e('Ticket designer', 'dpro-events'); ?>">
    <div class="dpro-ticket-modal__inner">
        <button type="button" class="dpro-ticket-modal__close" aria-label="<?php esc_attr_e('Close ticket designer', 'dpro-events'); ?>">&times;</button>
        <div class="dpro-ticket-designer__body">
            <form id="dpro-ticket-designer-form" class="dpro-ticket-designer__form">
                <input type="hidden" id="dpro-ticket-event-id" value="" />
                <input type="hidden" id="dpro-ticket-layout-json" name="ticket_layout_json" value="" />
                <input type="hidden" id="dpro-ticket-template-json" name="ticket_template_json" value="" />
                <input type="hidden" id="dpro-ticket-template-media" name="ticket_template_media" value="" />
                <div class="dpro-ticket-designer-main">
                    <div class="dpro-ticket-template" id="dpro-ticket-template">
                        <div class="dpro-ticket-toolbar" id="dpro-ticket-toolbar">
                            <button type="button" data-field="event_name" class="dpro-button dpro-button--pill"><?php esc_html_e('Add Event Name', 'dpro-events'); ?></button>
                            <button type="button" data-field="event_date" class="dpro-button dpro-button--pill"><?php esc_html_e('Add Date', 'dpro-events'); ?></button>
                            <button type="button" data-field="attendee_name" class="dpro-button dpro-button--pill"><?php esc_html_e('Add Attendee Name', 'dpro-events'); ?></button>
                            <button type="button" data-field="seat_number" class="dpro-button dpro-button--pill"><?php esc_html_e('Add Seat', 'dpro-events'); ?></button>
                            <button type="button" data-field="qr" class="dpro-button dpro-button--pill"><?php esc_html_e('Add QR Code', 'dpro-events'); ?></button>
                        </div>
                        <div class="dpro-ticket-stage-wrap">
                            <div class="dpro-ticket-stage" id="dpro-ticket-stage" tabindex="0" aria-label="<?php esc_attr_e('Ticket template canvas', 'dpro-events'); ?>">
                                <div class="dpro-ticket-stage-bg" id="dpro-ticket-stage-bg"></div>
                                <div class="dpro-ticket-stage-overlay" id="dpro-ticket-stage-overlay"></div>
                            </div>
                        </div>
                    </div>
                    <div class="dpro-ticket-control">
                        <nav class="dpro-ticket-tabs" role="tablist">
                            <button type="button" class="dpro-ticket-tab is-active" data-panel="placeholders" role="tab" aria-controls="dpro-ticket-panel-placeholders" aria-selected="true"><?php esc_html_e('Placeholders', 'dpro-events'); ?></button>
                            <button type="button" class="dpro-ticket-tab" data-panel="tickets" role="tab" aria-controls="dpro-ticket-panel-tickets" aria-selected="false"><?php esc_html_e('Tickets & Preview', 'dpro-events'); ?></button>
                            <button type="button" class="dpro-ticket-tab" data-panel="template" role="tab" aria-controls="dpro-ticket-panel-template" aria-selected="false"><?php esc_html_e('Template Setup', 'dpro-events'); ?></button>
                        </nav>
                        <div class="dpro-ticket-panels">
                            <section class="dpro-ticket-panel is-active" id="dpro-ticket-panel-placeholders" data-panel="placeholders" role="tabpanel">
                                <div class="dpro-ticket-inspector" id="dpro-ticket-inspector">
                                    <h4><?php esc_html_e('Placeholder details', 'dpro-events'); ?></h4>
                                    <p class="dpro-ticket-inspector-empty" id="dpro-ticket-inspector-empty"><?php esc_html_e('Select a placeholder to edit its label, size, and alignment.', 'dpro-events'); ?></p>
                                    <div class="dpro-ticket-inspector-fields" id="dpro-ticket-inspector-fields" hidden>
                                        <label><?php esc_html_e('Label', 'dpro-events'); ?>
                                            <input type="text" id="dpro-ticket-field-label" />
                                        </label>
                                        <label><?php esc_html_e('Width (px)', 'dpro-events'); ?>
                                            <input type="number" id="dpro-ticket-field-width" min="40" max="1200" />
                                        </label>
                                        <label><?php esc_html_e('Height (px)', 'dpro-events'); ?>
                                            <input type="number" id="dpro-ticket-field-height" min="20" max="800" />
                                        </label>
                                        <button type="button" class="dpro-button dpro-button--link" id="dpro-ticket-field-remove"><?php esc_html_e('Remove placeholder', 'dpro-events'); ?></button>
                                    </div>
                                </div>
                            </section>
                            <section class="dpro-ticket-panel" id="dpro-ticket-panel-tickets" data-panel="tickets" role="tabpanel" hidden>
                                <div class="dpro-ticket-preview-grid">
                                    <div class="dpro-ticket-preview" aria-live="polite">
                                        <h4><?php esc_html_e('Ticket Preview', 'dpro-events'); ?></h4>
                                        <div class="dpro-ticket-preview__canvas" id="dpro-ticket-preview-canvas">
                                            <p class="dpro-ticket-preview__empty"><?php esc_html_e('Start adding ticket types to see a live preview.', 'dpro-events'); ?></p>
                                        </div>
                                    </div>
                                    <div class="dpro-ticket-types">
                                        <h4><?php esc_html_e('Ticket Types', 'dpro-events'); ?></h4>
                                        <div class="dpro-ticket-list" aria-live="polite"></div>
                                        <p><button type="button" class="dpro-button dpro-button--outline" id="dpro-ticket-add-row"><?php esc_html_e('Add Ticket Type', 'dpro-events'); ?></button></p>
                                    </div>
                                </div>
                            </section>
                            <section class="dpro-ticket-panel" id="dpro-ticket-panel-template" data-panel="template" role="tabpanel" hidden>
                                <div class="dpro-ticket-template-settings">
                                    <div class="dpro-ticket-stage-settings">
                                        <label><?php esc_html_e('Canvas width (px)', 'dpro-events'); ?>
                                            <input type="number" id="dpro-ticket-stage-width" min="400" max="1600" value="900" />
                                        </label>
                                        <label><?php esc_html_e('Canvas height (px)', 'dpro-events'); ?>
                                            <input type="number" id="dpro-ticket-stage-height" min="200" max="1200" value="400" />
                                        </label>
                                    </div>
                                    <div class="dpro-ticket-template-actions">
                                        <p class="dpro-ticket-template-meta" id="dpro-ticket-template-meta"></p>
                                        <div class="dpro-ticket-template-buttons">
                                            <button type="button" class="dpro-button dpro-button--pill" id="dpro-ticket-upload-template"><?php esc_html_e('Upload template (PDF/Image)', 'dpro-events'); ?></button>
                                            <button type="button" class="dpro-button dpro-button--ghost" id="dpro-ticket-clear-template"><?php esc_html_e('Clear template', 'dpro-events'); ?></button>
                                            <button type="button" class="dpro-button dpro-button--primary" id="dpro-ticket-save-template"><?php esc_html_e('Save template preview', 'dpro-events'); ?></button>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <footer class="dpro-ticket-modal__footer">
            <button type="button" class="dpro-button dpro-button--ghost" id="dpro-ticket-cancel"><?php esc_html_e('Cancel', 'dpro-events'); ?></button>
            <button type="button" class="dpro-button dpro-button--primary" id="dpro-ticket-save"><?php esc_html_e('Save Tickets', 'dpro-events'); ?></button>
        </footer>
    </div>
 </div>

<div id="dpro-seatmap-modal" class="dpro-seatmap-modal" hidden aria-hidden="true" role="dialog" aria-label="<?php esc_attr_e('Visual seat builder', 'dpro-events'); ?>">
    <div class="dpro-seatmap-modal__inner">
        <header class="dpro-seatmap-modal__header">
            <h3><?php esc_html_e('Seat builder', 'dpro-events'); ?></h3>
            <button type="button" class="dpro-seatmap-modal__close" id="dpro-seatmap-close" aria-label="<?php esc_attr_e('Close seat builder', 'dpro-events'); ?>">&times;</button>
        </header>
        <div class="dpro-seatmap-modal__body" id="dpro-seatmap-body" hidden>
            <div class="dpro-seatmap-workspace">
                <div class="dpro-seatmap-toolbar">
                    <button type="button" class="dpro-button dpro-button--outline" id="dpro-seatmap-upload"><?php esc_html_e('Upload floor plan', 'dpro-events'); ?></button>
                    <button type="button" class="dpro-button dpro-button--ghost" id="dpro-seatmap-clear-bg"><?php esc_html_e('Remove background', 'dpro-events'); ?></button>
                    <button type="button" class="dpro-button dpro-button--ghost" id="dpro-seatmap-add-seat"><?php esc_html_e('Add seat', 'dpro-events'); ?></button>
                    <button type="button" class="dpro-button dpro-button--ghost" id="dpro-seatmap-generate"><?php esc_html_e('Generate grid', 'dpro-events'); ?></button>
                </div>
                <div class="dpro-seatmap-stage-wrap">
                    <div class="dpro-seatmap-stage" id="dpro-seatmap-stage" tabindex="0" aria-label="<?php esc_attr_e('Seat map canvas', 'dpro-events'); ?>"></div>
                    <div class="dpro-seatmap-stage-hint" id="dpro-seatmap-stage-hint"><?php esc_html_e('Drag seats to reposition them. Small circular handles resize, and the rotated arrow adjusts angle. Changes are saved automatically.', 'dpro-events'); ?></div>
                </div>
            </div>
            <aside class="dpro-seatmap-sidebar">
                <section class="dpro-seatmap-dimensions">
                    <h4><?php esc_html_e('Canvas', 'dpro-events'); ?></h4>
                    <label><?php esc_html_e('Width (px)', 'dpro-events'); ?>
                        <input type="number" id="dpro-seatmap-width" min="200" max="2000" value="900" />
                    </label>
                    <label><?php esc_html_e('Height (px)', 'dpro-events'); ?>
                        <input type="number" id="dpro-seatmap-height" min="200" max="2000" value="600" />
                    </label>
                </section>
                <section class="dpro-seatmap-grid" aria-labelledby="dpro-seatmap-grid-label">
                    <h4 id="dpro-seatmap-grid-label"><?php esc_html_e('Grid generator', 'dpro-events'); ?></h4>
                    <label><?php esc_html_e('Rows', 'dpro-events'); ?>
                        <input type="number" id="dpro-seatmap-grid-rows" min="1" max="50" value="5" />
                    </label>
                    <label><?php esc_html_e('Columns', 'dpro-events'); ?>
                        <input type="number" id="dpro-seatmap-grid-cols" min="1" max="50" value="8" />
                    </label>
                    <label><?php esc_html_e('Horizontal spacing (px)', 'dpro-events'); ?>
                        <input type="number" id="dpro-seatmap-grid-hspacing" min="10" max="300" value="80" />
                    </label>
                    <label><?php esc_html_e('Vertical spacing (px)', 'dpro-events'); ?>
                        <input type="number" id="dpro-seatmap-grid-vspacing" min="10" max="300" value="80" />
                    </label>
                </section>
                <section class="dpro-seatmap-inspector" id="dpro-seatmap-inspector">
                    <h4><?php esc_html_e('Seat details', 'dpro-events'); ?></h4>
                    <p class="dpro-seatmap-inspector-empty" id="dpro-seatmap-inspector-empty"><?php esc_html_e('Select a seat to update its label or availability.', 'dpro-events'); ?></p>
                    <div class="dpro-seatmap-inspector-fields" id="dpro-seatmap-inspector-fields" hidden>
                        <label><?php esc_html_e('Seat label', 'dpro-events'); ?>
                            <input type="text" id="dpro-seatmap-seat-label" />
                        </label>
                        <label><?php esc_html_e('Status', 'dpro-events'); ?>
                            <select id="dpro-seatmap-seat-status">
                                <option value="available"><?php esc_html_e('Available', 'dpro-events'); ?></option>
                                <option value="blocked"><?php esc_html_e('Blocked', 'dpro-events'); ?></option>
                                <option value="reserved"><?php esc_html_e('Reserved', 'dpro-events'); ?></option>
                            </select>
                        </label>
                        <div class="dpro-seatmap-dimension-fields">
                            <label><?php esc_html_e('Width (px)', 'dpro-events'); ?>
                                <input type="number" id="dpro-seatmap-seat-width" min="24" max="360" step="2" />
                            </label>
                            <label><?php esc_html_e('Height (px)', 'dpro-events'); ?>
                                <input type="number" id="dpro-seatmap-seat-height" min="24" max="360" step="2" />
                            </label>
                        </div>
                        <label class="dpro-seatmap-rotate-field"><?php esc_html_e('Rotation (°)', 'dpro-events'); ?>
                            <input type="number" id="dpro-seatmap-seat-rotation" min="-180" max="180" step="1" />
                            <span class="dpro-seatmap-rotate-actions">
                                <button type="button" class="dpro-seatmap-icon-btn" data-rotate="-15" aria-label="<?php esc_attr_e('Rotate counter clockwise', 'dpro-events'); ?>"><span class="dpro-icon dpro-icon--rotate-left"></span></button>
                                <button type="button" class="dpro-seatmap-icon-btn" data-rotate="15" aria-label="<?php esc_attr_e('Rotate clockwise', 'dpro-events'); ?>"><span class="dpro-icon dpro-icon--rotate-right"></span></button>
                                <button type="button" class="dpro-seatmap-link" data-rotate="reset"><?php esc_html_e('Reset', 'dpro-events'); ?></button>
                            </span>
                        </label>
                        <button type="button" class="dpro-seatmap-link" id="dpro-seatmap-seat-remove"><?php esc_html_e('Remove seat', 'dpro-events'); ?></button>
                    </div>
                </section>
            </aside>
        </div>
        <footer class="dpro-seatmap-modal__footer">
            <div class="dpro-seatmap-save-state" id="dpro-seatmap-save-state" aria-live="polite"></div>
            <div class="dpro-seatmap-modal__actions">
                <button type="button" class="dpro-button dpro-button--ghost" id="dpro-seatmap-cancel"><?php esc_html_e('Discard changes', 'dpro-events'); ?></button>
                <button type="button" class="dpro-button dpro-button--primary" id="dpro-seatmap-save"><?php esc_html_e('Save map & close', 'dpro-events'); ?></button>
            </div>
        </footer>
    </div>
</div>
</div>
</div>
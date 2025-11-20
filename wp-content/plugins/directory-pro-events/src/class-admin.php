<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin-related functionality for Directory Pro Events
 *
 * Rewritten complete file for PHP 8.3 compatibility.
 * - Singleton pattern
 * - Registers settings page and event admin metaboxes
 * - Provides safe save handler for event meta (nonce, capability checks)
 */

if (!class_exists(__NAMESPACE__ . '\\Admin')) {

    class Admin
    {
        private static ?Admin $instance = null;

        /**
         * Get singleton instance
         */
        public static function instance(): Admin
        {
            if (self::$instance === null) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        /**
         * Constructor - register hooks
         */
        private function __construct()
        {
            // Admin menus and settings
            add_action('admin_menu', [$this, 'register_menu']);
            add_action('admin_init', [$this, 'register_settings']);

            // Add event metaboxes and save handler
            add_action('add_meta_boxes', [$this, 'register_event_meta_boxes']);
            add_action('save_post', [$this, 'save_event_details_metabox'], 10, 2);
        }

        /**
         * Register plugin admin menu
         */
        public function register_menu(): void
        {
            add_menu_page(
                __('DPRO Events', 'dpro-events'),
                __('DPRO Events', 'dpro-events'),
                'manage_options',
                'dpro-events',
                [$this, 'settings_page'],
                'dashicons-calendar-alt',
                25
            );
        }

        /**
         * Register plugin settings
         */
        public function register_settings(): void
        {
            register_setting('dpro_events_options', 'dpro_checkin_key', [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => '',
            ]);
        }

        /**
         * Render the main settings page
         */
        public function settings_page(): void
        {
            if (!current_user_can('manage_options')) {
                wp_die(__('You do not have sufficient permissions to access this page.', 'dpro-events'));
            }
            $checkin_key = get_option('dpro_checkin_key', '');
            ?>
            <div class="wrap">
                <h1><?php esc_html_e('Directory Pro Events Settings', 'dpro-events'); ?></h1>
                <form method="post" action="options.php">
                    <?php
                    settings_fields('dpro_events_options');
                    do_settings_sections('dpro_events_options');
                    ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="dpro_checkin_key"><?php esc_html_e('Check-in API Key', 'dpro-events'); ?></label></th>
                            <td><input name="dpro_checkin_key" type="text" id="dpro_checkin_key" value="<?php echo esc_attr($checkin_key); ?>" class="regular-text" /></td>
                        </tr>
                    </table>
                    <?php submit_button(); ?>
                </form>
            </div>
            <?php
        }

        /**
         * Register meta boxes for event post type
         */
        public function register_event_meta_boxes(): void
        {
            // Make sure the CPT exists before adding the metabox
            if (!post_type_exists('dpro_event')) {
                return;
            }

            add_meta_box(
                'dpro_event_details',
                __('Event Details', 'dpro-events'),
                [$this, 'render_event_details_metabox'],
                'dpro_event',
                'normal',
                'high'
            );
        }

        /**
         * Render event details metabox
         *
         * @param \WP_Post $post
         */
        public function render_event_details_metabox($post): void
        {
            // Use existing meta keys where possible for backward compatibility
            $start = get_post_meta($post->ID, 'event_start', true) ?: get_post_meta($post->ID, '_start_datetime', true);
            $end = get_post_meta($post->ID, 'event_end', true) ?: get_post_meta($post->ID, '_end_datetime', true);
            $location = get_post_meta($post->ID, 'event_location', true) ?: get_post_meta($post->ID, '_dpro_event_location', true);
            $capacity = get_post_meta($post->ID, '_dpro_event_capacity', true);
            $price = get_post_meta($post->ID, '_dpro_event_ticket_price', true);
            $seating = get_post_meta($post->ID, '_dpro_seating_map', true);

            // Nonce for save verification
            wp_nonce_field('dpro_event_details_save', 'dpro_event_details_nonce');
            ?>
            <div class="dpro-event-details-metabox">
                <p><?php esc_html_e('Edit key event information. Fields here mirror the front-end submission fields.', 'dpro-events'); ?></p>
                <table class="form-table">
                    <tr>
                        <th><label for="dpro_event_start"><?php esc_html_e('Start Date/Time', 'dpro-events'); ?></label></th>
                        <td><input type="text" id="dpro_event_start" name="event_start" value="<?php echo esc_attr($start); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th><label for="dpro_event_end"><?php esc_html_e('End Date/Time', 'dpro-events'); ?></label></th>
                        <td><input type="text" id="dpro_event_end" name="event_end" value="<?php echo esc_attr($end); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th><label for="dpro_event_location"><?php esc_html_e('Location', 'dpro-events'); ?></label></th>
                        <td><input type="text" id="dpro_event_location" name="event_location" value="<?php echo esc_attr($location); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th><label for="dpro_event_capacity"><?php esc_html_e('Capacity', 'dpro-events'); ?></label></th>
                        <td><input type="number" id="dpro_event_capacity" name="_dpro_event_capacity" value="<?php echo esc_attr($capacity); ?>" class="small-text" /></td>
                    </tr>
                    <tr>
                        <th><label for="dpro_event_price"><?php esc_html_e('Ticket Price', 'dpro-events'); ?></label></th>
                        <td><input type="text" id="dpro_event_price" name="_dpro_event_ticket_price" value="<?php echo esc_attr($price); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th><label for="dpro_event_seating"><?php esc_html_e('Seating Map (JSON)', 'dpro-events'); ?></label></th>
                        <td>
                            <textarea id="dpro_event_seating" name="_dpro_seating_map" rows="6" class="large-text"><?php echo esc_textarea($seating); ?></textarea>
                            <p class="description"><?php esc_html_e('Paste a JSON seating map or leave empty. Use the seating editor to generate a map (coming soon).', 'dpro-events'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
            <?php
        }

        /**
         * Save event details metabox data
         *
         * @param int $post_id
         * @param \WP_Post $post
         */
        public function save_event_details_metabox(int $post_id, $post): void
        {
            // Verify nonce
            if (!isset($_POST['dpro_event_details_nonce']) || !wp_verify_nonce((string)($_POST['dpro_event_details_nonce'] ?? ''), 'dpro_event_details_save')) {
                return;
            }

            // Security checks
            if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
                return;
            }
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }
            // Only process our post type
            if ($post->post_type !== 'dpro_event') {
                return;
            }

            // Sanitize and save fields
            if (isset($_POST['event_start'])) {
                update_post_meta($post_id, 'event_start', sanitize_text_field(wp_unslash((string)$_POST['event_start'])));
            }
            if (isset($_POST['event_end'])) {
                update_post_meta($post_id, 'event_end', sanitize_text_field(wp_unslash((string)$_POST['event_end'])));
            }
            if (isset($_POST['event_location'])) {
                update_post_meta($post_id, 'event_location', sanitize_text_field(wp_unslash((string)$_POST['event_location'])));
            }
            if (isset($_POST['_dpro_event_capacity'])) {
                update_post_meta($post_id, '_dpro_event_capacity', intval($_POST['_dpro_event_capacity']));
            }
            if (isset($_POST['_dpro_event_ticket_price'])) {
                update_post_meta($post_id, '_dpro_event_ticket_price', sanitize_text_field(wp_unslash((string)$_POST['_dpro_event_ticket_price'])));
            }
            if (isset($_POST['_dpro_seating_map'])) {
                // Allow JSON or serialized arrays saved earlier; store as JSON string
                $raw = wp_unslash((string)$_POST['_dpro_seating_map']);
                // basic validation: if it's valid JSON, store as-is; otherwise store raw
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    update_post_meta($post_id, '_dpro_seating_map', wp_json_encode($decoded));
                } else {
                    update_post_meta($post_id, '_dpro_seating_map', $raw);
                }
            }
        }
    }
}

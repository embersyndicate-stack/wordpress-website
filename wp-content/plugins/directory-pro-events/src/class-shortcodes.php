<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) exit;

/**
 * Shortcodes manager - provides [dpro_events] and [dpro_event] shortcodes.
 * Rebuilt to ensure robust enqueues and checkout asset localization.
 */

/**
 * Ensure plugin constants exist so includes/enqueues below do not fatal.
 * These fallbacks use the expected main plugin file path as a reference.
 */
if (!defined('DPRO_EVENTS_VERSION')) {
    define('DPRO_EVENTS_VERSION', '1.0.0');
}

if (!defined('DPRO_PLUGIN_FILE')) {
    // canonical plugin bootstrap file path (best-effort)
    define('DPRO_PLUGIN_FILE', dirname(__DIR__) . '/directory-pro-events.php');
}

if (!defined('DPRO_PLUGIN_DIR')) {
    if (function_exists('plugin_dir_path')) {
        define('DPRO_PLUGIN_DIR', plugin_dir_path(DPRO_PLUGIN_FILE));
    } else {
        define('DPRO_PLUGIN_DIR', dirname(__DIR__) . '/');
    }
}

if (!defined('DPRO_PLUGIN_URL')) {
    if (function_exists('plugin_dir_url')) {
        define('DPRO_PLUGIN_URL', plugin_dir_url(DPRO_PLUGIN_FILE));
    } else {
        // fallback - best effort
        define('DPRO_PLUGIN_URL', '');
    }
}

if (!defined('DPRO_PLUGIN_PATH')) {
    // alias for directory
    define('DPRO_PLUGIN_PATH', DPRO_PLUGIN_DIR);
}

class Shortcodes {
    private static ?Shortcodes $instance = null;

    public static function instance(): Shortcodes {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        // Register shortcodes
        add_shortcode('dpro_events', array($this, 'shortcode_events_list'));
        add_shortcode('dpro_events_list', array($this, 'shortcode_events_list'));
        add_shortcode('dpro_event', array($this, 'shortcode_single_event'));
        add_shortcode('dpro_event_single', array($this, 'shortcode_single_event'));
        // Calendar shortcode
        add_shortcode('dpro_events_calendar', array($this, 'shortcode_calendar'));

        // Dashboard shortcode - renders events management dashboard
        add_shortcode('dpro_dashboard', array($this, 'shortcode_dashboard'));

        // Ensure assets are registered early
        add_action('wp_enqueue_scripts', array($this, 'register_assets'));
    }

    /**
     * Register scripts and styles (does not necessarily enqueue them).
     */
    public function register_assets(): void {
        $ver = defined('DPRO_EVENTS_VERSION') ? DPRO_EVENTS_VERSION : '1.0.0';
        // Register checkout script and styles
        if (!wp_script_is('dpro-checkout', 'registered')) {
            wp_register_script(
                'dpro-checkout',
                plugins_url('assets/js/checkout.js', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array( 'wp-element', 'wp-i18n' ),
                '1.1.0',
                true
            );
        }
        if (!wp_style_is('dpro-checkout-css', 'registered')) {
            wp_register_style('dpro-checkout-css', plugins_url('assets/css/checkout.css', dirname( __DIR__ ) . '/directory-pro-events.php'), array(), '1.0.2');
        }

        // Ensure FullCalendar registration (used elsewhere)
        if (!wp_script_is('fullcalendar', 'registered')) {
            wp_register_script('fullcalendar', plugins_url('assets/fullcalendar/main.min.js', dirname( __DIR__ ) . '/directory-pro-events.php'), array('jquery'), $ver, true);
        }
        if (!wp_style_is('fullcalendar-style', 'registered')) {
            wp_register_style('fullcalendar-style', plugins_url('assets/fullcalendar/main.min.css', dirname( __DIR__ ) . '/directory-pro-events.php'), array(), $ver);
        }

        // Register our dashboard JS/CSS if not registered (registration only)
        if (!wp_style_is('dpro-events-dashboard-css', 'registered')) {
            wp_register_style('dpro-events-dashboard-css', DPRO_PLUGIN_URL . 'assets/css/dpro-events-shortcodes.css', array(), $ver);
        }
        if (!wp_style_is('dpro-events-frontend', 'registered')) {
            wp_register_style('dpro-events-frontend', DPRO_PLUGIN_URL . 'assets/css/dpro-events-shortcodes.css', array(), $ver);
        }
        if (!wp_script_is('dpro-chartjs', 'registered')) {
            wp_register_script(
                'dpro-chartjs',
                'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
                array(),
                '4.4.1',
                true
            );
        }
        if (!wp_script_is('dpro-events-dashboard-js', 'registered')) {
            wp_register_script(
                'dpro-events-dashboard-js',
                DPRO_PLUGIN_URL . 'assets/js/dashboard.js',
                array('jquery', 'dpro-chartjs'),
                $ver,
                true
            );
        }
        if (!wp_script_is('dpro-ticket-editor', 'registered')) {
            wp_register_script(
                'dpro-ticket-editor',
                DPRO_PLUGIN_URL . 'assets/js/ticket-editor.js',
                array('dpro-events-dashboard-js'),
                $ver,
                true
            );
        }

        if (!wp_script_is('dpro-events-list', 'registered')) {
            wp_register_script(
                'dpro-events-list',
                plugins_url('assets/js/events-list.js', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array('wp-element', 'wp-i18n'),
                $ver,
                true
            );
        }
        if (!wp_style_is('dpro-events-list', 'registered')) {
            wp_register_style(
                'dpro-events-list',
                plugins_url('assets/css/events-list.css', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array(),
                $ver
            );
        }
        if (!wp_script_is('dpro-events-calendar', 'registered')) {
            wp_register_script(
                'dpro-events-calendar',
                plugins_url('assets/js/events-calendar.js', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array('wp-element', 'wp-i18n'),
                $ver,
                true
            );
        }
        if (!wp_style_is('dpro-events-calendar', 'registered')) {
            wp_register_style(
                'dpro-events-calendar',
                plugins_url('assets/css/events-calendar.css', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array(),
                $ver
            );
        }
        if (!wp_style_is('dpro-single-event', 'registered')) {
            wp_register_style(
                'dpro-single-event',
                plugins_url('assets/css/single-events.css', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array(),
                $ver
            );
        }

        if (!wp_style_is('dpro-qr-scanner', 'registered')) {
            wp_register_style(
                'dpro-qr-scanner',
                plugins_url('assets/css/qr-scanner.css', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array(),
                $ver
            );
        }

        if (!wp_script_is('dpro-qr-scanner', 'registered')) {
            wp_register_script(
                'dpro-qr-scanner',
                plugins_url('assets/js/qr-scanner/dpro-qr-scanner.js', dirname( __DIR__ ) . '/directory-pro-events.php'),
                array(),
                $ver,
                true
            );
        }
    }

    /**
     * Enqueue scripts/styles required for checkout and localize config.
     */
    public function enqueue_checkout_assets(): void {
        $this->register_assets();

        if (!wp_script_is('dpro-checkout', 'enqueued')) {
            wp_enqueue_script('dpro-checkout');
        }
        if (!wp_style_is('dpro-checkout-css', 'enqueued')) {
            wp_enqueue_style('dpro-checkout-css');
        }

        // Provide localized data for checkout JS
        $rest_base = esc_url_raw( rest_url( 'dpro-events/v1/' ) );
        $ajax_url  = admin_url( 'admin-ajax.php' );
        $current    = wp_get_current_user();
        $data       = array(
            'rest_url'    => $rest_base,
            'rest_base'   => trailingslashit( $rest_base ),
            'ajax_url'    => $ajax_url,
            'rest_nonce'  => wp_create_nonce( 'wp_rest' ),
            'login_url'   => wp_login_url(),
            'currency'    => get_option( 'woocommerce_currency', 'USD' ),
            'locale'      => function_exists( 'determine_locale' ) ? determine_locale() : get_locale(),
        );

        if ( $current && $current->exists() ) {
            $data['current_user'] = array(
                'id'    => $current->ID,
                'name'  => $current->display_name ? $current->display_name : $current->user_login,
                'email' => $current->user_email,
            );
        }

        wp_localize_script( 'dpro-checkout', 'DPRO_EVENTS_CHECKOUT', $data );
    }

    /**
     * Builds an array of events for templates based on post meta or fallback.
     */
    public function query_events( array $atts = array() ): array {
        $args = array(
            'post_type' => 'dpro_event',
            'post_status' => array('publish','future','private'),
            'posts_per_page' => -1,
            'meta_key' => '_start_datetime',
            'meta_type' => 'DATETIME',
            'orderby' => 'meta_value',
            'order' => 'ASC',
        );

        if (!empty($atts['limit'])) {
            $args['posts_per_page'] = intval($atts['limit']);
        }

        $q = new \WP_Query($args);
        $events = array();
        if ($q->have_posts()) {
            while ($q->have_posts()) {
                $q->the_post();
                $id = get_the_ID();

                // Try to detect start/end from multiple meta keys (robust)
                $preferred_start_keys = array('_start_datetime','_dpro_event_start','event_start','event_date','start_date','_event_start','_start_date','_event_date');
                $start_raw = '';
                foreach ($preferred_start_keys as $k) {
                    $v = get_post_meta($id, $k, true);
                    if ($v !== '' && $v !== null) {
                        $start_raw = $v;
                        break;
                    }
                }
                if (empty($start_raw)) {
                    // fallback to post_date
                    $start_raw = get_post_field('post_date', $id);
                }

                $preferred_end_keys = array('_end_datetime','_dpro_event_end','event_end','end_date','_end_date');
                $end_raw = '';
                foreach ($preferred_end_keys as $k) {
                    $v = get_post_meta($id, $k, true);
                    if ($v !== '' && $v !== null) {
                        $end_raw = $v;
                        break;
                    }
                }

                // Normalize to ISO 8601 where possible
                $start_iso = $this->fallback_normalize_iso($start_raw);
                $end_iso = $end_raw ? $this->fallback_normalize_iso($end_raw) : '';

                // Ticket meta
                $quota = intval(get_post_meta($id, '_dpro_event_capacity', true) ?: get_post_meta($id, '_dpro_ticket_quota', true) ?: get_post_meta($id, '_event_capacity', true));
                $sold = intval(get_post_meta($id, '_dpro_ticket_sold', true) ?: get_post_meta($id, '_ticket_sold', true));

                $categories = array();
                $terms = get_the_terms($id, 'dpro_event_category');
                if ($terms && !is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $categories[] = array(
                            'slug' => $term->slug,
                            'name' => $term->name,
                        );
                    }
                }

                $ticket_sets = get_post_meta($id, '_dpro_event_tickets', true);
                $min_price = null;
                if (is_array($ticket_sets)) {
                    foreach ($ticket_sets as $ticket) {
                        if (!isset($ticket['price'])) {
                            continue;
                        }
                        $price_val = floatval($ticket['price']);
                        if ($min_price === null || $price_val < $min_price) {
                            $min_price = $price_val;
                        }
                    }
                }
                if ($min_price === null) {
                    $single_price = get_post_meta($id, 'ticket_price', true);
                    if ($single_price !== '' && $single_price !== null) {
                        $min_price = floatval($single_price);
                    }
                }

                $events[] = array(
                    'id' => (int) $id,
                    'title' => get_the_title($id),
                    'start' => $start_iso ?: '',
                    'end' => $end_iso ?: '',
                    'url' => get_permalink($id),
                    'excerpt' => get_the_excerpt($id),
                    'image' => wp_get_attachment_image_url(get_post_thumbnail_id($id), 'medium'),
                    'venue' => get_post_meta($id, 'event_venue', true) ?: '',
                    'capacity' => $quota,
                    'sold' => $sold,
                    'categories' => $categories,
                    'price' => $min_price,
                    '_timestamp' => $this->iso_to_timestamp($start_iso),
                );
            }
            wp_reset_postdata();
        }

        // Sort events by timestamp ascending
        usort($events, function($a, $b) {
            $ta = isset($a['_timestamp']) ? (int)$a['_timestamp'] : PHP_INT_MAX;
            $tb = isset($b['_timestamp']) ? (int)$b['_timestamp'] : PHP_INT_MAX;
            return $ta <=> $tb;
        });

        // strip internals
        foreach ($events as &$e) {
            if (isset($e['_timestamp'])) unset($e['_timestamp']);
        }
        unset($e);

        return $events;
    }

    /**
     * Shortcode handler: events list
     */
    public function shortcode_events_list($atts = array() ) {
        // Ensure assets enqueued
        $this->enqueue_checkout_assets();

        $events = $this->query_events($atts);

        if (!wp_style_is('dpro-events-frontend', 'enqueued')) {
            wp_enqueue_style('dpro-events-frontend');
        }
        if (!wp_style_is('dpro-events-list', 'enqueued')) {
            wp_enqueue_style('dpro-events-list');
        }
        wp_enqueue_script('dpro-events-list');

        $currency = get_option('woocommerce_currency', 'USD');
        $locale   = function_exists('determine_locale') ? determine_locale() : get_locale();

        wp_localize_script('dpro-events-list', 'DPRO_EVENTS_LIST_DATA', array(
            'events'   => array_values($events),
            'mountId'  => 'dpro-events-list-root',
            'locale'   => $locale,
            'currency' => $currency,
            'assets'   => array(
                'fallbackTicket' => plugins_url('assets/img/ticket-default.svg', dirname(__DIR__) . '/directory-pro-events.php'),
            ),
            'strings' => array(
                'heading'           => __('Upcoming events', 'dpro-events'),
                'subtitle'          => __('Plan your next outing with curated events.', 'dpro-events'),
                'searchPlaceholder' => __('Search events', 'dpro-events'),
                'filterAll'         => __('All categories', 'dpro-events'),
                'noResults'         => __('No events match your filters yet.', 'dpro-events'),
                'noEvents'          => __('No upcoming events found.', 'dpro-events'),
                'viewEvent'         => __('View details', 'dpro-events'),
                'tickets'           => __('Get tickets', 'dpro-events'),
                'soldOut'           => __('Sold out', 'dpro-events'),
                'free'              => __('Free', 'dpro-events'),
                'remaining'         => __('%d spots left', 'dpro-events'),
                'venueLabel'        => __('Venue', 'dpro-events'),
                'dateLabel'         => __('Date & time', 'dpro-events'),
                'categoryLabel'     => __('Categories', 'dpro-events'),
            ),
        ));

        // expose to template for noscript fallback
        global $dpro_events_list_data;
        $dpro_events_list_data = $events;

        $tpl = \DPRO\Templates::locate_template('shortcodes/list.php');
        if ($tpl) {
            ob_start();
            include $tpl;
            return ob_get_clean();
        }

        // fallback render
        $out = '<section class="dpro-events-list-wrap">';
        if (empty($events)) {
            $out .= '<div>' . esc_html__('No upcoming events found.', 'dpro-events') . '</div>';
        } else {
            foreach ($events as $e) {
                $out .= '<article class="dpro-event-teaser"><h3><a href="'.esc_url($e['url']).'">'.esc_html($e['title']).'</a></h3>';
                if (!empty($e['start'])) $out .= '<div class="dpro-event-date">'.esc_html($e['start']).'</div>';
                $out .= '</article>';
            }
        }
        $out .= '</section>';
        return $out;
    }

    /**
     * Shortcode single event
     */
    public function shortcode_single_event($atts = array()) {
        $this->enqueue_checkout_assets();

        $id = isset($atts['id']) ? intval($atts['id']) : get_the_ID();

        if (!wp_style_is('dpro-events-frontend', 'enqueued')) {
            wp_enqueue_style('dpro-events-frontend');
        }
        if (!wp_style_is('dpro-single-event', 'enqueued')) {
            wp_enqueue_style('dpro-single-event');
        }

        global $dpro_single_event_id;
        $dpro_single_event_id = $id;
        $tpl = \DPRO\Templates::locate_template('shortcodes/single-event.php');
        if ($tpl) {
            ob_start();
            include $tpl;
            $content = ob_get_clean();
            unset($dpro_single_event_id);
            return $content;
        }

        unset($dpro_single_event_id);

        // fallback
        $title = get_the_title($id);
        $permalink = get_permalink($id);
        return '<div class="dpro-single-event"><h2><a href="'.esc_url($permalink).'">'.esc_html($title).'</a></h2></div>';
    }

    /**
     * Normalize date-like values to ISO 8601 (YYYY-MM-DDTHH:MM:SSZ or local)
     */
    private function fallback_normalize_iso($val) {
        if (empty($val)) return '';
        // If already ISO-ish, return
        if (preg_match('/^\d{4}-\d{2}-\d{2}T/', $val)) return $val;
        try {
            $dt = new \DateTime($val);
            return $dt->format('c'); // ISO 8601
        } catch (\Exception $e) {
            return $val;
        }
    }

    
    /**
     * Calendar shortcode - outputs FullCalendar initialized with events
     */
    public function shortcode_calendar( $atts = array() ) {
        $this->register_assets();

        $events = $this->query_events( $atts );
        $normalized = array_map( function( $event ) {
            return array(
                'id'       => $event['ID'] ?? $event['id'] ?? 0,
                'title'    => $event['title'] ?? $event['post_title'] ?? '',
                'start'    => $event['start'] ?? '',
                'end'      => $event['end'] ?? '',
                'permalink'=> $event['url'] ?? $event['permalink'] ?? '',
                'excerpt'  => $event['excerpt'] ?? '',
                'venue'    => $event['venue'] ?? '',
                'image'    => $event['image'] ?? ''
            );
        }, $events );

        $mount_id = 'dpro-events-calendar-' . wp_generate_password(6, false, false);

        if (!wp_style_is('dpro-events-frontend', 'enqueued')) {
            wp_enqueue_style('dpro-events-frontend');
        }
        wp_enqueue_style('dpro-events-calendar');
        wp_enqueue_script('dpro-events-calendar');

        $strings = array(
            'heading'        => __('Event calendar', 'dpro-events'),
            'today'          => __('Today', 'dpro-events'),
            'noEvents'       => __('No events scheduled for this period.', 'dpro-events'),
            'viewDetails'    => __('View details', 'dpro-events'),
            'tickets'        => __('Get tickets', 'dpro-events'),
            'close'          => __('Close', 'dpro-events')
        );

        $payload = array(
            'mountId' => $mount_id,
            'events'  => array_values($normalized),
            'strings' => $strings,
            'initialDate' => current_time('Y-m-d'),
        );

        $script = 'window.DPRO_EVENTS_CALENDARS = window.DPRO_EVENTS_CALENDARS || []; window.DPRO_EVENTS_CALENDARS.push(' . wp_json_encode($payload) . ');';
        wp_add_inline_script('dpro-events-calendar', $script, 'before');

        return '<div class="dpro-events-calendar-wrap"><div id="' . esc_attr($mount_id) . '" class="dpro-events-calendar"></div></div>';
    }

    private function iso_to_timestamp($iso) {
        if (empty($iso)) return PHP_INT_MAX;
        try {
            $dt = new \DateTime($iso);
            return $dt->getTimestamp();
        } catch (\Exception $e) {
            return PHP_INT_MAX;
        }
    }

    /**
     * Renders the events management dashboard
     */
    public function shortcode_dashboard($atts = array()) {
        // Ensure dashboard assets are registered/enqueued
        $this->register_assets();

        // Enqueue styles and scripts required for the dashboard UI
        if (!wp_style_is('dpro-events-dashboard-css', 'enqueued')) {
            wp_enqueue_style('dpro-events-dashboard-css');
        }
        if (!wp_script_is('dpro-chartjs', 'enqueued')) {
            wp_enqueue_script('dpro-chartjs');
        }
        if (!wp_script_is('dpro-events-dashboard-js', 'enqueued')) {
            wp_enqueue_script('dpro-events-dashboard-js');
        }
        if (!wp_script_is('dpro-ticket-editor', 'enqueued')) {
            wp_enqueue_script('dpro-ticket-editor');
        }
        if (!wp_style_is('dpro-qr-scanner', 'enqueued')) {
            wp_enqueue_style('dpro-qr-scanner');
        }
        if (!wp_script_is('dpro-qr-scanner', 'enqueued')) {
            wp_enqueue_script('dpro-qr-scanner');
        }

        if (function_exists('wp_enqueue_media')) {
            wp_enqueue_media();
        }

        // Localize dashboard script with AJAX endpoint and nonce (safe)
        if (wp_script_is('dpro-events-dashboard-js', 'enqueued')) {
            $payments = array(
                'stripe_key' => '',
                'stripe_secret' => '',
                'paypal_client_id' => '',
                'paypal_secret' => '',
                'sandbox' => 'yes',
            );
            if (class_exists('\DPRO\\User_Payments')) {
                $payments = wp_parse_args(\DPRO\User_Payments::get_user_settings(get_current_user_id()), $payments);
            }
            wp_localize_script('dpro-events-dashboard-js', 'DPRO_DASHBOARD', array(
                'ajax_url'        => admin_url('admin-ajax.php'),
                'nonce'           => wp_create_nonce('dpro_dashboard'),
                'settings_nonce'  => wp_create_nonce('dpro_save_user_payments'),
                'plugin_url'      => DPRO_PLUGIN_URL,
                'payments'        => $payments,
                'current_user_id' => get_current_user_id(),
                'media_restrict'  => true,
            ));
        }

        if (wp_script_is('dpro-qr-scanner', 'enqueued')) {
            wp_localize_script('dpro-qr-scanner', 'DPRO_EVENTS', array(
                'rest_url' => untrailingslashit(rest_url('dpro-events/v1')),
                'nonce'    => wp_create_nonce('wp_rest'),
            ));
        }

        ob_start();
        $template = DPRO_PLUGIN_PATH . 'templates/shortcodes/dashboard.php';
        if (file_exists($template)) {
            include $template;
        } else {
            echo '<div class="dpro-events-dashboard"><p>' . esc_html__('Events dashboard template missing.', 'dpro-events') . '</p></div>';
        }
        return ob_get_clean();
    }

}

// Initialize singleton
Shortcodes::instance();

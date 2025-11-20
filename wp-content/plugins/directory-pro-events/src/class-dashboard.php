<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) exit;

class Dashboard {
    private static $instance = null;

    // Singleton pattern to ensure only one instance of this class is used
    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Constructor to register shortcode and enqueue assets
    private function __construct() {
        add_action('init', array($this, 'register_shortcode'));
        add_action('wp_enqueue_scripts', array($this, 'maybe_enqueue_assets'));
    }

    // Register the [dpro_dashboard] shortcode
    public function register_shortcode() {
        if (shortcode_exists('dpro_dashboard')) {
            return;
        }

        add_shortcode('dpro_dashboard', array($this, 'render_shortcode'));
    }

    // Enqueue necessary assets for the dashboard
    public function maybe_enqueue_assets() {
        // Only load assets if the page contains [dpro_dashboard]
        if (!is_singular() && !is_page()) {
            return;
        }

        $post_id = get_queried_object_id();
        if (!has_shortcode(get_post_field('post_content', $post_id), 'dpro_dashboard')) {
            return;
        }

        if (class_exists(__NAMESPACE__ . '\\Shortcodes')) {
            $shortcodes = Shortcodes::instance();
            if (method_exists($shortcodes, 'register_assets')) {
                $shortcodes->register_assets();
            }

            if (!wp_style_is('dpro-events-dashboard-css', 'enqueued')) {
                wp_enqueue_style('dpro-events-dashboard-css');
            }

            if (!wp_script_is('dpro-events-dashboard-js', 'enqueued')) {
                wp_enqueue_script('dpro-events-dashboard-js');
            }

            if (!wp_script_is('dpro-ticket-editor', 'enqueued')) {
                wp_enqueue_script('dpro-ticket-editor');
            }

            return;
        }

        $ver = defined('DPRO_EVENTS_VERSION') ? DPRO_EVENTS_VERSION : '1.0.0';
        $plugin_url = defined('DPRO_EVENTS_URL') ? DPRO_EVENTS_URL : plugin_dir_url(dirname(__DIR__) . '/directory-pro-events.php');

        if (!wp_style_is('dpro-events-dashboard-css', 'registered')) {
            wp_register_style('dpro-events-dashboard-css', $plugin_url . 'assets/css/dpro-events-shortcodes.css', array(), $ver);
        }
        wp_enqueue_style('dpro-events-dashboard-css');

        if (!wp_script_is('dpro-events-dashboard-js', 'registered')) {
            wp_register_script('dpro-events-dashboard-js', $plugin_url . 'assets/js/dashboard.js', array(), $ver, true);
        }
        wp_enqueue_script('dpro-events-dashboard-js');

        if (!wp_script_is('dpro-ticket-editor', 'registered')) {
            wp_register_script('dpro-ticket-editor', $plugin_url . 'assets/js/ticket-editor.js', array('dpro-events-dashboard-js'), $ver, true);
        }
        wp_enqueue_script('dpro-ticket-editor');

        $payments = array(
            'stripe_key'       => '',
            'stripe_secret'    => '',
            'paypal_client_id' => '',
            'paypal_secret'    => '',
            'sandbox'          => 'yes',
        );

        if (class_exists(__NAMESPACE__ . '\\User_Payments')) {
            $payments = wp_parse_args(User_Payments::get_user_settings(get_current_user_id()), $payments);
        }

        wp_localize_script('dpro-events-dashboard-js', 'DPRO_DASHBOARD', array(
            'ajax_url'        => admin_url('admin-ajax.php'),
            'nonce'           => wp_create_nonce('dpro_dashboard'),
            'settings_nonce'  => wp_create_nonce('dpro_save_user_payments'),
            'payments'        => $payments,
            'current_user_id' => get_current_user_id(),
            'media_restrict'  => true,
            'plugin_url'      => $plugin_url,
        ));
    }

    // Render the dashboard content using the [dpro_dashboard] shortcode
    public function render_shortcode($atts = array()) {
        if (class_exists(__NAMESPACE__ . '\Shortcodes')) {
            return Shortcodes::instance()->shortcode_dashboard($atts);
        }

        if (!is_user_logged_in()) {
            return '<p class="dpro-login-prompt">' . esc_html__('Please log in to view your events.', 'dpro-events') . '</p>';
        }

        $template = DPRO_EVENTS_DIR . 'templates/shortcodes/dashboard.php';
        if (!file_exists($template)) {
            return '<p class="dpro-error">' . esc_html__('Dashboard template not found.', 'dpro-events') . '</p>';
        }

        if (wp_script_is('ch12-react-dashboard', 'registered')) {
            wp_enqueue_style('ch12-react-dashboard');
            wp_enqueue_script('ch12-react-dashboard');

            $current_user = wp_get_current_user();

            $events_dashboard_config = array(
                'slug'            => 'events',
                'rootSelector'    => '#dpro-events-dashboard-shell',
                'contentSelector' => '#dpro-events-dashboard-wrapper',
                'detachContent'   => true,
                'cleanContainer'  => true,
                'brand'           => array(
                    'logoText' => 'EV',
                    'title'    => esc_html__('Event Manager', 'dpro-events'),
                    'tagline'  => esc_html__('Events & Ticketing', 'dpro-events'),
                ),
                'description'     => esc_html__('Create events, manage tickets, scan attendees, and review analytics from a single workspace.', 'dpro-events'),
                'navigationLabel' => esc_html__('Event Tools', 'dpro-events'),
                'user'            => array(
                    'name'   => $current_user ? $current_user->display_name : '',
                    'email'  => $current_user ? $current_user->user_email : '',
                    'avatar' => $current_user ? esc_url_raw(get_avatar_url($current_user->ID, array('size' => 96))) : '',
                ),
                'menu'            => array(
                    'selector'        => '.dpro-dashboard-tabs .dpro-tab',
                    'scope'           => 'content',
                    'type'            => 'buttons',
                    'activeClass'     => 'active',
                    'descriptionAttr' => 'data-description',
                    'watchActive'     => true,
                ),
                'theme'           => array(
                    'brandColor'     => '#0284c7',
                    'brandAccent'    => '#0ea5e9',
                    'brandSoftColor' => '#e0f2fe',
                    'surfaceColor'   => '#f8fafc',
                    'panelColor'     => '#ffffff',
                    'mutedColor'     => '#475569',
                    'inkColor'       => '#0f172a',
                    'borderColor'    => 'rgba(15, 23, 42, 0.08)',
                ),
            );

            wp_add_inline_script(
                'ch12-react-dashboard',
                'window.ch12ReactDashboards = window.ch12ReactDashboards || []; window.ch12ReactDashboards.push(' . wp_json_encode($events_dashboard_config) . ');',
                'before'
            );
        }

        ob_start();
        include $template;
        return ob_get_clean();
    }
}

// Initialize the Dashboard class
Dashboard::instance();
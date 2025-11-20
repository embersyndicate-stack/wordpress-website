<?php
/**
 * Core plugin bootstrap.
 *
 * @package StayHereResorts
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Resort_Booking_Plugin {

    /**
     * Instance of plugin.
     *
     * @var Resort_Booking_Plugin|null
     */
    protected static $instance = null;

    /**
     * Plugin file reference.
     *
     * @var string
     */
    protected $plugin_file;

    /**
     * Get singleton instance.
     *
     * @return Resort_Booking_Plugin
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->plugin_file = dirname( __DIR__ ) . '/resort-booking.php';

        add_action( 'init', array( $this, 'register_post_types' ) );
        add_action( 'init', array( $this, 'register_meta' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_public_assets' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'register_admin_assets' ) );
        add_shortcode( 'resort_dashboard', array( $this, 'render_dashboard_shortcode' ) );
        add_shortcode( 'stay_here_resorts', array( $this, 'render_stay_here_shortcode' ) );
        register_activation_hook( dirname( __DIR__ ) . '/resort-booking.php', array( $this, 'activate' ) );
    }

    /**
     * Plugin activation tasks.
     */
    public function activate() {
        $this->register_post_types();
        flush_rewrite_rules();

        $role = get_role( 'administrator' );
        if ( $role && ! $role->has_cap( 'manage_resort_dashboard' ) ) {
            $role->add_cap( 'manage_resort_dashboard' );
        }
    }

    /**
     * Register custom post types.
     */
    public function register_post_types() {
        register_post_type(
            'stayhere_resort',
            array(
                'labels'       => array(
                    'name'          => __( 'Resorts', 'stayhere-resorts' ),
                    'singular_name' => __( 'Resort', 'stayhere-resorts' ),
                ),
                'public'       => true,
                'has_archive'  => true,
                'show_in_menu' => false,
                'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
            )
        );

        register_post_type(
            'stayhere_room',
            array(
                'labels'       => array(
                    'name'          => __( 'Resort Rooms', 'stayhere-resorts' ),
                    'singular_name' => __( 'Resort Room', 'stayhere-resorts' ),
                ),
                'public'       => false,
                'show_ui'      => false,
                'supports'     => array( 'title', 'editor', 'thumbnail' ),
            )
        );

        register_post_type(
            'stayhere_booking',
            array(
                'labels'       => array(
                    'name'          => __( 'Resort Bookings', 'stayhere-resorts' ),
                    'singular_name' => __( 'Resort Booking', 'stayhere-resorts' ),
                ),
                'public'       => false,
                'show_ui'      => false,
                'supports'     => array( 'title', 'editor' ),
            )
        );

        register_post_type(
            'stayhere_blockout',
            array(
                'labels'       => array(
                    'name'          => __( 'Room Blackouts', 'stayhere-resorts' ),
                    'singular_name' => __( 'Room Blackout', 'stayhere-resorts' ),
                ),
                'public'       => false,
                'show_ui'      => false,
                'supports'     => array( 'title' ),
            )
        );
    }

    /**
     * Register meta fields for structured data.
     */
    public function register_meta() {
        register_post_meta(
            'stayhere_resort',
            '_resort_owner',
            array(
                'type'         => 'integer',
                'single'       => true,
                'show_in_rest' => true,
                'auth_callback' => function() {
                    return current_user_can( 'manage_options' ) || current_user_can( 'manage_resort_dashboard' );
                },
            )
        );

        register_post_meta(
            'stayhere_resort',
            '_resort_location',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
                'sanitize_callback' => 'sanitize_text_field',
            )
        );

        register_post_meta(
            'stayhere_resort',
            '_resort_amenities',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
                'sanitize_callback' => 'sanitize_textarea_field',
            )
        );

        register_post_meta(
            'stayhere_resort',
            '_resort_hero',
            array(
                'type'              => 'string',
                'single'            => true,
                'show_in_rest'      => true,
                'sanitize_callback' => 'esc_url_raw',
            )
        );

        register_post_meta(
            'stayhere_resort',
            '_resort_gallery',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_room',
            '_room_resort_id',
            array(
                'type'         => 'integer',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_room',
            '_room_price',
            array(
                'type'         => 'number',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_room',
            '_room_capacity',
            array(
                'type'         => 'integer',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_room',
            '_room_images',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_room',
            '_room_amenities',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_room',
            '_room_gallery_ids',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_room_id',
            array(
                'type'         => 'integer',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_start_date',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_end_date',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_total',
            array(
                'type'         => 'number',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_customer',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_guests',
            array(
                'type'         => 'integer',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_status',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_payment_status',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_channel',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_manual_payments',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_booking',
            '_booking_internal_note',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_blockout',
            '_block_room_id',
            array(
                'type'         => 'integer',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_blockout',
            '_block_resort_id',
            array(
                'type'         => 'integer',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_blockout',
            '_block_start',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_blockout',
            '_block_end',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );

        register_post_meta(
            'stayhere_blockout',
            '_block_reason',
            array(
                'type'         => 'string',
                'single'       => true,
                'show_in_rest' => true,
            )
        );
    }

    /**
     * Register dashboard and public scripts.
     */
    public function register_public_assets() {
        $handle_dashboard = 'stayhere-dashboard';
        $handle_checkout  = 'stayhere-stay-here';

        $base_url = plugins_url( '/', $this->plugin_file );

        wp_register_style(
            'stayhere-dashboard',
            $base_url . 'assets/css/dashboard.css',
            array(),
            '1.0.0'
        );

        wp_register_style(
            'stayhere-stay-here',
            $base_url . 'assets/css/stay-here.css',
            array(),
            '1.0.0'
        );

        wp_register_style(
            'fullcalendar',
            'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css',
            array(),
            '6.1.9'
        );

        wp_register_script(
            $handle_dashboard,
            $base_url . 'assets/js/dashboard.js',
            array( 'wp-element', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
            '1.0.0',
            true
        );

        wp_register_script(
            $handle_checkout,
            $base_url . 'assets/js/stay-here.js',
            array( 'wp-element', 'wp-api-fetch' ),
            '1.1.0',
            true
        );

        wp_register_script(
            'fullcalendar',
            'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js',
            array(),
            '6.1.9',
            true
        );

        wp_register_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
            array(),
            '4.4.0',
            true
        );
    }

    /**
     * Register admin assets (currently Chart.js reused).
     */
    public function register_admin_assets() {
        wp_register_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
            array(),
            '4.4.0',
            true
        );
    }

    /**
     * Render the dashboard shortcode.
     *
     * @return string
     */
    public function render_dashboard_shortcode() {
        if ( ! is_user_logged_in() ) {
            return '<div class="stayhere-dashboard-error">' . esc_html__( 'Please sign in to manage your resort.', 'stayhere-resorts' ) . '</div>';
        }

        $user_id = get_current_user_id();
        $enabled = get_user_meta( $user_id, 'resort_manager_enabled', true );

        if ( ! $enabled && ! current_user_can( 'manage_options' ) ) {
            return '<div class="stayhere-dashboard-error">' . esc_html__( 'You do not have access to the resort dashboard.', 'stayhere-resorts' ) . '</div>';
        }

        wp_enqueue_style( 'stayhere-dashboard' );
        wp_enqueue_style( 'fullcalendar' );
        wp_enqueue_script( 'chartjs' );
        wp_enqueue_script( 'fullcalendar' );
        wp_enqueue_script( 'stayhere-dashboard' );

        wp_localize_script(
            'stayhere-dashboard',
            'StayHereDashboard',
            array(
                'restUrl'     => esc_url_raw( rest_url( 'resort/v1' ) ),
                'nonce'       => wp_create_nonce( 'wp_rest' ),
                'strings'     => array(
                    'dashboardTitle' => __( 'StayHere Resort Dashboard', 'stayhere-resorts' ),
                    'noRooms'        => __( 'No rooms yet. Create your first room below.', 'stayhere-resorts' ),
                ),
            )
        );

        if ( wp_script_is( 'ch12-react-dashboard', 'registered' ) ) {
            wp_enqueue_style( 'ch12-react-dashboard' );
            wp_enqueue_script( 'ch12-react-dashboard' );

            $current_user = wp_get_current_user();

            $menu_items = array(
                array(
                    'id'          => 'overview',
                    'label'       => __( 'Overview', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-dashboard',
                    'description' => __( 'Monitor occupancy, booking trends, and revenue insights at a glance.', 'stayhere-resorts' ),
                    'active'      => true,
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'overview' ),
                    ),
                    'match'       => array( 'tab' => 'overview' ),
                ),
                array(
                    'id'          => 'resort',
                    'label'       => __( 'Resort Profile', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-admin-multisite',
                    'description' => __( 'Update resort storytelling, photography, and amenity highlights.', 'stayhere-resorts' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'resort' ),
                    ),
                    'match'       => array( 'tab' => 'resort' ),
                ),
                array(
                    'id'          => 'rooms',
                    'label'       => __( 'Rooms & Cabins', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-admin-home',
                    'description' => __( 'Manage room types, capacity, galleries, and nightly rates.', 'stayhere-resorts' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'rooms' ),
                    ),
                    'match'       => array( 'tab' => 'rooms' ),
                ),
                array(
                    'id'          => 'calendar',
                    'label'       => __( 'Booking Calendar', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-calendar-alt',
                    'description' => __( 'Review availability, drag to manage stays, and sync reservations.', 'stayhere-resorts' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'calendar' ),
                    ),
                    'match'       => array( 'tab' => 'calendar' ),
                ),
                array(
                    'id'          => 'blocks',
                    'label'       => __( 'Maintenance Blocks', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-lock',
                    'description' => __( 'Schedule maintenance windows and blackout dates for select rooms.', 'stayhere-resorts' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'blocks' ),
                    ),
                    'match'       => array( 'tab' => 'blocks' ),
                ),
                array(
                    'id'          => 'manual',
                    'label'       => __( 'Manual Reservations', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-edit-page',
                    'description' => __( 'Capture phone bookings, record payments, and note guest preferences.', 'stayhere-resorts' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'manual' ),
                    ),
                    'match'       => array( 'tab' => 'manual' ),
                ),
                array(
                    'id'          => 'payments',
                    'label'       => __( 'Payments', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-money-alt',
                    'description' => __( 'Record payouts, reconcile transactions, and manage settlement notes.', 'stayhere-resorts' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'payments' ),
                    ),
                    'match'       => array( 'tab' => 'payments' ),
                ),
                array(
                    'id'          => 'analytics',
                    'label'       => __( 'Analytics', 'stayhere-resorts' ),
                    'icon'        => 'dashicons-chart-line',
                    'description' => __( 'Analyse occupancy, revenue, and channel performance over time.', 'stayhere-resorts' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'stayhere:set-tab',
                        'detail' => array( 'tab' => 'analytics' ),
                    ),
                    'match'       => array( 'tab' => 'analytics' ),
                ),
            );

            $resort_dashboard_config = array(
                'slug'             => 'resorts',
                'rootSelector'     => '#resort-dashboard-shell',
                'contentSelector'  => '#resort-dashboard-app',
                'detachContent'    => true,
                'cleanContainer'   => true,
                'brand'            => array(
                    'logoText' => 'SR',
                    'title'    => __( 'StayHere Resorts', 'stayhere-resorts' ),
                    'tagline'  => __( 'Hospitality Bookings', 'stayhere-resorts' ),
                ),
                'description'      => __( 'Manage resort profiles, reservations, and performance analytics in one place.', 'stayhere-resorts' ),
                'navigationLabel'  => __( 'Resort Tools', 'stayhere-resorts' ),
                'user'             => array(
                    'name'   => $current_user ? $current_user->display_name : '',
                    'email'  => $current_user ? $current_user->user_email : '',
                    'avatar' => $current_user ? esc_url_raw( get_avatar_url( $current_user->ID, array( 'size' => 96 ) ) ) : '',
                ),
                'menuItems'        => $menu_items,
                'menuActiveEvent'  => 'stayhere:tab-changed',
                'theme'            => array(
                    'brandColor'     => '#10b981',
                    'brandAccent'    => '#34d399',
                    'brandSoftColor' => '#d1fae5',
                    'surfaceColor'   => '#f8fafc',
                    'panelColor'     => '#ffffff',
                    'mutedColor'     => '#475569',
                    'inkColor'       => '#0f172a',
                    'borderColor'    => 'rgba(15, 23, 42, 0.08)',
                ),
            );

            wp_add_inline_script(
                'ch12-react-dashboard',
                'window.ch12ReactDashboards = window.ch12ReactDashboards || []; window.ch12ReactDashboards.push(' . wp_json_encode( $resort_dashboard_config ) . ');',
                'before'
            );
        }

        ob_start();
        echo '<div id="resort-dashboard-shell" class="ch12-dashboard-legacy"><div id="resort-dashboard-app"></div></div>';
        return ob_get_clean();
    }

    /**
     * Render the Stay Here shortcode.
     *
     * @return string
     */
    public function render_stay_here_shortcode() {
        wp_enqueue_style( 'stayhere-stay-here' );
        wp_enqueue_script( 'stayhere-stay-here' );

        wp_localize_script(
            'stayhere-stay-here',
            'StayHereCheckout',
            array(
                'restUrl'   => esc_url_raw( rest_url( 'resort/v1/public' ) ),
                'nonce'     => wp_create_nonce( 'wp_rest' ),
                'strings'   => array(
                    'title'        => __( 'Stay Here in Shell Knob', 'stayhere-resorts' ),
                    'bookButton'   => __( 'Book Your Stay', 'stayhere-resorts' ),
                    'success'      => __( 'Your reservation has been saved! Check your inbox for next steps.', 'stayhere-resorts' ),
                    'error'        => __( 'We could not create the reservation. Please review the details and try again.', 'stayhere-resorts' ),
                ),
            )
        );

        ob_start();
        echo '<div id="stay-here-front"></div>';
        return ob_get_clean();
    }
}
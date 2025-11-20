<?php
/**
 * Plugin Name: Frontend Job Portal
 * Description: Provides a React powered frontend dashboard for managing job listings and applications without using wp-admin.
 * Version: 1.0.0
 * Author: OpenAI Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Frontend_Job_Portal {
    const ROLE = 'job_manager';
    const JOB_POST_TYPE = 'job_listing';
    const APPLICATION_POST_TYPE = 'job_application';
    const CATEGORY_TAXONOMY = 'job_category';
    const DEFAULT_FORM_ID = 'default_general';

    public function __construct() {
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        add_action( 'init', array( $this, 'register_post_types' ) );
        add_action( 'init', array( $this, 'register_taxonomies' ) );
        add_action( 'init', array( $this, 'register_role_capabilities' ) );
        add_action( 'init', array( $this, 'ensure_default_form' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_shortcode( 'job_portal_dashboard', array( $this, 'render_dashboard' ) );
        add_shortcode( 'dpro_jobs', array( $this, 'render_job_board' ) );

        require_once plugin_dir_path( __FILE__ ) . 'includes/class-job-portal-rest.php';
        new Job_Portal_REST_Controller(
            self::JOB_POST_TYPE,
            self::APPLICATION_POST_TYPE,
            self::CATEGORY_TAXONOMY,
            $this->get_default_form_id()
        );
    }

    public function activate() {
        $this->add_role();
        $this->register_post_types();
        $this->register_taxonomies();
        $this->ensure_default_form();
        flush_rewrite_rules();
    }

    public function deactivate() {
        remove_role( self::ROLE );
        flush_rewrite_rules();
    }

    private function add_role() {
        $caps = array(
            'read'                   => true,
            'edit_job_listings'      => true,
            'publish_job_listings'   => true,
            'edit_job_applications'  => true,
            'read_job_applications'  => true,
        );
        add_role( self::ROLE, __( 'Job Manager', 'job-portal' ), $caps );
    }

    public function register_role_capabilities() {
        $roles = array( 'administrator', self::ROLE );
        foreach ( $roles as $role_slug ) {
            $role = get_role( $role_slug );
            if ( ! $role ) {
                continue;
            }

            $role->add_cap( 'edit_' . self::JOB_POST_TYPE );
            $role->add_cap( 'read_' . self::JOB_POST_TYPE );
            $role->add_cap( 'delete_' . self::JOB_POST_TYPE );
            $role->add_cap( 'edit_' . self::JOB_POST_TYPE . 's' );
            $role->add_cap( 'edit_others_' . self::JOB_POST_TYPE . 's' );
            $role->add_cap( 'publish_' . self::JOB_POST_TYPE . 's' );
            $role->add_cap( 'read_private_' . self::JOB_POST_TYPE . 's' );

            $role->add_cap( 'read_' . self::APPLICATION_POST_TYPE );
            $role->add_cap( 'read_private_' . self::APPLICATION_POST_TYPE . 's' );
            $role->add_cap( 'edit_' . self::APPLICATION_POST_TYPE . 's' );
            $role->add_cap( 'edit_others_' . self::APPLICATION_POST_TYPE . 's' );
            $role->add_cap( 'delete_' . self::APPLICATION_POST_TYPE . 's' );
        }
    }

    public function register_post_types() {
        $job_labels = array(
            'name'               => __( 'Job Listings', 'job-portal' ),
            'singular_name'      => __( 'Job Listing', 'job-portal' ),
            'add_new'            => __( 'Add New', 'job-portal' ),
            'add_new_item'       => __( 'Add New Job', 'job-portal' ),
            'edit_item'          => __( 'Edit Job', 'job-portal' ),
            'new_item'           => __( 'New Job', 'job-portal' ),
            'all_items'          => __( 'All Jobs', 'job-portal' ),
            'view_item'          => __( 'View Job', 'job-portal' ),
            'search_items'       => __( 'Search Jobs', 'job-portal' ),
            'not_found'          => __( 'No jobs found', 'job-portal' ),
            'not_found_in_trash' => __( 'No jobs found in Trash', 'job-portal' ),
        );

        $job_args = array(
            'labels'             => $job_labels,
            'public'             => true,
            'has_archive'        => true,
            'show_in_rest'       => true,
            'supports'           => array( 'title', 'editor', 'excerpt', 'author' ),
            'capability_type'    => array( self::JOB_POST_TYPE, self::JOB_POST_TYPE . 's' ),
            'map_meta_cap'       => true,
        );

        register_post_type( self::JOB_POST_TYPE, $job_args );

        $application_labels = array(
            'name'               => __( 'Job Applications', 'job-portal' ),
            'singular_name'      => __( 'Job Application', 'job-portal' ),
        );

        $application_args = array(
            'labels'             => $application_labels,
            'public'             => false,
            'show_ui'            => false,
            'show_in_menu'       => false,
            'supports'           => array( 'title', 'editor', 'author' ),
            'capability_type'    => array( self::APPLICATION_POST_TYPE, self::APPLICATION_POST_TYPE . 's' ),
            'map_meta_cap'       => true,
        );

        register_post_type( self::APPLICATION_POST_TYPE, $application_args );
    }

    public function register_taxonomies() {
        $labels = array(
            'name'          => __( 'Job Categories', 'job-portal' ),
            'singular_name' => __( 'Job Category', 'job-portal' ),
            'search_items'  => __( 'Search Job Categories', 'job-portal' ),
            'all_items'     => __( 'All Job Categories', 'job-portal' ),
            'edit_item'     => __( 'Edit Job Category', 'job-portal' ),
            'update_item'   => __( 'Update Job Category', 'job-portal' ),
            'add_new_item'  => __( 'Add New Job Category', 'job-portal' ),
            'new_item_name' => __( 'New Job Category', 'job-portal' ),
            'menu_name'     => __( 'Job Categories', 'job-portal' ),
        );

        $args = array(
            'labels'            => $labels,
            'public'            => true,
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            'rewrite'           => array( 'slug' => 'job-category' ),
        );

        register_taxonomy( self::CATEGORY_TAXONOMY, array( self::JOB_POST_TYPE ), $args );
    }

    public function ensure_default_form() {
        $forms = get_option( 'job_portal_forms', array() );

        if ( ! isset( $forms[ self::DEFAULT_FORM_ID ] ) ) {
            $forms[ self::DEFAULT_FORM_ID ] = array(
                'id'     => self::DEFAULT_FORM_ID,
                'name'   => __( 'General Application', 'job-portal' ),
                'fields' => array(
                    array(
                        'label'    => __( 'Full Name', 'job-portal' ),
                        'type'     => 'text',
                        'required' => true,
                        'options'  => array(),
                    ),
                    array(
                        'label'    => __( 'Email Address', 'job-portal' ),
                        'type'     => 'email',
                        'required' => true,
                        'options'  => array(),
                    ),
                    array(
                        'label'    => __( 'Phone Number', 'job-portal' ),
                        'type'     => 'text',
                        'required' => false,
                        'options'  => array(),
                    ),
                    array(
                        'label'    => __( 'Cover Letter', 'job-portal' ),
                        'type'     => 'textarea',
                        'required' => false,
                        'options'  => array(),
                    ),
                ),
            );

            update_option( 'job_portal_forms', $forms );
        }
    }

    public function get_default_form_id() {
        $forms = get_option( 'job_portal_forms', array() );
        if ( isset( $forms[ self::DEFAULT_FORM_ID ] ) ) {
            return self::DEFAULT_FORM_ID;
        }

        $this->ensure_default_form();

        return self::DEFAULT_FORM_ID;
    }

    public function enqueue_assets() {
        if ( ! is_singular() && ! is_front_page() && ! is_page() ) {
            return;
        }

        $styles = array(
            'job-portal-dashboard' => 'assets/css/dashboard.css',
            'job-portal-board'     => 'assets/css/job-board.css',
        );

        foreach ( $styles as $handle => $relative_path ) {
            $path = plugin_dir_path( __FILE__ ) . $relative_path;
            wp_register_style(
                $handle,
                plugins_url( $relative_path, __FILE__ ),
                array(),
                file_exists( $path ) ? filemtime( $path ) : null
            );
        }

        $scripts = array(
            'job-portal-dashboard' => array(
                'path'       => 'assets/js/dashboard.js',
                'deps'       => array( 'wp-element', 'wp-components', 'wp-i18n' ),
            ),
            'job-portal-board'     => array(
                'path'       => 'assets/js/job-board.js',
                'deps'       => array( 'wp-element', 'wp-i18n' ),
            ),
        );

        wp_register_script(
            'job-portal-chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
            array(),
            '4.4.0',
            true
        );

        foreach ( $scripts as $handle => $data ) {
            $path = plugin_dir_path( __FILE__ ) . $data['path'];
            wp_register_script(
                $handle,
                plugins_url( $data['path'], __FILE__ ),
                array_merge( $data['deps'], 'job-portal-dashboard' === $handle ? array( 'job-portal-chartjs' ) : array() ),
                file_exists( $path ) ? filemtime( $path ) : null,
                true
            );
        }

        $current_user = wp_get_current_user();
        $forms        = get_option( 'job_portal_forms', array() );
        $categories   = get_terms(
            array(
                'taxonomy'   => self::CATEGORY_TAXONOMY,
                'hide_empty' => false,
            )
        );

        $categories_data = array();
        if ( ! is_wp_error( $categories ) ) {
            foreach ( $categories as $category ) {
                $categories_data[] = array(
                    'id'   => $category->term_id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                );
            }
        }

        wp_localize_script(
            'job-portal-dashboard',
            'JobPortalData',
            array(
                'restUrl'        => trailingslashit( esc_url_raw( rest_url( 'job-portal/v1' ) ) ),
                'nonce'          => wp_create_nonce( 'wp_rest' ),
                'currentUser'    => array(
                    'id'        => get_current_user_id(),
                    'name'      => $current_user ? $current_user->display_name : '',
                    'canManage' => current_user_can( 'publish_' . self::JOB_POST_TYPE . 's' ),
                ),
                'fieldTypes'     => array( 'text', 'textarea', 'email', 'number', 'select' ),
                'forms'          => array_values( $forms ),
                'categories'     => $categories_data,
                'defaultFormId'  => $this->get_default_form_id(),
                'analytics'      => array(
                    'events' => array( 'impression', 'detail', 'apply' ),
                ),
            )
        );

        wp_localize_script(
            'job-portal-board',
            'JobPortalBoardData',
            array(
                'restUrl'     => trailingslashit( esc_url_raw( rest_url( 'job-portal/v1' ) ) ),
                'nonce'       => wp_create_nonce( 'wp_rest' ),
                'perPage'     => 10,
                'forms'       => array_values( $forms ),
                'categories'  => $categories_data,
                'defaultFormId' => $this->get_default_form_id(),
                'currentUser' => array(
                    'id'         => get_current_user_id(),
                    'name'       => $current_user ? $current_user->display_name : '',
                    'isLoggedIn' => is_user_logged_in(),
                ),
            )
        );
    }

    public function render_dashboard() {
        if ( ! is_user_logged_in() ) {
            return '<p>' . esc_html__( 'Please log in to access the job dashboard.', 'job-portal' ) . '</p>';
        }

        wp_enqueue_style( 'job-portal-dashboard' );
        wp_enqueue_script( 'job-portal-dashboard' );

        if ( wp_script_is( 'ch12-react-dashboard', 'registered' ) ) {
            wp_enqueue_style( 'ch12-react-dashboard' );
            wp_enqueue_script( 'ch12-react-dashboard' );

            $current_user = wp_get_current_user();
            $can_manage   = current_user_can( 'publish_' . self::JOB_POST_TYPE . 's' );

            $menu_items = array(
                array(
                    'id'          => 'jobs',
                    'label'       => esc_html__( 'Job Listings', 'job-portal' ),
                    'icon'        => 'dashicons-portfolio',
                    'description' => esc_html__( 'Browse openings, update details, and highlight opportunities for members.', 'job-portal' ),
                    'active'      => true,
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'job-portal:set-tab',
                        'detail' => array( 'tab' => 'jobs' ),
                    ),
                    'match'       => array( 'tab' => 'jobs' ),
                ),
            );

            if ( $can_manage ) {
                $menu_items[] = array(
                    'id'          => 'applications',
                    'label'       => esc_html__( 'Applications', 'job-portal' ),
                    'icon'        => 'dashicons-groups',
                    'description' => esc_html__( 'Track applicant pipelines and respond to new submissions quickly.', 'job-portal' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'job-portal:set-tab',
                        'detail' => array( 'tab' => 'applications' ),
                    ),
                    'match'       => array( 'tab' => 'applications' ),
                );

                $menu_items[] = array(
                    'id'          => 'analytics',
                    'label'       => esc_html__( 'Analytics', 'job-portal' ),
                    'icon'        => 'dashicons-chart-line',
                    'description' => esc_html__( 'Review impressions, detail views, and applicant conversions across roles.', 'job-portal' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'job-portal:set-tab',
                        'detail' => array( 'tab' => 'analytics' ),
                    ),
                    'match'       => array( 'tab' => 'analytics' ),
                );

                $menu_items[] = array(
                    'id'          => 'forms',
                    'label'       => esc_html__( 'Forms', 'job-portal' ),
                    'icon'        => 'dashicons-feedback',
                    'description' => esc_html__( 'Create and customise application forms to collect the right details.', 'job-portal' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'job-portal:set-tab',
                        'detail' => array( 'tab' => 'forms' ),
                    ),
                    'match'       => array( 'tab' => 'forms' ),
                );
            }

            $job_dashboard_config = array(
                'slug'             => 'jobs',
                'rootSelector'     => '#job-portal-dashboard-shell',
                'contentSelector'  => '#job-portal-root',
                'detachContent'    => true,
                'cleanContainer'   => true,
                'brand'            => array(
                    'logoText' => 'JP',
                    'title'    => esc_html__( 'Job Manager', 'job-portal' ),
                    'tagline'  => esc_html__( 'Hiring & Talent', 'job-portal' ),
                ),
                'description'      => esc_html__( 'Post opportunities, review applicants, and analyse hiring performance.', 'job-portal' ),
                'navigationLabel'  => esc_html__( 'Job Tools', 'job-portal' ),
                'user'             => array(
                    'name'   => $current_user ? $current_user->display_name : '',
                    'email'  => $current_user ? $current_user->user_email : '',
                    'avatar' => $current_user ? esc_url_raw( get_avatar_url( $current_user->ID, array( 'size' => 96 ) ) ) : '',
                ),
                'menuItems'        => $menu_items,
                'menuActiveEvent'  => 'job-portal:tab-changed',
                'theme'            => array(
                    'brandColor'     => '#f97316',
                    'brandAccent'    => '#fb923c',
                    'brandSoftColor' => '#ffe7d6',
                    'surfaceColor'   => '#f8fafc',
                    'panelColor'     => '#ffffff',
                    'mutedColor'     => '#475569',
                    'inkColor'       => '#0f172a',
                    'borderColor'    => 'rgba(15, 23, 42, 0.08)',
                ),
            );

            wp_add_inline_script(
                'ch12-react-dashboard',
                'window.ch12ReactDashboards = window.ch12ReactDashboards || []; window.ch12ReactDashboards.push(' . wp_json_encode( $job_dashboard_config ) . ');',
                'before'
            );
        }

        ob_start();
        ?>
        <div id="job-portal-dashboard-shell" class="ch12-dashboard-legacy">
            <div class="job-portal-dashboard" id="job-portal-root"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_job_board() {
        wp_enqueue_style( 'job-portal-board' );
        wp_enqueue_script( 'job-portal-board' );

        ob_start();
        ?>
        <div class="dpro-job-board" id="dpro-job-board-root"></div>
        <?php
        return ob_get_clean();
    }
}

new Frontend_Job_Portal();
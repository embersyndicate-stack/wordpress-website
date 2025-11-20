<?php
/**
 * REST API endpoints for managing short links.
 *
 * @package ChamberLink
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ChamberLink_REST {

    /**
     * Register REST routes.
     */
    public static function register_routes() {
        register_rest_route(
            'chamberlink/v1',
            '/links',
            [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => [ __CLASS__, 'get_links' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                ],
                [
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => [ __CLASS__, 'create_link' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                    'args'                => self::get_endpoint_args_for_create(),
                ],
            ]
        );

        register_rest_route(
            'chamberlink/v1',
            '/links/(?P<id>\d+)',
            [
                [
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => [ __CLASS__, 'update_link' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                    'args'                => self::get_endpoint_args_for_update(),
                ],
                [
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => [ __CLASS__, 'delete_link' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                ],
            ]
        );

        register_rest_route(
            'chamberlink/v1',
            '/links/(?P<id>\d+)/analytics',
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ __CLASS__, 'get_analytics' ],
                'permission_callback' => [ __CLASS__, 'permissions_check' ],
            ]
        );

        register_rest_route(
            'chamberlink/v1',
            '/usage',
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ __CLASS__, 'get_usage' ],
                'permission_callback' => [ __CLASS__, 'permissions_check' ],
            ]
        );

        register_rest_route(
            'chamberlink/v1',
            '/qr',
            [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => [ __CLASS__, 'get_qr_codes' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                ],
                [
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => [ __CLASS__, 'create_qr_code' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                    'args'                => [
                        'url'     => [
                            'type'     => 'string',
                            'required' => true,
                        ],
                        'link_id' => [
                            'type'     => 'integer',
                            'required' => false,
                        ],
                    ],
                ],
            ]
        );

        register_rest_route(
            'chamberlink/v1',
            '/pages',
            [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => [ __CLASS__, 'get_pages' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                ],
                [
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => [ __CLASS__, 'create_page' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                    'args'                => self::get_page_args_for_create(),
                ],
            ]
        );

        register_rest_route(
            'chamberlink/v1',
            '/pages/(?P<id>\d+)',
            [
                [
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => [ __CLASS__, 'update_page' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                    'args'                => self::get_page_args_for_update(),
                ],
                [
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => [ __CLASS__, 'delete_page' ],
                    'permission_callback' => [ __CLASS__, 'permissions_check' ],
                ],
            ]
        );

        register_rest_route(
            'chamberlink/v1',
            '/admin/links',
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [ __CLASS__, 'get_all_links' ],
                'permission_callback' => function () {
                    return current_user_can( 'manage_options' );
                },
            ]
        );
    }

    /**
     * Basic permission check.
     *
     * @return bool
     */
    public static function permissions_check() {
        return is_user_logged_in();
    }

    /**
     * Retrieve landing pages for the current user.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response
     */
    public static function get_pages( WP_REST_Request $request ) {
        $user_id = get_current_user_id();

        $pages = ChamberLink_Landing::get_pages_for_user( $user_id );

        return rest_ensure_response( $pages );
    }

    /**
     * Create a landing page for the current user.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function create_page( WP_REST_Request $request ) {
        $user_id = get_current_user_id();

        $payload = self::prepare_page_payload( $request );

        if ( is_wp_error( $payload ) ) {
            return $payload;
        }

        $page = ChamberLink_Landing::save_page( $user_id, $payload );

        if ( is_wp_error( $page ) ) {
            return $page;
        }

        $synced = ChamberLink_Landing::sync_short_link(
            $page,
            $user_id,
            [
                'slug'   => $request->get_param( 'short_slug' ),
                'domain' => $request->get_param( 'short_domain' ),
            ]
        );

        if ( is_wp_error( $synced ) ) {
            return $synced;
        }

        return rest_ensure_response( $synced );
    }

    /**
     * Update a landing page.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function update_page( WP_REST_Request $request ) {
        $page_id = (int) $request['id'];
        $row     = ChamberLink_Landing::get_page_row( $page_id );

        if ( ! $row ) {
            return new WP_Error( 'chamberlink_not_found', __( 'Landing page not found.', 'chamberlink' ), [ 'status' => 404 ] );
        }

        $user_id = get_current_user_id();

        if ( (int) $row->user_id !== $user_id && ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'chamberlink_forbidden', __( 'You do not have permission to edit this landing page.', 'chamberlink' ), [ 'status' => 403 ] );
        }

        $payload = self::prepare_page_payload( $request, $row );

        if ( is_wp_error( $payload ) ) {
            return $payload;
        }

        $page = ChamberLink_Landing::save_page( (int) $row->user_id, $payload, $page_id );

        if ( is_wp_error( $page ) ) {
            return $page;
        }

        $synced = ChamberLink_Landing::sync_short_link(
            $page,
            (int) $row->user_id,
            [
                'slug'   => $request->get_param( 'short_slug' ),
                'domain' => $request->get_param( 'short_domain' ),
            ]
        );

        if ( is_wp_error( $synced ) ) {
            return $synced;
        }

        return rest_ensure_response( $synced );
    }

    /**
     * Delete a landing page.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function delete_page( WP_REST_Request $request ) {
        $page_id = (int) $request['id'];
        $row     = ChamberLink_Landing::get_page_row( $page_id );

        if ( ! $row ) {
            return new WP_Error( 'chamberlink_not_found', __( 'Landing page not found.', 'chamberlink' ), [ 'status' => 404 ] );
        }

        $user_id = get_current_user_id();

        if ( (int) $row->user_id !== $user_id && ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'chamberlink_forbidden', __( 'You do not have permission to delete this landing page.', 'chamberlink' ), [ 'status' => 403 ] );
        }

        ChamberLink_Landing::delete_page( $page_id );

        return rest_ensure_response( [ 'deleted' => true ] );
    }

    /**
     * Get usage information for the current user.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response
     */
    public static function get_usage( WP_REST_Request $request ) {
        global $wpdb;

        $user_id        = get_current_user_id();
        $links_table    = $wpdb->prefix . 'chamberlink_links';
        $pages_table    = $wpdb->prefix . 'chamberlink_pages';
        $qr_codes_table = $wpdb->prefix . 'chamberlink_qr_codes';

        $links_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $links_table WHERE user_id = %d", $user_id ) );
        $pages_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $pages_table WHERE user_id = %d", $user_id ) );
        $qr_count    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $qr_codes_table WHERE user_id = %d", $user_id ) );

        $settings = ChamberLink_Admin::get_settings();

        $limits = [
            'links'         => isset( $settings['link_limit'] ) ? (int) $settings['link_limit'] : 0,
            'landing_pages' => isset( $settings['landing_limit'] ) ? (int) $settings['landing_limit'] : 0,
            'qr_codes'      => isset( $settings['qr_limit'] ) ? (int) $settings['qr_limit'] : 0,
        ];

        return rest_ensure_response(
            [
                'links'         => $links_count,
                'landing_pages' => $pages_count,
                'qr_codes'      => $qr_count,
                'limits'        => $limits,
            ]
        );
    }

    /**
     * Retrieve saved QR codes for the current user.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response
     */
    public static function get_qr_codes( WP_REST_Request $request ) {
        global $wpdb;

        $user_id        = get_current_user_id();
        $qr_codes_table = $wpdb->prefix . 'chamberlink_qr_codes';
        $links_table    = $wpdb->prefix . 'chamberlink_links';

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT q.*, l.slug AS link_slug, l.title AS link_title, l.domain AS link_domain FROM $qr_codes_table q LEFT JOIN $links_table l ON l.id = q.link_id WHERE q.user_id = %d ORDER BY q.created_at DESC",
                $user_id
            )
        );

        $codes = [];

        if ( $rows ) {
            foreach ( $rows as $row ) {
                $codes[] = self::format_qr_code_response( $row );
            }
        }

        return rest_ensure_response( $codes );
    }

    /**
     * Create a QR code record for the current user.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function create_qr_code( WP_REST_Request $request ) {
        global $wpdb;

        $user_id = get_current_user_id();
        $url     = $request->get_param( 'url' );

        if ( empty( $url ) || ! wp_http_validate_url( $url ) ) {
            return new WP_Error( 'chamberlink_invalid_url', __( 'Please provide a valid URL.', 'chamberlink' ), [ 'status' => 400 ] );
        }

        $url = esc_url_raw( $url );

        $link_id = $request->get_param( 'link_id' );
        $link_id = $link_id ? (int) $link_id : null;

        if ( $link_id ) {
            $link = self::get_user_link( $link_id, $user_id );

            if ( ! $link ) {
                return new WP_Error( 'chamberlink_invalid_link', __( 'You do not have permission to use this short link.', 'chamberlink' ), [ 'status' => 403 ] );
            }

            $url = ChamberLink_Plugin::build_short_url( $link->slug, $link->domain );
        }

        $settings = ChamberLink_Admin::get_settings();
        $qr_limit = isset( $settings['qr_limit'] ) ? (int) $settings['qr_limit'] : 0;
        $qr_count = self::get_qr_code_count( $user_id );

        if ( $qr_limit && $qr_count >= $qr_limit ) {
            return new WP_Error( 'chamberlink_qr_limit', __( 'You have reached your QR code limit.', 'chamberlink' ), [ 'status' => 429 ] );
        }

        $qr_codes_table = $wpdb->prefix . 'chamberlink_qr_codes';

        $columns = [
            'user_id'    => $user_id,
            'link_id'    => $link_id,
            'url'        => $url,
            'created_at' => current_time( 'mysql', true ),
        ];

        $formats = [ '%d', '%d', '%s', '%s' ];

        if ( ! $link_id ) {
            unset( $columns['link_id'] );
            $formats = [ '%d', '%s', '%s' ];
        }

        $inserted = $wpdb->insert( $qr_codes_table, $columns, $formats );

        if ( false === $inserted ) {
            return new WP_Error( 'chamberlink_qr_error', __( 'Unable to save the QR code.', 'chamberlink' ), [ 'status' => 500 ] );
        }

        $id = (int) $wpdb->insert_id;

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT q.*, l.slug AS link_slug, l.title AS link_title, l.domain AS link_domain FROM $qr_codes_table q LEFT JOIN {$wpdb->prefix}chamberlink_links l ON l.id = q.link_id WHERE q.id = %d",
                $id
            )
        );

        return rest_ensure_response( self::format_qr_code_response( $row ) );
    }

    /**
     * Define schema for landing page creation.
     *
     * @return array
     */
    private static function get_page_args_for_create() {
        return [
            'title'       => [
                'type'     => 'string',
                'required' => true,
            ],
            'slug'        => [
                'type'     => 'string',
                'required' => true,
            ],
            'design'      => [
                'type'     => 'object',
                'required' => true,
            ],
            'short_slug'  => [
                'type'     => 'string',
                'required' => false,
            ],
            'short_domain'=> [
                'type'     => 'string',
                'required' => false,
            ],
        ];
    }

    /**
     * Define schema for landing page update.
     *
     * @return array
     */
    private static function get_page_args_for_update() {
        return [
            'title'       => [
                'type'     => 'string',
                'required' => false,
            ],
            'slug'        => [
                'type'     => 'string',
                'required' => false,
            ],
            'design'      => [
                'type'     => 'object',
                'required' => false,
            ],
            'short_slug'  => [
                'type'     => 'string',
                'required' => false,
            ],
            'short_domain'=> [
                'type'     => 'string',
                'required' => false,
            ],
        ];
    }

    /**
     * Prepare landing page payload.
     *
     * @param WP_REST_Request   $request Request instance.
     * @param object|null       $existing Existing row for updates.
     *
     * @return array|WP_Error
     */
    private static function prepare_page_payload( WP_REST_Request $request, $existing = null ) {
        $title = $request->get_param( 'title' );
        $slug  = $request->get_param( 'slug' );
        $design = $request->get_param( 'design' );

        if ( null === $title && $existing ) {
            $title = $existing->title;
        }

        if ( null === $slug && $existing ) {
            $slug = $existing->slug;
        }

        if ( null === $design && $existing ) {
            $design = json_decode( $existing->design, true );
        }

        if ( null === $title || '' === trim( $title ) ) {
            return new WP_Error( 'chamberlink_missing_title', __( 'A landing page title is required.', 'chamberlink' ), [ 'status' => 400 ] );
        }

        if ( null === $slug || '' === trim( $slug ) ) {
            return new WP_Error( 'chamberlink_invalid_slug', __( 'A landing page slug is required.', 'chamberlink' ), [ 'status' => 400 ] );
        }

        if ( null === $design ) {
            $design = [];
        }

        if ( ! is_array( $design ) ) {
            return new WP_Error( 'chamberlink_invalid_design', __( 'Landing page design should be an object.', 'chamberlink' ), [ 'status' => 400 ] );
        }

        return [
            'title'  => $title,
            'slug'   => $slug,
            'design' => $design,
        ];
    }

    /**
     * Get argument schema for link creation.
     *
     * @return array
     */
    private static function get_endpoint_args_for_create() {
        return [
            'title'      => [
                'type'     => 'string',
                'required' => false,
            ],
            'target_url' => [
                'type'     => 'string',
                'required' => true,
            ],
            'slug'       => [
                'type'     => 'string',
                'required' => false,
            ],
            'domain'     => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_source' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_medium' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_campaign' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_term' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_content' => [
                'type'     => 'string',
                'required' => false,
            ],
            'notes'      => [
                'type'     => 'string',
                'required' => false,
            ],
            'expires_at' => [
                'type'     => 'string',
                'required' => false,
            ],
            'variants'   => [
                'type'     => 'array',
                'required' => false,
                'items'    => [
                    'type'       => 'object',
                    'properties' => [
                        'url'    => [ 'type' => 'string' ],
                        'label'  => [ 'type' => 'string' ],
                        'weight' => [ 'type' => 'number' ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Get argument schema for link updates.
     *
     * @return array
     */
    private static function get_endpoint_args_for_update() {
        return [
            'title'      => [
                'type'     => 'string',
                'required' => false,
            ],
            'target_url' => [
                'type'     => 'string',
                'required' => false,
            ],
            'slug'       => [
                'type'     => 'string',
                'required' => false,
            ],
            'domain'     => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_source' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_medium' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_campaign' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_term' => [
                'type'     => 'string',
                'required' => false,
            ],
            'utm_content' => [
                'type'     => 'string',
                'required' => false,
            ],
            'notes'      => [
                'type'     => 'string',
                'required' => false,
            ],
            'expires_at' => [
                'type'     => 'string',
                'required' => false,
            ],
            'variants'   => [
                'type'     => 'array',
                'required' => false,
                'items'    => [
                    'type'       => 'object',
                    'properties' => [
                        'url'    => [ 'type' => 'string' ],
                        'label'  => [ 'type' => 'string' ],
                        'weight' => [ 'type' => 'number' ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Retrieve a list of links for the current user.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response
     */
    public static function get_links( WP_REST_Request $request ) {
        global $wpdb;

        $user_id = get_current_user_id();
        $links_table  = $wpdb->prefix . 'chamberlink_links';
        $clicks_table = $wpdb->prefix . 'chamberlink_clicks';
        $pages_table  = $wpdb->prefix . 'chamberlink_pages';

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT l.*, p.id AS landing_page_id, (SELECT COUNT(*) FROM $clicks_table c WHERE c.link_id = l.id) as click_count FROM $links_table l LEFT JOIN $pages_table p ON p.short_link_id = l.id WHERE l.user_id = %d ORDER BY l.created_at DESC",
                $user_id
            )
        );

        $links = [];

        foreach ( $rows as $row ) {
            $links[] = self::format_link_response( $row, isset( $row->click_count ) ? (int) $row->click_count : null );
        }

        return rest_ensure_response( $links );
    }

    /**
     * Retrieve all links for administrators.
     *
     * @return WP_REST_Response
     */
    public static function get_all_links( WP_REST_Request $request ) {
        global $wpdb;

        $links_table  = $wpdb->prefix . 'chamberlink_links';
        $clicks_table = $wpdb->prefix . 'chamberlink_clicks';
        $pages_table  = $wpdb->prefix . 'chamberlink_pages';
        $users_table  = $wpdb->users;

        $rows = $wpdb->get_results(
            "SELECT l.*, u.display_name AS owner_name, u.user_email AS owner_email, p.id AS landing_page_id, (SELECT COUNT(*) FROM $clicks_table c WHERE c.link_id = l.id) AS click_count FROM $links_table l LEFT JOIN $users_table u ON l.user_id = u.ID LEFT JOIN $pages_table p ON p.short_link_id = l.id ORDER BY l.created_at DESC"
        );

        $links = [];

        foreach ( $rows as $row ) {
            $links[] = self::format_link_response( $row, isset( $row->click_count ) ? (int) $row->click_count : null );
        }

        return rest_ensure_response( $links );
    }

    /**
     * Create a short link for the current user.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function create_link( WP_REST_Request $request ) {
        global $wpdb;

        $user_id = get_current_user_id();
        $links_table = $wpdb->prefix . 'chamberlink_links';
        $settings    = ChamberLink_Admin::get_settings();

        $target_url = esc_url_raw( $request->get_param( 'target_url' ) );

        if ( empty( $target_url ) ) {
            return new WP_Error( 'chamberlink_invalid_url', __( 'A valid target URL is required.', 'chamberlink' ), [ 'status' => 400 ] );
        }

        $title  = sanitize_text_field( $request->get_param( 'title' ) );
        $domain = self::normalize_domain( $request->get_param( 'domain' ), $settings['domains'] );

        $utm_params = self::prepare_utm_params( $request );
        $notes      = self::prepare_notes( $request );
        $expires_at = self::prepare_expires_at( $request->get_param( 'expires_at' ) );
        $variants   = self::prepare_variants( $request );

        $slug = self::prepare_slug( $request->get_param( 'slug' ) );

        if ( empty( $slug ) && ! empty( $settings['auto_slug'] ) ) {
            $slug = self::generate_unique_slug();
        }

        if ( empty( $slug ) ) {
            return new WP_Error( 'chamberlink_missing_slug', __( 'A slug is required when automatic generation is disabled.', 'chamberlink' ), [ 'status' => 400 ] );
        }

        if ( self::slug_exists( $slug ) ) {
            return new WP_Error( 'chamberlink_duplicate_slug', __( 'This slug is already in use. Please choose another.', 'chamberlink' ), [ 'status' => 409 ] );
        }

        $now = current_time( 'mysql', true );

        $inserted = $wpdb->insert(
            $links_table,
            [
                'user_id'    => $user_id,
                'slug'       => $slug,
                'target_url' => $target_url,
                'title'      => $title,
                'domain'     => $domain,
                'utm_params' => $utm_params,
                'notes'      => $notes,
                'variant_urls' => $variants,
                'expires_at' => $expires_at,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [ '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
        );

        if ( false === $inserted ) {
            return new WP_Error( 'chamberlink_db_error', __( 'Unable to create the short link.', 'chamberlink' ), [ 'status' => 500 ] );
        }

        $id = $wpdb->insert_id;

        $link = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $links_table WHERE id = %d", $id ) );

        return rest_ensure_response( self::format_link_response( $link, 0 ) );
    }

    /**
     * Update a link.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function update_link( WP_REST_Request $request ) {
        global $wpdb;

        $user_id = get_current_user_id();
        $id      = (int) $request['id'];

        $link = self::get_user_link( $id, $user_id );

        if ( ! $link ) {
            return new WP_Error( 'chamberlink_not_found', __( 'Short link not found.', 'chamberlink' ), [ 'status' => 404 ] );
        }

        $settings = ChamberLink_Admin::get_settings();

        $fields = [];
        $formats = [];

        if ( null !== $request->get_param( 'title' ) ) {
            $fields['title'] = sanitize_text_field( $request->get_param( 'title' ) );
            $formats[]       = '%s';
        }

        if ( null !== $request->get_param( 'target_url' ) ) {
            $target_url = esc_url_raw( $request->get_param( 'target_url' ) );
            if ( empty( $target_url ) ) {
                return new WP_Error( 'chamberlink_invalid_url', __( 'A valid target URL is required.', 'chamberlink' ), [ 'status' => 400 ] );
            }
            $fields['target_url'] = $target_url;
            $formats[]            = '%s';
        }

        if ( null !== $request->get_param( 'domain' ) ) {
            $fields['domain'] = self::normalize_domain( $request->get_param( 'domain' ), $settings['domains'] );
            $formats[]        = '%s';
        }

        $utm_params = self::prepare_utm_params( $request );
        if ( null !== $utm_params ) {
            $fields['utm_params'] = $utm_params;
            $formats[]            = '%s';
        }

        $notes = self::prepare_notes( $request );
        if ( null !== $notes ) {
            $fields['notes'] = $notes;
            $formats[]       = '%s';
        }

        if ( null !== $request->get_param( 'expires_at' ) ) {
            $fields['expires_at'] = self::prepare_expires_at( $request->get_param( 'expires_at' ) );
            $formats[]            = '%s';
        }

        $variants = self::prepare_variants( $request );
        if ( null !== $variants ) {
            $fields['variant_urls'] = $variants;
            $formats[]              = '%s';
        }

        if ( null !== $request->get_param( 'slug' ) ) {
            $slug = self::prepare_slug( $request->get_param( 'slug' ) );

            if ( empty( $slug ) ) {
                return new WP_Error( 'chamberlink_invalid_slug', __( 'Please provide a valid slug.', 'chamberlink' ), [ 'status' => 400 ] );
            }

            if ( $slug !== $link->slug && self::slug_exists( $slug ) ) {
                return new WP_Error( 'chamberlink_duplicate_slug', __( 'This slug is already in use. Please choose another.', 'chamberlink' ), [ 'status' => 409 ] );
            }

            $fields['slug'] = $slug;
            $formats[]      = '%s';
        }

        if ( empty( $fields ) ) {
            return rest_ensure_response( self::format_link_response( $link ) );
        }

        $fields['updated_at'] = current_time( 'mysql', true );
        $formats[]            = '%s';

        $updated = $wpdb->update(
            $wpdb->prefix . 'chamberlink_links',
            $fields,
            [ 'id' => $id ],
            $formats,
            [ '%d' ]
        );

        if ( false === $updated ) {
            return new WP_Error( 'chamberlink_db_error', __( 'Unable to update the short link.', 'chamberlink' ), [ 'status' => 500 ] );
        }

        $updated_link = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}chamberlink_links WHERE id = %d", $id ) );

        $clicks = self::get_click_count( $id );

        return rest_ensure_response( self::format_link_response( $updated_link, $clicks ) );
    }

    /**
     * Delete a link.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function delete_link( WP_REST_Request $request ) {
        global $wpdb;

        $user_id = get_current_user_id();
        $id      = (int) $request['id'];

        $link = self::get_user_link( $id, $user_id );

        if ( ! $link ) {
            return new WP_Error( 'chamberlink_not_found', __( 'Short link not found.', 'chamberlink' ), [ 'status' => 404 ] );
        }

        $links_table  = $wpdb->prefix . 'chamberlink_links';
        $clicks_table = $wpdb->prefix . 'chamberlink_clicks';

        $wpdb->delete( $clicks_table, [ 'link_id' => $id ], [ '%d' ] );
        $wpdb->delete( $links_table, [ 'id' => $id ], [ '%d' ] );

        return rest_ensure_response( [ 'deleted' => true ] );
    }

    /**
     * Get analytics data for a link.
     *
     * @param WP_REST_Request $request Request instance.
     *
     * @return WP_REST_Response|WP_Error
     */
    public static function get_analytics( WP_REST_Request $request ) {
        global $wpdb;

        $user_id = get_current_user_id();
        $id      = (int) $request['id'];

        $link = self::get_user_link( $id, $user_id );

        if ( ! $link ) {
            return new WP_Error( 'chamberlink_not_found', __( 'Short link not found.', 'chamberlink' ), [ 'status' => 404 ] );
        }

        $clicks_table = $wpdb->prefix . 'chamberlink_clicks';

        $total_clicks = self::get_click_count( $id );

        $daily = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(clicked_at) as day, COUNT(*) as total FROM $clicks_table WHERE link_id = %d AND clicked_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC",
                $id
            )
        );

        $referers = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT CASE WHEN referer IS NULL OR referer = '' THEN %s ELSE referer END as referer, COUNT(*) as total FROM $clicks_table WHERE link_id = %d GROUP BY referer ORDER BY total DESC LIMIT 10",
                __( 'Direct', 'chamberlink' ),
                $id
            )
        );

        $countries = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT CASE WHEN country = '' THEN %s ELSE country END as country, COUNT(*) as total FROM $clicks_table WHERE link_id = %d GROUP BY country ORDER BY total DESC LIMIT 10",
                __( 'Unknown', 'chamberlink' ),
                $id
            )
        );

        $best_day = null;
        foreach ( $daily as $day_row ) {
            $total = (int) $day_row->total;
            if ( null === $best_day || $total > $best_day['total'] ) {
                $best_day = [
                    'day'   => $day_row->day,
                    'total' => $total,
                ];
            }
        }

        $recent_clicks = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT clicked_at, referer, country, variant FROM $clicks_table WHERE link_id = %d ORDER BY clicked_at DESC LIMIT 10",
                $id
            )
        );

        $variants_breakdown = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT CASE WHEN variant = '' THEN %s ELSE variant END as variant, COUNT(*) as total FROM $clicks_table WHERE link_id = %d GROUP BY variant ORDER BY total DESC",
                __( 'Primary', 'chamberlink' ),
                $id
            )
        );

        return rest_ensure_response(
            [
                'total_clicks' => $total_clicks,
                'daily'        => array_map(
                    function ( $row ) {
                        return [
                            'day'   => $row->day,
                            'total' => (int) $row->total,
                        ];
                    },
                    $daily
                ),
                'referers'     => array_map(
                    function ( $row ) {
                        return [
                            'referer' => $row->referer,
                            'total'   => (int) $row->total,
                        ];
                    },
                    $referers
                ),
                'countries'    => array_map(
                    function ( $row ) {
                        return [
                            'country' => $row->country,
                            'total'   => (int) $row->total,
                        ];
                    },
                    $countries
                ),
                'best_day'     => $best_day,
                'recent'       => array_map(
                    function ( $row ) {
                        return [
                            'clicked_at' => $row->clicked_at,
                            'referer'    => $row->referer,
                            'country'    => $row->country,
                            'variant'    => $row->variant,
                        ];
                    },
                    $recent_clicks
                ),
                'variants'     => array_map(
                    function ( $row ) {
                        return [
                            'label' => $row->variant,
                            'total' => (int) $row->total,
                        ];
                    },
                    $variants_breakdown
                ),
            ]
        );
    }

    /**
     * Format a link response.
     *
     * @param object $link   Database row.
     * @param int    $clicks Click count.
     *
     * @return array
     */
    private static function format_link_response( $link, $clicks = null ) {
        if ( null === $clicks ) {
            $clicks = self::get_click_count( $link->id );
        }

        $domain = $link->domain ? $link->domain : null;

        $owner_name  = isset( $link->owner_name ) ? $link->owner_name : null;
        $owner_email = isset( $link->owner_email ) ? $link->owner_email : null;

        if ( ( null === $owner_name || null === $owner_email ) && $link->user_id ) {
            $user = get_userdata( $link->user_id );
            if ( $user ) {
                if ( null === $owner_name ) {
                    $owner_name = $user->display_name;
                }
                if ( null === $owner_email ) {
                    $owner_email = $user->user_email;
                }
            }
        }

        $expires_gmt   = $link->expires_at ? $link->expires_at : null;
        $expires_local = $expires_gmt ? get_date_from_gmt( $expires_gmt, 'Y-m-d H:i:s' ) : null;
        $is_expired    = $expires_gmt ? ( time() > strtotime( $expires_gmt . ' UTC' ) ) : false;

        return [
            'id'           => (int) $link->id,
            'title'        => $link->title,
            'slug'         => $link->slug,
            'target_url'   => $link->target_url,
            'domain'       => $domain,
            'created_at'   => $link->created_at,
            'updated_at'   => $link->updated_at,
            'short_url'    => ChamberLink_Plugin::build_short_url( $link->slug, $domain ),
            'clicks'       => (int) $clicks,
            'utm_params'   => self::decode_utm_params( $link->utm_params ),
            'notes'        => $link->notes,
            'expires_at'   => $expires_local,
            'expires_at_gmt' => $expires_gmt,
            'is_expired'   => $is_expired,
            'variants'     => self::decode_variants( $link->variant_urls ),
            'landing_page_id' => isset( $link->landing_page_id ) && $link->landing_page_id ? (int) $link->landing_page_id : null,
            'owner'        => [
                'id'    => (int) $link->user_id,
                'name'  => $owner_name ? $owner_name : '',
                'email' => $owner_email ? $owner_email : '',
            ],
        ];
    }

    /**
     * Count QR codes created by a user.
     *
     * @param int $user_id User ID.
     *
     * @return int
     */
    private static function get_qr_code_count( $user_id ) {
        global $wpdb;

        $qr_codes_table = $wpdb->prefix . 'chamberlink_qr_codes';

        return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $qr_codes_table WHERE user_id = %d", $user_id ) );
    }

    /**
     * Format a QR code response for the API.
     *
     * @param object $row Database row.
     *
     * @return array
     */
    private static function format_qr_code_response( $row ) {
        if ( ! $row ) {
            return [];
        }

        $short_url = $row->url;

        if ( ! empty( $row->link_slug ) ) {
            $short_url = ChamberLink_Plugin::build_short_url( $row->link_slug, isset( $row->link_domain ) ? $row->link_domain : null );
        }

        return [
            'id'         => (int) $row->id,
            'link_id'    => $row->link_id ? (int) $row->link_id : null,
            'url'        => $row->url,
            'short_url'  => $short_url,
            'link_title' => isset( $row->link_title ) ? $row->link_title : null,
            'link_slug'  => isset( $row->link_slug ) ? $row->link_slug : null,
            'created_at' => $row->created_at,
        ];
    }

    /**
     * Prepare UTM parameters for storage.
     *
     * @param WP_REST_Request $request Request instance.
     * @param string          $existing Existing value from DB.
     *
     * @return string|null
     */
    private static function prepare_utm_params( WP_REST_Request $request ) {
        $keys = [
            'utm_source'   => 'utm_source',
            'utm_medium'   => 'utm_medium',
            'utm_campaign' => 'utm_campaign',
            'utm_term'     => 'utm_term',
            'utm_content'  => 'utm_content',
        ];

        $has_param = false;
        $params    = [];

        foreach ( $keys as $param => $label ) {
            $value = $request->get_param( $param );
            if ( null === $value ) {
                continue;
            }

            $has_param = true;
            $value     = sanitize_text_field( $value );
            if ( '' !== $value ) {
                $params[ $label ] = $value;
            }
        }

        if ( ! $has_param ) {
            return null;
        }

        if ( empty( $params ) ) {
            return '';
        }

        return wp_json_encode( $params );
    }

    /**
     * Prepare notes field.
     *
     * @param WP_REST_Request $request Request instance.
     * @param string          $existing Existing value.
     *
     * @return string|null
     */
    private static function prepare_notes( WP_REST_Request $request ) {
        $value = $request->get_param( 'notes' );

        if ( null === $value ) {
            return null;
        }

        $value = sanitize_textarea_field( $value );

        return $value;
    }

    /**
     * Prepare an expiration date from request input.
     *
     * @param string|null $value Input value.
     *
     * @return string|null
     */
    private static function prepare_expires_at( $value ) {
        if ( empty( $value ) ) {
            return null;
        }

        $timestamp = strtotime( $value );

        if ( false === $timestamp ) {
            return null;
        }

        return gmdate( 'Y-m-d H:i:s', $timestamp );
    }

    /**
     * Sanitize and encode variant definitions.
     *
     * @param WP_REST_Request $request Request instance.
     * @param string          $existing Existing JSON string.
     *
     * @return string|null
     */
    private static function prepare_variants( WP_REST_Request $request ) {
        $raw = $request->get_param( 'variants' );

        if ( null === $raw ) {
            return null;
        }

        if ( ! is_array( $raw ) ) {
            return wp_json_encode( [] );
        }

        $variants = [];
        foreach ( $raw as $variant ) {
            if ( empty( $variant['url'] ) ) {
                continue;
            }

            $url = esc_url_raw( $variant['url'] );
            if ( empty( $url ) ) {
                continue;
            }

            $weight = isset( $variant['weight'] ) ? floatval( $variant['weight'] ) : 1;
            if ( $weight <= 0 ) {
                $weight = 1;
            }

            $variants[] = [
                'url'    => $url,
                'label'  => isset( $variant['label'] ) ? sanitize_text_field( $variant['label'] ) : '',
                'weight' => $weight,
            ];
        }

        return wp_json_encode( $variants );
    }

    /**
     * Decode stored UTM parameters into an associative array.
     *
     * @param string $value JSON stored value.
     *
     * @return array
     */
    private static function decode_utm_params( $value ) {
        if ( empty( $value ) ) {
            return [];
        }

        $decoded = json_decode( $value, true );

        return is_array( $decoded ) ? $decoded : [];
    }

    /**
     * Decode stored variants JSON.
     *
     * @param string $value JSON stored value.
     *
     * @return array
     */
    private static function decode_variants( $value ) {
        if ( empty( $value ) ) {
            return [];
        }

        $decoded = json_decode( $value, true );
        if ( ! is_array( $decoded ) ) {
            return [];
        }

        return array_map(
            function ( $variant ) {
                return [
                    'url'    => isset( $variant['url'] ) ? $variant['url'] : '',
                    'label'  => isset( $variant['label'] ) ? $variant['label'] : '',
                    'weight' => isset( $variant['weight'] ) ? (float) $variant['weight'] : 1,
                ];
            },
            $decoded
        );
    }

    /**
     * Normalize domain to allowed list.
     *
     * @param string $domain        Domain from request.
     * @param array  $allowed_list  Allowed domains.
     *
     * @return string
     */
    public static function normalize_domain( $domain, $allowed_list ) {
        $allowed_list = array_map( 'untrailingslashit', (array) $allowed_list );

        if ( empty( $domain ) ) {
            return isset( $allowed_list[0] ) ? $allowed_list[0] : home_url();
        }

        $domain = untrailingslashit( esc_url_raw( $domain ) );

        if ( in_array( $domain, $allowed_list, true ) ) {
            return $domain;
        }

        return isset( $allowed_list[0] ) ? $allowed_list[0] : home_url();
    }

    /**
     * Prepare slug by sanitizing user input.
     *
     * @param string $slug Raw slug.
     *
     * @return string
     */
    private static function prepare_slug( $slug ) {
        if ( empty( $slug ) ) {
            return '';
        }

        $slug = strtolower( sanitize_title( $slug ) );

        return trim( $slug );
    }

    /**
     * Generate a random unique slug.
     *
     * @return string
     */
    public static function generate_unique_slug() {
        $slug = '';
        $tries = 0;
        do {
            $slug  = strtolower( wp_generate_password( 6, false, false ) );
            $tries++;
        } while ( self::slug_exists( $slug ) && $tries < 20 );

        if ( self::slug_exists( $slug ) ) {
            $slug = strtolower( wp_generate_password( 8, false, false ) . '-' . dechex( wp_rand( 0, 0xfff ) ) );
        }

        return $slug;
    }

    /**
     * Determine whether a slug exists.
     *
     * @param string $slug Slug.
     *
     * @return bool
     */
    public static function slug_exists( $slug ) {
        global $wpdb;

        $links_table = $wpdb->prefix . 'chamberlink_links';

        $count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $links_table WHERE slug = %s", $slug ) );

        return $count > 0;
    }

    /**
     * Get a link row for a user.
     *
     * @param int $id      Link ID.
     * @param int $user_id User ID.
     *
     * @return object|null
     */
    private static function get_user_link( $id, $user_id ) {
        global $wpdb;

        if ( current_user_can( 'manage_options' ) ) {
            return self::get_link( $id );
        }

        $links_table = $wpdb->prefix . 'chamberlink_links';

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $links_table WHERE id = %d AND user_id = %d", $id, $user_id ) );
    }

    /**
     * Retrieve any link by ID.
     *
     * @param int $id Link ID.
     *
     * @return object|null
     */
    private static function get_link( $id ) {
        global $wpdb;

        $links_table = $wpdb->prefix . 'chamberlink_links';

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $links_table WHERE id = %d", $id ) );
    }

    /**
     * Count clicks for a link.
     *
     * @param int $id Link ID.
     *
     * @return int
     */
    private static function get_click_count( $id ) {
        global $wpdb;

        $clicks_table = $wpdb->prefix . 'chamberlink_clicks';

        return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $clicks_table WHERE link_id = %d", $id ) );
    }
}

<?php
/**
 * REST API surface for resort management.
 *
 * @package StayHereResorts
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Resort_Booking_REST {

    /**
     * Instance.
     *
     * @var Resort_Booking_REST|null
     */
    protected static $instance = null;

    /**
     * Singleton accessor.
     *
     * @return Resort_Booking_REST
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
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Register custom routes.
     */
    public function register_routes() {
        register_rest_route(
            'resort/v1',
            '/resort',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_resort' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'upsert_resort' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                    'args'                => $this->get_resort_args(),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/rooms',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_rooms' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_room' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                    'args'                => $this->get_room_args(),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/rooms/(?P<id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => array( $this, 'update_room' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                    'args'                => $this->get_room_args(),
                ),
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_room' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/bookings',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_bookings' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_manual_booking' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                    'args'                => $this->get_manual_booking_args(),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/bookings/(?P<id>\d+)/payments',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'record_manual_payment' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                    'args'                => array(
                        'amount'  => array(
                            'type'     => 'number',
                            'required' => true,
                        ),
                        'method'  => array(
                            'type'              => 'string',
                            'required'          => true,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'note'    => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_textarea_field',
                        ),
                        'paid_at' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                    ),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/blocks',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_blocks' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_block' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                    'args'                => $this->get_block_args(),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/blocks/(?P<id>\d+)',
            array(
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_block' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/analytics',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_analytics' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
            )
        );

        register_rest_route(
            'resort/v1',
            '/payment-keys',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_payment_keys' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'save_payment_keys' ),
                    'permission_callback' => array( $this, 'dashboard_permission' ),
                    'args'                => array(
                        'stripe_public' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'stripe_secret' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'stripe_public_sandbox' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'stripe_secret_sandbox' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'paypal_client' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'paypal_secret' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'paypal_client_sandbox' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'paypal_secret_sandbox' => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'stripe_mode'   => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => array( $this, 'sanitize_payment_mode' ),
                        ),
                        'paypal_mode'   => array(
                            'type'              => 'string',
                            'required'          => false,
                            'sanitize_callback' => array( $this, 'sanitize_payment_mode' ),
                        ),
                    ),
                ),
            )
        );

        register_rest_route(
            'resort/v1/public',
            '/resorts',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_public_resorts' ),
                    'permission_callback' => '__return_true',
                ),
            )
        );

        register_rest_route(
            'resort/v1/public',
            '/checkout',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_public_booking' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'room_id'    => array(
                            'type'     => 'integer',
                            'required' => true,
                        ),
                        'check_in'   => array(
                            'type'     => 'string',
                            'required' => true,
                        ),
                        'check_out'  => array(
                            'type'     => 'string',
                            'required' => true,
                        ),
                        'guests'     => array(
                            'type'     => 'integer',
                            'required' => true,
                        ),
                        'full_name'  => array(
                            'type'              => 'string',
                            'required'          => true,
                            'sanitize_callback' => 'sanitize_text_field',
                        ),
                        'email'      => array(
                            'type'              => 'string',
                            'required'          => true,
                            'sanitize_callback' => 'sanitize_email',
                        ),
                    ),
                ),
            )
        );
    }

    /**
     * Determine if the current user can manage dashboard requests.
     *
     * @return bool
     */
    public function dashboard_permission() {
        if ( ! is_user_logged_in() ) {
            return false;
        }

        return Resort_Booking_Permissions::user_can_manage( get_current_user_id() );
    }

    /**
     * Build shared resort arguments.
     *
     * @return array
     */
    protected function get_resort_args() {
        return array(
            'title'       => array(
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'description' => array(
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'wp_kses_post',
            ),
            'location'    => array(
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'amenities'   => array(
                'type'              => 'array',
                'required'          => false,
                'sanitize_callback' => array( $this, 'sanitize_string_array' ),
            ),
            'hero_image'  => array(
                'type'              => 'string',
                'required'          => false,
                'sanitize_callback' => 'esc_url_raw',
            ),
            'gallery'     => array(
                'type'              => 'array',
                'required'          => false,
                'sanitize_callback' => array( $this, 'sanitize_string_array' ),
            ),
        );
    }

    /**
     * Build shared room arguments.
     *
     * @return array
     */
    protected function get_room_args() {
        return array(
            'title'       => array(
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'description' => array(
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'wp_kses_post',
            ),
            'price'       => array(
                'type'              => 'number',
                'required'          => true,
            ),
            'capacity'    => array(
                'type'              => 'integer',
                'required'          => true,
            ),
            'images'      => array(
                'type'              => 'array',
                'required'          => false,
                'sanitize_callback' => array( $this, 'sanitize_string_array' ),
            ),
            'amenities'   => array(
                'type'              => 'array',
                'required'          => false,
                'sanitize_callback' => array( $this, 'sanitize_string_array' ),
            ),
            'gallery'     => array(
                'type'              => 'array',
                'required'          => false,
                'sanitize_callback' => array( $this, 'sanitize_string_array' ),
            ),
        );
    }

    /**
     * Arguments for manual booking creation.
     *
     * @return array
     */
    protected function get_manual_booking_args() {
        return array(
            'room_id'      => array(
                'type'     => 'integer',
                'required' => true,
            ),
            'check_in'     => array(
                'type'     => 'string',
                'required' => true,
            ),
            'check_out'    => array(
                'type'     => 'string',
                'required' => true,
            ),
            'guests'       => array(
                'type'     => 'integer',
                'required' => true,
            ),
            'full_name'    => array(
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'email'        => array(
                'type'              => 'string',
                'required'          => true,
                'sanitize_callback' => 'sanitize_email',
            ),
            'total'        => array(
                'type'     => 'number',
                'required' => false,
            ),
            'status'       => array(
                'type'              => 'string',
                'required'          => false,
                'sanitize_callback' => array( $this, 'sanitize_booking_status' ),
            ),
            'payment_note' => array(
                'type'              => 'string',
                'required'          => false,
                'sanitize_callback' => 'sanitize_textarea_field',
            ),
            'internal_note' => array(
                'type'              => 'string',
                'required'          => false,
                'sanitize_callback' => 'sanitize_textarea_field',
            ),
        );
    }

    /**
     * Arguments for block creation.
     *
     * @return array
     */
    protected function get_block_args() {
        return array(
            'room_id' => array(
                'type'     => 'integer',
                'required' => true,
            ),
            'start'   => array(
                'type'     => 'string',
                'required' => true,
            ),
            'end'     => array(
                'type'     => 'string',
                'required' => true,
            ),
            'reason'  => array(
                'type'              => 'string',
                'required'          => false,
                'sanitize_callback' => 'sanitize_text_field',
            ),
        );
    }

    /**
     * Sanitize array of strings.
     *
     * @param array|null $value Value.
     *
     * @return array
     */
    public function sanitize_string_array( $value ) {
        if ( empty( $value ) || ! is_array( $value ) ) {
            return array();
        }

        return array_filter( array_map( 'sanitize_text_field', $value ) );
    }

    /**
     * Sanitize booking status values.
     *
     * @param string $value Raw value.
     *
     * @return string
     */
    public function sanitize_booking_status( $value ) {
        $allowed = array( 'confirmed', 'pending', 'cancelled', 'hold' );
        $clean   = sanitize_key( $value );

        return in_array( $clean, $allowed, true ) ? $clean : 'confirmed';
    }

    /**
     * Sanitize payment mode.
     *
     * @param string $value Raw value.
     *
     * @return string
     */
    public function sanitize_payment_mode( $value ) {
        $clean = sanitize_key( $value );

        return in_array( $clean, array( 'live', 'sandbox' ), true ) ? $clean : 'live';
    }

    /**
     * Get the resort for the current manager.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response
     */
    public function get_resort( WP_REST_Request $request ) {
        $user_id = get_current_user_id();

        $resort = $this->find_resort_for_user( $user_id );
        if ( ! $resort ) {
            return rest_ensure_response(
                array(
                    'bookings' => array(),
                    'blocks'   => array(),
                )
            );
        }

        $data = $this->prepare_resort_data( $resort );
        return rest_ensure_response( $data );
    }

    /**
     * Create or update the resort for the current user.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function upsert_resort( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        $existing = $this->find_resort_for_user( $user_id );

        $postarr = array(
            'post_title'   => $request['title'],
            'post_content' => wp_kses_post( $request['description'] ),
            'post_type'    => 'stayhere_resort',
            'post_status'  => 'publish',
        );

        if ( $existing ) {
            $postarr['ID'] = $existing->ID;
            $resort_id     = wp_update_post( $postarr, true );
        } else {
            $postarr['post_author'] = $user_id;
            $resort_id              = wp_insert_post( $postarr, true );
        }

        if ( is_wp_error( $resort_id ) ) {
            return $resort_id;
        }

        update_post_meta( $resort_id, '_resort_owner', $user_id );
        update_post_meta( $resort_id, '_resort_location', sanitize_text_field( $request['location'] ) );
        update_post_meta( $resort_id, '_resort_amenities', implode( ', ', $this->sanitize_string_array( $request['amenities'] ) ) );
        if ( ! empty( $request['hero_image'] ) ) {
            update_post_meta( $resort_id, '_resort_hero', esc_url_raw( $request['hero_image'] ) );
        }
        if ( isset( $request['gallery'] ) ) {
            update_post_meta( $resort_id, '_resort_gallery', implode( ', ', $this->sanitize_string_array( $request['gallery'] ) ) );
        }

        $resort = get_post( $resort_id );
        return rest_ensure_response( $this->prepare_resort_data( $resort ) );
    }

    /**
     * Retrieve rooms for the current manager.
     *
     * @return WP_REST_Response
     */
    public function get_rooms() {
        $user_id = get_current_user_id();
        $resort  = $this->find_resort_for_user( $user_id );
        if ( ! $resort ) {
            return rest_ensure_response( array() );
        }

        $rooms = get_posts(
            array(
                'post_type'      => 'stayhere_room',
                'posts_per_page' => 100,
                'post_status'    => 'publish',
                'meta_key'       => '_room_resort_id',
                'meta_value'     => $resort->ID,
                'orderby'        => 'date',
                'order'          => 'DESC',
            )
        );

        $prepared = array_map( array( $this, 'prepare_room_data' ), $rooms );
        return rest_ensure_response( $prepared );
    }

    /**
     * Create a new room for the current resort.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function create_room( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        $resort  = $this->find_resort_for_user( $user_id );

        if ( ! $resort ) {
            return new WP_Error( 'stayhere_no_resort', __( 'Create your resort before adding rooms.', 'stayhere-resorts' ), array( 'status' => 400 ) );
        }

        $postarr = array(
            'post_title'   => $request['title'],
            'post_content' => wp_kses_post( $request['description'] ),
            'post_type'    => 'stayhere_room',
            'post_status'  => 'publish',
            'post_author'  => $user_id,
        );

        $room_id = wp_insert_post( $postarr, true );
        if ( is_wp_error( $room_id ) ) {
            return $room_id;
        }

        $this->persist_room_meta( $room_id, $resort->ID, $request );

        $room = get_post( $room_id );
        return rest_ensure_response( $this->prepare_room_data( $room ) );
    }

    /**
     * Update a room for the current resort.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function update_room( WP_REST_Request $request ) {
        $room_id = absint( $request['id'] );
        $room    = get_post( $room_id );

        if ( ! $room || 'stayhere_room' !== $room->post_type ) {
            return new WP_Error( 'stayhere_room_missing', __( 'Room not found.', 'stayhere-resorts' ), array( 'status' => 404 ) );
        }

        if ( ! $this->current_user_owns_room( $room_id ) ) {
            return new WP_Error( 'stayhere_forbidden', __( 'You cannot edit this room.', 'stayhere-resorts' ), array( 'status' => 403 ) );
        }

        $postarr = array(
            'ID'           => $room_id,
            'post_title'   => $request['title'],
            'post_content' => wp_kses_post( $request['description'] ),
        );

        $updated = wp_update_post( $postarr, true );
        if ( is_wp_error( $updated ) ) {
            return $updated;
        }

        $resort_id = (int) get_post_meta( $room_id, '_room_resort_id', true );
        $this->persist_room_meta( $room_id, $resort_id, $request );

        $room = get_post( $room_id );
        return rest_ensure_response( $this->prepare_room_data( $room ) );
    }

    /**
     * Delete a room.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function delete_room( WP_REST_Request $request ) {
        $room_id = absint( $request['id'] );

        if ( ! $this->current_user_owns_room( $room_id ) ) {
            return new WP_Error( 'stayhere_forbidden', __( 'You cannot delete this room.', 'stayhere-resorts' ), array( 'status' => 403 ) );
        }

        wp_delete_post( $room_id, true );
        return rest_ensure_response( array( 'deleted' => true ) );
    }

    /**
     * Fetch bookings for dashboard calendar.
     *
     * @return WP_REST_Response
     */
    public function get_bookings() {
        $user_id = get_current_user_id();
        $resort  = $this->find_resort_for_user( $user_id );

        if ( ! $resort ) {
            return rest_ensure_response( array() );
        }

        $rooms = get_posts(
            array(
                'post_type'      => 'stayhere_room',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_key'       => '_room_resort_id',
                'meta_value'     => $resort->ID,
                'fields'         => 'ids',
            )
        );

        $bookings = get_posts(
            array(
                'post_type'      => 'stayhere_booking',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => array(
                    array(
                        'key'     => '_booking_room_id',
                        'value'   => empty( $rooms ) ? array( 0 ) : $rooms,
                        'compare' => empty( $rooms ) ? '=' : 'IN',
                    ),
                ),
            )
        );

        $prepared = array_map( array( $this, 'prepare_booking_data' ), $bookings );

        $blocks = get_posts(
            array(
                'post_type'      => 'stayhere_blockout',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => array(
                    array(
                        'key'   => '_block_resort_id',
                        'value' => $resort->ID,
                    ),
                ),
            )
        );

        $block_data = array_map( array( $this, 'prepare_block_data' ), $blocks );

        return rest_ensure_response(
            array(
                'bookings' => $prepared,
                'blocks'   => $block_data,
            )
        );
    }

    /**
     * Create a manual booking through the dashboard.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function create_manual_booking( WP_REST_Request $request ) {
        $room_id = absint( $request['room_id'] );
        if ( ! $room_id || ! $this->current_user_owns_room( $room_id ) ) {
            return new WP_Error( 'stayhere_forbidden', __( 'You cannot create a booking for this room.', 'stayhere-resorts' ), array( 'status' => 403 ) );
        }

        $start  = sanitize_text_field( $request['check_in'] );
        $end    = sanitize_text_field( $request['check_out'] );
        $nights = $this->calculate_nights( $start, $end );
        if ( $nights <= 0 ) {
            return new WP_Error( 'stayhere_invalid_dates', __( 'Check-out must be after check-in.', 'stayhere-resorts' ), array( 'status' => 400 ) );
        }

        if ( ! $this->is_range_available( $room_id, $start, $end ) ) {
            return new WP_Error( 'stayhere_conflict', __( 'Those dates are unavailable for this room.', 'stayhere-resorts' ), array( 'status' => 409 ) );
        }

        $rate  = (float) get_post_meta( $room_id, '_room_price', true );
        $total = isset( $request['total'] ) && $request['total'] > 0 ? (float) $request['total'] : $nights * $rate;
        $owner = get_current_user_id();

        $booking_id = wp_insert_post(
            array(
                'post_type'   => 'stayhere_booking',
                'post_title'  => sprintf( __( 'Manual booking for %s', 'stayhere-resorts' ), sanitize_text_field( $request['full_name'] ) ),
                'post_status' => 'publish',
                'post_author' => $owner,
                'meta_input'  => array(
                    '_booking_room_id'      => $room_id,
                    '_booking_start_date'   => $start,
                    '_booking_end_date'     => $end,
                    '_booking_total'        => $total,
                    '_booking_customer'     => sanitize_text_field( $request['full_name'] ) . '|' . sanitize_email( $request['email'] ),
                    '_booking_status'       => $this->sanitize_booking_status( $request['status'] ),
                    '_booking_payment_status' => 'unpaid',
                    '_booking_channel'      => 'dashboard',
                    '_booking_guests'       => (int) $request['guests'],
                    '_booking_internal_note' => isset( $request['internal_note'] ) ? sanitize_textarea_field( $request['internal_note'] ) : '',
                ),
            ),
            true
        );

        if ( is_wp_error( $booking_id ) ) {
            return $booking_id;
        }

        if ( ! empty( $request['payment_note'] ) ) {
            $entry = array(
                array(
                    'amount'      => 0,
                    'method'      => __( 'Note', 'stayhere-resorts' ),
                    'note'        => sanitize_textarea_field( $request['payment_note'] ),
                    'paid_at'     => current_time( 'mysql' ),
                    'recorded_by' => $owner,
                ),
            );
            update_post_meta( $booking_id, '_booking_manual_payments', wp_json_encode( $entry ) );
        }

        $booking = get_post( $booking_id );
        return rest_ensure_response( $this->prepare_booking_data( $booking ) );
    }

    /**
     * Get blackout blocks for the current resort.
     *
     * @return WP_REST_Response
     */
    public function get_blocks() {
        $user_id = get_current_user_id();
        $resort  = $this->find_resort_for_user( $user_id );

        if ( ! $resort ) {
            return rest_ensure_response( array() );
        }

        $blocks = get_posts(
            array(
                'post_type'      => 'stayhere_blockout',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => array(
                    array(
                        'key'   => '_block_resort_id',
                        'value' => $resort->ID,
                    ),
                ),
            )
        );

        return rest_ensure_response( array_map( array( $this, 'prepare_block_data' ), $blocks ) );
    }

    /**
     * Create a blackout block for maintenance.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function create_block( WP_REST_Request $request ) {
        $room_id = absint( $request['room_id'] );
        if ( ! $room_id || ! $this->current_user_owns_room( $room_id ) ) {
            return new WP_Error( 'stayhere_forbidden', __( 'You cannot block this room.', 'stayhere-resorts' ), array( 'status' => 403 ) );
        }

        $start = sanitize_text_field( $request['start'] );
        $end   = sanitize_text_field( $request['end'] );

        if ( $this->calculate_nights( $start, $end ) <= 0 ) {
            return new WP_Error( 'stayhere_invalid_dates', __( 'The end date must be after the start date.', 'stayhere-resorts' ), array( 'status' => 400 ) );
        }

        if ( ! $this->is_range_available( $room_id, $start, $end ) ) {
            return new WP_Error( 'stayhere_conflict', __( 'Existing reservations conflict with this block.', 'stayhere-resorts' ), array( 'status' => 409 ) );
        }

        $resort   = $this->find_resort_for_user( get_current_user_id() );
        $block_id = wp_insert_post(
            array(
                'post_type'   => 'stayhere_blockout',
                'post_title'  => sprintf( __( 'Blockout for room %d', 'stayhere-resorts' ), $room_id ),
                'post_status' => 'publish',
                'post_author' => get_current_user_id(),
                'meta_input'  => array(
                    '_block_room_id'   => $room_id,
                    '_block_resort_id' => $resort ? $resort->ID : 0,
                    '_block_start'     => $start,
                    '_block_end'       => $end,
                    '_block_reason'    => isset( $request['reason'] ) ? sanitize_text_field( $request['reason'] ) : '',
                ),
            ),
            true
        );

        if ( is_wp_error( $block_id ) ) {
            return $block_id;
        }

        return rest_ensure_response( $this->prepare_block_data( get_post( $block_id ) ) );
    }

    /**
     * Delete a blackout block.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function delete_block( WP_REST_Request $request ) {
        $block_id = absint( $request['id'] );
        $block    = get_post( $block_id );

        if ( ! $block || 'stayhere_blockout' !== $block->post_type ) {
            return new WP_Error( 'stayhere_block_missing', __( 'Block not found.', 'stayhere-resorts' ), array( 'status' => 404 ) );
        }

        $room_id = (int) get_post_meta( $block_id, '_block_room_id', true );
        if ( ! $this->current_user_owns_room( $room_id ) ) {
            return new WP_Error( 'stayhere_forbidden', __( 'You cannot remove this block.', 'stayhere-resorts' ), array( 'status' => 403 ) );
        }

        wp_delete_post( $block_id, true );

        return rest_ensure_response( array( 'deleted' => true ) );
    }

    /**
     * Provide analytics summary for Chart.js.
     *
     * @return WP_REST_Response
     */
    public function get_analytics() {
        $user_id = get_current_user_id();
        $resort  = $this->find_resort_for_user( $user_id );

        $baseline = $this->default_analytics_payload();

        if ( ! $resort ) {
            return rest_ensure_response( $baseline );
        }

        $rooms = get_posts(
            array(
                'post_type'      => 'stayhere_room',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_key'       => '_room_resort_id',
                'meta_value'     => $resort->ID,
                'fields'         => 'ids',
            )
        );

        $months   = array();
        $bookings = array();
        $revenue  = array();

        if ( ! empty( $rooms ) ) {
            $booked = get_posts(
                array(
                    'post_type'      => 'stayhere_booking',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                    'meta_query'     => array(
                        array(
                            'key'     => '_booking_room_id',
                            'value'   => $rooms,
                            'compare' => 'IN',
                        ),
                    ),
                )
            );

            foreach ( $booked as $booking ) {
                $month_key = gmdate( 'M Y', strtotime( (string) get_post_meta( $booking->ID, '_booking_start_date', true ) ) );
                if ( ! isset( $months[ $month_key ] ) ) {
                    $months[ $month_key ] = array(
                        'bookings' => 0,
                        'revenue'  => 0,
                    );
                }

                $months[ $month_key ]['bookings']++;
                $months[ $month_key ]['revenue'] += (float) get_post_meta( $booking->ID, '_booking_total', true );
            }
        }

        if ( empty( $months ) ) {
            return rest_ensure_response( $baseline );
        }

        ksort( $months );

        foreach ( $months as $label => $values ) {
            $bookings[] = $values['bookings'];
            $revenue[]  = round( $values['revenue'], 2 );
        }

        return rest_ensure_response(
            array(
                'labels'   => array_keys( $months ),
                'bookings' => $bookings,
                'revenue'  => $revenue,
            )
        );
    }

    /**
     * Get stored payment keys for the user.
     *
     * @return WP_REST_Response
     */
    public function get_payment_keys() {
        $user_id = get_current_user_id();
        $keys    = array(
            'stripe_public' => get_user_meta( $user_id, 'stayhere_stripe_public', true ),
            'stripe_secret' => get_user_meta( $user_id, 'stayhere_stripe_secret', true ),
            'stripe_public_sandbox' => get_user_meta( $user_id, 'stayhere_stripe_public_sandbox', true ),
            'stripe_secret_sandbox' => get_user_meta( $user_id, 'stayhere_stripe_secret_sandbox', true ),
            'paypal_client' => get_user_meta( $user_id, 'stayhere_paypal_client', true ),
            'paypal_secret' => get_user_meta( $user_id, 'stayhere_paypal_secret', true ),
            'paypal_client_sandbox' => get_user_meta( $user_id, 'stayhere_paypal_client_sandbox', true ),
            'paypal_secret_sandbox' => get_user_meta( $user_id, 'stayhere_paypal_secret_sandbox', true ),
            'stripe_mode'   => get_user_meta( $user_id, 'stayhere_stripe_mode', true ) ?: 'live',
            'paypal_mode'   => get_user_meta( $user_id, 'stayhere_paypal_mode', true ) ?: 'live',
        );

        return rest_ensure_response( $keys );
    }

    /**
     * Persist payment keys for the user.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response
     */
    public function save_payment_keys( WP_REST_Request $request ) {
        $user_id = get_current_user_id();

        update_user_meta( $user_id, 'stayhere_stripe_public', sanitize_text_field( $request['stripe_public'] ) );
        update_user_meta( $user_id, 'stayhere_stripe_secret', sanitize_text_field( $request['stripe_secret'] ) );
        update_user_meta( $user_id, 'stayhere_stripe_public_sandbox', sanitize_text_field( $request['stripe_public_sandbox'] ) );
        update_user_meta( $user_id, 'stayhere_stripe_secret_sandbox', sanitize_text_field( $request['stripe_secret_sandbox'] ) );
        update_user_meta( $user_id, 'stayhere_paypal_client', sanitize_text_field( $request['paypal_client'] ) );
        update_user_meta( $user_id, 'stayhere_paypal_secret', sanitize_text_field( $request['paypal_secret'] ) );
        update_user_meta( $user_id, 'stayhere_paypal_client_sandbox', sanitize_text_field( $request['paypal_client_sandbox'] ) );
        update_user_meta( $user_id, 'stayhere_paypal_secret_sandbox', sanitize_text_field( $request['paypal_secret_sandbox'] ) );
        if ( isset( $request['stripe_mode'] ) ) {
            update_user_meta( $user_id, 'stayhere_stripe_mode', $this->sanitize_payment_mode( $request['stripe_mode'] ) );
        }
        if ( isset( $request['paypal_mode'] ) ) {
            update_user_meta( $user_id, 'stayhere_paypal_mode', $this->sanitize_payment_mode( $request['paypal_mode'] ) );
        }

        return rest_ensure_response( array( 'saved' => true ) );
    }

    /**
     * Record a manual payment for a booking.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function record_manual_payment( WP_REST_Request $request ) {
        $booking_id = isset( $request['booking_id'] ) ? absint( $request['booking_id'] ) : 0;
        if ( ! $booking_id && isset( $request['id'] ) ) {
            $booking_id = absint( $request['id'] );
        }
        $booking    = get_post( $booking_id );

        if ( ! $booking || 'stayhere_booking' !== $booking->post_type ) {
            return new WP_Error( 'stayhere_booking_missing', __( 'Booking not found.', 'stayhere-resorts' ), array( 'status' => 404 ) );
        }

        $room_id = (int) get_post_meta( $booking_id, '_booking_room_id', true );
        if ( ! $room_id || ! $this->current_user_owns_room( $room_id ) ) {
            return new WP_Error( 'stayhere_forbidden', __( 'You cannot modify this booking.', 'stayhere-resorts' ), array( 'status' => 403 ) );
        }

        $log = get_post_meta( $booking_id, '_booking_manual_payments', true );
        if ( is_string( $log ) ) {
            $decoded = json_decode( $log, true );
            $log     = is_array( $decoded ) ? $decoded : array();
        } elseif ( ! is_array( $log ) ) {
            $log = array();
        }

        $entry = array(
            'amount'      => (float) $request['amount'],
            'method'      => sanitize_text_field( $request['method'] ),
            'note'        => isset( $request['note'] ) ? sanitize_textarea_field( $request['note'] ) : '',
            'paid_at'     => isset( $request['paid_at'] ) && $request['paid_at'] ? sanitize_text_field( $request['paid_at'] ) : current_time( 'mysql' ),
            'recorded_by' => get_current_user_id(),
        );

        $log[] = $entry;
        update_post_meta( $booking_id, '_booking_manual_payments', wp_json_encode( $log ) );

        $total      = (float) get_post_meta( $booking_id, '_booking_total', true );
        $paid_total = 0;
        foreach ( $log as $item ) {
            $paid_total += isset( $item['amount'] ) ? (float) $item['amount'] : 0;
        }

        $status = 'unpaid';
        if ( $paid_total >= $total ) {
            $status = 'paid';
        } elseif ( $paid_total > 0 ) {
            $status = 'partial';
        }

        update_post_meta( $booking_id, '_booking_payment_status', $status );

        $updated = $this->prepare_booking_data( get_post( $booking_id ) );
        return rest_ensure_response( array( 'booking' => $updated ) );
    }

    /**
     * Public list of resorts for Stay Here.
     *
     * @return WP_REST_Response
     */
    public function get_public_resorts() {
        $resorts = get_posts(
            array(
                'post_type'      => 'stayhere_resort',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'orderby'        => 'title',
                'order'          => 'ASC',
            )
        );

        $data = array();
        foreach ( $resorts as $resort ) {
            $owner_id = (int) get_post_meta( $resort->ID, '_resort_owner', true );
            if ( ! $owner_id ) {
                continue;
            }

            $rooms = get_posts(
                array(
                    'post_type'      => 'stayhere_room',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                    'meta_key'       => '_room_resort_id',
                    'meta_value'     => $resort->ID,
                )
            );

            $gallery = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $resort->ID, '_resort_gallery', true ) ) ) );

            $data[] = array(
                'id'          => $resort->ID,
                'title'       => $resort->post_title,
                'description' => wpautop( $resort->post_content ),
                'location'    => get_post_meta( $resort->ID, '_resort_location', true ),
                'amenities'   => array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $resort->ID, '_resort_amenities', true ) ) ) ),
                'hero_image'  => get_post_meta( $resort->ID, '_resort_hero', true ),
                'gallery'     => $gallery,
                'rooms'       => array_map( array( $this, 'prepare_room_data' ), $rooms ),
                'owner'       => array(
                    'stripe_public' => get_user_meta( $owner_id, 'stayhere_stripe_public', true ),
                    'paypal_client' => get_user_meta( $owner_id, 'stayhere_paypal_client', true ),
                ),
                'payments'    => array(
                    'stripe' => array(
                        'public_key' => get_user_meta( $owner_id, 'stayhere_stripe_public', true ),
                        'mode'       => get_user_meta( $owner_id, 'stayhere_stripe_mode', true ) ?: 'live',
                    ),
                    'paypal' => array(
                        'client_id' => get_user_meta( $owner_id, 'stayhere_paypal_client', true ),
                        'mode'      => get_user_meta( $owner_id, 'stayhere_paypal_mode', true ) ?: 'live',
                    ),
                ),
            );
        }

        return rest_ensure_response( $data );
    }

    /**
     * Handle public booking creation.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function create_public_booking( WP_REST_Request $request ) {
        $room_id = absint( $request['room_id'] );
        $room    = get_post( $room_id );

        if ( ! $room || 'stayhere_room' !== $room->post_type ) {
            return new WP_Error( 'stayhere_room_missing', __( 'Room not found.', 'stayhere-resorts' ), array( 'status' => 404 ) );
        }

        $resort_id = (int) get_post_meta( $room_id, '_room_resort_id', true );
        $owner_id  = (int) get_post_meta( $resort_id, '_resort_owner', true );

        $nights = $this->calculate_nights( $request['check_in'], $request['check_out'] );
        if ( $nights <= 0 ) {
            return new WP_Error( 'stayhere_invalid_dates', __( 'Check-out must be after check-in.', 'stayhere-resorts' ), array( 'status' => 400 ) );
        }

        if ( ! $this->is_range_available( $room_id, $request['check_in'], $request['check_out'] ) ) {
            return new WP_Error( 'stayhere_conflict', __( 'Those dates are no longer available.', 'stayhere-resorts' ), array( 'status' => 409 ) );
        }

        $rate  = (float) get_post_meta( $room_id, '_room_price', true );
        $total = $nights * $rate;

        $booking_id = wp_insert_post(
            array(
                'post_type'   => 'stayhere_booking',
                'post_title'  => sprintf( 'Booking for %s (%s)', $request['full_name'], $room->post_title ),
                'post_status' => 'publish',
                'post_author' => $owner_id,
                'meta_input'  => array(
                    '_booking_room_id'   => $room_id,
                    '_booking_start_date' => $request['check_in'],
                    '_booking_end_date'   => $request['check_out'],
                    '_booking_total'      => $total,
                    '_booking_customer'   => sanitize_text_field( $request['full_name'] ) . '|' . sanitize_email( $request['email'] ),
                    '_booking_status'     => 'pending',
                    '_booking_payment_status' => 'pending',
                    '_booking_channel'    => 'website',
                    '_booking_guests'     => (int) $request['guests'],
                ),
            ),
            true
        );

        if ( is_wp_error( $booking_id ) ) {
            return $booking_id;
        }

        return rest_ensure_response(
            array(
                'success'    => true,
                'booking_id' => $booking_id,
                'total'      => $total,
                'nights'     => $nights,
                'payment'    => array(
                    'stripe' => array(
                        'public_key' => get_user_meta( $owner_id, 'stayhere_stripe_public', true ),
                    ),
                    'paypal' => array(
                        'client_id' => get_user_meta( $owner_id, 'stayhere_paypal_client', true ),
                    ),
                ),
            )
        );
    }

    /**
     * Prepare resort data for REST.
     *
     * @param WP_Post $resort Resort object.
     *
     * @return array
     */
    protected function prepare_resort_data( WP_Post $resort ) {
        return array(
            'id'          => $resort->ID,
            'title'       => $resort->post_title,
            'description' => $resort->post_content,
            'location'    => get_post_meta( $resort->ID, '_resort_location', true ),
            'amenities'   => array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $resort->ID, '_resort_amenities', true ) ) ) ),
            'hero_image'  => get_post_meta( $resort->ID, '_resort_hero', true ),
            'gallery'     => array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $resort->ID, '_resort_gallery', true ) ) ) ),
        );
    }

    /**
     * Prepare room data for REST.
     *
     * @param WP_Post $room Room.
     *
     * @return array
     */
    public function prepare_room_data( WP_Post $room ) {
        $images    = array_map( 'trim', explode( ',', (string) get_post_meta( $room->ID, '_room_images', true ) ) );
        $amenities = array_map( 'trim', explode( ',', (string) get_post_meta( $room->ID, '_room_amenities', true ) ) );

        return array(
            'id'          => $room->ID,
            'title'       => $room->post_title,
            'description' => $room->post_content,
            'price'       => (float) get_post_meta( $room->ID, '_room_price', true ),
            'capacity'    => (int) get_post_meta( $room->ID, '_room_capacity', true ),
            'images'      => array_filter( $images ),
            'amenities'   => array_filter( $amenities ),
            'gallery'     => array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $room->ID, '_room_gallery_ids', true ) ) ) ),
        );
    }

    /**
     * Prepare booking data for REST.
     *
     * @param WP_Post $booking Booking.
     *
     * @return array
     */
    protected function prepare_booking_data( WP_Post $booking ) {
        $room_id   = (int) get_post_meta( $booking->ID, '_booking_room_id', true );
        $room      = get_post( $room_id );
        $customer  = explode( '|', (string) get_post_meta( $booking->ID, '_booking_customer', true ) );

        return array(
            'id'        => $booking->ID,
            'title'     => $booking->post_title,
            'room'      => $room ? $room->post_title : '',
            'room_id'   => $room_id,
            'start'     => get_post_meta( $booking->ID, '_booking_start_date', true ),
            'end'       => get_post_meta( $booking->ID, '_booking_end_date', true ),
            'total'     => (float) get_post_meta( $booking->ID, '_booking_total', true ),
            'status'    => get_post_meta( $booking->ID, '_booking_status', true ) ?: 'confirmed',
            'payment_status' => get_post_meta( $booking->ID, '_booking_payment_status', true ) ?: 'unpaid',
            'channel'   => get_post_meta( $booking->ID, '_booking_channel', true ) ?: 'website',
            'guests'    => (int) get_post_meta( $booking->ID, '_booking_guests', true ),
            'customer'  => array(
                'name'  => isset( $customer[0] ) ? $customer[0] : '',
                'email' => isset( $customer[1] ) ? $customer[1] : '',
            ),
            'manual_payments' => $this->decode_manual_payments( $booking->ID ),
        );
    }

    /**
     * Decode manual payment history for a booking.
     *
     * @param int $booking_id Booking ID.
     *
     * @return array
     */
    protected function decode_manual_payments( $booking_id ) {
        $log = get_post_meta( $booking_id, '_booking_manual_payments', true );

        if ( empty( $log ) ) {
            return array();
        }

        if ( is_string( $log ) ) {
            $decoded = json_decode( $log, true );
            return is_array( $decoded ) ? $decoded : array();
        }

        return is_array( $log ) ? $log : array();
    }

    /**
     * Prepare block data for REST.
     *
     * @param WP_Post $block Block post.
     *
     * @return array
     */
    protected function prepare_block_data( WP_Post $block ) {
        $room_id = (int) get_post_meta( $block->ID, '_block_room_id', true );
        $room    = get_post( $room_id );

        return array(
            'id'      => $block->ID,
            'room_id' => $room_id,
            'room'    => $room ? $room->post_title : '',
            'start'   => get_post_meta( $block->ID, '_block_start', true ),
            'end'     => get_post_meta( $block->ID, '_block_end', true ),
            'reason'  => get_post_meta( $block->ID, '_block_reason', true ),
        );
    }

    /**
     * Persist shared room meta.
     *
     * @param int             $room_id  Room ID.
     * @param int             $resort_id Resort ID.
     * @param WP_REST_Request $request  Request.
     */
    protected function persist_room_meta( $room_id, $resort_id, WP_REST_Request $request ) {
        update_post_meta( $room_id, '_room_resort_id', $resort_id );
        update_post_meta( $room_id, '_room_price', (float) $request['price'] );
        update_post_meta( $room_id, '_room_capacity', (int) $request['capacity'] );
        update_post_meta( $room_id, '_room_images', implode( ', ', $this->sanitize_string_array( $request['images'] ) ) );
        update_post_meta( $room_id, '_room_amenities', implode( ', ', $this->sanitize_string_array( $request['amenities'] ) ) );
        if ( isset( $request['gallery'] ) ) {
            update_post_meta( $room_id, '_room_gallery_ids', implode( ', ', $this->sanitize_string_array( $request['gallery'] ) ) );
        }
    }

    /**
     * Determine if current user owns a room.
     *
     * @param int $room_id Room ID.
     *
     * @return bool
     */
    protected function current_user_owns_room( $room_id ) {
        $user_id   = get_current_user_id();
        $resort    = $this->find_resort_for_user( $user_id );
        $room_meta = (int) get_post_meta( $room_id, '_room_resort_id', true );

        return $resort && (int) $resort->ID === $room_meta;
    }

    /**
     * Find resort for user.
     *
     * @param int $user_id User ID.
     *
     * @return WP_Post|false
     */
    protected function find_resort_for_user( $user_id ) {
        $resorts = get_posts(
            array(
                'post_type'      => 'stayhere_resort',
                'posts_per_page' => 1,
                'post_status'    => 'publish',
                'meta_key'       => '_resort_owner',
                'meta_value'     => $user_id,
            )
        );

        if ( empty( $resorts ) ) {
            return false;
        }

        return $resorts[0];
    }

    /**
     * Check if date range is available for a room.
     *
     * @param int    $room_id         Room ID.
     * @param string $start           Start date (Y-m-d).
     * @param string $end             End date (Y-m-d).
     * @param int    $exclude_booking Booking ID to ignore.
     *
     * @return bool
     */
    protected function is_range_available( $room_id, $start, $end, $exclude_booking = 0 ) {
        $bookings = get_posts(
            array(
                'post_type'      => 'stayhere_booking',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_key'       => '_booking_room_id',
                'meta_value'     => $room_id,
            )
        );

        foreach ( $bookings as $booking ) {
            if ( $exclude_booking && (int) $booking->ID === (int) $exclude_booking ) {
                continue;
            }

            $existing_start = get_post_meta( $booking->ID, '_booking_start_date', true );
            $existing_end   = get_post_meta( $booking->ID, '_booking_end_date', true );

            if ( $this->ranges_overlap( $start, $end, $existing_start, $existing_end ) ) {
                return false;
            }
        }

        $blocks = get_posts(
            array(
                'post_type'      => 'stayhere_blockout',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_key'       => '_block_room_id',
                'meta_value'     => $room_id,
            )
        );

        foreach ( $blocks as $block ) {
            $block_start = get_post_meta( $block->ID, '_block_start', true );
            $block_end   = get_post_meta( $block->ID, '_block_end', true );

            if ( $this->ranges_overlap( $start, $end, $block_start, $block_end ) ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine if two date ranges overlap.
     *
     * @param string $start_a Start of first range.
     * @param string $end_a   End of first range.
     * @param string $start_b Start of second range.
     * @param string $end_b   End of second range.
     *
     * @return bool
     */
    protected function ranges_overlap( $start_a, $end_a, $start_b, $end_b ) {
        $start_a_time = strtotime( $start_a );
        $end_a_time   = strtotime( $end_a );
        $start_b_time = strtotime( $start_b );
        $end_b_time   = strtotime( $end_b );

        if ( ! $start_a_time || ! $end_a_time || ! $start_b_time || ! $end_b_time ) {
            return false;
        }

        return $start_a_time < $end_b_time && $start_b_time < $end_a_time;
    }

    /**
     * Default analytics payload for empty states.
     *
     * @param int $months_back Number of months to include.
     *
     * @return array
     */
    protected function default_analytics_payload( $months_back = 6 ) {
        $labels = array();

        for ( $i = $months_back - 1; $i >= 0; $i-- ) {
            $labels[] = gmdate( 'M Y', strtotime( '-' . $i . ' months' ) );
        }

        return array(
            'labels'   => $labels,
            'bookings' => array_fill( 0, count( $labels ), 0 ),
            'revenue'  => array_fill( 0, count( $labels ), 0 ),
        );
    }

    /**
     * Calculate the number of nights between two ISO dates.
     *
     * @param string $start Start date.
     * @param string $end   End date.
     *
     * @return int
     */
    protected function calculate_nights( $start, $end ) {
        $start_time = strtotime( $start );
        $end_time   = strtotime( $end );

        if ( ! $start_time || ! $end_time ) {
            return 0;
        }

        return (int) max( 0, ( $end_time - $start_time ) / DAY_IN_SECONDS );
    }
}

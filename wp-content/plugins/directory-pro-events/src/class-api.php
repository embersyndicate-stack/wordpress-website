<?php

declare(strict_types=1);

namespace DPRO;
if ( ! defined( 'ABSPATH' ) ) exit;

class ExternalAPI {
    private static $instance = null;
    public static function instance() {
        if ( self::$instance === null ) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }
    public function register_routes() {
        register_rest_route( 'dpro-events/v1', '/external/events', array(
            'methods' => 'POST',
            'callback' => array( $this, 'external_create_event' ),
            'permission_callback' => array( $this, 'permission_check' ),
            'args' => array(),
        ) );
    }
    public function permission_check( $request ) {
        $key = $request->get_header('x-dpro-api-key');
        $stored = get_option( 'dpro_api_key', '' );
        return $key && hash_equals( $stored, $key );
    }
    public function external_create_event( $request ) {
        $data = $request->get_json_params();
        $title = sanitize_text_field( $data['title'] ?? '' );
        $content = wp_kses_post( $data['content'] ?? '' );
        $start = sanitize_text_field( $data['start'] ?? '' );
        $id = wp_insert_post( array(
        'post_type'    => 'dpro_event',
        'post_title'   => $title,
        'post_content' => $content,
        'post_status'  => 'publish',
    ) );
        if ( is_wp_error($id) ) return $id;
        Events::sync_event_dates( (int) $id, $start, $data['end'] ?? '' );
        do_action( 'dpro_event_created', array( 'id'=>$id, 'title'=>$title ) );
        return rest_ensure_response( array( 'id'=>$id ) );
    }
}

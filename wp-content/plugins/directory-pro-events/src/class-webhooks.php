<?php

declare(strict_types=1);

namespace DPRO;
if ( ! defined( 'ABSPATH' ) ) exit;

class Webhooks {
    private static $instance = null;
    public static function instance() {
        if ( self::$instance === null ) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action( 'dpro_event_created', array( $this, 'maybe_fire_webhook' ), 10, 1 );
        add_action( 'dpro_event_updated', array( $this, 'maybe_fire_webhook' ), 10, 1 );
        add_action( 'dpro_event_registered', array( $this, 'maybe_fire_webhook' ), 10, 1 );
    }
    private function get_webhooks() {
        $hooks = get_option( 'dpro_webhooks', array() );
        return is_array($hooks) ? $hooks : array();
    }
    public function maybe_fire_webhook( $payload ) {
        $hooks = $this->get_webhooks();
        foreach ( $hooks as $h ) {
            if ( empty( $h['url'] ) ) continue;
            wp_remote_post( $h['url'], array( 'body' => wp_json_encode( $payload ), 'headers'=>array('Content-Type'=>'application/json') ) );
        }
    }
}

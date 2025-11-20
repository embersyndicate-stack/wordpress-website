<?php
declare(strict_types=1);

namespace DPRO;

defined('ABSPATH') || exit;

/**
 * Events helper: normalize dates and sync legacy meta keys.
 */
class Events {
    public static function sync_event_dates( int $post_id, $start, $end = '' ) : void {
        // Normalize to ISO 8601 (YYYY-MM-DDTHH:MM:SS)
        $start_norm = self::normalize_to_iso( $start );
        $end_norm = $end ? self::normalize_to_iso( $end ) : '';

        update_post_meta( $post_id, '_start_datetime', $start_norm );
        update_post_meta( $post_id, '_end_datetime', $end_norm );

        // Backwards compatibility
        update_post_meta( $post_id, 'event_start', $start_norm );
        update_post_meta( $post_id, 'event_end', $end_norm );
    }

    public static function normalize_to_iso( $value ) : string {
        if ( empty( $value ) ) return '';
        // If numeric timestamp
        if ( is_numeric( $value ) ) {
            $ts = intval( $value );
            return date( 'c', $ts );
        }
        // Try strtotime
        $ts = strtotime( $value );
        if ( $ts !== false ) {
            return date( 'c', $ts );
        }
        // Return as-is (best-effort)
        return (string) $value;
    }

    public static function normalize_to_timestamp( $value ) : int {
        if ( empty( $value ) ) return 0;
        if ( is_numeric( $value ) ) return intval( $value );
        $ts = strtotime( $value );
        return $ts === false ? 0 : intval( $ts );
    }

    /**
     * Field definitions for metabox/forms
     */
    public static function get_field_definitions() : array {
        return array(
            'start' => array( 'label'=>'Start Date/Time', 'meta'=>'_start_datetime', 'type'=>'datetime' ),
            'end'   => array( 'label'=>'End Date/Time', 'meta'=>'_end_datetime', 'type'=>'datetime' ),
            'location' => array( 'label'=>'Location', 'meta'=>'_dpro_event_location', 'type'=>'text' ),
            'capacity' => array( 'label'=>'Capacity', 'meta'=>'_dpro_event_capacity', 'type'=>'number' ),
            'price' => array( 'label'=>'Ticket Price', 'meta'=>'_dpro_event_ticket_price', 'type'=>'number' ),
        );
    }
}

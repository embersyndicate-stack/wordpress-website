<?php
if (!defined('ABSPATH')) exit;

if ( ! defined( 'ABSPATH' ) ) exit;

global $dpro_events_list_data;
$events = isset( $dpro_events_list_data ) ? $dpro_events_list_data : array();

// Ensure checkout assets are enqueued when this shortcode template is rendered
if ( class_exists('\DPRO\Shortcodes') ) {
    \DPRO\Shortcodes::instance()->enqueue_checkout_assets();
}
?>

// Defensive: ensure events is array
if ( ! is_array( $events ) ) {
    $events = array();
}

$visible_count = 5; // show first 5 cards by default
?>
<section class="dpro-events-list-wrap">
    <div class="dpro-events-list">
        
        if ( empty( $events ) ) :
            echo '<p class="dpro-no-events">No events found.</p>';
        else :
            foreach ( $events as $index => $event ) :
                $event_id = isset( $event['id'] ) ? intval( $event['id'] ) : 0;
                if ( ! $event_id ) continue;

                $title = esc_html( $event['title'] ?? get_the_title( $event_id ) );
                $link  = esc_url( get_permalink( $event_id ) );

                // Date/time formatting
                $start_meta = $event['_timestamp'] ?? get_post_meta( $event_id, '_dpro_event_start', true );
                $start_ts = 0;
                if ( is_numeric( $start_meta ) && intval( $start_meta ) ) {
                    $start_ts = intval( $start_meta );
                } elseif ( ! empty( $start_meta ) ) {
                    $ts = strtotime( $start_meta );
                    if ( $ts !== false ) $start_ts = intval( $ts );
                }
                $date_str = $start_ts ? date_i18n( 'F j, Y g:i A', $start_ts ) : '';
                $date_str = $start_ts ? date_i18n( 'F j, Y g:i A', $start_ts ) : '';

                // Featured image or fallback SVG
                $image_url = '';
                if ( has_post_thumbnail( $event_id ) ) {
                    $image_url = get_the_post_thumbnail_url( $event_id, 'medium' );
                } else {
                    $image_url = plugins_url( 'assets/img/default-ticket.svg', dirname( __DIR__ ) );
                }

                // --- NEW SECTION: Capacity and Tickets button logic ---
                $capacity = intval( get_post_meta( $event_id, '_dpro_event_capacity', true ) );
                $sold     = intval( get_post_meta( $event_id, '_dpro_ticket_sold', true ) );
                if ( $capacity > 150 ) {
                    $capacity = 150; // enforce max
                }
                ?>
                <article class="dpro-event-card" data-event-id=" echo esc_attr( $event_id ); ?>">
                    <div class="dpro-event-thumb">
                        <a href=" echo $link; ?>">
                            <img src=" echo esc_url( $image_url ); ?>" alt=" echo esc_attr( $title ); ?>">
                        </a>
                    </div>

                    <div class="dpro-event-details">
                        <h3 class="dpro-event-title">
                            <a href=" echo $link; ?>"> echo $title; ?></a>
                        </h3>
                         if ( $date_str ) : ?>
                            <div class="dpro-event-date"> echo esc_html( $date_str ); ?></div>
                         endif; ?>

                        <div class="dpro-event-actions">
                            <a class="dpro-btn dpro-view-btn" href=" echo $link; ?>">View</a>

                            
                            // Tickets button logic
                            if ( $capacity > 0 && $capacity <= 150 ) {
                                if ( $sold >= $capacity ) {
                                    echo '<a class="dpro-btn sold-out" href="#" aria-disabled="true">SOLD OUT</a>';
                                } else {
                                    echo '<a class="dpro-ticket-open dpro-btn" href="#" data-event-id="' . esc_attr( $event_id ) . '" data-event-id="' . esc_attr( $event_id ) . '">Tickets</a>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                </article>
                
            endforeach;
        endif;
        ?>
    </div>
</section>
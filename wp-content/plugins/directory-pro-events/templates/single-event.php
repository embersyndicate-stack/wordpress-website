<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( '\DPRO\Shortcodes' ) ) {
    \DPRO\Shortcodes::instance()->enqueue_checkout_assets();
}

global $post;
$post = $post instanceof WP_Post ? $post : get_post();

if ( ! $post ) {
    echo '<p>' . esc_html__( 'Event not found.', 'dpro-events' ) . '</p>';
    return;
}

$meta_candidates_start = array( 'event_start', '_dpro_event_start', '_start_datetime', '_event_start', 'event_date', 'start_date', '_event_date' );
$meta_candidates_end   = array( 'event_end', '_dpro_event_end', '_end_datetime', '_event_end', 'end_date', '_end_date' );
$venue_candidates      = array( 'event_venue', '_dpro_event_venue', '_event_location', 'venue' );
$capacity_candidates   = array( 'event_capacity', '_dpro_event_capacity', '_event_capacity', '_dpro_ticket_quota' );

$start_raw = '';
foreach ( $meta_candidates_start as $key ) {
    $value = get_post_meta( $post->ID, $key, true );
    if ( ! empty( $value ) ) {
        $start_raw = $value;
        break;
    }
}

$end_raw = '';
foreach ( $meta_candidates_end as $key ) {
    $value = get_post_meta( $post->ID, $key, true );
    if ( ! empty( $value ) ) {
        $end_raw = $value;
        break;
    }
}

$venue = '';
foreach ( $venue_candidates as $key ) {
    $value = get_post_meta( $post->ID, $key, true );
    if ( ! empty( $value ) ) {
        $venue = $value;
        break;
    }
}

$capacity = '';
foreach ( $capacity_candidates as $key ) {
    $value = get_post_meta( $post->ID, $key, true );
    if ( '' !== $value && null !== $value ) {
        $capacity = (int) $value;
        break;
    }
}

$start_ts = $start_raw ? ( is_numeric( $start_raw ) ? (int) $start_raw : strtotime( $start_raw ) ) : 0;
if ( ! $start_ts ) {
    $start_ts = (int) get_post_time( 'U', true, $post );
}

$end_ts = $end_raw ? ( is_numeric( $end_raw ) ? (int) $end_raw : strtotime( $end_raw ) ) : 0;

$featured_id  = get_post_thumbnail_id( $post );
$featured_url = $featured_id ? wp_get_attachment_image_url( $featured_id, 'large' ) : '';

$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 );
$categories = get_the_term_list( $post->ID, 'dpro_event_category', '', ', ' );
$author_name = get_the_author_meta( 'display_name', $post->post_author );
?>

<article id="post-<?php echo esc_attr( $post->ID ); ?>" <?php post_class( 'dpro-event-single' ); ?>>
    <header class="dpro-event-hero">
        <?php if ( $featured_url ) : ?>
            <div class="dpro-event-hero__media">
                <?php echo wp_get_attachment_image( $featured_id, 'large', false, array( 'class' => 'dpro-event-hero__image', 'alt' => esc_attr( get_the_title( $post ) ) ) ); ?>
            </div>
        <?php endif; ?>
        <div class="dpro-event-hero__content">
            <span class="dpro-event-hero__badge"><?php esc_html_e( 'Featured event', 'dpro-events' ); ?></span>
            <h1 class="dpro-event-title"><?php echo esc_html( get_the_title( $post ) ); ?></h1>
            <ul class="dpro-event-meta">
                <?php if ( $start_ts ) : ?>
                    <li>
                        <span class="dpro-event-meta__label"><?php esc_html_e( 'Starts', 'dpro-events' ); ?></span>
                        <span class="dpro-event-meta__value"><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $start_ts ) ); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ( $end_ts ) : ?>
                    <li>
                        <span class="dpro-event-meta__label"><?php esc_html_e( 'Ends', 'dpro-events' ); ?></span>
                        <span class="dpro-event-meta__value"><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end_ts ) ); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ( $venue ) : ?>
                    <li>
                        <span class="dpro-event-meta__label"><?php esc_html_e( 'Location', 'dpro-events' ); ?></span>
                        <span class="dpro-event-meta__value"><?php echo esc_html( $venue ); ?></span>
                    </li>
                <?php endif; ?>
            </ul>
            <?php if ( $excerpt ) : ?>
                <p class="dpro-event-excerpt"><?php echo esc_html( $excerpt ); ?></p>
            <?php endif; ?>
            <div class="dpro-event-hero__cta">
                <?php
                if ( has_action( 'dpro_render_ticket_button' ) ) {
                    do_action( 'dpro_render_ticket_button', $post->ID );
                } else {
                    echo '<a class="dpro-ticket-btn dpro-ticket-open" href="#" data-event-id="' . esc_attr( $post->ID ) . '">' . esc_html__( 'Reserve tickets', 'dpro-events' ) . '</a>';
                }
                ?>
            </div>
        </div>
    </header>

    <div class="dpro-event-body">
        <aside class="dpro-event-sidebar">
            <h2 class="dpro-event-sidebar__title"><?php esc_html_e( 'Event details', 'dpro-events' ); ?></h2>
            <ul class="dpro-event-details">
                <?php if ( $start_ts ) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e( 'Date', 'dpro-events' ); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html( date_i18n( get_option( 'date_format' ), $start_ts ) ); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ( $start_ts ) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e( 'Time', 'dpro-events' ); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html( date_i18n( get_option( 'time_format' ), $start_ts ) . ( $end_ts ? ' – ' . date_i18n( get_option( 'time_format' ), $end_ts ) : '' ) ); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ( $venue ) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e( 'Venue', 'dpro-events' ); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html( $venue ); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ( $capacity ) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e( 'Capacity', 'dpro-events' ); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html( number_format_i18n( $capacity ) ); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ( $author_name ) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e( 'Organiser', 'dpro-events' ); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html( $author_name ); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ( $categories ) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e( 'Categories', 'dpro-events' ); ?></span>
                        <span class="dpro-event-details__value"><?php echo wp_kses_post( $categories ); ?></span>
                    </li>
                <?php endif; ?>
            </ul>
            <?php do_action( 'dpro_event_single_sidebar', $post->ID ); ?>
        </aside>

        <section class="dpro-event-content">
            <?php echo wp_kses_post( apply_filters( 'the_content', $post->post_content ) ); ?>
            <div class="dpro-event-content__cta">
                <?php
                if ( has_action( 'dpro_render_ticket_button' ) ) {
                    do_action( 'dpro_render_ticket_button', $post->ID );
                } else {
                    echo '<a class="dpro-ticket-btn dpro-ticket-open" href="#" data-event-id="' . esc_attr( $post->ID ) . '">' . esc_html__( 'Get tickets', 'dpro-events' ) . '</a>';
                }
                ?>
            </div>
            <?php do_action( 'dpro_event_single_after_content', $post->ID ); ?>
        </section>
    </div>
</article>

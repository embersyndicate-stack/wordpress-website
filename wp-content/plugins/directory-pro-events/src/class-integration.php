<?php

declare(strict_types=1);

namespace DPRO;
if ( ! defined( 'ABSPATH' ) ) exit;


class Integration {
    private static $instance = null;
    public static function instance() {
        if ( self::$instance === null ) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        // Add an "Add Event" shortcut on listing pages (hook into listing content)

        add_action( 'dpro_listing_after_content', array( $this, 'maybe_render_add_event_button' ), 5, 1 );

        // When a listing is saved, ensure events linked to it have correct author (sync ownership)
        add_action( 'save_post', array( $this, 'maybe_sync_listing_owner' ), 10, 3 );

        // When a listing is deleted, delete/trash associated events
        add_action( 'before_delete_post', array( $this, 'maybe_delete_listing_events' ), 10, 1 );

        // Provide a helper to modify listing queries (search filter) when a special query var is present
        add_filter( 'pre_get_posts', array( $this, 'maybe_filter_listings_with_events' ) );

        // Expose a helper function via namespace: DPRO\Integration::get_events_for_listing()
    }

    /**
     * Show "Add Event" button on listing pages for users who can edit the listing.
     * Listing ID is passed by Directory Pro via the action parameter (we expect $listing_id).
     */
    public function maybe_render_add_event_button( $listing_id = 0 ) {
        if ( empty( $listing_id ) ) return;
        $listing = get_post( $listing_id );
        if ( ! $listing ) return;

        // capability: check if current user can edit the listing
        if ( ! current_user_can( 'edit_post', $listing_id ) ) return;

        // render a small button that opens the frontend dashboard and pre-fills listing_id via query var
        $url = add_query_arg( array( 'dpro_event_listing' => $listing_id ), home_url( '/' ) );
        // Note: Directory Pro themes can parse this query var to trigger modal; our front JS checks for dpro_event_listing on load.
        echo '<div class="dpro-listing-add-event"><a class="button dpro-add-event-button" href="'.esc_url( $url ).'">'.esc_html__( 'Add Event', 'dpro-events' ).'</a></div>';
    }

    /**
     * When a listing is saved, sync the author/owner to events associated via _listing_id meta.
     */
    public function maybe_sync_listing_owner( $post_id, $post, $update ) {
        // Only act on listing post type if detected; Directory Pro listing CPTs may differ.
        // We'll attempt to detect common listing post types: 'listing', 'dpro_listing', 'directory_listing', or allow site to filter expected listing post type.
        $listing_post_types = apply_filters( 'dpro_events_listing_post_types', array( 'listing', 'dpro_listing', 'directory_listing', 'listingpro' ) );
        if ( ! in_array( $post->post_type, $listing_post_types, true ) ) return;

        $owner_id = $post->post_author;
        // Query events with meta _listing_id == $post_id and update post_author
        $events = get_posts( array( 'post_type' => 'dpro_event', 'posts_per_page' => -1, 'meta_key' => '_listing_id', 'meta_value' => $post_id ) );
        if ( $events ) {
            foreach ( $events as $e ) {
                if ( (int) $e->post_author !== (int) $owner_id ) {
                    wp_update_post( array( 'ID' => $e->ID, 'post_author' => $owner_id ) );
                }
            }
        }
    }

    /**
     * When a listing is deleted, delete associated events to keep data in sync.
     */
    public function maybe_delete_listing_events( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) return;
        $listing_post_types = apply_filters( 'dpro_events_listing_post_types', array( 'listing', 'dpro_listing', 'directory_listing', 'listingpro' ) );
        if ( ! in_array( $post->post_type, $listing_post_types, true ) ) return;
        // Find and delete associated events
        $events = get_posts( array( 'post_type' => 'dpro_event', 'posts_per_page' => -1, 'meta_key' => '_listing_id', 'meta_value' => $post_id ) );
        if ( $events ) {
            foreach ( $events as $e ) {
                wp_delete_post( $e->ID, true );
            }
        }
    }

    /**
     * Helper to return events for a listing.
     */
    public static function get_events_for_listing( $listing_id, $args = array() ) {
        $defaults = array(
            'post_type' => 'dpro_event',
            'posts_per_page' => -1,
            'meta_key' => '_start_datetime',
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_query' => array( array( 'key' => '_listing_id', 'value' => $listing_id ) ),
        );
        $args = wp_parse_args( $args, $defaults );
        $args['meta_query'][] = array( 'key' => '_event_status', 'value' => 'approved' );
        return get_posts( $args );
    }

    /**
     * Optionally filter listing queries to only include listings that have approved upcoming events.
     * This looks for query var 'dpro_has_events' (true) and modifies the WP_Query accordingly.
     */
    public function maybe_filter_listings_with_events( $query ) {
        if ( ! $query || ! $query instanceof \WP_Query ) return $query;
        if ( is_admin() ) return $query;
        $has_events = $query->get( 'dpro_has_events' );
        if ( empty( $has_events ) ) return $query;
        global $wpdb;
        // Join wp_postmeta to find listings that have events (meta _listing_id pointing to listing ID)
        $meta_table = $wpdb->postmeta;
        $post_table = $wpdb->posts;
        // We'll restrict posts to those whose ID appears as _listing_id in dpro_event posts. Simpler approach: get IDs via a query then set post__in.
        $event_posts = get_posts( array( 'post_type' => 'dpro_event', 'posts_per_page' => -1, 'meta_query' => array( array( 'key' => '_event_status', 'value' => 'approved' ) ) ) );
        $listing_ids = array();
        foreach ( $event_posts as $ep ) {
            $lid = get_post_meta( $ep->ID, '_listing_id', true );
            if ( $lid ) $listing_ids[] = (int) $lid;
        }
        if ( empty( $listing_ids ) ) {
            // force no results
            $query->set( 'post__in', array( 0 ) );
            return $query;
        }
        $query->set( 'post__in', $listing_ids );
        return $query;
    }

} // class Integration

// Backward-compat helper function
if ( ! function_exists( 'dpro_get_events_for_listing' ) ) {
    function dpro_get_events_for_listing( $listing_id, $args = array() ) {
        return DPRO\Integration::get_events_for_listing( $listing_id, $args );
    }
}

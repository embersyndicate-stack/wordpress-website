<?php

declare(strict_types=1);

namespace DPRO;
if ( ! defined( 'ABSPATH' ) ) exit;

class CPT {
    private static $instance = null;
    public static function instance() {
        if ( self::$instance === null ) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action( 'init', array( $this, 'register_cpt' ) );
        // Sync dates when post is saved via admin/front-end
        add_action( 'save_post_dpro_event', array( $this, 'save_event_meta' ), 10, 3 );
    }
    public function register_cpt() {
        register_post_type( 'dpro_event', array(
            'labels' => array( 'name' => __( 'Events', 'dpro-events' ), 'singular_name' => __( 'Event', 'dpro-events' ) ),
            'public' => true,
            'has_archive' => true,
            'rewrite' => array( 'slug' => 'events' ),
            'supports' => array( 'title', 'editor', 'thumbnail', 'author', 'excerpt' ),
            'show_in_rest' => true,
        ) );
        register_taxonomy( 'dpro_event_category', 'dpro_event', array(
            'label' => __( 'Event Categories', 'dpro-events' ),
            'hierarchical' => true,
            'show_in_rest' => true,
        ) );

        if ( ! post_type_exists( 'dpro_ticket' ) ) {
            register_post_type( 'dpro_ticket', array(
                'labels' => array(
                    'name'          => __( 'Tickets', 'dpro-events' ),
                    'singular_name' => __( 'Ticket', 'dpro-events' ),
                ),
                'public'              => false,
                'show_ui'             => current_user_can( 'manage_options' ),
                'show_in_menu'        => false,
                'show_in_nav_menus'   => false,
                'show_in_admin_bar'   => false,
                'supports'            => array( 'title' ),
                'rewrite'             => false,
                'query_var'           => false,
                'capability_type'     => 'post',
                'publicly_queryable'  => false,
                'has_archive'         => false,
                'show_in_rest'        => false,
            ) );
        }

        if ( ! post_type_exists( 'dpro_ticket_order' ) ) {
            register_post_type( 'dpro_ticket_order', array(
                'labels' => array(
                    'name'          => __( 'Ticket Orders', 'dpro-events' ),
                    'singular_name' => __( 'Ticket Order', 'dpro-events' ),
                ),
                'public'              => false,
                'show_ui'             => current_user_can( 'manage_options' ),
                'show_in_menu'        => false,
                'show_in_nav_menus'   => false,
                'show_in_admin_bar'   => false,
                'supports'            => array( 'title' ),
                'rewrite'             => false,
                'query_var'           => false,
                'capability_type'     => 'post',
                'publicly_queryable'  => false,
                'has_archive'         => false,
                'show_in_rest'        => false,
            ) );
        }
    }

    /**
     * Save event meta and ensure date meta normalization.
     *
     * Hook: save_post_dpro_event
     */
    public function save_event_meta( $post_id, $post, $update ) {
        // verify autosave and permissions
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
        if ( wp_is_post_revision( $post_id ) ) return;
        if ( wp_is_post_autosave( $post_id ) ) return;

        // Only proceed for dpro_event post type
        if ( $post->post_type !== 'dpro_event' ) return;

        // Collect possible date inputs from POST (front-end form or admin metabox)
        $start = isset($_POST['event_start']) ? sanitize_text_field( wp_unslash($_POST['event_start']) ) : '';
        $end   = isset($_POST['event_end']) ? sanitize_text_field( wp_unslash($_POST['event_end']) ) : '';

        // If admin uses different meta keys, try to read existing meta to avoid wiping
        if ( empty($start) ) {
            $start = get_post_meta( $post_id, '_start_datetime', true ) ?: get_post_meta( $post_id, 'event_start', true );
        }
        if ( empty($end) ) {
            $end = get_post_meta( $post_id, '_end_datetime', true ) ?: get_post_meta( $post_id, 'event_end', true );
        }

        // Sync both primary and legacy keys
        Events::sync_event_dates( (int) $post_id, $start, $end );
    }

}

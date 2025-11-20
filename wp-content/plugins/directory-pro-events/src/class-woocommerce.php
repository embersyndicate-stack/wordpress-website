<?php
if (!defined('ABSPATH')) exit;

/**
 * DPRO WooCommerce Integration
 *
 * Provides helper functions to create a WooCommerce simple product for an event,
 * add it to cart, and redirect the user to checkout. This is a lightweight bridge
 * — for production you may want deeper mapping of ticket types, stock, variations.
 */

class DPRO_WooCommerce {
    public static function maybe_init() {
        // Only load if WooCommerce active
        if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
            // Hook purchase action to create product & redirect
            add_action( 'wp_ajax_dpro_ajax_create_wc_product', array( __CLASS__, 'ajax_create_wc_product' ) );
            add_action( 'wp_ajax_nopriv_dpro_ajax_create_wc_product', array( __CLASS__, 'ajax_create_wc_product' ) );
        }
    }

    /**
     * Create a simple WooCommerce product for an event and return checkout URL.
     * If a product already exists for the event (stored in post meta), reuse it.
     */
    public static function create_wc_product_for_event( $event_id ) {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return new WP_Error( 'woocommerce_missing', __( 'WooCommerce not active', 'dpro-events' ) );
        }

        $existing = get_post_meta( $event_id, '_dpro_wc_product_id', true );
        if ( $existing && get_post_status( $existing ) ) {
            return intval( $existing );
        }

        $title = get_the_title( $event_id ) . ' (Ticket)';
        $price = get_post_meta( $event_id, 'ticket_price', true );
        $price = $price ? $price : '0';

        $product = new WC_Product_Simple();
        $product->set_name( $title );
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'hidden' );
        $product->set_price( $price );
        $product->set_regular_price( $price );
        $product->set_manage_stock( false );
        $product_id = $product->save();

        if ( $product_id ) {
            update_post_meta( $event_id, '_dpro_wc_product_id', $product_id );
        }

        return $product_id ? intval( $product_id ) : new WP_Error( 'create_failed', __( 'Failed to create product', 'dpro-events' ) );
    }

    /**
     * AJAX endpoint: create product and return WC checkout URL with product added to cart.
     */
    public static function ajax_create_wc_product() {
        check_ajax_referer( 'dpro_events_nonce', 'security' );
        $event_id = isset( $_POST['event_id'] ) ? intval( $_POST['event_id'] ) : 0;
        $quantity = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 1;

        if ( ! $event_id ) {
            wp_send_json_error( array( 'message' => __( 'Missing event id', 'dpro-events' ) ) );
        }

        $product_id = self::create_wc_product_for_event( $event_id );
        if ( is_wp_error( $product_id ) ) {
            wp_send_json_error( array( 'message' => $product_id->get_error_message() ) );
        }

        // Add to cart (uses WC session/cookies)
        if ( ! WC()->cart ) {
            // Initialize cart
            wc_load_cart();
        }
        WC()->cart->add_to_cart( $product_id, $quantity );

        // Build checkout URL
        $checkout_url = wc_get_checkout_url();
        // Optionally append a parameter to identify the dpro order
        $checkout_url = add_query_arg( 'dpro_event', $event_id, $checkout_url );

        wp_send_json_success( array( 'checkout_url' => $checkout_url ) );
    }
}

add_action( 'plugins_loaded', array( 'DPRO_WooCommerce', 'maybe_init' ), 20 );

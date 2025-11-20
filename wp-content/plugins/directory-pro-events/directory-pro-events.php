<?php

declare(strict_types=1);

/**
 * Plugin Name: Directory Pro Events Add-On
 * Description: Event management and ticketing extension for Directory Pro.
 * Version: 4.1.0
 * Author: Your Name or Company
 * Text Domain: dpro-events
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DPRO_EVENTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DPRO_EVENTS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Simple autoloader for DPRO\ classes as a fallback.
 * This prevents fatal errors if a class file isn't explicitly required.
 * It tries to include src/class-{lowername}.php for classes in the DPRO namespace.
 */
spl_autoload_register( function( $class ) {
    // Only handle our namespace
    if ( 0 !== strpos( $class, 'DPRO\\' ) ) {
        return;
    }

    // Convert fully qualified class name to file path
    $short = str_replace( 'DPRO\\', '', $class );
    $file  = DPRO_EVENTS_DIR . 'src/class-' . strtolower( $short ) . '.php';

    if ( file_exists( $file ) ) {
        /** @noinspection PhpIncludeInspection */
        require_once $file;
    }
} );

/**
 * Core classes - explicitly require the main pieces we rely on.
 * Note: Events is required before Shortcodes so shortcodes can call Events safely.
 */
require_once DPRO_EVENTS_DIR . 'src/class-cpt.php';
require_once DPRO_EVENTS_DIR . 'src/class-rest.php';

// Ensure Events helper is included (this was missing and caused fatal errors).
if ( file_exists( DPRO_EVENTS_DIR . 'src/class-events.php' ) ) {
    require_once DPRO_EVENTS_DIR . 'src/class-events.php';
} else {
    // If the file is missing, we still continue; autoloader will attempt to load when class used.
    // Admin notice guarded by capability in admin context.
    add_action( 'admin_notices', function() {
        if ( current_user_can( 'manage_options' ) ) {
            echo '<div class="notice notice-error"><p><strong>Directory Pro Events:</strong> src/class-events.php is missing. Please restore the file so Events helper is available.</p></div>';
        }
    } );
}

require_once DPRO_EVENTS_DIR . 'src/class-shortcodes.php';
require_once DPRO_EVENTS_DIR . 'src/class-dashboard.php';
require_once DPRO_EVENTS_DIR . 'src/class-admin.php';
require_once DPRO_EVENTS_DIR . 'src/class-templates.php';
require_once DPRO_EVENTS_DIR . 'src/class-integration.php';
require_once DPRO_EVENTS_DIR . 'src/class-recurrence.php';
require_once DPRO_EVENTS_DIR . 'src/class-analytics.php';
require_once DPRO_EVENTS_DIR . 'src/class-webhooks.php';
require_once DPRO_EVENTS_DIR . 'src/class-api.php';
require_once DPRO_EVENTS_DIR . 'src/class-tickets.php';
require_once DPRO_EVENTS_DIR . 'src/class-notifications.php';
require_once DPRO_EVENTS_DIR . 'src/class-woocommerce.php';
require_once DPRO_EVENTS_DIR . 'src/class-ticket-renderer.php';

/**
 * Initialize plugin singletons / classes on plugins_loaded.
 */
function dpro_events_init() {
    if ( class_exists( 'DPRO\\CPT' ) ) {
        DPRO\CPT::instance();
    }
    if ( class_exists( 'DPRO\\REST' ) ) {
        DPRO\REST::instance();
    }
    if ( class_exists( 'DPRO\\Shortcodes' ) ) {
        DPRO\Shortcodes::instance();
    }
    if ( class_exists( 'DPRO\\Dashboard' ) ) {
        DPRO\Dashboard::instance();
    }
    if ( class_exists( 'DPRO\\Admin' ) ) {
        DPRO\Admin::instance();
    }
    if ( class_exists( 'DPRO\\Templates' ) ) {
        DPRO\Templates::instance();
    }
    if ( class_exists( 'DPRO\\Integration' ) ) {
        DPRO\Integration::instance();
    }
    // Ensure recurrence loaded and instantiated if class exists
    if ( class_exists( 'DPRO\\Recurrence' ) ) {
        if ( method_exists( 'DPRO\\Recurrence', 'instance' ) ) {
            DPRO\Recurrence::instance();
        }
    }
    if ( class_exists( 'DPRO\\Analytics' ) ) {
        DPRO\Analytics::instance();
    }
    if ( class_exists( 'DPRO\\Webhooks' ) ) {
        DPRO\Webhooks::instance();
    }
    if ( class_exists( 'DPRO\\ExternalAPI' ) ) {
        DPRO\ExternalAPI::instance();
    }
    if ( class_exists( 'DPRO\\Tickets' ) ) {
        DPRO\Tickets::instance();
    }
    if ( class_exists( 'DPRO\\Notifications' ) ) {
        DPRO\Notifications::instance();
    }
    if ( class_exists( 'DPRO\\Ticket_Renderer' ) ) {
        DPRO\Ticket_Renderer::instance();
    }
}
add_action( 'plugins_loaded', 'dpro_events_init' );

/**
 * Safe redirect helper
 */
if ( ! function_exists( 'dpro_safe_redirect' ) ) {
    function dpro_safe_redirect( $location ) {
        if ( ! headers_sent() ) {
            wp_redirect( $location );
            exit;
        }
        return false;
    }
}

/* ---------------------------------------------------------------------------
 * Frontend assets, calendar, and AJAX ticket purchase handlers
 * ---------------------------------------------------------------------------*/

/**
 * Register ticket order CPT (for storing simple orders created by the demo AJAX flow)
 */
add_action( 'init', 'dpro_register_ticket_order_cpt' );
function dpro_register_ticket_order_cpt() {
    if (post_type_exists('dpro_ticket_order')) {
        return;
    }
    $labels = array(
        'name'               => __( 'Ticket Orders', 'dpro-events' ),
        'singular_name'      => __( 'Ticket Order', 'dpro-events' ),
        'add_new_item'       => __( 'Add Ticket Order', 'dpro-events' ),
        'edit_item'          => __( 'Edit Ticket Order', 'dpro-events' ),
        'new_item'           => __( 'New Ticket Order', 'dpro-events' ),
        'view_item'          => __( 'View Ticket Order', 'dpro-events' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'capability_type'    => 'post',
        'supports'           => array( 'title' ),
        'has_archive'        => false,
    );

    register_post_type( 'dpro_ticket_order', $args );
}

/**
 * Enqueue frontend assets including FullCalendar CSS/JS and the plugin front script.
 */
add_action( 'wp_enqueue_scripts', 'dpro_enqueue_front_assets' );
function dpro_enqueue_front_assets() {
    $css_path = DPRO_EVENTS_URL . 'assets/css/front.css';
    if ( file_exists( DPRO_EVENTS_DIR . 'assets/css/front.css' ) ) {
        wp_enqueue_style( 'dpro-events-front', $css_path, array(), '4.1.0' );
    }

    $fc_css_path = DPRO_EVENTS_URL . 'assets/fullcalendar/main.min.css';
    $fc_js_path  = DPRO_EVENTS_URL . 'assets/fullcalendar/main.min.js';
    if ( file_exists( DPRO_EVENTS_DIR . 'assets/fullcalendar/main.min.css' ) ) {
        wp_enqueue_style( 'dpro-fullcalendar-css', $fc_css_path, array(), '6.1.0' );
    }
    if ( file_exists( DPRO_EVENTS_DIR . 'assets/fullcalendar/main.min.js' ) ) {
        wp_enqueue_script( 'dpro-fullcalendar-js', $fc_js_path, array(), '6.1.0', true );
    }

    $js_path = DPRO_EVENTS_URL . 'assets/js/front.js';
    if ( file_exists( DPRO_EVENTS_DIR . 'assets/js/front.js' ) ) {
        wp_enqueue_script( 'dpro-events-front', $js_path, array( 'jquery', 'dpro-fullcalendar-js' ), '4.1.0', true );

        wp_localize_script( 'dpro-events-front', 'DPRO_EVENTS_AJAX', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'dpro_events_nonce' ),
        ) );
    }
}

/* ---------------------------------------------------------------------------
 * AJAX endpoint: minimal ticket purchase/reservation (demo flow)
 * ---------------------------------------------------------------------------*/

add_action( 'wp_ajax_dpro_ajax_purchase_ticket', 'dpro_ajax_purchase_ticket' );
add_action( 'wp_ajax_nopriv_dpro_ajax_purchase_ticket', 'dpro_ajax_purchase_ticket' );

function dpro_ajax_purchase_ticket() {
    $nonce_field = isset( $_POST['security'] ) ? wp_unslash( $_POST['security'] ) : '';
    if ( ! wp_verify_nonce( $nonce_field, 'dpro_events_nonce' ) ) {
        wp_send_json_error( array( 'message' => __( 'Security check failed', 'dpro-events' ) ) );
    }

    $event_id    = isset( $_POST['event_id'] ) ? intval( $_POST['event_id'] ) : 0;
    $quantity    = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 1;
    $buyer_name  = isset( $_POST['buyer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['buyer_name'] ) ) : '';
    $buyer_email = isset( $_POST['buyer_email'] ) ? sanitize_email( wp_unslash( $_POST['buyer_email'] ) ) : '';

    if ( ! $event_id || ! $buyer_name || ! is_email( $buyer_email ) ) {
        wp_send_json_error( array( 'message' => __( 'Missing or invalid information', 'dpro-events' ) ) );
    }

    $order_post = array(
        'post_type'    => 'dpro_ticket_order',
        'post_title'   => sprintf( __( 'Ticket order: %s - %s', 'dpro-events' ), get_the_title( $event_id ), $buyer_name ),
        'post_status'  => 'publish',
        'post_content' => '',
    );

    $order_id = wp_insert_post( $order_post );

    if ( is_wp_error( $order_id ) || ! $order_id ) {
        wp_send_json_error( array( 'message' => __( 'Failed to create order', 'dpro-events' ) ) );
    }

    update_post_meta( $order_id, 'event_id', $event_id );
    update_post_meta( $order_id, 'quantity', $quantity );
    update_post_meta( $order_id, 'buyer_name', $buyer_name );
    update_post_meta( $order_id, 'buyer_email', $buyer_email );
    update_post_meta( $order_id, 'order_created', current_time( 'mysql' ) );

    $ticket_code = strtoupper( wp_generate_password( 8, false, false ) );
    update_post_meta( $order_id, 'ticket_code', $ticket_code );

    $subject = sprintf( __( 'Your tickets for %s', 'dpro-events' ), get_the_title( $event_id ) );
    $message  = sprintf( __( 'Hi %s,', 'dpro-events' ), $buyer_name ) . "\n\n";
    $message .= sprintf( __( 'Thanks — we have reserved %d ticket(s) for %s.', 'dpro-events' ), $quantity, get_the_title( $event_id ) ) . "\n\n";
    $message .= sprintf( __( 'Ticket code: %s', 'dpro-events' ), $ticket_code ) . "\n\n";
    $message .= __( 'Show this email at the door. Thank you!', 'dpro-events' ) . "\n\n";

    $mail_sent = wp_mail( $buyer_email, $subject, $message );

    wp_send_json_success( array(
        'message'  => __( 'Your tickets have been reserved — a confirmation email has been sent (check spam).', 'dpro-events' ),
        'order_id' => $order_id,
        'ticket_code' => $ticket_code,
    ) );
}

/* ---------------------------------------------------------------------------
 * Admin convenience: ensure plugin assets are available (optional)
 * ---------------------------------------------------------------------------*/

add_action( 'admin_notices', 'dpro_check_assets_warning' );
function dpro_check_assets_warning() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        $missing = array();
        if ( ! file_exists( DPRO_EVENTS_DIR . 'assets/css/front.css' ) ) {
            $missing[] = 'assets/css/front.css';
        }
        if ( ! file_exists( DPRO_EVENTS_DIR . 'assets/js/front.js' ) ) {
            $missing[] = 'assets/js/front.js';
        }
        if ( ! file_exists( DPRO_EVENTS_DIR . 'assets/fullcalendar/main.min.css' ) ) {
            $missing[] = 'assets/fullcalendar/main.min.css';
        }
        if ( ! file_exists( DPRO_EVENTS_DIR . 'assets/fullcalendar/main.min.js' ) ) {
            $missing[] = 'assets/fullcalendar/main.min.js';
        }
        if ( ! empty( $missing ) ) {
            $msg = sprintf( __( 'Directory Pro Events: Missing asset(s): %s. Please ensure these files exist in the plugin assets folder.', 'dpro-events' ), implode( ', ', $missing ) );
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
        }
    }
}



/**
 * Universal AJAX fallback for loading checkout/seatmap when REST fails.
 * Returns the same payload as the REST seatmap endpoint.
 */
if ( ! function_exists( 'dpro_ajax_load_checkout' ) ) {
    add_action( 'wp_ajax_dpro_load_checkout', 'dpro_ajax_load_checkout' );
    add_action( 'wp_ajax_nopriv_dpro_load_checkout', 'dpro_ajax_load_checkout' );
    function dpro_ajax_load_checkout() {
        if ( empty( $_REQUEST['event_id'] ) ) {
            wp_send_json( array( 'success' => false, 'error' => 'missing_event_id' ) );
        }
        $event_id = intval( $_REQUEST['event_id'] );
        if ( class_exists('\DPRO\Checkout') && method_exists('\DPRO\Checkout', 'get_seatmap') ) {
            // Build a REST request object to pass through to the existing method
            try {
                $req = new \WP_REST_Request('GET');
                $req->set_param('id', $event_id);
                $resp = \DPRO\Checkout::instance()->get_seatmap( $req );
                if ( $resp instanceof \WP_REST_Response ) {
                    wp_send_json( $resp->get_data() );
                } else {
                    wp_send_json( array( 'success' => false, 'error' => 'no_response_from_seatmap' ) );
                }
            } catch ( \Throwable $e ) {
                wp_send_json( array( 'success' => false, 'error' => 'exception', 'message' => $e->getMessage() ) );
            }
        } else {
            wp_send_json( array( 'success' => false, 'error' => 'no_checkout_class' ) );
        }
    }
}



/** Admin-ajax fallback for checkout purchase (expects POST 'payload' JSON) */
add_action('wp_ajax_nopriv_dpro_submit_purchase', function(){
    $p = isset($_POST['payload']) ? json_decode(stripslashes($_POST['payload']), true) : null;
    if(!$p) { wp_send_json(array('success'=>false,'error'=>'invalid_payload')); }
    if ( class_exists('\DPRO\Checkout') ) {
        $ch = \DPRO\Checkout::instance();
        try {
            // emulate REST create_order by building a WP_REST_Request
            $req = new WP_REST_Request('POST');
            $req->set_body_params(array(
                'attendees' => $p['attendees'] ?? array(),
                'seats' => $p['seats'] ?? array(),
                'selection' => $p['selection'] ?? array(),
                'buyer_name' => $p['buyer_name'] ?? '',
                'buyer_email' => $p['buyer_email'] ?? '',
            ));
            $req->set_param('id', intval($p['event_id'] ?? 0));
            $res = $ch->create_order($req);
            if ( $res instanceof WP_REST_Response ) {
                $data = $res->get_data();
                wp_send_json( $data );
            } else {
                wp_send_json( $res );
            }
        } catch ( Exception $e ) {
            wp_send_json(array('success'=>false,'error'=>'exception','detail'=>$e->getMessage()));
        }
    } else {
        wp_send_json(array('success'=>false,'error'=>'no_checkout'));
    }
});

// dpro_dashboard_includes_loaded - include dashboard helpers
if ( file_exists( plugin_dir_path(__FILE__) . '/includes/dashboard-enqueue.php' ) ) {
    require_once plugin_dir_path(__FILE__) . '/includes/dashboard-enqueue.php';
}
if ( file_exists( plugin_dir_path(__FILE__) . '/includes/dashboard-ajax.php' ) ) {
    require_once plugin_dir_path(__FILE__) . '/includes/dashboard-ajax.php';
}
if ( file_exists( plugin_dir_path(__FILE__) . '/includes/class-user-payments.php' ) ) {
    require_once plugin_dir_path(__FILE__) . '/includes/class-user-payments.php';
}

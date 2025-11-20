<?php

declare(strict_types=1);

namespace DPRO;
if ( ! defined( 'ABSPATH' ) ) exit;


class Notifications {
    private static $instance = null;
    public static function instance() {
        if ( self::$instance === null ) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action( 'dpro_event_status_changed', array( $this, 'maybe_schedule_reminder' ), 10, 2 );
        add_action( 'dpro_events_send_reminder', array( $this, 'send_reminder' ), 10, 1 );
        // If events are saved directly, we also schedule based on meta
        add_action( 'save_post_dpro_event', array( $this, 'maybe_schedule_on_save' ), 20, 3 );
    }

    public static function send_ticket_email( $target, array $context = array() ) {
        $post = get_post( $target );
        if ( ! $post ) {
            return false;
        }
        if ( $post->post_type === 'dpro_ticket_order' ) {
            return self::send_order_email( $post->ID, $context );
        }
        if ( $post->post_type === 'dpro_ticket' ) {
            return self::send_single_ticket_email( $post->ID );
        }
        return false;
    }

    // Schedule reminder when event is approved
    public function maybe_schedule_reminder( $post_id, $new_status ) {
        if ( $new_status !== 'approved' ) return;
        $start = get_post_meta( $post_id, '_start_datetime', true );
        if ( ! $start ) return;
        $ts = strtotime( $start );
        if ( ! $ts ) return;
        $offsets_raw = get_option( 'dpro_reminder_offsets', '1440' );
        $offsets = array();
        foreach ( explode( ',', $offsets_raw ) as $o ) { $o = trim($o); if ( $o === '' ) continue; $offsets[] = intval($o); }
        foreach ( $offsets as $minutes ) { $reminder_ts = $ts - ( intval($minutes) * 60 ); if ( $reminder_ts <= time() ) continue; wp_schedule_single_event( $reminder_ts, 'dpro_events_send_reminder', array( $post_id ) ); }
        // end scheduling
        if ( $reminder_ts <= time() ) return; // past
        wp_schedule_single_event( $reminder_ts, 'dpro_events_send_reminder', array( $post_id ) );
    }

    // On save, if status is approved schedule (covers admin edits)
    public function maybe_schedule_on_save( $post_id, $post, $update ) {
        $status = get_post_meta( $post_id, '_event_status', true );
        if ( $status === 'approved' ) {
            do_action( 'dpro_event_status_changed', $post_id, 'approved' );
        }
    }

    public function send_reminder( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) return;
        $owner = get_userdata( $post->post_author );
        $subject = sprintf( 'Reminder: %s is happening soon', get_the_title( $post_id ) );
        $message = 'This is a reminder that your event "' . get_the_title( $post_id ) . '" will start on ' . get_post_meta( $post_id, '_start_datetime', true ) . '.';
        if ( $owner && $owner->user_email ) {
            wp_mail( $owner->user_email, $subject, $message );
        }
        // send to attendees (if emails saved)
        $att = get_post_meta( $post_id, '_attendee_emails', true );
        if ( is_array( $att ) ) {
            foreach ( $att as $email ) {
                wp_mail( $email, 'Reminder: ' . get_the_title( $post_id ), 'The event you registered for is happening soon: ' . get_post_meta( $post_id, '_start_datetime', true ) );
            }
        }
    }

    private static function send_order_email( int $order_id, array $context = array() ) {
        $buyer_email = sanitize_email( get_post_meta( $order_id, '_buyer_email', true ) );
        if ( ! $buyer_email ) {
            return false;
        }
        $buyer_name = sanitize_text_field( get_post_meta( $order_id, '_buyer_name', true ) );
        $event_id   = intval( get_post_meta( $order_id, '_event_id', true ) );
        $event_title = $event_id ? get_the_title( $event_id ) : '';
        $event_date_raw = $event_id ? get_post_meta( $event_id, '_start_datetime', true ) : '';
        $event_date = $event_date_raw ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $event_date_raw ) ) : '';

        $download = isset( $context['download'] ) ? esc_url_raw( $context['download'] ) : '';
        if ( ! $download ) {
            $token = get_post_meta( $order_id, '_ticket_download_token', true );
            if ( $token ) {
                $download = add_query_arg(
                    array(
                        'dpro_ticket_download' => $order_id,
                        'token' => $token,
                    ),
                    home_url( '/' )
                );
            }
        }

        $tickets = array();
        if ( class_exists( '\\DPRO\\Tickets' ) ) {
            try {
                $tickets = \DPRO\Tickets::instance()->get_order_tickets( $order_id );
            } catch ( \Throwable $throwable ) {
                $tickets = array();
            }
        }

        $greeting_name = $buyer_name ?: __( 'there', 'dpro-events' );
        $subject = $event_title ? sprintf( __( 'Your tickets for %s', 'dpro-events' ), $event_title ) : __( 'Your tickets are ready', 'dpro-events' );

        $body  = '<p>' . sprintf( esc_html__( 'Hi %s,', 'dpro-events' ), esc_html( $greeting_name ) ) . '</p>';
        $body .= '<p>' . esc_html__( 'Thanks for your order! Here are your ticket details:', 'dpro-events' ) . '</p>';
        if ( $event_title ) {
            $body .= '<p>' . sprintf( esc_html__( 'Event: %s', 'dpro-events' ), esc_html( $event_title ) ) . '</p>';
        }
        if ( $event_date ) {
            $body .= '<p>' . sprintf( esc_html__( 'Date: %s', 'dpro-events' ), esc_html( $event_date ) ) . '</p>';
        }
        if ( ! empty( $tickets ) ) {
            $body .= '<ul>';
            foreach ( $tickets as $ticket ) {
                $parts = array();
                $parts[] = $ticket['name'] ?? __( 'Guest', 'dpro-events' );
                if ( ! empty( $ticket['title'] ) ) {
                    $parts[] = $ticket['title'];
                }
                if ( ! empty( $ticket['seat'] ) ) {
                    $parts[] = sprintf( __( 'Seat %s', 'dpro-events' ), $ticket['seat'] );
                }
                $body .= '<li>' . esc_html( implode( ' — ', array_filter( array_map( 'sanitize_text_field', $parts ) ) ) ) . '</li>';
            }
            $body .= '</ul>';
        }
        if ( $download ) {
            $body .= '<p><a href="' . esc_url( $download ) . '">' . esc_html__( 'Download your tickets', 'dpro-events' ) . '</a></p>';
        }
        $body .= '<p>' . esc_html__( 'We look forward to seeing you!', 'dpro-events' ) . '</p>';

        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        $attachments = array();
        $temp_files = array();

        if (class_exists('\\DPRO\\Ticket_Renderer')) {
            try {
                $renderer = \DPRO\Ticket_Renderer::instance();
                $context = $renderer->get_order_context($order_id);
                if ($context) {
                    $pdf = $renderer->render_pdf($context);
                    if ($pdf) {
                        if (!function_exists('wp_tempnam')) {
                            require_once ABSPATH . 'wp-admin/includes/file.php';
                        }
                        $temp = wp_tempnam('dpro-ticket-' . $order_id);
                        if ($temp && file_put_contents($temp, $pdf) !== false) {
                            $attachments[] = $temp;
                            $temp_files[] = $temp;
                        }
                    }
                }
            } catch (\Throwable $exception) {
                // Continue without attachments on failure
            }
        }

        $sent = wp_mail( $buyer_email, $subject, $body, $headers, $attachments );

        foreach ( $temp_files as $file ) {
            if ( $file && file_exists( $file ) ) {
                @unlink( $file );
            }
        }

        return $sent;
    }

    private static function send_single_ticket_email( int $ticket_id ) {
        $email = sanitize_email( get_post_meta( $ticket_id, '_ticket_email', true ) );
        if ( ! $email ) {
            return false;
        }
        $event_id = intval( get_post_meta( $ticket_id, '_ticket_event_id', true ) );
        $event_title = $event_id ? get_the_title( $event_id ) : '';
        $name = sanitize_text_field( get_post_meta( $ticket_id, '_ticket_name', true ) );
        $seat = sanitize_text_field( get_post_meta( $ticket_id, '_ticket_seat', true ) );

        $subject = $event_title ? sprintf( __( 'Your ticket for %s', 'dpro-events' ), $event_title ) : __( 'Your event ticket', 'dpro-events' );
        $body  = '<p>' . sprintf( esc_html__( 'Hi %s,', 'dpro-events' ), esc_html( $name ?: __( 'there', 'dpro-events' ) ) ) . '</p>';
        if ( $event_title ) {
            $body .= '<p>' . sprintf( esc_html__( 'Event: %s', 'dpro-events' ), esc_html( $event_title ) ) . '</p>';
        }
        if ( $seat ) {
            $body .= '<p>' . sprintf( esc_html__( 'Seat: %s', 'dpro-events' ), esc_html( $seat ) ) . '</p>';
        }
        $body .= '<p>' . esc_html__( 'Show this email at the entrance to be admitted.', 'dpro-events' ) . '</p>';

        return wp_mail( $email, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
    }
}

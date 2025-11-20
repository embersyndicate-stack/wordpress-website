<?php
/**
 * Plugin Name: Shell Knob StayHere Resorts
 * Plugin URI:  https://example.com/
 * Description: Multi-tenant resort booking platform with user dashboards, analytics, and a Stay Here checkout.
 * Version:     1.0.0
 * Author:      Shell Knob Collective
 * Author URI:  https://example.com/
 * License:     GPL-2.0-or-later
 * Text Domain: stayhere-resorts
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-resort-booking.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-resort-permissions.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-resort-rest.php';

Resort_Booking_Plugin::instance();
Resort_Booking_Permissions::instance();
Resort_Booking_REST::instance();

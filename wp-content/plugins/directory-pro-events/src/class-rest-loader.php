<?php

declare(strict_types=1);

// Ensure iCal route is registered after REST class loads
add_action( 'rest_api_init', function() {
    if ( class_exists( 'DPRO\REST' ) ) {
        $inst = DPRO\REST::instance();
        if ( method_exists( $inst, 'register_ical_route' ) ) $inst->register_ical_route();
    }
} );

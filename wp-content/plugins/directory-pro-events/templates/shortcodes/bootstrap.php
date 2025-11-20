<?php
/**
 * Bootstrap file for Directory Pro Events tests.
 */
$_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: '/tmp/wordpress-tests-lib';
if ( ! file_exists( $_tests_dir . '/includes/bootstrap.php' ) ) {
    echo "WordPress tests not found in $_tests_dir
";
    exit(1);
}

require_once $_tests_dir . '/includes/functions.php';

tests_add_filter( 'muplugins_loaded', function () {
    require dirname( __DIR__ ) . '/directory-pro-events.php';
} );

require $_tests_dir . '/includes/bootstrap.php';

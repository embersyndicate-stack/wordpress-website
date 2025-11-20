<?php
/**
 * Plugin Name: CH12 React Frontend Theme
 * Description: Provides a React-powered layout shell and shared styling for the Chamber Hub frontend experience.
 * Author: OpenAI ChatGPT
 * Version: 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'ch12_react_theme_register_assets' ) ) {
    /**
     * Register React layout assets that can be enqueued by templates or shortcodes.
     */
    function ch12_react_theme_register_assets() {
        static $registered = false;

        if ( $registered ) {
            return;
        }

        $base_url = plugin_dir_url( __FILE__ ) . 'build/';
        $version  = '0.1.0';

        wp_register_style(
            'ch12-react-dashboard',
            $base_url . 'dashboard.css',
            array(),
            $version
        );

        wp_register_script(
            'ch12-react-dashboard',
            $base_url . 'dashboard.js',
            array( 'wp-element' ),
            $version,
            true
        );

        $registered = true;
    }
}

add_action( 'init', 'ch12_react_theme_register_assets' );
add_action( 'wp_enqueue_scripts', 'ch12_react_theme_register_assets' );
add_action( 'admin_enqueue_scripts', 'ch12_react_theme_register_assets' );
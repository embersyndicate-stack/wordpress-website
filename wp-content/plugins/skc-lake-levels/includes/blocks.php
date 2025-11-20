<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
global $skc_full_plugin;

/* Weathercode -> icon helper */
function skc_weathercode_to_icon_url( $code ) {
    $base = plugins_url( '../assets/icons', __FILE__ );
    $map = array(
        0   => 'clear.svg',
        1   => 'partly_cloudy.svg',
        2   => 'partly_cloudy.svg',
        3   => 'cloudy.svg',
        45  => 'fog.svg',
        48  => 'fog.svg',
        51  => 'drizzle.svg',
        53  => 'drizzle.svg',
        55  => 'drizzle.svg',
        61  => 'rain.svg',
        63  => 'rain.svg',
        65  => 'rain.svg',
        71  => 'snow.svg',
        73  => 'snow.svg',
        75  => 'snow.svg',
        80  => 'rain_shower.svg',
        81  => 'rain_shower.svg',
        82  => 'rain_shower.svg',
        95  => 'thunder.svg',
    );
    $file = isset( $map[ $code ] ) ? $map[ $code ] : 'cloudy.svg';
    return $base . '/' . $file;
}

/* 7-day fetch helper */
function skc_fetch_7day_forecast( $lat, $lon ) {
    $params = array(
        'latitude' => floatval( $lat ),
        'longitude' => floatval( $lon ),
        'daily' => 'temperature_2m_max,temperature_2m_min,precipitation_sum,weathercode',
        'timezone' => 'auto',
        'temperature_unit' => 'fahrenheit',
    );
    $api = add_query_arg( $params, 'https://api.open-meteo.com/v1/forecast' );

    $api_host = parse_url( $api, PHP_URL_HOST );
    $site_host = parse_url( home_url(), PHP_URL_HOST );
    if ( $api_host === $site_host ) {
        return new WP_Error( 'invalid_host', 'Refusing to fetch from same host' );
    }

    $resp = wp_remote_get( $api, array( 'timeout' => 10 ) );
    if ( is_wp_error( $resp ) ) {
        return $resp;
    }
    $code = wp_remote_retrieve_response_code( $resp );
    if ( $code !== 200 ) {
        return new WP_Error( 'http_error', 'HTTP error ' . $code );
    }
    $body = wp_remote_retrieve_body( $resp );
    $data = json_decode( $body, true );
    if ( ! $data || ! is_array( $data ) ) {
        return new WP_Error( 'weather_parse', 'Unable to parse Open-Meteo JSON' );
    }
    return $data;
}

/* Render combined card (use existing shortcode if present) */
function skc_render_weather_lake_card( $attrs = array(), $content = '' ) {
    if ( shortcode_exists( 'skc_weather_lake' ) ) {
        return do_shortcode( '[skc_weather_lake]' );
    }

    $show = isset( $attrs['show'] ) ? sanitize_text_field( $attrs['show'] ) : 'weather,lake,floodpool';

    wp_enqueue_script( 'skc-frontend' );

    return '<div class="skc-frontend-root" data-component="weatherLake" data-show="' . esc_attr( $show ) . '"></div>';
}

/* Render 7-day forecast with caching (3 hours) */
function skc_render_weather_7day( $attrs = array(), $content = '' ) {
    $days = isset( $attrs['days'] ) ? absint( $attrs['days'] ) : 7;
    if ( $days < 1 ) {
        $days = 7;
    }

    wp_enqueue_script( 'skc-frontend' );

    return '<div class="skc-frontend-root" data-component="forecast" data-days="' . esc_attr( $days ) . '"></div>';
}

/* Register blocks + shortcode wrapper */
function skc_register_dynamic_blocks_and_shortcodes() {
    if ( function_exists( 'register_block_type' ) ) {
        register_block_type( 'skc/weather-lake-card', array(
            'render_callback' => 'skc_render_weather_lake_card',
            'attributes' => array(),
        ) );
        register_block_type( 'skc/weather-7-day', array(
            'render_callback' => 'skc_render_weather_7day',
            'attributes' => array(),
        ) );

        wp_register_style( 'skc-blocks-style', plugins_url( '../assets/css/skc-lake-blocks.css', __FILE__ ), array(), '1.0' );
        wp_enqueue_style( 'skc-blocks-style' );
    }

    add_shortcode( 'skc_weather_7day', function($atts){
        return skc_render_weather_7day( (array)$atts, '' );
    } );
}
add_action( 'init', 'skc_register_dynamic_blocks_and_shortcodes' );
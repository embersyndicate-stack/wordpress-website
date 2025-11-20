<?php
/**
 * Handles redirect tracking and analytics logging.
 *
 * @package ChamberLink
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ChamberLink_Tracking {

    /**
     * Maybe redirect a short URL if detected.
     */
    public static function maybe_redirect() {
        $slug = get_query_var( 'chamberlink_slug' );

        if ( empty( $slug ) ) {
            $slug = get_query_var( 'shortcoder_slug' );
        }

        if ( empty( $slug ) ) {
            return;
        }

        $slug = sanitize_title( $slug );

        if ( empty( $slug ) ) {
            return;
        }

        $link = self::get_link_by_slug( $slug );

        if ( ! $link ) {
            status_header( 404 );
            nocache_headers();
            echo esc_html__( 'Short link not found.', 'chamberlink' );
            exit;
        }

        if ( ! empty( $link->expires_at ) && time() > strtotime( $link->expires_at . ' UTC' ) ) {
            status_header( 410 );
            nocache_headers();
            echo esc_html__( 'This short link has expired.', 'chamberlink' );
            exit;
        }

        $destination = self::resolve_destination( $link );

        if ( ! $destination ) {
            status_header( 404 );
            nocache_headers();
            echo esc_html__( 'Destination URL not available.', 'chamberlink' );
            exit;
        }

        $target_url = self::apply_utm_parameters( $destination['url'], $link->utm_params );

        self::log_click( $link, $destination['label'] );

        wp_redirect( $target_url, empty( $destination['label'] ) ? 301 : 302 );
        exit;
    }

    /**
     * Retrieve a link by slug.
     *
     * @param string $slug Slug.
     *
     * @return object|null
     */
    private static function get_link_by_slug( $slug ) {
        global $wpdb;

        $links_table = $wpdb->prefix . 'chamberlink_links';

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $links_table WHERE slug = %s", $slug ) );
    }

    /**
     * Log a click for the provided link.
     *
     * @param object $link    Link object.
     * @param string $variant Variant label.
     */
    private static function log_click( $link, $variant = '' ) {
        global $wpdb;

        $clicks_table = $wpdb->prefix . 'chamberlink_clicks';

        $referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
        $ip_address = self::get_ip_address();
        $country    = self::get_country_code();

        $wpdb->insert(
            $clicks_table,
            [
                'link_id'    => $link->id,
                'clicked_at' => current_time( 'mysql', true ),
                'referer'    => $referer,
                'user_agent' => $user_agent,
                'ip_address' => $ip_address,
                'country'    => $country,
                'variant'    => $variant,
            ],
            [ '%d', '%s', '%s', '%s', '%s', '%s', '%s' ]
        );
    }

    /**
     * Resolve the destination URL, taking A/B testing into account.
     *
     * @param object $link Link object.
     *
     * @return array|null
     */
    private static function resolve_destination( $link ) {
        $variants = self::decode_variants( $link->variant_urls );

        $pool = [
            [
                'url'    => $link->target_url,
                'label'  => '',
                'weight' => 1,
            ],
        ];

        foreach ( $variants as $variant ) {
            if ( empty( $variant['url'] ) ) {
                continue;
            }

            $pool[] = [
                'url'    => $variant['url'],
                'label'  => $variant['label'],
                'weight' => $variant['weight'] > 0 ? $variant['weight'] : 1,
            ];
        }

        if ( empty( $pool ) ) {
            return null;
        }

        $total_weight = array_sum( wp_list_pluck( $pool, 'weight' ) );
        if ( $total_weight <= 0 ) {
            $total_weight = count( $pool );
        }

        $threshold = wp_rand( 1, max( 1, (int) round( $total_weight * 100 ) ) );
        $running   = 0;

        foreach ( $pool as $entry ) {
            $running += (int) round( $entry['weight'] * 100 );
            if ( $threshold <= $running ) {
                return $entry;
            }
        }

        return $pool[0];
    }

    /**
     * Append configured UTM parameters to a destination URL.
     *
     * @param string     $url      Base URL.
     * @param string|nil $utm_json Stored JSON string.
     *
     * @return string
     */
    private static function apply_utm_parameters( $url, $utm_json ) {
        if ( empty( $utm_json ) ) {
            return $url;
        }

        $params = json_decode( $utm_json, true );
        if ( ! is_array( $params ) || empty( $params ) ) {
            return $url;
        }

        $query_args = [];
        foreach ( $params as $key => $value ) {
            if ( empty( $value ) ) {
                continue;
            }
            $query_args[ $key ] = $value;
        }

        if ( empty( $query_args ) ) {
            return $url;
        }

        return add_query_arg( $query_args, $url );
    }

    /**
     * Try to detect the visitor IP address.
     *
     * @return string
     */
    private static function get_ip_address() {
        $keys = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'REMOTE_ADDR',
        ];

        foreach ( $keys as $key ) {
            if ( empty( $_SERVER[ $key ] ) ) {
                continue;
            }

            $ip_list = explode( ',', wp_unslash( $_SERVER[ $key ] ) );
            $ip      = trim( $ip_list[0] );

            if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                return $ip;
            }
        }

        return '';
    }

    /**
     * Attempt to resolve a country code from known headers.
     *
     * @return string
     */
    private static function get_country_code() {
        $possible_headers = [ 'HTTP_CF_IPCOUNTRY', 'HTTP_X_APPENGINE_COUNTRY', 'HTTP_X_COUNTRY_CODE' ];

        foreach ( $possible_headers as $header ) {
            if ( ! empty( $_SERVER[ $header ] ) ) {
                return strtoupper( sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
            }
        }

        return '';
    }

    /**
     * Decode stored variants JSON for tracking context.
     *
     * @param string $value Stored JSON.
     *
     * @return array
     */
    private static function decode_variants( $value ) {
        if ( empty( $value ) ) {
            return [];
        }

        $decoded = json_decode( $value, true );
        if ( ! is_array( $decoded ) ) {
            return [];
        }

        return array_map(
            function ( $variant ) {
                return [
                    'url'    => isset( $variant['url'] ) ? $variant['url'] : '',
                    'label'  => isset( $variant['label'] ) ? $variant['label'] : '',
                    'weight' => isset( $variant['weight'] ) ? (float) $variant['weight'] : 1,
                ];
            },
            $decoded
        );
    }
}


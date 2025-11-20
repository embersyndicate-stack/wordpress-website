<?php
/**
 * Handles plugin activation/deactivation lifecycle.
 *
 * @package ChamberLink
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ChamberLink_Activator {

    /**
     * Run on activation.
     */
    public static function activate() {
        self::create_tables();
        self::maybe_seed_settings();
        flush_rewrite_rules();
    }

    /**
     * Run on deactivation.
     */
    public static function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Create database tables required for the plugin.
     */
    private static function create_tables() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $links_table   = $wpdb->prefix . 'chamberlink_links';
        $clicks_table  = $wpdb->prefix . 'chamberlink_clicks';
        $pages_table   = $wpdb->prefix . 'chamberlink_pages';
        $qr_codes_table = $wpdb->prefix . 'chamberlink_qr_codes';

        $links_sql = "CREATE TABLE $links_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            slug varchar(200) NOT NULL,
            target_url text NOT NULL,
            title varchar(255) DEFAULT '' NOT NULL,
            domain varchar(255) DEFAULT '' NOT NULL,
            utm_params longtext,
            notes longtext,
            variant_urls longtext,
            expires_at datetime DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY expires_at (expires_at),
            UNIQUE KEY slug (slug)
        ) $charset_collate;";

        $clicks_sql = "CREATE TABLE $clicks_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            link_id bigint(20) unsigned NOT NULL,
            clicked_at datetime NOT NULL,
            referer text,
            user_agent text,
            ip_address varchar(100) DEFAULT '' NOT NULL,
            country varchar(10) DEFAULT '' NOT NULL,
            variant varchar(190) DEFAULT '' NOT NULL,
            PRIMARY KEY  (id),
            KEY link_id (link_id),
            KEY clicked_at (clicked_at),
            KEY variant (variant(64))
        ) $charset_collate;";

        $pages_sql = "CREATE TABLE $pages_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            title varchar(255) NOT NULL,
            slug varchar(200) NOT NULL,
            design longtext NOT NULL,
            short_link_id bigint(20) unsigned DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug),
            KEY user_id (user_id),
            KEY short_link_id (short_link_id)
        ) $charset_collate;";

        $qr_codes_sql = "CREATE TABLE $qr_codes_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            link_id bigint(20) unsigned DEFAULT NULL,
            url text NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY link_id (link_id)
        ) $charset_collate;";

        dbDelta( $links_sql );
        dbDelta( $clicks_sql );
        dbDelta( $pages_sql );
        dbDelta( $qr_codes_sql );
    }

    /**
     * Seed default settings if none exist.
     */
    private static function maybe_seed_settings() {
        $defaults = [
            'domains'   => [ home_url() ],
            'base_path' => 'go',
            'auto_slug' => true,
        ];

        $settings = get_option( 'chamberlink_settings', [] );

        if ( empty( $settings ) ) {
            update_option( 'chamberlink_settings', $defaults );
        }
    }

    /**
     * Ensure the database schema is up-to-date for existing installs.
     */
    public static function maybe_upgrade_schema() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        self::maybe_migrate_legacy_options();
        self::maybe_migrate_legacy_tables();

        $links_table     = $wpdb->prefix . 'chamberlink_links';
        $clicks_table    = $wpdb->prefix . 'chamberlink_clicks';
        $pages_table     = $wpdb->prefix . 'chamberlink_pages';
        $qr_codes_table  = $wpdb->prefix . 'chamberlink_qr_codes';
        $charset_collate = $wpdb->get_charset_collate();

        maybe_add_column( $links_table, 'utm_params', 'ALTER TABLE ' . $links_table . ' ADD COLUMN utm_params longtext' );
        maybe_add_column( $links_table, 'notes', 'ALTER TABLE ' . $links_table . ' ADD COLUMN notes longtext' );
        maybe_add_column( $links_table, 'variant_urls', 'ALTER TABLE ' . $links_table . ' ADD COLUMN variant_urls longtext' );
        maybe_add_column( $links_table, 'expires_at', 'ALTER TABLE ' . $links_table . ' ADD COLUMN expires_at datetime DEFAULT NULL' );

        maybe_add_column( $clicks_table, 'variant', 'ALTER TABLE ' . $clicks_table . " ADD COLUMN variant varchar(190) DEFAULT '' NOT NULL" );

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pages_table ) ) !== $pages_table ) {
            self::create_tables();
        } else {
            maybe_add_column( $pages_table, 'short_link_id', 'ALTER TABLE ' . $pages_table . ' ADD COLUMN short_link_id bigint(20) unsigned DEFAULT NULL' );
        }

        $qr_codes_sql = "CREATE TABLE $qr_codes_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            link_id bigint(20) unsigned DEFAULT NULL,
            url text NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY link_id (link_id)
        ) $charset_collate;";

        dbDelta( $qr_codes_sql );
    }

    /**
     * Migrate legacy option names from previous plugin branding.
     */
    private static function maybe_migrate_legacy_options() {
        $legacy_settings = get_option( 'shortcoder_settings', null );

        if ( empty( $legacy_settings ) ) {
            return;
        }

        $current_settings = get_option( 'chamberlink_settings', null );

        if ( ! empty( $current_settings ) ) {
            return;
        }

        if ( class_exists( 'ChamberLink_Admin' ) ) {
            $legacy_settings = ChamberLink_Admin::sanitize_settings( $legacy_settings );
        }

        update_option( 'chamberlink_settings', $legacy_settings );
    }

    /**
     * Rename legacy database tables when present.
     */
    private static function maybe_migrate_legacy_tables() {
        global $wpdb;

        $tables = [
            $wpdb->prefix . 'shortcoder_links'     => $wpdb->prefix . 'chamberlink_links',
            $wpdb->prefix . 'shortcoder_clicks'    => $wpdb->prefix . 'chamberlink_clicks',
            $wpdb->prefix . 'shortcoder_pages'     => $wpdb->prefix . 'chamberlink_pages',
            $wpdb->prefix . 'shortcoder_qr_codes'  => $wpdb->prefix . 'chamberlink_qr_codes',
        ];

        foreach ( $tables as $legacy => $target ) {
            self::maybe_migrate_table( $legacy, $target );
        }
    }

    /**
     * Migrate a single legacy table to its new name.
     *
     * @param string $legacy Legacy table name.
     * @param string $target Target table name.
     */
    private static function maybe_migrate_table( $legacy, $target ) {
        global $wpdb;

        if ( ! self::table_exists( $legacy ) ) {
            return;
        }

        if ( ! self::table_exists( $target ) ) {
            $wpdb->query( sprintf( 'RENAME TABLE `%s` TO `%s`', $legacy, $target ) );
            return;
        }

        if ( self::table_is_empty( $target ) ) {
            $wpdb->query( sprintf( 'DROP TABLE `%s`', $target ) );
            $wpdb->query( sprintf( 'RENAME TABLE `%s` TO `%s`', $legacy, $target ) );
        }
    }

    /**
     * Determine whether a table exists.
     *
     * @param string $table Table name.
     * @return bool
     */
    private static function table_exists( $table ) {
        global $wpdb;

        $like = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) );

        return $wpdb->get_var( $like ) === $table;
    }

    /**
     * Determine whether a table has any rows.
     *
     * @param string $table Table name.
     * @return bool
     */
    private static function table_is_empty( $table ) {
        global $wpdb;

        if ( ! self::table_exists( $table ) ) {
            return true;
        }

        $count = $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );

        return (int) $count === 0;
    }
}

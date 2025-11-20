<?php
/**
 * Plugin Name: SKC Weather & Lake - Full
 * Plugin URI:  https://example.com
 * Description: Full plugin: fetches Table Rock Lake levels from USACE and weather from Open-Meteo; admin UI, scheduled fetch (15m), logs, DB history, and shortcodes [skc_weather], [skc_lake_levels], [skc_weather_lake].
 * Version:     1.3.0
 * Author:      Ember Syndicate llc / Brentley Waugh
 * License:     GPLv2 or later
 *
 * This is the full, verbose plugin file requested. It preserves the original
 * long-form style: many helper functions, detailed comments, and separate logical
 * sections so it is as close in structure to your original as possible.
 *
 * Important changes included in this rebuilt file:
 *  - CSS is enqueued from assets/css/skc-lake-levels.css (moved out of PHP).
 *  - AJAX manual fetch is protected with a transient lock to prevent re-entrancy.
 *  - Fetch functions refuse to fetch the same host as the site (prevents self-recursion).
 *  - fetch_weather now exposes humidity_pct and precip_prob_pct values used in shortcodes.
 *  - fetch_lake_levels parses Army Corps format and builds datetime_readable; shortcodes format as 'Y-m-d g:ia'.
 *  - shortcode_lake now computes Percent Full using bottom_pool=870.0 and flood_pool=931.0 (entire usable reservoir).
 *  - Admin logs are kept and admin view shows the last 20 entries.
 *
 * If you need a packaged zip, tell me and I'll produce one; this file is the canonical plugin file.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * -------------------------------------------------------------------------
 * Plugin constants, defaults and class boilerplate
 * -------------------------------------------------------------------------
 */

if ( ! defined( 'SKC_DEBUG_VERBOSE' ) ) {
    define( 'SKC_DEBUG_VERBOSE', false );
}

class SKC_Full_Plugin {

    // Option and DB keys
    const OPTION_KEY      = 'skc_full_data_v1';
    const LOG_OPTION      = 'skc_full_logs_v1';
    const HISTORY_TABLE   = 'skc_weather_lake_history';
    const CRON_HOOK       = 'skc_full_fetch_cron_hook';
    const ADMIN_PAGE_SLUG = 'skc-weather-lake-admin';
    const NONCE_ACTION    = 'skc_fetch_now_action';
    const NONCE_NAME      = 'skc_fetch_now_nonce';

    // Defaults for plugin options
    private $defaults = array(
        'lat' => 36.602,
        'lon' => -93.685,
        'armycorps_url' => 'https://www.swl-wc.usace.army.mil/pages/data/tabular/htm/tabrock.htm',
        'fetch_interval_minutes' => 15,
        'max_flood_pool' => 931.00,
        'last_fetch' => '',
        'weather' => array(),
        'lake' => array(),
    );

    private $weather_code_map = array(
        0   => array( 'label' => 'Clear skies', 'icon' => 'clear.svg' ),
        1   => array( 'label' => 'Mainly clear', 'icon' => 'partly_cloudy.svg' ),
        2   => array( 'label' => 'Partly cloudy', 'icon' => 'partly_cloudy.svg' ),
        3   => array( 'label' => 'Overcast', 'icon' => 'cloudy.svg' ),
        45  => array( 'label' => 'Foggy', 'icon' => 'fog.svg' ),
        48  => array( 'label' => 'Depositing rime fog', 'icon' => 'fog.svg' ),
        51  => array( 'label' => 'Light drizzle', 'icon' => 'drizzle.svg' ),
        53  => array( 'label' => 'Drizzle', 'icon' => 'drizzle.svg' ),
        55  => array( 'label' => 'Heavy drizzle', 'icon' => 'drizzle.svg' ),
        61  => array( 'label' => 'Light rain', 'icon' => 'rain.svg' ),
        63  => array( 'label' => 'Rain', 'icon' => 'rain.svg' ),
        65  => array( 'label' => 'Heavy rain', 'icon' => 'rain.svg' ),
        71  => array( 'label' => 'Light snow', 'icon' => 'snow.svg' ),
        73  => array( 'label' => 'Snow', 'icon' => 'snow.svg' ),
        75  => array( 'label' => 'Heavy snow', 'icon' => 'snow.svg' ),
        80  => array( 'label' => 'Rain showers', 'icon' => 'rain_shower.svg' ),
        81  => array( 'label' => 'Heavy rain showers', 'icon' => 'rain_shower.svg' ),
        82  => array( 'label' => 'Violent rain showers', 'icon' => 'rain_shower.svg' ),
        95  => array( 'label' => 'Thunderstorm', 'icon' => 'thunder.svg' ),
    );

    /**
     * Class constructor - registers hooks
     */
    public function __construct() {
        // Activation / deactivation
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        // Admin
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );

        // Public assets
        add_action( 'wp_enqueue_scripts', array( $this, 'public_assets' ) );

        // Cron schedule + hook
        add_filter( 'cron_schedules', array( $this, 'add_cron_schedule' ) );
        add_action( self::CRON_HOOK, array( $this, 'scheduled_fetch' ) );

        // Ajax manual fetch
        add_action( 'wp_ajax_skc_fetch_now', array( $this, 'ajax_fetch_now' ) );

        // Shortcodes
        add_shortcode( 'skc_weather', array( $this, 'shortcode_weather' ) );
        add_shortcode( 'skc_lake_levels', array( $this, 'shortcode_lake' ) );
        add_shortcode( 'skc_weather_lake', array( $this, 'shortcode_weather_lake' ) );
        add_shortcode( 'skc_weather_7day', array( $this, 'shortcode_weather_7day' ) );

        // Ensure defaults are present
        add_action( 'init', array( $this, 'ensure_defaults' ) );
    }

    /* -------------------------------------------------------------------------
       Activation / Deactivation handlers
       ---------------------------------------------------------------------- */

    public function activate() {
        // Create DB table for history
        $this->create_history_table();
        // Ensure options exist
        $this->ensure_defaults();
        // Schedule cron
        if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_event( time(), 'skc_15min', self::CRON_HOOK );
        }
    }

    public function deactivate() {
        // Clear scheduled event
        wp_clear_scheduled_hook( self::CRON_HOOK );
    }

    /**
     * Creates the history table to store snapshots.
     * Uses dbDelta for compatibility with WP installations.
     */
    public function create_history_table() {
        global $wpdb;
        $table = $wpdb->prefix . self::HISTORY_TABLE;
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            fetched_at DATETIME NOT NULL,
            temperature FLOAT NULL,
            weather_raw LONGTEXT NULL,
            lake_elevation FLOAT NULL,
            tailwater FLOAT NULL,
            total_release BIGINT NULL,
            lake_raw LONGTEXT NULL,
            PRIMARY KEY (id),
            INDEX (fetched_at)
        ) $charset_collate;";
        dbDelta( $sql );
    }

    /**
     * Ensure plugin option exists and initialized with defaults.
     */
    public function ensure_defaults() {
        $opt = get_option( self::OPTION_KEY );
        if ( ! $opt || ! is_array( $opt ) ) {
            update_option( self::OPTION_KEY, $this->defaults );
        }
    }

    /* -------------------------------------------------------------------------
       Cron schedule addition
       ---------------------------------------------------------------------- */

    public function add_cron_schedule( $schedules ) {
        if ( ! isset( $schedules['skc_15min'] ) ) {
            $schedules['skc_15min'] = array(
                'interval' => 15 * 60,
                'display' => __( 'Every 15 Minutes', 'skc' )
            );
        }
        return $schedules;
    }

    /* -------------------------------------------------------------------------
       Admin: menu, settings, and assets
       ---------------------------------------------------------------------- */

    public function admin_menu() {
        add_menu_page( 'SKC Weather & Lake', 'SKC Weather & Lake', 'manage_options', self::ADMIN_PAGE_SLUG, array( $this, 'admin_page' ), 'dashicons-weather', 82 );
        // Add settings submenu optionally (keeps structure similar to original)
        add_submenu_page( self::ADMIN_PAGE_SLUG, 'Settings', 'Settings', 'manage_options', 'skc-weather-lake-settings', array( $this, 'settings_page' ) );
    }

    public function register_settings() {
        register_setting( 'skc_settings_group', self::OPTION_KEY, array( $this, 'sanitize_settings' ) );

        add_settings_section( 'skc_main_section', __( 'SKC Settings', 'skc' ), array( $this, 'section_cb' ), 'skc_settings_group' );
        add_settings_field( 'skc_lat', 'Latitude', array( $this, 'field_lat' ), 'skc_settings_group', 'skc_main_section' );
        add_settings_field( 'skc_lon', 'Longitude', array( $this, 'field_lon' ), 'skc_settings_group', 'skc_main_section' );
        add_settings_field( 'skc_army_url', 'Army Corps URL', array( $this, 'field_army_url' ), 'skc_settings_group', 'skc_main_section' );
        add_settings_field( 'skc_interval', 'Fetch Interval (minutes)', array( $this, 'field_interval' ), 'skc_settings_group', 'skc_main_section' );
        add_settings_field( 'skc_max_pool', 'Max Flood Pool (ft)', array( $this, 'field_max_pool' ), 'skc_settings_group', 'skc_main_section' );
    }

    public function section_cb() {
        echo '<p>' . esc_html__( 'Configure SKC Weather & Lake plugin settings below.', 'skc' ) . '</p>';
    }

    public function field_lat() {
        $opt = get_option( self::OPTION_KEY, $this->defaults );
        printf( '<input type="text" name="%s[lat]" value="%s" class="regular-text" />', esc_attr( self::OPTION_KEY ), esc_attr( $opt['lat'] ) );
    }

    public function field_lon() {
        $opt = get_option( self::OPTION_KEY, $this->defaults );
        printf( '<input type="text" name="%s[lon]" value="%s" class="regular-text" />', esc_attr( self::OPTION_KEY ), esc_attr( $opt['lon'] ) );
    }

    public function field_army_url() {
        $opt = get_option( self::OPTION_KEY, $this->defaults );
        printf( '<input type="url" name="%s[armycorps_url]" value="%s" class="regular-text" />', esc_attr( self::OPTION_KEY ), esc_url( $opt['armycorps_url'] ) );
    }

    public function field_interval() {
        $opt = get_option( self::OPTION_KEY, $this->defaults );
        printf( '<input type="number" min="5" name="%s[fetch_interval_minutes]" value="%s" class="small-text" />', esc_attr( self::OPTION_KEY ), esc_attr( $opt['fetch_interval_minutes'] ) );
    }

    public function field_max_pool() {
        $opt = get_option( self::OPTION_KEY, $this->defaults );
        printf( '<input type="text" name="%s[max_flood_pool]" value="%s" class="regular-text" />', esc_attr( self::OPTION_KEY ), esc_attr( $opt['max_flood_pool'] ) );
    }

    public function sanitize_settings( $input ) {
        $opt = get_option( self::OPTION_KEY, $this->defaults );

        $opt['lat'] = isset( $input['lat'] ) ? floatval( $input['lat'] ) : $opt['lat'];
        $opt['lon'] = isset( $input['lon'] ) ? floatval( $input['lon'] ) : $opt['lon'];
        $opt['armycorps_url'] = isset( $input['armycorps_url'] ) ? esc_url_raw( $input['armycorps_url'] ) : $opt['armycorps_url'];
        $opt['fetch_interval_minutes'] = isset( $input['fetch_interval_minutes'] ) ? max( 5, intval( $input['fetch_interval_minutes'] ) ) : $opt['fetch_interval_minutes'];
        $opt['max_flood_pool'] = isset( $input['max_flood_pool'] ) ? floatval( $input['max_flood_pool'] ) : $opt['max_flood_pool'];

        return $opt;
    }

    /**
     * Settings page: simple wrapper showing the WP Settings API form for this plugin
     */
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>SKC Weather & Lake Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'skc_settings_group' );
                do_settings_sections( 'skc_settings_group' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /* -------------------------------------------------------------------------
       Enqueue CSS & JS assets (admin and public)
       ---------------------------------------------------------------------- */

    public function admin_assets() {
        $css_file = plugin_dir_url( __FILE__ ) . 'assets/css/skc-lake-levels.css';
        wp_enqueue_style( 'skc-skc-css', $css_file, array(), '1.3.0' );
        // If needed, add admin JS here (kept minimal)
    }

    public function public_assets() {
        $css_path = plugin_dir_path( __FILE__ ) . 'assets/css/skc-lake-levels.css';
        $css_url  = plugin_dir_url( __FILE__ ) . 'assets/css/skc-lake-levels.css';
        $css_ver  = file_exists( $css_path ) ? filemtime( $css_path ) : '1.3.0';

        wp_enqueue_style( 'skc-skc-css', $css_url, array(), $css_ver );

        $script_rel  = 'assets/js/skc-frontend.js';
        $script_path = plugin_dir_path( __FILE__ ) . $script_rel;
        $script_url  = plugin_dir_url( __FILE__ ) . $script_rel;
        $script_ver  = file_exists( $script_path ) ? filemtime( $script_path ) : '1.0.0';

        wp_register_script( 'skc-frontend', $script_url, array( 'wp-element' ), $script_ver, true );
        wp_localize_script( 'skc-frontend', 'SKCWeatherData', $this->get_frontend_payload() );
    }

    /* -------------------------------------------------------------------------
       Admin page UI with fetch button and recent logs
       ---------------------------------------------------------------------- */

    public function admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $opt = get_option( self::OPTION_KEY, $this->defaults );
        $logs = get_option( self::LOG_OPTION, array() );
        ?>
        <div class="wrap">
            <h1>SKC Weather & Lake</h1>

            <div class="skc-card" style="margin-bottom:20px;">
                <h2>Manual Fetch</h2>
                <button id="skc-fetch-now" class="button button-primary">Fetch Now</button>
                <span id="skc-fetch-status" style="margin-left:10px;"></span>
            </div>

            <h2>Recent Logs</h2>

            <?php if ( empty( $logs ) ) : ?>
                <p>No logs yet.</p>
            <?php else : ?>
                <table class="widefat">
                    <thead><tr><th>Time</th><th>Level</th><th>Message</th></tr></thead>
                    <tbody>
                        <?php foreach ( array_reverse( array_slice( $logs, -20, 20, true ) ) as $l ) : ?>
                            <tr>
                                <td><?php echo esc_html( $l['time'] ); ?></td>
                                <td><?php echo esc_html( $l['level'] ); ?></td>
                                <td><?php echo esc_html( wp_trim_words( $l['msg'], 20, '...' ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <h2>WP Cron</h2>
            <p>Use an external cron or system cron to hit <code>wp-cron.php</code> if desired. Example:</p>
            <pre>*/15 * * * * wget -q -O - "<?php echo esc_url( site_url( 'wp-cron.php?doing_wp_cron' ) ) ; ?>" >/dev/null 2>&1</pre>
        </div>

        <script>
        (function(){
            var btn = document.getElementById('skc-fetch-now');
            if (!btn) return;
            btn.addEventListener('click', function(){
                var status = document.getElementById('skc-fetch-status');
                this.disabled = true;
                status.innerText = ' Fetching...';
                var xhr = new XMLHttpRequest();
                xhr.open('POST', ajaxurl);
                var fd = new FormData();
                fd.append('action', 'skc_fetch_now');
                fd.append('nonce', '<?php echo esc_js( wp_create_nonce( self::NONCE_ACTION ) ); ?>');
                xhr.onload = function(){
                    btn.disabled = false;
                    if (xhr.status === 200) {
                        try {
                            var j = JSON.parse(xhr.responseText);
                            if (j.success) {
                                var out = [];
                                if (j.data && j.data.status) {
                                    if (j.data.status.weather) {
                                        out.push('Weather: ' + (j.data.status.weather.ok ? 'OK' : 'FAIL') + (j.data.status.weather.msg ? ' — ' + j.data.status.weather.msg : ''));
                                    }
                                    if (j.data.status.lake) {
                                        out.push('Lake: ' + (j.data.status.lake.ok ? 'OK' : 'FAIL') + (j.data.status.lake.msg ? ' — ' + j.data.status.lake.msg : ''));
                                    }
                                } else {
                                    out.push('Fetched');
                                }
                                status.innerText = out.join(' | ');
                            } else {
                                status.innerText = ' Error: ' + (j.data || 'unknown');
                            }
                        } catch (e) {
                            status.innerText = ' Error parsing response';
                        }
                    } else {
                        status.innerText = ' Error: ' + xhr.status;
                    }
                };
                xhr.onerror = function(){
                    btn.disabled = false;
                    status.innerText = ' Network error';
                };
                xhr.send(fd);
            });
        })();
        </script>

        <?php
    }

    /* -------------------------------------------------------------------------
       Ajax manual fetch handler (safe)
       ---------------------------------------------------------------------- */

    /**
     * Ajax handler invoked by admin Fetch Now button.
     * Converts warnings to exceptions to catch in this scope and registers a shutdown handler
     * so fatal crashes can still be turned into a JSON-like reply when possible.
     */
    public function ajax_fetch_now() {
        // Prevent overlapping/reentrant fetches (lock for 2 minutes)
        if ( get_transient( 'skc_fetch_lock' ) ) {
            $this->log( 'warning', 'Fetch already in progress (reentrant prevented)' );
            wp_send_json_error( 'Fetch already in progress', 429 );
        }
        set_transient( 'skc_fetch_lock', 1, 120 );

        if ( ! current_user_can( 'manage_options' ) ) {
            delete_transient( 'skc_fetch_lock' ); wp_send_json_error( 'Unauthorized', 403 );
        }

        // Accept nonce from POST or REQUEST
        $nonce = '';
        if ( isset( $_POST['nonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );
        } elseif ( isset( $_REQUEST['nonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) );
        }

        if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
            $this->log( 'error', 'Invalid or missing nonce in AJAX fetch' );
            delete_transient( 'skc_fetch_lock' ); wp_send_json_error( 'Invalid nonce', 400 );
        }

        // Temporarily convert PHP warnings/notices to ErrorException to catch them here
        $prev_error_handler = set_error_handler( function( $severity, $message, $file, $line ) {
            // Respect @ operator
            if ( error_reporting() === 0 ) {
                return false;
            }
            throw new ErrorException( $message, 0, $severity, $file, $line );
        } );

        $self = $this;

        $shutdown_fn = function() use ( $self ) {
            $error = error_get_last();
            if ( $error && in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
                $msg = sprintf( 'Shutdown fatal error: %s in %s on line %d', $error['message'], $error['file'], $error['line'] );
                $self->log( 'error', $msg );
                error_log( 'SKC AJAX shutdown fatal: ' . $msg );
                // Try to return a minimal JSON error if headers not sent
                if ( ! headers_sent() ) {
                    @http_response_code( 500 );
                    echo wp_json_encode( array( 'success' => false, 'data' => 'Fatal error during fetch. Check logs.' ) );
                }
            }
        };
        register_shutdown_function( $shutdown_fn );

        try {
            $res = $this->do_fetch_and_store();

            // restore previous handler
            if ( is_callable( $prev_error_handler ) ) {
                set_error_handler( $prev_error_handler );
            }

            if ( is_wp_error( $res ) ) {
                $this->log( 'error', 'AJAX fetch returned WP_Error: ' . $res->get_error_message() );
                error_log( 'SKC AJAX fetch WP_Error: ' . $res->get_error_message() );
                delete_transient( 'skc_fetch_lock' ); wp_send_json_error( $res->get_error_message(), 500 );
            }

            delete_transient( 'skc_fetch_lock' ); wp_send_json_success( $res );
        } catch ( Exception $ex ) {
            // restore previous handler
            if ( is_callable( $prev_error_handler ) ) {
                set_error_handler( $prev_error_handler );
            }

            delete_transient( 'skc_fetch_lock' ); $this->log( 'error', 'AJAX fetch exception: ' . $ex->getMessage() );
            error_log( 'SKC AJAX fetch exception: ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine() );
            delete_transient( 'skc_fetch_lock' ); wp_send_json_error( 'Exception: ' . $ex->getMessage(), 500 );
        } catch ( Throwable $t ) {
            if ( is_callable( $prev_error_handler ) ) {
                set_error_handler( $prev_error_handler );
            }

            delete_transient( 'skc_fetch_lock' ); $this->log( 'error', 'AJAX fetch throwable: ' . $t->getMessage() );
            error_log( 'SKC AJAX fetch throwable: ' . $t->getMessage() . ' in ' . $t->getFile() . ':' . $t->getLine() );
            delete_transient( 'skc_fetch_lock' ); wp_send_json_error( 'Fatal error during fetch', 500 );
        }
    }

    /* -------------------------------------------------------------------------
       Scheduled fetch wrapper (used by cron)
       ---------------------------------------------------------------------- */

    public function scheduled_fetch() {
        $this->do_fetch_and_store();
    }

    /* -------------------------------------------------------------------------
       Central fetch & store routine
       ---------------------------------------------------------------------- */

    /**
     * Performs both weather and lake fetches, stores options and history, and logs.
     *
     * @return array|WP_Error
     */
    public function do_fetch_and_store() {
        $opt = get_option( self::OPTION_KEY, $this->defaults );

        $now = current_time( 'mysql' );
        $results = array(
            'weather' => null,
            'lake' => null,
            'last_fetch' => $now,
        );

        // Fetch weather
        $weather = $this->fetch_weather( $opt['lat'], $opt['lon'] );
        if ( is_wp_error( $weather ) ) {
            $this->log( 'error', 'Weather fetch error: ' . $weather->get_error_message() );
        } else {
            $results['weather'] = $weather;
            $this->log( 'info', 'Weather fetched' );
        }

        // Fetch lake
        $lake = $this->fetch_lake_levels( $opt['armycorps_url'] );
        if ( is_wp_error( $lake ) ) {
            $this->log( 'error', 'Lake fetch error: ' . $lake->get_error_message() );
        } else {
            $results['lake'] = $lake;
            $this->log( 'info', 'Lake data fetched' );
        }

        // Build per-source status summary
        $status = array(
            'weather' => array(
                'ok' => ! is_wp_error( $weather ) && ! empty( $results['weather'] ),
                'msg' => is_wp_error( $weather ) ? $weather->get_error_message() : ( ! empty( $results['weather'] ) ? 'Weather fetched' : 'No weather data' ),
            ),
            'lake' => array(
                'ok' => ! is_wp_error( $lake ) && ! empty( $results['lake'] ),
                'msg' => is_wp_error( $lake ) ? $lake->get_error_message() : ( ! empty( $results['lake'] ) ? 'Lake fetched' : 'No lake data' ),
            ),
        );

        // Merge & store structured option
        $opt['weather'] = $results['weather'];
        $opt['lake'] = $results['lake'];
        $opt['last_fetch'] = $results['last_fetch'];
        update_option( self::OPTION_KEY, $opt, true );

        // Insert into history table if data exists
        if ( ( ! empty( $results['weather'] ) && isset( $results['weather']['temperature'] ) ) || ( ! empty( $results['lake'] ) && isset( $results['lake']['elevation_ft'] ) ) ) {
            $this->insert_history_row( $results );
        }

        // legacy compatibility options (used by earlier templates)
        if ( ! empty( $results['weather'] ) && isset( $results['weather']['temperature'] ) ) {
            update_option( 'skc_weather_temp', round( floatval( $results['weather']['temperature'] ), 1 ) );
            update_option( 'skc_weather_time', isset( $results['weather']['time'] ) ? $results['weather']['time'] : '' );

            if ( isset( $results['weather']['humidity_pct'] ) ) {
                update_option( 'skc_weather_humidity', round( floatval( $results['weather']['humidity_pct'] ), 1 ) );
            }
            if ( isset( $results['weather']['precip_prob_pct'] ) ) {
                update_option( 'skc_weather_precip', round( floatval( $results['weather']['precip_prob_pct'] ), 1 ) );
            }
        }
        if ( ! empty( $results['lake'] ) ) {
            update_option( 'skc_lake_elev', isset( $results['lake']['elevation_ft'] ) ? number_format_i18n( $results['lake']['elevation_ft'], 2 ) : '' );
            update_option( 'skc_lake_time', isset( $results['lake']['datetime_readable'] ) ? $results['lake']['datetime_readable'] : '' );
            update_option( 'skc_lake_tail', isset( $results['lake']['tailwater_ft'] ) ? number_format_i18n( $results['lake']['tailwater_ft'], 2 ) : '' );
            update_option( 'skc_lake_release', isset( $results['lake']['total_release_cfs'] ) ? number_format_i18n( $results['lake']['total_release_cfs'] ) : '' );
        }

        $this->log( 'info', 'Fetch completed', true );

        return array( 'ok' => true, 'status' => $status, 'results' => $results );
    }

    /**
     * Insert a row into the history table.
     */
    public function insert_history_row( $results ) {
        global $wpdb;
        $table = $wpdb->prefix . self::HISTORY_TABLE;

        $fetched_at = current_time( 'mysql' );

        $lake_elev = isset( $results['lake']['elevation_ft'] ) ? floatval( $results['lake']['elevation_ft'] ) : null;
        $tail = isset( $results['lake']['tailwater_ft'] ) ? floatval( $results['lake']['tailwater_ft'] ) : null;
        $release = isset( $results['lake']['total_release_cfs'] ) ? intval( $results['lake']['total_release_cfs'] ) : null;
        $raw_line = isset( $results['lake']['raw_line'] ) ? sanitize_textarea_field( $results['lake']['raw_line'] ) : null;

        $wpdb->insert(
            $table,
            array(
                'fetched_at'       => $fetched_at,
                'temperature'      => isset( $results['weather']['temperature'] ) ? floatval( $results['weather']['temperature'] ) : null,
                'weather_raw'      => maybe_serialize( $results['weather'] ),
                'lake_elevation'   => $lake_elev,
                'tailwater'        => $tail,
                'total_release'    => $release,
                'lake_raw'         => maybe_serialize( $results['lake'] ),
            ),
            array( '%s', '%f', '%s', '%f', '%f', '%d', '%s' )
        );
    }

    private function get_frontend_payload() {
        $options = get_option( self::OPTION_KEY, $this->defaults );
        if ( ! is_array( $options ) ) {
            $options = $this->defaults;
        }

        $weather_raw = isset( $options['weather'] ) ? maybe_unserialize( $options['weather'] ) : array();
        $lake_raw    = isset( $options['lake'] ) ? maybe_unserialize( $options['lake'] ) : array();

        $forecast = $this->prepare_forecast_payload( $options, $weather_raw );

        return array(
            'weather'      => $this->prepare_weather_payload( $weather_raw ),
            'lake'         => $this->prepare_lake_payload( $lake_raw ),
            'forecast'     => $forecast['days'],
            'forecastMeta' => array(
                'updated'  => $forecast['updated'],
                'timezone' => wp_timezone_string(),
            ),
            'strings'      => array(
                'weatherTitle'    => __( 'Current Weather', 'skc' ),
                'lakeTitle'       => __( 'Lake Status', 'skc' ),
                'forecastTitle'   => __( '7 Day Forecast', 'skc' ),
                'updated'         => __( 'Updated', 'skc' ),
                'humidity'        => __( 'Humidity', 'skc' ),
                'wind'            => __( 'Wind', 'skc' ),
                'rainChance'      => __( 'Rain Chance', 'skc' ),
                'tailwater'       => __( 'Tailwater', 'skc' ),
                'release'         => __( 'Total Release', 'skc' ),
                'percentFull'     => __( 'Percent Full', 'skc' ),
                'precip'          => __( 'Precipitation', 'skc' ),
                'hi'              => __( 'High', 'skc' ),
                'lo'              => __( 'Low', 'skc' ),
                'noData'          => __( 'Data unavailable', 'skc' ),
                'forecastUpdated' => __( 'Forecast updated', 'skc' ),
            ),
            'units'        => array(
                'temperature' => __( '°F', 'skc' ),
                'wind'        => __( 'mph', 'skc' ),
                'humidity'    => __( '%', 'skc' ),
                'rainChance'  => __( '%', 'skc' ),
                'elevation'   => __( 'ft', 'skc' ),
                'tailwater'   => __( 'ft', 'skc' ),
                'release'     => __( 'cfs', 'skc' ),
                'precip'      => __( 'in', 'skc' ),
            ),
        );
    }

    private function prepare_weather_payload( $weather ) {
        if ( ! is_array( $weather ) ) {
            $weather = array();
        }

        $temperature = isset( $weather['temperature'] ) ? $this->clean_numeric_value( $weather['temperature'] ) : null;
        $humidity    = isset( $weather['humidity_pct'] ) ? $this->clean_numeric_value( $weather['humidity_pct'] ) : null;
        $wind_speed  = isset( $weather['wind_speed_mph'] ) ? $this->clean_numeric_value( $weather['wind_speed_mph'] ) : null;
        $wind_dir    = isset( $weather['wind_dir_deg'] ) ? $this->clean_numeric_value( $weather['wind_dir_deg'] ) : null;
        $rain_chance = isset( $weather['precip_prob_pct'] ) ? $this->clean_numeric_value( $weather['precip_prob_pct'] ) : null;

        $time_data = $this->format_datetime_output( isset( $weather['time'] ) ? $weather['time'] : '' );

        $code = null;
        if ( isset( $weather['weathercode'] ) ) {
            $code = intval( $weather['weathercode'] );
        } elseif ( isset( $weather['raw']['current_weather']['weathercode'] ) ) {
            $code = intval( $weather['raw']['current_weather']['weathercode'] );
        }

        $icon = $this->get_weather_icon_details( $code );

        return array(
            'temperature'   => null !== $temperature ? round( $temperature, 1 ) : null,
            'humidity'      => null !== $humidity ? round( $humidity, 1 ) : null,
            'windSpeed'     => null !== $wind_speed ? round( $wind_speed, 1 ) : null,
            'windDirection' => null !== $wind_dir ? round( $wind_dir ) : null,
            'rainChance'    => null !== $rain_chance ? round( $rain_chance, 1 ) : null,
            'updated'       => $time_data,
            'description'   => $icon['label'],
            'icon'          => $icon['icon'],
            'code'          => $icon['code'],
        );
    }

    private function prepare_lake_payload( $lake ) {
        if ( ! is_array( $lake ) ) {
            $lake = array();
        }

        $time_source = '';
        if ( ! empty( $lake['datetime_readable'] ) ) {
            $time_source = $lake['datetime_readable'];
        } elseif ( ! empty( $lake['time'] ) ) {
            $time_source = $lake['time'];
        }

        $time_data = $this->format_datetime_output( $time_source );

        $elevation = null;
        if ( isset( $lake['elevation_ft'] ) ) {
            $elevation = $this->clean_numeric_value( $lake['elevation_ft'] );
        } elseif ( isset( $lake['lake_elevation'] ) ) {
            $elevation = $this->clean_numeric_value( $lake['lake_elevation'] );
        }

        $tailwater = null;
        if ( isset( $lake['tailwater_ft'] ) ) {
            $tailwater = $this->clean_numeric_value( $lake['tailwater_ft'] );
        } elseif ( isset( $lake['tailwater'] ) ) {
            $tailwater = $this->clean_numeric_value( $lake['tailwater'] );
        }

        $release = null;
        if ( isset( $lake['total_release_cfs'] ) ) {
            $release = $this->clean_numeric_value( $lake['total_release_cfs'] );
        } elseif ( isset( $lake['total_release'] ) ) {
            $release = $this->clean_numeric_value( $lake['total_release'] );
        }
        $release = null !== $release ? intval( round( $release ) ) : null;

        $bottom_pool = 870.0;
        $flood_pool  = isset( $lake['flood_pool'] ) && is_numeric( $lake['flood_pool'] ) ? floatval( $lake['flood_pool'] ) : 931.0;

        $percent_full = null;
        if ( null !== $elevation ) {
            $percent_full = ( ( $elevation - $bottom_pool ) / ( $flood_pool - $bottom_pool ) ) * 100;
            $percent_full = max( 0, min( 100, $percent_full ) );
        }

        return array(
            'elevation'   => null !== $elevation ? round( $elevation, 2 ) : null,
            'tailwater'   => null !== $tailwater ? round( $tailwater, 2 ) : null,
            'release'     => $release,
            'percentFull' => null !== $percent_full ? round( $percent_full, 1 ) : null,
            'floodPool'   => round( $flood_pool, 1 ),
            'bottomPool'  => $bottom_pool,
            'updated'     => $time_data,
        );
    }

    private function prepare_forecast_payload( $options, $weather ) {
        $transient_key = 'skc_weather_7day_cache_v1';
        $cache_ttl     = 3 * HOUR_IN_SECONDS;

        $daily = get_transient( $transient_key );
        if ( ! is_array( $daily ) ) {
            $daily = null;
        }

        if ( null === $daily && isset( $weather['raw']['daily'] ) && is_array( $weather['raw']['daily'] ) ) {
            $daily = $weather['raw']['daily'];
            set_transient( $transient_key, $daily, $cache_ttl );
        }

        $lat = isset( $options['lat'] ) ? floatval( $options['lat'] ) : null;
        $lon = isset( $options['lon'] ) ? floatval( $options['lon'] ) : null;

        if ( isset( $weather['raw']['latitude'] ) ) {
            $lat = floatval( $weather['raw']['latitude'] );
        }
        if ( isset( $weather['raw']['longitude'] ) ) {
            $lon = floatval( $weather['raw']['longitude'] );
        }

        if ( null === $daily && null !== $lat && null !== $lon ) {
            $response = $this->fetch_forecast_data( $lat, $lon );
            if ( ! is_wp_error( $response ) && isset( $response['daily'] ) && is_array( $response['daily'] ) ) {
                $daily = $response['daily'];
                set_transient( $transient_key, $daily, $cache_ttl );
            }
        }

        $days = array();
        $updated = array( 'display' => '', 'iso' => '' );

        if ( $daily && isset( $daily['time'] ) && is_array( $daily['time'] ) ) {
            $times    = $daily['time'];
            $maxs     = isset( $daily['temperature_2m_max'] ) ? $daily['temperature_2m_max'] : array();
            $mins     = isset( $daily['temperature_2m_min'] ) ? $daily['temperature_2m_min'] : array();
            $precips  = isset( $daily['precipitation_sum'] ) ? $daily['precipitation_sum'] : array();
            $codes    = isset( $daily['weathercode'] ) ? $daily['weathercode'] : array();

            $count = min( 7, count( $times ) );
            for ( $i = 0; $i < $count; $i++ ) {
                $timestamp   = strtotime( $times[ $i ] );
                $display     = $timestamp ? date_i18n( get_option( 'date_format' ), $timestamp ) : sanitize_text_field( $times[ $i ] );
                $weekday     = $timestamp ? date_i18n( 'D', $timestamp ) : '';
                $code        = isset( $codes[ $i ] ) ? intval( $codes[ $i ] ) : null;
                $icon        = $this->get_weather_icon_details( $code );
                $max_val     = isset( $maxs[ $i ] ) ? $this->clean_numeric_value( $maxs[ $i ] ) : null;
                $min_val     = isset( $mins[ $i ] ) ? $this->clean_numeric_value( $mins[ $i ] ) : null;
                $precip_val  = isset( $precips[ $i ] ) ? $this->clean_numeric_value( $precips[ $i ] ) : null;
                if ( null !== $precip_val ) {
                    $precip_val = round( $precip_val / 25.4, 2 );
                }

                $days[] = array(
                    'date'        => $display,
                    'weekday'     => $weekday,
                    'isoDate'     => $timestamp ? gmdate( 'Y-m-d', $timestamp ) : '',
                    'max'         => null !== $max_val ? round( $max_val ) : null,
                    'min'         => null !== $min_val ? round( $min_val ) : null,
                    'precip'      => $precip_val,
                    'code'        => $code,
                    'icon'        => $icon['icon'],
                    'description' => $icon['label'],
                );
            }

            if ( $count > 0 ) {
                $last_time = $times[ $count - 1 ];
                $updated   = $this->format_datetime_output( $last_time );
            }
        }

        return array(
            'days'    => $days,
            'updated' => $updated,
        );
    }

    private function clean_numeric_value( $value ) {
        if ( null === $value || '' === $value ) {
            return null;
        }
        if ( is_numeric( $value ) ) {
            return floatval( $value );
        }
        if ( is_string( $value ) ) {
            $clean = preg_replace( '/[^0-9\.\-]/', '', $value );
            if ( '' === $clean || ! is_numeric( $clean ) ) {
                return null;
            }
            return floatval( $clean );
        }
        return null;
    }

    private function format_datetime_output( $value ) {
        $output = array(
            'display' => '',
            'iso'     => '',
        );

        if ( empty( $value ) ) {
            return $output;
        }

        $timestamp = strtotime( $value );
        if ( $timestamp ) {
            $output['iso']     = gmdate( 'c', $timestamp );
            $output['display'] = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
        } else {
            $output['display'] = sanitize_text_field( $value );
        }

        return $output;
    }

    private function get_weather_icon_details( $code ) {
        $fallback = array( 'label' => 'Cloudy', 'icon' => 'cloudy.svg' );
        if ( null !== $code && isset( $this->weather_code_map[ $code ] ) ) {
            $fallback = $this->weather_code_map[ $code ];
        }

        return array(
            'label' => __( $fallback['label'], 'skc' ),
            'icon'  => plugin_dir_url( __FILE__ ) . 'assets/icons/' . $fallback['icon'],
            'code'  => $code,
        );
    }

    private function fetch_forecast_data( $lat, $lon ) {
        if ( function_exists( 'skc_fetch_7day_forecast' ) ) {
            return skc_fetch_7day_forecast( $lat, $lon );
        }

        $params = array(
            'latitude'  => floatval( $lat ),
            'longitude' => floatval( $lon ),
            'daily'     => 'temperature_2m_max,temperature_2m_min,precipitation_sum,weathercode',
            'timezone'  => 'auto',
            'temperature_unit' => 'fahrenheit',
        );

        $api = add_query_arg( $params, 'https://api.open-meteo.com/v1/forecast' );
        $response = wp_remote_get( $api, array( 'timeout' => 10 ) );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== intval( $code ) ) {
            return new WP_Error( 'forecast_http', 'HTTP error ' . $code );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );
        if ( ! $data || ! is_array( $data ) ) {
            return new WP_Error( 'forecast_parse', 'Unable to parse forecast JSON' );
        }

        return $data;
    }

    /* -------------------------------------------------------------------------
       Fetch helpers
       ---------------------------------------------------------------------- */

    /**
     * Fetch weather: Open-Meteo.
     *
     * Returns array with keys:
     * - temperature (float)
     * - time (formatted string)
     * - raw (full API payload)
     * - humidity_pct (float) - extracted from hourly relativehumidity_2m
     * - precip_prob_pct (float) - precipitation_probability
     * - wind_speed_mph (float)
     * - wind_dir_deg (int)
     *
     * Returns WP_Error on failure.
     */
    private function fetch_weather( $lat, $lon ) {
        $params = array(
            'latitude' => floatval( $lat ),
            'longitude' => floatval( $lon ),
            'current_weather' => 'true',
            'temperature_unit' => 'fahrenheit',
            'windspeed_unit' => 'mph',
            'precipitation_unit' => 'mm',
            'hourly' => 'relativehumidity_2m,precipitation_probability,windspeed_10m,winddirection_10m',
            'timezone' => 'auto',
        );

        $api = add_query_arg( $params, 'https://api.open-meteo.com/v1/forecast' );

        // Safety: refuse to fetch back to this site
        $api_host = parse_url( $api, PHP_URL_HOST );
        $site_host = parse_url( site_url(), PHP_URL_HOST );
        if ( $api_host && $site_host && strcasecmp( $api_host, $site_host ) === 0 ) {
            return new WP_Error( 'fetch_self', 'Refusing to fetch same-site URL' );
        }

        $response = wp_remote_get( $api, array( 'timeout' => 20 ) );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== intval( $code ) ) {
            return new WP_Error( 'weather_http', 'Open-Meteo returned HTTP ' . $code );
        }

        $body = wp_remote_retrieve_body( $response );
        if ( empty( $body ) ) {
            return new WP_Error( 'weather_empty', 'Open-Meteo returned empty body' );
        }

        $data = json_decode( $body, true );
        if ( ! $data || ! is_array( $data ) ) {
            return new WP_Error( 'weather_parse', 'Unable to parse Open-Meteo JSON' );
        }

        // Map current_weather -> structure
        $c = isset( $data['current_weather'] ) ? $data['current_weather'] : array();
        $time_read = isset( $c['time'] ) ? $this->iso_to_local_readable( $c['time'] ) : '';

        $humidity = null;
        $precip_prob = null;
        $wind_speed = isset( $c['windspeed'] ) ? floatval( $c['windspeed'] ) : null;
        $wind_dir = isset( $c['winddirection'] ) ? intval( $c['winddirection'] ) : null;

        // If hourly data present, align indexes by matching times
        if ( ! empty( $data['hourly'] ) && ! empty( $data['hourly']['time'] ) ) {
            $hourly = $data['hourly'];
            $times = $hourly['time'];
            $cur_time = isset( $c['time'] ) ? $c['time'] : null;

            $index = false;
            if ( $cur_time ) {
                $index = array_search( $cur_time, $times, true );
            }

            if ( $index !== false ) {
                if ( isset( $hourly['relativehumidity_2m'][ $index ] ) ) {
                    $humidity = floatval( $hourly['relativehumidity_2m'][ $index ] );
                }
                if ( isset( $hourly['precipitation_probability'][ $index ] ) ) {
                    $precip_prob = floatval( $hourly['precipitation_probability'][ $index ] );
                }
                if ( isset( $hourly['windspeed_10m'][ $index ] ) ) {
                    $wind_speed = floatval( $hourly['windspeed_10m'][ $index ] );
                }
                if ( isset( $hourly['winddirection_10m'][ $index ] ) ) {
                    $wind_dir = intval( $hourly['winddirection_10m'][ $index ] );
                }
            } else {
                // Fallback: pick first hourly element if index not found
                if ( isset( $hourly['relativehumidity_2m'][0] ) && $humidity === null ) {
                    $humidity = floatval( $hourly['relativehumidity_2m'][0] );
                }
                if ( isset( $hourly['precipitation_probability'][0] ) && $precip_prob === null ) {
                    $precip_prob = floatval( $hourly['precipitation_probability'][0] );
                }
            }
        }

        $time_read = isset( $c['time'] ) ? $this->iso_to_local_readable( $c['time'] ) : '';

        return array(
            'temperature' => isset( $c['temperature'] ) ? floatval( $c['temperature'] ) : null,
            'time' => $time_read,
            'raw' => $data,
            'humidity_pct' => $humidity,
            'precip_prob_pct' => $precip_prob,
            'wind_speed_mph' => $wind_speed,
            'wind_dir_deg' => $wind_dir,
        );
    }

    /**
     * Fetch lake levels from Army Corps page and parse.
     * This function attempts a robust parse of tabular lines in the Army Corps page.
     * Returns array with keys:
     *  - elevation_ft
     *  - tailwater_ft
     *  - total_release_cfs
     *  - raw_line
     *  - datetime_readable (formatted as Y-m-d g:ia if parseable)
     *
     * Returns WP_Error on failure.
     */
    private function fetch_lake_levels( $url ) {
        // Safety: prevent fetching back to this site
        $url_host = parse_url( $url, PHP_URL_HOST );
        $site_host = parse_url( site_url(), PHP_URL_HOST );
        if ( $url_host && $site_host && strcasecmp( $url_host, $site_host ) === 0 ) {
            return new WP_Error( 'fetch_self', 'Refusing to fetch same-site URL' );
        }

        $response = wp_remote_get( $url, array( 'timeout' => 25 ) );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== intval( $code ) ) {
            return new WP_Error( 'lake_http', 'Army Corps returned HTTP ' . $code );
        }

        $body = wp_remote_retrieve_body( $response );
        if ( empty( $body ) ) {
            return new WP_Error( 'lake_empty', 'Army Corps returned empty body' );
        }

        // Remove HTML tags then parse lines
        $lines = preg_split( '/\r\n|\r|\n/', strip_tags( $body ) );
        $found = false;
        $parsed = array();

        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) ) continue;

            // Normalize whitespace and uppercase tokens for pattern detection
            $ln = preg_replace( '/\s+/', ' ', $line );
            $tokens = preg_split( '/\s+/', $ln );

            // We expect a date token like 08OCT2025 and a time token like 1300 early in the line.
            if ( count( $tokens ) < 4 ) continue;

            $first = strtoupper( $tokens[0] );
            $second = $tokens[1];

            // Basic heuristics for lines we care about
            if ( preg_match( '/^\d{2}[A-Z]{3}\d{4}$/', $first ) && preg_match( '/^\d{3,4}$/', $second ) ) {
                // Collect numeric tokens after date/time
                $numeric = array();
                for ( $i = 2; $i < count( $tokens ); $i++ ) {
                    $tok = $tokens[ $i ];
                    if ( preg_match( '/^[0-9]+(?:\.[0-9]+)?$/', $tok ) ) {
                        $numeric[] = $tok;
                    }
                }

                // Need at least elevation and tailwater to proceed
                if ( count( $numeric ) < 2 ) continue;

                $elev = floatval( $numeric[0] );
                $tail = floatval( $numeric[1] );
                $total_release = null;
                if ( count( $numeric ) >= 4 ) {
                    $total_release = intval( $numeric[3] );
                }

                $parsed[] = array(
                    'date_raw' => $first,
                    'time_raw' => $second,
                    'elevation_ft' => $elev,
                    'tailwater_ft' => $tail,
                    'total_release_cfs' => $total_release,
                    'raw_line' => $line,
                );
                $found = true;
            }
        }

        if ( ! $found || empty( $parsed ) ) {
            return new WP_Error( 'lake_parse', 'Unable to find lake level lines in Army Corps page' );
        }

        // Choose last parsed row as the latest
        $last = end( $parsed );

        // Attempt to convert date_raw (08OCT2025) and time_raw (e.g. 1300) into a readable datetime
        $dt_formatted = '';
        try {
            $d = $last['date_raw']; // e.g. 08OCT2025
            $t = $last['time_raw']; // e.g. 1300 or 130
            if ( strlen( $d ) >= 9 ) {
                $day = substr( $d, 0, 2 );
                $mon = substr( $d, 2, 3 );
                $year = substr( $d, 5 );
                $t_padded = str_pad( $t, 4, '0', STR_PAD_LEFT ); // ensure HHMM
                $hour = substr( $t_padded, 0, 2 );
                $min = substr( $t_padded, 2, 2 );
                // Convert month text to month number (English)
                $month_map = array(
                    'JAN' => '01', 'FEB' => '02', 'MAR' => '03', 'APR' => '04',
                    'MAY' => '05', 'JUN' => '06', 'JUL' => '07', 'AUG' => '08',
                    'SEP' => '09', 'OCT' => '10', 'NOV' => '11', 'DEC' => '12'
                );
                $mon_upper = strtoupper( $mon );
                if ( isset( $month_map[ $mon_upper ] ) ) {
                    $month_num = $month_map[ $mon_upper ];
                    $comb = sprintf( '%04s-%02s-%02s %02s:%02s', $year, $month_num, $day, $hour, $min );
                    // Create DateTime from the combined string and format to desired readable style
                    $dt = DateTime::createFromFormat( 'Y-m-d H:i', $comb );
                    if ( $dt !== false ) {
                        $dt_formatted = $dt->format( 'Y-m-d g:ia' ); // e.g. 2025-10-08 1:00pm
                    } else {
                        $dt_formatted = $last['date_raw'] . ' ' . $last['time_raw'];
                    }
                } else {
                    // fallback
                    $dt_formatted = $last['date_raw'] . ' ' . $last['time_raw'];
                }
            } else {
                $dt_formatted = $last['date_raw'] . ' ' . $last['time_raw'];
            }
        } catch ( Exception $ex ) {
            $dt_formatted = $last['date_raw'] . ' ' . $last['time_raw'];
        }

        return array(
            'elevation_ft' => $last['elevation_ft'],
            'tailwater_ft' => $last['tailwater_ft'],
            'total_release_cfs' => $last['total_release_cfs'],
            'raw_line' => $last['raw_line'],
            'datetime_readable' => $dt_formatted,
        );
    }

    /**
     * Converts ISO timestamp into local readable format 'Y-m-d g:ia'.
     */
    private function iso_to_local_readable( $iso ) {
        try {
            $dt = new DateTime( $iso );
            return $dt->format( 'Y-m-d g:ia' );
        } catch ( Exception $ex ) {
            return $iso;
        }
    }

    /* -------------------------------------------------------------------------
       Shortcodes: Weather, Lake, Combined
       ---------------------------------------------------------------------- */

    /**
     * Weather shortcode
     * - Shows big temperature
     * - Shows Updated: YYYY-MM-DD g:ia
     * - Shows Humidity, Wind, Rain Chance
     */
    public function shortcode_weather( $atts = array() ) {
        wp_enqueue_script( 'skc-frontend' );

        return '<div class="skc-frontend-root" data-component="weather"></div>';
    }

    public function shortcode_lake( $atts = array() ) {
        wp_enqueue_script( 'skc-frontend' );

        return '<div class="skc-frontend-root" data-component="lake"></div>';
    }

    /**
     * Combined shortcode: show both weather and lake cards together.
     */
    public function shortcode_weather_lake( $atts = array() ) {
        $atts = shortcode_atts( array( 'show' => 'weather,lake,floodpool' ), $atts, 'skc_weather_lake' );
        $show = strtolower( sanitize_text_field( $atts['show'] ) );

        wp_enqueue_script( 'skc-frontend' );

        return '<div class="skc-frontend-root" data-component="weatherLake" data-show="' . esc_attr( $show ) . '"></div>';
    }

    public function shortcode_weather_7day( $atts = array() ) {
        $atts = shortcode_atts( array( 'days' => 7 ), $atts, 'skc_weather_7day' );
        $days = absint( $atts['days'] );
        if ( $days < 1 ) {
            $days = 7;
        }

        wp_enqueue_script( 'skc-frontend' );

        return '<div class="skc-frontend-root" data-component="forecast" data-days="' . esc_attr( $days ) . '"></div>';
    }

    /* -------------------------------------------------------------------------
       Logging helper
       ---------------------------------------------------------------------- */

    /**
     * Append an entry to the plugin log stored in options.
     * $push_as_entry optionally stores the last log into the main option for quick reference.
     */
    private function log( $level, $msg, $push_as_entry = false ) {
        $logs = get_option( self::LOG_OPTION, array() );
        $entry = array(
            'time' => current_time( 'mysql' ),
            'level' => $level,
            'msg' => $msg,
        );
        $logs[] = $entry;
        if ( count( $logs ) > 1000 ) {
            $logs = array_slice( $logs, -1000 );
        }
        update_option( self::LOG_OPTION, $logs );
        if ( $push_as_entry ) {
            $opt = get_option( self::OPTION_KEY, $this->defaults );
            $opt['_last_log'] = $entry;
            update_option( self::OPTION_KEY, $opt );
        }
    }

    /* -------------------------------------------------------------------------
       End of class
       ---------------------------------------------------------------------- */

} // end class SKC_Full_Plugin

// Instantiate plugin
$GLOBALS['skc_full_plugin'] = new SKC_Full_Plugin();


// Include blocks and additional features (added automatically)
if ( file_exists( __DIR__ . '/includes/blocks.php' ) ) {
    require_once __DIR__ . '/includes/blocks.php';
}

?>
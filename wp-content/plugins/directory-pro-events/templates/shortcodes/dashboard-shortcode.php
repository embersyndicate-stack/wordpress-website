<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * DPRO Dashboard Shortcode
 * - enqueues required CSS/JS
 * - outputs the dashboard shell with tabs
 */

function dpro_enqueue_dashboard_assets() {
    // Determine plugin URL safely
    if ( defined('DPRO_EVENTS_PLUGIN_URL') ) {
        $plugin_url = DPRO_EVENTS_PLUGIN_URL;
    } elseif ( defined('DPRO_EVENTS_PLUGIN_FILE') ) {
        $plugin_url = plugin_dir_url(DPRO_EVENTS_PLUGIN_FILE);
    } else {
        // Fallback: assume this file is in includes/shortcodes and go up 3 levels to plugin root
        $plugin_url = plugin_dir_url( dirname(__FILE__, 3) );
    }

    // Version fallback
    $ver = defined('DPRO_EVENTS_VERSION') ? DPRO_EVENTS_VERSION : '1.0.0';

    // Styles & scripts (assets must live at plugin_root/assets/...)
    wp_enqueue_style( 'dpro-dashboard-base', $plugin_url . 'assets/css/dpro-base.css', array(), $ver ); // optional base if exists
    wp_enqueue_style( 'dpro-dashboard-tabs', $plugin_url . 'assets/css/dashboard-tabs.css', array(), $ver );

    // Chart.js from CDN (latest stable v3/4 compatible). Adjust version if you prefer another CDN/version.
    wp_register_script( 'dpro-chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array(), null, true );
    wp_enqueue_script( 'dpro-chartjs' );

    wp_enqueue_script( 'dpro-dashboard-tabs', $plugin_url . 'assets/js/dashboard-tabs.js', array( 'jquery', 'dpro-chartjs' ), $ver, true );

    // Provide AJAX/rest URLs and nonce
    $localize = array(
        'ajax_url'      => admin_url( 'admin-ajax.php' ),
        'rest_base'     => rest_url(), // base for REST calls
        'plugin_url'    => $plugin_url,
        'nonce'         => wp_create_nonce( 'wp_rest' ),
    );
    wp_localize_script( 'dpro-dashboard-tabs', 'DPRO_DASH', $localize );
}
add_action( 'wp_enqueue_scripts', 'dpro_enqueue_dashboard_assets' );


/**
 * Shortcode: [dpro_dashboard]
 */
function dpro_dashboard_shortcode( $atts = array() ) {
    // ensure assets are enqueued when shortcode is present on page
    dpro_enqueue_dashboard_assets();

    ob_start();
    ?>
    <div id="dpro-events-dashboard" class="dpro-dashboard">
        <nav class="dpro-dashboard-nav" role="navigation" aria-label="Events Dashboard">
            <ul>
                <li class="active" data-tab="my-events"><a href="#my-events">My Events</a></li>
                <li data-tab="create-event"><a href="#create-event">Create Event</a></li>
                <li data-tab="tickets"><a href="#tickets">Tickets</a></li>
                <li data-tab="analytics"><a href="#analytics">Analytics</a></li>
                <li data-tab="settings"><a href="#settings">Settings</a></li>
            </ul>
        </nav>

        <div class="dpro-dashboard-content">
            <section id="dpro-tab-my-events" class="dpro-tab-panel active" data-load="/dpro-events/v1/events">
                <div class="dpro-loading">Loading your events…</div>
                <div class="dpro-tab-inner" aria-live="polite"></div>
            </section>

            <section id="dpro-tab-create-event" class="dpro-tab-panel" data-load="">
                <div class="dpro-tab-inner">
                    <!-- Create event form will be injected by JS or shown static fallback -->
                    <div class="dpro-create-placeholder">Create event form will appear here.</div>
                </div>
            </section>

            <section id="dpro-tab-tickets" class="dpro-tab-panel" data-load="/dpro-events/v1/tickets">
                <div class="dpro-loading">Loading tickets…</div>
                <div class="dpro-tab-inner"></div>
            </section>

            <section id="dpro-tab-analytics" class="dpro-tab-panel" data-load="">
                <div class="dpro-tab-inner">
                    <canvas id="dpro-analytics-chart" width="600" height="250"></canvas>
                    <div class="dpro-analytics-message">If analytics do not load, ensure REST endpoints for analytics are present.</div>
                </div>
            </section>

            <section id="dpro-tab-settings" class="dpro-tab-panel" data-load="/dpro-events/v1/settings">
                <div class="dpro-loading">Loading settings…</div>
                <div class="dpro-tab-inner"></div>
            </section>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'dpro_dashboard', 'dpro_dashboard_shortcode' );

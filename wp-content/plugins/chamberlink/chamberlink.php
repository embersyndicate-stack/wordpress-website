<?php
/**
 * Plugin Name: ChamberLink Pro Dashboard
 * Description: Provides a per-user shortlink dashboard with analytics, QR codes, and configurable short URL domains.
 * Version: 1.0.0
 * Author: EmberSyndicate llc
 * Author URI: https://webtrl.com
 * License: GPL2+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: chamberlink
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CHAMBERLINK_VERSION', '1.0.0' );
define( 'CHAMBERLINK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CHAMBERLINK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CHAMBERLINK_PLUGIN_DIR . 'includes/class-chamberlink-activator.php';
require_once CHAMBERLINK_PLUGIN_DIR . 'includes/class-chamberlink-admin.php';
require_once CHAMBERLINK_PLUGIN_DIR . 'includes/class-chamberlink-landing.php';
require_once CHAMBERLINK_PLUGIN_DIR . 'includes/class-chamberlink-rest.php';
require_once CHAMBERLINK_PLUGIN_DIR . 'includes/class-chamberlink-tracking.php';

final class ChamberLink_Plugin {

    /**
     * Instance of the plugin.
     *
     * @var ChamberLink_Plugin|null
     */
    private static $instance = null;

    /**
     * Plugin settings.
     *
     * @var array
     */
    private $settings = [];

    /**
     * Whether the dashboard script has already been localised for this request.
     *
     * @var bool
     */
    private $dashboard_localised = false;

    /**
     * Retrieve the singleton instance.
     *
     * @return ChamberLink_Plugin
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {
        ChamberLink_Activator::maybe_upgrade_schema();

        $this->settings = ChamberLink_Admin::get_settings();

        register_activation_hook( __FILE__, [ 'ChamberLink_Activator', 'activate' ] );
        register_deactivation_hook( __FILE__, [ 'ChamberLink_Activator', 'deactivate' ] );

        add_action( 'init', [ $this, 'register_shortcodes' ] );
        add_action( 'init', [ $this, 'register_rewrite' ] );
        add_filter( 'query_vars', [ $this, 'register_query_var' ] );
        add_action( 'template_redirect', [ 'ChamberLink_Tracking', 'maybe_redirect' ] );
        add_action( 'template_redirect', [ 'ChamberLink_Landing', 'maybe_render' ] );
        add_action( 'admin_menu', [ 'ChamberLink_Admin', 'register_menu' ] );
        add_action( 'admin_init', [ 'ChamberLink_Admin', 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ 'ChamberLink_Admin', 'enqueue_assets' ] );
        add_action( 'rest_api_init', [ 'ChamberLink_REST', 'register_routes' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
    }

    /**
     * Register dashboard shortcode.
     */
    public function register_shortcodes() {
        add_shortcode( 'chamberlink_dashboard', [ $this, 'render_dashboard_shortcode' ] );
    }

    /**
     * Render the dashboard shortcode wrapper and enqueue assets.
     *
     * @return string
     */
    public function render_dashboard_shortcode() {
        if ( ! is_user_logged_in() ) {
            return '<p class="chamberlink-login-notice">' . esc_html__( 'You must be logged in to manage your short links.', 'chamberlink' ) . '</p>';
        }

        $this->prepare_dashboard_assets();
        $this->localize_dashboard_script();

        wp_enqueue_script( 'chamberlink-dashboard' );
        wp_enqueue_style( 'chamberlink-dashboard' );

        if ( wp_script_is( 'ch12-react-dashboard', 'registered' ) ) {
            wp_enqueue_style( 'ch12-react-dashboard' );
            wp_enqueue_script( 'ch12-react-dashboard' );

            $current_user = wp_get_current_user();

            $menu_items = array(
                array(
                    'id'          => 'create',
                    'label'       => esc_html__( 'Create Link', 'chamberlink' ),
                    'icon'        => 'dashicons-admin-links',
                    'description' => esc_html__( 'Generate new short links with UTM tracking and advanced options.', 'chamberlink' ),
                    'active'      => true,
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'chamberlink:set-tab',
                        'detail' => array( 'tab' => 'create' ),
                    ),
                    'match'       => array( 'tab' => 'create' ),
                ),
                array(
                    'id'          => 'all-links',
                    'label'       => esc_html__( 'All Links', 'chamberlink' ),
                    'icon'        => 'dashicons-list-view',
                    'description' => esc_html__( 'Audit every short link, copy URLs, and monitor status at a glance.', 'chamberlink' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'chamberlink:set-tab',
                        'detail' => array( 'tab' => 'all-links' ),
                    ),
                    'match'       => array( 'tab' => 'all-links' ),
                ),
                array(
                    'id'          => 'landing',
                    'label'       => esc_html__( 'Landing Pages', 'chamberlink' ),
                    'icon'        => 'dashicons-admin-page',
                    'description' => esc_html__( 'Design branded landing pages to pair with campaigns and QR codes.', 'chamberlink' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'chamberlink:set-tab',
                        'detail' => array( 'tab' => 'landing' ),
                    ),
                    'match'       => array( 'tab' => 'landing' ),
                ),
                array(
                    'id'          => 'qr',
                    'label'       => esc_html__( 'QR Codes', 'chamberlink' ),
                    'icon'        => 'dashicons-media-code',
                    'description' => esc_html__( 'Generate, preview, and download QR codes for each branded short link.', 'chamberlink' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'chamberlink:set-tab',
                        'detail' => array( 'tab' => 'qr' ),
                    ),
                    'match'       => array( 'tab' => 'qr' ),
                ),
                array(
                    'id'          => 'analytics',
                    'label'       => esc_html__( 'Analytics', 'chamberlink' ),
                    'icon'        => 'dashicons-chart-pie',
                    'description' => esc_html__( 'Understand click performance, referrers, and geo insights for campaigns.', 'chamberlink' ),
                    'command'     => array(
                        'type'   => 'event',
                        'name'   => 'chamberlink:set-tab',
                        'detail' => array( 'tab' => 'analytics' ),
                    ),
                    'match'       => array( 'tab' => 'analytics' ),
                ),
            );

            $shortlinks_dashboard_config = array(
                'slug'            => 'shortlinks',
                'rootSelector'    => '#chamberlink-dashboard-shell',
                'contentSelector' => '#chamberlink-dashboard',
                'detachContent'   => true,
                'cleanContainer'  => true,
                'brand'           => array(
                    'logoText' => 'SL',
                    'title'    => esc_html__( 'ChamberLink Shortlinks', 'chamberlink' ),
                    'tagline'  => esc_html__( 'Campaign Microsites & QR Codes', 'chamberlink' ),
                ),
                'description'     => esc_html__( 'Build branded links, landing pages, and QR codes for every campaign.', 'chamberlink' ),
                'navigationLabel' => esc_html__( 'Shortlink Tools', 'chamberlink' ),
                'user'            => array(
                    'name'   => $current_user ? $current_user->display_name : '',
                    'email'  => $current_user ? $current_user->user_email : '',
                    'avatar' => $current_user ? esc_url_raw( get_avatar_url( $current_user->ID, array( 'size' => 96 ) ) ) : '',
                ),
                'menuItems'       => $menu_items,
                'menuActiveEvent' => 'chamberlink:tab-changed',
                'theme'           => array(
                    'brandColor'     => '#6366f1',
                    'brandAccent'    => '#8b5cf6',
                    'brandSoftColor' => '#ede9fe',
                    'surfaceColor'   => '#f8fafc',
                    'panelColor'     => '#ffffff',
                    'mutedColor'     => '#475569',
                    'inkColor'       => '#0f172a',
                    'borderColor'    => 'rgba(15, 23, 42, 0.08)',
                ),
            );

            wp_add_inline_script(
                'ch12-react-dashboard',
                'window.ch12ReactDashboards = window.ch12ReactDashboards || []; window.ch12ReactDashboards.push(' . wp_json_encode( $shortlinks_dashboard_config ) . ');',
                'before'
            );
        }

        return '<div id="chamberlink-dashboard-shell" class="ch12-dashboard-legacy"><div id="chamberlink-dashboard"></div></div>';
    }

    /**
     * Register rewrite rules for short URLs.
     */
    public function register_rewrite() {
        $settings       = ChamberLink_Admin::get_settings();
        $base_path      = ! empty( $settings['base_path'] ) ? $settings['base_path'] : 'go';
        $landing_path   = ChamberLink_Landing::get_base_path();

        add_rewrite_rule( '^' . preg_quote( $base_path, '/' ) . '/([^/]+)/?$', 'index.php?chamberlink_slug=$matches[1]', 'top' );
        add_rewrite_rule( '^' . preg_quote( $landing_path, '/' ) . '/([^/]+)/?$', 'index.php?chamberlink_landing=$matches[1]', 'top' );
    }

    /**
     * Register custom query var.
     *
     * @param array $vars Query vars.
     *
     * @return array
     */
    public function register_query_var( $vars ) {
        $vars[] = 'chamberlink_slug';
        $vars[] = 'chamberlink_landing';
        // Support legacy query vars from the Shortcoder branding so existing rewrites continue to work.
        $vars[] = 'shortcoder_slug';
        $vars[] = 'shortcoder_landing';
        return $vars;
    }

    /**
     * Register dashboard assets.
     */
    public function register_assets() {
        if ( is_admin() ) {
            return;
        }

        $this->prepare_dashboard_assets();
        $this->localize_dashboard_script();
    }

    /**
     * Register dashboard scripts and styles if they are not already registered.
     */
    private function prepare_dashboard_assets() {
        $deps = [ 'wp-element', 'wp-api-fetch' ];

        if ( ! wp_script_is( 'chamberlink-chartjs', 'registered' ) ) {
            wp_register_script(
                'chamberlink-chartjs',
                'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js',
                [],
                '4.4.4',
                true
            );
        }

        if ( ! wp_script_is( 'chamberlink-qrcode', 'registered' ) ) {
            wp_register_script(
                'chamberlink-qrcode',
                'https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js',
                [],
                '1.5.3',
                true
            );
        }

        if ( ! wp_script_is( 'chamberlink-dashboard', 'registered' ) ) {
            wp_register_script(
                'chamberlink-dashboard',
                CHAMBERLINK_PLUGIN_URL . 'assets/js/dashboard.js',
                array_merge( $deps, [ 'chamberlink-chartjs', 'chamberlink-qrcode' ] ),
                CHAMBERLINK_VERSION,
                true
            );
        }

        if ( ! wp_style_is( 'chamberlink-dashboard', 'registered' ) ) {
            wp_register_style(
                'chamberlink-dashboard',
                CHAMBERLINK_PLUGIN_URL . 'assets/css/dashboard.css',
                [],
                CHAMBERLINK_VERSION
            );
        }
    }

    /**
     * Localise the dashboard script with runtime configuration for the logged-in user.
     */
    private function localize_dashboard_script() {
        if ( $this->dashboard_localised ) {
            return;
        }

        if ( ! is_user_logged_in() ) {
            return;
        }

        $current_user = wp_get_current_user();

        wp_localize_script( 'chamberlink-dashboard', 'ChamberLinkDashboard', [
            'root'       => esc_url_raw( rest_url( 'chamberlink/v1' ) ),
            'restRoot'   => esc_url_raw( rest_url() ),
            'namespace'  => 'chamberlink/v1',
            'nonce'      => wp_create_nonce( 'wp_rest' ),
            'user'       => [
                'id'    => get_current_user_id(),
                'name'  => $current_user->display_name,
                'email' => $current_user->user_email,
            ],
            'settings'   => ChamberLink_Admin::get_settings(),
            'landing'    => [
                'basePath'      => ChamberLink_Landing::get_base_path(),
                'designerGuide' => ChamberLink_Landing::get_designer_defaults(),
            ],
            'i18n'       => [
                'dashboardHeading'    => esc_html__( 'ChamberLink Dashboard', 'chamberlink' ),
                'dashboardSubtitle'   => esc_html__( 'Track performance, share branded links, and experiment with destinations.', 'chamberlink' ),
                'title'               => esc_html__( 'Title', 'chamberlink' ),
                'titlePlaceholder'    => esc_html__( 'Campaign name (optional)', 'chamberlink' ),
                'targetUrl'           => esc_html__( 'Destination URL', 'chamberlink' ),
                    'slug'                => esc_html__( 'Slug', 'chamberlink' ),
                    'slugPlaceholder'     => esc_html__( 'custom-slug', 'chamberlink' ),
                    'domain'              => esc_html__( 'Domain', 'chamberlink' ),
                    'create'              => esc_html__( 'Create Short Link', 'chamberlink' ),
                    'update'              => esc_html__( 'Update Link', 'chamberlink' ),
                    'delete'              => esc_html__( 'Delete', 'chamberlink' ),
                    'cancel'              => esc_html__( 'Cancel', 'chamberlink' ),
                    'copy'                => esc_html__( 'Copy', 'chamberlink' ),
                    'copied'              => esc_html__( 'Copied!', 'chamberlink' ),
                    'created'             => esc_html__( 'Short link created.', 'chamberlink' ),
                    'updated'             => esc_html__( 'Short link updated.', 'chamberlink' ),
                    'deletedMessage'      => esc_html__( 'Short link deleted.', 'chamberlink' ),
                    'confirmDelete'       => esc_html__( 'Delete this short link?', 'chamberlink' ),
                    'linksTab'            => esc_html__( 'Create Link', 'chamberlink' ),
                    'allLinksTab'         => esc_html__( 'All Short Links', 'chamberlink' ),
                    'qrTab'               => esc_html__( 'QR Codes', 'chamberlink' ),
                    'analyticsTab'        => esc_html__( 'Analytics', 'chamberlink' ),
                    'createTitle'         => esc_html__( 'Create or Edit Short Links', 'chamberlink' ),
                    'linksEmpty'          => esc_html__( 'No short links yet. Create one to get started.', 'chamberlink' ),
                    'view'                => esc_html__( 'View', 'chamberlink' ),
                    'analyticsAction'     => esc_html__( 'View Analytics', 'chamberlink' ),
                    'shortUrl'            => esc_html__( 'Short URL', 'chamberlink' ),
                    'clicksLabel'         => esc_html__( 'Clicks', 'chamberlink' ),
                    'qrHeading'           => esc_html__( 'Generate QR Codes', 'chamberlink' ),
                    'qrTabIntro'          => esc_html__( 'Turn your branded short links into downloadable QR codes in seconds.', 'chamberlink' ),
                    'qrSourceLink'        => esc_html__( 'Use an existing short link', 'chamberlink' ),
                    'qrSourceCustom'      => esc_html__( 'Use a custom URL', 'chamberlink' ),
                    'qrPlaceholder'       => esc_html__( 'https://destination-url.com', 'chamberlink' ),
                    'qrGenerate'          => esc_html__( 'Generate QR Code', 'chamberlink' ),
                    'qrGenerating'        => esc_html__( 'Generating…', 'chamberlink' ),
                    'qrDownload'          => esc_html__( 'Download PNG', 'chamberlink' ),
                    'qrGenerated'         => esc_html__( 'QR code generated.', 'chamberlink' ),
                    'qrError'             => esc_html__( 'Unable to generate a QR code for this URL.', 'chamberlink' ),
                    'qrLimitReached'      => esc_html__( 'You have reached your QR code limit.', 'chamberlink' ),
                    'linkLimitReached'    => esc_html__( 'You have reached your short link limit.', 'chamberlink' ),
                    'qrSelectLink'        => esc_html__( 'Select a short link', 'chamberlink' ),
                    'qrCustomLabel'       => esc_html__( 'Destination URL', 'chamberlink' ),
                    'qrSelectError'       => esc_html__( 'Please select a short link to generate a QR code.', 'chamberlink' ),
                    'qrCustomRequired'    => esc_html__( 'Please enter a destination URL to generate a QR code.', 'chamberlink' ),
                    'qrPreviewHelp'       => esc_html__( 'Generate a QR code to preview and download it here.', 'chamberlink' ),
                    'qrHistoryHeading'    => esc_html__( 'Saved QR codes', 'chamberlink' ),
                    'qrHistoryEmpty'      => esc_html__( 'No QR codes generated yet. Create one to see it here.', 'chamberlink' ),
                    'qrCreatedLabel'      => esc_html__( 'Created', 'chamberlink' ),
                    'analyticsInstructions' => esc_html__( 'Choose a link from the list to explore detailed analytics.', 'chamberlink' ),
                    'analyticsListHeading'  => esc_html__( 'Link analytics', 'chamberlink' ),
                    'analyticsListDescription' => esc_html__( 'Select any short link below to view detailed performance insights.', 'chamberlink' ),
                    'analyticsBackToList'   => esc_html__( 'Back to analytics list', 'chamberlink' ),
                    'analyticsLoading'    => esc_html__( 'Loading analytics…', 'chamberlink' ),
                    'analyticsEmpty'      => esc_html__( 'No analytics data yet. Share your short link to start tracking clicks.', 'chamberlink' ),
                    'noReferrers'         => esc_html__( 'No referrer data yet.', 'chamberlink' ),
                    'noCountries'         => esc_html__( 'No country data yet.', 'chamberlink' ),
                    'totalLinksLabel'     => esc_html__( 'Total links', 'chamberlink' ),
                    'totalClicksLabel'    => esc_html__( 'Total clicks', 'chamberlink' ),
                    'activeLinksLabel'    => esc_html__( 'Active links', 'chamberlink' ),
                    'usageHeading'        => esc_html__( 'Usage limits', 'chamberlink' ),
                    'usageLinksLabel'     => esc_html__( 'Short links', 'chamberlink' ),
                    'usageLandingLabel'   => esc_html__( 'Landing pages', 'chamberlink' ),
                    'usageQrLabel'        => esc_html__( 'QR codes', 'chamberlink' ),
                    'usageRemainingFormat'=> esc_html__( '%1$s of %2$s remaining', 'chamberlink' ),
                    'usageUnlimited'      => esc_html__( 'Unlimited', 'chamberlink' ),
                    'usageUsedUnlimited'  => esc_html__( '%1$s created', 'chamberlink' ),
                    'usageUsedOfLimit'    => esc_html__( '%1$s used of %2$s', 'chamberlink' ),
                    'searchLabel'         => esc_html__( 'Search links', 'chamberlink' ),
                    'searchPlaceholder'   => esc_html__( 'Filter by title, slug, or URL…', 'chamberlink' ),
                    'linkListHeading'     => esc_html__( 'All short links', 'chamberlink' ),
                    'untitledLink'        => esc_html__( 'Untitled link', 'chamberlink' ),
                    'statusHeading'       => esc_html__( 'Status', 'chamberlink' ),
                    'linkStatusActive'    => esc_html__( 'Active', 'chamberlink' ),
                    'linkStatusExpiring'  => esc_html__( 'Expiring soon', 'chamberlink' ),
                    'linkStatusExpired'   => esc_html__( 'Expired', 'chamberlink' ),
                    'linkExpiresLabel'    => esc_html__( 'Expires', 'chamberlink' ),
                    'noneLabel'           => esc_html__( 'None', 'chamberlink' ),
                    'gettingStartedHeading' => esc_html__( 'Getting started', 'chamberlink' ),
                    'gettingStartedSteps' => [
                        esc_html__( 'Add your branded domain under Settings → ChamberLink.', 'chamberlink' ),
                        esc_html__( 'Paste the destination URL and customise the slug if you need a vanity link.', 'chamberlink' ),
                        esc_html__( 'Toggle Advanced options to add UTM tracking or A/B test destinations.', 'chamberlink' ),
                        esc_html__( 'Share the short link or download a QR code to launch your campaign.', 'chamberlink' ),
                    ],
                    'advancedToggle'      => esc_html__( 'Show advanced options', 'chamberlink' ),
                    'advancedCollapse'    => esc_html__( 'Hide advanced options', 'chamberlink' ),
                    'utmHeading'          => esc_html__( 'Campaign tracking (optional)', 'chamberlink' ),
                    'utmHelper'           => esc_html__( 'Append UTM parameters automatically to measure performance in your analytics platform.', 'chamberlink' ),
                    'utmSourceLabel'      => esc_html__( 'UTM Source', 'chamberlink' ),
                    'utmMediumLabel'      => esc_html__( 'UTM Medium', 'chamberlink' ),
                    'utmCampaignLabel'    => esc_html__( 'UTM Campaign', 'chamberlink' ),
                    'utmTermLabel'        => esc_html__( 'UTM Term', 'chamberlink' ),
                    'utmContentLabel'     => esc_html__( 'UTM Content', 'chamberlink' ),
                    'notesLabel'          => esc_html__( 'Internal notes', 'chamberlink' ),
                    'notesPlaceholder'    => esc_html__( 'Add launch notes, stakeholders, or reminders for your team.', 'chamberlink' ),
                    'expiresLabel'        => esc_html__( 'Expiration date (optional)', 'chamberlink' ),
                    'abTestingHeading'    => esc_html__( 'Enable A/B testing', 'chamberlink' ),
                    'abTestingHelper'     => esc_html__( 'Rotate visitors between destinations to compare performance.', 'chamberlink' ),
                    'emptyVariants'       => esc_html__( 'No alternate destinations yet. Add one below to start testing.', 'chamberlink' ),
                    'variantLabelLabel'   => esc_html__( 'Variant name', 'chamberlink' ),
                    'variantUrlLabel'     => esc_html__( 'Variant URL', 'chamberlink' ),
                    'variantWeightLabel'  => esc_html__( 'Traffic split', 'chamberlink' ),
                    'removeVariant'       => esc_html__( 'Remove', 'chamberlink' ),
                    'addVariantButton'    => esc_html__( 'Add variant', 'chamberlink' ),
                    'linkCreatedLabel'    => esc_html__( 'Created', 'chamberlink' ),
                    'linkUpdatedLabel'    => esc_html__( 'Last updated', 'chamberlink' ),
                    'linkExpiredLabel'    => esc_html__( 'Expired on', 'chamberlink' ),
                    'notesHeading'        => esc_html__( 'Notes', 'chamberlink' ),
                    'notesEmpty'          => esc_html__( 'No notes yet.', 'chamberlink' ),
                    'utmSummaryHeading'   => esc_html__( 'UTM parameters', 'chamberlink' ),
                    'utmSummaryEmpty'     => esc_html__( 'No UTM parameters configured.', 'chamberlink' ),
                    'qrCode'              => esc_html__( 'QR Code', 'chamberlink' ),
                    'totalClicks'         => esc_html__( 'Total Clicks', 'chamberlink' ),
                    'referrersChartLabel' => esc_html__( 'Top referrers', 'chamberlink' ),
                    'countriesChartLabel' => esc_html__( 'Top countries', 'chamberlink' ),
                    'dailyChartLabel'     => esc_html__( 'Daily clicks', 'chamberlink' ),
                    'variantPerformanceLabel' => esc_html__( 'Variant performance', 'chamberlink' ),
                    'variantPerformanceEmpty' => esc_html__( 'No variant data yet.', 'chamberlink' ),
                    'variantPrimaryLabel' => esc_html__( 'Primary destination', 'chamberlink' ),
                    'recentClicksLabel'   => esc_html__( 'Recent engagement', 'chamberlink' ),
                    'recentClicksEmpty'   => esc_html__( 'No clicks recorded yet.', 'chamberlink' ),
                    'bestDayLabel'        => esc_html__( 'Best day', 'chamberlink' ),
                    'bestDayFallback'     => esc_html__( '—', 'chamberlink' ),
                    'directTrafficLabel'  => esc_html__( 'Direct traffic', 'chamberlink' ),
                    'variantLabelShort'   => esc_html__( 'Variant', 'chamberlink' ),
                    'countryLabel'        => esc_html__( 'Country', 'chamberlink' ),
                    'landingTab'          => esc_html__( 'Landing Pages', 'chamberlink' ),
                    'landingStepBasics'   => esc_html__( 'Basics', 'chamberlink' ),
                    'landingStepTheme'    => esc_html__( 'Design', 'chamberlink' ),
                    'landingStepContent'  => esc_html__( 'Content', 'chamberlink' ),
                    'landingEmpty'        => esc_html__( 'No landing pages yet. Design your first experience to start sharing branded destinations.', 'chamberlink' ),
                    'landingCreate'       => esc_html__( 'Create landing page', 'chamberlink' ),
                    'landingUpdate'       => esc_html__( 'Update landing page', 'chamberlink' ),
                    'landingTitle'        => esc_html__( 'Landing page title', 'chamberlink' ),
                    'landingSlug'         => esc_html__( 'Landing page URL slug', 'chamberlink' ),
                    'landingShortSlug'    => esc_html__( 'Short link slug', 'chamberlink' ),
                    'landingHeroHeading'  => esc_html__( 'Hero heading', 'chamberlink' ),
                    'landingHeroSubheading' => esc_html__( 'Hero subheading', 'chamberlink' ),
                    'landingHeroCtaLabel' => esc_html__( 'Call-to-action label', 'chamberlink' ),
                    'landingHeroCtaUrl'   => esc_html__( 'Call-to-action URL', 'chamberlink' ),
                    'landingHeroImage'    => esc_html__( 'Hero illustration URL (optional)', 'chamberlink' ),
                    'landingBrandColor'   => esc_html__( 'Brand accent colour', 'chamberlink' ),
                    'landingBackground'   => esc_html__( 'Background gradient', 'chamberlink' ),
                    'landingTextColor'    => esc_html__( 'Body text colour', 'chamberlink' ),
                    'landingButtonTextColor' => esc_html__( 'Button text colour', 'chamberlink' ),
                    'landingFeatures'     => esc_html__( 'Feature highlights', 'chamberlink' ),
                    'landingFeatureIcon'  => esc_html__( 'Icon or emoji', 'chamberlink' ),
                    'landingFeatureTitle' => esc_html__( 'Feature title', 'chamberlink' ),
                    'landingFeatureDescription' => esc_html__( 'Feature description', 'chamberlink' ),
                    'landingAddFeature'   => esc_html__( 'Add feature', 'chamberlink' ),
                    'landingRemoveFeature' => esc_html__( 'Remove feature', 'chamberlink' ),
                    'landingTestimonials' => esc_html__( 'Testimonials', 'chamberlink' ),
                    'landingTestimonialQuote' => esc_html__( 'Quote', 'chamberlink' ),
                    'landingTestimonialAuthor' => esc_html__( 'Author name', 'chamberlink' ),
                    'landingTestimonialRole' => esc_html__( 'Role or company', 'chamberlink' ),
                    'landingAddTestimonial' => esc_html__( 'Add testimonial', 'chamberlink' ),
                    'landingRemoveTestimonial' => esc_html__( 'Remove testimonial', 'chamberlink' ),
                    'landingFooterNote'   => esc_html__( 'Footer note', 'chamberlink' ),
                    'landingPreview'      => esc_html__( 'Live preview', 'chamberlink' ),
                    'landingCreated'      => esc_html__( 'Landing page published.', 'chamberlink' ),
                    'landingUpdatedMessage' => esc_html__( 'Landing page updated.', 'chamberlink' ),
                    'landingUrl'          => esc_html__( 'Landing page URL', 'chamberlink' ),
                    'landingShortUrl'     => esc_html__( 'Short link URL', 'chamberlink' ),
                    'landingDesignHelp'   => esc_html__( 'Tweak colours, copy, and layout to craft an on-brand destination.', 'chamberlink' ),
                    'landingLimitReached' => esc_html__( 'You have reached your landing page limit.', 'chamberlink' ),
                'landingReset'        => esc_html__( 'Reset designer', 'chamberlink' ),
                'landingDeleteConfirm' => esc_html__( 'Delete this landing page?', 'chamberlink' ),
                'landingDeleted'      => esc_html__( 'Landing page deleted.', 'chamberlink' ),
                'landingSyncing'      => esc_html__( 'Saving landing page…', 'chamberlink' ),
                'wizardBack'          => esc_html__( 'Back', 'chamberlink' ),
                'wizardNext'          => esc_html__( 'Next', 'chamberlink' ),
                'wizardPreview'       => esc_html__( 'Live preview', 'chamberlink' ),
                'previewBlocked'      => esc_html__( 'Please allow pop-ups to open the preview.', 'chamberlink' ),
            ],
        ] );

        $this->dashboard_localised = true;
    }

    /**
     * Build a short URL for a slug.
     *
     * @param string      $slug   Slug to append.
     * @param string|null $domain Domain override.
     *
     * @return string
     */
    public static function build_short_url( $slug, $domain = null ) {
        $settings  = ChamberLink_Admin::get_settings();
        $base_path = ! empty( $settings['base_path'] ) ? $settings['base_path'] : 'go';
        $slug      = trim( $slug );
        $domain    = $domain ? untrailingslashit( $domain ) : home_url();

        return trailingslashit( $domain ) . trailingslashit( $base_path ) . rawurlencode( $slug );
    }
}

ChamberLink_Plugin::instance();
<?php
/**
 * Admin settings and management.
 *
 * @package ChamberLink
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ChamberLink_Admin {

    /**
     * Register the plugin settings menu.
     */
    public static function register_menu() {
        $capability = 'manage_options';

        add_menu_page(
            __( 'ChamberLink Dashboard', 'chamberlink' ),
            __( 'ChamberLink', 'chamberlink' ),
            $capability,
            'chamberlink-admin',
            [ __CLASS__, 'render_admin_dashboard' ],
            'dashicons-admin-links',
            56
        );

        add_submenu_page(
            'chamberlink-admin',
            __( 'Admin Dashboard', 'chamberlink' ),
            __( 'Admin Dashboard', 'chamberlink' ),
            $capability,
            'chamberlink-admin',
            [ __CLASS__, 'render_admin_dashboard' ]
        );

        add_submenu_page(
            'chamberlink-admin',
            __( 'Settings', 'chamberlink' ),
            __( 'Settings', 'chamberlink' ),
            $capability,
            'chamberlink-settings',
            [ __CLASS__, 'render_settings_page' ]
        );
    }

    /**
     * Render admin dashboard shell.
     */
    public static function render_admin_dashboard() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        echo '<div class="wrap chamberlink-admin-dashboard"><h1>' . esc_html__( 'ChamberLink overview', 'chamberlink' ) . '</h1><div id="chamberlink-admin-app" class="chamberlink-admin-app"></div></div>';
    }

    /**
     * Enqueue admin assets for custom pages.
     *
     * @param string $hook Current admin hook.
     */
    public static function enqueue_assets( $hook ) {
        $allowed_hooks = [ 'toplevel_page_chamberlink-admin', 'chamberlink_page_chamberlink-admin' ];

        if ( ! in_array( $hook, $allowed_hooks, true ) ) {
            return;
        }

        if ( ! wp_script_is( 'chamberlink-chartjs', 'registered' ) ) {
            wp_register_script(
                'chamberlink-chartjs',
                'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js',
                [],
                '4.4.4',
                true
            );
        }

        if ( ! wp_script_is( 'chamberlink-admin-dashboard', 'registered' ) ) {
            wp_register_script(
                'chamberlink-admin-dashboard',
                CHAMBERLINK_PLUGIN_URL . 'assets/js/admin-dashboard.js',
                [ 'wp-element', 'wp-api-fetch', 'chamberlink-chartjs' ],
                CHAMBERLINK_VERSION,
                true
            );
        }

        if ( ! wp_style_is( 'chamberlink-admin-dashboard', 'registered' ) ) {
            wp_register_style(
                'chamberlink-admin-dashboard',
                CHAMBERLINK_PLUGIN_URL . 'assets/css/admin-dashboard.css',
                [],
                CHAMBERLINK_VERSION
            );
        }

        wp_enqueue_script( 'chamberlink-admin-dashboard' );
        wp_enqueue_style( 'chamberlink-admin-dashboard' );

        wp_localize_script(
            'chamberlink-admin-dashboard',
            'ChamberLinkAdminDashboard',
            [
                'root'      => esc_url_raw( rest_url( 'chamberlink/v1' ) ),
                'namespace' => 'chamberlink/v1',
                'nonce'     => wp_create_nonce( 'wp_rest' ),
                'settings'  => self::get_settings(),
                'strings'   => [
                    'searchPlaceholder' => esc_html__( 'Search by title, slug, or owner…', 'chamberlink' ),
                    'totalLinks'        => esc_html__( 'Total links', 'chamberlink' ),
                    'totalClicks'       => esc_html__( 'Total clicks', 'chamberlink' ),
                    'activeLinks'       => esc_html__( 'Active links', 'chamberlink' ),
                    'expiredLinks'      => esc_html__( 'Expired', 'chamberlink' ),
                    'expired'           => esc_html__( 'Expired', 'chamberlink' ),
                    'active'            => esc_html__( 'Active', 'chamberlink' ),
                    'bestDayLabel'      => esc_html__( 'Best day', 'chamberlink' ),
                    'tableHeading'      => esc_html__( 'All short links', 'chamberlink' ),
                    'title'             => esc_html__( 'Title', 'chamberlink' ),
                    'shortUrl'          => esc_html__( 'Short URL', 'chamberlink' ),
                    'ownerHeading'      => esc_html__( 'Owner', 'chamberlink' ),
                    'linkHeading'       => esc_html__( 'Short link', 'chamberlink' ),
                    'targetHeading'     => esc_html__( 'Destination', 'chamberlink' ),
                    'clicksHeading'     => esc_html__( 'Clicks', 'chamberlink' ),
                    'statusHeading'     => esc_html__( 'Status', 'chamberlink' ),
                    'actionsHeading'    => esc_html__( 'Actions', 'chamberlink' ),
                    'viewAnalytics'     => esc_html__( 'Analytics', 'chamberlink' ),
                    'editLink'          => esc_html__( 'Edit', 'chamberlink' ),
                    'deleteLink'        => esc_html__( 'Delete', 'chamberlink' ),
                    'confirmDelete'     => esc_html__( 'Are you sure you want to delete this link?', 'chamberlink' ),
                    'deleted'           => esc_html__( 'Link deleted.', 'chamberlink' ),
                    'updated'           => esc_html__( 'Link updated.', 'chamberlink' ),
                    'updateButton'      => esc_html__( 'Save changes', 'chamberlink' ),
                    'cancelButton'      => esc_html__( 'Cancel', 'chamberlink' ),
                    'ownerEmail'        => esc_html__( 'Owner email', 'chamberlink' ),
                    'slug'              => esc_html__( 'Slug', 'chamberlink' ),
                    'domain'            => esc_html__( 'Domain', 'chamberlink' ),
                    'createdAt'         => esc_html__( 'Created', 'chamberlink' ),
                    'landingAttached'   => esc_html__( 'Landing page', 'chamberlink' ),
                    'noLanding'         => esc_html__( 'None linked', 'chamberlink' ),
                    'copyLink'          => esc_html__( 'Copy URL', 'chamberlink' ),
                    'copied'            => esc_html__( 'Copied!', 'chamberlink' ),
                    'analyticsHeading'  => esc_html__( 'Performance overview', 'chamberlink' ),
                    'analyticsEmpty'    => esc_html__( 'No analytics available for this link yet.', 'chamberlink' ),
                    'referrers'         => esc_html__( 'Top referrers', 'chamberlink' ),
                    'noneLabel'         => esc_html__( 'None', 'chamberlink' ),
                    'loading'           => esc_html__( 'Loading…', 'chamberlink' ),
                    'searchLabel'       => esc_html__( 'Filter links', 'chamberlink' ),
                    'emptyState'        => esc_html__( 'No links found. Encourage your team to create their first short link.', 'chamberlink' ),
                ],
            ]
        );
    }

    /**
     * Register plugin settings.
     */
    public static function register_settings() {
        register_setting( 'chamberlink_settings_group', 'chamberlink_settings', [ __CLASS__, 'sanitize_settings' ] );

        add_settings_section(
            'chamberlink_settings_main',
            __( 'Short URL Configuration', 'chamberlink' ),
            '__return_false',
            'chamberlink-settings'
        );

        add_settings_field(
            'chamberlink_domains',
            __( 'Allowed Domains', 'chamberlink' ),
            [ __CLASS__, 'render_domains_field' ],
            'chamberlink-settings',
            'chamberlink_settings_main'
        );

        add_settings_field(
            'chamberlink_base_path',
            __( 'Short URL Path', 'chamberlink' ),
            [ __CLASS__, 'render_base_path_field' ],
            'chamberlink-settings',
            'chamberlink_settings_main'
        );

        add_settings_field(
            'chamberlink_auto_slug',
            __( 'Auto-generate Slugs', 'chamberlink' ),
            [ __CLASS__, 'render_auto_slug_field' ],
            'chamberlink-settings',
            'chamberlink_settings_main'
        );
    }

    /**
     * Render settings page markup.
     */
    public static function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        ?>
        <div class="wrap chamberlink-settings-wrap">
            <h1><?php esc_html_e( 'ChamberLink Settings', 'chamberlink' ); ?></h1>
            <p class="chamberlink-settings__lede"><?php esc_html_e( 'Connect your branded domain and define how short links are generated. Use the quick-start checklist to mirror the Bitly experience for non-technical teammates.', 'chamberlink' ); ?></p>

            <style>
                .chamberlink-settings__lede {
                    max-width: 720px;
                    color: #4b5563;
                }
                .chamberlink-settings__grid {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 24px;
                    margin-top: 24px;
                }
                .chamberlink-settings__primary {
                    flex: 1 1 420px;
                    min-width: 0;
                }
                .chamberlink-settings__aside {
                    flex: 0 0 320px;
                }
                .chamberlink-settings__card {
                    background: #fff;
                    border: 1px solid #dcdcde;
                    border-radius: 8px;
                    padding: 18px 20px;
                    margin-bottom: 16px;
                }
                .chamberlink-settings__card h2 {
                    margin-top: 0;
                }
                .chamberlink-settings__card ol,
                .chamberlink-settings__card ul {
                    padding-left: 18px;
                }
                .chamberlink-settings__card li + li {
                    margin-top: 8px;
                }
                @media (max-width: 960px) {
                    .chamberlink-settings__aside {
                        flex: 1 1 100%;
                    }
                }
            </style>

            <div class="chamberlink-settings__grid">
                <div class="chamberlink-settings__primary">
                    <form action="options.php" method="post">
                        <?php
                        settings_fields( 'chamberlink_settings_group' );
                        do_settings_sections( 'chamberlink-settings' );
                        submit_button();
                        ?>
                    </form>
                </div>
                <div class="chamberlink-settings__aside">
                    <div class="chamberlink-settings__card">
                        <h2><?php esc_html_e( 'Connect an external domain', 'chamberlink' ); ?></h2>
                        <ol>
                            <li><?php esc_html_e( 'Pick a memorable sub-domain for sharing, e.g. https://go.yourbrand.com.', 'chamberlink' ); ?></li>
                            <li><?php esc_html_e( 'In your DNS host, create a CNAME that points the short domain to your main site (or the WordPress hostname).', 'chamberlink' ); ?></li>
                            <li><?php esc_html_e( 'Add the full HTTPS URL to the “Allowed Domains” box on the left, one per line.', 'chamberlink' ); ?></li>
                            <li><?php esc_html_e( 'Publish a page containing the [chamberlink_dashboard] shortcode so admins can create and manage links.', 'chamberlink' ); ?></li>
                        </ol>
                    </div>
                    <div class="chamberlink-settings__card">
                        <h2><?php esc_html_e( 'Power tips', 'chamberlink' ); ?></h2>
                        <ul>
                            <li><?php esc_html_e( 'Use a short base path such as /go/ or /link/ to keep URLs tidy.', 'chamberlink' ); ?></li>
                            <li><?php esc_html_e( 'Enable automatic slug generation to save time for non-technical editors.', 'chamberlink' ); ?></li>
                            <li><?php esc_html_e( 'Every team member will see only the domains you add here, so include every approved marketing hostname.', 'chamberlink' ); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Sanitize settings before saving.
     *
     * @param array $settings Settings array.
     *
     * @return array
     */
    public static function sanitize_settings( $settings ) {
        $domains = [];

        if ( ! empty( $settings['domains'] ) ) {
            $raw_domains = is_array( $settings['domains'] ) ? $settings['domains'] : explode( "\n", $settings['domains'] );
            foreach ( $raw_domains as $domain ) {
                $domain = trim( $domain );
                if ( empty( $domain ) ) {
                    continue;
                }

                $domain = esc_url_raw( $domain );
                if ( ! empty( $domain ) ) {
                    $domains[] = untrailingslashit( $domain );
                }
            }
        }

        $settings['domains']   = array_unique( $domains );
        $settings['base_path'] = isset( $settings['base_path'] ) ? sanitize_title( $settings['base_path'] ) : 'go';
        $settings['auto_slug'] = ! empty( $settings['auto_slug'] );

        if ( empty( $settings['domains'] ) ) {
            $settings['domains'][] = home_url();
        }

        return $settings;
    }

    /**
     * Render domains field.
     */
    public static function render_domains_field() {
        $settings = self::get_settings();
        $value    = implode( "\n", (array) $settings['domains'] );
        ?>
        <textarea name="chamberlink_settings[domains]" rows="5" cols="50" class="large-text code"><?php echo esc_textarea( $value ); ?></textarea>
        <p class="description"><?php esc_html_e( 'Enter one domain per line. Always include https:// and the exact hostname visitors will see (for example, https://go.yourbrand.com).', 'chamberlink' ); ?></p>
        <?php
    }

    /**
     * Render base path field.
     */
    public static function render_base_path_field() {
        $settings = self::get_settings();
        ?>
        <input type="text" name="chamberlink_settings[base_path]" value="<?php echo esc_attr( $settings['base_path'] ); ?>" class="regular-text" />
        <p class="description"><?php esc_html_e( 'This is the folder that comes before each slug, e.g. https://example.com/{path}/{slug}. Keep it short and memorable, like go or link.', 'chamberlink' ); ?></p>
        <?php
    }

    /**
     * Render auto slug field.
     */
    public static function render_auto_slug_field() {
        $settings = self::get_settings();
        ?>
        <label>
            <input type="checkbox" name="chamberlink_settings[auto_slug]" value="1" <?php checked( ! empty( $settings['auto_slug'] ) ); ?> />
            <?php esc_html_e( 'Automatically generate a random slug when none is provided.', 'chamberlink' ); ?>
        </label>
        <p class="description"><?php esc_html_e( 'Keep this on to match Bitly’s “smart slug” behaviour and help editors publish links faster.', 'chamberlink' ); ?></p>
        <?php
    }

    /**
     * Retrieve plugin settings with defaults.
     *
     * @return array
     */
    public static function get_settings() {
        $defaults = [
            'domains'   => [ home_url() ],
            'base_path' => 'go',
            'auto_slug' => true,
        ];

        $settings = get_option( 'chamberlink_settings', [] );

        if ( empty( $settings ) ) {
            $legacy_settings = get_option( 'shortcoder_settings', [] );

            if ( ! empty( $legacy_settings ) ) {
                $settings = self::sanitize_settings( $legacy_settings );
                update_option( 'chamberlink_settings', $settings );
            }
        }

        return wp_parse_args( $settings, $defaults );
    }

    /**
     * Flush rewrite rules when the base path changes.
     *
     * @param array $old_value Previous settings.
     * @param array $value     New settings.
     */
    public static function maybe_flush_rewrite( $old_value, $value ) {
        $old_path = isset( $old_value['base_path'] ) ? $old_value['base_path'] : 'go';
        $new_path = isset( $value['base_path'] ) ? $value['base_path'] : 'go';

        if ( $old_path !== $new_path ) {
            flush_rewrite_rules();
        }
    }
}

add_action( 'update_option_chamberlink_settings', [ 'ChamberLink_Admin', 'maybe_flush_rewrite' ], 10, 2 );

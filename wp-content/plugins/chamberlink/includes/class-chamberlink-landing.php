<?php
/**
 * Landing page designer and rendering utilities.
 *
 * @package ChamberLink
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ChamberLink_Landing {

    /**
     * Get the landing page base path.
     *
     * @return string
     */
    public static function get_base_path() {
        $default = 'landing';
        $path    = apply_filters( 'chamberlink_landing_base_path', $default );
        $path    = apply_filters( 'shortcoder_landing_base_path', $path );
        $path    = trim( (string) $path );

        if ( '' === $path ) {
            $path = $default;
        }

        return sanitize_title_with_dashes( $path );
    }

    /**
     * Maybe render a landing page template.
     */
    public static function maybe_render() {
        $slug = get_query_var( 'chamberlink_landing' );

        if ( empty( $slug ) ) {
            $slug = get_query_var( 'shortcoder_landing' );
        }

        if ( empty( $slug ) ) {
            return;
        }

        $page = self::get_page_by_slug( sanitize_title( $slug ) );

        if ( ! $page ) {
            status_header( 404 );
            nocache_headers();
            echo esc_html__( 'Landing page not found.', 'chamberlink' );
            exit;
        }

        self::render_page( $page );
        exit;
    }

    /**
     * Retrieve landing page designer defaults for the dashboard.
     *
     * @return array
     */
    public static function get_designer_defaults() {
        return [
            'theme'        => [
                'background' => 'linear-gradient(135deg, #eef2ff, #e0f2fe)',
                'accent'     => '#2563eb',
                'text'       => '#0f172a',
                'buttonText' => '#ffffff',
            ],
            'hero'         => [
                'heading'     => esc_html__( 'Launch polished campaigns in minutes', 'chamberlink' ),
                'subheading'  => esc_html__( 'Craft a branded destination for every short link without waiting on developers.', 'chamberlink' ),
                'ctaText'     => esc_html__( 'Share this page', 'chamberlink' ),
                'ctaUrl'      => home_url(),
                'image'       => '',
            ],
            'features'     => [
                [
                    'icon'        => '🚀',
                    'title'       => esc_html__( 'Fast setup', 'chamberlink' ),
                    'description' => esc_html__( 'Launch a polished landing page in less than five minutes.', 'chamberlink' ),
                ],
                [
                    'icon'        => '🎯',
                    'title'       => esc_html__( 'On-brand', 'chamberlink' ),
                    'description' => esc_html__( 'Pick colours and copy that match the rest of your campaign assets.', 'chamberlink' ),
                ],
                [
                    'icon'        => '📈',
                    'title'       => esc_html__( 'Analytics-ready', 'chamberlink' ),
                    'description' => esc_html__( 'Pair with ChamberLink tracking to measure every click and conversion.', 'chamberlink' ),
                ],
            ],
            'testimonials' => [
                [
                    'quote' => esc_html__( '“ChamberLink let us deliver a microsite for launch day without looping in engineering.”', 'chamberlink' ),
                    'author' => esc_html__( 'Jamie K.', 'chamberlink' ),
                    'role'   => esc_html__( 'Growth Lead', 'chamberlink' ),
                ],
            ],
            'footerNote'   => esc_html__( 'Powered by your brand and ChamberLink', 'chamberlink' ),
        ];
    }

    /**
     * Build the absolute landing page URL.
     *
     * @param string $slug Landing page slug.
     *
     * @return string
     */
    public static function build_public_url( $slug ) {
        $path = trailingslashit( home_url( '/' . self::get_base_path() . '/' . rawurlencode( $slug ) ) );

        return untrailingslashit( $path );
    }

    /**
     * Get the landing pages table name.
     *
     * @return string
     */
    public static function get_table_name() {
        global $wpdb;

        return $wpdb->prefix . 'chamberlink_pages';
    }

    /**
     * Fetch pages for the specified user.
     *
     * @param int $user_id User ID.
     *
     * @return array
     */
    public static function get_pages_for_user( $user_id ) {
        global $wpdb;

        $table        = self::get_table_name();
        $links_table  = $wpdb->prefix . 'chamberlink_links';
        $prepared_sql = $wpdb->prepare(
            "SELECT p.*, l.slug AS link_slug, l.domain AS link_domain FROM $table p LEFT JOIN $links_table l ON p.short_link_id = l.id WHERE p.user_id = %d ORDER BY p.created_at DESC",
            $user_id
        );

        $rows = $wpdb->get_results( $prepared_sql );
        $pages = [];

        foreach ( $rows as $row ) {
            $pages[] = self::format_page_response( $row );
        }

        return $pages;
    }

    /**
     * Retrieve a single page by slug.
     *
     * @param string $slug Landing page slug.
     *
     * @return array|null
     */
    public static function get_page_by_slug( $slug ) {
        global $wpdb;

        $table       = self::get_table_name();
        $links_table = $wpdb->prefix . 'chamberlink_links';

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT p.*, l.slug AS link_slug, l.domain AS link_domain FROM $table p LEFT JOIN $links_table l ON p.short_link_id = l.id WHERE p.slug = %s",
                $slug
            )
        );

        if ( ! $row ) {
            return null;
        }

        return self::format_page_response( $row );
    }

    /**
     * Retrieve a single page by ID.
     *
     * @param int $id Page ID.
     *
     * @return object|null
     */
    public static function get_page_row( $id ) {
        global $wpdb;

        $table = self::get_table_name();

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    }

    /**
     * Format the page response for the REST API.
     *
     * @param object $row Database row.
     *
     * @return array
     */
    public static function format_page_response( $row ) {
        $design = json_decode( $row->design, true );
        if ( ! is_array( $design ) ) {
            $design = [];
        }

        $design = self::sanitize_design_array( $design );

        $landing_url = self::build_public_url( $row->slug );

        $short_url = null;
        if ( ! empty( $row->link_slug ) ) {
            $short_url = ChamberLink_Plugin::build_short_url( $row->link_slug, $row->link_domain );
        }

        return [
            'id'           => (int) $row->id,
            'title'        => $row->title,
            'slug'         => $row->slug,
            'design'       => $design,
            'short_link_id'=> $row->short_link_id ? (int) $row->short_link_id : null,
            'short_slug'   => isset( $row->link_slug ) ? $row->link_slug : '',
            'short_domain' => isset( $row->link_domain ) ? $row->link_domain : '',
            'landing_url'  => $landing_url,
            'short_url'    => $short_url,
            'created_at'   => $row->created_at,
            'updated_at'   => $row->updated_at,
        ];
    }

    /**
     * Ensure design data conforms to the supported schema.
     *
     * @param array $design Raw design array.
     *
     * @return array
     */
    public static function sanitize_design_array( $design ) {
        $defaults = self::get_designer_defaults();

        $theme = isset( $design['theme'] ) && is_array( $design['theme'] ) ? $design['theme'] : [];
        $hero  = isset( $design['hero'] ) && is_array( $design['hero'] ) ? $design['hero'] : [];

        $features = [];
        if ( isset( $design['features'] ) && is_array( $design['features'] ) ) {
            foreach ( $design['features'] as $feature ) {
                if ( ! is_array( $feature ) ) {
                    continue;
                }

                $features[] = [
                    'icon'        => sanitize_text_field( isset( $feature['icon'] ) ? $feature['icon'] : '' ),
                    'title'       => sanitize_text_field( isset( $feature['title'] ) ? $feature['title'] : '' ),
                    'description' => sanitize_textarea_field( isset( $feature['description'] ) ? $feature['description'] : '' ),
                ];

                if ( count( $features ) >= 6 ) {
                    break;
                }
            }
        }

        if ( empty( $features ) ) {
            $features = $defaults['features'];
        }

        $testimonials = [];
        if ( isset( $design['testimonials'] ) && is_array( $design['testimonials'] ) ) {
            foreach ( $design['testimonials'] as $item ) {
                if ( ! is_array( $item ) ) {
                    continue;
                }

                $quote = sanitize_textarea_field( isset( $item['quote'] ) ? $item['quote'] : '' );
                if ( '' === $quote ) {
                    continue;
                }

                $testimonials[] = [
                    'quote'  => $quote,
                    'author' => sanitize_text_field( isset( $item['author'] ) ? $item['author'] : '' ),
                    'role'   => sanitize_text_field( isset( $item['role'] ) ? $item['role'] : '' ),
                ];

                if ( count( $testimonials ) >= 4 ) {
                    break;
                }
            }
        }

        if ( empty( $testimonials ) ) {
            $testimonials = $defaults['testimonials'];
        }

        $background = isset( $theme['background'] ) ? sanitize_text_field( $theme['background'] ) : $defaults['theme']['background'];
        $accent     = isset( $theme['accent'] ) ? sanitize_hex_color( $theme['accent'] ) : $defaults['theme']['accent'];
        $text_color = isset( $theme['text'] ) ? sanitize_hex_color( $theme['text'] ) : $defaults['theme']['text'];
        $button     = isset( $theme['buttonText'] ) ? sanitize_hex_color( $theme['buttonText'] ) : $defaults['theme']['buttonText'];

        if ( ! $accent ) {
            $accent = $defaults['theme']['accent'];
        }
        if ( ! $text_color ) {
            $text_color = $defaults['theme']['text'];
        }
        if ( ! $button ) {
            $button = $defaults['theme']['buttonText'];
        }

        $hero_heading    = sanitize_text_field( isset( $hero['heading'] ) ? $hero['heading'] : $defaults['hero']['heading'] );
        $hero_subheading = sanitize_textarea_field( isset( $hero['subheading'] ) ? $hero['subheading'] : $defaults['hero']['subheading'] );
        $hero_cta_text   = sanitize_text_field( isset( $hero['ctaText'] ) ? $hero['ctaText'] : $defaults['hero']['ctaText'] );
        $hero_cta_url    = esc_url_raw( isset( $hero['ctaUrl'] ) ? $hero['ctaUrl'] : $defaults['hero']['ctaUrl'] );
        $hero_image      = esc_url_raw( isset( $hero['image'] ) ? $hero['image'] : $defaults['hero']['image'] );

        $footer = isset( $design['footerNote'] ) ? sanitize_text_field( $design['footerNote'] ) : $defaults['footerNote'];

        return [
            'theme'        => [
                'background' => $background,
                'accent'     => $accent,
                'text'       => $text_color,
                'buttonText' => $button,
            ],
            'hero'         => [
                'heading'    => $hero_heading,
                'subheading' => $hero_subheading,
                'ctaText'    => $hero_cta_text,
                'ctaUrl'     => $hero_cta_url,
                'image'      => $hero_image,
            ],
            'features'     => $features,
            'testimonials' => $testimonials,
            'footerNote'   => $footer,
        ];
    }

    /**
     * Render a landing page.
     *
     * @param array $page Page data.
     */
    public static function render_page( $page ) {
        $design = isset( $page['design'] ) ? $page['design'] : self::get_designer_defaults();
        $design = self::sanitize_design_array( $design );

        $theme        = $design['theme'];
        $hero         = $design['hero'];
        $features     = $design['features'];
        $testimonials = $design['testimonials'];
        $footer       = $design['footerNote'];

        $title = $page['title'];

        status_header( 200 );
        nocache_headers();
        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo esc_html( $title ); ?></title>
    <?php wp_head(); ?>
    <style>
        :root {
            --chamberlink-accent: <?php echo esc_attr( $theme['accent'] ); ?>;
            --chamberlink-text: <?php echo esc_attr( $theme['text'] ); ?>;
            --chamberlink-button-text: <?php echo esc_attr( $theme['buttonText'] ); ?>;
        }
        body.chamberlink-landing {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--chamberlink-text);
            background: <?php echo esc_attr( $theme['background'] ); ?>;
        }
        .chamberlink-landing__wrap {
            max-width: 1100px;
            margin: 0 auto;
            padding: 60px 20px 80px;
        }
        .chamberlink-landing__hero {
            display: grid;
            gap: 40px;
            align-items: center;
        }
        .chamberlink-landing__hero h1 {
            font-size: clamp(2.4rem, 3vw, 3.2rem);
            margin: 0 0 18px;
        }
        .chamberlink-landing__hero p {
            font-size: 1.125rem;
            line-height: 1.6;
            margin: 0 0 24px;
        }
        .chamberlink-landing__cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--chamberlink-accent);
            color: var(--chamberlink-button-text);
            padding: 14px 28px;
            border-radius: 999px;
            font-weight: 600;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 18px 45px rgba(37, 99, 235, 0.25);
        }
        .chamberlink-landing__cta:hover,
        .chamberlink-landing__cta:focus {
            transform: translateY(-2px);
            box-shadow: 0 20px 50px rgba(37, 99, 235, 0.32);
        }
        .chamberlink-landing__hero-illustration img {
            max-width: min(100%, 420px);
            width: 100%;
            display: block;
            margin: 0 auto;
        }
        .chamberlink-landing__feature-grid {
            margin-top: 70px;
            display: grid;
            gap: 22px;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }
        .chamberlink-landing__feature {
            background: rgba(255, 255, 255, 0.84);
            backdrop-filter: blur(16px);
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
        }
        .chamberlink-landing__feature-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }
        .chamberlink-landing__feature h3 {
            margin: 0 0 10px;
            font-size: 1.15rem;
        }
        .chamberlink-landing__testimonials {
            margin-top: 80px;
        }
        .chamberlink-landing__testimonials h2 {
            text-align: center;
            margin-bottom: 32px;
        }
        .chamberlink-landing__quotes {
            display: grid;
            gap: 24px;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        }
        .chamberlink-landing__quote {
            background: rgba(255, 255, 255, 0.92);
            padding: 24px 26px;
            border-radius: 18px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
            position: relative;
        }
        .chamberlink-landing__quote::before {
            content: '“';
            font-size: 42px;
            color: var(--chamberlink-accent);
            position: absolute;
            top: -18px;
            left: 24px;
        }
        .chamberlink-landing__quote-text {
            font-size: 1rem;
            line-height: 1.6;
            margin: 0 0 16px;
        }
        .chamberlink-landing__quote-author {
            font-weight: 600;
        }
        .chamberlink-landing__quote-role {
            color: rgba(15, 23, 42, 0.65);
        }
        .chamberlink-landing__footer {
            text-align: center;
            margin-top: 90px;
            color: rgba(15, 23, 42, 0.7);
            font-size: 0.95rem;
        }
        @media (min-width: 840px) {
            .chamberlink-landing__hero {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body <?php body_class( 'chamberlink-landing' ); ?>>
    <div class="chamberlink-landing__wrap">
        <section class="chamberlink-landing__hero">
            <div class="chamberlink-landing__hero-copy">
                <h1><?php echo esc_html( $hero['heading'] ); ?></h1>
                <p><?php echo esc_html( $hero['subheading'] ); ?></p>
                <?php if ( ! empty( $hero['ctaUrl'] ) && ! empty( $hero['ctaText'] ) ) : ?>
                    <a class="chamberlink-landing__cta" href="<?php echo esc_url( $hero['ctaUrl'] ); ?>"><?php echo esc_html( $hero['ctaText'] ); ?></a>
                <?php endif; ?>
            </div>
            <?php if ( ! empty( $hero['image'] ) ) : ?>
                <div class="chamberlink-landing__hero-illustration">
                    <img src="<?php echo esc_url( $hero['image'] ); ?>" alt="" />
                </div>
            <?php endif; ?>
        </section>

        <?php if ( ! empty( $features ) ) : ?>
            <section class="chamberlink-landing__feature-grid">
                <?php foreach ( $features as $feature ) : ?>
                    <article class="chamberlink-landing__feature">
                        <?php if ( ! empty( $feature['icon'] ) ) : ?>
                            <div class="chamberlink-landing__feature-icon" aria-hidden="true"><?php echo esc_html( $feature['icon'] ); ?></div>
                        <?php endif; ?>
                        <h3><?php echo esc_html( $feature['title'] ); ?></h3>
                        <p><?php echo esc_html( $feature['description'] ); ?></p>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $testimonials ) ) : ?>
            <section class="chamberlink-landing__testimonials">
                <h2><?php esc_html_e( 'Loved by teams shipping fast', 'chamberlink' ); ?></h2>
                <div class="chamberlink-landing__quotes">
                    <?php foreach ( $testimonials as $quote ) : ?>
                        <blockquote class="chamberlink-landing__quote">
                            <p class="chamberlink-landing__quote-text"><?php echo esc_html( $quote['quote'] ); ?></p>
                            <?php if ( ! empty( $quote['author'] ) ) : ?>
                                <div class="chamberlink-landing__quote-author"><?php echo esc_html( $quote['author'] ); ?></div>
                            <?php endif; ?>
                            <?php if ( ! empty( $quote['role'] ) ) : ?>
                                <div class="chamberlink-landing__quote-role"><?php echo esc_html( $quote['role'] ); ?></div>
                            <?php endif; ?>
                        </blockquote>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $footer ) ) : ?>
            <footer class="chamberlink-landing__footer"><?php echo esc_html( $footer ); ?></footer>
        <?php endif; ?>
    </div>
    <?php wp_footer(); ?>
</body>
</html>
<?php
    }

    /**
     * Persist landing page data.
     *
     * @param int    $user_id  Owner ID.
     * @param array  $data     Sanitized data.
     * @param int|null $page_id Existing page ID for updates.
     *
     * @return array|WP_Error
     */
    public static function save_page( $user_id, $data, $page_id = null ) {
        global $wpdb;

        $table = self::get_table_name();

        $slug  = sanitize_title( $data['slug'] );
        $title = sanitize_text_field( $data['title'] );

        if ( empty( $slug ) ) {
            return new WP_Error( 'chamberlink_invalid_slug', __( 'Please provide a landing page slug.', 'chamberlink' ) );
        }

        if ( empty( $title ) ) {
            return new WP_Error( 'chamberlink_missing_title', __( 'Please provide a landing page title.', 'chamberlink' ) );
        }

        $existing_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE slug = %s", $slug ) );
        if ( $existing_id && (int) $existing_id !== (int) $page_id ) {
            return new WP_Error( 'chamberlink_duplicate_slug', __( 'A landing page with this slug already exists.', 'chamberlink' ) );
        }

        $design = self::sanitize_design_array( $data['design'] );
        $json   = wp_json_encode( $design );

        $now = current_time( 'mysql', true );

        if ( $page_id ) {
            $result = $wpdb->update(
                $table,
                [
                    'title'      => $title,
                    'slug'       => $slug,
                    'design'     => $json,
                    'updated_at' => $now,
                ],
                [ 'id' => $page_id ],
                [ '%s', '%s', '%s', '%s' ],
                [ '%d' ]
            );

            if ( false === $result ) {
                return new WP_Error( 'chamberlink_db_error', __( 'Unable to update the landing page.', 'chamberlink' ) );
            }
        } else {
            $inserted = $wpdb->insert(
                $table,
                [
                    'user_id'    => $user_id,
                    'title'      => $title,
                    'slug'       => $slug,
                    'design'     => $json,
                    'short_link_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [ '%d', '%s', '%s', '%s', '%d', '%s', '%s' ]
            );

            if ( false === $inserted ) {
                return new WP_Error( 'chamberlink_db_error', __( 'Unable to create the landing page.', 'chamberlink' ) );
            }

            $page_id = $wpdb->insert_id;
        }

        $page_data = self::get_page_by_slug( $slug );

        if ( ! $page_data ) {
            return new WP_Error( 'chamberlink_not_found', __( 'Landing page not found after save.', 'chamberlink' ) );
        }

        return $page_data;
    }

    /**
     * Link a short URL to a landing page.
     *
     * @param array $page       Page response array.
     * @param int   $user_id    Owner ID.
     * @param array $link_data  Data containing slug and domain.
     *
     * @return array|WP_Error
     */
    public static function sync_short_link( $page, $user_id, $link_data ) {
        global $wpdb;

        $links_table = $wpdb->prefix . 'chamberlink_links';
        $page_table  = self::get_table_name();
        $settings    = ChamberLink_Admin::get_settings();

        $slug = isset( $link_data['slug'] ) ? sanitize_title( $link_data['slug'] ) : '';
        $domain = isset( $link_data['domain'] ) ? ChamberLink_REST::normalize_domain( $link_data['domain'], $settings['domains'] ) : $settings['domains'][0];

        if ( empty( $slug ) ) {
            $slug = ChamberLink_REST::generate_unique_slug();
        }

        $existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, slug FROM $links_table WHERE id = %d", $page['short_link_id'] ) );

        if ( ChamberLink_REST::slug_exists( $slug ) && ( ! $existing || $existing->slug !== $slug ) ) {
            return new WP_Error( 'chamberlink_duplicate_slug', __( 'Short link slug already in use. Pick another.', 'chamberlink' ) );
        }

        $landing_url = self::build_public_url( $page['slug'] );
        $now         = current_time( 'mysql', true );

        if ( $existing ) {
            $updated = $wpdb->update(
                $links_table,
                [
                    'slug'       => $slug,
                    'target_url' => $landing_url,
                    'title'      => sanitize_text_field( $page['title'] ),
                    'domain'     => $domain,
                    'updated_at' => $now,
                ],
                [ 'id' => $existing->id ],
                [ '%s', '%s', '%s', '%s', '%s' ],
                [ '%d' ]
            );

            if ( false === $updated ) {
                return new WP_Error( 'chamberlink_db_error', __( 'Unable to update the short link for this landing page.', 'chamberlink' ) );
            }

            $short_link_id = $existing->id;
        } else {
            $inserted = $wpdb->insert(
                $links_table,
                [
                    'user_id'    => $user_id,
                    'slug'       => $slug,
                    'target_url' => $landing_url,
                    'title'      => sanitize_text_field( $page['title'] ),
                    'domain'     => $domain,
                    'utm_params' => wp_json_encode( [] ),
                    'notes'      => '',
                    'variant_urls' => wp_json_encode( [] ),
                    'expires_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [ '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
            );

            if ( false === $inserted ) {
                return new WP_Error( 'chamberlink_db_error', __( 'Unable to create the short link for this landing page.', 'chamberlink' ) );
            }

            $short_link_id = $wpdb->insert_id;
        }

        $wpdb->update(
            $page_table,
            [
                'short_link_id' => $short_link_id,
                'updated_at'    => $now,
            ],
            [ 'id' => $page['id'] ],
            [ '%d', '%s' ],
            [ '%d' ]
        );

        $page_data = self::get_page_by_slug( $page['slug'] );

        if ( ! $page_data ) {
            return new WP_Error( 'chamberlink_not_found', __( 'Landing page not found after syncing the short link.', 'chamberlink' ) );
        }

        return $page_data;
    }

    /**
     * Delete a landing page and its associated short link.
     *
     * @param int $page_id Page ID.
     */
    public static function delete_page( $page_id ) {
        global $wpdb;

        $table       = self::get_table_name();
        $links_table = $wpdb->prefix . 'chamberlink_links';

        $row = $wpdb->get_row( $wpdb->prepare( "SELECT short_link_id FROM $table WHERE id = %d", $page_id ) );

        if ( ! $row ) {
            return;
        }

        if ( $row->short_link_id ) {
            $wpdb->delete( $links_table, [ 'id' => $row->short_link_id ], [ '%d' ] );
        }

        $wpdb->delete( $table, [ 'id' => $page_id ], [ '%d' ] );
    }
}

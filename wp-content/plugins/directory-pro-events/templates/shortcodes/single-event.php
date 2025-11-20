<?php
if (!defined('ABSPATH')) {
    exit;
}

if (class_exists('\DPRO\Shortcodes')) {
    \DPRO\Shortcodes::instance()->enqueue_checkout_assets();
}

global $dpro_single_event_id;
$event_id = isset($dpro_single_event_id) ? intval($dpro_single_event_id) : get_the_ID();
$event    = $event_id ? get_post($event_id) : null;

if (!$event || $event->post_type !== 'dpro_event') {
    echo '<p>' . esc_html__('Event not found.', 'dpro-events') . '</p>';
    return;
}

$meta_candidates_start = array('event_start', '_dpro_event_start', '_start_datetime', '_event_start', 'event_date', 'start_date', '_event_date');
$meta_candidates_end   = array('event_end', '_dpro_event_end', '_end_datetime', '_event_end', 'end_date', '_end_date');
$venue_candidates      = array('event_venue', '_dpro_event_venue', '_event_location', 'venue');
$capacity_candidates   = array('event_capacity', '_dpro_event_capacity', '_event_capacity', '_dpro_ticket_quota');

$start_raw = '';
foreach ($meta_candidates_start as $key) {
    $value = get_post_meta($event_id, $key, true);
    if (!empty($value)) {
        $start_raw = $value;
        break;
    }
}

$end_raw = '';
foreach ($meta_candidates_end as $key) {
    $value = get_post_meta($event_id, $key, true);
    if (!empty($value)) {
        $end_raw = $value;
        break;
    }
}

$venue = '';
foreach ($venue_candidates as $key) {
    $value = get_post_meta($event_id, $key, true);
    if (!empty($value)) {
        $venue = $value;
        break;
    }
}

$capacity = '';
foreach ($capacity_candidates as $key) {
    $value = get_post_meta($event_id, $key, true);
    if ($value !== '' && $value !== null) {
        $capacity = (int) $value;
        break;
    }
}

$start_ts = $start_raw ? (is_numeric($start_raw) ? (int) $start_raw : strtotime($start_raw)) : 0;
if (!$start_ts) {
    $start_ts = (int) get_post_time('U', true, $event);
}

$end_ts = $end_raw ? (is_numeric($end_raw) ? (int) $end_raw : strtotime($end_raw)) : 0;

$featured_id  = get_post_thumbnail_id($event_id);
$featured_url = $featured_id ? wp_get_attachment_image_url($featured_id, 'large') : '';

$excerpt    = has_excerpt($event) ? get_the_excerpt($event) : wp_trim_words(wp_strip_all_tags($event->post_content), 30);
$categories = get_the_term_list($event_id, 'dpro_event_category', '', ', ');
$author_name = get_the_author_meta('display_name', $event->post_author);

$tickets_meta = get_post_meta($event_id, '_dpro_event_tickets', true);
$min_price = null;
if (is_array($tickets_meta)) {
    foreach ($tickets_meta as $ticket) {
        if (!isset($ticket['price'])) {
            continue;
        }
        $price_val = floatval($ticket['price']);
        if ($min_price === null || $price_val < $min_price) {
            $min_price = $price_val;
        }
    }
}
if ($min_price === null) {
    $fallback_price = get_post_meta($event_id, 'ticket_price', true);
    if ($fallback_price !== '' && $fallback_price !== null) {
        $min_price = floatval($fallback_price);
    }
}
$currency_code = get_option('woocommerce_currency', 'USD');
$price_label = '';
if ($min_price !== null) {
    $price_label = $min_price <= 0 ? __('Free', 'dpro-events') : sprintf('%s %s', $currency_code, number_format_i18n($min_price, 2));
}

$sold      = (int) get_post_meta($event_id, '_dpro_ticket_sold', true);
$remaining = ($capacity && $capacity > 0) ? max(0, $capacity - $sold) : null;
$sold_out  = $capacity && $capacity > 0 && $remaining !== null && $remaining <= 0;

$content = apply_filters('the_content', $event->post_content);
?>
<article id="post-<?php echo esc_attr($event_id); ?>" <?php post_class('dpro-event-single', $event_id); ?>>
    <header class="dpro-event-hero">
        <?php if ($featured_url) : ?>
            <div class="dpro-event-hero__media">
                <?php echo wp_get_attachment_image($featured_id, 'large', false, array('class' => 'dpro-event-hero__image', 'alt' => esc_attr(get_the_title($event)))); ?>
            </div>
        <?php endif; ?>
        <div class="dpro-event-hero__content">
            <span class="dpro-event-hero__badge"><?php esc_html_e('Featured event', 'dpro-events'); ?></span>
            <h1 class="dpro-event-title"><?php echo esc_html(get_the_title($event)); ?></h1>
            <ul class="dpro-event-meta">
                <?php if ($start_ts) : ?>
                    <li>
                        <span class="dpro-event-meta__label"><?php esc_html_e('Starts', 'dpro-events'); ?></span>
                        <span class="dpro-event-meta__value"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $start_ts)); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($end_ts) : ?>
                    <li>
                        <span class="dpro-event-meta__label"><?php esc_html_e('Ends', 'dpro-events'); ?></span>
                        <span class="dpro-event-meta__value"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $end_ts)); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($venue) : ?>
                    <li>
                        <span class="dpro-event-meta__label"><?php esc_html_e('Location', 'dpro-events'); ?></span>
                        <span class="dpro-event-meta__value"><?php echo esc_html($venue); ?></span>
                    </li>
                <?php endif; ?>
            </ul>
            <?php if ($excerpt) : ?>
                <p class="dpro-event-excerpt"><?php echo esc_html($excerpt); ?></p>
            <?php endif; ?>
            <div class="dpro-event-hero__cta">
                <?php
                if ($sold_out) {
                    echo '<span class="dpro-ticket-btn is-disabled" aria-disabled="true">' . esc_html__('Sold out', 'dpro-events') . '</span>';
                } elseif (has_action('dpro_render_ticket_button')) {
                    do_action('dpro_render_ticket_button', $event_id);
                } else {
                    echo '<button type="button" class="dpro-ticket-btn dpro-ticket-open" data-event-id="' . esc_attr($event_id) . '">' . esc_html__('Reserve tickets', 'dpro-events') . '</button>';
                }
                ?>
            </div>
        </div>
    </header>

    <div class="dpro-event-body">
        <aside class="dpro-event-sidebar">
            <h2 class="dpro-event-sidebar__title"><?php esc_html_e('Event details', 'dpro-events'); ?></h2>
            <ul class="dpro-event-details">
                <?php if ($start_ts) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Date', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html(date_i18n(get_option('date_format'), $start_ts)); ?></span>
                    </li>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Time', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html(date_i18n(get_option('time_format'), $start_ts) . ($end_ts ? ' – ' . date_i18n(get_option('time_format'), $end_ts) : '')); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($venue) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Venue', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html($venue); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($price_label !== '') : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Starting price', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html($price_label); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($capacity) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Capacity', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html(number_format_i18n($capacity)); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($remaining !== null) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Remaining', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html(number_format_i18n($remaining)); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($author_name) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Organiser', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo esc_html($author_name); ?></span>
                    </li>
                <?php endif; ?>
                <?php if ($categories) : ?>
                    <li>
                        <span class="dpro-event-details__label"><?php esc_html_e('Categories', 'dpro-events'); ?></span>
                        <span class="dpro-event-details__value"><?php echo wp_kses_post($categories); ?></span>
                    </li>
                <?php endif; ?>
            </ul>
            <?php do_action('dpro_event_single_sidebar', $event_id); ?>
        </aside>

        <div class="dpro-event-main">
            <div class="dpro-event-content">
                <?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <?php do_action('dpro_event_after_details', $event_id); ?>
        </div>
    </div>
</article>

<?php
if (!defined('ABSPATH')) {
    exit;
}

global $dpro_events_list_data;
$events = isset($dpro_events_list_data) ? $dpro_events_list_data : array();
if (!is_array($events)) {
    $events = array();
}

// Ensure checkout assets are enqueued when this shortcode template is rendered.
if (class_exists('\DPRO\Shortcodes')) {
    \DPRO\Shortcodes::instance()->enqueue_checkout_assets();
}
?>
<section class="dpro-events-react-wrapper">
    <div id="dpro-events-list-root" class="dpro-events-list-root" data-has-events="<?php echo empty($events) ? '0' : '1'; ?>"></div>
    <noscript>
        <div class="dpro-events-noscript">
            <?php if (empty($events)) : ?>
                <p><?php esc_html_e('No upcoming events found.', 'dpro-events'); ?></p>
            <?php else : ?>
                <ul>
                    <?php foreach ($events as $event) :
                        $event = (array) $event;
                        $event_id = isset($event['id']) ? intval($event['id']) : (isset($event['ID']) ? intval($event['ID']) : 0);
                        $title    = isset($event['title']) ? $event['title'] : (isset($event['post_title']) ? $event['post_title'] : '');
                        $url      = isset($event['url']) ? $event['url'] : '';
                        if (empty($url) && $event_id) {
                            $url = get_permalink($event_id);
                        }
                    ?>
                        <li><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </noscript>
</section>

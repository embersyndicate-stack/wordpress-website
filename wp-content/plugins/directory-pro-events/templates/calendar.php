<?php
if (!defined('ABSPATH')) {
    exit;
}

global $dpro_events_calendar_data;
$events = isset($dpro_events_calendar_data) ? $dpro_events_calendar_data : array();
if (!is_array($events)) {
    $events = array();
}

$fc_events = array();
foreach ($events as $evt) {
    $post = get_post(is_object($evt) ? $evt->ID : $evt);
    if (!$post) {
        continue;
    }

    $event_id   = $post->ID;
    $start_meta = get_post_meta($event_id, '_start_datetime', true);
    if (empty($start_meta)) {
        $start_meta = get_post_meta($event_id, '_dpro_event_start', true);
    }
    if (empty($start_meta)) {
        $start_meta = get_post_meta($event_id, 'event_start', true);
    }

    $timestamp = $start_meta ? strtotime($start_meta) : 0;
    if (!$timestamp && $post->post_date) {
        $timestamp = strtotime($post->post_date);
    }

    $fc_events[] = array(
        'id'    => $event_id,
        'title' => get_the_title($event_id),
        'start' => $timestamp ? date('c', $timestamp) : null,
        'end'   => get_post_meta($event_id, '_end_datetime', true) ?: null,
        'url'   => get_permalink($event_id),
    );
}

?>
<div class="dpro-calendar-shell">
    <div class="dpro-calendar-header">
        <h3 id="dpro-cal-title" class="dpro-calendar-title"><?php echo esc_html__('Event Calendar', 'dpro-events'); ?></h3>
        <p class="dpro-calendar-subtitle"><?php echo esc_html__('Browse upcoming events and tap a date to view the schedule.', 'dpro-events'); ?></p>
    </div>
    <div id="dpro-events-calendar-root" class="dpro-calendar-grid" aria-live="polite"></div>
    <div id="dpro-events-day-panel" class="dpro-calendar-day-panel" aria-live="polite"></div>
</div>
<script type="application/json" id="dpro-events-data-json"><?php echo wp_json_encode($fc_events); ?></script>

<?php
if (!defined('ABSPATH')) exit;
// calendar template
global $dpro_events_calendar_data;
$events = isset($dpro_events_calendar_data) ? $dpro_events_calendar_data : [];
$ics_url = add_query_arg(['action'=>'dpro_events_ical'], admin_url('admin-ajax.php'));
$webcal = preg_replace('#^https?://#', 'webcal://', $ics_url);
?>
<section class="dpro-events-calendar">
    <div class="dpro-calendar-header">
        <div class="dpro-calendar-controls"><!-- FullCalendar toolbar will supply navigation --></div>
            <button type="button" class="dpro-cal-next" aria-label="<?php esc_attr_e('Next month','dpro-events');?>">&rarr;</button>
        </div>
        <div class="dpro-calendar-actions">
            <a class="dpro-ical-btn" href="<?php echo esc_url($ics_url); ?>" download><?php esc_html_e('Download .ics','dpro-events');?></a>
            <a class="dpro-webcal-btn" href="<?php echo esc_url($webcal); ?>"><?php esc_html_e('Subscribe','dpro-events');?></a>
        </div>
    </div>
    
<?php if ( isset( $events ) ) { ?>
<script id="dpro-events-data-json" type="application/json"><?php echo wp_json_encode( $events ); ?></script>
<?php } ?>
<div id="dpro-events-calendar-root" class="dpro-fullcalendar-root" aria-live="polite"></div>
    <div id="dpro-events-day-panel" class="dpro-day-panel" aria-live="polite"></div>
</section>

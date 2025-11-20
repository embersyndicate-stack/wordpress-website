<?php

declare(strict_types=1);

namespace DPRO;
if ( ! defined( 'ABSPATH' ) ) exit;

class Analytics {
    private static $instance = null;
    public static function instance() {
        if ( self::$instance === null ) self::$instance = new self();
        return self::$instance;
    }
    private function __construct() {
        add_action( 'admin_menu', array( $this, 'register_analytics_menu' ) );
        add_action( 'wp_ajax_dpro_analytics_csv', array( $this, 'ajax_export_csv' ) );

        add_action( 'wp_ajax_dpro_events_get_analytics', array( $this, 'ajax_get_analytics' ) );
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
        add_action( 'wp', array( $this, 'maybe_track_view' ) ); // track views on single event shortcode rendering
    }
    public function register_routes() {
        register_rest_route( 'dpro-events/v1', '/analytics/event/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array( $this, 'rest_get_event_analytics' ),
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ) );
    }
    public function register_analytics_menu() {
        add_submenu_page( 'options-general.php', 'DPRO Analytics', 'DPRO Analytics', 'manage_options', 'dpro-events-analytics', array( $this, 'analytics_page' ) );
    }

    public function analytics_page() {
        if ( ! current_user_can('manage_options') ) wp_die('Permission');
        ?>
        <div class="wrap"><h1>DPRO Events Analytics</h1>
        <p>Filters: <input type="text" id="dpro-analytics-from" placeholder="YYYY-MM-DD"> to <input type="text" id="dpro-analytics-to" placeholder="YYYY-MM-DD"> <button id="dpro-analytics-run" class="button">Run</button> <button id="dpro-analytics-csv" class="button">Export CSV</button></p>
        <canvas id="dpro-analytics-chart" width="800" height="300"></canvas>
        <div id="dpro-analytics-table"></div>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
        (function($){
            $('#dpro-analytics-run').on('click', function(){ var from = $('#dpro-analytics-from').val(); var to = $('#dpro-analytics-to').val(); $.get( DPRO_AJAX.ajax_url, { action:'dpro_get_analytics', from:from, to:to }, function(resp){ if(!resp.success) return; var data = resp.data; var labels = []; var views = []; var attendees = []; data.forEach(function(r){ labels.push(r.date); views.push(r.views); attendees.push(r.attendees); }); var ctx = document.getElementById('dpro-analytics-chart').getContext('2d'); new Chart(ctx, { type:'line', data:{ labels: labels, datasets:[ { label:'Views', data:views }, { label:'Attendees', data:attendees } ] } }); $('#dpro-analytics-table').html('<pre>'+JSON.stringify(data,null,2)+'</pre>'); }); });
            $('#dpro-analytics-csv').on('click', function(){ var from = $('#dpro-analytics-from').val(); var to = $('#dpro-analytics-to').val(); window.location = DPRO_AJAX.ajax_url + '?action=dpro_analytics_csv&from='+encodeURIComponent(from)+'&to='+encodeURIComponent(to); });
        })(jQuery);
        </script>
        </div>
        <?php
    }

    public function ajax_export_csv() {
        if ( ! current_user_can('manage_options') ) wp_die('Permission');
        $from = sanitize_text_field($_GET['from'] ?? ''); $to = sanitize_text_field($_GET['to'] ?? '');
        header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="dpro-analytics.csv"'); $out = fopen('php://output','w'); fputcsv($out, array('date','views','attendees')); // simple export: iterate events by date
        $events = get_posts(array('post_type'=>'dpro_event','posts_per_page'=>-1)); foreach($events as $e){ $date = get_post_meta($e->ID,'_start_datetime',true); $views = intval(get_post_meta($e->ID,'_views',true)); $att = intval(get_post_meta($e->ID,'_attendees',true)); fputcsv($out, array($date,$views,$att)); } fclose($out); exit; }

    public function rest_get_event_analytics( $request ) {
        $id = intval( $request['id'] );
        if ( ! $id ) return new \WP_Error('invalid', 'Invalid id', array('status'=>400));
        $views = intval( get_post_meta( $id, '_views', true ) );
        $att = intval( get_post_meta( $id, '_attendees', true ) );
        $conversion = $views ? round( ($att / $views) * 100, 2 ) : 0;
        return rest_ensure_response( array( 'views'=>$views, 'attendees'=>$att, 'conversion'=>$conversion ) );
    }
    public function ajax_get_analytics() {
        if ( ! current_user_can('manage_options') ) wp_send_json_error('perm');
        $id = intval( $_POST['id'] ?? 0 );
        $data = $this->rest_get_event_analytics( new \WP_REST_Request() );
        wp_send_json_success( $data );
    }
    public function maybe_track_view() {
        if ( is_singular( 'dpro_event' ) ) {
            global $post;
            $views = intval( get_post_meta( $post->ID, '_views', true ) );
            update_post_meta( $post->ID, '_views', $views + 1 );
        }
    }

    public function export_csv() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'perm', 403 );
        }

        $args = array(
            'post_type'      => 'dpro_event',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        );

        $events = get_posts( $args );

        if ( empty( $events ) ) {
            return rest_ensure_response( array() );
        }

        header( 'Content-Type: text/csv' );
        header( 'Content-Disposition: attachment; filename="dpro-events-analytics.csv"' );

        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array( 'Event ID', 'Title', 'Views' ) );

        foreach ( $events as $event ) {
            $views = (int) get_post_meta( $event->ID, '_views', true );
            fputcsv( $out, array( $event->ID, $event->post_title, $views ) );
        }

        fclose( $out );
        exit;
    }

}

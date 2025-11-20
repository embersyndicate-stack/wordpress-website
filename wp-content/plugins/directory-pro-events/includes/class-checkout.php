<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) exit;

class Checkout {
    private static ?Checkout $instance = null;

    public static function instance(): Checkout {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes() : void {
        register_rest_route('dpro-events/v1', '/seatmap/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_seatmap'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('dpro-events/v1', '/reserve/(?P<id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'reserve_seats'],
            'permission_callback' => '__return_true',
            'args' => [
                'seats' => ['required' => true],
                'holder' => ['required' => false],
            ],
        ]);

        register_rest_route('dpro-events/v1', '/create-order/(?P<id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'create_order'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('dpro-events/v1', '/create-payment-session/(?P<id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'create_payment_session'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function get_seatmap(\WP_REST_Request $request) {
$event_id = intval($request['id']);
        if (class_exists('Seatmap')) {
            $sm = Seatmap::instance();
            $map = $sm->get_map($event_id);
            if ($map) return rest_ensure_response(['success' => true, 'map' => $map]);
        }
        $quota_keys = array('_dpro_ticket_quota','_event_capacity','_capacity','capacity');
        $quota = 0;
        foreach ($quota_keys as $k) { $v = get_post_meta($event_id, $k, true); if ($v !== '' && $v !== null) { $quota = intval($v); break; } }
        if ($quota <= 0) return rest_ensure_response(['success'=>false,'error'=>'no_map_or_quota']);
        if ($quota > 150) return rest_ensure_response(['success'=>false,'error'=>'quota_too_large','quota'=>$quota]);
        $sold = 0; $sold_keys = array('_dpro_ticket_sold','_tickets_sold','tickets_sold'); foreach ($sold_keys as $sk) { $sv = get_post_meta($event_id, $sk, true); if ($sv !== '' && $sv !== null) { $sold = intval($sv); break; } }
        $remaining = max(0, $quota - $sold);
        return rest_ensure_response(['success'=>true,'quota'=>$quota,'sold'=>$sold,'remaining'=>$remaining]);
}

    public function reserve_seats(\WP_REST_Request $request) {
        $event_id = intval($request['id']);
        $params = $request->get_json_params();
        $seats = isset($params['seats']) && is_array($params['seats']) ? $params['seats'] : array();
        $holder = isset($params['holder']) ? $params['holder'] : null;
        $sm = Seatmap::instance();
        $res = $sm->reserve_seats($event_id, $seats, $holder);
        return rest_ensure_response($res);
    }

    public function create_order(\WP_REST_Request $request) {
$event_id = intval($request['id']);
        $params = json_decode($request->get_body(), true);
        $attendees = isset($params['attendees']) && is_array($params['attendees']) ? $params['attendees'] : array();
        $seats = isset($params['seats']) && is_array($params['seats']) ? $params['seats'] : array();
        $quantity = !empty($seats) ? count($seats) : (isset($params['quantity']) ? intval($params['quantity']) : count($attendees));
        $total = isset($params['total']) ? intval($params['total']) : 0;
        if (empty($seats)) {
            $keys = array('_dpro_ticket_quota','_event_capacity','_capacity','capacity');
            $quota = 0; foreach ($keys as $k) { $v = get_post_meta($event_id, $k, true); if ($v !== '' && $v !== null) { $quota = intval($v); break; } }
            if ($quota <= 0) return rest_ensure_response(['success'=>false,'error'=>'no_quota'],400);
            if ($quota > 150) return rest_ensure_response(['success'=>false,'error'=>'quota_too_large'],400);
            $sold = intval(get_post_meta($event_id, '_dpro_ticket_sold', true));
            if (($sold + $quantity) > $quota) return rest_ensure_response(['success'=>false,'error'=>'sold_out','remaining'=>max(0,$quota-$sold)],409);
        }
        $order_post = array('post_title'=>'Order for event '.$event_id,'post_type'=>'dpro_ticket_order','post_status'=>'publish');
        $order_id = wp_insert_post($order_post);
        if (!$order_id) return rest_ensure_response(['success'=>false,'error'=>'order_create_failed'],500);
        update_post_meta($order_id,'_event_id',$event_id);
        update_post_meta($order_id,'_attendees',$attendees);
        update_post_meta($order_id,'_seats',$seats);
        update_post_meta($order_id,'_quantity',$quantity);
        update_post_meta($order_id,'_total',$total);
        if ($total <= 0) {
            update_post_meta($order_id,'_order_status','paid');
            for ($i=0;$i<$quantity;$i++){
                $tpost = array('post_title'=>'Ticket '.$order_id.'-'.($i+1),'post_type'=>'dpro_ticket','post_status'=>'publish');
                $tid = wp_insert_post($tpost);
                update_post_meta($tid,'_order_id',$order_id);
                update_post_meta($tid,'_event_id',$event_id);
                update_post_meta($tid,'_attendee', isset($attendees[$i]) ? $attendees[$i] : array('name'=>'Guest','email'=>''));
            }
            if (empty($seats)) {
                $sold = intval(get_post_meta($event_id,'_dpro_ticket_sold',true));
                update_post_meta($event_id,'_dpro_ticket_sold',$sold+$quantity);
            }
            return rest_ensure_response(['success'=>true,'order_id'=>$order_id,'paid'=>true]);
        }
        update_post_meta($order_id,'_order_status','pending');
        if (empty($seats)) {
            $sold = intval(get_post_meta($event_id,'_dpro_ticket_sold',true));
            update_post_meta($event_id,'_dpro_ticket_sold',$sold+$quantity);
            update_post_meta($order_id,'_reserved_quantity',$quantity);
            update_post_meta($order_id,'_reservation_expires',time()+(15*60));
        }
        return rest_ensure_response(['success'=>true,'order_id'=>$order_id,'paid'=>false]);
}

    private function get_organizer_keys(int $event_id): array {
        // attempt to locate post author and read user meta keys set by organizer
        $post = get_post($event_id);
        if (!$post) return [];
        $author = intval($post->post_author);
        $keys = [];
        $keys['stripe_secret'] = get_user_meta($author, 'dpro_events_stripe_secret', true) ?: '';
        $keys['stripe_publishable'] = get_user_meta($author, 'dpro_events_stripe_publishable', true) ?: '';
        $keys['paypal_client'] = get_user_meta($author, 'dpro_events_paypal_client', true) ?: '';
        return $keys;
    }

    public function create_payment_session(\WP_REST_Request $request) {
        $event_id = intval($request['id']);
        $params = $request->get_json_params();
        $order_id = isset($params['order_id']) ? intval($params['order_id']) : 0;
        $amount = isset($params['amount']) ? intval($params['amount']) : 0;
        $currency = isset($params['currency']) ? sanitize_text_field($params['currency']) : 'USD';
        $keys = $this->get_organizer_keys($event_id);

        if (empty($keys['stripe_secret'])) {
            return new \WP_REST_Response(['success' => false, 'error' => 'no_payment_keys'], 400);
        }

        // Create a Stripe Checkout Session via server-side API call (uses wp_remote_post)
        $body = [
            'payment_method_types[]' => 'card',
            'mode' => 'payment',
            'line_items[0][price_data][currency]' => strtolower($currency),
            'line_items[0][price_data][product_data][name]' => 'Event ' . $event_id,
            'line_items[0][price_data][unit_amount]' => $amount,
            'line_items[0][quantity]' => 1,
            'success_url' => home_url('?dpro_event_order=' . intval($order_id) . '&status=success'),
            'cancel_url' => home_url('?dpro_event_order=' . intval($order_id) . '&status=cancel'),
        ];

        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $keys['stripe_secret'],
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => $body,
            'timeout' => 30,
        ];

        $resp = wp_remote_post('https://api.stripe.com/v1/checkout/sessions', $args);
        if (is_wp_error($resp)) {
            return new \WP_REST_Response(['success' => false, 'error' => 'stripe_request_failed'], 500);
        }
        $code = wp_remote_retrieve_response_code($resp);
        $b = wp_remote_retrieve_body($resp);
        $json = json_decode($b, true);
        if ($code !== 200 && $code !== 201) {
            return new \WP_REST_Response(['success' => false, 'error' => 'stripe_error', 'detail' => $json], $code);
        }

        // store session id on order
        if ($order_id) {
            update_post_meta($order_id, '_order_payment_session', $json['id'] ?? '');
            update_post_meta($order_id, '_order_payment_url', $json['url'] ?? '');
        }

        return rest_ensure_response(['success' => true, 'session' => $json]);
    }
}

Checkout::instance();


// DPRO: user payments helper include - retrieve per-user keys if available
if (!function_exists('dpro_get_user_payment_settings')) {
    require_once plugin_dir_path(__FILE__) . '/includes/class-user-payments.php';
    function dpro_get_user_payment_settings($user_id = 0) {
        return \DPRO\User_Payments::get_user_settings($user_id);
    }
}

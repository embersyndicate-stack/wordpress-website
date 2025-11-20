<?php
declare(strict_types=1);
namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST API endpoints for DPRO Events
 */
class REST {
    private static $instance = null;

    public static function instance(): REST {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    /**
     * Register all REST routes
     */
    public function register_routes(): void {

        // Register attendee endpoint
        register_rest_route('dpro-events/v1', '/events/(?P<id>\d+)/register', [
            'methods' => 'POST',
            'callback' => [$this, 'register_attendee'],
            'permission_callback' => '__return_true',
            'args' => [
                'email' => ['required' => true],
            ],
        ]);

        // Check-in endpoint
        register_rest_route('dpro-events/v1', '/events/(?P<id>\d+)/checkin', [
            'methods' => 'POST',
            'callback' => [$this, 'checkin_attendee'],
            'permission_callback' => [$this, 'checkin_permission'],
        ]);

        // User iCal feed
        register_rest_route('dpro-events/v1', '/ical/user/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'export_user_ical'],
            'permission_callback' => '__return_true',
        ]);

        // Purchase endpoint for fallback checkout flow
        register_rest_route('dpro-events/v1', '/purchase/(?P<id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_purchase'],
            'permission_callback' => '__return_true',
        ]);

        // Tickets endpoint
        register_rest_route('dpro-events/v1', '/tickets/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_tickets'],
            'permission_callback' => '__return_true',
        ]);

        // Seatmap endpoint
        register_rest_route('dpro-events/v1', '/seatmap/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_seatmap'],
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * Register attendee to event
     */
    public function register_attendee(\WP_REST_Request $request) {
        $id = intval($request['id']);
        $params = $request->get_json_params();
        $email = sanitize_email($params['email'] ?? '');
        if (empty($email)) {
            return new \WP_Error('invalid_email', __('Invalid email', 'dpro-events'), ['status' => 400]);
        }

        $att = get_post_meta($id, '_attendee_emails', true);
        if (!is_array($att)) $att = [];
        if (!in_array($email, $att, true)) {
            $att[] = $email;
            update_post_meta($id, '_attendee_emails', $att);
            $count = intval(get_post_meta($id, '_attendees', true));
            update_post_meta($id, '_attendees', $count + 1);
        }

        $tokens = get_post_meta($id, '_attendee_tokens', true);
        if (!is_array($tokens)) $tokens = [];
        if (!isset($tokens[$email])) {
            $tokens[$email] = wp_generate_password(12, false);
            update_post_meta($id, '_attendee_tokens', $tokens);
        }

        do_action('dpro_event_registered', ['event_id' => $id, 'email' => $email]);
        return rest_ensure_response(['ok' => true, 'email' => $email, 'token' => $tokens[$email]]);
    }

    /**
     * Checkin permission logic
     */
    public function checkin_permission(\WP_REST_Request $request): bool {
        if (current_user_can('manage_options')) {
            return true;
        }
        $key = $request->get_header('dpro_checkin_key');
        $stored = get_option('dpro_checkin_key', '');
        return ($key && $stored && hash_equals((string)$stored, (string)$key));
    }

    /**
     * Checkin attendee by token
     */
    public function checkin_attendee(\WP_REST_Request $request) {
        $id = intval($request['id']);
        $params = $request->get_json_params();
        $token = sanitize_text_field($params['token'] ?? '');
        if (empty($token)) {
            return new \WP_Error('no_token', __('Token required', 'dpro-events'), ['status' => 400]);
        }

        $email = null;
        $ticket_id = null;
        $token_records = get_post_meta($id, '_dpro_ticket_tokens', true);
        if (is_array($token_records) && isset($token_records[$token])) {
            $record = $token_records[$token];
            $email = sanitize_email($record['email'] ?? '');
            $ticket_id = intval($record['ticket_id'] ?? 0);
        }
        $legacy_tokens = get_post_meta($id, '_attendee_tokens', true);
        if (!$email && is_array($legacy_tokens)) {
            foreach ($legacy_tokens as $key => $value) {
                if (hash_equals((string) $value, (string) $token)) {
                    $prefix = $key;
                    if (strpos($key, '|') !== false) {
                        $prefix = strstr($key, '|', true);
                    } elseif (strpos($key, '#') !== false) {
                        $prefix = strstr($key, '#', true);
                    }
                    $email = sanitize_email($prefix);
                    break;
                }
            }
        }
        if (!$email) {
            return new \WP_Error('invalid_token', __('Invalid token', 'dpro-events'), ['status' => 404]);
        }
        if ($email === '') {
            $email = __('Guest', 'dpro-events');
        }

        $checked = get_post_meta($id, '_checked_in', true);
        if (!is_array($checked)) $checked = [];
        $checked[$token] = [
            'time' => current_time('mysql'),
            'token' => $token,
            'email' => $email,
            'ticket_id' => $ticket_id,
        ];
        update_post_meta($id, '_checked_in', $checked);

        if (is_array($token_records) && isset($token_records[$token])) {
            $token_records[$token]['checked_in'] = current_time('mysql');
            update_post_meta($id, '_dpro_ticket_tokens', $token_records);
        }

        do_action('dpro_event_checkin', ['event_id' => $id, 'email' => $email, 'token' => $token, 'ticket_id' => $ticket_id]);
        return rest_ensure_response(['ok' => true, 'email' => $email, 'ticket_id' => $ticket_id]);
    }

    /**
     * Handle purchases (fallback)
     */
    public function handle_purchase(\WP_REST_Request $request) {
        $id = intval($request['id']);
        $params = $request->get_json_params();
        if (empty($params)) {
            $params = $request->get_body_params();
        }

        $qty    = isset($params['quantity']) ? intval($params['quantity']) : intval($request->get_param('quantity') ?? 1);
        $holder = sanitize_text_field($params['holder'] ?? $request->get_param('holder') ?? '');
        $email  = sanitize_email($params['email'] ?? $request->get_param('email') ?? '');

        $post = get_post($id);
        if (!$post || !in_array($post->post_type, ['dpro_event', 'event'], true)) {
            return new \WP_REST_Response(['success' => false, 'message' => __('Event not found.', 'dpro-events')], 404);
        }

        $capacity_keys = ['_dpro_event_capacity', '_dpro_ticket_quota', '_event_capacity'];
        $capacity = 0;
        foreach ($capacity_keys as $key) {
            $value = get_post_meta($id, $key, true);
            if ($value !== '' && $value !== null) {
                $capacity = intval($value);
                if ($capacity > 0) {
                    break;
                }
            }
        }

        $sold_keys = ['_dpro_ticket_sold', '_ticket_sold', '_sold'];
        $sold = 0;
        foreach ($sold_keys as $key) {
            $value = get_post_meta($id, $key, true);
            if ($value !== '' && $value !== null) {
                $sold = intval($value);
                break;
            }
        }

        if ($capacity > 0 && $sold >= $capacity) {
            return new \WP_REST_Response(['success' => false, 'message' => __('This event is sold out.', 'dpro-events')], 409);
        }

        if (is_array($params) && !empty($params)) {
            foreach ($params as $key => $value) {
                $request->set_param($key, $value);
            }
            if (method_exists($request, 'set_body_params')) {
                $request->set_body_params($params);
            }
        }

        if (class_exists('\DPRO\Checkout')) {
            try {
                $checkout = \DPRO\Checkout::instance();
                if (method_exists($checkout, 'create_order')) {
                    $resp = $checkout->create_order($request);
                    return $resp instanceof \WP_REST_Response ? $resp : new \WP_REST_Response($resp);
                }
            } catch (\Throwable $e) {
                return new \WP_REST_Response([
                    'success' => false,
                    'message' => sprintf(__('Error creating order: %s', 'dpro-events'), $e->getMessage()),
                ], 500);
            }
        }

        do_action('dpro_fallback_purchase', [
            'event_id' => $id,
            'quantity' => max(1, $qty),
            'holder'   => $holder,
            'email'    => $email,
        ]);

        return new \WP_REST_Response([
            'success' => true,
            'message' => __('Purchase processed.', 'dpro-events'),
        ], 200);
    }

    /**
     * Export user iCal feed
     */
    public function export_user_ical(\WP_REST_Request $request) {
        $uid = intval($request['id']);
        if (!$uid) {
            return new \WP_Error('invalid_user', __('Invalid user', 'dpro-events'), ['status' => 400]);
        }

        $posts = get_posts([
            'post_type' => 'dpro_event',
            'author' => $uid,
            'posts_per_page' => -1,
            'meta_query' => [['key' => '_event_status', 'value' => 'approved']],
        ]);

        $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//DirectoryProEvents//EN\r\n";
        foreach ($posts as $p) {
            $start = get_post_meta($p->ID, '_start_datetime', true);
            $end = get_post_meta($p->ID, '_end_datetime', true);
            $dtstart = gmdate('Ymd\THis\Z', strtotime($start));
            $dtend = $end ? gmdate('Ymd\THis\Z', strtotime($end)) : $dtstart;
            $summary = str_replace(["\r", "\n"], ' ', $p->post_title);
            $ics .= "BEGIN:VEVENT\r\nUID:event-{$p->ID}@{$_SERVER['HTTP_HOST']}\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\nDTSTART:{$dtstart}\r\nDTEND:{$dtend}\r\nSUMMARY:" . addcslashes($summary, ",;") . "\r\nEND:VEVENT\r\n";
        }
        $ics .= "END:VCALENDAR";

        return new \WP_REST_Response($ics, 200, ['Content-Type' => 'text/calendar; charset=utf-8']);
    }

    /**
     * Tickets endpoint logic
     */
    public function get_tickets(\WP_REST_Request $request) {
        $id = intval($request['id']);
        $post = get_post($id);
        if (!$post) {
            return new \WP_REST_Response(['success' => false, 'message' => 'Event not found.'], 404);
        }

        $tickets = [];
        if (class_exists('\DPRO\Tickets')) {
            try {
                $tickets = \DPRO\Tickets::instance()->get_event_tickets($id) ?? [];
            } catch (\Throwable $e) {}
        }

        if (empty($tickets)) {
            $capacity = intval(get_post_meta($id, '_dpro_event_capacity', true));
            $price = floatval(get_post_meta($id, '_dpro_ticket_price', true));
            $tickets[] = ['id' => 0, 'title' => __('General Admission', 'dpro-events'), 'price' => $price, 'quota' => $capacity];
        }

        return new \WP_REST_Response(['success' => true, 'tickets' => $tickets], 200);
    }

    /**
     * Seatmap endpoint logic
     */
    public function get_seatmap(\WP_REST_Request $request) {
        $id = intval($request['id']);
        $post = get_post($id);
        if (!$post) {
            return new \WP_REST_Response(['success' => false, 'message' => 'Event not found.'], 404);
        }

        if (class_exists('\DPRO\Seatmap')) {
            try {
                $payload = \DPRO\Seatmap::instance()->build_rest_payload($id);
                $code = !empty($payload['success']) ? 200 : 400;
                return new \WP_REST_Response($payload, $code);
            } catch (\Throwable $e) {
                return new \WP_REST_Response([
                    'success' => false,
                    'error'   => 'seatmap_exception',
                    'message' => $e->getMessage(),
                ], 500);
            }
        }

        $capacity = intval(get_post_meta($id, '_dpro_event_capacity', true));
        $sold = intval(get_post_meta($id, '_dpro_ticket_sold', true));

        return new \WP_REST_Response([
            'success'   => $capacity > 0,
            'map'       => null,
            'quota'     => $capacity,
            'sold'      => $sold,
            'remaining' => max(0, $capacity - $sold),
        ], $capacity > 0 ? 200 : 404);
    }
}

// Initialize REST
REST::instance();

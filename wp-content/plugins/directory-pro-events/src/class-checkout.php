<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

class Checkout {
    private static ?Checkout $instance = null;

    private const ORDER_POST_TYPE = 'dpro_ticket_order';
    private const TICKET_POST_TYPE = 'dpro_ticket';

    public static function instance(): Checkout {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
        add_action('template_redirect', [$this, 'maybe_handle_ticket_download'], 0);
        add_action('template_redirect', [$this, 'maybe_render_confirmation'], 1);
    }

    public function register_routes(): void {
        register_rest_route('dpro-events/v1', '/seatmap/(?P<id>\\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_seatmap'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('dpro-events/v1', '/reserve/(?P<id>\\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'reserve_seats'],
            'permission_callback' => '__return_true',
            'args' => [
                'seats' => ['required' => true],
                'holder' => ['required' => false],
            ],
        ]);

        register_rest_route('dpro-events/v1', '/create-order/(?P<id>\\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'create_order'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('dpro-events/v1', '/create-payment-session/(?P<id>\\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'create_payment_session'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function get_seatmap(\WP_REST_Request $request) {
        $event_id = intval($request['id']);
        if ($event_id <= 0) {
            return new \WP_REST_Response(['success' => false, 'error' => 'invalid_event'], 400);
        }

        if (class_exists(__NAMESPACE__ . '\\Seatmap')) {
            try {
                $payload = Seatmap::instance()->build_rest_payload($event_id);
                $code = !empty($payload['success']) ? 200 : 400;
                return new \WP_REST_Response($payload, $code);
            } catch (\Throwable $exception) {
                return new \WP_REST_Response([
                    'success' => false,
                    'error'   => 'seatmap_exception',
                    'message' => $exception->getMessage(),
                ], 500);
            }
        }

        $quota = intval(get_post_meta($event_id, '_dpro_event_capacity', true));
        if ($quota <= 0) {
            return new \WP_REST_Response(['success' => false, 'error' => 'no_map_or_quota'], 404);
        }

        $sold = intval(get_post_meta($event_id, '_dpro_ticket_sold', true));
        return new \WP_REST_Response([
            'success'   => true,
            'mode'      => 'general',
            'map'       => null,
            'quota'     => $quota,
            'sold'      => $sold,
            'remaining' => max(0, $quota - $sold),
        ], 200);
    }

    public function reserve_seats(\WP_REST_Request $request) {
        $event_id = intval($request['id']);
        $params = $request->get_json_params();
        $seats = isset($params['seats']) && is_array($params['seats']) ? $params['seats'] : [];
        $holder = isset($params['holder']) ? $params['holder'] : null;
        $sm = Seatmap::instance();
        $res = $sm->reserve_seats($event_id, $seats, $holder);
        return rest_ensure_response($res);
    }

    public function create_order(\WP_REST_Request $request) {
        $event_id = intval($request['id']);
        if ($event_id <= 0) {
            return new \WP_REST_Response(['success' => false, 'error' => 'invalid_event'], 400);
        }

        $params = $request->get_json_params();
        if (empty($params)) {
            $params = $request->get_body_params();
        }
        if (empty($params)) {
            $decoded = json_decode($request->get_body(), true);
            if (is_array($decoded)) {
                $params = $decoded;
            }
        }

        $buyer_name = isset($params['buyer_name']) ? sanitize_text_field($params['buyer_name']) : '';
        $buyer_email = isset($params['buyer_email']) ? sanitize_email($params['buyer_email']) : '';
        if (empty($buyer_email)) {
            return new \WP_REST_Response([
                'success' => false,
                'error'   => 'missing_email',
                'message' => __('Enter a valid email so we can send your tickets.', 'dpro-events'),
            ], 400);
        }

        $selection = $this->normalize_selection($params['selection'] ?? []);
        $raw_attendees = isset($params['attendees']) && is_array($params['attendees']) ? $params['attendees'] : [];
        $raw_seats = isset($params['seats']) && is_array($params['seats']) ? $params['seats'] : [];
        $seats = array_values(array_map('sanitize_text_field', $raw_seats));

        $quantity = $this->determine_quantity($selection, $raw_attendees, $seats, $params);
        if ($quantity <= 0) {
            return new \WP_REST_Response([
                'success' => false,
                'error'   => 'invalid_quantity',
                'message' => __('Select at least one ticket.', 'dpro-events'),
            ], 400);
        }

        $attendees = $this->sanitize_attendees($raw_attendees, $quantity, $buyer_name, $buyer_email);

        $ticket_inventory = [];
        if (class_exists(__NAMESPACE__ . '\\Tickets')) {
            try {
                $inventory = Tickets::instance()->get_event_tickets($event_id);
                foreach ($inventory as $ticket) {
                    if (!empty($ticket['id'])) {
                        $ticket_inventory[$ticket['id']] = $ticket;
                    }
                }
            } catch (\Throwable $throwable) {
                $ticket_inventory = [];
            }
        }

        foreach ($selection as $index => $item) {
            $ticket_id = $item['id'];
            if ($ticket_id && isset($ticket_inventory[$ticket_id])) {
                $definition = $ticket_inventory[$ticket_id];
                $available = intval($definition['remaining'] ?? $definition['quantity'] ?? 0);
                $requested = max(0, intval($item['qty']));
                if ($available > 0 && $requested > $available) {
                    return new \WP_REST_Response([
                        'success'   => false,
                        'error'     => 'ticket_sold_out',
                        'message'   => sprintf(__('Only %d tickets remain for %s.', 'dpro-events'), $available, $definition['title'] ?? $definition['name'] ?? __('this ticket', 'dpro-events')),
                        'remaining' => $available,
                    ], 409);
                }
                $selection[$index]['title'] = $definition['title'] ?? $definition['name'] ?? $item['title'];
                $selection[$index]['price'] = intval($definition['price'] ?? $item['price']);
            }
        }

        $capacity_check = $this->check_capacity($event_id, $quantity);
        if (is_wp_error($capacity_check)) {
            return new \WP_REST_Response([
                'success' => false,
                'error'   => $capacity_check->get_error_code(),
                'message' => $capacity_check->get_error_message(),
                'remaining' => $capacity_check->get_error_data('remaining') ?? 0,
            ], 409);
        }

        $order_post = [
            'post_title'   => sprintf(__('Order for event %d', 'dpro-events'), $event_id),
            'post_type'    => self::ORDER_POST_TYPE,
            'post_status'  => 'publish',
        ];
        $order_id = wp_insert_post($order_post, true);
        if (is_wp_error($order_id) || !$order_id) {
            return new \WP_REST_Response(['success' => false, 'error' => 'order_create_failed'], 500);
        }

        $currency = $this->get_event_currency($event_id, $params);
        $total = $this->calculate_total($selection);
        if ($total <= 0 && isset($params['total'])) {
            $total = max(0, intval($params['total']));
        }

        update_post_meta($order_id, '_event_id', $event_id);
        update_post_meta($order_id, '_buyer_name', $buyer_name);
        update_post_meta($order_id, '_buyer_email', $buyer_email);
        update_post_meta($order_id, '_attendees', $attendees);
        update_post_meta($order_id, '_seats', $seats);
        update_post_meta($order_id, '_quantity', $quantity);
        update_post_meta($order_id, '_selection', $selection);
        update_post_meta($order_id, '_order_currency', strtoupper($currency));
        update_post_meta($order_id, '_order_total', $total);
        update_post_meta($order_id, '_order_status', $total > 0 ? 'pending' : 'paid');
        update_post_meta($order_id, '_order_created_at', current_time('mysql'));

        $reservation_data = null;
        if (!empty($seats) && class_exists(__NAMESPACE__ . '\\Seatmap')) {
            try {
                $reservation_data = Seatmap::instance()->reserve_seats($event_id, $seats, [
                    'order_id' => $order_id,
                    'email'    => $buyer_email,
                ]);
            } catch (\Throwable $throwable) {
                $reservation_data = ['success' => false, 'error' => 'seat_reservation_exception'];
            }
            if (empty($reservation_data['success'])) {
                wp_delete_post($order_id, true);
                return new \WP_REST_Response([
                    'success' => false,
                    'error'   => $reservation_data['error'] ?? 'seat_reservation_failed',
                    'message' => __('Selected seats are no longer available.', 'dpro-events'),
                ], 409);
            }
            update_post_meta($order_id, '_seat_reservation', $reservation_data['reservation_id'] ?? '');
            update_post_meta($order_id, '_reservation_expires', intval($reservation_data['expires_at'] ?? (time() + 600)));
        }

        if ($total <= 0) {
            $receipt = $this->finalize_order($order_id);
            if (!empty($receipt['success'])) {
                return rest_ensure_response(array_merge([
                    'success' => true,
                    'order_id' => $order_id,
                    'paid' => true,
                ], $receipt));
            }

            return new \WP_REST_Response([
                'success' => false,
                'error'   => 'finalize_failed',
                'message' => $receipt['message'] ?? __('Unable to finalize the order.', 'dpro-events'),
            ], 500);
        }

        $session = $this->prepare_payment_session($event_id, $order_id, $total, $currency);
        $response = [
            'success' => true,
            'order_id' => $order_id,
            'paid' => false,
            'message' => __('Almost there! Complete payment to receive your tickets.', 'dpro-events'),
        ];
        if (!is_wp_error($session) && !empty($session['id'])) {
            $response['session'] = $session;
        } elseif (is_wp_error($session)) {
            $response['message'] = $session->get_error_message();
            $response['pending'] = true;
        } else {
            $response['message'] = __('We’ll confirm your order shortly. Watch your email for payment instructions.', 'dpro-events');
            $response['pending'] = true;
        }

        return rest_ensure_response($response);
    }

    private function determine_quantity(array $selection, array $attendees, array $seats, array $params): int {
        if (!empty($seats)) {
            return count($seats);
        }
        $from_selection = 0;
        foreach ($selection as $item) {
            $from_selection += max(0, intval($item['qty'] ?? 0));
        }
        if ($from_selection > 0) {
            return $from_selection;
        }
        if (isset($params['quantity'])) {
            $qty = max(0, intval($params['quantity']));
            if ($qty > 0) {
                return $qty;
            }
        }
        return max(count($attendees), 1);
    }

    private function normalize_selection($selection): array {
        if (!is_array($selection)) {
            return [];
        }
        $normalized = [];
        foreach ($selection as $item) {
            if (!is_array($item)) {
                continue;
            }
            $ticket_id = isset($item['id']) ? sanitize_key((string) $item['id']) : '';
            $qty = isset($item['qty']) ? max(0, intval($item['qty'])) : 0;
            $price = isset($item['price']) ? max(0, intval($item['price'])) : 0;
            $title = isset($item['title']) ? sanitize_text_field($item['title']) : (isset($item['name']) ? sanitize_text_field($item['name']) : '');
            if ($qty <= 0 && empty($ticket_id)) {
                continue;
            }
            $normalized[] = [
                'id' => $ticket_id,
                'qty' => $qty,
                'price' => $price,
                'title' => $title,
            ];
        }
        return $normalized;
    }

    private function sanitize_attendees(array $attendees, int $quantity, string $buyer_name, string $buyer_email): array {
        $sanitized = [];
        foreach ($attendees as $index => $attendee) {
            if (!is_array($attendee)) {
                $attendee = [];
            }
            $name = sanitize_text_field($attendee['name'] ?? '');
            $email = sanitize_email($attendee['email'] ?? '');
            if (empty($email)) {
                $email = $buyer_email;
            }
            $sanitized[$index] = [
                'name' => $name,
                'email' => $email,
            ];
        }
        for ($i = count($sanitized); $i < $quantity; $i++) {
            $sanitized[$i] = [
                'name' => $i === 0 && $buyer_name ? $buyer_name : __('Guest', 'dpro-events'),
                'email' => $buyer_email,
            ];
        }
        return array_slice(array_values($sanitized), 0, $quantity);
    }

    private function calculate_total(array $selection): int {
        $total = 0;
        foreach ($selection as $item) {
            $price = max(0, intval($item['price'] ?? 0));
            $qty = max(0, intval($item['qty'] ?? 0));
            $total += $price * $qty;
        }
        return $total;
    }

    private function check_capacity(int $event_id, int $quantity) {
        if ($quantity <= 0) {
            return true;
        }

        $quota = intval(get_post_meta($event_id, '_dpro_event_capacity', true));
        if ($quota <= 0) {
            return true;
        }

        $sold = intval(get_post_meta($event_id, '_dpro_ticket_sold', true));
        $pending = 0;
        $pending_orders = get_posts([
            'post_type' => self::ORDER_POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => [
                ['key' => '_event_id', 'value' => $event_id],
                ['key' => '_order_status', 'value' => 'pending'],
            ],
        ]);
        foreach ($pending_orders as $order_id) {
            $pending += intval(get_post_meta($order_id, '_quantity', true));
        }

        if (($sold + $pending + $quantity) > $quota) {
            $remaining = max(0, $quota - ($sold + $pending));
            return new \WP_Error('sold_out', __('This event is sold out.', 'dpro-events'), ['remaining' => $remaining]);
        }

        return true;
    }

    private function finalize_order(int $order_id): array {
        $order = get_post($order_id);
        if (!$order || $order->post_type !== self::ORDER_POST_TYPE) {
            return ['success' => false, 'message' => __('Order not found.', 'dpro-events')];
        }

        $event_id = intval(get_post_meta($order_id, '_event_id', true));
        if (!$event_id) {
            return ['success' => false, 'message' => __('Event not associated with this order.', 'dpro-events')];
        }

        $buyer_name = sanitize_text_field((string) get_post_meta($order_id, '_buyer_name', true));
        $buyer_email = sanitize_email((string) get_post_meta($order_id, '_buyer_email', true));
        $attendees = get_post_meta($order_id, '_attendees', true);
        $quantity = max(1, intval(get_post_meta($order_id, '_quantity', true)));
        $selection = $this->normalize_selection(get_post_meta($order_id, '_selection', true));
        $seats = get_post_meta($order_id, '_seats', true);
        $seats = is_array($seats) ? array_values(array_map('sanitize_text_field', $seats)) : [];
        $attendees = is_array($attendees) ? $this->sanitize_attendees($attendees, $quantity, $buyer_name, $buyer_email) : $this->sanitize_attendees([], $quantity, $buyer_name, $buyer_email);

        $reservation_id = get_post_meta($order_id, '_seat_reservation', true);
        if (!empty($seats) && class_exists(__NAMESPACE__ . '\\Seatmap')) {
            try {
                $booking = Seatmap::instance()->book_seats_atomic($event_id, $seats, $order_id, null, $reservation_id ?: null);
                if (empty($booking['success'])) {
                    return ['success' => false, 'message' => __('We were unable to secure the selected seats.', 'dpro-events')];
                }
            } catch (\Throwable $throwable) {
                return ['success' => false, 'message' => __('Seat assignment failed.', 'dpro-events')];
            }
        }

        delete_post_meta($order_id, '_seat_reservation');
        delete_post_meta($order_id, '_reservation_expires');

        $existing = get_post_meta($order_id, '_generated_tickets', true);
        $existing = is_array($existing) ? array_filter(array_map('intval', $existing)) : [];
        $ticket_ids = $this->ensure_order_tickets($order_id, $event_id, $selection, $attendees, $seats, $buyer_email);
        if (empty($ticket_ids)) {
            return ['success' => false, 'message' => __('Unable to generate tickets.', 'dpro-events')];
        }

        update_post_meta($order_id, '_generated_tickets', $ticket_ids);
        update_post_meta($order_id, '_order_status', 'paid');
        update_post_meta($order_id, '_order_paid_at', current_time('mysql'));
        update_post_meta($order_id, '_order_finalized', '1');

        if (count($existing) < count($ticket_ids)) {
            $added = count($ticket_ids) - count($existing);
            $sold = intval(get_post_meta($event_id, '_dpro_ticket_sold', true));
            update_post_meta($event_id, '_dpro_ticket_sold', $sold + $added);
        }

        $token = $this->ensure_download_token($order_id);
        $download_url = $this->get_download_url($order_id, $token);
        $tickets = class_exists(__NAMESPACE__ . '\\Tickets') ? Tickets::instance()->get_order_tickets($order_id) : [];

        if (!get_post_meta($order_id, '_ticket_email_sent', true)) {
            if (class_exists(__NAMESPACE__ . '\\Notifications')) {
                Notifications::send_ticket_email($order_id, ['download' => $download_url]);
                update_post_meta($order_id, '_ticket_email_sent', current_time('mysql'));
            }
        }

        $message = __('Your tickets are ready! Download them now or check your email for details.', 'dpro-events');

        return [
            'success' => true,
            'message' => $message,
            'download' => $download_url,
            'tickets' => $tickets,
            'event' => [
                'id' => $event_id,
                'title' => get_the_title($event_id),
                'start' => get_post_meta($event_id, '_start_datetime', true),
                'end' => get_post_meta($event_id, '_end_datetime', true),
                'venue' => get_post_meta($event_id, '_dpro_event_venue', true),
            ],
        ];
    }

    private function ensure_order_tickets(int $order_id, int $event_id, array $selection, array $attendees, array $seats, string $buyer_email): array {
        $tickets = get_posts([
            'post_type' => self::TICKET_POST_TYPE,
            'post_status' => ['publish', 'pending', 'private'],
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_key' => '_ticket_order_id',
            'meta_value' => $order_id,
        ]);
        $tickets = array_map('intval', $tickets);
        $quantity = count($attendees);
        $assignments = [];
        foreach ($selection as $item) {
            $count = max(0, intval($item['qty'] ?? 0));
            if ($count === 0) {
                continue;
            }
            for ($i = 0; $i < $count; $i++) {
                $assignments[] = [
                    'id' => $item['id'],
                    'title' => $item['title'],
                    'price' => intval($item['price'] ?? 0),
                ];
            }
        }
        if (empty($assignments)) {
            for ($i = 0; $i < $quantity; $i++) {
                $assignments[] = [
                    'id' => '',
                    'title' => __('Ticket', 'dpro-events'),
                    'price' => 0,
                ];
            }
        }

        while (count($tickets) < $quantity) {
            $index = count($tickets) + 1;
            $ticket_post = [
                'post_title'  => sprintf(__('Ticket %1$s-%2$s', 'dpro-events'), $order_id, $index),
                'post_type'   => self::TICKET_POST_TYPE,
                'post_status' => 'publish',
            ];
            $ticket_id = wp_insert_post($ticket_post, true);
            if (is_wp_error($ticket_id) || !$ticket_id) {
                break;
            }
            $tickets[] = intval($ticket_id);
        }

        $tickets = array_slice($tickets, 0, $quantity);
        $token_map = get_post_meta($event_id, '_dpro_ticket_tokens', true);
        if (!is_array($token_map)) {
            $token_map = [];
        }
        $now = current_time('mysql');
        foreach ($tickets as $index => $ticket_id) {
            $attendee = $attendees[$index] ?? ['name' => __('Guest', 'dpro-events'), 'email' => $buyer_email];
            $assignment = $assignments[$index] ?? ['id' => '', 'title' => __('Ticket', 'dpro-events'), 'price' => 0];
            update_post_meta($ticket_id, '_ticket_order_id', $order_id);
            update_post_meta($ticket_id, '_order_id', $order_id);
            update_post_meta($ticket_id, '_ticket_event_id', $event_id);
            update_post_meta($ticket_id, '_ticket_name', sanitize_text_field($attendee['name'] ?? ''));
            update_post_meta($ticket_id, '_ticket_email', sanitize_email($attendee['email'] ?? $buyer_email));
            update_post_meta($ticket_id, '_ticket_status', 'confirmed');
            update_post_meta($ticket_id, '_ticket_type', $assignment['id']);
            update_post_meta($ticket_id, '_ticket_price', intval($assignment['price']));
            update_post_meta($ticket_id, '_ticket_title', $assignment['title']);
            update_post_meta($ticket_id, '_ticket_attendee', [
                'name' => sanitize_text_field($attendee['name'] ?? ''),
                'email' => sanitize_email($attendee['email'] ?? $buyer_email),
            ]);
            if (!empty($seats[$index])) {
                update_post_meta($ticket_id, '_ticket_seat', sanitize_text_field($seats[$index]));
            }
            $token = get_post_meta($ticket_id, '_ticket_token', true);
            if (!$token) {
                $token = wp_generate_uuid4();
                update_post_meta($ticket_id, '_ticket_token', $token);
            }
            $token_map[$token] = [
                'ticket_id' => $ticket_id,
                'order_id' => $order_id,
                'event_id' => $event_id,
                'email' => sanitize_email($attendee['email'] ?? $buyer_email),
                'name' => sanitize_text_field($attendee['name'] ?? ''),
                'seat' => !empty($seats[$index]) ? sanitize_text_field($seats[$index]) : '',
                'created' => $now,
                'status' => 'confirmed',
            ];
        }

        update_post_meta($event_id, '_dpro_ticket_tokens', $token_map);

        return $tickets;
    }

    private function ensure_download_token(int $order_id): string {
        $token = get_post_meta($order_id, '_ticket_download_token', true);
        if (!$token) {
            $token = wp_generate_password(32, false);
            update_post_meta($order_id, '_ticket_download_token', $token);
        }
        return $token;
    }

    private function get_download_url(int $order_id, string $token): string {
        return add_query_arg([
            'dpro_ticket_download' => $order_id,
            'token' => $token,
        ], home_url('/'));
    }

    private function maybe_handle_ticket_download(): void {
        if (is_admin() || empty($_GET['dpro_ticket_download'])) {
            return;
        }
        $order_id = absint($_GET['dpro_ticket_download']);
        if (!$order_id) {
            return;
        }
        $token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
        $stored = (string) get_post_meta($order_id, '_ticket_download_token', true);
        if (!$token || !$stored || !hash_equals($stored, $token)) {
            status_header(403);
            echo esc_html__('This download link is no longer valid.', 'dpro-events');
            exit;
        }

        if (class_exists(__NAMESPACE__ . '\\Ticket_Renderer')) {
            $renderer = Ticket_Renderer::instance();
            $context = $renderer->get_order_context($order_id);
            if ($context && $renderer->stream_pdf($context)) {
                exit;
            }
        }

        // Fallback to legacy HTML template if PDF rendering fails.
        $tickets = class_exists(__NAMESPACE__ . '\\Tickets') ? Tickets::instance()->get_order_tickets($order_id) : [];
        $event_id = intval(get_post_meta($order_id, '_event_id', true));
        $event = $event_id ? get_post($event_id) : null;
        $buyer = [
            'name' => sanitize_text_field((string) get_post_meta($order_id, '_buyer_name', true)),
            'email' => sanitize_email((string) get_post_meta($order_id, '_buyer_email', true)),
        ];
        $template = trailingslashit(DPRO_EVENTS_DIR) . 'templates/ticket-download.php';
        if (file_exists($template)) {
            nocache_headers();
            header('Content-Type: text/html; charset=' . get_option('blog_charset', 'utf-8'));
            header('Content-Disposition: attachment; filename="tickets-order-' . $order_id . '.html"');
            $receipt = [
                'tickets' => $tickets,
                'event' => $event,
                'order_id' => $order_id,
                'buyer' => $buyer,
            ];
            include $template;
            exit;
        }
    }

    private function maybe_render_confirmation(): void {
        if (is_admin() || empty($_GET['dpro_event_order'])) {
            return;
        }
        $order_id = absint($_GET['dpro_event_order']);
        if (!$order_id) {
            return;
        }
        $status = isset($_GET['status']) ? sanitize_key($_GET['status']) : 'success';
        $context = [
            'status' => $status,
            'receipt' => [],
            'message' => '',
            'error' => '',
        ];

        if ($status === 'success') {
            $receipt = $this->finalize_order($order_id);
            $context['receipt'] = $receipt;
            if (!empty($receipt['success'])) {
                $context['message'] = $receipt['message'];
            } else {
                $context['error'] = $receipt['message'] ?? __('We were unable to confirm your order.', 'dpro-events');
            }
        } elseif ($status === 'cancel') {
            $this->release_order_reservation($order_id);
            $context['error'] = __('Payment was cancelled. Your reservation has been released.', 'dpro-events');
        } else {
            $context['message'] = __('Your order is being processed.', 'dpro-events');
        }

        $template = trailingslashit(DPRO_EVENTS_DIR) . 'templates/order-confirmation.php';
        if (file_exists($template)) {
            status_header(200);
            nocache_headers();
            $context['order'] = get_post($order_id);
            $event_id = intval(get_post_meta($order_id, '_event_id', true));
            $context['event'] = $event_id ? get_post($event_id) : null;
            $context['download_url'] = $context['receipt']['download'] ?? '';
            $context['tickets'] = $context['receipt']['tickets'] ?? [];
            $context['buyer'] = [
                'name' => get_post_meta($order_id, '_buyer_name', true),
                'email' => get_post_meta($order_id, '_buyer_email', true),
            ];
            $receipt = $context['receipt'];
            include $template;
            exit;
        }
    }

    private function release_order_reservation(int $order_id): void {
        $event_id = intval(get_post_meta($order_id, '_event_id', true));
        $quantity = intval(get_post_meta($order_id, '_quantity', true));
        $reservation_id = get_post_meta($order_id, '_seat_reservation', true);
        if ($reservation_id && class_exists(__NAMESPACE__ . '\\Seatmap')) {
            try {
                Seatmap::instance()->release_reservation($reservation_id);
            } catch (\Throwable $throwable) {
                // swallow
            }
        }
        delete_post_meta($order_id, '_seat_reservation');
        delete_post_meta($order_id, '_reservation_expires');
        update_post_meta($order_id, '_order_status', 'cancelled');
        // sold count is adjusted when orders are finalized, so no change needed on cancellation.
    }

    private function get_organizer_keys(int $event_id): array {
        $post = get_post($event_id);
        if (!$post) {
            return [];
        }
        $author = intval($post->post_author);
        $keys = [];
        $keys['stripe_secret'] = get_user_meta($author, 'dpro_events_stripe_secret', true) ?: '';
        $keys['stripe_publishable'] = get_user_meta($author, 'dpro_events_stripe_publishable', true) ?: '';
        $keys['paypal_client'] = get_user_meta($author, 'dpro_events_paypal_client', true) ?: '';
        return $keys;
    }

    private function prepare_payment_session(int $event_id, int $order_id, int $amount, string $currency) {
        $keys = $this->get_organizer_keys($event_id);
        if (empty($keys['stripe_secret'])) {
            return new \WP_Error('no_payment_keys', __('Payment provider is not connected for this organizer.', 'dpro-events'));
        }
        if ($amount <= 0) {
            return new \WP_Error('invalid_amount', __('Invalid payment amount.', 'dpro-events'));
        }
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
            return new \WP_Error('stripe_request_failed', __('Unable to contact the payment provider.', 'dpro-events'));
        }
        $code = wp_remote_retrieve_response_code($resp);
        $raw = wp_remote_retrieve_body($resp);
        $json = json_decode($raw, true);
        if ($code !== 200 && $code !== 201) {
            return new \WP_Error('stripe_error', __('The payment provider returned an error.', 'dpro-events'));
        }
        if ($order_id) {
            update_post_meta($order_id, '_order_payment_session', $json['id'] ?? '');
            update_post_meta($order_id, '_order_payment_url', $json['url'] ?? '');
        }
        return $json;
    }

    public function create_payment_session(\WP_REST_Request $request) {
        $event_id = intval($request['id']);
        $params = $request->get_json_params();
        $order_id = isset($params['order_id']) ? intval($params['order_id']) : 0;
        $amount = isset($params['amount']) ? intval($params['amount']) : 0;
        $currency = isset($params['currency']) ? sanitize_text_field($params['currency']) : 'USD';
        $session = $this->prepare_payment_session($event_id, $order_id, $amount, $currency);
        if (is_wp_error($session)) {
            return new \WP_REST_Response([
                'success' => false,
                'error' => $session->get_error_code(),
                'message' => $session->get_error_message(),
            ], 400);
        }
        return rest_ensure_response(['success' => true, 'session' => $session]);
    }

    private function get_event_currency(int $event_id, array $params = []): string {
        if (!empty($params['currency'])) {
            return strtoupper(sanitize_text_field($params['currency']));
        }
        $event_currency = get_post_meta($event_id, '_dpro_currency', true);
        if ($event_currency) {
            return strtoupper(sanitize_text_field($event_currency));
        }
        $site_currency = get_option('woocommerce_currency');
        if ($site_currency) {
            return strtoupper(sanitize_text_field($site_currency));
        }
        return 'USD';
    }
}

Checkout::instance();

if (!function_exists('dpro_get_user_payment_settings')) {
    $user_payments_file = dirname(__DIR__) . '/includes/class-user-payments.php';
    if (file_exists($user_payments_file)) {
        require_once $user_payments_file;
    }
    function dpro_get_user_payment_settings($user_id = 0) {
        return \DPRO\User_Payments::get_user_settings($user_id);
    }
}

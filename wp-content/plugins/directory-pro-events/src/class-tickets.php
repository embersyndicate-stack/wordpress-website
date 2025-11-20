<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Tickets manager - updated for PHP 8.3 compatibility and integrated with seatmap.
 * This file replaces the prior implementation to ensure ticket creation persists
 * all expected metadata and performs server-side seat validation against the
 * canonical seating map stored in post meta key `_dpro_seating_map`.
 *
 * It preserves older meta keys if present and attempts non-destructive upgrades.
 */

if (!class_exists(__NAMESPACE__ . '\\Tickets')) {

    class Tickets
    {
        private static ?Tickets $instance = null;

        /** Reservation TTL default (seconds) - 10 minutes */
        private int $reservation_ttl = 600;

        private const TICKET_POST_TYPE = 'dpro_ticket';

        public static function instance(): Tickets
        {
            if (self::$instance === null) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        private function __construct()
        {
            // Save registration via REST or admin forms
            add_action('rest_api_init', [$this, 'register_rest_endpoints']);
            add_action('init', [$this, 'maybe_handle_postback']);
        }

        public function register_rest_endpoints(): void
        {
            register_rest_route('dpro/v1', '/register', [
                'methods' => 'POST',
                'callback' => [$this, 'rest_register_ticket'],
                'permission_callback' => function () {
                    return true;
                }
            ]);
        }

        public function get_event_tickets(int $event_id): array
        {
            $stored = get_post_meta($event_id, '_dpro_event_tickets', true);
            if (!is_array($stored)) {
                return [];
            }

            $tickets = [];
            foreach ($stored as $index => $ticket) {
                if (empty($ticket['name'])) {
                    continue;
                }
                $name = sanitize_text_field($ticket['name']);
                $id = isset($ticket['id']) ? sanitize_key($ticket['id']) : '';
                if (!$id) {
                    $generated = sanitize_title($name) ?: 'ticket-' . ($index + 1);
                    $id = sanitize_key($generated);
                }
                $price = isset($ticket['price']) ? intval($ticket['price']) : 0;
                $qty = isset($ticket['qty']) ? intval($ticket['qty']) : 0;
                $description = isset($ticket['description']) ? sanitize_textarea_field($ticket['description']) : '';
                $sold = $this->count_sold_for_ticket($event_id, $id);
                $remaining = $qty > 0 ? max(0, $qty - $sold) : null;
                $tickets[] = [
                    'id' => $id,
                    'ticket_id' => $id,
                    'name' => $name,
                    'title' => $name,
                    'price' => $price,
                    'quantity' => $qty,
                    'remaining' => $remaining,
                    'description' => $description,
                ];
            }

            return $tickets;
        }

        public function get_order_tickets(int $order_id): array
        {
            if ($order_id <= 0) {
                return [];
            }
            $posts = get_posts([
                'post_type' => self::TICKET_POST_TYPE,
                'post_status' => ['publish', 'pending', 'private'],
                'posts_per_page' => -1,
                'meta_key' => '_ticket_order_id',
                'meta_value' => $order_id,
            ]);
            $tickets = [];
            foreach ($posts as $post) {
                $tickets[] = $this->map_ticket_post((int) $post->ID);
            }
            return $tickets;
        }

        private function map_ticket_post(int $ticket_id): array
        {
            $event_id = intval(get_post_meta($ticket_id, '_ticket_event_id', true));
            $seat = get_post_meta($ticket_id, '_ticket_seat', true);
            $attendee = get_post_meta($ticket_id, '_ticket_attendee', true);
            if (!is_array($attendee)) {
                $attendee = [
                    'name' => sanitize_text_field(get_post_meta($ticket_id, '_ticket_name', true)),
                    'email' => sanitize_email(get_post_meta($ticket_id, '_ticket_email', true)),
                ];
            }

            return [
                'id' => $ticket_id,
                'event_id' => $event_id,
                'name' => sanitize_text_field(get_post_meta($ticket_id, '_ticket_name', true)),
                'email' => sanitize_email(get_post_meta($ticket_id, '_ticket_email', true)),
                'seat' => is_string($seat) ? sanitize_text_field($seat) : '',
                'ticket_type' => sanitize_key((string) get_post_meta($ticket_id, '_ticket_type', true)),
                'price' => intval(get_post_meta($ticket_id, '_ticket_price', true)),
                'status' => sanitize_text_field(get_post_meta($ticket_id, '_ticket_status', true) ?: 'confirmed'),
                'token' => sanitize_text_field(get_post_meta($ticket_id, '_ticket_token', true)),
                'title' => sanitize_text_field(get_post_meta($ticket_id, '_ticket_title', true)),
                'attendee' => [
                    'name' => sanitize_text_field($attendee['name'] ?? ''),
                    'email' => sanitize_email($attendee['email'] ?? ''),
                ],
            ];
        }

        private function count_sold_for_ticket(int $event_id, string $ticket_code): int
        {
            if (!$event_id || !$ticket_code) {
                return 0;
            }
            $posts = get_posts([
                'post_type' => self::TICKET_POST_TYPE,
                'post_status' => ['publish', 'pending', 'private'],
                'posts_per_page' => -1,
                'fields' => 'ids',
                'meta_query' => [
                    ['key' => '_ticket_event_id', 'value' => $event_id],
                    ['key' => '_ticket_type', 'value' => $ticket_code],
                ],
            ]);
            return is_array($posts) ? count($posts) : 0;
        }

        /**
         * Handle POST submissions on front-end forms that may not use REST.
         * This method is a graceful adapter for templates that submit to admin-post.php
         */
        public function maybe_handle_postback(): void
        {
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dpro_ticket_action'])) {
                $action = sanitize_text_field($_POST['dpro_ticket_action']);
                if ($action === 'purchase') {
                    $this->handle_purchase_submission($_POST);
                }
            }
        }

        /**
         * REST: Register ticket (simplified)
         * Accepts: event_id, attendee{name,email}, seats[], order_id (optional)
         */
        public function rest_register_ticket(\WP_REST_Request $request)
        {
            $body = $request->get_json_params();
            $event_id = isset($body['event_id']) ? intval($body['event_id']) : 0;
            $attendee = $body['attendee'] ?? null;
            $seats = is_array($body['seats'] ?? null) ? $body['seats'] : [];
            $order_id = $body['order_id'] ?? null;

            if (!$event_id || !$attendee || empty($attendee['email'] ?? '')) {
                return new \WP_REST_Response(['success' => false, 'error' => 'invalid_request'], 400);
            }

            // Validate seats against seatmap
            if (!empty($seats)) {
                $seatmap = get_post_meta($event_id, '_dpro_seating_map', true);
                $seatmap_arr = $seatmap ? json_decode($seatmap, true) : null;
                if (!is_array($seatmap_arr)) {
                    return new \WP_REST_Response(['success' => false, 'error' => 'no_seating_map'], 400);
                }
                foreach ($seats as $s) {
                    if (!isset($seatmap_arr['seats'][$s])) {
                        return new \WP_REST_Response(['success' => false, 'error' => "seat_not_found:{$s}"], 400);
                    }
                    $status = $seatmap_arr['seats'][$s]['status'] ?? 'available';
                    if ($status !== 'available' && $status !== 'reserved') {
                        return new \WP_REST_Response(['success' => false, 'error' => "seat_unavailable:{$s}"], 409);
                    }
                }
            }

            // At this point create a ticket post type or store registration meta
            $ticket_post = [
                'post_title' => sanitize_text_field($attendee['name'] ?? $attendee['email']),
                'post_status' => 'publish',
                'post_type' => 'dpro_ticket',
            ];
            $ticket_id = wp_insert_post($ticket_post, true);
            if (is_wp_error($ticket_id)) {
                return new \WP_REST_Response(['success' => false, 'error' => 'ticket_create_failed'], 500);
            }

            // Store canonical metadata
            update_post_meta($ticket_id, '_ticket_order_id', $order_id ?? '');
            update_post_meta($ticket_id, '_ticket_email', sanitize_email($attendee['email'] ?? ''));
            update_post_meta($ticket_id, '_ticket_name', sanitize_text_field($attendee['name'] ?? ''));
            update_post_meta($ticket_id, '_ticket_status', 'confirmed');
            // generate token for ticket verification
            $token = wp_generate_uuid4();
            update_post_meta($ticket_id, '_ticket_token', $token);

            // Associate to event and store seat allocations
            update_post_meta($ticket_id, '_ticket_event_id', $event_id);
            $ticket_type = isset($body['ticket_type']) ? sanitize_key($body['ticket_type']) : '';
            if ($ticket_type) {
                update_post_meta($ticket_id, '_ticket_type', $ticket_type);
            }
            update_post_meta($ticket_id, '_ticket_title', get_the_title($event_id));
            update_post_meta($ticket_id, '_ticket_attendee', [
                'name' => sanitize_text_field($attendee['name'] ?? ''),
                'email' => sanitize_email($attendee['email'] ?? ''),
            ]);
            if (!empty($seats)) {
                update_post_meta($ticket_id, '_ticket_seats', wp_json_encode($seats));
                // mark seats as booked in the seatmap using Seatmap manager if available
                if (class_exists('\\DPRO\\Seatmap')) {
                    try {
                        $sm = Seatmap::instance();
                        $res = $sm->book_seats_atomic($event_id, $seats, $order_id, $ticket_id);
                        if (!$res['success']) {
                            // revert ticket and return error
                            wp_trash_post($ticket_id);
                            return new \WP_REST_Response(['success' => false, 'error' => $res['error']], 409);
                        }
                    } catch (\Throwable $t) {
                        // seat booking failed unexpectedly - cleanup and return error (do not swallow)
                        wp_trash_post($ticket_id);
                        return new \WP_REST_Response(['success' => false, 'error' => 'seat_booking_exception', 'message' => $t->getMessage()], 500);
                    }
                }
            }

            // Send notification email using existing class if present
            if (class_exists('\\DPRO\\Notifications') && method_exists('\\DPRO\\Notifications', 'send_ticket_email')) {
                \DPRO\Notifications::send_ticket_email($ticket_id);
            }

            return new \WP_REST_Response(['success' => true, 'ticket_id' => $ticket_id, 'token' => $token], 200);
        }

        /**
         * Front-end handler for non-REST forms
         */
        protected function handle_purchase_submission(array $data): void
        {
            $event_id = intval($data['event_id'] ?? 0);
            $name = sanitize_text_field($data['attendee_name'] ?? '');
            $email = sanitize_email($data['attendee_email'] ?? '');
            $seats = [];
            if (!empty($data['dpro_selected_seats'] ?? '')) {
                $decoded = json_decode(stripslashes($data['dpro_selected_seats']), true);
                if (is_array($decoded)) {
                    $seats = $decoded;
                }
            }

            // attempt to book via Seatmap if present
            if (!empty($seats) && class_exists('\\DPRO\\Seatmap')) {
                $sm = Seatmap::instance();
                $res = $sm->book_seats_atomic($event_id, $seats, null, null); // order_id unknown in this path
                if (!$res['success']) {
                    wp_die('Seat booking failed: ' . esc_html($res['error'])); // simple fail for non-AJAX flows
                }
            }

            // create ticket(s)
            $ticket_post = [
                'post_title' => $name ?: $email,
                'post_status' => 'publish',
                'post_type' => 'dpro_ticket',
            ];
            $ticket_id = wp_insert_post($ticket_post, true);
            if (is_wp_error($ticket_id)) {
                wp_die('Ticket creation failed');
            }

            update_post_meta($ticket_id, '_ticket_email', $email);
            update_post_meta($ticket_id, '_ticket_name', $name);
            update_post_meta($ticket_id, '_ticket_status', 'confirmed');
            update_post_meta($ticket_id, '_ticket_event_id', $event_id);
            if (!empty($seats)) {
                update_post_meta($ticket_id, '_ticket_seats', wp_json_encode($seats));
            }

            // redirect back to event or thanks page
            $redirect = wp_get_referer() ?: get_permalink($event_id) ?: home_url('/');
            wp_safe_redirect($redirect);
            exit;
        }
    }
}

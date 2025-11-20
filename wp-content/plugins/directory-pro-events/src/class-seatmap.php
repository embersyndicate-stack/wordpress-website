<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Seatmap manager - handles reading/writing the canonical seating map stored in
 * post meta key `_dpro_seating_map` (JSON). Implements reservation TTL and
 * atomic booking logic suited for typical WP hosts.
 */

if (!class_exists(__NAMESPACE__ . '\\Seatmap')) {

    class Seatmap
    {
        private static ?Seatmap $instance = null;

        /** Default reservation TTL (seconds) - 10 minutes */
        private int $reservation_ttl = 600;

        /** Maximum number of general-admission seats we expose without a seatmap */
        private int $general_admission_cap = 150;

        public static function instance(): Seatmap
        {
            if (self::$instance === null) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        private function __construct()
        {
            // periodic cleanup hook (runs on admin_init to avoid frontend perf hit)
            add_action('admin_init', [$this, 'cleanup_expired_reservations']);
        }

        /**
         * Get seating map array for event
         */
        public function get_map(int $event_id): ?array
        {
            $raw = get_post_meta($event_id, '_dpro_seating_map', true);
            if (empty($raw)) {
                return null;
            }
            $arr = json_decode($raw, true);
            return is_array($arr) ? $arr : null;
        }

        /**
         * Build a standardized payload describing the current seating state for
         * REST/ AJAX consumers. If a full seatmap exists it is returned, otherwise
         * we fall back to general admission capacity tracking.
         */
        public function build_rest_payload(int $event_id): array
        {
            $map = $this->get_map($event_id);
            if (is_array($map)) {
                return [
                    'success' => true,
                    'mode'    => 'seatmap',
                    'map'     => $map,
                ];
            }

            $capacity = $this->get_event_capacity($event_id);
            if ($capacity <= 0) {
                return [
                    'success' => false,
                    'error'   => 'no_map_or_quota',
                ];
            }

            if ($capacity > $this->general_admission_cap) {
                return [
                    'success' => false,
                    'error'   => 'quota_too_large',
                    'quota'   => $capacity,
                ];
            }

            $sold = $this->get_event_sold($event_id);

            return [
                'success'   => true,
                'mode'      => 'general',
                'map'       => null,
                'quota'     => $capacity,
                'sold'      => $sold,
                'remaining' => max(0, $capacity - $sold),
            ];
        }

        private function get_event_capacity(int $event_id): int
        {
            $keys = ['_dpro_ticket_quota', '_dpro_event_capacity', '_capacity', 'capacity'];
            foreach ($keys as $key) {
                $value = get_post_meta($event_id, $key, true);
                if ($value !== '' && $value !== null) {
                    return intval($value);
                }
            }

            return 0;
        }

        private function get_event_sold(int $event_id): int
        {
            $keys = ['_dpro_ticket_sold', '_tickets_sold', 'tickets_sold'];
            foreach ($keys as $key) {
                $value = get_post_meta($event_id, $key, true);
                if ($value !== '' && $value !== null) {
                    return intval($value);
                }
            }

            return 0;
        }

        /**
         * Persist seating map (array) to post meta (JSON)
         */
        public function save_map(int $event_id, array $map): bool
        {
            $json = wp_json_encode($map);
            if ($json === false) {
                return false;
            }
            return update_post_meta($event_id, '_dpro_seating_map', $json);
        }

        /**
         * Reserve seats for a short period (creates reservation entries on seats)
         * Returns reservation id and expires timestamp on success.
         */
        public function reserve_seats(int $event_id, array $seat_ids, ?array $holder = null): array
        {
            $map = $this->get_map($event_id);
            if (!$map) {
                return ['success' => false, 'error' => 'no_map'];
            }

            // verify availability
            foreach ($seat_ids as $seat) {
                if (!isset($map['seats'][$seat])) {
                    return ['success' => false, 'error' => "seat_not_found:{$seat}"];
                }
                $status = $map['seats'][$seat]['status'] ?? 'available';
                if ($status !== 'available') {
                    return ['success' => false, 'error' => "seat_unavailable:{$seat}"];
                }
            }

            $reservation_id = wp_generate_uuid4();
            $expires_at = time() + $this->reservation_ttl;

            foreach ($seat_ids as $seat) {
                $map['seats'][$seat]['status'] = 'reserved';
                $map['seats'][$seat]['reservation_id'] = $reservation_id;
                $map['seats'][$seat]['reservation_expires'] = $expires_at;
            }

            $ok = $this->save_map($event_id, $map);
            if (!$ok) {
                return ['success' => false, 'error' => 'persist_failed'];
            }

            // persist reservation index for quick lookup
            $reservations = get_option('dpro_seat_reservations', []);
            $reservations[$reservation_id] = [
                'event_id' => $event_id,
                'seats' => $seat_ids,
                'holder' => $holder,
                'expires_at' => $expires_at,
                'created_at' => time(),
            ];
            update_option('dpro_seat_reservations', $reservations);

            return ['success' => true, 'reservation_id' => $reservation_id, 'expires_at' => $expires_at];
        }

        /**
         * Book seats atomically - checks again and marks seats as booked.
         * Preference is given to matching reservation_id; expired reservations are ignored.
         */
        public function book_seats_atomic(int $event_id, array $seat_ids, $order_id = null, $ticket_id = null, ?string $reservation_id = null): array
        {
            $attempts = 5;
            $delay_us = 120000; // 120ms
            for ($i = 0; $i < $attempts; $i++) {
                $map = $this->get_map($event_id);
                if (!$map) {
                    return ['success' => false, 'error' => 'no_map'];
                }

                // validate seats
                foreach ($seat_ids as $s) {
                    if (!isset($map['seats'][$s])) {
                        return ['success' => false, 'error' => "seat_not_found:{$s}"];
                    }
                    $status = $map['seats'][$s]['status'] ?? 'available';
                    if ($status === 'booked') {
                        return ['success' => false, 'error' => "already_booked:{$s}"];
                    }
                    if ($status === 'reserved') {
                        $res_id = $map['seats'][$s]['reservation_id'] ?? null;
                        $expires = intval($map['seats'][$s]['reservation_expires'] ?? 0);
                        if ($reservation_id && $res_id === $reservation_id) {
                            // ok
                        } elseif ($expires && $expires < time()) {
                            // expired - treat as available
                        } else {
                            return ['success' => false, 'error' => "seat_reserved:{$s}"];
                        }
                    }
                }

                // mark booked
                foreach ($seat_ids as $s) {
                    $map['seats'][$s]['status'] = 'booked';
                    $map['seats'][$s]['booked_at'] = time();
                    if ($order_id) {
                        $map['seats'][$s]['order_id'] = $order_id;
                    }
                    if ($ticket_id) {
                        $map['seats'][$s]['ticket_id'] = $ticket_id;
                    }
                    // clear reservation meta
                    unset($map['seats'][$s]['reservation_id']);
                    unset($map['seats'][$s]['reservation_expires']);
                }

                $ok = $this->save_map($event_id, $map);
                if ($ok) {
                    // if we had a reservation entry, remove it from option store
                    if ($reservation_id) {
                        $this->remove_reservation_option($reservation_id);
                    }
                    return ['success' => true, 'booked' => $seat_ids];
                }
                // short delay before retry
                usleep($delay_us);
            }
            return ['success' => false, 'error' => 'booking_failed'];
        }

        public function release_reservation(string $reservation_id): bool
        {
            if (!$reservation_id) {
                return false;
            }
            $reservations = get_option('dpro_seat_reservations', []);
            if (empty($reservations[$reservation_id]) || !is_array($reservations[$reservation_id])) {
                return false;
            }
            $data = $reservations[$reservation_id];
            $event_id = intval($data['event_id'] ?? 0);
            $seats = isset($data['seats']) && is_array($data['seats']) ? $data['seats'] : [];
            if ($event_id && $seats) {
                $map = $this->get_map($event_id);
                if (is_array($map)) {
                    foreach ($seats as $seat) {
                        if (isset($map['seats'][$seat]) && ($map['seats'][$seat]['reservation_id'] ?? '') === $reservation_id) {
                            $map['seats'][$seat]['status'] = 'available';
                            unset($map['seats'][$seat]['reservation_id'], $map['seats'][$seat]['reservation_expires']);
                        }
                    }
                    $this->save_map($event_id, $map);
                }
            }
            unset($reservations[$reservation_id]);
            update_option('dpro_seat_reservations', $reservations);
            return true;
        }

        /**
         * Remove reservation option entry
         */
        private function remove_reservation_option(string $reservation_id): void
        {
            $res = get_option('dpro_seat_reservations', []);
            if (isset($res[$reservation_id])) {
                unset($res[$reservation_id]);
                update_option('dpro_seat_reservations', $res);
            }
        }

        /**
         * Cleanup expired reservations by scanning option and releasing seats.
         */
        public function cleanup_expired_reservations(): void
        {
            $reservations = get_option('dpro_seat_reservations', []);
            if (empty($reservations) || !is_array($reservations)) {
                return;
            }
            $changed = false;
            foreach ($reservations as $rid => $data) {
                if (intval($data['expires_at'] ?? 0) < time()) {
                    // release seats
                    $event_id = intval($data['event_id'] ?? 0);
                    $seats = (array)($data['seats'] ?? []);
                    if ($event_id && !empty($seats)) {
                        $map = $this->get_map($event_id);
                        if (is_array($map)) {
                            foreach ($seats as $s) {
                                if (isset($map['seats'][$s]) && ($map['seats'][$s]['reservation_id'] ?? '') === $rid) {
                                    $map['seats'][$s]['status'] = 'available';
                                    unset($map['seats'][$s]['reservation_id'], $map['seats'][$s]['reservation_expires']);
                                }
                            }
                            $this->save_map($event_id, $map);
                        }
                    }
                    unset($reservations[$rid]);
                    $changed = true;
                }
            }
            if ($changed) {
                update_option('dpro_seat_reservations', $reservations);
            }
        }
    }
}

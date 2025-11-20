<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Migration helpers - non-destructive migration routines for legacy meta keys
 * and data normalization. This file is intended to be included by your plugin's
 * activation flow. It will copy legacy meta keys to canonical `_dpro_seating_map`
 * if possible and will not delete any legacy meta.
 */

if (!class_exists(__NAMESPACE__ . '\\Migrations')) {

    class Migrations
    {
        public static function migrate_seat_meta(): void
        {
            // scan events for legacy seat-like meta keys and convert if needed
            $posts = get_posts([
                'post_type' => 'event',
                'numberposts' => -1,
                'post_status' => 'any',
                'fields' => 'ids'
            ]);

            if (empty($posts)) {
                return;
            }

            $legacy_keys = [
                'dpro_seating_map', 'dpro_seat_map', '_seating_map', '_seat_map'
            ];

            foreach ($posts as $pid) {
                $existing = get_post_meta($pid, '_dpro_seating_map', true);
                if (!empty($existing)) {
                    continue; // already has canonical map
                }
                foreach ($legacy_keys as $lk) {
                    $raw = get_post_meta($pid, $lk, true);
                    if (empty($raw)) {
                        continue;
                    }
                    // attempt to normalize: if it's JSON, decode; if serialized, attempt to unserialize
                    $map = null;
                    if (is_string($raw)) {
                        $try = json_decode($raw, true);
                        if (is_array($try)) {
                            $map = $try;
                        } else {
                            // try unserialize if serialized array
                            try {
                                $un = @unserialize($raw);
                                if (is_array($un)) {
                                    $map = $un;
                                }
                            } catch (\Throwable $t) {
                                $map = null;
                            }
                        }
                    } elseif (is_array($raw)) {
                        $map = $raw;
                    }
                    if (is_array($map)) {
                        update_post_meta($pid, '_dpro_seating_map', wp_json_encode($map));
                        // do not delete legacy key - keep for safety
                        break;
                    }
                }
            }
        }
    }
}

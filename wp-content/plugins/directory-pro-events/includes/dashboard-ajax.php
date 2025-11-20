<?php
namespace DPRO;
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_dpro_save_user_payments', function(){
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'],'dpro_save_user_payments')) {
        wp_send_json_error('Invalid nonce', 400);
    }
    $data = array(
        'stripe_key' => isset($_POST['stripe_key']) ? sanitize_text_field($_POST['stripe_key']) : '',
        'stripe_secret' => isset($_POST['stripe_secret']) ? sanitize_text_field($_POST['stripe_secret']) : '',
        'paypal_client_id' => isset($_POST['paypal_client_id']) ? sanitize_text_field($_POST['paypal_client_id']) : '',
        'paypal_secret' => isset($_POST['paypal_secret']) ? sanitize_text_field($_POST['paypal_secret']) : '',
        'sandbox' => isset($_POST['sandbox']) ? sanitize_text_field($_POST['sandbox']) : 'yes',
    );
    require_once plugin_dir_path(__FILE__) . '/class-user-payments.php';
    User_Payments::update_user_settings($data);
    wp_send_json_success('Settings saved.');
});

add_action('wp_ajax_dpro_test_payflow', function(){
    dashboard_verify_nonce();

    // Simulated test flow - returns a sanitized message
    $user_id = get_current_user_id();
    require_once plugin_dir_path(__FILE__) . '/class-user-payments.php';
    $set = \DPRO\User_Payments::get_user_settings($user_id);
    $mode = (isset($set['sandbox']) && $set['sandbox'] === 'no') ? 'live' : 'sandbox';
    $msg = sprintf('Test payflow simulated for user %d using %s mode. Stripe Key set: %s', $user_id, $mode, $set['stripe_key'] ? 'yes' : 'no');
    wp_send_json_success($msg);
});

add_action('wp_ajax_dpro_events_list_ajax', __NAMESPACE__ . '\\dashboard_events_list');
add_action('wp_ajax_dpro_event_get_front', __NAMESPACE__ . '\\dashboard_event_get');
add_action('wp_ajax_dpro_event_create_front', __NAMESPACE__ . '\\dashboard_event_save');
add_action('wp_ajax_dpro_event_save_tickets', __NAMESPACE__ . '\\dashboard_event_save_tickets');
add_action('wp_ajax_dpro_event_analytics', __NAMESPACE__ . '\\dashboard_event_analytics');
add_action('wp_ajax_dpro_event_delete', __NAMESPACE__ . '\\dashboard_event_delete');
add_action('wp_ajax_dpro_generate_qr_preview', __NAMESPACE__ . '\\dashboard_generate_qr_preview');

function dashboard_verify_nonce() {
    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!$nonce || !wp_verify_nonce($nonce, 'dpro_dashboard')) {
        wp_send_json_error(array('message' => __('Invalid request.', 'dpro-events')), 403);
    }
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => __('You must be logged in.', 'dpro-events')), 403);
    }
}


function dashboard_generate_qr_preview() {
    dashboard_verify_nonce();

    $value = isset($_POST['value']) ? sanitize_text_field(wp_unslash($_POST['value'])) : '';
    if ($value === '') {
        wp_send_json_error(array('message' => __('Missing QR value.', 'dpro-events')));
    }

    if (!class_exists('\\QRcode')) {
        $library = trailingslashit(DPRO_EVENTS_DIR) . 'src/lib/phpqrcode.php';
        if (file_exists($library)) {
            require_once $library;
        }
    }

    if (!class_exists('\\QRcode')) {
        wp_send_json_error(array('message' => __('QR generator is unavailable.', 'dpro-events')));
    }

    try {
        ob_start();
        \QRcode::png($value, null, QR_ECLEVEL_M, 5, 2);
        $png = ob_get_clean();
        if (!$png) {
            throw new \RuntimeException('empty_qr');
        }
        $image = 'data:image/png;base64,' . base64_encode($png);
    } catch (\Throwable $throwable) {
        wp_send_json_error(array('message' => __('Unable to generate QR code.', 'dpro-events')));
    }

    wp_send_json_success(array('image' => $image));
}

function dashboard_events_list() {
    dashboard_verify_nonce();

    $args = array(
        'post_type'      => 'dpro_event',
        'post_status'    => array('publish', 'draft', 'pending', 'future'),
        'posts_per_page' => 100,
        'orderby'        => 'date',
        'order'          => 'DESC',
    );

    if (!current_user_can('edit_others_posts')) {
        $args['author'] = get_current_user_id();
    }

    $events = array();
    $query  = new \WP_Query($args);
    foreach ($query->posts as $post) {
        $start_raw = get_post_meta($post->ID, '_start_datetime', true) ?: get_post_meta($post->ID, 'event_start', true);
        $start     = $start_raw ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($start_raw)) : '';
        $events[] = array(
            'id'     => $post->ID,
            'title'  => get_the_title($post),
            'start'  => $start,
            'status' => ucfirst($post->post_status),
        );
    }

    wp_send_json_success(array('events' => $events));
}

function dashboard_event_get() {
    dashboard_verify_nonce();
    $event_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    if (!$event_id) {
        wp_send_json_error(array('message' => __('Missing event ID.', 'dpro-events')));
    }
    $post = get_post($event_id);
    if (!$post || $post->post_type !== 'dpro_event') {
        wp_send_json_error(array('message' => __('Event not found.', 'dpro-events')));
    }
    if (!current_user_can('edit_post', $event_id) && (int) $post->post_author !== get_current_user_id()) {
        wp_send_json_error(array('message' => __('You are not allowed to edit this event.', 'dpro-events')), 403);
    }

    $start_iso = get_post_meta($event_id, '_start_datetime', true) ?: get_post_meta($event_id, 'event_start', true);
    $end_iso   = get_post_meta($event_id, '_end_datetime', true) ?: get_post_meta($event_id, 'event_end', true);
    $tickets   = get_post_meta($event_id, '_dpro_event_tickets', true);
    if (!is_array($tickets)) {
        $tickets = array();
    }
    $tickets = array_values(array_map(function ($ticket) {
        $price = isset($ticket['price']) ? intval($ticket['price']) : 0;
        $normalized_price = '';
        if ($price > 0) {
            $normalized_price = number_format($price / 100, 2, '.', '');
        }
        return array(
            'id' => isset($ticket['id']) ? sanitize_key($ticket['id']) : '',
            'name' => isset($ticket['name']) ? sanitize_text_field($ticket['name']) : '',
            'price' => $normalized_price,
            'qty' => isset($ticket['qty']) ? absint($ticket['qty']) : 0,
            'description' => isset($ticket['description']) ? sanitize_textarea_field($ticket['description']) : '',
        );
    }, $tickets));
    $featured_id  = get_post_thumbnail_id($event_id);
    $featured_url = $featured_id ? wp_get_attachment_image_url($featured_id, 'large') : '';
    $seatmap      = null;
    if (class_exists(__NAMESPACE__ . '\\Seatmap')) {
        $seatmap = Seatmap::instance()->get_map($event_id);
    }
    $template = get_post_meta($event_id, '_dpro_ticket_template', true);
    if (is_string($template)) {
        $decoded_template = json_decode($template, true);
        if (is_array($decoded_template)) {
            $template = $decoded_template;
        }
    }
    if (!is_array($template)) {
        $template = array();
    }
    $layout = get_post_meta($event_id, '_dpro_ticket_layout', true);
    if (is_string($layout)) {
        $decoded_layout = json_decode($layout, true);
        if (is_array($decoded_layout)) {
            $layout = $decoded_layout;
        }
    }
    if (!is_array($layout)) {
        $layout = array();
    }
    $template_media = absint(get_post_meta($event_id, '_dpro_ticket_template_media', true));
    $template = dpro_normalize_ticket_template($template, $template_media);
    $template_media = isset($template['media_id']) ? absint($template['media_id']) : $template_media;

    $event = array(
        'id'             => $event_id,
        'title'          => get_the_title($event_id),
        'description'    => $post->post_content,
        'start'          => $start_iso,
        'end'            => $end_iso,
        'start_formatted'=> $start_iso ? date('Y-m-d\TH:i', strtotime($start_iso)) : '',
        'end_formatted'  => $end_iso ? date('Y-m-d\TH:i', strtotime($end_iso)) : '',
        'venue'          => get_post_meta($event_id, '_dpro_event_venue', true),
        'capacity'       => get_post_meta($event_id, '_dpro_event_capacity', true),
        'tickets'        => array_values($tickets),
        'featured_id'    => $featured_id,
        'featured_url'   => $featured_url,
        'seatmap'        => $seatmap,
        'seatmap_enabled'=> !empty($seatmap),
        'ticket_template'=> $template,
        'ticket_layout'  => $layout,
        'ticket_template_media' => $template_media,
    );

    wp_send_json_success(array('event' => $event));
}

function dashboard_event_save() {
    dashboard_verify_nonce();

    $user_id = get_current_user_id();
    $event_id = isset($_POST['event_id']) ? absint($_POST['event_id']) : 0;
    $is_update = $event_id > 0;

    $title       = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
    $description = isset($_POST['description']) ? wp_kses_post(wp_unslash($_POST['description'])) : '';
    $start       = isset($_POST['start']) ? sanitize_text_field(wp_unslash($_POST['start'])) : '';
    $end         = isset($_POST['end']) ? sanitize_text_field(wp_unslash($_POST['end'])) : '';
    $venue       = isset($_POST['venue']) ? sanitize_text_field(wp_unslash($_POST['venue'])) : '';
    $capacity    = isset($_POST['capacity']) ? absint($_POST['capacity']) : 0;
    $featured    = isset($_POST['featured']) ? absint($_POST['featured']) : 0;
    $tickets_raw = isset($_POST['tickets']) ? json_decode(wp_unslash($_POST['tickets']), true) : array();
    $layout_raw   = isset($_POST['layout']) ? wp_unslash($_POST['layout']) : '';
    $template_raw = isset($_POST['template']) ? wp_unslash($_POST['template']) : '';
    $template_media = isset($_POST['template_media']) ? absint($_POST['template_media']) : 0;
    $seatmap_enabled_raw = isset($_POST['seatmap_enabled']) ? sanitize_text_field(wp_unslash($_POST['seatmap_enabled'])) : '';
    $seatmap_raw = isset($_POST['seatmap']) ? wp_unslash($_POST['seatmap']) : '';

    if (empty($title) || empty($description)) {
        wp_send_json_error(array('message' => __('Title and description are required.', 'dpro-events')));
    }

    $tickets = array();
    if (is_array($tickets_raw)) {
        foreach ($tickets_raw as $ticket) {
            if (empty($ticket['name'])) {
                continue;
            }
            $price_raw = isset($ticket['price']) ? floatval($ticket['price']) : 0;
            $price_cents = max(0, (int) round($price_raw * 100));
            $tickets[] = array(
                'name'  => sanitize_text_field($ticket['name']),
                'price' => $price_cents,
                'qty'   => isset($ticket['qty']) ? absint($ticket['qty']) : 0,
            );
        }
    }

    $postarr = array(
        'post_type'    => 'dpro_event',
        'post_title'   => $title,
        'post_content' => $description,
        'post_status'  => 'publish',
    );

    if ($is_update) {
        $post = get_post($event_id);
        if (!$post || $post->post_type !== 'dpro_event') {
            wp_send_json_error(array('message' => __('Event not found.', 'dpro-events')));
        }
        if (!current_user_can('edit_post', $event_id) && (int) $post->post_author !== $user_id) {
            wp_send_json_error(array('message' => __('You are not allowed to edit this event.', 'dpro-events')), 403);
        }
        $postarr['ID'] = $event_id;
        $result = wp_update_post($postarr, true);
    } else {
        $postarr['post_author'] = $user_id;
        $result = wp_insert_post($postarr, true);
        if (!is_wp_error($result)) {
            $event_id = $result;
        }
    }

    if (is_wp_error($result) || !$event_id) {
        wp_send_json_error(array('message' => __('Unable to save event.', 'dpro-events')));
    }

    if (class_exists('\DPRO\\Events')) {
        \DPRO\Events::sync_event_dates($event_id, $start, $end);
    } else {
        update_post_meta($event_id, '_start_datetime', $start);
        update_post_meta($event_id, '_end_datetime', $end);
    }
    update_post_meta($event_id, '_dpro_event_venue', $venue);
    update_post_meta($event_id, '_dpro_event_capacity', $capacity);
    update_post_meta($event_id, '_dpro_event_tickets', $tickets);

    if ($featured) {
        set_post_thumbnail($event_id, $featured);
    } else {
        delete_post_thumbnail($event_id);
    }

    $seatmap_enabled_flag = in_array(strtolower($seatmap_enabled_raw), array('1', 'true', 'yes', 'on'), true);
    $seatmap_payload = null;
    if ($seatmap_enabled_flag && !empty($seatmap_raw)) {
        $decoded_map = json_decode($seatmap_raw, true);
        if (is_array($decoded_map)) {
            $seatmap_payload = sanitize_seatmap_payload($decoded_map);
        }
    }

    if ($seatmap_payload && class_exists(__NAMESPACE__ . '\\Seatmap')) {
        Seatmap::instance()->save_map($event_id, $seatmap_payload);
        update_post_meta($event_id, '_dpro_seatmap_enabled', '1');
    } else {
        delete_post_meta($event_id, '_dpro_seating_map');
        update_post_meta($event_id, '_dpro_seatmap_enabled', '0');
    }

    $message = $is_update ? __('Event updated.', 'dpro-events') : __('Event created.', 'dpro-events');
    wp_send_json_success(array('message' => $message, 'event_id' => $event_id));
}

function dashboard_event_save_tickets() {
    dashboard_verify_nonce();
    $event_id = isset($_POST['event_id']) ? absint($_POST['event_id']) : 0;
    if (!$event_id) {
        wp_send_json_error(array('message' => __('Missing event ID.', 'dpro-events')));
    }
    if (!current_user_can('edit_post', $event_id) && get_post_field('post_author', $event_id) != get_current_user_id()) {
        wp_send_json_error(array('message' => __('You are not allowed to edit this event.', 'dpro-events')), 403);
    }
    $layout_raw = isset($_POST['layout']) ? wp_unslash($_POST['layout']) : '';
    $template_raw = isset($_POST['template']) ? wp_unslash($_POST['template']) : '';
    $template_media = isset($_POST['template_media']) ? absint($_POST['template_media']) : 0;
    if ($template_media) {
        $attachment = get_post($template_media);
        if (!$attachment || $attachment->post_type !== 'attachment') {
            $template_media = 0;
        } elseif (!current_user_can('edit_post', $template_media) && (int) $attachment->post_author !== get_current_user_id()) {
            $template_media = 0;
        }
    }

    $tickets_raw = isset($_POST['tickets']) ? json_decode(wp_unslash($_POST['tickets']), true) : array();
    $tickets = array();
    $used_ids = array();
    if (is_array($tickets_raw)) {
        foreach ($tickets_raw as $index => $ticket) {
            if (empty($ticket['name'])) {
                continue;
            }
            $name = sanitize_text_field($ticket['name']);
            $slug = sanitize_title($name);
            $provided_id = isset($ticket['id']) ? sanitize_key($ticket['id']) : '';
            $id = $provided_id ?: ($slug ?: 'ticket-' . ($index + 1));
            if (isset($used_ids[$id])) {
                $id = $id . '-' . ($index + 1);
            }
            $used_ids[$id] = true;
            $price = isset($ticket['price']) ? floatval($ticket['price']) : 0.0;
            $tickets[] = array(
                'id'    => $id,
                'name'  => $name,
                'price' => max(0, (int) round($price * 100)),
                'qty'   => isset($ticket['qty']) ? absint($ticket['qty']) : 0,
                'description' => isset($ticket['description']) ? sanitize_textarea_field($ticket['description']) : '',
            );
        }
    }
    update_post_meta($event_id, '_dpro_event_tickets', $tickets);

    if (!empty($layout_raw)) {
        $layout_data = json_decode($layout_raw, true);
        if (is_array($layout_data)) {
            $layout_data = array_values(array_filter(array_map('sanitize_ticket_layout_item', $layout_data)));
            update_post_meta($event_id, '_dpro_ticket_layout', $layout_data);
        }
    } else {
        delete_post_meta($event_id, '_dpro_ticket_layout');
    }

    $template_data = array();
    if (!empty($template_raw)) {
        $decoded_template = json_decode($template_raw, true);
        if (is_array($decoded_template)) {
            $template_data = sanitize_ticket_template_payload($decoded_template);
        }
    }
    if ($template_media) {
        $template_data['media_id'] = $template_media;
    }
    if (!empty($template_data)) {
        $template_data = dpro_normalize_ticket_template($template_data, $template_media);
        update_post_meta($event_id, '_dpro_ticket_template', $template_data);
    } else {
        delete_post_meta($event_id, '_dpro_ticket_template');
    }

    if ($template_media) {
        update_post_meta($event_id, '_dpro_ticket_template_media', $template_media);
    } else {
        delete_post_meta($event_id, '_dpro_ticket_template_media');
    }

    wp_send_json_success(array('message' => __('Tickets updated.', 'dpro-events')));
}

function sanitize_seatmap_payload(array $payload): array {
    $clean = array(
        'version'    => isset($payload['version']) ? sanitize_text_field($payload['version']) : '2.0',
        'stage'      => array(),
        'background' => array(),
        'seats'      => array(),
    );

    if (!empty($payload['stage']) && is_array($payload['stage'])) {
        $stage = $payload['stage'];
        $clean['stage'] = array(
            'width'  => isset($stage['width']) ? max(200, min(2000, intval($stage['width']))) : 900,
            'height' => isset($stage['height']) ? max(200, min(2000, intval($stage['height']))) : 600,
        );
    }

    if (!empty($payload['background']) && is_array($payload['background'])) {
        $bg = $payload['background'];
        $clean['background'] = array(
            'type' => isset($bg['type']) ? sanitize_text_field($bg['type']) : 'none',
            'url'  => isset($bg['url']) ? esc_url_raw($bg['url']) : '',
            'id'   => isset($bg['id']) ? absint($bg['id']) : 0,
            'name' => isset($bg['name']) ? sanitize_text_field($bg['name']) : '',
        );
    }

    if (!empty($payload['seats']) && is_array($payload['seats'])) {
        foreach ($payload['seats'] as $seat_id => $seat_data) {
            $normalized_id = is_int($seat_id) ? (isset($seat_data['id']) ? sanitize_key($seat_data['id']) : 'seat' . $seat_id) : sanitize_key((string) $seat_id);
            if (!$normalized_id) {
                continue;
            }
            $clean['seats'][$normalized_id] = array(
                'id'     => $normalized_id,
                'label'  => isset($seat_data['label']) ? sanitize_text_field($seat_data['label']) : $normalized_id,
                'status' => isset($seat_data['status']) ? sanitize_key($seat_data['status']) : 'available',
                'x'      => isset($seat_data['x']) ? floatval($seat_data['x']) : 0,
                'y'      => isset($seat_data['y']) ? floatval($seat_data['y']) : 0,
            );
        }
    }

    return $clean;
}

function sanitize_ticket_layout_item($item): array {
    if (!is_array($item)) {
        return array();
    }
    return array(
        'field' => isset($item['field']) ? sanitize_key($item['field']) : '',
        'label' => isset($item['label']) ? sanitize_text_field($item['label']) : '',
        'x'     => isset($item['x']) ? floatval($item['x']) : 0,
        'y'     => isset($item['y']) ? floatval($item['y']) : 0,
        'width' => isset($item['width']) ? max(20, min(1600, intval($item['width']))) : 120,
        'height'=> isset($item['height']) ? max(20, min(800, intval($item['height']))) : 40,
    );
}

function sanitize_ticket_template_payload(array $payload): array {
    $clean = array();
    foreach ($payload as $key => $value) {
        switch ($key) {
            case 'media_id':
                $clean['media_id'] = absint($value);
                break;
            case 'url':
                $clean['url'] = esc_url_raw($value);
                break;
            case 'type':
                $clean['type'] = sanitize_key(is_string($value) ? $value : '');
                break;
            case 'width':
                $clean['width'] = max(200, min(2000, intval($value)));
                break;
            case 'height':
                $clean['height'] = max(200, min(1500, intval($value)));
                break;
            case 'name':
                $clean['name'] = sanitize_text_field($value);
                break;
            default:
                if (is_string($value) || is_numeric($value)) {
                    $clean[sanitize_key((string) $key)] = sanitize_text_field((string) $value);
                }
                break;
        }
    }
    $media_id = isset($clean['media_id']) ? absint($clean['media_id']) : 0;
    $url = isset($clean['url']) ? $clean['url'] : '';
    $type_hint = isset($clean['type']) ? (string) $clean['type'] : '';
    $clean['type'] = dpro_infer_ticket_template_type($url, $media_id, $type_hint);
    if (isset($clean['name'])) {
        $clean['name'] = sanitize_text_field($clean['name']);
    }
    if (isset($clean['width'])) {
        $clean['width'] = max(200, min(2000, intval($clean['width'])));
    }
    if (isset($clean['height'])) {
        $clean['height'] = max(200, min(1500, intval($clean['height'])));
    }
    return $clean;
}

function dpro_infer_ticket_template_type(string $url = '', int $media_id = 0, string $hint = ''): string {
    $candidates = array($hint);
    if ($media_id) {
        $mime = get_post_mime_type($media_id);
        if ($mime) {
            $candidates[] = $mime;
        }
    }
    if ($url) {
        $candidates[] = $url;
    }
    foreach ($candidates as $candidate) {
        if (!is_string($candidate) || $candidate === '') {
            continue;
        }
        if (stripos($candidate, 'pdf') !== false) {
            return 'pdf';
        }
    }
    return ($url || $media_id) ? 'image' : 'none';
}

function dpro_normalize_ticket_template(array $template, int $media_id = 0): array {
    $media_id = $media_id ? absint($media_id) : absint($template['media_id'] ?? 0);
    $template['media_id'] = $media_id;
    $url = isset($template['url']) ? esc_url_raw($template['url']) : '';
    if ($media_id) {
        $attachment = get_post($media_id);
        if ($attachment && $attachment->post_type === 'attachment') {
            if (!$url) {
                $url = wp_get_attachment_url($media_id);
                if ($url) {
                    $template['url'] = $url;
                }
            } else {
                $template['url'] = $url;
            }
            if (empty($template['name'])) {
                $template['name'] = sanitize_text_field(get_the_title($attachment));
            } else {
                $template['name'] = sanitize_text_field((string) $template['name']);
            }
            if (empty($template['name']) && $url) {
                $template['name'] = sanitize_text_field(wp_basename(parse_url($url, PHP_URL_PATH)));
            }
            $template['type'] = dpro_infer_ticket_template_type($url, $media_id, isset($template['type']) ? (string) $template['type'] : '');
            $meta = wp_get_attachment_metadata($media_id);
            if (is_array($meta)) {
                if (empty($template['width']) && !empty($meta['width'])) {
                    $template['width'] = max(200, min(2000, intval($meta['width'])));
                }
                if (empty($template['height']) && !empty($meta['height'])) {
                    $template['height'] = max(200, min(1500, intval($meta['height'])));
                }
            }
        } else {
            $template['media_id'] = 0;
            if (!$url) {
                $template['type'] = 'none';
            } else {
                $template['type'] = dpro_infer_ticket_template_type($url, 0, isset($template['type']) ? (string) $template['type'] : '');
                if (empty($template['name'])) {
                    $template['name'] = sanitize_text_field(wp_basename(parse_url($url, PHP_URL_PATH)));
                }
            }
        }
    } else {
        $template['type'] = dpro_infer_ticket_template_type($url, 0, isset($template['type']) ? (string) $template['type'] : '');
        if (empty($template['name']) && $url) {
            $template['name'] = sanitize_text_field(wp_basename(parse_url($url, PHP_URL_PATH)));
        }
    }
    if (!$url) {
        $template['url'] = '';
    }
    if (!isset($template['type']) || $template['type'] === '') {
        $template['type'] = $url ? 'image' : 'none';
    }
    return $template;
}

function dashboard_event_analytics() {
    dashboard_verify_nonce();
    $event_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    if (!$event_id) {
        wp_send_json_error(array('message' => __('Missing event ID.', 'dpro-events')));
    }
    if (!current_user_can('edit_post', $event_id) && get_post_field('post_author', $event_id) != get_current_user_id()) {
        wp_send_json_error(array('message' => __('You are not allowed to view this event.', 'dpro-events')), 403);
    }

    $capacity = absint(get_post_meta($event_id, '_dpro_event_capacity', true));
    if (!$capacity) {
        $tickets = get_post_meta($event_id, '_dpro_event_tickets', true);
        if (is_array($tickets)) {
            foreach ($tickets as $ticket) {
                $capacity += absint($ticket['qty'] ?? 0);
            }
        }
    }
    $sold = absint(get_post_meta($event_id, '_dpro_ticket_sold', true));
    $remaining = max($capacity - $sold, 0);

    wp_send_json_success(array(
        'labels' => array(__('Sold', 'dpro-events'), __('Remaining', 'dpro-events')),
        'values' => array($sold, $remaining),
    ));
}

function dashboard_event_delete() {
    dashboard_verify_nonce();

    $event_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    if (!$event_id) {
        wp_send_json_error(array('message' => __('Invalid event.', 'dpro-events')), 400);
    }

    $post = get_post($event_id);
    if (!$post || $post->post_type !== 'dpro_event') {
        wp_send_json_error(array('message' => __('Event not found.', 'dpro-events')), 404);
    }

    if (!current_user_can('delete_post', $event_id) && (int) $post->post_author !== get_current_user_id()) {
        wp_send_json_error(array('message' => __('You are not allowed to delete this event.', 'dpro-events')), 403);
    }

    $trashed = wp_trash_post($event_id);
    if (!$trashed) {
        wp_send_json_error(array('message' => __('Unable to delete event.', 'dpro-events')), 500);
    }

    wp_send_json_success(array('message' => __('Event moved to trash.', 'dpro-events')));
}

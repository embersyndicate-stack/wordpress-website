<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('\\DPRO_Simple_PDF')) {
    require_once trailingslashit(DPRO_EVENTS_DIR) . 'src/lib/simple-pdf.php';
}

class Ticket_Renderer
{
    private static ?Ticket_Renderer $instance = null;

    /**
     * Temporary files created during rendering that should be cleaned afterwards.
     *
     * @var array<int, string>
     */
    private array $tempFiles = [];

    public static function instance(): Ticket_Renderer
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
    }

    /**
     * Build a rendering context for the given order id.
     */
    public function get_order_context(int $order_id): ?array
    {
        $order = get_post($order_id);
        if (!$order || $order->post_type !== 'dpro_ticket_order') {
            return null;
        }

        $event_id = intval(get_post_meta($order_id, '_event_id', true));
        $event = $event_id ? get_post($event_id) : null;
        $tickets = class_exists(__NAMESPACE__ . '\\Tickets') ? Tickets::instance()->get_order_tickets($order_id) : [];
        $buyer = [
            'name' => sanitize_text_field((string) get_post_meta($order_id, '_buyer_name', true)),
            'email' => sanitize_email((string) get_post_meta($order_id, '_buyer_email', true)),
        ];

        $template = $this->load_event_template($event_id);
        $layout = $this->load_event_layout($event_id, $template['width'], $template['height']);

        return [
            'order_id' => $order_id,
            'order' => $order,
            'event_id' => $event_id,
            'event' => $event,
            'tickets' => $tickets,
            'buyer' => $buyer,
            'template' => $template,
            'layout' => $layout,
        ];
    }

    /**
     * Render the tickets as a PDF string.
     */
    public function render_pdf(array $context): ?string
    {
        $tickets = $context['tickets'] ?? [];
        if (empty($tickets)) {
            return null;
        }

        $template = $this->normalize_template_array($context['template'] ?? []);
        $layout = $this->normalize_layout_array($context['layout'] ?? [], $template['width'], $template['height']);
        if (empty($layout)) {
            $layout = $this->get_default_layout();
        }

        $this->tempFiles = [];
        $backgroundPath = $this->resolve_background_path($template);

        $order_id = intval($context['order_id'] ?? 0);
        $buyer = $context['buyer'] ?? ['name' => '', 'email' => ''];
        $event = $context['event'] ?? null;
        $event_id = $context['event_id'] ?? ($event instanceof \WP_Post ? $event->ID : 0);
        if (!$event instanceof \WP_Post && $event_id) {
            $event = get_post($event_id);
        }

        $event_title_raw = $event instanceof \WP_Post ? get_the_title($event) : ($context['event_title'] ?? __('Your tickets', 'dpro-events'));
        $event_title = wp_strip_all_tags($event_title_raw);
        $event_start = $event instanceof \WP_Post ? get_post_meta($event->ID, '_start_datetime', true) : ($context['event_start'] ?? '');
        $event_end = $event instanceof \WP_Post ? get_post_meta($event->ID, '_end_datetime', true) : ($context['event_end'] ?? '');
        $venue = '';
        if ($event instanceof \WP_Post) {
            $venue = get_post_meta($event->ID, '_dpro_event_venue', true);
            if (!$venue) {
                $venue = get_post_meta($event->ID, 'event_venue', true);
            }
        }
        if (!$venue && !empty($context['event']['venue'])) {
            $venue = $context['event']['venue'];
        }
        $venue = wp_strip_all_tags((string) $venue);
        $company = wp_strip_all_tags(get_bloginfo('name'));

        $stageWidth = max(480, intval($template['width']));
        $stageHeight = max(260, intval($template['height']));
        $contentWidth = 180.0; // mm
        $scale = $contentWidth / $stageWidth;
        $contentHeight = $stageHeight * $scale;
        $pageWidth = 210.0; // A5 landscape width in mm
        $pageHeight = 148.0;
        $marginX = max(10.0, ($pageWidth - $contentWidth) / 2.0);
        $marginY = max(8.0, ($pageHeight - $contentHeight) / 2.0);

        $pdf = new \DPRO_Simple_PDF('L', 'A5');
        $date_display = $this->format_event_date($event_start, $event_end);

        foreach ($tickets as $index => $ticket) {
            $pdf->addPage();

            // Base card
            $pdf->setFillColor(244, 248, 255);
            $pdf->drawRect($marginX - 4, $marginY - 6, $contentWidth + 8, $contentHeight + 12, true, true, [32, 70, 132]);
            $pdf->setFillColor(255, 255, 255);
            $pdf->drawRect($marginX, $marginY, $contentWidth, $contentHeight, true, true, [184, 206, 237]);

            // Template background
            if ($backgroundPath && file_exists($backgroundPath)) {
                $pdf->drawImage($backgroundPath, $marginX, $marginY, $contentWidth, $contentHeight);
            }

            // Header overlay (ensures key event details always visible)
            $pdf->setFillColor(255, 255, 255);
            $pdf->drawRect($marginX + 4, $marginY + 4, $contentWidth - 8, 24, true, true, [255, 255, 255]);
            $pdf->setFont('Helvetica', 13, 'bold');
            $pdf->setTextColor(14, 35, 61);
            $pdf->drawText($marginX + 6, $marginY + 12, $event_title);
            if ($company) {
                $pdf->setFont('Helvetica', 9, '');
                $pdf->setTextColor(70, 89, 120);
                $pdf->drawText($marginX + 6, $marginY + 19, sprintf(__('Presented by %s', 'dpro-events'), $company));
            }

            $ticket_name = sanitize_text_field($ticket['name'] ?? ($ticket['attendee']['name'] ?? __('Guest', 'dpro-events')));
            $ticket_type = sanitize_text_field($ticket['title'] ?? ($ticket['ticket_type'] ?? ''));
            $seat = sanitize_text_field($ticket['seat'] ?? '');
            $token = sanitize_text_field($ticket['token'] ?? '');

            foreach ($layout as $placeholder) {
                $field = $placeholder['field'];
                $label = $placeholder['label'];
                $widthMm = max(12.0, $placeholder['width'] * $scale);
                $heightMm = max(12.0, $placeholder['height'] * $scale);
                $leftMm = $marginX + ($placeholder['x'] * $stageWidth * $scale);
                $topMm = $marginY + ($placeholder['y'] * $stageHeight * $scale);

                if ($field === 'qr') {
                    if (!$token) {
                        continue;
                    }
                    $qrPath = $this->build_qr_code($token, intval($event_id), intval($ticket['id'] ?? 0));
                    if ($qrPath) {
                        $size = min($widthMm, $heightMm);
                        $offsetX = $leftMm + max(0, ($widthMm - $size) / 2.0);
                        $offsetY = $topMm + max(0, ($heightMm - $size) / 2.0);
                        $pdf->drawImage($qrPath, $offsetX, $offsetY, $size, $size);
                        $this->cleanup_temp($qrPath);
                    }
                    continue;
                }

                $value = '';
                switch ($field) {
                    case 'event_name':
                        $value = $event_title;
                        break;
                    case 'event_date':
                        $value = $date_display;
                        break;
                    case 'attendee_name':
                        $value = $ticket_name;
                        break;
                    case 'seat_number':
                        $value = $seat ?: __('General admission', 'dpro-events');
                        break;
                    case 'ticket_type':
                        $value = $ticket_type ?: __('Admission', 'dpro-events');
                        break;
                    default:
                        $value = $ticket[$field] ?? $ticket['meta'][$field] ?? '';
                        if (is_array($value)) {
                            $value = implode(', ', array_map('sanitize_text_field', $value));
                        }
                        $value = (string) $value;
                        break;
                }
                $value = trim(wp_strip_all_tags($value));
                if ($value === '') {
                    continue;
                }

                // Optional label
                if ($label) {
                    $pdf->setFont('Helvetica', min(11, max(7, $heightMm * 0.26)), 'bold');
                    $pdf->setTextColor(54, 74, 104);
                    $pdf->drawText($leftMm + 1.5, $topMm + 6.0, wp_strip_all_tags($label));
                }

                $fontSize = min(24.0, max(9.0, $heightMm * 0.5));
                $pdf->setFont('Helvetica', $fontSize, '');
                $pdf->setTextColor(10, 24, 42);
                $textY = $topMm + ($label ? 11.0 : 6.5) + ($fontSize * 0.6);
                $wrapped = $this->wrap_text($value, $widthMm - 3.0, $fontSize);
                $pdf->drawParagraph($leftMm + 1.5, $textY, $widthMm - 3.0, implode("\n", $wrapped), max(5.5, $fontSize * 0.62));
            }

            // Footer meta with order and download information
            $pdf->setFont('Helvetica', 9, '');
            $pdf->setTextColor(70, 89, 120);
            if (!empty($buyer['name'])) {
                $pdf->drawText($marginX + 2.0, $marginY + $contentHeight - 6.0, sprintf(__('Issued to %s', 'dpro-events'), sanitize_text_field($buyer['name'])));
            }
            if ($order_id) {
                $pdf->drawText($marginX + $contentWidth - 55.0, $marginY + $contentHeight - 6.0, sprintf(__('Order #%d', 'dpro-events'), $order_id));
            }
        }

        $document = $pdf->output('S', 'tickets.pdf');
        $this->cleanup_render_temp();

        return is_string($document) && $document !== '' ? $document : null;
    }

    /**
     * Stream the PDF to the browser.
     */
    public function stream_pdf(array $context): bool
    {
        $document = $this->render_pdf($context);
        if ($document === null) {
            return false;
        }

        $order_id = intval($context['order_id'] ?? 0);
        nocache_headers();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="tickets-order-' . ($order_id ?: 'download') . '.pdf"');
        header('Content-Length: ' . strlen($document));
        echo $document;
        return true;
    }

    private function load_event_template(int $event_id): array
    {
        if ($event_id <= 0) {
            return $this->get_default_template();
        }
        $template = get_post_meta($event_id, '_dpro_ticket_template', true);
        $template_media = absint(get_post_meta($event_id, '_dpro_ticket_template_media', true));
        if (is_array($template)) {
            if (!isset($template['media_id']) && $template_media) {
                $template['media_id'] = $template_media;
            }
            return $this->normalize_template_array($template);
        }
        return $this->get_default_template();
    }

    private function load_event_layout(int $event_id, int $stageWidth, int $stageHeight): array
    {
        if ($event_id <= 0) {
            return $this->get_default_layout();
        }
        $layout = get_post_meta($event_id, '_dpro_ticket_layout', true);
        if (!is_array($layout) || empty($layout)) {
            return $this->get_default_layout();
        }
        return $this->normalize_layout_array($layout, $stageWidth, $stageHeight);
    }

    private function normalize_template_array($template): array
    {
        $template = is_array($template) ? $template : [];
        $defaults = $this->get_default_template();
        $template['width'] = max(480, intval($template['width'] ?? $defaults['width']));
        $template['height'] = max(260, intval($template['height'] ?? $defaults['height']));
        $template['type'] = $template['type'] ?? ($template['url'] && stripos((string) $template['url'], '.pdf') !== false ? 'pdf' : 'image');
        $template['media_id'] = isset($template['media_id']) ? absint($template['media_id']) : 0;
        if (empty($template['url']) && !empty($template['media_id'])) {
            $template['url'] = wp_get_attachment_url($template['media_id']);
        }
        if (empty($template['name'])) {
            if (!empty($template['media_id'])) {
                $template['name'] = get_the_title($template['media_id']);
            } elseif (!empty($template['url'])) {
                $template['name'] = sanitize_text_field(wp_basename(parse_url($template['url'], PHP_URL_PATH)));
            } else {
                $template['name'] = $defaults['name'];
            }
        }
        if (empty($template['url'])) {
            $template['url'] = $defaults['url'];
            $template['type'] = $defaults['type'];
        }
        return $template;
    }

    private function normalize_layout_array($layout, int $stageWidth, int $stageHeight): array
    {
        if (!is_array($layout)) {
            return [];
        }
        $stageWidth = max(1, $stageWidth);
        $stageHeight = max(1, $stageHeight);
        $normalized = [];
        foreach ($layout as $item) {
            if (!is_array($item)) {
                continue;
            }
            $field = isset($item['field']) ? sanitize_key((string) $item['field']) : 'custom';
            $label = isset($item['label']) ? wp_strip_all_tags((string) $item['label']) : '';
            $width = isset($item['width']) ? intval($item['width']) : 0;
            $height = isset($item['height']) ? intval($item['height']) : 0;
            $x = isset($item['x']) ? floatval($item['x']) : 0.0;
            $y = isset($item['y']) ? floatval($item['y']) : 0.0;
            if ($x > 1.5) {
                $x = $x / $stageWidth;
            }
            if ($y > 1.5) {
                $y = $y / $stageHeight;
            }
            $normalized[] = [
                'field' => $field,
                'label' => $label,
                'x' => $this->clamp_ratio($x),
                'y' => $this->clamp_ratio($y),
                'width' => max(80, $width ?: 220),
                'height' => max(60, $height ?: 80),
            ];
        }
        return $normalized;
    }

    private function get_default_template(): array
    {
        $url = plugins_url('assets/img/default-ticket-template.svg', dirname(__DIR__) . '/directory-pro-events.php');
        $path = trailingslashit(DPRO_EVENTS_DIR) . 'assets/img/default-ticket-template.svg';
        return [
            'width' => 1100,
            'height' => 520,
            'type' => 'image',
            'url' => $url,
            'path' => $path,
            'name' => __('Aurora Pass template', 'dpro-events'),
            'media_id' => 0,
        ];
    }

    private function get_default_layout(): array
    {
        return [
            [
                'field' => 'event_name',
                'label' => __('Event', 'dpro-events'),
                'x' => 0.08,
                'y' => 0.12,
                'width' => 520,
                'height' => 90,
            ],
            [
                'field' => 'event_date',
                'label' => __('Date & time', 'dpro-events'),
                'x' => 0.08,
                'y' => 0.32,
                'width' => 360,
                'height' => 70,
            ],
            [
                'field' => 'attendee_name',
                'label' => __('Attendee', 'dpro-events'),
                'x' => 0.08,
                'y' => 0.52,
                'width' => 420,
                'height' => 90,
            ],
            [
                'field' => 'seat_number',
                'label' => __('Seat', 'dpro-events'),
                'x' => 0.08,
                'y' => 0.72,
                'width' => 240,
                'height' => 70,
            ],
            [
                'field' => 'qr',
                'label' => __('Scan for entry', 'dpro-events'),
                'x' => 0.68,
                'y' => 0.24,
                'width' => 220,
                'height' => 220,
            ],
        ];
    }

    private function clamp_ratio(float $value): float
    {
        if ($value < 0.0) {
            return 0.0;
        }
        if ($value > 0.98) {
            return 0.98;
        }
        return $value;
    }

    private function wrap_text(string $text, float $widthMm, float $fontSize): array
    {
        $text = trim($text);
        if ($text === '') {
            return [''];
        }
        $approxChars = max(8, (int) floor(($widthMm * 1.9) / max(6.0, $fontSize * 0.55)));
        $wrapped = wordwrap($text, $approxChars, "\n", true);
        return preg_split('/\n/', $wrapped) ?: [$text];
    }

    private function resolve_background_path(array $template): ?string
    {
        if (!empty($template['path']) && file_exists($template['path'])) {
            return $template['path'];
        }
        if (!empty($template['media_id'])) {
            $path = get_attached_file($template['media_id']);
            if ($path && file_exists($path)) {
                return $this->maybe_convert_pdf($path, $template['type'] ?? 'image');
            }
        }
        if (!empty($template['url'])) {
            $local = $this->convert_url_to_path($template['url']);
            if ($local && file_exists($local)) {
                return $this->maybe_convert_pdf($local, $template['type'] ?? 'image');
            }
            $downloaded = $this->download_remote_asset($template['url']);
            if ($downloaded) {
                return $this->maybe_convert_pdf($downloaded, $template['type'] ?? 'image');
            }
        }
        return null;
    }

    private function maybe_convert_pdf(string $path, string $type): ?string
    {
        if (strtolower($type) !== 'pdf') {
            return $path;
        }
        if (!class_exists('\\Imagick')) {
            return null;
        }
        try {
            $imagick = new \Imagick();
            $imagick->setResolution(220, 220);
            $imagick->readImage($path . '[0]');
            $imagick->setImageFormat('png');
            $blob = $imagick->getImageBlob();
            $imagick->clear();
            $imagick->destroy();
            if ($blob) {
                $temp = $this->create_temp_file('dpro-ticket-template-', '.png');
                if ($temp && file_put_contents($temp, $blob) !== false) {
                    return $temp;
                }
            }
        } catch (\Throwable $throwable) {
            // ignore - fallback handled by caller
        }
        return null;
    }

    private function convert_url_to_path(string $url): ?string
    {
        $site = site_url();
        if ($site && strpos($url, $site) === 0) {
            $relative = ltrim(substr($url, strlen($site)), '/');
            $candidate = trailingslashit(ABSPATH) . $relative;
            if (file_exists($candidate)) {
                return $candidate;
            }
        }
        $contentUrl = content_url();
        if ($contentUrl && strpos($url, $contentUrl) === 0) {
            $relative = ltrim(substr($url, strlen($contentUrl)), '/');
            $candidate = trailingslashit(WP_CONTENT_DIR) . $relative;
            if (file_exists($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    private function download_remote_asset(string $url): ?string
    {
        if (!function_exists('download_url')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $temp = download_url($url);
        if (is_wp_error($temp)) {
            return null;
        }
        $this->remember_temp($temp);
        return $temp;
    }

    private function create_temp_file(string $prefix, string $suffix = ''): ?string
    {
        if (!function_exists('wp_tempnam')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $temp = wp_tempnam($prefix);
        if (!$temp) {
            return null;
        }
        if ($suffix) {
            $new = $temp . $suffix;
            if (@rename($temp, $new)) {
                $temp = $new;
            }
        }
        $this->remember_temp($temp);
        return $temp;
    }

    private function remember_temp(string $path): void
    {
        $this->tempFiles[] = $path;
    }

    private function cleanup_render_temp(): void
    {
        foreach ($this->tempFiles as $path) {
            if ($path && file_exists($path)) {
                @unlink($path);
            }
        }
        $this->tempFiles = [];
    }

    private function format_event_date(?string $start, ?string $end): string
    {
        if (empty($start)) {
            return '';
        }
        $start_ts = strtotime($start);
        $end_ts = $end ? strtotime($end) : null;
        if (!$start_ts) {
            return '';
        }
        $format = get_option('date_format') . ' ' . get_option('time_format');
        $start_text = date_i18n($format, $start_ts);
        if ($end_ts && date('Ymd', $start_ts) === date('Ymd', $end_ts)) {
            $end_text = date_i18n(get_option('time_format'), $end_ts);
            return sprintf(__('%1$s – %2$s', 'dpro-events'), $start_text, $end_text);
        }
        if ($end_ts) {
            $end_text = date_i18n($format, $end_ts);
            return sprintf(__('%1$s to %2$s', 'dpro-events'), $start_text, $end_text);
        }
        return $start_text;
    }

    private function build_qr_code(string $token, int $event_id, int $ticket_id): ?string
    {
        if (empty($token)) {
            return null;
        }
        if (!class_exists('\\QRcode')) {
            $path = trailingslashit(DPRO_EVENTS_DIR) . 'src/lib/phpqrcode.php';
            if (file_exists($path)) {
                require_once $path;
            }
        }
        if (!class_exists('\\QRcode')) {
            return null;
        }
        $uploads = wp_upload_dir();
        if (empty($uploads['basedir'])) {
            return null;
        }
        $dir = trailingslashit($uploads['basedir']) . 'dpro-tickets';
        if (!wp_mkdir_p($dir)) {
            return null;
        }
        $filename = $dir . '/qr-' . md5($token . '|' . $event_id . '|' . $ticket_id) . '-' . wp_generate_password(8, false) . '.png';
        ob_start();
        \QRcode::png($token, null, QR_ECLEVEL_M, 6, 2);
        $png = ob_get_clean();
        if (!$png) {
            return null;
        }
        if (file_put_contents($filename, $png) === false) {
            return null;
        }
        return $filename;
    }

    private function cleanup_temp(string $path): void
    {
        if (file_exists($path) && strpos($path, 'dpro-tickets') !== false) {
            @unlink($path);
        }
    }
}

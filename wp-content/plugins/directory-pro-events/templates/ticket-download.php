<?php
if (!defined('ABSPATH')) {
    exit;
}
$receipt = isset($receipt) && is_array($receipt) ? $receipt : array();
$tickets = $receipt['tickets'] ?? array();
$event   = $receipt['event'] ?? null;
$order_id = $receipt['order_id'] ?? 0;
$buyer  = $receipt['buyer'] ?? array('name' => '', 'email' => '');
$event_title = ($event instanceof WP_Post) ? get_the_title($event) : '';
$event_date_raw = ($event instanceof WP_Post) ? get_post_meta($event->ID, '_start_datetime', true) : '';
$event_date = $event_date_raw ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($event_date_raw)) : '';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr(get_bloginfo('language')); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <title><?php esc_html_e('Tickets', 'dpro-events'); ?></title>
    <style>
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;margin:40px;background:#f8fafc;color:#0f172a;}
        h1{font-size:24px;margin-bottom:12px;}
        .ticket{border:2px dashed rgba(15,23,42,0.18);padding:20px;margin-bottom:18px;border-radius:14px;background:#ffffff;}
        .ticket h2{margin:0 0 6px;font-size:18px;}
        .ticket p{margin:4px 0;color:#334155;}
        .ticket strong{color:#0f172a;}
        .event-summary{margin-bottom:24px;padding:18px;border-radius:16px;background:#e0f2fe;color:#0f172a;}
    </style>
</head>
<body>
    <div class="event-summary">
        <h1><?php echo esc_html($event_title ?: __('Your tickets', 'dpro-events')); ?></h1>
        <?php if ($event_date) : ?><p><strong><?php esc_html_e('Date:', 'dpro-events'); ?></strong> <?php echo esc_html($event_date); ?></p><?php endif; ?>
        <?php if (!empty($buyer['name'])) : ?><p><strong><?php esc_html_e('Guest:', 'dpro-events'); ?></strong> <?php echo esc_html($buyer['name']); ?></p><?php endif; ?>
        <?php if ($order_id) : ?><p><strong><?php esc_html_e('Order ID:', 'dpro-events'); ?></strong> <?php echo esc_html($order_id); ?></p><?php endif; ?>
    </div>
    <?php foreach ($tickets as $index => $ticket) :
        $ticket_name = $ticket['name'] ?? __('Guest', 'dpro-events');
        $ticket_type = $ticket['title'] ?? '';
        $seat = $ticket['seat'] ?? '';
        $token = $ticket['token'] ?? '';
        ?>
        <section class="ticket">
            <h2><?php echo esc_html(sprintf(__('Ticket %d', 'dpro-events'), $index + 1)); ?></h2>
            <p><strong><?php esc_html_e('Name:', 'dpro-events'); ?></strong> <?php echo esc_html($ticket_name); ?></p>
            <?php if ($ticket_type) : ?><p><strong><?php esc_html_e('Type:', 'dpro-events'); ?></strong> <?php echo esc_html($ticket_type); ?></p><?php endif; ?>
            <?php if ($seat) : ?><p><strong><?php esc_html_e('Seat:', 'dpro-events'); ?></strong> <?php echo esc_html($seat); ?></p><?php endif; ?>
            <?php if ($token) : ?><p><strong><?php esc_html_e('Ticket code:', 'dpro-events'); ?></strong> <?php echo esc_html($token); ?></p><?php endif; ?>
        </section>
    <?php endforeach; ?>
</body>
</html>

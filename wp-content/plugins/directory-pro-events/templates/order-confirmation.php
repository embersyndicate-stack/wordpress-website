<?php
if (!defined('ABSPATH')) {
    exit;
}

$context = isset($context) && is_array($context) ? $context : array();
$receipt = isset($receipt) && is_array($receipt) ? $receipt : (isset($context['receipt']) && is_array($context['receipt']) ? $context['receipt'] : array());
$status  = isset($context['status']) ? $context['status'] : (isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : 'success');
$message = $context['message'] ?? ($receipt['message'] ?? '');
$error   = $context['error'] ?? '';
$order   = $context['order'] ?? null;
$event   = $context['event'] ?? null;
$download_url = $context['download_url'] ?? ($receipt['download'] ?? '');
$tickets = $context['tickets'] ?? ($receipt['tickets'] ?? array());
$buyer   = $context['buyer'] ?? array('name' => '', 'email' => '');
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php esc_html_e('Order confirmation', 'dpro-events'); ?></title>
    <?php wp_head(); ?>
    <style>
        :root{color-scheme:light;}body.dpro-order-confirmation{margin:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:linear-gradient(135deg,#e0f2fe 0%,#f8fafc 100%);color:#0f172a;}
        .dpro-order-shell{max-width:720px;margin:40px auto;padding:32px;border-radius:28px;background:#ffffffee;box-shadow:0 38px 120px -60px rgba(15,23,42,0.35);backdrop-filter:blur(12px);}
        .dpro-order-shell h1{margin-top:0;font-size:2rem;letter-spacing:-0.02em;}
        .dpro-order-shell p{line-height:1.6;color:#334155;}
        .dpro-order-banner{padding:18px 20px;border-radius:16px;margin-bottom:24px;font-weight:600;}
        .dpro-order-banner.success{background:rgba(34,197,94,0.12);color:#166534;}
        .dpro-order-banner.error{background:rgba(248,113,113,0.14);color:#b91c1c;}
        .dpro-order-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin:32px 0;}
        .dpro-order-card{padding:18px;border-radius:18px;background:#f8fafc;border:1px solid rgba(15,23,42,0.08);box-shadow:0 26px 80px -64px rgba(15,23,42,0.4);}
        .dpro-order-card h2{margin:0 0 8px;font-size:1.05rem;color:#0f172a;}
        .dpro-ticket-list{margin:0;padding-left:18px;display:flex;flex-direction:column;gap:10px;color:#1e293b;}
        .dpro-ticket-list li{list-style:disc;}
        .dpro-ticket-meta{display:block;font-size:0.85rem;color:#475569;}
        .dpro-order-actions{margin-top:32px;display:flex;gap:12px;flex-wrap:wrap;}
        .dpro-order-actions a.button{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:999px;font-weight:600;text-decoration:none;box-shadow:0 16px 32px -22px rgba(37,99,235,0.4);transition:transform .15s ease,box-shadow .15s ease;}
        .dpro-order-actions a.button-primary{background:#2563eb;color:#fff;}
        .dpro-order-actions a.button-secondary{background:#0f172a;color:#fff;}
        .dpro-order-actions a.button:hover{transform:translateY(-2px);box-shadow:0 20px 40px -26px rgba(37,99,235,0.45);}
        @media (max-width:640px){.dpro-order-shell{margin:24px;padding:24px;} .dpro-order-details{grid-template-columns:1fr;}}
    </style>
</head>
<body <?php body_class('dpro-order-confirmation'); ?>>
<div class="dpro-order-shell">
    <h1><?php esc_html_e('Thank you for your purchase', 'dpro-events'); ?></h1>
    <?php if ($message) : ?>
        <div class="dpro-order-banner success"><?php echo esc_html($message); ?></div>
    <?php elseif ($error) : ?>
        <div class="dpro-order-banner error"><?php echo esc_html($error); ?></div>
    <?php endif; ?>

    <div class="dpro-order-details">
        <div class="dpro-order-card">
            <h2><?php esc_html_e('Order summary', 'dpro-events'); ?></h2>
            <?php if ($order) : ?>
                <p><?php esc_html_e('Order ID:', 'dpro-events'); ?> <?php echo esc_html($order->ID); ?></p>
            <?php endif; ?>
            <?php if (!empty($buyer['name'])) : ?>
                <p><?php echo esc_html($buyer['name']); ?><br><?php echo esc_html($buyer['email'] ?? ''); ?></p>
            <?php endif; ?>
        </div>
        <?php if ($event instanceof WP_Post) : ?>
            <div class="dpro-order-card">
                <h2><?php esc_html_e('Event details', 'dpro-events'); ?></h2>
                <p><?php echo esc_html(get_the_title($event)); ?></p>
                <?php $event_start = get_post_meta($event->ID, '_start_datetime', true); ?>
                <?php if ($event_start) : ?>
                    <p><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($event_start))); ?></p>
                <?php endif; ?>
                <?php $venue = get_post_meta($event->ID, '_dpro_event_venue', true); ?>
                <?php if ($venue) : ?>
                    <p><?php echo esc_html($venue); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($tickets)) : ?>
        <div class="dpro-order-card">
            <h2><?php esc_html_e('Tickets', 'dpro-events'); ?></h2>
            <ul class="dpro-ticket-list">
                <?php foreach ($tickets as $ticket) :
                    $ticket_name = isset($ticket['name']) ? $ticket['name'] : __('Guest', 'dpro-events');
                    $ticket_type = isset($ticket['title']) ? $ticket['title'] : '';
                    $seat = isset($ticket['seat']) ? $ticket['seat'] : '';
                    ?>
                    <li>
                        <span class="dpro-ticket-meta dpro-ticket-label"><?php echo esc_html($ticket_name); ?></span>
                        <?php if ($ticket_type) : ?><span class="dpro-ticket-meta"><?php echo esc_html($ticket_type); ?></span><?php endif; ?>
                        <?php if ($seat) : ?><span class="dpro-ticket-meta"><?php echo esc_html(sprintf(__('Seat %s', 'dpro-events'), $seat)); ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="dpro-order-actions">
        <?php if ($download_url) : ?>
            <a class="dpro-button dpro-button--primary" href="<?php echo esc_url($download_url); ?>"><?php esc_html_e('Download tickets', 'dpro-events'); ?></a>
        <?php endif; ?>
        <a class="dpro-button dpro-button--ghost" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Back to home', 'dpro-events'); ?></a>
    </div>
</div>
<?php wp_footer(); ?>
</body>
</html>

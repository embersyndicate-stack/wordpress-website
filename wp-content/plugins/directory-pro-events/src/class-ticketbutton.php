<?php
declare(strict_types=1);

namespace DPRO;

if (!defined('ABSPATH')) exit;

/**
 * Centralized Ticket Button + Modal UI
 * - Probes seatmap endpoint (optional)
 * - Falls back to canonical reserve/checkout flow
 * - Supports create-order / create-payment-session / reserve endpoints if present server-side
 */
class TicketButton {
    private static bool $printed = false;

    public static function render(int $event_id): void {
        // Resolve capacity from canonical meta keys (support legacy)
        $capacity = self::get_event_capacity($event_id);
        $sold = self::get_confirmed_tickets_count($event_id);
        $is_sold = ($capacity > 0 && $sold >= $capacity);

        $button_id = 'dpro-ticket-button-' . esc_attr((string)$event_id);
        $label = $is_sold ? __('Sold Out','directory-pro-events') : __('Tickets','directory-pro-events');
        $disabled = $is_sold ? 'disabled aria-disabled="true"' : '';

        echo '<div class="dpro-ticket-button-wrapper" data-event-id="' . esc_attr((string)$event_id) . '">';
        printf('<button id="%1$s" class="dpro-ticket-button" %2$s data-event-id="%3$d">%4$s</button>',
            esc_attr($button_id),
            $disabled,
            $event_id,
            esc_html($label)
        );

        $config = [
            'event_id' => $event_id,
            'rest' => [
                'seatmap' => esc_url_raw(rest_url("dpro-events/v1/seatmap/{$event_id}")),
                'reserve' => esc_url_raw(rest_url("dpro-events/v1/reserve/{$event_id}")),
                'create_order' => esc_url_raw(rest_url("dpro-events/v1/create-order/{$event_id}")),
                'create_payment_session' => esc_url_raw(rest_url("dpro-events/v1/create-payment-session/{$event_id}")),
                'purchase' => esc_url_raw(rest_url("dpro-events/v1/purchase/{$event_id}")),
            ],
            'nonce' => wp_create_nonce('wp_rest'),
            'is_sold_out' => $is_sold
        ];

        printf('<script type="application/json" class="dpro-ticket-config" data-event-id="%1$d">%2$s</script>',
            $event_id,
            wp_json_encode($config)
        );

        echo '</div>';

        if (!self::$printed) {
            self::print_assets();
            self::$printed = true;
        }
    }

    private static function get_event_capacity(int $event_id): int {
        $keys = ['_capacity','_event_capacity','event_capacity','capacity'];
        foreach ($keys as $k) {
            $v = get_post_meta($event_id, $k, true);
            if ($v !== '') {
                return (int)$v;
            }
        }
        return 0;
    }

    private static function get_confirmed_tickets_count(int $event_id): int {
        global $wpdb;
        // Best-effort detection of ticket storage. Use meta keys commonly used.
        // Prefer _event_id meta and _ticket_status = confirmed
        $ticket_post_type = 'dpro_ticket';
        $meta_event_key = '_event_id';
        $meta_status_key = '_ticket_status';

        $sql = $wpdb->prepare(
            "SELECT COUNT(p.ID) FROM {$wpdb->posts} p
             JOIN {$wpdb->postmeta} pm_event ON pm_event.post_id = p.ID AND pm_event.meta_key = %s AND pm_event.meta_value = %d
             JOIN {$wpdb->postmeta} pm_status ON pm_status.post_id = p.ID AND pm_status.meta_key = %s AND pm_status.meta_value = %s
             WHERE p.post_type = %s AND p.post_status IN ('publish','private')",
            $meta_event_key, $event_id, $meta_status_key, 'confirmed', $ticket_post_type
        );
        $count = (int) $wpdb->get_var($sql);
        return $count;
    }

    private static function print_assets(): void {
        // Inline, scoped JS and CSS. Intentionally defensive and compatible.
        ?>
        <script type="text/javascript">
        (function(){
          function selectJSON(element, selector){
            if(!element) return null;
            var el = element.querySelector(selector);
            if(!el) return null;
            try { return JSON.parse(el.textContent); } catch(e) { return null; }
          }

          function createModal(){
            if(document.getElementById('dpro-ticket-modal')) return document.getElementById('dpro-ticket-modal');
            var modal = document.createElement('div');
            modal.id = 'dpro-ticket-modal';
            modal.className = 'dpro-modal';
            modal.innerHTML = '<div class="dpro-modal-inner" role="dialog" aria-modal="true"><button class="dpro-modal-close" aria-label="Close">×</button><div class="dpro-modal-body"></div></div>';
            document.body.appendChild(modal);
            modal.querySelector('.dpro-modal-close').addEventListener('click', function(){ modal.remove(); });
            modal.addEventListener('click', function(e){ if(e.target === modal) modal.remove(); });
            return modal;
          }

          function setModalContent(html){
            var m = createModal();
            var body = m.querySelector('.dpro-modal-body');
            if(body) body.innerHTML = html;
          }

          async function fetchJSON(url, nonce){
            var opts = { credentials: 'same-origin', headers: {'X-WP-Nonce': nonce} };
            var res = await fetch(url, opts);
            if(!res.ok) throw new Error('Non-OK: '+res.status);
            var data = await res.json();
            return data;
          }

          async function postJSON(url, payload, nonce){
            var res = await fetch(url, {
              method: 'POST',
              credentials: 'same-origin',
              headers: {'Content-Type':'application/json','X-WP-Nonce':nonce},
              body: JSON.stringify(payload)
            });
            var data = await res.json();
            return { ok: res.ok, status: res.status, data: data };
          }

          function buttonHandler(wrapper){
            var cfg = selectJSON(wrapper, '.dpro-ticket-config');
            if(!cfg) return;
            var btn = wrapper.querySelector('.dpro-ticket-button');
            if(!btn) return;
            btn.addEventListener('click', async function(e){
              e.preventDefault();
              if(cfg.is_sold_out) return;
              setModalContent('<div class="dpro-loading">'+(typeof DPRO_I18N !== 'undefined' ? DPRO_I18N.loading||'Loading…' : 'Loading…')+'</div>');
              // Try seatmap first
              try {
                var seatmap = await fetchJSON(cfg.rest.seatmap, cfg.nonce);
                if(seatmap && Array.isArray(seatmap.seats) && seatmap.seats.length){
                  renderSeatSelection(seatmap, cfg);
                  return;
                }
              } catch(err){
                // ignore and fallback
              }
              // Fallback to canonical checkout/reserve flow
              renderFallbackCheckout(cfg);
            });
          }

          function renderSeatSelection(seatmap, cfg){
            var html = '<h3>' + (seatmap.title || 'Select a seat') + '</h3><div class="dpro-seatmap-grid">';
            seatmap.seats.forEach(function(s){
              var disabled = s.available ? '' : 'disabled';
              html += '<button class="dpro-seat" data-seat-id="'+(s.id||s.label||'')+'" '+disabled+'>'+ (s.label || s.id || '') +'</button>';
            });
            html += '</div><div class="dpro-seat-actions"><button id="dpro-seat-next">Continue</button></div>';
            setModalContent(html);
            document.querySelectorAll('.dpro-seat').forEach(function(b){ b.addEventListener('click', function(ev){ document.querySelectorAll('.dpro-seat.active').forEach(function(x){ x.classList.remove('active'); }); b.classList.add('active'); }); });
            document.getElementById('dpro-seat-next').addEventListener('click', async function(){
              var active = document.querySelector('.dpro-seat.active');
              if(!active){ alert('Please select a seat.'); return; }
              var seatId = active.getAttribute('data-seat-id');
              // Try reserve, then create_order, then create_payment_session as fallbacks
              var payload = { seat_id: seatId };
              var tries = ['reserve','create_order','create_payment_session','purchase'];
              for(var i=0;i<tries.length;i++){
                var key = tries[i];
                var url = cfg.rest[key];
                if(!url) continue;
                try{
                  var resp = await postJSON(url, payload, cfg.nonce);
                  if(resp.ok && resp.data && (resp.data.success || resp.data.status === 'success')){
                    setModalContent('<div class="dpro-success">'+(resp.data.message||'Purchase successful. Check email for tickets.')+'</div>');
                    setTimeout(function(){ location.reload(); }, 900);
                    return;
                  } else if(resp.data && resp.data.redirect){
                    // server asked us to redirect (e.g., to WooCommerce)
                    window.location.href = resp.data.redirect;
                    return;
                  } else {
                    // show message then continue to next
                    setModalContent('<div class="dpro-error">'+(resp.data.message||resp.data.data?.message||'An error occurred')+'</div>');
                    return;
                  }
                } catch(err){
                  // try next
                }
              }
              setModalContent('<div class="dpro-error">An error occurred while reserving the seat.</div>');
            });
          }

          function renderFallbackCheckout(cfg){
            var html = '<h3>Purchase Ticket</h3><form id="dpro-fallback-checkout">' +
              '<label>Quantity <input name="quantity" type="number" min="1" value="1" required></label>' +
              '<label>Name <input name="name" type="text" required></label>' +
              '<label>Email <input name="email" type="email" required></label>' +
              '<div><button type="submit">Purchase</button></div></form><div id="dpro-checkout-feedback"></div>';
            setModalContent(html);
            document.getElementById('dpro-fallback-checkout').addEventListener('submit', async function(ev){
              ev.preventDefault();
              var f = ev.target;
              var payload = { quantity: (f.quantity.value||1), name: f.name.value, email: f.email.value };
              var tries = ['reserve','create_order','create_payment_session','purchase'];
              for(var i=0;i<tries.length;i++){
                var key = tries[i];
                var url = cfg.rest[key];
                if(!url) continue;
                try{
                  var resp = await postJSON(url, payload, cfg.nonce);
                  if(resp.ok && resp.data && (resp.data.success || resp.data.status === 'success')){
                    setModalContent('<div class="dpro-success">'+(resp.data.message||'Purchase successful.')+'</div>');
                    setTimeout(function(){ location.reload(); }, 900);
                    return;
                  } else if(resp.data && resp.data.redirect){
                    window.location.href = resp.data.redirect;
                    return;
                  } else {
                    var msg = resp.data?.message || resp.data?.data?.message || 'An error occurred';
                    document.getElementById('dpro-checkout-feedback').textContent = msg;
                    return;
                  }
                } catch(err){ /* try next */ }
              }
              document.getElementById('dpro-checkout-feedback').textContent = 'Network or server error.';
            });
          }

          // Attach handlers to all wrappers
          document.addEventListener('DOMContentLoaded', function(){
            var wrappers = document.querySelectorAll('.dpro-ticket-button-wrapper');
            wrappers.forEach(function(w){ buttonHandler(w); });
          });

        })();
        </script>
        <style>
        .dpro-modal{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;z-index:99999}
        .dpro-modal-inner{position:relative;background:#fff;border-radius:10px;padding:18px;max-width:760px;width:92%;max-height:86vh;overflow:auto;box-shadow:0 10px 40px rgba(0,0,0,.25)}
        .dpro-modal-close{position:absolute;right:14px;top:10px;background:none;border:0;font-size:20px;cursor:pointer}
        .dpro-seatmap-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(64px,1fr));gap:8px;margin:12px 0}
        .dpro-seat{padding:8px;border-radius:6px;border:1px solid #ddd;background:#fafafa;cursor:pointer}
        .dpro-seat[disabled]{opacity:.45;cursor:not-allowed}
        .dpro-seat.active{outline:2px solid #0073aa}
        </style>
        <?php
    }
}

# Update log

## Patch generated 2025-11-02 20:29:03 UTC

- Replaced main plugin bootstrap `directory-pro-events.php` to:
  - enqueue frontend assets (front.css, FullCalendar),
  - register `dpro_ticket_order` CPT,
  - add AJAX handler `dpro_ajax_purchase_ticket` (nonce-checked),
  - localize script `DPRO_EVENTS_AJAX` for AJAX URL and nonce.
- Added `PLUGIN_DOCUMENTATION.md` and this `UPDATE_LOG.md`.
- Backed up original main file to `directory-pro-events/directory-pro-events.php.orig`.

- 2025-11-02 20:36:17 UTC — Patched: replaced single-event template, injected front.js & front.css, added WooCommerce integration class, replaced class-shortcodes with comprehensive implementation, generated DEVELOPER_GUIDE.md.
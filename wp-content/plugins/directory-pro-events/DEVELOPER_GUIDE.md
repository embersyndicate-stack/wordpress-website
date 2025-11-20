# Directory Pro Events — Developer Guide

_Generated on 2025-11-03 21:11 UTC by static analysis of the plugin zip._

## Overview

This document describes the plugin structure, available public interfaces (shortcodes, REST routes, hooks),
assets, templates, and guidance for developers who will extend or maintain the plugin.

## What I analyzed

- Total files scanned: 107
- PHP files: 47, JS files: 14, CSS files: 10
- Template files found: 20

## File structure (top-level folders found)
- `directory-pro-events/`

## Key classes discovered
- `Admin`
- `AllDaySplitter`
- `Analytics`
- `AutoScroller`
- `BaseComponent`
- `BgEvent`
- `CPT`
- `Calendar`
- `CalendarContent`
- `CalendarDataManager`
- `CalendarImpl`
- `CalendarNowManager`
- `CalendarRoot`
- `Checkout`
- `CmdFormatter`
- `ContentContainer`
- `ContentInjector`
- `CustomRenderingStore`
- `DPRO_Compat_Shim`
- `DPRO_WooCommerce`
- `Dashboard`
- `DateClicking`
- `DateComponent`
- `DateEnv`
- `DateProfileGenerator`
- `DateSelecting`
- `DayCellContainer`
- `DayGridSegHierarchy`
- `DayHeader`
- `DaySeriesModel`
- `DayTable`
- `DayTableModel`
- `DayTableSlicer`
- `DayTableView`
- `DayTimeCols`
- `DayTimeColsSlicer`
- `DayTimeColsView`
- `DelayedRunner`
- `ElementDragging`
- `ElementMirror`
- `ElementScrollController`
- `ElementScrollGeomCache`
- `Emitter`
- `EventClicking`
- `EventContainer`
- `EventDragging`
- `EventHovering`
- `EventImpl`
- `EventResizing`
- `EventSourceImpl`
- `Events`
- `ExternalAPI`
- `ExternalDraggable`
- `ExternalElementDragging`
- `FakeComponent`
- `FeaturefulElementDragging`
- `FrameFiller`
- `FuncFormatter`
- `GregorianCalendarSystem`
- `HitDragging`
- `InferredElementDragging`
- `Integration`
- `Interaction`
- `JsonRequestError`
- `ListView`
- `ListViewEventRow`
- `ListViewHeaderRow`
- `Migrations`
- `MoreLinkContainer`
- `MorePopover`
- `MultiMonthView`
- `NamedTimeZoneImpl`
- `NativeFormatter`
- `Notifications`
- `NowTimer`
- `OffsetTracker`
- `PointerDragging`
- `Popover`
- `PositionCache`
- `PureComponent`
- `QRbitstream`
- `QRcode`
- `QRencode`
- `QRimage`
- `QRinput`
- `QRinputItem`
- `QRmask`
- `QRrawcode`
- `QRrs`
- `QRrsItem`
- `QRrsblock`
- `QRspec`
- `QRsplit`
- `QRtools`
- `QRvect`
- `REST`
- `RESTRegistrationTest`
- `RESTTest`
- `Recurrence`
- `RecurrenceTest`
- `RefMap`
- `ScrollController`
- `ScrollGeomCache`
- `ScrollResponder`
- `Scroller`
- `Seatmap`
- `SegHierarchy`
- `Shortcodes`
- `SimpleScrollGrid`
- `SingleMonth`
- `Slicer`
- `Splitter`
- `StandardEvent`
- `StandardTheme`
- `Store`
- `Table`
- `TableBlockEvent`
- `TableCell`
- `TableCellMoreLink`
- `TableDateCell`
- `TableDateProfileGenerator`
- `TableDowCell`
- `TableListItemEvent`
- `TableRow`
- `TableRows`
- `TableView`
- `TaskRunner`
- `Templates`
- `Theme`
- `ThirdPartyDraggable`
- `TicketButton`
- `Tickets`
- `TimeBodyAxis`
- `TimeCol`
- `TimeColEvent`
- `TimeColMoreLink`
- `TimeCols`
- `TimeColsContent`
- `TimeColsSlats`
- `TimeColsSlatsBody`
- `TimeColsSlatsCoords`
- `TimeColsView`
- `Toolbar`
- `ToolbarSection`
- `UnselectAuto`
- `User_Payments`
- `ViewContainer`
- `ViewHarness`
- `ViewImpl`
- `Webhooks`
- `WindowScrollController`
- `WindowScrollGeomCache`
- `qrstr`

## Shortcodes detected
- `[ dpro_dashboard ]` (registered via `add_shortcode`)
- `[ dpro_event ]` (registered via `add_shortcode`)
- `[ dpro_event_single ]` (registered via `add_shortcode`)
- `[ dpro_events ]` (registered via `add_shortcode`)
- `[ dpro_events_calendar ]` (registered via `add_shortcode`)
- `[ dpro_events_list ]` (registered via `add_shortcode`)

## Custom post types detected
- `dpro_event`
- `dpro_ticket_order`

## REST API routes detected (register_rest_route calls)
- Namespace/Route base: `dpro-events/v1`  — route: `/analytics/event/(?P<id>\d+)`
- Namespace/Route base: `dpro-events/v1`  — route: `/create-order/(?P<id>\d+)`
- Namespace/Route base: `dpro-events/v1`  — route: `/create-payment-session/(?P<id>\d+)`
- Namespace/Route base: `dpro-events/v1`  — route: `/events/(?P<id>\d+)/checkin`
- Namespace/Route base: `dpro-events/v1`  — route: `/events/(?P<id>\d+)/register`
- Namespace/Route base: `dpro-events/v1`  — route: `/external/events`
- Namespace/Route base: `dpro-events/v1`  — route: `/ical/user/(?P<id>\d+)`
- Namespace/Route base: `dpro-events/v1`  — route: `/purchase/(?P<id>\d+)`
- Namespace/Route base: `dpro-events/v1`  — route: `/reserve/(?P<id>\d+)`
- Namespace/Route base: `dpro-events/v1`  — route: `/seatmap/(?P<id>\d+)`
- Namespace/Route base: `dpro-events/v1`  — route: `/tickets/(?P<id>\d+)`
- Namespace/Route base: `dpro/v1`  — route: `/register`

## WordPress hooks (actions & filters) detected

### Actions
- `add_meta_boxes`
- `admin_init`
- `admin_menu`
- `admin_notices`
- `admin_post_dpro_download_fullcalendar`
- `before_delete_post`
- `dpro_event_created`
- `dpro_event_registered`
- `dpro_event_status_changed`
- `dpro_event_updated`
- `dpro_events_send_reminder`
- `dpro_listing_after_content`
- `init`
- `plugins_loaded`
- `rest_api_init`
- `save_post`
- `save_post_dpro_event`
- `wp`
- `wp_ajax_dpro_ajax_create_wc_product`
- `wp_ajax_dpro_ajax_purchase_ticket`
- `wp_ajax_dpro_analytics_csv`
- `wp_ajax_dpro_download_fullcalendar`
- `wp_ajax_dpro_events_get_analytics`
- `wp_ajax_dpro_load_checkout`
- `wp_ajax_dpro_save_user_payments`
- `wp_ajax_dpro_test_payflow`
- `wp_ajax_nopriv_dpro_ajax_create_wc_product`
- `wp_ajax_nopriv_dpro_ajax_purchase_ticket`
- `wp_ajax_nopriv_dpro_load_checkout`
- `wp_ajax_nopriv_dpro_submit_purchase`
- `wp_enqueue_scripts`

### Filters
- `muplugins_loaded`
- `pre_get_posts`

## Enqueued scripts and styles detected (handles)
### Scripts (wp_enqueue_script handles)
- `dpro-checkout`
- `dpro-dashboard-tabs`
- `dpro-events-dashboard-js`
- `dpro-events-front`
- `dpro-fullcalendar-js`
- `fullcalendar`

### Styles (wp_enqueue_style handles)
- `dpro-checkout-css`
- `dpro-dashboard-tabs`
- `dpro-events-dashboard-css`
- `dpro-events-front`
- `dpro-fullcalendar-css`
- `fullcalendar-style`

## Templates found
- `directory-pro-events/templates/`
- `directory-pro-events/templates/calendar.php`
- `directory-pro-events/templates/dashboard-parts/`
- `directory-pro-events/templates/dashboard-parts/settings.php`
- `directory-pro-events/templates/emails/`
- `directory-pro-events/templates/emails/registration_confirmation.html`
- `directory-pro-events/templates/emails/ticket_purchase.html`
- `directory-pro-events/templates/shortcodes/`
- `directory-pro-events/templates/shortcodes/assets/`
- `directory-pro-events/templates/shortcodes/bootstrap.php`
- `directory-pro-events/templates/shortcodes/calendar.php`
- `directory-pro-events/templates/shortcodes/class-api.php`
- `directory-pro-events/templates/shortcodes/class-checkout.php`
- `directory-pro-events/templates/shortcodes/compat.php`
- `directory-pro-events/templates/shortcodes/dashboard-enqueue.php`
- `directory-pro-events/templates/shortcodes/dashboard.php`
- `directory-pro-events/templates/shortcodes/events-list.php`
- `directory-pro-events/templates/shortcodes/list.php`
- `directory-pro-events/templates/shortcodes/single-event.php`
- `directory-pro-events/templates/single-event.php`

## Assets inventory (assets/ folder snippets)
### `directory-pro-events/assets/`
- ``
### `directory-pro-events/assets/css/`
- ``
- `admin.css`
- `checkout.css`
- `css.zip`
- `dashboard-tabs.css`
- `dpro-dashboard.css`
- `dpro-events-shortcodes.css`
- `front.css`
- `main.min.css`
- `qr-scanner.css`
- `single-events.css`
### `directory-pro-events/assets/fullcalendar/`
- ``
- `main.min.css`
- `main.min.js`
### `directory-pro-events/assets/img/`
- ``
- `banner-772x250.png`
- `placeholder_ticket.png`
- `plugin-icon-128.png`
- `ticket-default.svg`
### `directory-pro-events/assets/js/`
- ``
- `admin.js`
- `checkout.js`
- `dashboard-tabs.js`
- `dashboard.js`
- `dpro-dashboard.js`
- `dpro-scanner-sw.js`
- `front.js`
- `fullcalendar.js`
- `fullcalendar.min.js`
- `main.min.js`
- `seatmap.js`
- `tickets.js`
### `directory-pro-events/assets/js/qr-scanner/`
- ``
- `dpro-qr-scanner.js`
### `directory-pro-events/templates/shortcodes/assets/`
- ``

## Notes and potential issues (static analysis observations)

- Several files may be present with `.bak`, `.bk`, or duplicated names. These look like editor backups and should be reviewed.
- Static analysis cannot reliably detect dynamic includes, autoloaders, or files referenced via string concatenation. Test on staging after changes.
- If you use an autoloader, ensure PSR-4 mapping and class namespaces are correct. This scan only searched for `class` token matches.

## How to extend

1. Shortcodes: add `add_shortcode('your_shortcode', 'your_callback')` or extend existing shortcodes if filters are provided.
2. REST routes: register additional routes with `register_rest_route('dpro-events/v1', '/your-route', $args)` in an init hook.
3. Templates: override templates by copying the file into your theme and using plugin filters if provided.

## Quick usage reference (from detected shortcodes and patterns)
- Shortcode `[ dpro_dashboard ]` — usage depends on the shortcode's handler; check `src/` or `includes/` for implementation.
- Shortcode `[ dpro_event ]` — usage depends on the shortcode's handler; check `src/` or `includes/` for implementation.
- Shortcode `[ dpro_event_single ]` — usage depends on the shortcode's handler; check `src/` or `includes/` for implementation.
- Shortcode `[ dpro_events ]` — usage depends on the shortcode's handler; check `src/` or `includes/` for implementation.
- Shortcode `[ dpro_events_calendar ]` — usage depends on the shortcode's handler; check `src/` or `includes/` for implementation.
- Shortcode `[ dpro_events_list ]` — usage depends on the shortcode's handler; check `src/` or `includes/` for implementation.

## Files that look like backups or misplaced (candidates for cleanup)
- `directory-pro-events/assets/css/css.zip`
- `directory-pro-events/src/class-api.php.bak`
- `directory-pro-events/src/class-cpt.php.bak`
- `directory-pro-events/src/class-events.php.bak`
- `directory-pro-events/src/class-rest.php.bak`
- `directory-pro-events/src/class-shortcodes.php.bak`
- `directory-pro-events/src/class-shortcodes.php.bk`

## Recommended next steps

1. Install plugin on a staging site, enable WP_DEBUG and test all features (calendar, ticket checkout, seatmap, QR check-in, emails, WooCommerce).
2. Run integration tests for REST endpoints (if using the API).
3. Replace or move backup files into a `/quarantine/` folder rather than deleting immediately.
4. If you want I can run a second pass to detect classes referenced by autoloader patterns (e.g., Composer PSR-4) or dynamically included files.

---
End of developer guide.
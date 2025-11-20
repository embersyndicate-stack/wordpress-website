# Directory Pro Events — Plugin Documentation

_Generated on 2025-11-03 21:11 UTC — update and tailor for end users as needed._

## Quick start

1. Upload the plugin folder to `wp-content/plugins/` and activate it from the Plugins screen.
2. Ensure dependencies (WooCommerce, Directory Pro base plugin) are installed if you plan to use paid events or WooCommerce checkout features.

## Available shortcodes (detected / expected)
- `[ dpro_dashboard ]` — check shortcode attributes in the implementation file.
- `[ dpro_event ]` — check shortcode attributes in the implementation file.
- `[ dpro_event_single ]` — check shortcode attributes in the implementation file.
- `[ dpro_events ]` — check shortcode attributes in the implementation file.
- `[ dpro_events_calendar ]` — check shortcode attributes in the implementation file.
- `[ dpro_events_list ]` — check shortcode attributes in the implementation file.

## Typical pages to create

- Events list page: insert `[dpro_events_list]`
- Single event page: use `[dpro_event id="123"]` or configure the event permalink template
- User dashboard: `[dpro_dashboard]`
- Calendar view: `[dpro_calendar]`

## REST API (developer use)
Detected register_rest_route calls; check `src/` or `includes/` for route implementations.

## Common troubleshooting

- If events display the post creation date instead of the event date, inspect the CPT metadata handling in `class-cpt.php` and templates for the date field used when rendering.
- If seatmaps or AJAX endpoints return 404, verify that REST routes are registered (look for `register_rest_route`) and the plugin's namespace matches requests.
- Enable WP_DEBUG and check server PHP error logs for fatal errors caused by syntax or missing includes.

## Support & contribution

- Before contributing, run PHP lint (`php -l`) and unit/integration tests if available.
- Use a feature branch, keep changes backward-compatible, and preserve plugin hooks/filters.

---
End of plugin documentation.
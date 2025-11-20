# Developer API

- External API: POST /wp-json/dpro-events/v1/external/events with header x-dpro-api-key
- Webhooks: configure via option 'dpro_webhooks' as an array of webhook endpoints
- Templates override in theme/dpro-events/


## Running tests

1. Install WordPress testing library (wordpress-develop or separate wp-tests-lib).
2. Set environment var: `export WP_TESTS_DIR=/path/to/wordpress-tests-lib`
3. Run `phpunit --bootstrap tests/bootstrap.php` from plugin root.

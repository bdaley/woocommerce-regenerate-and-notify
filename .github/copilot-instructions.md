# Copilot Instructions

## Project overview

This is a small WordPress/WooCommerce plugin. The distributable plugin code is in `woocommerce-regenerate-and-notify.php`; Composer dependencies are loaded from `vendor/autoload.php`, and the plugin is packaged for GitHub releases as a ZIP.

The runtime flow has two parts:

- Register a custom action in the WooCommerce order metabox through `woocommerce_order_actions`.
- When that action runs, delete the order's existing customer-download records, recreate download permissions, clear each download's access expiration, and add a customer-facing order note.

The plugin also uses `plugin-update-checker` to check for releases from this GitHub repository.

## Setup and validation

For local development, run `npm ci` and then `npm run env:start` with Docker and Composer available. The start script runs `composer install` before wp-env activates the mounted checkout and WooCommerce, then starts Mailpit. The site is at `http://localhost:8888` and the local inbox is at `http://localhost:8025`; use `npm run env:stop` to stop both without deleting data. Run `npm run env:seed` to create or locate the non-destructive downloadable order fixtures. See `README.md` for prerequisites, credentials, mail safety boundaries, and manual testing.

Install PHP dependencies with:

```bash
composer install
```

The WordPress test suite is not bundled in the repository. Install it into the default `/tmp/wordpress-tests-lib` location and create a local test database with:

```bash
bash bin/install-wp-tests.sh wordpress_test <db-user> <db-password> localhost latest
```

`tests/bootstrap.php` expects `WP_TESTS_DIR` to contain `includes/functions.php`; set `WP_TESTS_DIR` if you install the suite somewhere else.

Run the WordPress PHPUnit suite:

```bash
phpunit
```

Run one test case or method with:

```bash
phpunit --filter test_sample
phpunit --filter SampleTest
```

Run the suite under WordPress multisite:

```bash
WP_MULTISITE=1 phpunit
```

Run the WordPress coding-standard checks:

```bash
vendor/bin/phpcs
```

The PHPUnit configuration discovers files matching `test-*.php` under `tests/`, and `phpcs.xml` checks repository PHP except vendor and test directories. The current Travis configuration installs PHPUnit globally and runs both regular and multisite tests, plus PHPCS.

Build the release ZIP:

```bash
composer archive --format=zip --dir=build --file=woocommerce-regenerate-and-notify.zip
```

## Repository conventions

- Keep the plugin entry point procedural unless a change clearly requires otherwise: hooks and action/filter callbacks are registered at the file level with named global functions.
- Preserve the `woo_regenerate_and_notify` prefix for plugin-specific callback names and action keys.
- Register WooCommerce order metabox actions with `woocommerce_order_actions` and execute them through `woocommerce_order_action_<action-key>`.
- Use the `woo-regenerate-and-notify` text domain for user-visible strings.
- Download permissions belong to WooCommerce's `customer-download` data store. Use `WC_Data_Store::load( 'customer-download' )` and `wc_downloadable_product_permissions()` consistently for permission regeneration.
- The custom action deliberately removes WooCommerce's `regenerate_download_permissions` action and replaces it with the plugin action.
- The plugin currently removes download access expiration rather than restoring a default expiration. Retain this behavior unless requirements explicitly change it.
- Guard direct entry into the plugin with `WPINC`, as in the main file.
- Formatting follows WordPress conventions and `.editorconfig`: tabs, LF, UTF-8, 4-column tab width. Markdown and text files do not trim trailing whitespace.
- Tests extend `WP_UnitTestCase` and live in `tests/test-*.php`. The bootstrap loads this plugin through the `muplugins_loaded` test hook.

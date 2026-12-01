[![Build Status](https://travis-ci.org/bdaley/woocommerce-regenerate-and-notify.svg?branch=master)](https://travis-ci.org/bdaley/woocommerce-regenerate-and-notify)

# WooCommerce Regenerate & Notify

This WooCommerce plugin replaces the standard order action for regenerating download permissions. Its action resets the order's download permissions, removes their expiration dates, and adds a customer-visible order note.

## Installation and use

Install and activate WooCommerce. From a source checkout, run `composer install --no-dev`, copy the plugin directory including `vendor/` into `wp-content/plugins/`, and activate **WooCommerce Regenerate & Notify** in WordPress.

Open an order in WooCommerce, select **Regenerate permissions & send link to customer** under order actions, and run it. WooCommerce can email the customer note when its customer-note notification is enabled.

## Local development

Prerequisites:

- Node.js 22.13 or newer and npm.
- Docker with Docker Compose, running locally.
- PHP and Composer.

Install the JavaScript dependencies and start WordPress:

```bash
npm ci
npm run env:start
```

The start command runs `composer install` first and starts a local Mailpit inbox. You can also run `composer install` manually to install the PHP dependencies. The environment uses the latest stable WordPress and WooCommerce, activates WooCommerce and this plugin, and mounts this checkout so PHP changes are reflected locally.

Visit [http://localhost:8888](http://localhost:8888) and sign in to `/wp-admin/` with username `admin` and password `password`. These are wp-env's local development credentials.

To update the WordPress and WooCommerce downloads and restart the environment:

```bash
npm run env:start -- --update
```

Run other wp-env commands through npm, for example:

```bash
npm run wp-env -- status
npm run wp-env -- run cli wp plugin list
npm run env:stop
```

Use `npm run env:start` and `npm run env:stop`, rather than calling wp-env directly to start or stop, so Mailpit is managed too. Stopping preserves the local database, uploads, and captured messages. The wp-env `reset` and `destroy` commands delete local WordPress data; use them only when you intend to discard it. Stop the environment before using `destroy`; captured Mailpit messages are stored separately and are not deleted by wp-env. See the [wp-env documentation](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) for additional commands and configuration.

### Test downloads and notifications

With the environment running, create a sample downloadable product and two completed guest orders:

```bash
npm run env:seed
```

The command prints the order IDs. One order starts with an expired download permission and the other with no downloads remaining. The product includes a local sample file and uses fictional `example.test` customer addresses. Running the command again reports the same fixtures without resetting them or overwriting edits. If a previous run was interrupted, the command reports the incomplete fixture registry rather than creating duplicates; inspect the `wran_local_fixtures` WordPress option, marked orders and product, and sample file before repairing it.

1. Open a printed order in **WooCommerce > Orders** and inspect its download permissions.
2. Select **Regenerate permissions & send link to customer** under order actions and run it.
3. Check that the download allowance is restored, the expiration is cleared, and a customer note was added.
4. Open [Mailpit](http://localhost:8025) to inspect the customer-note email and its download link. WooCommerce's **Customer note** email must be enabled under **WooCommerce > Settings > Emails**.

Mailpit captures standard WordPress and WooCommerce `wp_mail()` messages locally; it does not relay them to recipients. If Mailpit is unavailable, the configured SMTP delivery fails rather than falling back to external delivery. This protection applies only to the wp-env setup and the standard WordPress mail path: code that bypasses `wp_mail()` or a conflicting mail plugin can bypass it. The inbox is available only on the local host.

WooCommerce also provides [sample product data](https://woocommerce.com/document/importing-woocommerce-sample-data/), but its product import does not create these test orders.

## License

MIT. See the [license terms](https://opensource.org/licenses/MIT).

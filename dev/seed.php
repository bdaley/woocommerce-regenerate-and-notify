<?php
/**
 * Create opt-in fixtures for the local wp-env development site.
 *
 * @package Woo_Regenerate_And_Notify
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! defined( 'WRAN_LOCAL_DEV' ) || ! WRAN_LOCAL_DEV || 'local' !== wp_get_environment_type() ) {
	exit( "This fixture script is only available through WP-CLI in the local wp-env environment.\n" );
}

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'WooCommerce must be active before creating fixtures.' );
}

if ( false === has_action( 'phpmailer_init', 'wran_local_configure_mailpit' ) ) {
	WP_CLI::error( 'Local Mailpit routing is not active. Start the development environment first.' );
}

// phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_read_fsockopen -- Report connection failures through WP-CLI.
$socket = @fsockopen( 'wran-mailpit', 1025, $error_number, $error_message, 5 );
if ( false === $socket ) {
	WP_CLI::error( "Mailpit is unavailable ($error_number: $error_message). Start the development environment first." );
}
fclose( $socket ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose

$option_name = 'wran_local_fixtures';
$fixtures    = get_option( $option_name, false );
$store       = WC_Data_Store::load( 'customer-download' );

if ( false !== $fixtures ) {
	if ( ! is_array( $fixtures ) || ! isset( $fixtures['state'], $fixtures['product'], $fixtures['expired'], $fixtures['exhausted'] ) || 'ready' !== $fixtures['state'] ) {
		WP_CLI::error( 'Fixture creation is incomplete. Inspect the wran_local_fixtures option and its recorded objects before removing or repairing them.' );
	}

	$product = wc_get_product( $fixtures['product'] );
	if ( ! $product || 'product' !== $product->get_meta( '_wran_local_fixture' ) ) {
		WP_CLI::error( 'The fixture product is missing or no longer marked as a fixture. Inspect it before repairing the fixture registry.' );
	}

	foreach ( array( 'expired', 'exhausted' ) as $scenario ) {
		$order = wc_get_order( $fixtures[ $scenario ] );
		if ( ! $order || $scenario !== $order->get_meta( '_wran_local_fixture' ) ) {
			WP_CLI::error( "The $scenario fixture order is missing or no longer marked as a fixture. Inspect it before repairing the fixture registry." );
		}
		$product_found = false;
		foreach ( $order->get_items() as $item ) {
			if ( $item->get_product_id() === $product->get_id() ) {
				$product_found = true;
				break;
			}
		}
		if ( ! $product_found ) {
			WP_CLI::error( "The $scenario fixture order no longer contains the fixture product. Inspect it before repairing the fixture registry." );
		}
	}
} else {
	if ( wc_get_product_id_by_sku( 'wran-local-sample' ) ) {
		WP_CLI::error( 'The fixture SKU wran-local-sample already exists. Inspect the existing product before continuing.' );
	}

	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		WP_CLI::error( 'Cannot access uploads: ' . $uploads['error'] );
	}
	$directory = $uploads['basedir'] . '/woocommerce_uploads/wran-local-fixtures';
	$file_path = $directory . '/sample-download.txt';
	$file_url  = $uploads['baseurl'] . '/woocommerce_uploads/wran-local-fixtures/sample-download.txt';
	if ( file_exists( $file_path ) ) {
		WP_CLI::error( "The sample file already exists at $file_path. Inspect it before continuing." );
	}

	$directories = wc_get_container()->get( Automattic\WooCommerce\Internal\ProductDownloads\ApprovedDirectories\Register::class );
	if ( $directories::MODE_ENABLED === $directories->get_mode() && ! $directories->is_valid_path( $file_url ) ) {
		WP_CLI::error( 'WooCommerce must have its uploads/woocommerce_uploads directory approved for downloads before creating fixtures.' );
	}

	$fixtures = array( 'state' => 'creating' );
	if ( ! add_option( $option_name, $fixtures, '', false ) ) {
		WP_CLI::error( 'Could not reserve the fixture registry.' );
	}
	if ( ! wp_mkdir_p( $directory ) ) {
		WP_CLI::error( "Could not create fixture directory: $directory" );
	}
	// Exclusive creation prevents overwriting an existing file.
	$file = fopen( $file_path, 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
	if ( false === $file ) {
		WP_CLI::error( "Could not create the sample download at $file_path." );
	}
	$contents = "WooCommerce local download fixture.\n";
	// phpcs:ignore WordPress.VIP.FileSystemWritesDisallow.file_ops_fwrite, WordPress.WP.AlternativeFunctions.file_system_read_fwrite
	$written = fwrite( $file, $contents );
	$closed  = fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
	if ( strlen( $contents ) !== $written || ! $closed ) {
		WP_CLI::error( "Could not write the sample download at $file_path." );
	}

	$download = new WC_Product_Download();
	$download->set_id( wp_generate_uuid4() );
	$download->set_name( 'Sample download' );
	$download->set_file( $file_url );

	$product = new WC_Product_Simple();
	$product->set_name( 'Local sample download' );
	$product->set_description( 'A sample file for local development.' );
	$product->set_sku( 'wran-local-sample' );
	$product->set_status( 'publish' );
	$product->set_virtual( true );
	$product->set_downloadable( true );
	$product->set_regular_price( '12.00' );
	$product->set_download_limit( 2 );
	$product->set_download_expiry( 30 );
	$product->set_downloads( array( $download ) );
	$product->update_meta_data( '_wran_local_fixture', 'product' );
	if ( ! $product->save() ) {
		WP_CLI::error( 'Could not save the fixture product.' );
	}
	$fixtures['product'] = $product->get_id();
	if ( ! update_option( $option_name, $fixtures, false ) ) {
		WP_CLI::error( 'Could not record the fixture product.' );
	}

	foreach ( array( 'expired', 'exhausted' ) as $scenario ) {
		$order = new WC_Order();
		$order->set_created_via( 'wran-local-fixtures' );
		$order->set_billing_first_name( 'Sample' );
		$order->set_billing_last_name( ucfirst( $scenario ) );
		$order->set_billing_email( $scenario . '@example.test' );
		$order->update_meta_data( '_wran_local_fixture', $scenario );
		if ( ! $order->save() ) {
			WP_CLI::error( "Could not save the $scenario fixture order." );
		}
		$fixtures[ $scenario ] = $order->get_id();
		if ( ! update_option( $option_name, $fixtures, false ) ) {
			WP_CLI::error( "Could not record the $scenario fixture order." );
		}

		if ( ! $order->add_product( $product, 1 ) ) {
			WP_CLI::error( "Could not add the fixture product to the $scenario order." );
		}
		$order->calculate_totals();
		if ( ! $order->update_status( 'completed' ) ) {
			WP_CLI::error( "Could not complete the $scenario fixture order." );
		}
		$downloads = $store->get_downloads( array( 'order_id' => $order->get_id() ) );
		if ( 1 !== count( $downloads ) ) {
			WP_CLI::error( "Expected one download permission for order #{$order->get_id()}; found " . count( $downloads ) . '.' );
		}
		if ( 'expired' === $scenario ) {
			$downloads[0]->set_access_expires( time() - DAY_IN_SECONDS );
		} else {
			$downloads[0]->set_downloads_remaining( 0 );
			$downloads[0]->set_download_count( 2 );
		}
		if ( ! $downloads[0]->save() ) {
			WP_CLI::error( "Could not update the $scenario download permission." );
		}
	}

	$fixtures['state'] = 'ready';
	if ( ! update_option( $option_name, $fixtures, false ) ) {
		WP_CLI::error( 'Could not mark fixture creation as complete.' );
	}
	WP_CLI::success( 'Local fixtures created.' );
}

WP_CLI::log( 'Sample product: #' . $fixtures['product'] );
WP_CLI::log( 'Initially expired order: #' . $fixtures['expired'] );
WP_CLI::log( 'Initially exhausted order: #' . $fixtures['exhausted'] );
WP_CLI::log( 'Mailpit inbox: http://localhost:8025' );

<?php
/**
 * Route wp-env mail to the local Mailpit inbox.
 *
 * @package Woo_Regenerate_And_Notify
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WRAN_LOCAL_DEV' ) || ! WRAN_LOCAL_DEV ) {
	return;
}

/**
 * Use a valid sender address in the local environment.
 *
 * @return string
 */
function wran_local_mail_from() {
	return 'wordpress@example.test';
}
add_filter( 'wp_mail_from', 'wran_local_mail_from', PHP_INT_MAX );

/**
 * Route standard WordPress mail through Mailpit.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer WordPress mailer.
 * @return void
 */
function wran_local_configure_mailpit( $phpmailer ) {
	$phpmailer->isSMTP();
	// PHPMailer exposes these properties using its own naming convention.
	// phpcs:disable WordPress.NamingConventions.ValidVariableName.NotSnakeCaseMemberVar
	$phpmailer->Host        = 'wran-mailpit';
	$phpmailer->Port        = 1025;
	$phpmailer->SMTPAuth    = false;
	$phpmailer->SMTPSecure  = '';
	$phpmailer->SMTPAutoTLS = false;
	// phpcs:enable WordPress.NamingConventions.ValidVariableName.NotSnakeCaseMemberVar
}
add_action( 'phpmailer_init', 'wran_local_configure_mailpit', PHP_INT_MAX );

<?php
/**
 * Tools → PHP error log: the site's PHP error log without a terminal.
 *
 * Shows its size, the most frequent messages and the last lines, reading only
 * the end of the file (it can grow to gigabytes), and can empty it (the file
 * stays; only its contents go). Administrators only.
 *
 * @package apt-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_EL_TAIL_BYTES = 4 * 1048576; // read the last 4 MB

/** The log file: PHP's error_log setting, else a *.php.error.log in the account's logs folder. */
function apt_el_file() {
	$f = (string) ini_get( 'error_log' );
	if ( '' !== $f && @is_file( $f ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- open_basedir may hide it
		return $f;
	}
	foreach ( array( dirname( untrailingslashit( ABSPATH ) ), dirname( dirname( untrailingslashit( ABSPATH ) ) ) ) as $home ) {
		$found = @glob( $home . '/logs/*.php.error.log' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( $found ) {
			usort( $found, function ( $a, $b ) { return filesize( $b ) <=> filesize( $a ); } );
			return $found[0];
		}
	}
	return '' !== $f ? $f : '';
}

/** The last lines of the file (from its last 4 MB). */
function apt_el_tail_lines( $file ) {
	$size = filesize( $file );
	$h    = @fopen( $file, 'rb' ); // phpcs:ignore
	if ( ! $h ) {
		return array();
	}
	$from = max( 0, $size - APT_EL_TAIL_BYTES );
	fseek( $h, $from );
	$data = (string) fread( $h, APT_EL_TAIL_BYTES ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$lines = preg_split( '/\r?\n/', $data );
	if ( $from > 0 ) {
		array_shift( $lines ); // a cut first line
	}
	return array_values( array_filter( $lines, 'strlen' ) );
}

/** The message of a line without its date, numbers in the middle of it kept. */
function apt_el_message( $line ) {
	return trim( preg_replace( '/^\[[^\]]*\]\s*/', '', $line ) );
}

add_action( 'admin_menu', function () {
	add_management_page( __( 'PHP error log', 'akseki-vi' ), __( 'PHP error log', 'akseki-vi' ), 'manage_options', 'apt-error-log', 'apt_el_page' );
} );

add_action( 'admin_init', function () {
	if ( empty( $_POST['apt_el_empty'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked next
		return;
	}
	check_admin_referer( 'apt_el_empty' );
	$file = apt_el_file();
	$ok   = $file && is_writable( $file ) && false !== @file_put_contents( $file, '' ); // phpcs:ignore
	wp_safe_redirect( admin_url( 'tools.php?page=apt-error-log&emptied=' . ( $ok ? '1' : '0' ) ) );
	exit;
} );

function apt_el_page() {
	$file = apt_el_file();
	echo '<div class="wrap"><h1>' . esc_html__( 'PHP error log', 'akseki-vi' ) . '</h1>';
	if ( isset( $_GET['emptied'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- display only
		echo '1' === $_GET['emptied'] ? '<div class="notice notice-success"><p>' . esc_html__( 'The log was emptied.', 'akseki-vi' ) . '</p></div>' : '<div class="notice notice-error"><p>' . esc_html__( 'The log could not be emptied (no permission to write it).', 'akseki-vi' ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
	}
	if ( ! $file || ! @is_readable( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		echo '<p>' . esc_html__( 'The PHP error log could not be found or read from here.', 'akseki-vi' ) . ( $file ? ' <code>' . esc_html( $file ) . '</code>' : '' ) . '</p></div>';
		return;
	}
	$size  = filesize( $file );
	$lines = apt_el_tail_lines( $file );
	echo '<p><code>' . esc_html( $file ) . '</code><br>' . esc_html( sprintf( 'Size: %s · last written %s.', size_format( $size, 2 ), wp_date( 'j M Y, H:i', filemtime( $file ) ) ) ) . '</p>';

	if ( $lines ) {
		$counts = array_count_values( array_map( 'apt_el_message', $lines ) );
		arsort( $counts );
		preg_match( '/^\[([^\]]*)\]/', $lines[0], $first );
		echo '<h2>' . esc_html__( 'Most frequent messages', 'akseki-vi' ) . '</h2><p class="description">' . esc_html( sprintf( 'In the last %d lines (%s)%s.', count( $lines ), size_format( min( $size, APT_EL_TAIL_BYTES ) ), isset( $first[1] ) ? ', since ' . $first[1] : '' ) ) . '</p>';
		echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th style="width:80px">' . esc_html__( 'Times', 'akseki-vi' ) . '</th><th>' . esc_html__( 'Message', 'akseki-vi' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $counts, 0, 20, true ) as $msg => $n ) {
			echo '<tr><td>' . (int) $n . '</td><td style="font-family:monospace;font-size:12px;word-break:break-word">' . esc_html( mb_substr( $msg, 0, 600 ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'Last 100 lines', 'akseki-vi' ) . '</h2><pre style="max-width:1200px;max-height:420px;overflow:auto;background:#fff;border:1px solid #ccd0d4;padding:10px;font-size:12px;white-space:pre-wrap;word-break:break-word">' . esc_html( implode( "\n", array_slice( $lines, -100 ) ) ) . '</pre>';
	} else {
		echo '<p>' . esc_html__( 'The log is empty.', 'akseki-vi' ) . '</p>';
	}
	echo '<form method="post" onsubmit="return confirm(\'Empty the PHP error log? The file stays; only its contents go.\')">' . wp_nonce_field( 'apt_el_empty', '_wpnonce', true, false ) . '<input type="hidden" name="apt_el_empty" value="1"><p><button class="button">' . esc_html__( 'Empty the log', 'akseki-vi' ) . '</button> <span class="description">' . esc_html__( 'Look at the messages above first: they show what to fix.', 'akseki-vi' ) . '</span></p></form></div>';
}

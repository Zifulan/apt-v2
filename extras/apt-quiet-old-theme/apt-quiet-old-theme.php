<?php
/**
 * Plugin Name: APT Quiet Old Theme
 * Description: Stops PHP warnings coming from the old theme (akseki-apt-improvement) printing on the pages. They are counted in the error log instead. Switch it off when the site is back on apt-v2.
 * Version: 1.0.0
 * Author: APT website
 *
 * Only warnings, notices and deprecations that come from a file inside the
 * old theme's folder are handled. Errors from anywhere else, and fatal errors,
 * are left alone. The page output does not change: the old theme's code ran
 * correctly all along, only PHP's message about it is hidden.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Folder of the theme whose messages are hidden. */
const APT_QOT_THEME = '/themes/akseki-apt-improvement/';

/** Messages hidden in this request: array of "file:line message" => count. */
function apt_qot_seen( $add = null ) {
	static $seen = array();
	if ( null !== $add ) {
		$seen[ $add ] = isset( $seen[ $add ] ) ? $seen[ $add ] + 1 : 1;
	}
	return $seen;
}

/** The error handler. Returns true when it dealt with the message. */
function apt_qot_handler( $no, $msg, $file, $line ) {
	static $previous = false;
	if ( false === $previous ) {
		$previous = $GLOBALS['apt_qot_previous'];
	}
	$quiet = E_WARNING | E_NOTICE | E_DEPRECATED | E_USER_WARNING | E_USER_NOTICE | E_USER_DEPRECATED;
	$path  = str_replace( '\\', '/', (string) $file );
	if ( ( $no & $quiet ) && false !== strpos( $path, APT_QOT_THEME ) ) {
		apt_qot_seen( basename( $path ) . ':' . $line . ' ' . $msg );
		return true;
	}
	return $previous ? (bool) call_user_func( $previous, $no, $msg, $file, $line ) : false;
}

/** One line in the error log per page view, so the log does not fill up. */
function apt_qot_report() {
	$seen = apt_qot_seen();
	if ( $seen ) {
		$first = key( $seen );
		error_log( sprintf( 'APT Quiet Old Theme: hid %d message(s) from the old theme, e.g. %s', array_sum( $seen ), $first ) );
	}
}

$GLOBALS['apt_qot_previous'] = set_error_handler( 'apt_qot_handler' );
register_shutdown_function( 'apt_qot_report' );

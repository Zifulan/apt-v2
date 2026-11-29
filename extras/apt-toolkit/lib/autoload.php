<?php
/**
 * The PDF reader (smalot/pdfparser 2.13.1, LGPL-3.0, lib/pdfparser/) and the
 * mbstring stand-in it needs where PHP's mbstring is missing
 * (symfony/polyfill-mbstring 1.x, MIT, lib/polyfill-mbstring/).
 *
 * A small loader instead of Composer's: Composer's own loader class has the
 * same name in every copy, so two copies (this one and the APT PDF Search
 * plugin's) could not be loaded together. This one only steps in for classes
 * nobody else has loaded, so either copy may serve them.
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	function ( $class ) {
		$map = array(
			'Smalot\\PdfParser\\'          => __DIR__ . '/pdfparser/src/Smalot/PdfParser/',
			'Symfony\\Polyfill\\Mbstring\\' => __DIR__ . '/polyfill-mbstring/',
		);
		foreach ( $map as $prefix => $dir ) {
			if ( 0 === strpos( $class, $prefix ) ) {
				$file = $dir . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( is_readable( $file ) ) {
					require $file;
				}
				return;
			}
		}
	}
);

if ( ! function_exists( 'mb_strlen' ) ) {
	require_once __DIR__ . '/polyfill-mbstring/bootstrap.php';
}

<?php
/**
 * Plugin Name: APT Fonts
 * Description: Lets an administrator try a different font on the apt-v2 design without editing any theme file. By default it works only in the private preview, so the public never sees a change. The fonts are served from this website.
 * Version: 1.0.0
 * Author: APT Website Officer
 * License: GPL-2.0-or-later
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_FONTS_CHOICE = 'apt_fonts_choice';
const APT_FONTS_SCOPE  = 'apt_fonts_scope';

/** The headings the fonts are applied to. Same selector as the mock-ups. */
const APT_FONTS_HEADINGS = 'h1,h2,h3,h4,h5,h6,[class*="-title"],[class*="heading"]';

/**
 * The choices. 'faces' are the font files in /fonts (family, weight, file, preload).
 * 'body' and 'head' are CSS font-family lists. Empty means "leave as it is".
 */
function apt_fonts_options() {
	return array(
		'default'    => array(
			'label' => 'Font of the current design (Outfit)',
			'note'  => 'No change.',
			'faces' => array(), 'body' => '', 'head' => '', 'ls' => false,
		),
		'a'          => array(
			'label' => 'Option A: Source Serif 4 headings, Source Sans 3 text',
			'note'  => 'The most formal of the free choices.',
			'faces' => array(
				array( 'Source Serif 4', '200 900', 'source-serif-4-latin-wght-normal.woff2', true ),
				array( 'Source Sans 3', '200 900', 'source-sans-3-latin-wght-normal.woff2', true ),
			),
			'body'  => "'Source Sans 3',Arial,sans-serif",
			'head'  => "'Source Serif 4',Georgia,serif",
			'ls'    => true,
		),
		'b'          => array(
			'label' => 'Option B: Public Sans throughout',
			'note'  => 'Neutral and plain, closest to the current layout.',
			'faces' => array(
				array( 'Public Sans', '100 900', 'public-sans-latin-wght-normal.woff2', true ),
			),
			'body'  => "'Public Sans',Arial,sans-serif",
			'head'  => "'Public Sans',Arial,sans-serif",
			'ls'    => false,
		),
		'arvo'       => array(
			'label' => 'Arvo headings, Source Sans 3 text',
			'note'  => 'The closest free font to American Typewriter. Its headings are wider, so a few may wrap.',
			'faces' => array(
				array( 'Arvo', '400', 'arvo-latin-400-normal.woff2', false ),
				array( 'Arvo', '700', 'arvo-latin-700-normal.woff2', true ),
				array( 'Source Sans 3', '200 900', 'source-sans-3-latin-wght-normal.woff2', true ),
			),
			'body'  => "'Source Sans 3',Arial,sans-serif",
			'head'  => "'Arvo',Georgia,serif",
			'ls'    => true,
		),
		'zilla'      => array(
			'label' => 'Zilla Slab headings, Source Sans 3 text',
			'note'  => 'A lighter slab. The layout stays as it is now.',
			'faces' => array(
				array( 'Zilla Slab', '400', 'zilla-slab-latin-400-normal.woff2', false ),
				array( 'Zilla Slab', '700', 'zilla-slab-latin-700-normal.woff2', true ),
				array( 'Source Sans 3', '200 900', 'source-sans-3-latin-wght-normal.woff2', true ),
			),
			'body'  => "'Source Sans 3',Arial,sans-serif",
			'head'  => "'Zilla Slab',Georgia,serif",
			'ls'    => true,
		),
		'system'     => array(
			'label' => 'Arial text, Times New Roman headings',
			'note'  => 'Uses the fonts already on every computer. Nothing to download.',
			'faces' => array(),
			'body'  => "Arial,'Helvetica Neue',Helvetica,sans-serif",
			'head'  => "'Times New Roman',Times,serif",
			'ls'    => true,
		),
		'typewriter' => array(
			'label' => 'American Typewriter headings, current text font',
			'note'  => 'Only shows on Apple devices, where the font is installed. Other devices show a similar serif.',
			'faces' => array(),
			'body'  => '',
			'head'  => "'American Typewriter',Rockwell,'Courier New',serif",
			'ls'    => true,
		),
	);
}

/** Is the choice one we know? Falls back to "default". */
function apt_fonts_known( $key ) {
	$all = apt_fonts_options();
	return ( is_string( $key ) && isset( $all[ $key ] ) ) ? $key : 'default';
}

/** The choice for this request. An administrator can try one with ?apt_font=name. */
function apt_fonts_current() {
	$key = apt_fonts_known( get_option( APT_FONTS_CHOICE, 'default' ) );
	if ( isset( $_GET['apt_font'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- read only, whitelisted.
		$try = sanitize_key( wp_unslash( $_GET['apt_font'] ) );
		$all = apt_fonts_options();
		if ( isset( $all[ $try ] ) ) {
			$key = $try;
		}
	}
	return $key;
}

/**
 * Should the fonts be applied to this page?
 * Only on the apt-v2 design. In the default scope ("preview") only while apt-v2 is being
 * shown to someone although it is not the design the website really uses, which is
 * exactly what the private preview and the WordPress live preview do.
 */
function apt_fonts_should_apply() {
	if ( is_admin() || is_feed() ) {
		return false;
	}
	if ( 0 !== strpos( get_stylesheet(), 'apt-v2' ) ) {
		return false;
	}
	if ( 'always' === get_option( APT_FONTS_SCOPE, 'preview' ) ) {
		return true;
	}
	global $wpdb;
	// Read the real value from the database, because a preview replaces it in memory.
	$real = $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'stylesheet' LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return ( null !== $real && $real !== get_stylesheet() );
}

/** The CSS for one choice. */
function apt_fonts_css( $key ) {
	$all = apt_fonts_options();
	if ( 'default' === $key || ! isset( $all[ $key ] ) ) {
		return '';
	}
	$o    = $all[ $key ];
	$base = trailingslashit( plugins_url( 'fonts', __FILE__ ) );
	$css  = '';
	foreach ( $o['faces'] as $f ) {
		$css .= "@font-face{font-family:'" . $f[0] . "';font-style:normal;font-weight:" . $f[1] . ';font-display:swap;src:url(' . esc_url( $base . $f[2] ) . ") format('woff2')}";
	}
	if ( '' !== $o['body'] ) {
		$css .= ':root{--font:' . $o['body'] . ' !important}body,button,input,select,textarea{font-family:' . $o['body'] . ' !important}';
	}
	if ( '' !== $o['head'] ) {
		$css .= APT_FONTS_HEADINGS . '{font-family:' . $o['head'] . ' !important' . ( $o['ls'] ? ';letter-spacing:0 !important' : '' ) . '}';
	}
	return $css;
}

add_action( 'wp_head', function () {
	if ( ! apt_fonts_should_apply() ) {
		return;
	}
	$key = apt_fonts_current();
	$css = apt_fonts_css( $key );
	if ( '' === $css ) {
		return;
	}
	$all  = apt_fonts_options();
	$base = trailingslashit( plugins_url( 'fonts', __FILE__ ) );
	foreach ( $all[ $key ]['faces'] as $f ) {
		if ( ! empty( $f[3] ) ) {
			echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url( $base . $f[2] ) . '">' . "\n";
		}
	}
	echo '<style id="apt-fonts">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- built only from the constants above.
}, 99 );

/* ---------------------------- Admin screen ---------------------------- */

add_action( 'admin_menu', function () {
	add_options_page( 'APT Fonts', 'APT Fonts', 'manage_options', 'apt-fonts', 'apt_fonts_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'apt_fonts', APT_FONTS_CHOICE, array(
		'type' => 'string', 'default' => 'default', 'sanitize_callback' => 'apt_fonts_known',
	) );
	register_setting( 'apt_fonts', APT_FONTS_SCOPE, array(
		'type' => 'string', 'default' => 'preview',
		'sanitize_callback' => function ( $v ) { return 'always' === $v ? 'always' : 'preview'; },
	) );
} );

/** After a change in "always" mode, clear WP Super Cache so visitors get the new font. */
function apt_fonts_clear_cache() {
	if ( function_exists( 'wp_cache_clean_cache' ) ) {
		global $file_prefix;
		if ( ! empty( $file_prefix ) ) {
			wp_cache_clean_cache( $file_prefix, true );
		}
	}
}
foreach ( array( APT_FONTS_CHOICE, APT_FONTS_SCOPE ) as $apt_fonts_opt ) {
	add_action( 'update_option_' . $apt_fonts_opt, 'apt_fonts_clear_cache' );
	add_action( 'add_option_' . $apt_fonts_opt, 'apt_fonts_clear_cache' );
}

function apt_fonts_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$choice = apt_fonts_known( get_option( APT_FONTS_CHOICE, 'default' ) );
	$scope  = 'always' === get_option( APT_FONTS_SCOPE, 'preview' ) ? 'always' : 'preview';
	echo '<div class="wrap"><h1>APT Fonts</h1>';
	echo '<p>Choose the font for the apt-v2 design. No theme file is changed, and choosing "Font of the current design" switches everything back.</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'apt_fonts' );
	echo '<h2>Font</h2><table class="form-table" role="presentation">';
	foreach ( apt_fonts_options() as $k => $o ) {
		echo '<tr><td style="padding:6px 0"><label><input type="radio" name="' . esc_attr( APT_FONTS_CHOICE ) . '" value="' . esc_attr( $k ) . '"' . checked( $choice, $k, false ) . '> <strong>' . esc_html( $o['label'] ) . '</strong></label><br><span class="description" style="margin-left:24px">' . esc_html( $o['note'] ) . '</span></td></tr>';
	}
	echo '</table><h2>Who sees it</h2><table class="form-table" role="presentation">';
	echo '<tr><td style="padding:6px 0"><label><input type="radio" name="' . esc_attr( APT_FONTS_SCOPE ) . '" value="preview"' . checked( $scope, 'preview', false ) . '> <strong>Private preview only</strong></label><br><span class="description" style="margin-left:24px">Only people using the private preview link see the font. The public sees nothing different. This is the setting to keep while the design is being reviewed.</span></td></tr>';
	echo '<tr><td style="padding:6px 0"><label><input type="radio" name="' . esc_attr( APT_FONTS_SCOPE ) . '" value="always"' . checked( $scope, 'always', false ) . '> <strong>Everyone, whenever the apt-v2 design is showing</strong></label><br><span class="description" style="margin-left:24px">Use this only after the new design has gone live. Saving clears the page cache.</span></td></tr></table>';
	submit_button( 'Save' );
	echo '</form>';
	echo '<h2>Try one without saving</h2><p>While you are signed in, add <code>?apt_font=</code> and a name to a page of the preview, for example <code>?apt_font=arvo</code>. The names are: ' . esc_html( implode( ', ', array_keys( apt_fonts_options() ) ) ) . '. Nobody else is affected.</p>';
	echo '<p class="description">The fonts are free (SIL Open Font License) and are served from this website, so visitors\' browsers do not contact Google.</p></div>';
}

register_uninstall_hook( __FILE__, 'apt_fonts_uninstall' );
function apt_fonts_uninstall() {
	delete_option( APT_FONTS_CHOICE );
	delete_option( APT_FONTS_SCOPE );
}

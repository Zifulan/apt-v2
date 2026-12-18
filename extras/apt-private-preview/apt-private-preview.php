<?php
/**
 * Plugin Name: APT Private Preview
 * Description: Shows another installed theme (for example apt-v2) only to people who open a private link, while everyone else keeps seeing the live theme. No subdomain and no Live Preview.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: ASEAN Plus Three website
 * License: GPL-2.0-or-later
 *
 * How it works: when the link is opened, the plugin sets one cookie in that browser.
 * While the cookie is present, this plugin answers WordPress's "which theme is
 * active?" question with the preview theme, for that browser only. Nothing is
 * switched, nothing is written to the live theme, and visitors without the
 * cookie never see the preview.
 *
 * The cookie is called wp-postpass_apt_preview on purpose. WP Super Cache never
 * serves or stores a cached page for a browser that has a cookie starting
 * with wp-postpass_, so the preview is never mixed into the public cache.
 * The plugin also marks preview pages as "do not cache" and "noindex".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_PP_OPTION = 'apt_pp_settings';
const APT_PP_COOKIE = 'wp-postpass_apt_preview';
const APT_PP_DAYS   = 7;

/** The saved settings: on/off, the secret token, and the theme to preview. */
function apt_pp_settings() {
	$s = get_option( APT_PP_OPTION, array() );
	$s = is_array( $s ) ? $s : array();
	return array(
		'on'    => ! empty( $s['on'] ),
		'token' => isset( $s['token'] ) && is_string( $s['token'] ) ? $s['token'] : '',
		'theme' => isset( $s['theme'] ) && is_string( $s['theme'] ) ? $s['theme'] : '',
	);
}

/** What the cookie must contain. It changes when the token changes, so a new link ends every old preview. */
function apt_pp_cookie_value( $token ) {
	return hash_hmac( 'sha256', 'apt-private-preview', $token );
}

/** True when this browser holds a valid preview cookie and the preview is switched on. */
function apt_pp_cookie_ok( $s ) {
	if ( ! $s['on'] || '' === $s['token'] || '' === $s['theme'] ) {
		return false;
	}
	$have = isset( $_COOKIE[ APT_PP_COOKIE ] ) && is_string( $_COOKIE[ APT_PP_COOKIE ] ) ? $_COOKIE[ APT_PP_COOKIE ] : '';
	return '' !== $have && hash_equals( apt_pp_cookie_value( $s['token'] ), $have );
}

/**
 * The preview theme's folder name when this request should show it, else ''.
 * Only the public site: never wp-admin, cron or the login screen.
 */
function apt_pp_preview_theme() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$cache = '';
	if ( ( defined( 'WP_ADMIN' ) && WP_ADMIN ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_INSTALLING' ) && WP_INSTALLING ) ) {
		return $cache;
	}
	$s = apt_pp_settings();
	if ( ! apt_pp_cookie_ok( $s ) ) {
		return $cache;
	}
	$theme = wp_get_theme( $s['theme'] );
	if ( $theme->exists() && ! $theme->errors() ) {
		$cache = $s['theme'];
	}
	return $cache;
}

add_filter( 'pre_option_stylesheet', function ( $pre ) {
	$t = apt_pp_preview_theme();
	return '' !== $t ? $t : $pre;
} );
add_filter( 'pre_option_template', function ( $pre ) {
	$t = apt_pp_preview_theme();
	return '' !== $t ? wp_get_theme( $t )->get_template() : $pre;
} );

/** A preview page is never cached, never indexed. */
if ( '' !== apt_pp_preview_theme() ) {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	add_action( 'send_headers', function () {
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
	} );
	/*
	 * Some hosting firewalls (Sucuri, for one) keep their own copy of the public home
	 * page and hand it out whatever the cookie says. A link to the home page with a
	 * throw-away parameter is never in that copy, so inside the preview every link to
	 * the home page carries one.
	 */
	add_filter( 'home_url', function ( $url, $path ) {
		return ( '' === $path || '/' === $path ) ? add_query_arg( 'apt_pv', '1', $url ) : $url;
	}, 10, 2 );
}

/** Set or clear the cookie in this browser. */
function apt_pp_set_cookie( $value, $expires ) {
	setcookie( APT_PP_COOKIE, $value, array(
		'expires'  => $expires,
		'path'     => '/',
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	) );
	if ( '' === $value ) {
		unset( $_COOKIE[ APT_PP_COOKIE ] );
	} else {
		$_COOKIE[ APT_PP_COOKIE ] = $value;
	}
}

/** The private link: opening it sets the cookie, then goes to the same page without the secret in the address bar. */
add_action( 'plugins_loaded', function () {
	if ( ! isset( $_GET['apt_preview'] ) || ! is_string( $_GET['apt_preview'] ) || ( defined( 'WP_ADMIN' ) && WP_ADMIN ) ) {
		return;
	}
	$given = wp_unslash( $_GET['apt_preview'] );
	$s     = apt_pp_settings();
	$back  = remove_query_arg( 'apt_preview' );
	if ( 'off' === $given ) {
		apt_pp_set_cookie( '', time() - DAY_IN_SECONDS );
		nocache_headers();
		wp_safe_redirect( $back );
		exit;
	}
	if ( $s['on'] && '' !== $s['token'] && '' !== $s['theme'] && hash_equals( $s['token'], $given ) ) {
		apt_pp_set_cookie( apt_pp_cookie_value( $s['token'] ), time() + APT_PP_DAYS * DAY_IN_SECONDS );
		nocache_headers();
		// A fresh parameter, so the landing page is never the firewall's copy of the public page.
		wp_safe_redirect( add_query_arg( 'apt_pv', (string) random_int( 100000, 999999 ), $back ) );
		exit;
	}
}, 1 );

// ---- The settings screen: Tools → Private preview -------------------------------------------------

add_action( 'admin_menu', function () {
	add_management_page( 'Private preview', 'Private preview', 'manage_options', 'apt-private-preview', 'apt_pp_screen' );
} );

/** The themes that can be previewed: every installed theme except the live one. */
function apt_pp_choices() {
	$live = get_option( 'stylesheet' );
	$out  = array();
	foreach ( wp_get_themes() as $slug => $theme ) {
		if ( $slug !== $live && ! $theme->errors() ) {
			$out[ $slug ] = $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ' (' . $slug . ')';
		}
	}
	return $out;
}

function apt_pp_new_token() {
	return bin2hex( random_bytes( 16 ) );
}

function apt_pp_link( $token ) {
	return add_query_arg( 'apt_preview', $token, home_url( '/' ) );
}

function apt_pp_check() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'apt_pp' );
}

function apt_pp_back( $msg ) {
	wp_safe_redirect( add_query_arg( 'apt_pp_msg', rawurlencode( $msg ), admin_url( 'tools.php?page=apt-private-preview' ) ) );
	exit;
}

add_action( 'admin_post_apt_pp_save', function () {
	apt_pp_check();
	$s       = apt_pp_settings();
	$choices = apt_pp_choices();
	$theme   = isset( $_POST['theme'] ) && is_string( $_POST['theme'] ) ? sanitize_text_field( wp_unslash( $_POST['theme'] ) ) : '';
	if ( '' !== $theme && ! isset( $choices[ $theme ] ) ) {
		apt_pp_back( 'That theme is not available.' );
	}
	$s['theme'] = $theme;
	$s['on']    = ! empty( $_POST['on'] ) && '' !== $theme;
	if ( '' === $s['token'] ) {
		$s['token'] = apt_pp_new_token();
	}
	update_option( APT_PP_OPTION, $s, false );
	apt_pp_back( $s['on'] ? 'Saved. The preview is on.' : 'Saved. The preview is off.' );
} );

add_action( 'admin_post_apt_pp_newlink', function () {
	apt_pp_check();
	$s          = apt_pp_settings();
	$s['token'] = apt_pp_new_token();
	update_option( APT_PP_OPTION, $s, false );
	apt_pp_back( 'New link made. The old link and every browser that used it stopped working.' );
} );

add_action( 'admin_post_apt_pp_browser', function () {
	apt_pp_check();
	$s = apt_pp_settings();
	if ( ! empty( $_POST['off'] ) ) {
		apt_pp_set_cookie( '', time() - DAY_IN_SECONDS );
		apt_pp_back( 'This browser sees the live theme again.' );
	}
	if ( ! $s['on'] || '' === $s['token'] || '' === $s['theme'] ) {
		apt_pp_back( 'Turn the preview on first.' );
	}
	apt_pp_set_cookie( apt_pp_cookie_value( $s['token'] ), time() + APT_PP_DAYS * DAY_IN_SECONDS );
	nocache_headers();
	wp_safe_redirect( add_query_arg( 'apt_pv', (string) random_int( 100000, 999999 ), home_url( '/' ) ) );
	exit;
} );

/** The menus of the preview theme live in that theme's own settings, so they are set here. */
add_action( 'admin_post_apt_pp_menu', function () {
	apt_pp_check();
	$s = apt_pp_settings();
	if ( '' === $s['theme'] || ! isset( apt_pp_choices()[ $s['theme'] ] ) ) {
		apt_pp_back( 'Choose a theme first.' );
	}
	$menu = isset( $_POST['menu'] ) ? absint( $_POST['menu'] ) : 0;
	if ( $menu && ! wp_get_nav_menu_object( $menu ) ) {
		apt_pp_back( 'That menu does not exist.' );
	}
	$key  = 'theme_mods_' . $s['theme'];
	$mods = get_option( $key, array() );
	$mods = is_array( $mods ) ? $mods : array();
	$loc  = isset( $mods['nav_menu_locations'] ) && is_array( $mods['nav_menu_locations'] ) ? $mods['nav_menu_locations'] : array();
	if ( $menu ) {
		$loc['primary'] = $menu;
	} else {
		unset( $loc['primary'] );
	}
	$mods['nav_menu_locations'] = $loc;
	update_option( $key, $mods );
	apt_pp_back( 'Menu saved for the preview theme.' );
} );

function apt_pp_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s       = apt_pp_settings();
	$choices = apt_pp_choices();
	$post    = esc_url( admin_url( 'admin-post.php' ) );
	$msg     = isset( $_GET['apt_pp_msg'] ) && is_string( $_GET['apt_pp_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['apt_pp_msg'] ) ) : '';
	$here    = apt_pp_cookie_ok( $s );
	echo '<div class="wrap"><h1>Private preview</h1>';
	if ( '' !== $msg ) {
		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<p>Pick a theme that is already installed. Only people who open the private link below see it. Everyone else keeps seeing the live theme, and nothing on the live site changes.</p>';
	echo '<p><strong>Now:</strong> ' . ( $s['on'] ? 'the preview is <span style="color:#00a32a">on</span>' : 'the preview is <span style="color:#b32d2e">off</span>' ) . '. This browser ' . ( $here ? 'is seeing the preview theme.' : 'is seeing the live theme.' ) . '</p>';

	echo '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="apt_pp_save">';
	wp_nonce_field( 'apt_pp' );
	echo '<table class="form-table"><tr><th>Theme to preview</th><td><select name="theme"><option value="">Choose a theme</option>';
	foreach ( $choices as $slug => $label ) {
		echo '<option value="' . esc_attr( $slug ) . '"' . selected( $s['theme'], $slug, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></td></tr><tr><th>Preview</th><td><label><input type="checkbox" name="on" value="1"' . checked( $s['on'], true, false ) . '> Switched on</label></td></tr></table>';
	submit_button( 'Save' );
	echo '</form>';

	if ( $s['on'] && '' !== $s['token'] ) {
		echo '<h2>The private link</h2><p>Anyone holding this link can see the preview, so share it only with people who should. It works for ' . (int) APT_PP_DAYS . ' days in each browser.</p>';
		echo '<p><input type="text" readonly class="large-text code" value="' . esc_attr( apt_pp_link( $s['token'] ) ) . '" onclick="this.select()"></p>';
		echo '<form method="post" action="' . $post . '" style="display:inline"><input type="hidden" name="action" value="apt_pp_newlink">';
		wp_nonce_field( 'apt_pp' );
		submit_button( 'Make a new link (the old one stops working)', 'secondary', 'submit', false );
		echo '</form>';

		echo '<h2>This browser</h2><form method="post" action="' . $post . '" style="display:inline"><input type="hidden" name="action" value="apt_pp_browser">';
		wp_nonce_field( 'apt_pp' );
		submit_button( 'See the preview in this browser', 'primary', 'submit', false );
		echo ' ';
		submit_button( 'Back to the live theme', 'secondary', 'off', false );
		echo '</form>';
	}

	if ( '' !== $s['theme'] && isset( $choices[ $s['theme'] ] ) ) {
		$mods = get_option( 'theme_mods_' . $s['theme'], array() );
		$cur  = isset( $mods['nav_menu_locations']['primary'] ) ? (int) $mods['nav_menu_locations']['primary'] : 0;
		echo '<h2>Menu in the preview theme</h2><p>Each theme remembers its own menus. If the preview shows no menu, choose it here.</p>';
		echo '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="apt_pp_menu">';
		wp_nonce_field( 'apt_pp' );
		echo '<select name="menu"><option value="0">No menu</option>';
		foreach ( wp_get_nav_menus() as $m ) {
			echo '<option value="' . (int) $m->term_id . '"' . selected( $cur, (int) $m->term_id, false ) . '>' . esc_html( $m->name ) . '</option>';
		}
		echo '</select> ';
		submit_button( 'Save menu', 'secondary', 'submit', false );
		echo '</form>';
	}
	echo '</div>';
}

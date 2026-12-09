<?php
/**
 * Plugin Name:       APT News Cache
 * Description:       Page cache for the News list (/news-2/, its numbered pages and its filter links), so crawlers and visitors get a stored copy in milliseconds instead of a 1 to 2 second WordPress run. Clear it from the admin bar.
 * Version:           1.0.0
 * Requires at least: 5.5
 * Requires PHP:      7.4
 * Author:            ASEAN Plus Three website
 * License:           GPL-2.0-or-later
 * Text Domain:       apt-news-cache
 */

/**
 * Page cache for the News list (/news-2/, its numbered pages and its filter links).
 *
 * Why: every visit to a News page runs WordPress in full (1 to 2 seconds of PHP
 * on the live site), and crawlers (search engines, AI) request thousands of
 * them: /news-2/page/40/, /news-2/?pillar=ec&level=summit&yr=2019 and so on.
 * Each cached page is served in a few milliseconds, before most of the theme,
 * the query and the template load.
 *
 * What is cached: only the News list for visitors who are not logged in:
 * GET or HEAD, no login, password or comment cookie, and only the known
 * filter parameters (pillar, level, yr; utm_*, fbclid, gclid are ignored).
 * Anything else, any answer other than 200, and any answer that sets a
 * cookie, is never cached.
 *
 * When it is cleared: on its own whenever a post, page, category, menu, image
 * or relevant setting changes, when the theme or a plugin changes, when the
 * theme's templates change on disk (the files that make up the page are part
 * of the cache key), and after APT_NEWS_CACHE_TTL. Editors can clear it from
 * the admin bar ("Clear News cache"); in a terminal: wp eval 'apt_nc_purge();'
 *
 * Switch it off: define( 'APT_NEWS_CACHE', false ); in wp-config.php.
 * Files: wp-content/cache/apt-news/ (gzip, safe to delete at any time).
 *
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'APT_NEWS_CACHE' ) ) {
	define( 'APT_NEWS_CACHE', true );
}
if ( ! defined( 'APT_NEWS_CACHE_TTL' ) ) {
	define( 'APT_NEWS_CACHE_TTL', 6 * HOUR_IN_SECONDS ); // longest a page is kept
}
if ( ! defined( 'APT_NEWS_CACHE_MAX_FILES' ) ) {
	define( 'APT_NEWS_CACHE_MAX_FILES', 4000 ); // about 12 KB each, so under 50 MB
}
if ( ! defined( 'APT_NEWS_CACHE_MAX_AGE' ) ) {
	define( 'APT_NEWS_CACHE_MAX_AGE', 300 ); // Cache-Control max-age (seconds) for browsers and the firewall; 0 sends none
}

/** Folder of the cached pages. */
function apt_nc_dir() {
	return WP_CONTENT_DIR . '/cache/apt-news';
}

/** Changes whenever the files that make up the News page change (a deploy). */
function apt_nc_signature() {
	static $sig = null;
	if ( null === $sig ) {
		$t    = WP_CONTENT_DIR . '/themes/' . get_option( 'template' ); // the theme is not set up yet when this runs
		$bits = array( isset( $GLOBALS['wp_version'] ) ? $GLOBALS['wp_version'] : '' );
		foreach ( array( 'functions.php', 'header.php', 'footer.php', 'style.css', 'page-news-2.php', 'inc/news-page.php', 'assets/css/apt-design.css', 'assets/js/apt-nav.js' ) as $f ) {
			$bits[] = (int) @filemtime( $t . '/' . $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$sig = md5( implode( '|', $bits ) );
	}
	return $sig;
}

/**
 * The request as a cacheable News page, or null.
 *
 * @return array{key:string,file:string}|null
 */
function apt_nc_request() {
	static $r = false;
	if ( false !== $r ) {
		return $r;
	}
	$r = null;
	if ( ! APT_NEWS_CACHE || defined( 'WP_CLI' ) || defined( 'DOING_CRON' ) || defined( 'DOING_AJAX' ) || defined( 'REST_REQUEST' ) ) {
		return $r;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '';
	if ( 'GET' !== $method && 'HEAD' !== $method ) {
		return $r;
	}
	foreach ( array_keys( $_COOKIE ) as $name ) {
		if ( 0 === strpos( $name, 'wordpress_logged_in_' ) || 0 === strpos( $name, 'wordpress_sec_' ) || 0 === strpos( $name, 'wp-postpass_' ) || 0 === strpos( $name, 'comment_author_' ) ) {
			return $r; // logged in, or a password or comment cookie: never cached
		}
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$base = (string) wp_parse_url( home_url( '/news-2/' ), PHP_URL_PATH );
	if ( '' === $base || ! preg_match( '#^' . preg_quote( $base, '#' ) . '(?:page/[1-9][0-9]{0,3}/)?$#', $path ) ) {
		return $r;
	}
	$query = array();
	parse_str( (string) wp_parse_url( $uri, PHP_URL_QUERY ), $query );
	$filters = array();
	foreach ( $query as $k => $v ) {
		if ( 0 === strpos( $k, 'utm_' ) || in_array( $k, array( 'fbclid', 'gclid', 'msclkid' ), true ) ) {
			continue; // tracking: the page does not change
		}
		if ( ! is_string( $v ) ) {
			return $r;
		}
		if ( 'pillar' === $k && in_array( $v, array( 'ps', 'ec', 'sc' ), true ) ) {
			$filters[ $k ] = $v;
		} elseif ( 'level' === $k && in_array( $v, array( 'summit', 'ministerial', 'others' ), true ) ) {
			$filters[ $k ] = $v;
		} elseif ( 'yr' === $k && preg_match( '/^(19|20)[0-9]{2}$/', $v ) ) {
			$filters[ $k ] = $v;
		} else {
			return $r; // anything else is not cached
		}
	}
	ksort( $filters );
	$key = md5( home_url() . '|' . $path . '|' . http_build_query( $filters ) . '|' . apt_nc_signature() );
	$r   = array( 'key' => $key, 'file' => apt_nc_dir() . '/' . $key . '.html.gz' );
	return $r;
}

/** When the cache was last cleared (a pages older than this is out of date). */
function apt_nc_version_time() {
	return (int) @filemtime( apt_nc_dir() . '/version' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
}

/** Clear the cache: every page cached before now counts as out of date. */
function apt_nc_purge() {
	$dir = apt_nc_dir();
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	@touch( $dir . '/version' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
}

/** Send a cached page and stop, if there is a good one for this request. */
function apt_nc_serve() {
	$r = apt_nc_request();
	if ( ! $r || ! is_file( $r['file'] ) ) {
		return;
	}
	$mtime = (int) filemtime( $r['file'] );
	$state = '';
	if ( $mtime > apt_nc_version_time() && ( time() - $mtime ) < APT_NEWS_CACHE_TTL ) {
		$state = 'HIT';
	} else {
		$lock = $r['file'] . '.lock'; // another request is making a new copy: serve the old one meanwhile
		if ( is_file( $lock ) && ( time() - (int) filemtime( $lock ) ) < 60 ) {
			$state = 'STALE';
		}
	}
	if ( '' === $state ) {
		return;
	}
	$raw  = file_get_contents( $r['file'] );
	$html = false === $raw ? false : @gzdecode( $raw ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! is_string( $html ) || strlen( $html ) < 500 ) {
		return;
	}
	$etag = '"' . md5( $mtime . '-' . strlen( $raw ) ) . '"';
	header( 'X-APT-Cache: ' . $state );
	header( 'ETag: ' . $etag );
	header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $mtime ) . ' GMT' );
	if ( APT_NEWS_CACHE_MAX_AGE > 0 ) {
		header( 'Cache-Control: public, max-age=' . (int) APT_NEWS_CACHE_MAX_AGE );
	}
	if ( isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) && trim( (string) $_SERVER['HTTP_IF_NONE_MATCH'] ) === $etag ) {
		status_header( 304 );
		exit;
	}
	status_header( 200 );
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'Content-Length: ' . strlen( $html ) );
	if ( 'HEAD' !== $_SERVER['REQUEST_METHOD'] ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- the page as it was sent before
	}
	exit;
}

/** Save the finished page (output-buffer callback). */
function apt_nc_store( $html ) {
	$r = apt_nc_request();
	if ( ! $r ) {
		return $html;
	}
	@unlink( $r['file'] . '.lock' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	// Only a list with at least one item: a page number past the end (/news-2/page/9999/)
	// answers 200 with an empty list, and must not fill the cache.
	if ( 200 !== (int) http_response_code() || strlen( $html ) < 2000 || false === strpos( $html, '</html>' ) || false === strpos( $html, '<article' ) ) {
		return $html;
	}
	foreach ( headers_list() as $h ) {
		if ( 0 === stripos( $h, 'Set-Cookie:' ) ) {
			return $html; // a page that sets a cookie is not the same for everyone
		}
	}
	$dir = apt_nc_dir();
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		@file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	}
	if ( ! is_dir( $dir ) || ! is_writable( $dir ) ) {
		return $html;
	}
	$files = glob( $dir . '/*.html.gz' );
	if ( is_array( $files ) && count( $files ) >= APT_NEWS_CACHE_MAX_FILES ) {
		$ver = apt_nc_version_time();
		foreach ( $files as $f ) {
			if ( (int) filemtime( $f ) <= $ver || ( time() - (int) filemtime( $f ) ) >= APT_NEWS_CACHE_TTL ) {
				@unlink( $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			}
		}
		$files = glob( $dir . '/*.html.gz' );
		if ( is_array( $files ) && count( $files ) >= APT_NEWS_CACHE_MAX_FILES ) {
			return $html; // full of current pages: do not add more
		}
	}
	$tmp = $r['file'] . '.' . uniqid( '', true ) . '.tmp';
	if ( false !== @file_put_contents( $tmp, gzencode( $html, 6 ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
		@rename( $tmp, $r['file'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	}
	return $html;
}

// Not cached yet: mark the request, and keep a copy of the page when it is done.
add_action( 'template_redirect', function () {
	$r = apt_nc_request();
	if ( ! $r || is_404() || ! ( is_page( 'news-2' ) || is_page_template( 'page-news-2.php' ) ) ) {
		return;
	}
	header( 'X-APT-Cache: MISS' );
	if ( APT_NEWS_CACHE_MAX_AGE > 0 ) {
		header( 'Cache-Control: public, max-age=' . (int) APT_NEWS_CACHE_MAX_AGE );
	}
	if ( is_dir( apt_nc_dir() ) ) {
		@file_put_contents( $r['file'] . '.lock', (string) time() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
	}
	ob_start( 'apt_nc_store' );
}, 1 );

// Clear on any change that can alter the list or the page around it.
foreach ( array( 'deleted_post', 'trashed_post', 'edit_attachment', 'add_attachment', 'delete_attachment', 'edited_term', 'created_term', 'delete_term', 'set_object_terms', 'wp_update_nav_menu', 'after_switch_theme', 'customize_save_after', 'activated_plugin', 'deactivated_plugin' ) as $apt_nc_hook ) {
	add_action( $apt_nc_hook, 'apt_nc_purge' );
}
add_action( 'save_post', function ( $post_id ) {
	if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
		apt_nc_purge();
	}
} );
add_action( 'transition_post_status', function ( $new, $old ) {
	if ( $new !== $old ) {
		apt_nc_purge();
	}
}, 10, 2 );
add_action( 'upgrader_process_complete', 'apt_nc_purge' );
add_action( 'updated_option', function ( $option ) {
	if ( in_array( $option, array( 'blogname', 'blogdescription', 'home', 'siteurl', 'page_on_front', 'show_on_front', 'permalink_structure', 'category_base', 'WPLANG' ), true ) ) {
		apt_nc_purge();
	}
} );

// "Clear News cache" in the admin bar, for editors.
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! APT_NEWS_CACHE || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$bar->add_node( array(
		'id'    => 'apt-clear-news-cache',
		'title' => esc_html__( 'Clear News cache', 'akseki-vi' ),
		'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=apt_clear_news_cache' ), 'apt_clear_news_cache' ),
	) );
}, 100 );
add_action( 'admin_post_apt_clear_news_cache', function () {
	if ( ! current_user_can( 'edit_others_posts' ) || ! check_admin_referer( 'apt_clear_news_cache' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'akseki-vi' ), '', array( 'response' => 403 ) );
	}
	apt_nc_purge();
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
} );

apt_nc_serve(); // runs as soon as the plugin loads, before later plugins and the theme: a cached page is sent here

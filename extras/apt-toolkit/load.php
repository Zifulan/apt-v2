<?php
/**
 * APT Toolkit: loads the modules. Used by the plugin (apt-toolkit.php) and,
 * while the plugin isn't installed, by the apt-v2 theme from its own copy in
 * extras/apt-toolkit/, so the site works either way.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The modules, each with a function it defines. A module whose function
 * already exists was loaded by an older theme that still carries it, and is
 * skipped instead of loaded twice (which would stop the site).
 */
function apt_toolkit_modules() {
	return array(
		'limited-access-files' => 'apt_limited_write_htaccess', // Limited Access files and documents page
		'members'              => 'apt_mem_docs_page',          // Members: accounts, requests, access log
		'agreed-language'      => 'apt_alf_run',                // Agreed Language finder and its index
		'source-watch'         => 'apt_sw_check',               // Posts → Source watch
		'redirects'            => 'apt_rd_may_write',           // Tools → Redirects and the 404 log
		'agenda-import'        => 'apt_ai_read_xlsx',           // Posts → Import agenda; Locations: Country
		'indexing'             => 'apt_is_thin_page',           // keep thin pages out of Google
		'site-watch'           => 'apt_swt_run',                // Tools → Site watch: what Google sees, file changes, uploads lock
		'error-log'            => 'apt_el_file',                // Tools → PHP error log: read and empty it without a terminal
		'overview-links'       => 'apt_ovl_suggest_page',       // Pages → Overview links: link meetings and documents, check links, compare a new PDF
	);
}

/** Load the PDF reader and every module. $dir: this folder; $url: its web address. */
function apt_toolkit_load( $dir, $url ) {
	if ( defined( 'APT_TOOLKIT_LOADED' ) ) {
		return;
	}
	define( 'APT_TOOLKIT_LOADED', true );
	define( 'APT_TOOLKIT_DIR', $dir );
	define( 'APT_TOOLKIT_URL', trailingslashit( $url ) );

	require_once $dir . '/lib/autoload.php';

	foreach ( apt_toolkit_modules() as $module => $marker ) {
		$file = $dir . '/modules/' . $module . '.php';
		// A module file not uploaded (yet) is skipped, never a site-wide error.
		if ( ! function_exists( $marker ) && is_file( $file ) ) {
			require_once $file;
		}
	}

	// Run from the theme's copy: the jobs stop when the theme is switched off.
	// (The plugin stops them when it is deactivated instead.)
	if ( ! defined( 'APT_TOOLKIT_VERSION' ) ) {
		add_action( 'switch_theme', 'apt_toolkit_clear_schedules' );
	}

	add_action(
		'wp_enqueue_scripts',
		function () {
			$file = APT_TOOLKIT_DIR . '/assets/apt-toolkit.css';
			wp_enqueue_style( 'apt-toolkit', APT_TOOLKIT_URL . 'assets/apt-toolkit.css', wp_style_is( 'apt-design', 'registered' ) ? array( 'apt-design' ) : array(), (string) filemtime( $file ) );
		},
		20
	);
}

/** Stop the toolkit's scheduled jobs (when the plugin is switched off). */
function apt_toolkit_clear_schedules() {
	foreach ( array( 'apt_source_watch_check', 'apt_mem_daily', 'apt_alf_cron' ) as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}
}

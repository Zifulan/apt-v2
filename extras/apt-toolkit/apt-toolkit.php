<?php
/**
 * Plugin Name:       APT Toolkit
 * Description:       The ASEAN Plus Three site's tools: Members and Limited Access, the Agreed Language finder, Briefing pack, Source watch, Redirects, Import agenda and the indexing rules. Keeps working if the theme changes.
 * Version:           1.4.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            ASEAN Plus Three website
 * License:           GPL-2.0-or-later
 * Text Domain:       akseki-vi
 *
 * The modules are in modules/, the PDF reader in lib/. See README.md.
 *
 * Moving from the theme: install and activate this plugin first, then update
 * the theme. Either order is safe: while the old theme still carries a
 * module, that module is skipped here; the new theme leaves everything to
 * the plugin. Settings, members, the access log, the paragraph index and the
 * redirects stay in the database and carry on as they were.
 */

defined( 'ABSPATH' ) || exit;

define( 'APT_TOOLKIT_VERSION', '1.4.0' );

// On the request that activates the plugin, the theme's copy may already be
// loaded; it is used until the next page load.
if ( ! function_exists( 'apt_toolkit_load' ) ) {
	require_once __DIR__ . '/load.php';
}

// After the theme's functions.php, so a theme that still carries a module
// is seen and that module is not loaded twice.
add_action(
	'after_setup_theme',
	function () {
		apt_toolkit_load( __DIR__, plugin_dir_url( __FILE__ ) );
	},
	0
);

register_deactivation_hook( __FILE__, 'apt_toolkit_clear_schedules' );

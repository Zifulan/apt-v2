<?php
/**
 * Plugin Name: APT Theme Download
 * Description: Tools, Download a theme: gives administrators a zip of any installed theme, for people who cannot reach the hosting file manager. Read-only; it changes nothing on the site.
 * Version: 1.0.0
 * Author: APT website
 *
 * Safety: only users who can manage options; only themes WordPress itself
 * lists (the name is checked against that list, never used as a path); a
 * nonce for each download; symbolic links, version-control folders and log
 * files are left out of the zip.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** File and folder names never put in the zip. */
function apt_td_skipped( $name ) {
	return in_array( $name, array( '.git', '.svn', 'node_modules', 'error_log', '.DS_Store' ), true ) || '.log' === substr( $name, -4 );
}

/**
 * Build a zip of one installed theme in the temporary folder.
 *
 * @param string $slug A key of wp_get_themes().
 * @return string|WP_Error Path of the zip file.
 */
function apt_td_build_zip( $slug ) {
	$themes = wp_get_themes();
	if ( ! is_string( $slug ) || ! isset( $themes[ $slug ] ) ) {
		return new WP_Error( 'apt_td_theme', __( 'That theme is not installed.', 'apt-td' ) );
	}
	$dir = realpath( $themes[ $slug ]->get_stylesheet_directory() );
	if ( ! $dir || ! is_dir( $dir ) ) {
		return new WP_Error( 'apt_td_dir', __( 'The theme folder could not be read.', 'apt-td' ) );
	}
	$tmp = wp_tempnam( $slug . '.zip' );
	if ( ! $tmp ) {
		return new WP_Error( 'apt_td_tmp', __( 'No temporary file could be made.', 'apt-td' ) );
	}
	$files = array();
	$it    = new RecursiveIteratorIterator(
		new RecursiveCallbackFilterIterator(
			new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
			function ( $cur ) {
				return ! $cur->isLink() && ! apt_td_skipped( $cur->getFilename() );
			}
		),
		RecursiveIteratorIterator::SELF_FIRST
	);
	foreach ( $it as $f ) {
		if ( $f->isFile() ) {
			$files[ $slug . '/' . ltrim( str_replace( '\\', '/', substr( $f->getPathname(), strlen( $dir ) ) ), '/' ) ] = $f->getPathname();
		}
	}
	if ( ! $files ) {
		@unlink( $tmp );
		return new WP_Error( 'apt_td_empty', __( 'The theme folder has no files.', 'apt-td' ) );
	}
	if ( class_exists( 'ZipArchive' ) ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
			@unlink( $tmp );
			return new WP_Error( 'apt_td_zip', __( 'The zip could not be created.', 'apt-td' ) );
		}
		foreach ( $files as $name => $path ) {
			$zip->addFile( $path, $name );
		}
		$zip->close();
	} else {
		require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
		$zip = new PclZip( $tmp );
		if ( 0 === $zip->create( array_values( $files ), PCLZIP_OPT_REMOVE_PATH, dirname( $dir ) ) ) {
			@unlink( $tmp );
			return new WP_Error( 'apt_td_zip', __( 'The zip could not be created.', 'apt-td' ) );
		}
	}
	return $tmp;
}

add_action( 'admin_menu', function () {
	add_management_page( __( 'Download a theme', 'apt-td' ), __( 'Download a theme', 'apt-td' ), 'manage_options', 'apt-theme-download', 'apt_td_page' );
} );

function apt_td_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>' . esc_html__( 'Download a theme', 'apt-td' ) . '</h1>';
	echo '<p>' . esc_html__( 'Downloads an installed theme as a zip file. Nothing on the site is changed.', 'apt-td' ) . '</p>';
	echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>' . esc_html__( 'Theme', 'apt-td' ) . '</th><th>' . esc_html__( 'Folder', 'apt-td' ) . '</th><th></th></tr></thead><tbody>';
	foreach ( wp_get_themes() as $slug => $theme ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=apt_td_download&theme=' . rawurlencode( $slug ) ), 'apt_td_' . $slug );
		echo '<tr><td>' . esc_html( $theme->get( 'Name' ) ) . '</td><td><code>' . esc_html( $slug ) . '</code></td><td><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Download zip', 'apt-td' ) . '</a></td></tr>';
	}
	echo '</tbody></table></div>';
}

add_action( 'admin_post_apt_td_download', function () {
	$slug = isset( $_GET['theme'] ) ? sanitize_text_field( wp_unslash( $_GET['theme'] ) ) : '';
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'apt_td_' . $slug ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'apt-td' ), '', array( 'response' => 403 ) );
	}
	$zip = apt_td_build_zip( $slug );
	if ( is_wp_error( $zip ) ) {
		wp_die( esc_html( $zip->get_error_message() ) );
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $slug ) . '.zip"' );
	header( 'Content-Length: ' . filesize( $zip ) );
	readfile( $zip );
	@unlink( $zip );
	exit;
} );

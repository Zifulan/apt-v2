<?php
/**
 * Plugin Name: APT Old Theme Patch
 * Description: Tools, Old theme patch: applies the fixes to the akseki-apt-improvement theme in place (no theme upload), with a backup of every file it changes and a one-click restore.
 * Version: 1.3.0
 * Author: APT website
 *
 * Safety: it only touches the files listed in manifest.php, in that one theme
 * folder. A file is replaced only when it is byte-for-byte the original the
 * patch was made for (its sha256 is checked); a file you have changed yourself
 * is skipped and reported. Each replaced file is copied to
 * uploads/apt-old-theme-backup/ first. Administrators only, with a nonce.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_OTP_THEME = 'akseki-apt-improvement';

/** The files of the patch: path => array( original sha256 or null, patched sha256, earlier patched versions' sha256 list ). */
function apt_otp_manifest() {
	return include __DIR__ . '/manifest.php';
}

function apt_otp_theme_dir() {
	return trailingslashit( get_theme_root() ) . APT_OTP_THEME . '/';
}

function apt_otp_backup_dir() {
	$u = wp_upload_dir();
	return trailingslashit( $u['basedir'] ) . 'apt-old-theme-backup/';
}

/** A relative path from the manifest is always a plain path inside the theme. */
function apt_otp_safe_rel( $rel ) {
	return is_string( $rel ) && '' !== $rel && false === strpos( $rel, '..' ) && '/' !== $rel[0] && false === strpos( $rel, "\0" );
}

/**
 * State of every file of the patch.
 *
 * @return array path => 'original' | 'new' | 'older' | 'patched' | 'changed' | 'unwritable'
 */
function apt_otp_status() {
	$dir = apt_otp_theme_dir();
	$out = array();
	if ( ! is_dir( $dir ) ) {
		return $out;
	}
	foreach ( apt_otp_manifest() as $rel => $h ) {
		if ( ! apt_otp_safe_rel( $rel ) ) {
			continue;
		}
		$t = $dir . $rel;
		if ( ! file_exists( $t ) ) {
			$out[ $rel ] = null === $h[0] ? 'new' : 'changed';
			continue;
		}
		$sha = hash_file( 'sha256', $t );
		if ( $sha === $h[1] ) {
			$out[ $rel ] = 'patched';
		} elseif ( ( null !== $h[0] && $sha === $h[0] ) || ( ! empty( $h[2] ) && in_array( $sha, $h[2], true ) ) ) {
			$w = is_writable( $t ) && is_writable( dirname( $t ) );
			$out[ $rel ] = ! $w ? 'unwritable' : ( $sha === $h[0] ? 'original' : 'older' );
		} else {
			$out[ $rel ] = 'changed';
		}
	}
	return $out;
}

function apt_otp_write( $target, $content ) {
	$dir = dirname( $target );
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	$tmp = $target . '.apt-new';
	if ( false === file_put_contents( $tmp, $content ) ) {
		@unlink( $tmp );
		return false;
	}
	if ( ! @rename( $tmp, $target ) ) {
		@unlink( $tmp );
		return false;
	}
	if ( function_exists( 'opcache_invalidate' ) ) {
		@opcache_invalidate( $target, true );
	}
	return true;
}

/** Apply the patch. Returns path => message. */
function apt_otp_apply() {
	$dir = apt_otp_theme_dir();
	$res = array();
	if ( ! is_dir( $dir ) ) {
		return array( '' => 'The theme folder ' . APT_OTP_THEME . ' was not found.' );
	}
	$bk = apt_otp_backup_dir();
	foreach ( apt_otp_status() as $rel => $state ) {
		if ( 'patched' === $state ) {
			$res[ $rel ] = 'already patched';
			continue;
		}
		if ( ! in_array( $state, array( 'original', 'new', 'older' ), true ) ) {
			$res[ $rel ] = 'skipped (' . ( 'changed' === $state ? 'this file is not the original version, so it was left alone' : 'the file is not writable' ) . ')';
			continue;
		}
		$src = __DIR__ . '/payload/' . $rel;
		$t   = $dir . $rel;
		if ( 'original' === $state ) {
			$b = $bk . $rel . '.bak';
			if ( ! wp_mkdir_p( dirname( $b ) ) ) {
				$res[ $rel ] = 'skipped (no place for the backup)';
				continue;
			}
			if ( ! is_file( $bk . '.htaccess' ) ) {
				file_put_contents( $bk . '.htaccess', "Require all denied\nDeny from all\n" );
				file_put_contents( $bk . 'index.php', "<?php // silence\n" );
			}
			if ( ! @copy( $t, $b ) ) {
				$res[ $rel ] = 'skipped (the backup could not be made)';
				continue;
			}
		}
		$res[ $rel ] = apt_otp_write( $t, file_get_contents( $src ) ) ? ( 'new' === $state ? 'added' : 'patched' ) : 'FAILED (not writable)';
	}
	return $res;
}

/** Put the backed-up originals back and remove the files the patch added. */
function apt_otp_restore() {
	$dir = apt_otp_theme_dir();
	$bk  = apt_otp_backup_dir();
	$res = array();
	foreach ( apt_otp_manifest() as $rel => $h ) {
		if ( ! apt_otp_safe_rel( $rel ) || ! file_exists( $dir . $rel ) ) {
			continue;
		}
		$cur = hash_file( 'sha256', $dir . $rel );
		if ( $cur !== $h[1] && ! in_array( $cur, isset( $h[2] ) ? $h[2] : array(), true ) ) {
			continue;
		}
		if ( null === $h[0] ) {
			$res[ $rel ] = @unlink( $dir . $rel ) ? 'removed' : 'FAILED';
		} elseif ( is_file( $bk . $rel . '.bak' ) && hash_file( 'sha256', $bk . $rel . '.bak' ) === $h[0] ) {
			$res[ $rel ] = apt_otp_write( $dir . $rel, file_get_contents( $bk . $rel . '.bak' ) ) ? 'restored' : 'FAILED';
		} else {
			$res[ $rel ] = 'no backup found';
		}
	}
	return $res;
}

/** The two unused 11 to 37 MB background images: removed only on request. */
function apt_otp_big_images() {
	$out = array();
	foreach ( array( 'img/mbold.png', 'img/mboldd.png' ) as $rel ) {
		if ( is_file( apt_otp_theme_dir() . $rel ) ) {
			$out[] = $rel;
		}
	}
	return $out;
}

add_action( 'admin_menu', function () {
	add_management_page( 'Old theme patch', 'Old theme patch', 'manage_options', 'apt-old-theme-patch', 'apt_otp_page' );
} );

function apt_otp_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = get_transient( 'apt_otp_msg_' . get_current_user_id() );
	delete_transient( 'apt_otp_msg_' . get_current_user_id() );
	echo '<div class="wrap"><h1>Old theme patch</h1>';
	if ( is_array( $msg ) ) {
		echo '<div class="notice notice-info"><ul style="margin:.5em 0 .5em 1.2em;list-style:disc">';
		foreach ( $msg as $rel => $m ) {
			echo '<li><code>' . esc_html( $rel ) . '</code> ' . esc_html( $m ) . '</li>';
		}
		echo '</ul></div>';
	}
	if ( ! is_dir( apt_otp_theme_dir() ) ) {
		echo '<p>The theme folder <code>' . esc_html( APT_OTP_THEME ) . '</code> is not installed here.</p></div>';
		return;
	}
	$labels = array(
		'original'   => 'original, ready to patch',
		'older'      => 'an earlier version of this patch, will be updated',
		'new'        => 'new file, will be added',
		'patched'    => 'patched',
		'changed'    => 'a different version: will be left alone',
		'unwritable' => 'not writable by WordPress',
	);
	echo '<p>Applies the fixes to the <strong>' . esc_html( APT_OTP_THEME ) . '</strong> theme where it is, so no theme upload is needed. Each file it replaces is copied to a backup first.</p>';
	echo '<table class="widefat striped" style="max-width:760px"><thead><tr><th>File</th><th>State</th></tr></thead><tbody>';
	foreach ( apt_otp_status() as $rel => $state ) {
		echo '<tr><td><code>' . esc_html( $rel ) . '</code></td><td>' . esc_html( $labels[ $state ] ) . '</td></tr>';
	}
	echo '</tbody></table><p>';
	foreach ( array( 'apply' => array( 'Apply the patch', 'button-primary' ), 'restore' => array( 'Restore the originals', '' ) ) as $do => $b ) {
		echo '<a class="button ' . esc_attr( $b[1] ) . '" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=apt_otp&do=' . $do ), 'apt_otp_' . $do ) ) . '">' . esc_html( $b[0] ) . '</a> ';
	}
	echo '</p>';
	$big = apt_otp_big_images();
	if ( $big ) {
		echo '<hr><p>Two unused background images, <code>' . esc_html( implode( '</code>, <code>', $big ) ) . '</code>, take about 48 MB. They are not used by the theme. Removing them cannot be undone from here.</p><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=apt_otp&do=images' ), 'apt_otp_images' ) ) . '" onclick="return confirm(\'Delete these two image files?\');">Delete the two unused images</a></p>';
	}
	echo '</div>';
}

add_action( 'admin_post_apt_otp', function () {
	$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
	if ( ! in_array( $do, array( 'apply', 'restore', 'images' ), true ) || ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'apt_otp_' . $do ) ) {
		wp_die( 'You are not allowed to do this.', '', array( 'response' => 403 ) );
	}
	if ( 'apply' === $do ) {
		$res = apt_otp_apply();
	} elseif ( 'restore' === $do ) {
		$res = apt_otp_restore();
	} else {
		$res = array();
		foreach ( apt_otp_big_images() as $rel ) {
			$res[ $rel ] = @unlink( apt_otp_theme_dir() . $rel ) ? 'deleted' : 'FAILED';
		}
	}
	set_transient( 'apt_otp_msg_' . get_current_user_id(), $res ? $res : array( '' => 'Nothing to do.' ), 120 );
	wp_safe_redirect( admin_url( 'tools.php?page=apt-old-theme-patch' ) );
	exit;
} );

<?php
/**
 * Plugin Name:       APT Draft Gateway
 * Description:       Lets one approved tool (the APT draft pipeline, a Google Apps Script) create DRAFT statement posts with their PDF attached. It can only create drafts: it cannot publish, edit other posts, change settings or delete anything.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            ASEAN Plus Three website
 * License:           GPL-2.0-or-later
 * Text Domain:       apt-draft-gateway
 *
 * How it is used: see README.md. In short:
 * 1. Activate the plugin: it adds the role "APT Draft Gateway" (read, create
 *    own posts as drafts, upload files; no publishing).
 * 2. Add a user with that role and give it an Application Password.
 * 3. The pipeline sends a PDF and its details to
 *    /wp-json/apt-draft/v1/drafts. A draft appears under Posts, Drafts, with
 *    the category, date, place and PDF set. A person reviews and publishes it.
 */

defined( 'ABSPATH' ) || exit;

define( 'APT_DG_VERSION', '1.0.0' );
define( 'APT_DG_ROLE', 'apt_drafter' );
define( 'APT_DG_MAX_BYTES', 20 * 1024 * 1024 ); // largest PDF accepted
define( 'APT_DG_HOURLY_LIMIT', 40 );             // most drafts per hour for the account

/** The role: can write and upload, cannot publish. */
function apt_dg_add_role() {
	if ( ! get_role( APT_DG_ROLE ) ) {
		add_role( APT_DG_ROLE, 'APT Draft Gateway', array(
			'read'         => true,
			'edit_posts'   => true,  // create and edit its own drafts
			'upload_files' => true,  // attach the PDF
		) );
	}
}
register_activation_hook( __FILE__, 'apt_dg_add_role' );
add_action( 'init', 'apt_dg_add_role' );

/** Only an account with the draft role may use the gateway. */
function apt_dg_permission() {
	$user = wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return new WP_Error( 'apt_dg_auth', 'Authentication is required.', array( 'status' => 401 ) );
	}
	$allowed = in_array( APT_DG_ROLE, (array) $user->roles, true ) && current_user_can( 'edit_posts' ) && current_user_can( 'upload_files' );
	if ( ! apply_filters( 'apt_dg_user_allowed', $allowed, $user ) ) {
		return new WP_Error( 'apt_dg_forbidden', 'This account is not an APT Draft Gateway account.', array( 'status' => 403 ) );
	}
	return true;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'apt-draft/v1', '/health', array(
		'methods'             => 'GET',
		'callback'            => function () {
			return array( 'ok' => true, 'version' => APT_DG_VERSION, 'user' => wp_get_current_user()->user_login, 'max_pdf_mb' => APT_DG_MAX_BYTES / 1048576 );
		},
		'permission_callback' => 'apt_dg_permission',
	) );
	register_rest_route( 'apt-draft/v1', '/drafts', array(
		'methods'             => 'POST',
		'callback'            => 'apt_dg_create',
		'permission_callback' => 'apt_dg_permission',
	) );
} );

/** An error in the shape the REST API uses. */
function apt_dg_error( $code, $message, $status = 400, $extra = array() ) {
	return new WP_Error( $code, $message, array_merge( array( 'status' => $status ), $extra ) );
}

/** POST /wp-json/apt-draft/v1/drafts : multipart with "meta" (JSON text) and "pdf" (file). */
function apt_dg_create( WP_REST_Request $req ) {
	$user_id = get_current_user_id();

	$rate_key = 'apt_dg_rate_' . $user_id;
	if ( (int) get_transient( $rate_key ) >= APT_DG_HOURLY_LIMIT ) {
		return apt_dg_error( 'apt_dg_rate', 'Too many drafts this hour. Try again later.', 429 );
	}

	$meta = json_decode( (string) $req->get_param( 'meta' ), true );
	if ( ! is_array( $meta ) ) {
		return apt_dg_error( 'apt_dg_meta', 'The "meta" field must be JSON.' );
	}

	// ---- the PDF
	$files = $req->get_file_params();
	$pdf   = isset( $files['pdf'] ) && is_array( $files['pdf'] ) ? $files['pdf'] : null;
	if ( ! $pdf || ! empty( $pdf['error'] ) || empty( $pdf['tmp_name'] ) || ! is_file( $pdf['tmp_name'] ) ) {
		return apt_dg_error( 'apt_dg_pdf', 'A PDF file is required in the "pdf" field.' );
	}
	if ( (int) filesize( $pdf['tmp_name'] ) > APT_DG_MAX_BYTES || (int) filesize( $pdf['tmp_name'] ) < 100 ) {
		return apt_dg_error( 'apt_dg_size', 'The PDF is empty or larger than ' . ( APT_DG_MAX_BYTES / 1048576 ) . ' MB.', 413 );
	}
	$head = (string) file_get_contents( $pdf['tmp_name'], false, null, 0, 5 );
	if ( '%PDF-' !== $head ) {
		return apt_dg_error( 'apt_dg_notpdf', 'The file is not a real PDF.', 415 );
	}
	$original = isset( $pdf['name'] ) ? sanitize_file_name( wp_basename( (string) $pdf['name'] ) ) : 'statement.pdf';
	if ( ! preg_match( '/\.pdf$/i', $original ) ) {
		$original .= '.pdf';
	}

	// ---- the details (every value is cleaned here; nothing is trusted as sent)
	$title = isset( $meta['title'] ) ? trim( wp_strip_all_tags( (string) $meta['title'] ) ) : '';
	if ( '' === $title || mb_strlen( $title ) > 300 ) {
		return apt_dg_error( 'apt_dg_title', 'A title of 1 to 300 characters is required.' );
	}
	$cat_id = isset( $meta['category_id'] ) ? (int) $meta['category_id'] : 0;
	$term   = $cat_id ? get_term( $cat_id, 'category' ) : null;
	if ( ! $term || is_wp_error( $term ) ) {
		return apt_dg_error( 'apt_dg_category', 'The category does not exist.' );
	}
	$date = isset( $meta['date'] ) ? (string) $meta['date'] : '';
	if ( '' !== $date ) {
		$ok = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
		if ( ! $ok ) {
			return apt_dg_error( 'apt_dg_date', 'The date must be YYYY-MM-DD.' );
		}
		$post_date = $date . ' 12:00:00'; // noon, so time zones never move the day
	} else {
		$post_date = current_time( 'mysql' );
	}
	$short   = isset( $meta['short_name'] ) ? trim( wp_strip_all_tags( (string) $meta['short_name'] ) ) : '';
	$city    = isset( $meta['place_city'] ) ? trim( wp_strip_all_tags( (string) $meta['place_city'] ) ) : '';
	$country = isset( $meta['place_country'] ) ? trim( wp_strip_all_tags( (string) $meta['place_country'] ) ) : '';
	$notes   = isset( $meta['notes'] ) && is_array( $meta['notes'] ) ? $meta['notes'] : array();

	// ---- the same PDF twice?
	$sha      = hash_file( 'sha256', $pdf['tmp_name'] );
	$existing = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'meta_key' => '_apt_dg_sha256', 'meta_value' => $sha, 'fields' => 'ids', 'numberposts' => 1, 'suppress_filters' => true ) );
	if ( $existing ) {
		return apt_dg_error( 'apt_dg_duplicate', 'This PDF already has a post.', 409, array( 'existing_post_id' => (int) $existing[0], 'edit_link' => get_edit_post_link( $existing[0], 'raw' ) ) );
	}

	if ( ! empty( $meta['dry_run'] ) || filter_var( $req->get_param( 'dry_run' ), FILTER_VALIDATE_BOOLEAN ) ) { // inside meta, or a form field
		return array( 'ok' => true, 'dry_run' => true, 'would_create' => array( 'title' => $title, 'category' => $term->name, 'date' => $post_date, 'city' => $city, 'country' => $country, 'short_name' => $short, 'pdf' => $original ) );
	}

	// ---- create the draft (always a draft, whatever was asked)
	$post_id = wp_insert_post( array(
		'post_type'     => 'post',
		'post_status'   => 'draft',
		'post_title'    => $title,
		'post_author'   => $user_id,
		'post_date'     => $post_date,
		'post_date_gmt' => get_gmt_from_date( $post_date ), // a fixed date, so publishing keeps the meeting date
		'post_category' => array( $cat_id ),
	), true );
	if ( is_wp_error( $post_id ) ) {
		return apt_dg_error( 'apt_dg_insert', 'The draft could not be created.', 500 );
	}
	$warnings = array();

	if ( '' !== $short ) {
		wp_set_post_tags( $post_id, array( 'SM_' . $short ), true );
	}
	if ( '' !== $city ) {
		if ( taxonomy_exists( 'mec_location' ) ) {
			wp_set_object_terms( $post_id, array( $city ), 'mec_location', false );
			$loc = get_term_by( 'name', $city, 'mec_location' );
			if ( $loc && '' !== $country && '' === (string) get_term_meta( $loc->term_id, 'apt_country', true ) ) {
				if ( function_exists( 'apt_location_countries' ) && isset( apt_location_countries()[ $country ] ) ) {
					update_term_meta( $loc->term_id, 'apt_country', $country );
				} else {
					$warnings[] = 'Country "' . $country . '" is not in the theme\'s list; set it under Posts, Locations if needed.';
				}
			}
		} else {
			update_post_meta( $post_id, 'mec_location', $city ); // the theme reads this when there is no location term
		}
	}

	// ---- attach the PDF (no preview images: they cost time on a shared server)
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	add_filter( 'fallback_intermediate_image_sizes', '__return_empty_array' );
	add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' );
	$att_id = media_handle_sideload( array( 'name' => $original, 'tmp_name' => $pdf['tmp_name'], 'type' => 'application/pdf', 'error' => 0, 'size' => (int) $pdf['size'] ), $post_id, $title );
	remove_filter( 'fallback_intermediate_image_sizes', '__return_empty_array' );
	remove_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' );
	if ( is_wp_error( $att_id ) ) {
		wp_delete_post( $post_id, true );
		return apt_dg_error( 'apt_dg_attach', 'The PDF could not be saved: ' . $att_id->get_error_message(), 500 );
	}
	$url  = wp_get_attachment_url( $att_id );
	$uid  = 'wp-block-file--media-' . wp_generate_uuid4();
	$html = '<!-- wp:file {"id":' . (int) $att_id . ',"href":' . wp_json_encode( $url ) . '} -->' . "\n"
		. '<div class="wp-block-file"><a id="' . esc_attr( $uid ) . '" href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>'
		. '<a href="' . esc_url( $url ) . '" class="wp-block-file__button wp-element-button" download aria-describedby="' . esc_attr( $uid ) . '">Download</a></div>' . "\n"
		. '<!-- /wp:file -->';
	wp_update_post( array( 'ID' => $post_id, 'post_content' => $html ) );

	update_post_meta( $post_id, '_apt_dg_sha256', $sha );
	update_post_meta( $post_id, '_apt_dg_notes', wp_slash( wp_json_encode( array(
		'created'     => gmdate( 'c' ),
		'source_file' => $original,
		'notes'       => $notes,
	) ) ) );

	set_transient( $rate_key, (int) get_transient( $rate_key ) + 1, HOUR_IN_SECONDS );

	return array(
		'ok'            => true,
		'post_id'       => (int) $post_id,
		'attachment_id' => (int) $att_id,
		'edit_link'     => get_edit_post_link( $post_id, 'raw' ),
		'status'        => get_post_status( $post_id ),
		'warnings'      => $warnings,
	);
}

/** On the edit screen of a draft made by the pipeline: what was suggested and why. */
add_action( 'add_meta_boxes_post', function ( $post ) {
	if ( ! get_post_meta( $post->ID, '_apt_dg_notes', true ) ) {
		return;
	}
	add_meta_box( 'apt-dg-notes', 'Draft pipeline notes', function ( $post ) {
		$n = json_decode( (string) get_post_meta( $post->ID, '_apt_dg_notes', true ), true );
		if ( ! is_array( $n ) ) {
			return;
		}
		echo '<p>Created by the draft pipeline on ' . esc_html( (string) ( $n['created'] ?? '' ) ) . ' from <code>' . esc_html( (string) ( $n['source_file'] ?? '' ) ) . '</code>. Check everything before publishing.</p>';
		if ( ! empty( $n['notes'] ) && is_array( $n['notes'] ) ) {
			echo '<table class="widefat striped"><tbody>';
			foreach ( $n['notes'] as $k => $v ) {
				echo '<tr><th style="width:9em">' . esc_html( (string) $k ) . '</th><td>' . esc_html( is_scalar( $v ) ? (string) $v : wp_json_encode( $v ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
	}, 'post', 'normal', 'high' );
} );

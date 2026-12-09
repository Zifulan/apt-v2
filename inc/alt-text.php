<?php
/**
 * Photo descriptions (Tools → Content check, section 10).
 *
 * Lists the images inside posts whose alt text is empty, with a suggested
 * description from the post's short name ("Photo from the 26th AMAF+3").
 * An editor edits the suggestions, ticks the ones to keep and applies them:
 * the alt text is written into the post (a revision is saved, so it can be
 * undone) and into the image in the Media Library when that is empty too.
 * Images that are decoration only can be left empty: untick them.
 *
 * @package apt-v2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_ALT_PER_PAGE = 40;

/** The post's short name for meeting posts, e.g. "26th AMAF+3"; else its title (the home page's rule). */
function apt_alt_post_name( $post_id ) {
	$title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
	if ( ! function_exists( 'akseki_get_ministrial_categories' ) ) {
		return $title;
	}
	$meeting = array_merge(
		(array) akseki_get_ministrial_categories(),
		(array) akseki_get_dg_categories(), (array) akseki_get_wg_categories(), (array) akseki_get_som_categories(),
		(array) akseki_get_othlev_categories(), array( 'summit-level-statements', 'cpr3', 'cpr-level' )
	);
	if ( ! array_intersect( wp_list_pluck( get_the_category( $post_id ), 'slug' ), $meeting ) ) {
		return $title;
	}
	$name = function_exists( 'akseki_get_SM' ) ? (string) akseki_get_SM( $post_id ) : '';
	if ( '' === trim( $name ) && function_exists( 'akseki_get_shortname' ) ) {
		$name = (string) akseki_get_shortname( get_the_title( $post_id ), $post_id, 7 );
	}
	$name = trim( html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' ) );
	return '' !== $name ? $name : $title;
}

/** A suggested description: "Photo from the 26th AMAF+3". */
function apt_alt_suggest( $post_id ) {
	// A summit's statements: the photo is from the summit ("29th APT Summit"), not from the statement's topic.
	$main = function_exists( 'apt_summit_main' ) ? (int) apt_summit_main( $post_id ) : (int) $post_id;
	$name = apt_alt_post_name( $main ? $main : $post_id );
	$the  = preg_match( '/^(the|a|an)\s/i', $name ) ? '' : 'the ';
	return 'Photo from ' . $the . $name;
}

/**
 * Images with empty (or no) alt text in published posts: [ post, n (its
 * place among the post's images), src, attachment ID, suggestion ].
 */
function apt_alt_items() {
	global $wpdb;
	$rows  = $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_content LIKE '%<img%' ORDER BY post_date DESC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read-only scan, admin only
	$items = array();
	foreach ( $rows as $r ) {
		if ( ! preg_match_all( '/<img\b[^>]*>/i', $r->post_content, $m ) ) {
			continue;
		}
		foreach ( $m[0] as $n => $tag ) {
			if ( preg_match( '/\balt\s*=\s*(["\'])\s*\1/i', $tag ) || ! preg_match( '/\balt\s*=/i', $tag ) ) {
				preg_match( '/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $src );
				preg_match( '/\bwp-image-(\d+)/', $tag, $att );
				$items[] = array(
					'post' => (int) $r->ID,
					'n'    => $n,
					'src'  => isset( $src[2] ) ? $src[2] : '',
					'att'  => isset( $att[1] ) ? (int) $att[1] : 0,
					'sug'  => apt_alt_suggest( (int) $r->ID ),
				);
			}
		}
	}
	return $items;
}

/** Write one description into the n-th image of a post's content. */
function apt_alt_set_in_content( $content, $n, $alt ) {
	$i = -1;
	return preg_replace_callback( '/<img\b[^>]*>/i', function ( $m ) use ( &$i, $n, $alt ) {
		$i++;
		if ( $i !== $n ) {
			return $m[0];
		}
		$attr = 'alt="' . esc_attr( $alt ) . '"';
		if ( preg_match( '/\balt\s*=\s*(["\']).*?\1/i', $m[0] ) ) {
			return preg_replace( '/\balt\s*=\s*(["\']).*?\1/i', $attr, $m[0], 1 );
		}
		return preg_replace( '/^<img\b/i', '<img ' . $attr, $m[0], 1 );
	}, $content );
}

/**
 * Apply descriptions: [ post ID => [ n => alt ] ], with the Media Library
 * image for each ([ attachment ID => alt ]). Returns [ done, failed ] counts.
 */
function apt_alt_apply( $by_post, $by_att ) {
	$done   = 0;
	$failed = 0;
	foreach ( $by_post as $post_id => $alts ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			$failed += count( $alts );
			continue;
		}
		$content = $post->post_content;
		foreach ( $alts as $n => $alt ) {
			$content = apt_alt_set_in_content( $content, (int) $n, $alt );
		}
		if ( $content === $post->post_content ) {
			continue;
		}
		$r = wp_update_post( array( 'ID' => $post_id, 'post_content' => wp_slash( $content ) ), true );
		if ( is_wp_error( $r ) || ! $r ) {
			$failed += count( $alts );
		} else {
			$done += count( $alts );
		}
	}
	foreach ( $by_att as $att => $alt ) {
		if ( '' === trim( (string) get_post_meta( $att, '_wp_attachment_image_alt', true ) ) && current_user_can( 'edit_post', $att ) ) {
			update_post_meta( $att, '_wp_attachment_image_alt', $alt );
		}
	}
	return array( $done, $failed );
}

// The "Apply" button.
add_action( 'admin_init', function () {
	if ( empty( $_POST['apt_alt_apply'] ) ) {
		return;
	}
	check_admin_referer( 'apt_alt_apply' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'You cannot edit these posts.', 'akseki-vi' ) );
	}
	$rows    = isset( $_POST['alt'] ) ? (array) wp_unslash( $_POST['alt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each value sanitized below
	$by_post = array();
	$by_att  = array();
	foreach ( $rows as $key => $row ) {
		if ( empty( $row['on'] ) || ! preg_match( '/^(\d+)-(\d+)$/', (string) $key, $k ) ) {
			continue;
		}
		$alt = trim( sanitize_text_field( isset( $row['text'] ) ? $row['text'] : '' ) );
		if ( '' === $alt ) {
			continue;
		}
		$by_post[ (int) $k[1] ][ (int) $k[2] ] = $alt;
		if ( ! empty( $row['att'] ) ) {
			$by_att[ (int) $row['att'] ] = $alt;
		}
	}
	$res = apt_alt_apply( $by_post, $by_att );
	set_transient( 'apt_alt_result_' . get_current_user_id(), $res, 10 * MINUTE_IN_SECONDS );
	$page = isset( $_POST['alt_page'] ) ? max( 1, (int) $_POST['alt_page'] ) : 1;
	wp_safe_redirect( admin_url( 'tools.php?page=apt-content-check&alt_page=' . $page . '#apt-cc-alt' ) );
	exit;
} );

/** Section 10 of Content check. */
function apt_alt_section_html( $items = null ) {
	$items = null === $items ? apt_alt_items() : $items;
	$out   = '<h2 id="apt-cc-alt">' . esc_html__( '10. Photo descriptions', 'akseki-vi' ) . '</h2>';
	$out  .= '<p>' . esc_html__( 'Images inside posts with no description (alt text), which screen readers need. Each has a suggestion from the post\'s short name: edit it to say what the photo shows, untick images that are decoration only, then apply. The post is saved with a revision, so a change can be undone.', 'akseki-vi' ) . '</p>';

	$res = get_transient( 'apt_alt_result_' . get_current_user_id() );
	if ( $res ) {
		delete_transient( 'apt_alt_result_' . get_current_user_id() );
		$out .= '<div class="notice notice-' . ( $res[1] ? 'warning' : 'success' ) . ' inline"><p>' . esc_html( sprintf( /* translators: 1: done, 2: failed */ __( 'Descriptions added: %1$d. Not saved: %2$d.', 'akseki-vi' ), $res[0], $res[1] ) ) . '</p></div>';
	}
	if ( ! $items ) {
		return $out . '<p>' . apt_content_check_badge( true, __( 'Every image inside a post has a description.', 'akseki-vi' ) ) . '</p>';
	}

	$pages = (int) ceil( count( $items ) / APT_ALT_PER_PAGE );
	$page  = isset( $_GET['alt_page'] ) ? min( $pages, max( 1, (int) $_GET['alt_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification -- paging only
	$show  = array_slice( $items, ( $page - 1 ) * APT_ALT_PER_PAGE, APT_ALT_PER_PAGE );

	$out .= '<p>' . esc_html( sprintf( /* translators: 1: count, 2: page, 3: pages */ __( '%1$d images. Page %2$d of %3$d, newest posts first.', 'akseki-vi' ), count( $items ), $page, $pages ) ) . '</p>';
	$out .= '<form method="post" action="">' . wp_nonce_field( 'apt_alt_apply', '_wpnonce', true, false ) . '<input type="hidden" name="apt_alt_apply" value="1"><input type="hidden" name="alt_page" value="' . (int) $page . '">';
	$out .= '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:40px">' . esc_html__( 'Apply', 'akseki-vi' ) . '</th><th style="width:130px">' . esc_html__( 'Image', 'akseki-vi' ) . '</th><th>' . esc_html__( 'Post', 'akseki-vi' ) . '</th><th style="width:45%">' . esc_html__( 'Description', 'akseki-vi' ) . '</th></tr></thead><tbody>';
	foreach ( $show as $it ) {
		$key  = $it['post'] . '-' . $it['n'];
		$id   = 'apt-alt-' . $key;
		$out .= '<tr>'
			. '<td><input type="checkbox" name="alt[' . esc_attr( $key ) . '][on]" value="1" checked aria-label="' . esc_attr( sprintf( /* translators: %s: post */ __( 'Apply the description for the image in %s', 'akseki-vi' ), get_the_title( $it['post'] ) ) ) . '"></td>'
			. '<td>' . ( $it['src'] ? '<a href="' . esc_url( $it['src'] ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $it['src'] ) . '" alt="" loading="lazy" style="display:block;max-width:120px;max-height:80px;object-fit:cover"></a>' : '—' ) . '</td>'
			. '<td><a href="' . esc_url( get_permalink( $it['post'] ) ) . '" target="_blank" rel="noopener">' . esc_html( apt_alt_post_name( $it['post'] ) ) . '</a><br><span class="description">' . esc_html( get_the_date( 'j M Y', $it['post'] ) ) . ' · <a href="' . esc_url( get_edit_post_link( $it['post'] ) ) . '">' . esc_html__( 'Edit post', 'akseki-vi' ) . '</a></span></td>'
			. '<td><label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Description', 'akseki-vi' ) . '</label><input type="text" class="large-text" id="' . esc_attr( $id ) . '" name="alt[' . esc_attr( $key ) . '][text]" value="' . esc_attr( $it['sug'] ) . '" maxlength="250">'
			. ( $it['att'] ? '<input type="hidden" name="alt[' . esc_attr( $key ) . '][att]" value="' . (int) $it['att'] . '">' : '' ) . '</td>'
			. '</tr>';
	}
	$out .= '</tbody></table><p><button type="submit" class="button button-primary">' . esc_html__( 'Apply the ticked descriptions', 'akseki-vi' ) . '</button></p></form>';

	if ( $pages > 1 ) {
		$links = array();
		for ( $p = 1; $p <= $pages; $p++ ) {
			$links[] = $p === $page ? '<strong>' . $p . '</strong>' : '<a href="' . esc_url( admin_url( 'tools.php?page=apt-content-check&alt_page=' . $p . '#apt-cc-alt' ) ) . '">' . $p . '</a>';
		}
		$out .= '<p>' . esc_html__( 'Pages:', 'akseki-vi' ) . ' ' . implode( ' · ', $links ) . '</p>';
	}
	return $out;
}

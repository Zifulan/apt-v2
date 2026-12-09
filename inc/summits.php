<?php
/**
 * APT Summits: the summits on the site, grouped, for the previous / next
 * summit links on summit posts. The list of all summits is the "Summit
 * Level Statements" category page (apt_sumpage_url()).
 *
 * Built from the "Summit Level Statements" category (41). A summit's number
 * comes from an "Nth APT Summit" tag on any of its posts, else from the
 * title of its marker post; a post with neither joins its marker post's
 * summit (apt_summit_main(): same day). The special summit on COVID-19
 * (April 2020) has no number and is listed by date.
 *
 * @package apt-v2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Ordinal words used in old titles ("the Fourth ASEAN Informal Summit"). */
function apt_sum_words() {
	return array( 'first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4, 'fifth' => 5, 'sixth' => 6, 'seventh' => 7, 'eighth' => 8, 'eight' => 8, 'ninth' => 9, 'tenth' => 10 );
}

/** The APT Summit number a post states, or 0. */
function apt_sum_number( $post_id ) {
	foreach ( (array) get_the_tags( $post_id ) as $t ) {
		if ( $t && preg_match( '/^(\d+)(?:st|nd|rd|th)\s+APT\s+Summit$/i', trim( $t->name ), $m ) ) {
			return (int) $m[1];
		}
	}
	$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' );
	$apt   = '(?:ASEAN\s*(?:\+|Plus)\s*(?:3|Three)|APT)(?:\s*\(APT\))?\s+(?:Commemorative\s+)?Summit';
	if ( preg_match( '/(\d+)\s*(?:st|nd|rd|th)\s+' . $apt . '/i', $title, $m ) ) {
		return (int) $m[1];
	}
	$words = implode( '|', array_keys( apt_sum_words() ) );
	if ( preg_match( '/\b(' . $words . ')\s+(?:' . $apt . '|ASEAN\s+Informal\s+Summit)/i', $title, $m ) ) {
		return apt_sum_words()[ strtolower( $m[1] ) ];
	}
	return 0;
}

/** "Kuala Lumpur, Malaysia" from a post's meeting place, or ''. */
function apt_sum_place( $post_id ) {
	$loc = function_exists( 'akseki_get_mec_location' ) ? akseki_get_mec_location( $post_id ) : '';
	if ( is_numeric( $loc ) ) {
		$term = get_term( (int) $loc );
		$loc  = $term && ! is_wp_error( $term ) ? $term->name : '';
	}
	$loc = trim( (string) $loc );
	if ( '' === $loc || in_array( strtolower( $loc ), array( 'tbd', 'tbc', 'tba' ), true ) ) {
		return '';
	}
	if ( function_exists( 'get_the_country' ) ) {
		$c = get_the_country( $loc );
		if ( ! empty( $c['country'] ) && ( ! function_exists( 'apt_location_is_country' ) || ! apt_location_is_country( $loc, $c['country'] ) ) ) {
			return $loc . ', ' . $c['country'];
		}
	}
	return $loc;
}

/** A document's name in its summit's list: the title without the summit prefix, date and place. */
function apt_sum_doc_label( $post_id ) {
	$t = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
	$t = preg_replace( '/^\d+(?:st|nd|rd|th)\s+APT\s+Summit\s*[—–-]\s*/iu', '', $t );            // "3rd APT Summit — …"
	$t = preg_replace( '/,?\s+\d{1,2}(?:\s*[-–]\s*\d{1,2})?\s+[A-Z][a-z]+\s+\d{4}\b.*$/u', '', $t ); // ", 29 November 2004, Vientiane"
	$t = preg_replace( '/\s*[,—–-]\s*$/u', '', $t );
	return '' !== $t ? $t : get_the_title( $post_id );
}

/**
 * The summits, newest first: [ anchor, short ("29th"), badge, title, date,
 * place, link, docs => [ [ id, label ] ] ]. Cached for 12 hours; cleared when
 * a post is saved.
 */
function apt_summits_list() {
	$cached = get_transient( 'apt_summits_list_v2' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$ids = get_posts( array( 'cat' => 41, 'posts_per_page' => -1, 'fields' => 'ids', 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'ASC', 'no_found_rows' => true ) );

	// Pass 1: a key per post (its number, else its marker post's number, else its own).
	$key_of = array();
	foreach ( $ids as $id ) {
		$n = apt_sum_number( $id );
		if ( ! $n && function_exists( 'apt_summit_main' ) ) {
			$main = (int) apt_summit_main( $id );
			$n    = $main !== (int) $id ? apt_sum_number( $main ) : 0;
		}
		$key_of[ $id ] = $n ? 'n' . $n : 'p' . ( function_exists( 'apt_summit_main' ) ? (int) apt_summit_main( $id ) : (int) $id );
	}

	// Pass 2: group; the summit's own post is its marker (else its first post).
	$groups = array();
	foreach ( $ids as $id ) {
		$groups[ $key_of[ $id ] ][] = (int) $id;
	}
	$out = array();
	foreach ( $groups as $key => $posts ) {
		$main = 0;
		foreach ( $posts as $id ) {
			if ( has_tag( 'marker', $id ) ) {
				$main = $id;
				break;
			}
		}
		$main  = $main ? $main : $posts[0];
		$n     = 'n' === $key[0] ? (int) substr( $key, 1 ) : 0;
		$ord   = $n ? $n . apt_sum_suffix( $n ) : '';
		$title = html_entity_decode( wp_strip_all_tags( get_the_title( $main ) ), ENT_QUOTES, 'UTF-8' );
		$name  = $n ? $ord . ' ASEAN Plus Three Summit' : ( stripos( $title, 'special' ) !== false ? 'Special ASEAN Plus Three Summit' : $title );
		if ( $n && preg_match( '/commemorative/i', $title ) ) {
			$name = $ord . ' ASEAN Plus Three Commemorative Summit';
		}
		if ( 4 === $n && preg_match( '/informal/i', $title ) ) {
			$name = '4th ASEAN Plus Three Summit (Fourth ASEAN Informal Summit)';
		}

		// Documents: statements first (the marker post if it is one), then the rest by title.
		$docs = array();
		foreach ( $posts as $id ) {
			$is_statement = (bool) preg_match( '/statement|declaration|joint|press/i', get_the_title( $id ) );
			if ( $id === $main && ! $is_statement ) {
				continue; // the summit's own page: the heading links to it
			}
			$label = apt_sum_doc_label( $id );
			// The Chair's (or press) statement first, then declarations and joint statements, then the rest.
			$rank  = preg_match( '/^(?:Chair\w*[’\']s\s+Statement|Press\s+Statement)/iu', $label ) ? 0 : ( preg_match( '/declaration|joint statement/i', $label ) ? 1 : 2 );
			$docs[] = array( 'id' => $id, 'label' => $label, 'rank' => $rank );
		}
		usort( $docs, function ( $a, $b ) { return $a['rank'] - $b['rank'] ?: strcasecmp( $a['label'], $b['label'] ); } );

		$out[] = array(
			'anchor' => $n ? 'summit-' . $n : 'summit-' . get_the_date( 'Y-m', $main ),
			'short'  => $n ? $ord : 'Special',
			'badge'  => $n ? $ord : 'Special',
			'title'  => $name,
			'date'   => get_the_date( 'j F Y', $main ),
			'place'  => apt_sum_place( $main ),
			'link'   => get_permalink( $main ),
			'time'   => (int) get_post_time( 'U', true, $main ),
			'docs'   => $docs,
			'ids'    => $posts,
		);
	}
	usort( $out, function ( $a, $b ) { return $b['time'] - $a['time']; } );
	set_transient( 'apt_summits_list_v2', $out, 12 * HOUR_IN_SECONDS );
	return $out;
}

/** "st", "nd", "rd", "th". */
function apt_sum_suffix( $n ) {
	if ( in_array( $n % 100, array( 11, 12, 13 ), true ) ) {
		return 'th';
	}
	return array( 1 => 'st', 2 => 'nd', 3 => 'rd' )[ $n % 10 ] ?? 'th';
}

add_action( 'save_post_post', function () {
	delete_transient( 'apt_summits_list_v2' );
} );

/** The list of all summits: the "Summit Level Statements" category page. */
function apt_sumpage_url() {
	return get_category_link( 41 );
}

/**
 * On a summit's posts (template-parts/detail.php): links to the previous
 * and next summit and to the APT Summits page.
 */
function apt_summit_nav_html( $post_id ) {
	if ( ! in_category( 41, $post_id ) ) {
		return '';
	}
	$list = apt_summits_list();
	foreach ( $list as $i => $s ) {
		if ( ! in_array( (int) $post_id, $s['ids'], true ) ) {
			continue;
		}
		$older = $list[ $i + 1 ] ?? null; // newest first
		$newer = $list[ $i - 1 ] ?? null;
		$out   = '<nav class="apt-sum-nav" aria-label="Summits">';
		$out  .= $older ? '<a class="apt-sum-prev" rel="prev" href="' . esc_url( $older['link'] ) . '"><span class="sr-only">Previous: </span>' . esc_html( $older['title'] ) . '</a>' : '<span></span>';
		$out  .= '<a class="apt-sum-all" href="' . esc_url( apt_sumpage_url() ) . '">All summits</a>';
		$out  .= $newer ? '<a class="apt-sum-next" rel="next" href="' . esc_url( $newer['link'] ) . '"><span class="sr-only">Next: </span>' . esc_html( $newer['title'] ) . '</a>' : '<span></span>';
		return $out . '</nav>';
	}
	return '';
}

/**
 * Once, the first time an administrator opens the dashboard after this file
 * is uploaded: the separate APT Summits page (/about-apt/summits/) is
 * retired in favour of the category page. Its address redirects there (301,
 * listed in Tools → Redirects), the page goes to the bin, and its menu item
 * now opens the category page (one is added under "About" if there is none).
 */
add_action( 'admin_init', function () {
	if ( get_option( 'apt_sumpage_v2' ) || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$target = (string) wp_parse_url( get_category_link( 41 ), PHP_URL_PATH );
	if ( function_exists( 'apt_rd_add' ) && '' !== $target ) {
		apt_rd_add( '/about-apt/summits/', $target, 301, 'APT Summits: the category page lists every summit' );
	}
	$page    = get_page_by_path( 'about-apt/summits' );
	$page_id = $page ? (int) $page->ID : 0;
	$about   = get_page_by_path( 'about-apt' );

	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['primary'] ) ) {
		$menu   = (int) $locations['primary'];
		$items  = (array) wp_get_nav_menu_items( $menu );
		$parent = 0;
		$last   = 0;
		$found  = null;
		foreach ( $items as $it ) {
			if ( ( $page_id && 'page' === $it->object && (int) $it->object_id === $page_id ) || ( 'category' === $it->object && 41 === (int) $it->object_id && 'APT Summits' === $it->title ) ) {
				$found = $it;
			}
			if ( $about && ! (int) $it->menu_item_parent && ( (int) $it->object_id === (int) $about->ID || false !== strpos( (string) $it->url, '/about-apt' ) ) ) {
				$parent = (int) $it->ID;
			}
		}
		foreach ( $items as $it ) {
			if ( $parent && (int) $it->menu_item_parent === $parent ) {
				$last = max( $last, (int) $it->menu_order );
			}
		}
		$args = array(
			'menu-item-title'     => 'APT Summits',
			'menu-item-object'    => 'category',
			'menu-item-object-id' => 41,
			'menu-item-type'      => 'taxonomy',
			'menu-item-status'    => 'publish',
		);
		if ( $found ) {
			$args['menu-item-parent-id'] = (int) $found->menu_item_parent;
			$args['menu-item-position']  = (int) $found->menu_order;
			wp_update_nav_menu_item( $menu, (int) $found->ID, $args );
		} elseif ( $parent ) {
			$args['menu-item-parent-id'] = $parent;
			$args['menu-item-position']  = $last + 1;
			wp_update_nav_menu_item( $menu, 0, $args );
		}
	}
	if ( $page_id ) {
		wp_trash_post( $page_id );
	}
	update_option( 'apt_sumpage_v2', 1, false );
} );

<?php
/**
 * Briefing pack (in the Members page): everything on one meeting series in
 * one Word file, for preparing the next meeting.
 *
 * - At a glance: level, the next meeting (from the agenda), the last
 *   meeting, how many statements in the chosen period.
 * - The statements of the last 3, 5 or 10 years: date, title, venue, links
 *   to the page and its PDFs.
 * - The latest statement, paragraph by paragraph with its numbers (from the
 *   Agreed Language index), so the next draft can start from it.
 * - Limited Access documents whose title or heading names the series.
 *
 * A meeting series is a category under Statements and Declarations (7) or
 * 45, the same list as Posts → Import agenda. The download is for members
 * only and is recorded in the access log ("briefing pack: …").
 *
 * @package apt-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The meeting series that have at least one published post: [ id => name ]. */
function apt_bp_series() {
	$ids = array_unique( array_merge( (array) get_term_children( 7, 'category' ), (array) get_term_children( 45, 'category' ) ) );
	$out = array();
	foreach ( $ids as $id ) {
		$c = get_category( $id );
		if ( $c && ! is_wp_error( $c ) && $c->count > 0 ) {
			$out[ (int) $id ] = html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' );
		}
	}
	natcasesort( $out );
	return $out;
}

/** "City, Country" of a meeting, or ''. */
function apt_bp_venue( $post_id ) {
	$terms = get_the_terms( $post_id, 'mec_location' );
	$city  = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : (string) get_post_meta( $post_id, 'mec_location', true );
	$city  = trim( html_entity_decode( (string) $city, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $city || is_numeric( $city ) || in_array( strtolower( $city ), array( 'tbd', 'tbc', 'tba' ), true ) ) {
		return '';
	}
	$country = function_exists( 'get_the_country' ) ? (string) get_the_country( $city )['country'] : '';
	if ( '' === $country || ( function_exists( 'apt_location_is_country' ) && apt_location_is_country( $city, $country ) ) ) {
		return '' !== $country ? $country : $city;
	}
	return $city . ', ' . $country;
}

/** The meeting's date as the site shows it ("12 May 2026", "May 2026", "2026", "tbd"). */
function apt_bp_date( $post_id ) {
	$d = function_exists( 'akseki_get_sc_noclass' ) ? akseki_get_sc_noclass( $post_id ) : get_the_date( 'j F Y', $post_id );
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $d ), ENT_QUOTES, 'UTF-8' ) ) );
}

/** A post's title as plain text. */
function apt_bp_title( $post ) {
	return trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Everything the pack shows for a series.
 *
 * @return array|null Null if the series doesn't exist.
 */
function apt_bp_data( $cat_id, $years = 5 ) {
	$cat = get_category( $cat_id );
	if ( ! $cat || is_wp_error( $cat ) ) {
		return null;
	}
	$years = max( 1, min( 30, (int) $years ) );
	$from  = (int) current_time( 'Y' ) - $years + 1;

	$next = get_posts( array(
		'cat'              => $cat_id,
		'post_status'      => 'future',
		'orderby'          => 'date',
		'order'            => 'ASC',
		'posts_per_page'   => 1,
		'suppress_filters' => false,
	) );
	$past = get_posts( array(
		'cat'              => $cat_id,
		'post_status'      => 'publish',
		'orderby'          => 'date',
		'order'            => 'DESC',
		'posts_per_page'   => 200,
		'date_query'       => array( array( 'after' => array( 'year' => $from, 'month' => 1, 'day' => 1 ), 'before' => current_time( 'mysql' ), 'inclusive' => true ) ),
		'suppress_filters' => false,
	) );
	if ( ! $past ) { // nothing in the period: still show the last meeting
		$past_any = get_posts( array( 'cat' => $cat_id, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'posts_per_page' => 1, 'date_query' => array( array( 'before' => current_time( 'mysql' ), 'inclusive' => true ) ) ) );
	}
	$last = $past ? $past[0] : ( ! empty( $past_any ) ? $past_any[0] : null );

	// The latest statement with text in the Agreed Language index.
	$latest = null;
	$paras  = array();
	if ( function_exists( 'apt_alf_table' ) ) {
		global $wpdb;
		foreach ( $past as $p ) {
			if ( has_tag( 'hasnocontent', $p ) ) {
				continue;
			}
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . apt_alf_table() . ' WHERE post_id = %d AND limited = 0 ORDER BY id', $p->ID ) ); // phpcs:ignore WordPress.DB
			if ( $rows ) {
				// The PDF is the signed text; the web page only when there is no PDF.
				$pdf   = array_values( array_filter( $rows, function ( $r ) { return 'pdf' === $r->source; } ) );
				$paras = array_slice( $pdf ? $pdf : $rows, 0, 300 );
				$latest = $p;
				break;
			}
		}
	}

	return array(
		'cat'     => $cat,
		'name'    => html_entity_decode( $cat->name, ENT_QUOTES, 'UTF-8' ),
		'years'   => $years,
		'from'    => $from,
		'to'      => (int) current_time( 'Y' ),
		'level'   => $last && function_exists( 'apt_alf_level' ) ? apt_alf_level( $last->ID ) : '',
		'next'    => $next ? $next[0] : null,
		'last'    => $last,
		'past'    => $past,
		'latest'  => $latest,
		'paras'   => $paras,
		'limited' => current_user_can( 'apt_read_limited' ) ? apt_bp_limited_docs( $cat ) : array(),
	);
}

/**
 * Limited Access documents whose link text or heading names the series:
 * [ [ title, section, url ] ], newest first.
 */
function apt_bp_limited_docs( $cat ) {
	if ( ! function_exists( 'apt_alf_limited_files' ) || ! function_exists( 'apt_ai_title_keys' ) || ! function_exists( 'apt_limited_gate_url' ) ) {
		return array();
	}
	$want = apt_ai_title_keys( html_entity_decode( $cat->name, ENT_QUOTES, 'UTF-8' ) );
	if ( '' !== (string) $cat->slug ) {
		$want[] = apt_ai_key( str_replace( '-', ' ', $cat->slug ) );
	}
	$want = array_filter( array_unique( $want ), function ( $k ) { return strlen( $k ) >= 4; } );
	$out  = array();
	foreach ( apt_alf_limited_files() as $rel => $info ) {
		list( $title, $section, $year ) = $info;
		$have = array_merge( apt_ai_title_keys( $title ), apt_ai_title_keys( $section ) );
		if ( array_intersect( $want, $have ) ) {
			$out[] = array( $title, $section, apt_limited_gate_url( $rel ), (int) $year );
		}
	}
	usort( $out, function ( $a, $b ) { return $b[3] - $a[3]; } );
	return array_slice( $out, 0, 40 );
}

/** The pack as a Word document (HTML that Word opens). */
function apt_bp_doc_html( $d ) {
	$e     = function ( $s ) { return esc_html( (string) $s ); };
	$a     = function ( $url, $text ) use ( $e ) { return '<a href="' . esc_url( $url ) . '">' . $e( $text ) . '</a>'; };
	$th    = 'style="text-align:left;vertical-align:top;padding:3pt 8pt 3pt 0;color:#555;font-weight:normal;width:120pt"';
	$td    = 'style="vertical-align:top;padding:3pt 8pt 3pt 0"';
	$cell  = 'style="vertical-align:top;padding:3pt 6pt;border-bottom:0.5pt solid #ccc"';
	$meet  = function ( $p ) use ( $e, $a ) {
		if ( ! $p ) {
			return '';
		}
		$bits = array_filter( array( apt_bp_date( $p->ID ), apt_bp_venue( $p->ID ) ) );
		$name = has_tag( 'hasnocontent', $p ) || 'publish' !== $p->post_status ? $e( apt_bp_title( $p ) ) : $a( get_permalink( $p ), apt_bp_title( $p ) );
		return $name . ( $bits ? '<br><span style="color:#555">' . $e( implode( ' · ', $bits ) ) . '</span>' : '' );
	};
	$user = wp_get_current_user();

	$h  = '<html><head><meta charset="utf-8"><title>' . $e( $d['name'] ) . ' briefing pack</title></head>'
		. '<body style="font-family:Calibri,Arial,sans-serif;font-size:11pt">';
	$h .= '<h1 style="font-family:Calibri,Arial,sans-serif;font-size:16pt;margin-bottom:2pt">' . $e( $d['name'] ) . '</h1>'
		. '<p style="font-size:12pt;margin-top:0">' . $e( __( 'Briefing pack', 'akseki-vi' ) ) . '</p>'
		. '<p style="color:#666;font-size:9pt">' . $e( sprintf( /* translators: 1: date, 2: name */ __( 'Prepared from the ASEAN Plus Three website on %1$s for %2$s.', 'akseki-vi' ), wp_date( 'j F Y' ), $user->display_name ) ) . '</p>';
	if ( $d['limited'] ) {
		$h .= '<p style="color:#98294b;font-weight:bold">' . $e( __( 'Contains links to Limited Access documents: for official use only.', 'akseki-vi' ) ) . '</p>';
	}

	// At a glance.
	$h .= '<h2 style="font-family:Calibri,Arial,sans-serif;font-size:13pt;margin-top:16pt">' . $e( __( 'At a glance', 'akseki-vi' ) ) . '</h2><table style="border-collapse:collapse">';
	if ( '' !== $d['level'] ) {
		$h .= '<tr><th ' . $th . '>' . $e( __( 'Level', 'akseki-vi' ) ) . '</th><td ' . $td . '>' . $e( $d['level'] ) . '</td></tr>';
	}
	$h .= '<tr><th ' . $th . '>' . $e( __( 'Next meeting', 'akseki-vi' ) ) . '</th><td ' . $td . '>' . ( $d['next'] ? $meet( $d['next'] ) : $e( __( 'Not on the agenda yet.', 'akseki-vi' ) ) ) . '</td></tr>';
	$h .= '<tr><th ' . $th . '>' . $e( __( 'Last meeting', 'akseki-vi' ) ) . '</th><td ' . $td . '>' . ( $d['last'] ? $meet( $d['last'] ) : '–' ) . '</td></tr>';
	$h .= '<tr><th ' . $th . '>' . $e( sprintf( /* translators: 1: from year, 2: to year */ __( 'Statements %1$d–%2$d', 'akseki-vi' ), $d['from'], $d['to'] ) ) . '</th><td ' . $td . '>' . count( $d['past'] ) . '</td></tr>';
	$h .= '<tr><th ' . $th . '>' . $e( __( 'On the website', 'akseki-vi' ) ) . '</th><td ' . $td . '>' . $a( get_category_link( $d['cat'] ), get_category_link( $d['cat'] ) ) . '</td></tr></table>';

	// Statements in the period.
	$h .= '<h2 style="font-family:Calibri,Arial,sans-serif;font-size:13pt;margin-top:16pt">' . $e( sprintf( /* translators: 1: from year, 2: to year */ __( 'Statements and meetings, %1$d–%2$d', 'akseki-vi' ), $d['from'], $d['to'] ) ) . '</h2>';
	if ( ! $d['past'] ) {
		$h .= '<p>' . $e( __( 'None in this period.', 'akseki-vi' ) ) . '</p>';
	} else {
		$h .= '<table style="border-collapse:collapse;width:100%"><tr>'
			. '<th ' . $cell . ' align="left">' . $e( __( 'Date', 'akseki-vi' ) ) . '</th><th ' . $cell . ' align="left">' . $e( __( 'Title', 'akseki-vi' ) ) . '</th><th ' . $cell . ' align="left">' . $e( __( 'Venue', 'akseki-vi' ) ) . '</th><th ' . $cell . ' align="left">PDF</th></tr>';
		foreach ( $d['past'] as $p ) {
			$pdfs = function_exists( 'apt_alf_find_pdfs' ) && ! has_tag( 'hasnocontent', $p ) ? array_keys( apt_alf_find_pdfs( $p ) ) : array();
			$plinks = array();
			foreach ( array_slice( $pdfs, 0, 3 ) as $i => $u ) {
				$plinks[] = $a( $u, count( $pdfs ) > 1 ? 'PDF ' . ( $i + 1 ) : 'PDF' );
			}
			$title = has_tag( 'hasnocontent', $p ) ? $e( apt_bp_title( $p ) ) : $a( get_permalink( $p ), apt_bp_title( $p ) );
			$h    .= '<tr><td style="vertical-align:top;padding:3pt 6pt;border-bottom:0.5pt solid #ccc;white-space:nowrap">' . $e( apt_bp_date( $p->ID ) ) . '</td><td ' . $cell . '>' . $title . '</td><td ' . $cell . '>' . $e( apt_bp_venue( $p->ID ) ) . '</td><td ' . $cell . '>' . implode( ' ', $plinks ) . '</td></tr>';
		}
		$h .= '</table>';
	}

	// The latest statement, paragraph by paragraph.
	if ( $d['latest'] && $d['paras'] ) {
		$p  = $d['latest'];
		$h .= '<h2 style="font-family:Calibri,Arial,sans-serif;font-size:13pt;margin-top:16pt">' . $e( __( 'The latest statement, paragraph by paragraph', 'akseki-vi' ) ) . '</h2>'
			. '<p>' . $a( get_permalink( $p ), apt_bp_title( $p ) ) . ', ' . $e( apt_bp_date( $p->ID ) ) . '.</p>'
			. '<p style="color:#666;font-size:9pt">' . $e( __( 'A starting point for the next statement. Numbers and pages are those of the signed text; check against it before use.', 'akseki-vi' ) ) . '</p>';
		foreach ( $d['paras'] as $r ) {
			$where = function_exists( 'apt_alf_where' ) ? apt_alf_where( $r ) : '';
			if ( '' !== (string) $r->para && preg_match( '/^' . preg_quote( (string) $r->para, '/' ) . '[.)]?\s/u', (string) $r->text ) ) {
				$where = ''; // the text already starts with its number
			}
			$h    .= '<p style="margin:8pt 0 0">' . ( '' !== $where ? '<span style="color:#2c59a7;font-size:9pt">[' . $e( $where ) . ']</span> ' : '' ) . $e( $r->text ) . '</p>';
		}
	}

	// Limited Access documents.
	if ( $d['limited'] ) {
		$h .= '<h2 style="font-family:Calibri,Arial,sans-serif;font-size:13pt;margin-top:16pt">' . $e( __( 'Limited Access documents that name this series', 'akseki-vi' ) ) . '</h2>'
			. '<p style="color:#666;font-size:9pt">' . $e( __( 'Found by the series name in the document title or its heading on the Limited Access pages. Opening them needs a member login.', 'akseki-vi' ) ) . '</p><ul>';
		foreach ( $d['limited'] as $l ) {
			$h .= '<li>' . $a( $l[2], $l[0] ) . ( '' !== $l[1] ? ' <span style="color:#555">(' . $e( $l[1] ) . ')</span>' : '' ) . '</li>';
		}
		$h .= '</ul>';
	}
	return $h . '</body></html>';
}

/* ---------- Download ---------- */

add_action( 'template_redirect', function () {
	if ( empty( $_GET['apt_brief'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked below
		return;
	}
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}
	if ( ! current_user_can( 'apt_read_limited' ) ) {
		wp_die( esc_html__( 'The briefing pack is for members.', 'akseki-vi' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'apt_brief', '_aptbp' );
	$cat   = absint( $_GET['apt_brief'] );
	$years = isset( $_GET['apt_years'] ) ? absint( $_GET['apt_years'] ) : 5;
	if ( ! isset( apt_bp_series()[ $cat ] ) ) {
		wp_die( esc_html__( 'Unknown meeting series.', 'akseki-vi' ), '', array( 'response' => 404 ) );
	}
	$d = apt_bp_data( $cat, $years );
	if ( function_exists( 'apt_mem_log' ) ) {
		apt_mem_log( 'briefing pack: ' . $d['name'] . ( $d['limited'] ? ' (' . count( $d['limited'] ) . ' Limited Access links)' : '' ) );
	}
	$file = 'briefing-' . sanitize_title( $d['cat']->slug ) . '-' . wp_date( 'Y-m-d' ) . '.doc';
	nocache_headers();
	header( 'Content-Type: application/msword; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $file . '"' );
	header( 'X-Robots-Tag: noindex' );
	echo "\xEF\xBB\xBF" . apt_bp_doc_html( $d ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in apt_bp_doc_html()
	exit;
} );

/* ---------- The card in the Members page ---------- */

function apt_bp_card_html() {
	$series = apt_bp_series();
	if ( ! $series || ! function_exists( 'apt_mem_page_url' ) ) {
		return '';
	}
	$opts = '<option value="">' . esc_html__( '— choose a meeting —', 'akseki-vi' ) . '</option>';
	foreach ( $series as $id => $name ) {
		$opts .= '<option value="' . (int) $id . '">' . esc_html( $name ) . '</option>';
	}
	return '<section class="apt-mem-card apt-bp" id="briefing-pack"><h2>' . esc_html__( 'Briefing pack', 'akseki-vi' ) . '</h2>'
		. '<p>' . esc_html__( 'Everything on one meeting series in one Word file: the next and last meetings, the statements of recent years, the latest statement paragraph by paragraph, and related Limited Access documents.', 'akseki-vi' ) . '</p>'
		. '<form method="get" action="' . esc_url( apt_mem_page_url() ) . '" class="apt-alf-form apt-bp-form">'
		. wp_nonce_field( 'apt_brief', '_aptbp', false, false )
		. '<p class="apt-alf-q"><label for="apt-brief">' . esc_html__( 'Meeting series', 'akseki-vi' ) . '</label><select id="apt-brief" name="apt_brief" required>' . $opts . '</select></p>'
		. '<p><label for="apt-years">' . esc_html__( 'Statements from', 'akseki-vi' ) . '</label><select id="apt-years" name="apt_years">'
		. '<option value="3">' . esc_html__( 'Last 3 years', 'akseki-vi' ) . '</option><option value="5" selected>' . esc_html__( 'Last 5 years', 'akseki-vi' ) . '</option><option value="10">' . esc_html__( 'Last 10 years', 'akseki-vi' ) . '</option></select></p>'
		. '<p><button class="apt-mem-btn" type="submit">' . esc_html__( 'Download (Word)', 'akseki-vi' ) . '</button></p></form></section>';
}

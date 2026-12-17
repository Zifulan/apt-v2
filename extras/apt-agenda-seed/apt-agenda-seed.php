<?php
/**
 * Plugin Name: APT Agenda 2027
 * Description: Adds the ASEAN Plus Three meetings from the ASEAN Notional Calendar 2027 (as of 3 December 2026) as Pending Review posts, which is the status the Agenda reads, so they show as upcoming. Nothing is published as a post page.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_AG_META = '_apt_agenda_seed';

/**
 * The meetings. 'tag' is the site's own date tag: '' = exact date, SC_month = month only (the month is firm, the day is not), SC_year = year only (used for TBC).
 * 'sm' is the site's own short-name tag (SM_...), used where the title has no ordinal number so the Agenda would otherwise cut it to three words.
 * 'cat' is the slug of the category that already exists for that meeting body. 'loc' is a place name the theme can turn
 * into a flag; it is left empty where the calendar gives only "ROK" or "TBC" (the theme needs a city for Korea).
 */
function apt_ag_rows() {
	return array(
		array( 'n' => 2,   'title' => '1<sup>st</sup> ASEAN+3 Task Force Meeting', 'cat' => 'asean3-task-force-meeting', 'date' => '2027-01-13', 'tag' => '', 'loc' => '', 'when' => '13 – 14 January 2027', 'venue' => 'ROK', 'sm' => '', 'pillar' => 'AEC' ),
		array( 'n' => 21,  'title' => '2<sup>nd</sup> ASEAN+3 Task Force Meeting', 'cat' => 'asean3-task-force-meeting', 'date' => '2027-03-16', 'tag' => '', 'loc' => 'Singapore', 'when' => '16 – 17 March 2027', 'venue' => 'Singapore', 'sm' => '', 'pillar' => 'AEC' ),
		array( 'n' => 46,  'title' => '30<sup>th</sup> ASEAN+3 Finance Ministers’ and Central Bank Governors’ Meeting (AFMGM+3)', 'cat' => 'afmgm3', 'date' => '2027-05-01', 'tag' => '', 'loc' => 'Japan', 'when' => '1 – 2 May 2027 (with the ADB Annual Meetings)', 'venue' => 'Japan', 'sm' => '', 'pillar' => 'AEC' ),
		array( 'n' => 58,  'title' => 'ASEAN Plus Three Senior Officials Meeting on Youth (SOMY+3)', 'cat' => 'somy3', 'date' => '2027-05-31', 'tag' => '', 'loc' => 'Singapore', 'when' => '31 May – 3 June 2027', 'venue' => 'Singapore', 'sm' => 'SM_SOMY+3', 'pillar' => 'ASCC' ),
		array( 'n' => 65,  'title' => 'ASEAN Plus Three Senior Officials’ Meeting (APT SOM)', 'cat' => 'apt-som', 'date' => '2027-06-16', 'tag' => '', 'loc' => 'Singapore', 'when' => '16 – 17 June 2027 (together with the ASEAN SOM, EAS SOM and ARF SOM)', 'venue' => 'Singapore', 'sm' => '', 'pillar' => 'APSC' ),
		array( 'n' => 84,  'title' => 'ASEAN Plus Three Foreign Ministers’ Meeting', 'cat' => 'apt-foreign-ministers-meeting', 'date' => '2027-07-01', 'tag' => 'SC_month', 'loc' => 'Singapore', 'when' => 'Within the 60th ASEAN Foreign Ministers’ Meeting, 19 – 23 July 2027 (the day is not given)', 'venue' => 'Singapore', 'sm' => 'SM_APT FMM', 'pillar' => 'APSC' ),
		array( 'n' => 114, 'title' => '17<sup>th</sup> ASEAN Plus Three Senior Officials’ Meeting on Education (SOM-ED+3)', 'cat' => 'som-ed3', 'date' => '2027-12-31', 'tag' => 'SC_year', 'loc' => 'Singapore', 'when' => 'August 2027 (TBC), virtual', 'venue' => 'Singapore', 'sm' => '', 'pillar' => 'ASCC' ),
		array( 'n' => 115, 'title' => '25<sup>th</sup> ASEAN Senior Labour Officials Meeting Plus Three (SLOM+3)', 'cat' => 'slom3', 'date' => '2027-12-31', 'tag' => 'SC_year', 'loc' => 'Indonesia', 'when' => 'August 2027 (TBC)', 'venue' => 'Indonesia', 'sm' => '', 'pillar' => 'ASCC' ),
		array( 'n' => 121, 'title' => '3<sup>rd</sup> ASEAN+3 Task Force Meeting', 'cat' => 'asean3-task-force-meeting', 'date' => '2027-12-31', 'tag' => 'SC_year', 'loc' => '', 'when' => '8 – 9 September 2027 (TBC)', 'venue' => 'ROK', 'sm' => '', 'pillar' => 'AEC' ),
		array( 'n' => 139, 'title' => 'ASEAN Plus Three Senior Officials’ Meeting (APT SOM)', 'cat' => 'apt-som', 'date' => '2027-10-12', 'tag' => '', 'loc' => 'Singapore', 'when' => '12 – 13 October 2027 (together with the ASEAN SOM and EAS SOM)', 'venue' => 'Singapore', 'sm' => '', 'pillar' => 'APSC' ),
		array( 'n' => 150, 'title' => '4<sup>th</sup> ASEAN+3 Task Force Meeting', 'cat' => 'asean3-task-force-meeting', 'date' => '2027-10-25', 'tag' => '', 'loc' => 'Singapore', 'when' => '25 – 26 October 2027', 'venue' => 'Singapore', 'sm' => '', 'pillar' => 'AEC' ),
		array( 'n' => 158, 'title' => 'ASEAN Plus Three Summit', 'cat' => 'summit-level-statements', 'date' => '2027-11-01', 'tag' => 'SC_month', 'loc' => 'Singapore', 'when' => 'Within the 51st ASEAN Summit and Related Summits, 10 – 15 November 2027 (the day is not given)', 'venue' => 'Singapore', 'sm' => 'SM_APT Summit', 'pillar' => 'APSC' ),
		array( 'n' => 167, 'title' => 'ASEAN+3 Finance and Central Bank Deputies’ Meeting (AFCDM+3)', 'cat' => 'afcdm3', 'date' => '2027-12-31', 'tag' => 'SC_year', 'loc' => '', 'when' => 'November / December 2027 (TBC)', 'venue' => 'ROK', 'sm' => 'SM_AFCDM+3', 'pillar' => 'AEC' ),
	);
}

function apt_ag_key( $row ) {
	return '2027-cal-' . (int) $row['n'];
}

/** How the Agenda will show the date. */
function apt_ag_label( $row ) {
	$ts = strtotime( $row['date'] );
	if ( 'SC_year' === $row['tag'] ) {
		return gmdate( 'Y', $ts ) . ' (year only)';
	}
	if ( 'SC_month' === $row['tag'] ) {
		return gmdate( 'F Y', $ts ) . ' (month only)';
	}
	return gmdate( 'j F Y', $ts );
}

/** What the Agenda prints for the entry (the theme's own rule): ordinal + category name, "APT SOM <month>", or the SM_ short name. */
function apt_ag_short( $row, $cat ) {
	if ( 'apt-som' === $row['cat'] ) {
		return 'APT SOM ' . gmdate( 'F', strtotime( $row['date'] ) );
	}
	if ( preg_match( '/^(\d+)<sup>(st|nd|rd|th)<\/sup>/', $row['title'], $m ) ) {
		return $m[1] . $m[2] . ( $cat ? ' ' . $cat->name : '' );
	}
	return '' !== $row['sm'] ? substr( $row['sm'], 3 ) : wp_strip_all_tags( $row['title'] );
}

/** The id of the post already made for this row (any status, trash included), or 0. */
function apt_ag_existing( $row ) {
	$ids = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ),
		'meta_key'       => APT_AG_META,
		'meta_value'     => apt_ag_key( $row ),
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
	) );
	return $ids ? (int) $ids[0] : 0;
}

/** One entry per row: the row, the category (or null), and what would happen. */
function apt_ag_plan() {
	$plan = array();
	foreach ( apt_ag_rows() as $row ) {
		$cat   = get_category_by_slug( $row['cat'] );
		$exist = apt_ag_existing( $row );
		if ( $exist ) {
			$state = 'exists';
		} elseif ( ! $cat ) {
			$state = 'nocat';
		} else {
			$state = 'new';
		}
		$plan[] = array( 'row' => $row, 'cat' => $cat ? $cat : null, 'state' => $state, 'post' => $exist );
	}
	return $plan;
}

/** Create the missing entries as Pending Review (what the Agenda reads). Returns array( created, skipped, missing_categories ). Never publishes a post page. */
function apt_ag_create() {
	$created = 0;
	$skipped = 0;
	$nocat   = array();
	foreach ( apt_ag_plan() as $p ) {
		if ( 'exists' === $p['state'] ) {
			$skipped++;
			continue;
		}
		if ( 'nocat' === $p['state'] ) {
			$nocat[] = $p['row']['cat'];
			continue;
		}
		$row     = $p['row'];
		$content = '<p>' . esc_html( $row['when'] ) . '. Venue: ' . esc_html( $row['venue'] ) . '. Pillar: ' . esc_html( $row['pillar'] ) . '.</p>' . "\n"
			. '<p><em>Source: ASEAN Notional Calendar 2027 (as of 3 December 2026), item ' . (int) $row['n'] . '. Provisional: dates may still change.</em></p>';
		$meta    = array( APT_AG_META => apt_ag_key( $row ) );
		if ( '' !== $row['loc'] ) {
			$meta['mec_location'] = $row['loc'];
		}
		$id = wp_insert_post( array(
			'post_type'     => 'post',
			'post_status'   => 'pending',
			'post_title'    => $row['title'],
			'post_content'  => $content,
			'post_date'     => $row['date'] . ' 09:00:00',
			// An explicit GMT date stops WordPress from replacing the date with "now" when the status is later changed.
			'post_date_gmt' => get_gmt_from_date( $row['date'] . ' 09:00:00' ),
			'post_category' => array( (int) $p['cat']->term_id ),
			'meta_input'    => $meta,
		), true );
		if ( is_wp_error( $id ) || ! $id ) {
			$nocat[] = $row['cat'] . ' (could not save)';
			continue;
		}
		$tags = array_values( array_filter( array( $row['tag'], $row['sm'] ) ) );
		if ( $tags ) {
			wp_set_post_terms( $id, $tags, 'post_tag', false );
		}
		$created++;
	}
	return array( 'created' => $created, 'skipped' => $skipped, 'missing' => $nocat );
}

add_action( 'admin_menu', function () {
	add_management_page( 'Agenda 2027', 'Agenda 2027', 'manage_options', 'apt-agenda-seed', 'apt_ag_page' );
} );

add_action( 'admin_post_apt_ag_create', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	check_admin_referer( 'apt_ag_create' );
	$r = apt_ag_create();
	set_transient( 'apt_ag_result_' . get_current_user_id(), $r, 120 );
	wp_safe_redirect( admin_url( 'tools.php?page=apt-agenda-seed' ) );
	exit;
} );

function apt_ag_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$res = get_transient( 'apt_ag_result_' . get_current_user_id() );
	if ( $res ) {
		delete_transient( 'apt_ag_result_' . get_current_user_id() );
		echo '<div class="notice notice-success"><p>Added ' . (int) $res['created'] . ' entry(ies) to the Agenda, skipped ' . (int) $res['skipped'] . ' that already existed.';
		if ( $res['missing'] ) {
			echo ' Not created because the category was not found: ' . esc_html( implode( ', ', $res['missing'] ) ) . '.';
		}
		echo '</p></div>';
	}
	$plan = apt_ag_plan();
	$new  = 0;
	foreach ( $plan as $p ) {
		if ( 'new' === $p['state'] ) {
			$new++;
		}
	}
	$kses = array( 'sup' => array() );
	echo '<div class="wrap"><h1>Agenda 2027</h1>';
	echo '<p>These are the ASEAN Plus Three meetings in the ASEAN Notional Calendar 2027 (as of 3 December 2026). The button adds each one as <strong>Pending Review</strong>, the status the Agenda reads, so they show under Upcoming Agenda as soon as they are added. Dates marked TBC are entered as year only (the SC_year tag). To take one off the Agenda, set it back to Draft.</p>';
	echo '<table class="widefat striped"><thead><tr><th>Cal. #</th><th>Agenda date</th><th>Agenda text</th><th>Full title</th><th>Category</th><th>Place (flag)</th><th>What happens</th></tr></thead><tbody>';
	foreach ( $plan as $p ) {
		$r = $p['row'];
		if ( 'exists' === $p['state'] ) {
			$what = 'Already there (<a href="' . esc_url( get_edit_post_link( $p['post'] ) ) . '">edit</a>)';
		} elseif ( 'nocat' === $p['state'] ) {
			$what = '<strong>Skipped: no category &ldquo;' . esc_html( $r['cat'] ) . '&rdquo;</strong>';
		} else {
			$what = 'Will be added (Pending Review)';
		}
		echo '<tr><td>' . (int) $r['n'] . '</td><td>' . esc_html( apt_ag_label( $r ) ) . '</td><td>' . esc_html( apt_ag_short( $r, $p['cat'] ) ) . '</td><td>' . wp_kses( $r['title'], $kses ) . '</td><td>'
			. ( $p['cat'] ? esc_html( $p['cat']->name ) : '&ndash;' ) . '</td><td>' . ( '' !== $r['loc'] ? esc_html( $r['loc'] ) : '<em>none (calendar says ' . esc_html( $r['venue'] ) . ')</em>' ) . '</td><td>' . wp_kses_post( $what ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:1em">';
	echo '<input type="hidden" name="action" value="apt_ag_create">';
	wp_nonce_field( 'apt_ag_create' );
	echo '<button class="button button-primary" type="submit"' . ( $new ? '' : ' disabled' ) . '>Add ' . (int) $new . ' to the Agenda</button> ';
	echo '<a class="button" href="' . esc_url( admin_url( 'edit.php?post_status=pending' ) ) . '">View pending</a></form>';
	echo '<p class="description">Running it again never adds a second copy. If you move one to the trash, it is not recreated.</p></div>';
}

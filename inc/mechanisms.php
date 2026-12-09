<?php
/**
 * APT mechanisms: the reference list, and the categories on the site
 * compared with it (Tools → Content check, section 9).
 *
 * The reference is the ASEAN Secretariat's "APT Mechanisms List" (edition
 * below): 59 mechanisms at seven levels. Each mechanism is a category under
 * Statements: level › pillar › mechanism (e.g. SOM Level › Political Security
 * Cooperations › SOMTC+3); the Summit is the level category itself.
 *
 * Content check lists what differs, and proposes fixes that an editor ticks
 * and applies: names and descriptions as in the reference, a mechanism moved
 * to its reference level (with a 301 from its old address), missing
 * mechanisms created, empty extra categories deleted. Anything that needs a
 * judgement (a category with posts that is not in the reference) is listed,
 * not changed.
 *
 * A new edition of the list: update APT_MECH_EDITION and apt_mech_reference().
 *
 * @package apt-v2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_MECH_EDITION = 'APT Mechanisms List, November 2025';

/** The level categories: key => [ category ID, label ]. */
function apt_mech_levels() {
	return array(
		'leader'   => array( 41, 'Summit (Leaders)' ),
		'minister' => array( 43, 'Ministerial' ),
		'som'      => array( 280, 'SOM' ),
		'dg'       => array( 377, 'Directors-General' ),
		'cpr'      => array( 409, 'CPR' ),
		'wg'       => array( 373, 'Working/Expert Group' ),
		'other'    => array( 399, 'Other Tracks' ),
	);
}

/**
 * The reference: [ label, full name, level, pillar ('ps' | 'ec' | 'sc' |
 * 'tr15' | 'tr2'), names that count as this mechanism on the site (the first
 * is the one to use), how many mechanisms it counts for, words that pick it
 * out by description when two categories share a name ].
 */
function apt_mech_reference() {
	$m = function ( $label, $full, $level, $pillar, $names = array(), $count = 1, $key = '' ) {
		return array( 'label' => $label, 'full' => $full, 'level' => $level, 'pillar' => $pillar, 'names' => $names ? $names : array( $label ), 'count' => $count, 'key' => $key );
	};
	return array(
		// Leader.
		$m( 'APT Summit', 'ASEAN Plus Three Summit', 'leader', '', array( 'Summit Level Statements' ) ),
		// Ministers.
		$m( 'APT FMM', 'ASEAN Plus Three Foreign Ministers Meeting', 'minister', 'ps' ),
		$m( 'AMMTC+3 Consultation', 'ASEAN Plus Three Ministerial Meeting on Transnational Crime Consultation', 'minister', 'ps', array( 'AMMTC+3' ) ),
		$m( 'AEM+3', 'ASEAN Economic Ministers Plus Three Consultation', 'minister', 'ec' ),
		$m( 'AFMGM+3', 'ASEAN+3 Finance Ministers’ and Central Bank Governors’ Meeting', 'minister', 'ec' ),
		$m( 'M-ATM+3', 'Meeting of ASEAN Plus Three Tourism Ministers', 'minister', 'ec' ),
		$m( 'AMAF+3', 'ASEAN Plus Three Ministers on Agriculture and Forestry', 'minister', 'ec' ),
		$m( 'AMEM+3', 'ASEAN Plus Three Ministers’ Meeting on Energy', 'minister', 'ec' ),
		$m( 'APT EMM (Environment)', 'ASEAN Plus Three Ministers Meeting on Environment', 'minister', 'sc', array( 'AMME+3 (EMM)', 'AMME+3' ) ),
		$m( 'AMMSWD+3', 'ASEAN Plus Three Ministerial Meeting on Social Welfare and Development', 'minister', 'sc' ),
		$m( 'AMMY+3', 'ASEAN Plus Three Ministerial Meeting on Youth', 'minister', 'sc' ),
		$m( 'ACCSM+3 HCSM', 'ASEAN Plus Three Cooperation on Civil Service Matters Head of Civil Service Meeting', 'minister', 'sc', array( 'ACCSM+3 HCSM', 'ACCSM+3' ) ),
		$m( 'ALMM+3', 'ASEAN Plus Three Labour Ministers Meeting', 'minister', 'sc' ),
		$m( 'AMCA+3', 'ASEAN Plus Three Ministers Meeting on Culture and Arts', 'minister', 'sc' ),
		$m( 'AMRI+3', 'ASEAN Plus Three Ministers’ Meeting Responsible for Information', 'minister', 'sc' ),
		$m( 'APT EMM (Education)', 'ASEAN Plus Three Education Ministers’ Meeting', 'minister', 'sc', array( 'APT EMM' ) ),
		$m( 'AHMM+3', 'ASEAN Plus Three Health Ministers Meeting', 'minister', 'sc' ),
		// Senior officials.
		$m( 'APT SOM', 'ASEAN Plus Three Senior Officials Meeting', 'som', 'ps' ),
		$m( 'SOMTC+3 Consultation', 'ASEAN Plus Three Senior Officials Meeting on Transnational Crime Consultation', 'som', 'ps', array( 'SOMTC+3' ) ),
		$m( 'ASOD+3 Consultation', 'ASEAN Plus Three Senior Officials Meeting on Drug Matters Consultation', 'som', 'ps', array( 'ASOD+3' ) ),
		$m( 'SEOM+3', 'ASEAN Senior Economic Officials - Plus Three Consultation', 'som', 'ec', array( 'SEOM+3', 'SEOM Plus Three' ) ),
		$m( 'AFCDM+3', 'ASEAN+3 Finance and Central Bank Deputies’ Meeting', 'som', 'ec' ),
		$m( 'APT NTOs', 'Meeting of the ASEAN Plus Three National Tourism Organisations', 'som', 'ec', array( 'APT NTOs', 'ASEAN NTOs+3' ) ),
		$m( 'SOM AMAF+3', 'ASEAN Senior Officials on Agriculture and Forestry Plus Three Meeting', 'som', 'ec', array( 'SOM AMAF+3', 'SOM-AMAF+3' ) ),
		$m( 'SOME+3 EPGG', 'ASEAN Plus Three Senior Officials Meeting on Energy Policy Governing Group', 'som', 'ec', array( 'SOME+3 EPGG', 'SOME+3 EPPG' ) ),
		$m( 'ASOMM+3', 'ASEAN Plus Three Senior Officials on Minerals', 'som', 'ec' ),
		$m( 'COSTI+3', 'ASEAN Plus Three Committee on Science, Technology, and Innovation', 'som', 'ec' ),
		$m( 'APT SOME', 'ASEAN Plus Three Senior Officials on Environment', 'som', 'sc' ),
		$m( 'SOMRDPE+3', 'ASEAN Plus Three Senior Officials Meeting on Rural Development and Poverty Eradication', 'som', 'sc' ),
		$m( 'SOMSWD+3', 'ASEAN Plus Three Senior Officials Meeting on Social Welfare and Development', 'som', 'sc', array( 'SOMSWD+3', 'ASOMSWD+3' ) ),
		$m( 'SOMY+3', 'ASEAN Plus Three Senior Officials Meeting on Youth', 'som', 'sc' ),
		$m( 'ACW+3', 'ASEAN Plus Three Committee on Women', 'som', 'sc' ),
		$m( 'ACCSM+3 SOM', 'Senior Officials Meeting for the ASEAN Plus Three Cooperation on Civil Service Matters', 'som', 'sc' ),
		$m( 'SLOM+3', 'ASEAN Plus Three Senior Labour Officials Meeting', 'som', 'sc' ),
		$m( 'SOMCA+3', 'ASEAN Plus Three Senior Officials Meeting on Culture and Arts', 'som', 'sc' ),
		$m( 'SOMRI+3', 'ASEAN Plus Three Senior Officials’ Meeting Responsible for Information', 'som', 'sc' ),
		$m( 'SOM-ED+3', 'ASEAN Plus Three Senior Officials’ Meeting on Education', 'som', 'sc', array( 'SOM-ED+3', 'SOMED+3' ) ),
		$m( 'SOMHD+3', 'ASEAN Plus Three Senior Officials’ Meeting on Health and Development', 'som', 'sc', array( 'SOMHD+3', 'SOMHD Plus Three' ) ),
		// Directors-General.
		$m( 'DGICM+3 Consultation', 'ASEAN Directors-General of Immigration Departments and Heads of Consular Affairs Divisions of Ministries of Foreign Affairs Meeting Plus Three Consultation', 'dg', 'ps', array( 'DGICM+3' ) ),
		$m( 'DGs of Agricultural Statistics and Information', 'Directors-General of Agricultural Statistics and Information in ASEAN Plus Three Countries', 'dg', 'ec', array( 'Directors-General of Agricultural Statistics and Information in ASEAN Plus Three Countries' ) ),
		$m( 'APTERR Council', 'ASEAN Plus Three Emergency Rice Reserve Council', 'dg', 'ec' ),
		// Committee of Permanent Representatives.
		$m( 'CPR Plus Three', 'Committee of Permanent Representatives to ASEAN and Ambassadors of the Plus Three countries to ASEAN', 'cpr', 'ps', array( 'CPR+3', 'CPR Plus Three' ) ),
		// Working and expert groups.
		$m( 'APTWG', 'ASEAN Plus Three Working Group', 'wg', 'ps', array( 'APTWG' ), 1, 'asean plus three working group' ),
		$m( 'CMIM Task Force', 'Chiang Mai Initiative Multilateralization (CMIM) Task Force', 'wg', 'ec', array( 'CMIM Task Force', 'WG CMIM' ) ),
		$m( 'AMRO Working Committee', 'Working Group for ASEAN+3 Macroeconomic Research Office related matters', 'wg', 'ec' ),
		$m( 'Working Groups of ASEAN+3 Future Initiatives', 'Working Groups of ASEAN+3 Future Initiatives', 'wg', 'ec', array( 'Working Group of ASEAN+3 Future Initiatives', 'Working Groups of ASEAN+3 Future Initiatives' ) ),
		$m( '5 TF under ABMI', 'TF1: Promoting Issuance of Local Currency Denominated Bonds; TF2: Facilitating Demand for Local Currency Denominated Bonds; TF3: Improving the Regulatory Framework; TF4: Improving Related Infrastructure for the Bond Market; Technical Assistance Coordinating Team (TACT)', 'wg', 'ec', array( 'ABMI Task Forces' ), 5 ), // not "TF+3": that category holds the ASEAN+3 Task Force, another body
		$m( 'ASEAN+3 DRFI', 'ASEAN+3 Disaster Risk Financing Initiative (DRFI)', 'wg', 'ec', array( 'ASEAN+3 DRFI' ) ),
		$m( 'ACCMSME+3', 'ASEAN Coordinating Committee on Micro, Small and Medium Enterprises', 'wg', 'ec' ),
		$m( 'WG on Student Mobility and QA', 'Working Group on Student Mobility and Quality Assurance of Higher Education among ASEAN Plus Three Countries', 'wg', 'sc', array( 'WG on Student Mobility and QA' ), 1, 'student mobility' ),
		$m( 'ACGS', 'ASEAN Plus Three Center for the Gifted in Science', 'wg', 'ec' ),
		$m( 'APT FETN', 'ASEAN Plus Three Field Epidemiology Training Network', 'wg', 'sc', array( 'ASEAN+3 FETN', 'APT FETN' ) ),
		$m( 'APT UHC Network', 'ASEAN Plus Three Universal Health Coverage Network', 'wg', 'sc', array( 'UHC', 'APT UHC Network' ) ),
		// Other tracks.
		$m( 'EAF', 'East Asia Forum', 'other', 'tr15' ),
		$m( 'NEAT', 'Network of East Asia Think-Tanks', 'other', 'tr2', array( 'NEAT CCM', 'NEAT' ) ),
	);
}

/** Names compared loosely: "SEOM Plus Three" = "SEOM+3", case and spaces ignored. */
function apt_mech_norm( $s ) {
	$s = strtolower( html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' ) );
	$s = str_replace( array( '’', '‘', '&' ), array( "'", "'", ' and ' ), $s );
	$s = preg_replace( '/\s*(plus\s*three|\+\s*3)\b/', '+3', $s );
	return preg_replace( '/[^a-z0-9+]/', '', $s );
}

/** The level a category sits at ('leader', 'som'…), or ''. */
function apt_mech_level_of( $cat_id ) {
	$map = array();
	foreach ( apt_mech_levels() as $k => $l ) {
		$map[ $l[0] ] = $k;
	}
	foreach ( array_merge( array( (int) $cat_id ), get_ancestors( (int) $cat_id, 'category' ) ) as $a ) {
		if ( isset( $map[ $a ] ) ) {
			return $map[ $a ];
		}
	}
	return '';
}

/** The mechanism categories on the site: level › pillar › mechanism, and the Summit. */
function apt_mech_site_categories() {
	$out = array( 41 => get_category( 41 ) );
	foreach ( apt_mech_levels() as $k => $l ) {
		if ( 'leader' === $k ) {
			continue;
		}
		foreach ( get_categories( array( 'parent' => $l[0], 'hide_empty' => false ) ) as $pillar ) {
			foreach ( get_categories( array( 'parent' => $pillar->term_id, 'hide_empty' => false ) ) as $c ) {
				$out[ $c->term_id ] = $c;
			}
		}
	}
	return array_filter( $out );
}

/** The pillar category under a level: by its kind ('ps', 'ec', 'sc', 'tr15', 'tr2'), or by name. */
function apt_mech_pillar( $level, $kind, $name = '' ) {
	$levels = apt_mech_levels();
	if ( ! isset( $levels[ $level ] ) ) {
		return 0;
	}
	$words = array( 'ps' => 'political', 'ec' => 'economic', 'sc' => 'socio', 'tr15' => '1.5', 'tr2' => 'track 2' );
	foreach ( get_categories( array( 'parent' => $levels[ $level ][0], 'hide_empty' => false ) ) as $p ) {
		$n = strtolower( html_entity_decode( $p->name, ENT_QUOTES, 'UTF-8' ) );
		if ( ( '' !== $name && apt_mech_norm( $p->name ) === apt_mech_norm( $name ) ) || ( isset( $words[ $kind ] ) && false !== strpos( str_replace( "\xc2\xa0", ' ', $n ), $words[ $kind ] ) ) ) {
			return (int) $p->term_id;
		}
	}
	return 0;
}

/**
 * The comparison: [ 'rows' => per reference mechanism [ ref, cat|null, status ],
 * 'extra' => site categories not in the reference, 'fixes' => proposed changes ].
 */
function apt_mech_compare() {
	$site  = apt_mech_site_categories();
	$used  = array();
	$rows  = array();
	$fixes = array();
	foreach ( apt_mech_reference() as $i => $ref ) {
		$cands = array();
		foreach ( $site as $c ) {
			if ( isset( $used[ $c->term_id ] ) ) {
				continue;
			}
			$by_name = in_array( apt_mech_norm( $c->name ), array_map( 'apt_mech_norm', $ref['names'] ), true );
			$by_key  = '' !== $ref['key'] && false !== strpos( apt_mech_norm( $c->description ), apt_mech_norm( $ref['key'] ) );
			if ( $by_name || $by_key ) {
				$cands[] = array( $c, $by_key ? 2 : 1 );
			}
		}
		usort( $cands, function ( $a, $b ) { return $b[1] - $a[1]; } );
		$cat = $cands ? $cands[0][0] : null;
		if ( $ref['key'] && $cat && 1 === $cands[0][1] && count( $cands ) > 1 ) {
			$cat = null; // two with the name, neither described as this one
		}
		if ( ! $cat ) {
			$rows[] = array( $ref, null, 'missing' );
			$pillar = apt_mech_pillar( $ref['level'], $ref['pillar'] );
			if ( $pillar ) {
				$fixes[] = array( 'type' => 'create', 'key' => 'create|' . $i, 'ref' => $i, 'parent' => $pillar, 'value' => $ref['names'][0], 'desc' => $ref['full'], 'on' => ! in_array( $ref['label'], array( 'ACCMSME+3', '5 TF under ABMI' ), true ) );
			}
			continue;
		}
		$used[ $cat->term_id ] = true;
		$level  = apt_mech_level_of( $cat->term_id );
		$status = array();
		if ( 'leader' !== $ref['level'] ) {
			if ( $level !== $ref['level'] ) {
				$status[] = 'level';
				$cur    = get_category( $cat->parent );
				$target = apt_mech_pillar( $ref['level'], $ref['pillar'], $cur ? $cur->name : '' );
				if ( $target ) {
					$fixes[] = array( 'type' => 'move', 'key' => 'move|' . $cat->term_id, 'term' => $cat->term_id, 'parent' => $target, 'from' => $level, 'to' => $ref['level'], 'on' => true );
				}
			}
			if ( trim( html_entity_decode( $cat->name, ENT_QUOTES, 'UTF-8' ) ) !== $ref['names'][0] ) {
				$status[] = 'name';
				$fixes[]  = array( 'type' => 'name', 'key' => 'name|' . $cat->term_id, 'term' => $cat->term_id, 'old' => $cat->name, 'value' => $ref['names'][0], 'on' => true );
			}
			$desc = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $cat->description ), ENT_QUOTES, 'UTF-8' ) ) );
			if ( apt_mech_norm( $desc ) !== apt_mech_norm( $ref['full'] ) || $desc !== $cat->description ) {
				$status[] = 'desc';
				$fixes[]  = array( 'type' => 'desc', 'key' => 'desc|' . $cat->term_id, 'term' => $cat->term_id, 'old' => $cat->description, 'value' => $ref['full'], 'on' => true );
			}
		}
		$rows[] = array( $ref, $cat, $status ? implode( ',', $status ) : 'ok' );
	}
	$extra = array();
	foreach ( $site as $c ) {
		if ( ! isset( $used[ $c->term_id ] ) ) {
			$extra[] = $c;
			if ( 0 === (int) $c->count && ! get_categories( array( 'parent' => $c->term_id, 'hide_empty' => false ) ) ) {
				$fixes[] = array( 'type' => 'delete', 'key' => 'delete|' . $c->term_id, 'term' => $c->term_id, 'old' => $c->name, 'on' => true );
			}
		}
	}
	return array( 'rows' => $rows, 'extra' => $extra, 'fixes' => $fixes );
}

/** A category's address as a path (/category/…/), for redirects. */
function apt_mech_path( $cat_id ) {
	return (string) wp_parse_url( get_category_link( (int) $cat_id ), PHP_URL_PATH );
}

/* ---------- Applying the ticked fixes ---------- */

add_action( 'admin_init', function () {
	if ( empty( $_POST['apt_mech_apply'] ) ) {
		return;
	}
	check_admin_referer( 'apt_mech_apply' );
	if ( ! current_user_can( 'manage_categories' ) ) {
		wp_die( esc_html__( 'You cannot change categories.', 'akseki-vi' ) );
	}
	$want   = isset( $_POST['fix'] ) ? (array) wp_unslash( $_POST['fix'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each value sanitized below
	$done   = array();
	$failed = array();
	// Only fixes the site still proposes are applied (recomputed now).
	foreach ( apt_mech_compare()['fixes'] as $f ) {
		if ( empty( $want[ $f['key'] ]['on'] ) ) {
			continue;
		}
		$value = isset( $want[ $f['key'] ]['value'] ) ? trim( sanitize_text_field( $want[ $f['key'] ]['value'] ) ) : ( $f['value'] ?? '' );
		switch ( $f['type'] ) {
			case 'name':
				$r = '' !== $value ? wp_update_term( $f['term'], 'category', array( 'name' => $value ) ) : new WP_Error( 'empty', 'empty name' );
				$label = sprintf( 'Renamed "%s" to "%s"', $f['old'], $value );
				break;
			case 'desc':
				$r = wp_update_term( $f['term'], 'category', array( 'description' => $value ) );
				$label = sprintf( 'Description of "%s"', get_cat_name( $f['term'] ) );
				break;
			case 'move':
				$old = apt_mech_path( $f['term'] );
				$r   = wp_update_term( $f['term'], 'category', array( 'parent' => (int) $f['parent'] ) );
				clean_term_cache( $f['term'], 'category' );
				$new = apt_mech_path( $f['term'] );
				if ( ! is_wp_error( $r ) && $old && $new && $old !== $new && function_exists( 'apt_rd_add' ) ) {
					apt_rd_add( $old, $new, 301, 'Mechanism moved to its reference level (' . APT_MECH_EDITION . ')' );
				}
				$label = sprintf( 'Moved "%s" to %s (old address redirects)', get_cat_name( $f['term'] ), apt_mech_levels()[ $f['to'] ][1] );
				break;
			case 'create':
				$r = '' !== $value ? wp_insert_term( $value, 'category', array( 'parent' => (int) $f['parent'], 'description' => $f['desc'] ) ) : new WP_Error( 'empty', 'empty name' );
				$label = sprintf( 'Created "%s"', $value );
				break;
			case 'delete':
				$c = get_category( $f['term'] );
				$r = ( $c && 0 === (int) $c->count ) ? wp_delete_term( $f['term'], 'category' ) : new WP_Error( 'has_posts', 'it has posts now' );
				$label = sprintf( 'Deleted the empty "%s"', $f['old'] );
				break;
			default:
				continue 2;
		}
		if ( is_wp_error( $r ) || false === $r ) {
			$failed[] = $label . ': ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'failed' );
		} else {
			$done[] = $label;
		}
	}
	set_transient( 'apt_mech_result_' . get_current_user_id(), array( $done, $failed ), 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'tools.php?page=apt-content-check#apt-cc-mech' ) );
	exit;
} );

/* ---------- Section 9 of Content check ---------- */

function apt_mech_section_html() {
	$cmp    = apt_mech_compare();
	$levels = apt_mech_levels();
	$total  = array_sum( array_map( function ( $r ) { return $r[0]['count']; }, $cmp['rows'] ) );
	$ok     = count( array_filter( $cmp['rows'], function ( $r ) { return 'ok' === $r[2]; } ) );
	$out    = '<h2 id="apt-cc-mech">' . esc_html__( '9. Mechanisms', 'akseki-vi' ) . '</h2>';
	$out   .= '<p>' . esc_html( sprintf( /* translators: 1: edition, 2: count */ __( 'Compared with the %1$s (%2$d mechanisms). Each mechanism is a category under Statements.', 'akseki-vi' ), APT_MECH_EDITION, $total ) ) . '</p>';

	$res = get_transient( 'apt_mech_result_' . get_current_user_id() );
	if ( $res ) {
		delete_transient( 'apt_mech_result_' . get_current_user_id() );
		if ( $res[0] ) {
			$out .= '<div class="notice notice-success inline"><p><strong>' . esc_html__( 'Done:', 'akseki-vi' ) . '</strong></p><ul style="list-style:disc;margin-left:20px">' . implode( '', array_map( function ( $t ) { return '<li>' . esc_html( $t ) . '</li>'; }, $res[0] ) ) . '</ul></div>';
		}
		if ( $res[1] ) {
			$out .= '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'Not done:', 'akseki-vi' ) . '</strong></p><ul style="list-style:disc;margin-left:20px">' . implode( '', array_map( function ( $t ) { return '<li>' . esc_html( $t ) . '</li>'; }, $res[1] ) ) . '</ul></div>';
		}
	}

	if ( $ok === count( $cmp['rows'] ) && ! $cmp['extra'] ) {
		return $out . '<p>' . apt_content_check_badge( true, __( 'Every mechanism is on the site at its level, with its reference name and description.', 'akseki-vi' ) ) . '</p>';
	}

	// The differences.
	$labels = array( 'missing' => __( 'Not on the site', 'akseki-vi' ), 'level' => __( 'Wrong level', 'akseki-vi' ), 'name' => __( 'Name differs', 'akseki-vi' ), 'desc' => __( 'Description differs', 'akseki-vi' ) );
	$out   .= '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>' . esc_html__( 'Mechanism (reference)', 'akseki-vi' ) . '</th><th>' . esc_html__( 'Level', 'akseki-vi' ) . '</th><th>' . esc_html__( 'On the site', 'akseki-vi' ) . '</th><th>' . esc_html__( 'What differs', 'akseki-vi' ) . '</th></tr></thead><tbody>';
	foreach ( $cmp['rows'] as $r ) {
		list( $ref, $cat, $st ) = $r;
		if ( 'ok' === $st ) {
			continue;
		}
		$what = array();
		foreach ( explode( ',', $st ) as $s ) {
			$what[] = $labels[ $s ];
		}
		$site = $cat ? '<a href="' . esc_url( get_edit_term_link( $cat->term_id, 'category' ) ) . '">' . esc_html( html_entity_decode( $cat->name, ENT_QUOTES, 'UTF-8' ) ) . '</a> <span class="description">(' . esc_html( $levels[ apt_mech_level_of( $cat->term_id ) ][1] ?? '?' ) . ')</span>' : '—';
		$out .= '<tr><td><strong>' . esc_html( $ref['label'] ) . '</strong>' . ( $ref['count'] > 1 ? ' <span class="description">(' . (int) $ref['count'] . ')</span>' : '' ) . '<br><span class="description">' . esc_html( $ref['full'] ) . '</span></td><td>' . esc_html( $levels[ $ref['level'] ][1] ) . '</td><td>' . $site . '</td><td>' . esc_html( implode( ', ', $what ) ) . '</td></tr>';
	}
	$out .= '</tbody></table>';
	$out .= '<p class="description">' . esc_html( sprintf( /* translators: 1: ok, 2: rows */ __( '%1$d of %2$d reference entries match exactly.', 'akseki-vi' ), $ok, count( $cmp['rows'] ) ) ) . '</p>';

	// Categories that are not in the reference.
	if ( $cmp['extra'] ) {
		$out .= '<h3>' . esc_html__( 'On the site, not in the reference', 'akseki-vi' ) . '</h3><ul style="list-style:disc;margin-left:20px">';
		foreach ( $cmp['extra'] as $c ) {
			$out .= '<li><a href="' . esc_url( get_edit_term_link( $c->term_id, 'category' ) ) . '">' . esc_html( html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' ) ) . '</a> <span class="description">(' . esc_html( $levels[ apt_mech_level_of( $c->term_id ) ][1] ?? '?' ) . ', ' . esc_html( sprintf( /* translators: %d: posts */ _n( '%d post', '%d posts', (int) $c->count, 'akseki-vi' ), (int) $c->count ) ) . ')</span>'
				. ( (int) $c->count ? ' — ' . esc_html__( 'your decision: keep (no longer in the list), merge into another mechanism (move its posts), or rename to a reference name', 'akseki-vi' ) : '' ) . '</li>';
		}
		$out .= '</ul>';
	}

	// The proposed fixes.
	if ( $cmp['fixes'] && current_user_can( 'manage_categories' ) ) {
		$out .= '<h3>' . esc_html__( 'Proposed fixes', 'akseki-vi' ) . '</h3><p>' . esc_html__( 'Untick anything you do not want, adjust names if needed, then apply. Moving a category changes its address: a 301 from the old address is added in Tools → Redirects.', 'akseki-vi' ) . '</p>'
			. '<form method="post">' . wp_nonce_field( 'apt_mech_apply', '_wpnonce', true, false ) . '<input type="hidden" name="apt_mech_apply" value="1">'
			. '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:2em"></th><th>' . esc_html__( 'Change', 'akseki-vi' ) . '</th><th>' . esc_html__( 'Now', 'akseki-vi' ) . '</th><th>' . esc_html__( 'Becomes', 'akseki-vi' ) . '</th></tr></thead><tbody>';
		foreach ( $cmp['fixes'] as $f ) {
			$n    = 'fix[' . esc_attr( $f['key'] ) . ']';
			$box  = '<input type="checkbox" name="' . $n . '[on]" value="1"' . checked( $f['on'], true, false ) . '>';
			$edit = function ( $v ) use ( $n ) { return '<input type="text" class="regular-text" style="width:100%" name="' . $n . '[value]" value="' . esc_attr( $v ) . '">'; };
			switch ( $f['type'] ) {
				case 'name':
					$row = array( __( 'Rename', 'akseki-vi' ), esc_html( html_entity_decode( $f['old'], ENT_QUOTES, 'UTF-8' ) ), $edit( $f['value'] ) );
					break;
				case 'desc':
					$row = array( sprintf( /* translators: %s: category */ __( 'Description of %s', 'akseki-vi' ), get_cat_name( $f['term'] ) ), '<span class="description">' . esc_html( wp_strip_all_tags( $f['old'] ) ) . '</span>', $edit( $f['value'] ) );
					break;
				case 'move':
					$row = array( sprintf( /* translators: %s: category */ __( 'Move %s', 'akseki-vi' ), get_cat_name( $f['term'] ) ), esc_html( $levels[ $f['from'] ][1] ?? '?' ), esc_html( $levels[ $f['to'] ][1] . ' › ' . get_cat_name( $f['parent'] ) ) );
					break;
				case 'create':
					$row = array( __( 'Create', 'akseki-vi' ) . ' <span class="description">(' . esc_html( $levels[ apt_mech_reference()[ $f['ref'] ]['level'] ][1] . ' › ' . get_cat_name( $f['parent'] ) ) . ')</span>', '—', $edit( $f['value'] ) . '<br><span class="description">' . esc_html( $f['desc'] ) . '</span>' );
					break;
				case 'delete':
					$row = array( __( 'Delete (empty, not in the reference)', 'akseki-vi' ), esc_html( html_entity_decode( $f['old'], ENT_QUOTES, 'UTF-8' ) ), '—' );
					break;
				default:
					continue 2;
			}
			$out .= '<tr><td>' . $box . '</td><td>' . $row[0] . '</td><td>' . $row[1] . '</td><td>' . $row[2] . '</td></tr>';
		}
		$out .= '</tbody></table><p><button class="button button-primary">' . esc_html__( 'Apply the ticked fixes', 'akseki-vi' ) . '</button></p></form>';
	}
	return $out;
}

/* ---------- The APT Mechanisms page (page-mechanisms.php) ---------- */

/**
 * Mechanisms whose home is another site: their entry on the page links
 * there, and their pages on this site redirect there (set up below).
 * Reference label => [ address, [ paths on this site that redirect ] ].
 */
function apt_mech_external() {
	return array(
		'CMIM Task Force'        => array( 'https://amro-asia.org/about-amro/amro-and-the-cmim/', array( '/about-cmim/', '/category/statements-and-declarations/working-expert-group/economic-cooperations-working-expert-group/wg-cmim/' ) ),
		'AMRO Working Committee' => array( 'https://www.amro-asia.org/about-amro/who-we-are/', array( '/about-amro-working-committee/', '/category/statements-and-declarations/working-expert-group/economic-cooperations-working-expert-group/amro-working-committee/' ) ),
	);
}

/**
 * A meeting, or an information page about the mechanism ("What is the
 * CMIM?", "About AMRO", a post named after the mechanism)? Meetings carry a
 * number ("27th APT FMM"); information pages carry none and start with
 * "About"/"What is" or repeat the mechanism's name.
 */
function apt_mech_is_info_post( $post_id, $ref ) {
	$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '/\d/', preg_replace( '/\+\s*3\b/', '', $title ) ) ) { // "+3" is not a meeting number
		return false;
	}
	if ( preg_match( '/^\s*(about|what\s+is)\b/i', $title ) ) {
		return true;
	}
	$t = apt_mech_norm( $title );
	foreach ( array_merge( array( $ref['label'], $ref['full'] ), $ref['names'] ) as $n ) {
		$n = apt_mech_norm( $n );
		if ( '' !== $t && ( $t === $n || false !== strpos( $n, $t ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Per reference mechanism: [ ref, category ID|0, latest meeting post ID|0 ].
 * The latest meeting skips information pages; for the Summit it is the
 * summit page, not one of its documents. Cached for 6 hours.
 */
function apt_mechpage_rows() {
	$rows = get_transient( 'apt_mechpage_rows_v3' );
	if ( is_array( $rows ) ) {
		return $rows;
	}
	$rows = array();
	foreach ( apt_mech_compare()['rows'] as $r ) {
		list( $ref, $cat ) = $r;
		$latest = 0;
		if ( $cat && $cat->count ) {
			$ids = get_posts( array( 'cat' => $cat->term_id, 'posts_per_page' => 10, 'fields' => 'ids', 'no_found_rows' => true, 'post_status' => 'publish' ) );
			foreach ( $ids as $id ) {
				if ( ! apt_mech_is_info_post( $id, $ref ) ) {
					$latest = function_exists( 'apt_summit_main' ) ? (int) apt_summit_main( $id ) : (int) $id;
					break;
				}
			}
		}
		$rows[] = array( $ref, $cat ? (int) $cat->term_id : 0, $latest, $cat ? (int) $cat->count : 0 );
	}
	set_transient( 'apt_mechpage_rows_v3', $rows, 6 * HOUR_IN_SECONDS );
	return $rows;
}

// A category or post changed: the page rebuilds its list on the next view.
foreach ( array( 'created_category', 'edited_category', 'delete_category', 'save_post_post', 'deleted_post' ) as $apt_mech_hook ) {
	add_action( $apt_mech_hook, function () {
		delete_transient( 'apt_mechpage_rows_v3' );
	} );
}

/** Where the mechanisms are listed: their section on Areas of Cooperation. */
function apt_mechpage_url() {
	return home_url( '/about-apt/areas-of-cooperation/' ) . '#mechanisms';
}

/** One mechanism, as a list item. */
function apt_mechpage_item( $r ) {
	list( $ref, $cat_id, $latest ) = $r;
	$count = isset( $r[3] ) ? (int) $r[3] : 0;
	$ext   = apt_mech_external();
	$name  = esc_html( $ref['label'] );
	if ( isset( $ext[ $ref['label'] ] ) ) {
		$name = '<a class="apt-ext" href="' . esc_url( $ext[ $ref['label'] ][0] ) . '" rel="external">' . $name . '<span class="sr-only"> (AMRO website)</span></a>';
	} elseif ( $cat_id && $count ) {
		$name = '<a href="' . esc_url( get_category_link( $cat_id ) ) . '">' . $name . '</a>';
	}
	$out  = '<li class="apt-mech-item"><span class="apt-mech-name">' . $name . '</span>';
	$out .= '<span class="apt-mech-full">' . esc_html( $ref['full'] ) . '</span>';
	if ( $latest ) {
		$out .= '<span class="apt-mech-latest">Latest: ' . esc_html( wp_strip_all_tags( akseki_get_shortname( get_the_title( $latest ), $latest, 0 ) ) ) . ' · ' . esc_html( get_the_date( 'j M Y', $latest ) ) . '</span>';
	}
	return $out . '</li>';
}


// The mechanisms used to have their own page: its address goes to the
// section on Areas of Cooperation (links in old emails, Google, bookmarks).
add_action( 'template_redirect', function () {
	$path = trailingslashit( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only
	if ( '/about-apt/mechanisms/' === $path ) {
		wp_safe_redirect( apt_mechpage_url(), 301 );
		exit;
	}
}, 4 );

/**
 * Once, the first time an administrator opens the dashboard after this file
 * is uploaded: the "APT Mechanisms" menu item goes (the list is now a section
 * of Areas of Cooperation) and the old page moves to the bin.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'apt_mechpage_v2' ) || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'delete_pages' ) ) {
		return;
	}
	$page    = get_page_by_path( 'about-apt/mechanisms' );
	$page_id = $page ? (int) $page->ID : 0;
	foreach ( (array) get_nav_menu_locations() as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( (int) $menu ) as $it ) {
			if ( ( $page_id && 'page' === $it->object && (int) $it->object_id === $page_id ) || false !== strpos( (string) $it->url, '/about-apt/mechanisms' ) ) {
				wp_delete_post( (int) $it->ID, true ); // a menu item
			}
		}
	}
	if ( $page_id ) {
		wp_trash_post( $page_id );
	}
	update_option( 'apt_mechpage_v2', 1, false );
} );

/**
 * Once, the first time an administrator opens the dashboard after this file
 * is uploaded: 301s from the CMIM and AMRO pages on this site to AMRO's site
 * (Tools → Redirects lists them; remove one there to undo it).
 */
add_action( 'admin_init', function () {
	if ( get_option( 'apt_mech_ext_redirects' ) || ! current_user_can( 'manage_options' ) || ! function_exists( 'apt_rd_add' ) ) {
		return;
	}
	foreach ( apt_mech_external() as $label => $e ) {
		foreach ( $e[1] as $from ) {
			apt_rd_add( $from, $e[0], 301, $label . ': its home is AMRO\'s site' );
		}
	}
	update_option( 'apt_mech_ext_redirects', 1, false );
} );

<?php
/**
 * Plugin Name: APT Figures
 * Description: Shows ASEANstats figures for ASEAN Plus Three: a country table (for the About page) and trade, investment and visitor charts (for the "in figures" page). Reads Google Sheet tabs published as CSV (made by the APT data sync script), keeps a saved copy, and never calls Google while a visitor loads a page.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: apt-figures
 *
 * Shortcodes: [apt_figures] (the figures page) and [apt_country_table] (the table).
 * The About page template can also call apt_fig_country_table().
 * Settings: Settings, APT Figures.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}

define( 'APT_FIG_VERSION', '1.0.0' );

/* ---------------------------------------------------------------- what the sheet holds */

/** The 14 APT countries in table order: code => display name. */
function apt_fig_countries() {
	return array(
		'BN' => 'Brunei Darussalam', 'KH' => 'Cambodia', 'ID' => 'Indonesia', 'LA' => 'Lao PDR',
		'MY' => 'Malaysia', 'MM' => 'Myanmar', 'PH' => 'Philippines', 'SG' => 'Singapore',
		'TH' => 'Thailand', 'TL' => 'Timor-Leste', 'VN' => 'Viet Nam',
		'CN' => 'China', 'JP' => 'Japan', 'KR' => 'Republic of Korea',
	);
}

/** The three partners, in chart order: name used in the sheet => [display name, colour, edge colour]. */
function apt_fig_partners() {
	return array(
		'China'             => array( 'China', '#2c59a7', '' ),
		'Japan'             => array( 'Japan', '#c73935', '' ),
		'Republic of Korea' => array( 'Republic of Korea', '#fbf315', '#bfb800' ),
	);
}

/** Table columns: key => [heading in the sheet, heading shown, how to show it, can be added up]. */
function apt_fig_columns() {
	return array(
		'pop'  => array( 'Population (thousand)', __( 'Population (million)', 'apt-figures' ), 'pop', true ),
		'gdp'  => array( 'GDP, current prices (USD billion)', __( 'GDP (US$ billion)', 'apt-figures' ), 'one', true ),
		'gdpc' => array( 'GDP per capita (USD)', __( 'GDP per capita (US$)', 'apt-figures' ), 'int', false ),
		'xg'   => array( 'Exports of goods (USD million)', __( 'Goods exports (US$ billion)', 'apt-figures' ), 'bn', true ),
		'mg'   => array( 'Imports of goods (USD million)', __( 'Goods imports (US$ billion)', 'apt-figures' ), 'bn', true ),
		'fdi'  => array( 'Inward FDI flows (USD million)', __( 'Inward FDI (US$ billion)', 'apt-figures' ), 'bn', true ),
		'vis'  => array( 'Visitor arrivals (million)', __( 'Visitor arrivals (million)', 'apt-figures' ), 'one', true ),
	);
}

/** The four tabs: key => label on the settings screen. */
function apt_fig_tabs() {
	return array(
		'profile'  => 'Country profile',
		'trade'    => 'Trade in goods',
		'fdi'      => 'FDI from partners',
		'visitors' => 'Visitors from partners',
	);
}

/* ---------------------------------------------------------------- reading the sheet */

/** Turns a CSV text into rows. Handles quotes and line breaks inside quotes. */
function apt_fig_parse_csv( $text ) {
	$text = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text );
	$fh   = fopen( 'php://temp', 'r+' );
	fwrite( $fh, $text );
	rewind( $fh );
	$rows = array();
	// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- fgetcsv complains about the escape argument on PHP 8.4
	while ( false !== ( $r = @fgetcsv( $fh, 0, ',', '"', '' ) ) ) {
		if ( array( null ) === $r ) {
			continue; // empty line
		}
		$rows[] = array_map( 'trim', $r );
	}
	fclose( $fh );
	return $rows;
}

/** "284,438.8", "1 234", "" -> float or null. */
function apt_fig_num( $v ) {
	$v = str_replace( array( ',', ' ', "\xC2\xA0" ), '', (string) $v );
	return ( '' !== $v && is_numeric( $v ) ) ? (float) $v : null;
}

/** Finds the header row (the row that starts with $first) and returns [header => column index], rows after it. */
function apt_fig_split( $rows, $first ) {
	foreach ( $rows as $i => $r ) {
		if ( isset( $r[0] ) && $first === $r[0] ) {
			return array( array_flip( $r ), array_slice( $rows, $i + 1 ) );
		}
	}
	return array( null, array() );
}

/** @return array|WP_Error  the tab's data in a simple form, or an error saying what is wrong. */
function apt_fig_read_tab( $tab, $rows ) {
	if ( 'profile' === $tab ) {
		list( $h, $body ) = apt_fig_split( $rows, 'Country' );
		if ( ! $h || ! isset( $h['Code'] ) ) {
			return new WP_Error( 'shape', 'the header row (Country, Code, ...) was not found' );
		}
		foreach ( apt_fig_columns() as $col ) {
			if ( ! isset( $h[ $col[0] ] ) ) {
				return new WP_Error( 'shape', 'the column "' . $col[0] . '" was not found' );
			}
		}
		$out   = array();
		$year  = 0;
		$known = apt_fig_countries();
		foreach ( $body as $r ) {
			$code = isset( $r[ $h['Code'] ] ) ? strtoupper( $r[ $h['Code'] ] ) : '';
			if ( ! isset( $known[ $code ] ) ) {
				continue; // totals, counts, the ASEAN comparison row
			}
			$row = array();
			foreach ( apt_fig_columns() as $key => $col ) {
				$row[ $key ] = isset( $r[ $h[ $col[0] ] ] ) ? apt_fig_num( $r[ $h[ $col[0] ] ] ) : null;
			}
			$out[ $code ] = $row;
			if ( isset( $h['Year'], $r[ $h['Year'] ] ) ) {
				$year = max( $year, (int) $r[ $h['Year'] ] );
			}
		}
		return $out ? array( 'rows' => $out, 'year' => $year ) : new WP_Error( 'shape', 'no country rows' );
	}

	$specs = array(
		'trade'    => array( 'Reporter', array( 'Partner', 'Year', 'Exports to partner', 'Imports from partner' ) ),
		'fdi'      => array( 'Host', array( 'Source country', 'Year', 'Inward FDI flow (USD million)' ) ),
		'visitors' => array( 'Destination', array( 'Origin', 'Year', 'Visitor arrivals' ) ),
	);
	list( $first, $need ) = $specs[ $tab ];
	list( $h, $body )     = apt_fig_split( $rows, $first );
	if ( ! $h ) {
		return new WP_Error( 'shape', 'the header row (' . $first . ', ...) was not found' );
	}
	foreach ( $need as $n ) {
		if ( ! isset( $h[ $n ] ) ) {
			return new WP_Error( 'shape', 'the column "' . $n . '" was not found' );
		}
	}
	$out = array(); // partner => year => value (trade: [x, m])
	foreach ( $body as $r ) {
		$who = isset( $r[0] ) ? $r[0] : '';
		if ( ( 'trade' === $tab && 'ASEAN' !== $who ) || ( 'fdi' === $tab && 'ASEAN (total)' !== $who ) || ( 'visitors' === $tab && 'ASEAN' !== $who ) ) {
			continue; // only ASEAN as a whole goes on the charts
		}
		$p = $r[ $h[ $need[0] ] ];
		$y = (int) $r[ $h[ $need[1] ] ];
		if ( $y < 1990 || $y > 2100 ) {
			continue;
		}
		if ( 'trade' === $tab ) {
			$out[ $p ][ $y ] = array( apt_fig_num( $r[ $h[ $need[2] ] ] ), apt_fig_num( $r[ $h[ $need[3] ] ] ) );
		} else {
			$out[ $p ][ $y ] = apt_fig_num( $r[ $h[ $need[2] ] ] );
		}
		if ( 'fdi' === $tab && isset( $h['Flag'] ) && ! empty( $r[ $h['Flag'] ] ) ) {
			$out['_flag'][ $y ] = $r[ $h['Flag'] ];
		}
	}
	return $out ? $out : new WP_Error( 'shape', 'no ASEAN rows' );
}

/* ---------------------------------------------------------------- fetching and keeping */

function apt_fig_settings() {
	$s = get_option( 'apt_fig_settings', array() );
	return array_merge( array( 'profile' => '', 'trade' => '', 'fdi' => '', 'visitors' => '', 'figures_page' => '/about-apt/figures/' ), is_array( $s ) ? $s : array() );
}

function apt_fig_data() {
	$d = get_option( 'apt_fig_data', array() );
	return array_merge( array( 'tabs' => array(), 'times' => array(), 'errors' => array() ), is_array( $d ) ? $d : array() );
}

/** @return string|WP_Error the CSV text */
function apt_fig_fetch( $url ) {
	$parts = wp_parse_url( $url );
	$hosts = apply_filters( 'apt_fig_allowed_hosts', array( 'docs.google.com' ) );
	if ( empty( $parts['host'] ) || ! in_array( $parts['host'], $hosts, true ) || ! in_array( $parts['scheme'], array( 'https', 'http' ), true ) ) {
		return new WP_Error( 'url', 'only published Google Sheets addresses (docs.google.com) are accepted' );
	}
	if ( 'https' !== $parts['scheme'] && 'docs.google.com' === $parts['host'] ) {
		return new WP_Error( 'url', 'the address must start with https://' );
	}
	$res = wp_remote_get( $url, array( 'timeout' => 20, 'redirection' => 5, 'limit_response_size' => 3 * MB_IN_BYTES, 'headers' => array( 'Accept' => 'text/csv' ) ) );
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'http', $res->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = (string) wp_remote_retrieve_body( $res );
	if ( 200 !== $code ) {
		return new WP_Error( 'http', 'Google answered ' . $code . ' (is the tab published to the web?)' );
	}
	if ( '' === trim( $body ) || '<' === substr( ltrim( $body ), 0, 1 ) ) {
		return new WP_Error( 'http', 'Google returned a web page, not CSV (publish the tab as CSV)' );
	}
	return $body;
}

/** Refreshes every tab that has an address. A tab that fails keeps its last good copy. */
function apt_fig_refresh() {
	$set  = apt_fig_settings();
	$data = apt_fig_data();
	foreach ( array_keys( apt_fig_tabs() ) as $tab ) {
		if ( '' === trim( $set[ $tab ] ) ) {
			continue;
		}
		$body = apt_fig_fetch( trim( $set[ $tab ] ) );
		$read = is_wp_error( $body ) ? $body : apt_fig_read_tab( $tab, apt_fig_parse_csv( $body ) );
		if ( is_wp_error( $read ) ) {
			$data['errors'][ $tab ] = $read->get_error_message();
			continue;
		}
		$data['tabs'][ $tab ]  = $read;
		$data['times'][ $tab ] = time();
		unset( $data['errors'][ $tab ] );
	}
	update_option( 'apt_fig_data', $data, false );
	return $data;
}

add_action( 'apt_fig_refresh_event', 'apt_fig_refresh' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'apt_fig_refresh_event' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'apt_fig_refresh_event' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'apt_fig_refresh_event' );
} );

/* ---------------------------------------------------------------- numbers on the page */

function apt_fig_fmt( $v, $how ) {
	if ( null === $v ) {
		return '–';
	}
	switch ( $how ) {
		case 'pop':
			return number_format( $v / 1000, 1 );
		case 'bn':
			return number_format( $v / 1000, 1 );
		case 'int':
			return number_format( $v, 0 );
		default:
			return number_format( $v, 1 );
	}
}

function apt_fig_nice( $v ) {
	$e = pow( 10, floor( log10( $v ) ) );
	$f = $v / $e;
	return ( $f <= 1 ? 1 : ( $f <= 2 ? 2 : ( $f <= 2.5 ? 2.5 : ( $f <= 5 ? 5 : 10 ) ) ) ) * $e;
}

function apt_fig_source_line( $data ) {
	$t = $data['times'] ? max( $data['times'] ) : time();
	return '<p class="aptf-src">' . sprintf(
		/* translators: %s: date */
		esc_html__( 'Source: ASEANstats, retrieved %s.', 'apt-figures' ),
		esc_html( wp_date( 'j F Y', $t ) )
	) . '</p>';
}

/** What an editor sees when nothing is set up yet; visitors see nothing. */
function apt_fig_empty() {
	if ( current_user_can( 'manage_options' ) ) {
		return '<p class="aptf-admin-note">' . esc_html__( 'APT Figures: no data yet. Add the published sheet addresses under Settings, APT Figures. Visitors do not see this message.', 'apt-figures' ) . '</p>';
	}
	return '';
}

/* ---------------------------------------------------------------- the country table */

function apt_fig_country_table() {
	$data = apt_fig_data();
	if ( empty( $data['tabs']['profile']['rows'] ) ) {
		return apt_fig_empty();
	}
	$rows = $data['tabs']['profile']['rows'];
	$cols = apt_fig_columns();
	$names = apt_fig_countries();
	$page = apt_fig_settings();
	$head = '';
	foreach ( $cols as $c ) {
		$head .= '<th scope="col">' . esc_html( $c[1] ) . '</th>';
	}
	$body = '';
	$sum  = array();
	$cnt  = array();
	foreach ( $names as $code => $name ) {
		$plus = in_array( $code, array( 'CN', 'JP', 'KR' ), true );
		$flag = esc_url( get_theme_file_uri( 'img/flags/1x1/' . strtolower( $code ) . '.svg' ) );
		$body .= '<tr' . ( $plus ? ' class="aptf-p3"' : '' ) . '><th scope="row"><img src="' . $flag . '" alt="" width="22" height="22" loading="lazy" decoding="async"> ' . esc_html( $name ) . '</th>';
		foreach ( $cols as $k => $c ) {
			$v = isset( $rows[ $code ][ $k ] ) ? $rows[ $code ][ $k ] : null;
			if ( null !== $v && $c[3] ) {
				$sum[ $k ] = ( isset( $sum[ $k ] ) ? $sum[ $k ] : 0 ) + $v;
				$cnt[ $k ] = ( isset( $cnt[ $k ] ) ? $cnt[ $k ] : 0 ) + 1;
			}
			$body .= '<td' . ( null === $v ? ' class="aptf-na"' : '' ) . '>' . esc_html( apt_fig_fmt( $v, $c[2] ) ) . '</td>';
		}
		$body .= '</tr>';
	}
	$tot = '';
	$num = '';
	foreach ( $cols as $k => $c ) {
		$tot .= '<td>' . ( $c[3] && isset( $sum[ $k ] ) ? esc_html( apt_fig_fmt( $sum[ $k ], $c[2] ) ) : '–' ) . '</td>';
		/* translators: 1: countries with a figure, 2: all APT countries */
		$num .= '<td>' . ( $c[3] ? esc_html( sprintf( __( '%1$d of %2$d', 'apt-figures' ), isset( $cnt[ $k ] ) ? $cnt[ $k ] : 0, count( $names ) ) ) : '' ) . '</td>';
	}
	$link = '';
	if ( '' !== trim( $page['figures_page'] ) ) {
		$link = '<div class="aptf-links"><a class="apt-pill apt-arrow aptf-pill" href="' . esc_url( home_url( $page['figures_page'] ) ) . '">' . esc_html__( 'Trade, investment and visitors in figures', 'apt-figures' ) . '</a></div>';
	}
	return apt_fig_css() . '<section class="aptf-sec" id="countries"><h2>' . esc_html__( 'The 14 countries at a glance', 'apt-figures' ) . '</h2>'
		. '<p class="aptf-lede">' . esc_html( ! empty( $data['tabs']['profile']['year'] ) ? sprintf( /* translators: %d: year */ __( 'Latest figures for each APT country, %d.', 'apt-figures' ), $data['tabs']['profile']['year'] ) : __( 'Latest figures for each APT country.', 'apt-figures' ) ) . '</p>'
		. '<div class="aptf-scroll" tabindex="0" role="region" aria-label="' . esc_attr__( 'The 14 APT countries, latest figures. Scrolls sideways on small screens.', 'apt-figures' ) . '"><table class="aptf-table"><thead><tr><th scope="col">' . esc_html__( 'Country', 'apt-figures' ) . '</th>' . $head . '</tr></thead><tbody>' . $body
		. '<tr class="aptf-sum"><th scope="row">' . esc_html__( 'Total of the countries with data', 'apt-figures' ) . '</th>' . $tot . '</tr>'
		. '<tr class="aptf-cnt"><th scope="row">' . esc_html__( 'Countries counted', 'apt-figures' ) . '</th>' . $num . '</tr></tbody></table></div>'
		. '<p class="aptf-foot">' . esc_html__( 'A dash means ASEANstats does not publish the figure. The total adds up only the countries with data.', 'apt-figures' ) . '</p>'
		. apt_fig_source_line( $data ) . $link . '</section>';
}

/* ---------------------------------------------------------------- the figures page */

/** @return array  partner display name => year => value (US$ billion, or million visitors) */
function apt_fig_series( $kind, $data ) {
	$out = array();
	if ( empty( $data['tabs'][ $kind ] ) ) {
		return $out;
	}
	foreach ( apt_fig_partners() as $sheet_name => $p ) {
		$src = isset( $data['tabs'][ $kind ][ $sheet_name ] ) ? $data['tabs'][ $kind ][ $sheet_name ] : array();
		foreach ( $src as $y => $v ) {
			if ( 'trade' === $kind ) {
				if ( null !== $v[0] && null !== $v[1] ) {
					$out[ $sheet_name ][ $y ] = ( $v[0] + $v[1] ) / 1000;      // USD million -> billion
				}
			} elseif ( 'fdi' === $kind ) {
				if ( null !== $v ) {
					$out[ $sheet_name ][ $y ] = $v / 1000;                      // USD million -> billion
				}
			} elseif ( null !== $v ) {
				$out[ $sheet_name ][ $y ] = $v / 1000000;                       // persons -> million
			}
		}
	}
	return $out;
}

function apt_fig_chart( $id, $title, $unit, $series, $years, $dec, $note ) {
	$parts = apt_fig_partners();
	$tot   = array();
	foreach ( $years as $y ) {
		$t = 0;
		foreach ( $parts as $sn => $p ) {
			$t += isset( $series[ $sn ][ $y ] ) ? $series[ $sn ][ $y ] : 0;
		}
		$tot[ $y ] = $t;
	}
	$top  = apt_fig_nice( max( $tot ) * 1.05 );
	$lab  = function ( $v ) use ( $top ) {
		return ( fmod( $top / 4, 1 ) == 0 && $top >= 20 ) ? number_format( $v, 0 ) : number_format( $v, 1 );
	};
	$fmt  = function ( $v ) use ( $dec ) {
		return number_format( $v, ( $v >= 100 || 0 == $v ) ? 0 : $dec );
	};
	$legend = '';
	foreach ( $parts as $p ) {
		$edge    = $p[2] ? 'border:1px solid ' . $p[2] . ';' : '';
		$legend .= '<span class="aptf-lg"><i style="background:' . esc_attr( $p[1] ) . ';' . esc_attr( $edge ) . '"></i>' . esc_html( $p[0] ) . '</span>';
	}
	$grid = '';
	for ( $i = 0; $i <= 4; $i++ ) {
		$grid .= '<div class="aptf-gl" style="bottom:' . ( $i * 25 ) . '%"><span>' . esc_html( $lab( $top * $i / 4 ) ) . '</span></div>';
	}
	$cols  = '';
	$years_row = '';
	foreach ( $years as $y ) {
		$segs = '';
		foreach ( $parts as $sn => $p ) {
			$v = isset( $series[ $sn ][ $y ] ) ? $series[ $sn ][ $y ] : 0;
			if ( $v > 0 ) {
				$edge  = $p[2] ? 'box-shadow:inset 0 0 0 1px ' . $p[2] . ';' : '';
				$segs .= '<i style="height:' . round( $v / $tot[ $y ] * 100, 3 ) . '%;background:' . esc_attr( $p[1] ) . ';' . esc_attr( $edge ) . '" title="' . esc_attr( $y . ' ' . $p[0] . ': ' . $fmt( $v ) ) . '"></i>';
			}
		}
		$pct        = round( $tot[ $y ] / $top * 100, 3 );
		$cols      .= '<div class="aptf-col"><span class="aptf-tot" style="bottom:calc(' . $pct . '% + 4px)">' . esc_html( $fmt( $tot[ $y ] ) ) . '</span><div class="aptf-stack" style="height:' . $pct . '%">' . $segs . '</div></div>';
		$years_row .= '<span>' . (int) $y . '</span>';
	}
	$last  = end( $years );
	$trs   = '';
	foreach ( $years as $y ) {
		$trs .= '<tr><th scope="row">' . (int) $y . '</th>';
		foreach ( $parts as $sn => $p ) {
			$trs .= '<td>' . ( isset( $series[ $sn ][ $y ] ) ? esc_html( $fmt( $series[ $sn ][ $y ] ) ) : '–' ) . '</td>';
		}
		$trs .= '<td><b>' . esc_html( $fmt( $tot[ $y ] ) ) . '</b></td></tr>';
	}
	$th = '';
	foreach ( $parts as $p ) {
		$th .= '<th scope="col">' . esc_html( $p[0] ) . '</th>';
	}
	/* translators: 1: chart title, 2: unit, 3: year, 4: total */
	$aria = sprintf( __( '%1$s, stacked bars by partner. In %3$s the total was %4$s (%2$s).', 'apt-figures' ), $title, $unit, $last, $fmt( $tot[ $last ] ) );
	return '<section class="aptf-card"><h2 class="aptf-h" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h2><p class="aptf-unit">' . esc_html( $unit ) . '</p><div class="aptf-legend">' . $legend . '</div>'
		. '<div class="aptf-chart" role="img" aria-labelledby="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $aria ) . '"><div class="aptf-plot">' . $grid . '<div class="aptf-cols">' . $cols . '</div></div><div class="aptf-years">' . $years_row . '</div></div>'
		. '<details><summary>' . esc_html__( 'View the data as a table', 'apt-figures' ) . '</summary><table class="aptf-mini"><thead><tr><th scope="col">' . esc_html__( 'Year', 'apt-figures' ) . '</th>' . $th . '<th scope="col">' . esc_html__( 'Total', 'apt-figures' ) . '</th></tr></thead><tbody>' . $trs . '</tbody></table></details>'
		. ( $note ? '<p class="aptf-note">' . esc_html( $note ) . '</p>' : '' ) . '</section>';
}

function apt_fig_figures() {
	$data = apt_fig_data();
	$kinds = array( 'trade', 'fdi', 'visitors' );
	$have  = array();
	foreach ( $kinds as $k ) {
		$s = apt_fig_series( $k, $data );
		if ( $s ) {
			$have[ $k ] = $s;
		}
	}
	if ( ! $have ) {
		return apt_fig_empty();
	}
	$all = array();
	foreach ( $have as $s ) {
		foreach ( $s as $byyear ) {
			$all = array_merge( $all, array_keys( $byyear ) );
		}
	}
	$years = array_slice( array_values( array_unique( $all ) ), 0 );
	sort( $years );
	$years = array_slice( $years, -6 );

	$keys   = '';
	$charts = '';
	$def    = array(
		'trade'    => array( __( 'Two-way trade in goods', 'apt-figures' ), __( 'US$ billion, ASEAN with each partner (exports plus imports)', 'apt-figures' ), 1, __( 'ASEAN’s goods exports to and imports from each partner.', 'apt-figures' ),
			__( 'two-way trade in goods, ASEAN with China, Japan and the Republic of Korea', 'apt-figures' ) ),
		'fdi'      => array( __( 'Foreign direct investment into ASEAN', 'apt-figures' ), __( 'US$ billion, by source country', 'apt-figures' ), 1, __( 'Net flows: a country can show disinvestment in a year. Recent years are preliminary.', 'apt-figures' ),
			__( 'of foreign direct investment into ASEAN came from China, Japan and the Republic of Korea', 'apt-figures' ) ),
		'visitors' => array( __( 'Visitor arrivals in ASEAN', 'apt-figures' ), __( 'million visitors, by country of origin', 'apt-figures' ), 1, '',
			__( 'visitor arrivals in ASEAN from China, Japan and the Republic of Korea', 'apt-figures' ) ),
	);
	foreach ( $have as $k => $s ) {
		$ys  = array();
		foreach ( $s as $byyear ) {
			$ys = array_merge( $ys, array_keys( $byyear ) );
		}
		$latest = max( $ys );
		$t      = 0;
		foreach ( $s as $byyear ) {
			$t += isset( $byyear[ $latest ] ) ? $byyear[ $latest ] : 0;
		}
		$big = ( 'trade' === $k ) ? ( $t >= 1000 ? 'US$' . number_format( $t / 1000, 2 ) . ' ' . __( 'trillion', 'apt-figures' ) : 'US$' . number_format( $t, 1 ) . ' ' . __( 'billion', 'apt-figures' ) )
			: ( 'fdi' === $k ? 'US$' . number_format( $t, 1 ) . ' ' . __( 'billion', 'apt-figures' ) : number_format( $t, 1 ) . ' ' . __( 'million', 'apt-figures' ) );
		$prelim = ( 'trade' !== $k ) ? ', ' . __( 'preliminary', 'apt-figures' ) : '';
		$keys  .= '<div class="aptf-key"><div class="aptf-kv">' . esc_html( $big ) . '</div><div class="aptf-kt">' . esc_html( $def[ $k ][4] ) . '</div><div class="aptf-kn">' . (int) $latest . esc_html( $prelim ) . '</div></div>';
		$charts .= apt_fig_chart( 'aptf-' . $k, $def[ $k ][0], $def[ $k ][1], $s, $years, $def[ $k ][2], $def[ $k ][3] );
	}
	$link = '<div class="aptf-links"><a class="apt-pill apt-arrow aptf-pill" href="' . esc_url( home_url( '/about-apt/' ) ) . '#countries">' . esc_html__( 'The 14 countries at a glance', 'apt-figures' ) . '</a></div>';
	return apt_fig_css() . '<div class="aptf-keys">' . $keys . '</div><div class="aptf-grid">' . $charts . '</div>' . apt_fig_source_line( $data ) . $link;
}

add_shortcode( 'apt_figures', 'apt_fig_figures' );
add_shortcode( 'apt_country_table', 'apt_fig_country_table' );

/* ---------------------------------------------------------------- styles (printed once, with the first block) */

function apt_fig_css() {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;
	return '<style id="aptf-css">'
	. '.aptf-sec{margin-top:clamp(32px,4vw,56px)}.aptf-sec>h2{font-size:clamp(1.4rem,1.2rem + .8vw,1.9rem);font-weight:700;margin:0 0 6px}'
	. '.aptf-lede{color:var(--ink-2,#4a4f5c);margin:0 0 20px;max-width:68ch}'
	. '.aptf-keys{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px;margin:8px 0 28px}'
	. '.aptf-key{background:var(--paper-2,#f5f6f8);border-radius:var(--radius-tile,14px);border-top:4px solid var(--apt-blue,#2c59a7);padding:20px 22px}'
	. '.aptf-kv{font-size:clamp(1.8rem,1.4rem + 1.2vw,2.4rem);font-weight:700;color:var(--apt-blue,#2c59a7);line-height:1.1}.aptf-kt{margin-top:8px;line-height:1.4}.aptf-kn{margin-top:6px;font-size:.85rem;color:var(--ink-3,#6b7080)}'
	. '.aptf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:16px}'
	. '.aptf-card{background:var(--paper-2,#f5f6f8);border-radius:var(--radius-tile,14px);padding:22px;min-width:0}'
	. '.aptf-h{font-size:1.15rem;font-weight:700;margin:0;color:var(--ink,#111318)}.aptf-unit{margin:4px 0 10px;color:var(--ink-3,#6b7080);font-size:.9rem}'
	. '.aptf-legend{display:flex;gap:14px;flex-wrap:wrap;font-size:.85rem;color:var(--ink-2,#4a4f5c)}.aptf-lg{display:inline-flex;align-items:center}.aptf-lg i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:6px}'
	/* the chart is HTML and CSS, so its text keeps its size on a phone */
	. '.aptf-chart{margin-top:14px;font-size:.8rem;color:var(--ink-3,#6b7080)}.aptf-plot{position:relative;height:220px;margin:18px 0 0 44px}'
	. '.aptf-gl{position:absolute;left:0;right:0;border-top:1px solid var(--rule-soft,#e3e5ea)}.aptf-gl span{position:absolute;right:calc(100% + 8px);bottom:-.55em;line-height:1;white-space:nowrap}'
	. '.aptf-cols{position:absolute;inset:0;display:flex;align-items:flex-end;justify-content:space-around}.aptf-col{position:relative;flex:1;height:100%;display:flex;align-items:flex-end;justify-content:center}'
	. '.aptf-stack{position:relative;width:56%;max-width:46px;display:flex;flex-direction:column-reverse;border-radius:3px 3px 0 0;overflow:visible}.aptf-stack i{display:block;width:100%}'
	. '.aptf-tot{position:absolute;left:50%;transform:translateX(-50%);font-weight:700;color:var(--ink,#111318);font-size:.8rem;white-space:nowrap}'
	. '.aptf-years{display:flex;margin:6px 0 0 44px}.aptf-years span{flex:1;text-align:center}'
	. '.aptf-card details{margin-top:12px}.aptf-card summary{cursor:pointer;color:var(--apt-blue,#2c59a7);font-weight:500;font-size:.9rem}'
	. '.aptf-mini{width:100%;border-collapse:collapse;font-size:.88rem;margin-top:8px}.aptf-mini th,.aptf-mini td{padding:6px 8px;border-bottom:1px solid var(--rule-soft,#e3e5ea);text-align:right}.aptf-mini th:first-child{text-align:left}'
	. '.aptf-note{font-size:.82rem;color:var(--ink-3,#6b7080);margin:10px 0 0}.aptf-foot{font-size:.85rem;color:var(--ink-3,#6b7080);margin:10px 0 0}'
	. '.aptf-src{font-size:.85rem;color:var(--ink-2,#4a4f5c);margin:26px 0 0}.aptf-links{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}'
	. '.aptf-pill{border:1px solid var(--apt-blue,#2c59a7);color:var(--apt-blue,#2c59a7)}'
	. '.aptf-scroll{overflow-x:auto;border-radius:var(--radius-tile,14px);border:1px solid var(--rule-soft,#e3e5ea);background:#fff}'
	. '.aptf-table{border-collapse:separate;border-spacing:0;width:100%;font-size:.92rem;min-width:860px}'
	. '.aptf-table th,.aptf-table td{padding:10px 12px;border-bottom:1px solid var(--rule-soft,#e3e5ea);text-align:right;white-space:nowrap;font-weight:400;background:#fff}'
	. '.aptf-table thead th{background:var(--paper-2,#f5f6f8);font-weight:600;font-size:.82rem;color:var(--ink-2,#4a4f5c);white-space:normal;vertical-align:bottom;min-width:88px}'
	/* the country column stays in view while the table scrolls sideways */
	. '.aptf-table th:first-child{position:sticky;left:0;z-index:1;text-align:left;font-weight:500;min-width:230px;box-shadow:1px 0 0 var(--rule-soft,#e3e5ea)}.aptf-table thead th:first-child{font-weight:600;z-index:2}'
	. '.aptf-table img{vertical-align:-6px;margin-right:8px;border-radius:50%;box-shadow:0 0 0 1px var(--rule-soft,#e3e5ea)}'
	. '.aptf-table tr.aptf-p3 th,.aptf-table tr.aptf-p3 td{background:#fafbfc}.aptf-na{color:#9aa0b0}'
	. '.aptf-table tr.aptf-sum th,.aptf-table tr.aptf-sum td{font-weight:700;border-top:2px solid var(--ink,#111318);background:var(--paper-2,#f5f6f8)}'
	. '.aptf-table tr.aptf-cnt th,.aptf-table tr.aptf-cnt td{font-size:.82rem;color:var(--ink-3,#6b7080);border-bottom:0}'
	. '.aptf-admin-note{background:#fff2cc;border-radius:10px;padding:12px 14px;font-size:.9rem}'
	. '</style>';
}

/* ---------------------------------------------------------------- settings screen */

add_action( 'admin_menu', function () {
	add_options_page( 'APT Figures', 'APT Figures', 'manage_options', 'apt-figures', 'apt_fig_screen' );
} );

function apt_fig_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['apt_fig_go'] ) && check_admin_referer( 'apt_fig_save' ) ) {
		$set = array();
		foreach ( array_keys( apt_fig_tabs() ) as $tab ) {
			$set[ $tab ] = isset( $_POST[ 'apt_fig_' . $tab ] ) ? esc_url_raw( trim( wp_unslash( $_POST[ 'apt_fig_' . $tab ] ) ) ) : '';
		}
		$fp               = isset( $_POST['apt_fig_figures_page'] ) ? sanitize_text_field( wp_unslash( $_POST['apt_fig_figures_page'] ) ) : '';
		$set['figures_page'] = '' === $fp ? '' : '/' . trim( $fp, '/' ) . '/';
		update_option( 'apt_fig_settings', $set, false );
		apt_fig_refresh();
		$msg = __( 'Saved. The sheets were read just now.', 'apt-figures' );
	} elseif ( isset( $_POST['apt_fig_now'] ) && check_admin_referer( 'apt_fig_save' ) ) {
		apt_fig_refresh();
		$msg = __( 'The sheets were read just now.', 'apt-figures' );
	}
	$set  = apt_fig_settings();
	$data = apt_fig_data();
	echo '<div class="wrap"><h1>APT Figures</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'In the Google Sheet, for each tab below: File, Share, Publish to web, pick the tab, choose "Comma-separated values (.csv)", Publish, and paste the address here.', 'apt-figures' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'apt_fig_save' );
	echo '<table class="form-table" role="presentation">';
	foreach ( apt_fig_tabs() as $tab => $label ) {
		$state = '';
		if ( isset( $data['errors'][ $tab ] ) ) {
			$state = '<p class="description" style="color:#b32d2e">' . esc_html( $data['errors'][ $tab ] ) . ( isset( $data['tabs'][ $tab ] ) ? ' ' . esc_html__( '(the last good copy is still shown)', 'apt-figures' ) : '' ) . '</p>';
		} elseif ( isset( $data['times'][ $tab ] ) ) {
			$state = '<p class="description">' . esc_html( sprintf( /* translators: %s: date and time */ __( 'Last read %s.', 'apt-figures' ), wp_date( 'j M Y, H:i', $data['times'][ $tab ] ) ) ) . '</p>';
		}
		echo '<tr><th scope="row"><label for="apt_fig_' . esc_attr( $tab ) . '">' . esc_html( $label ) . '</label></th><td><input type="url" class="large-text code" id="apt_fig_' . esc_attr( $tab ) . '" name="apt_fig_' . esc_attr( $tab ) . '" value="' . esc_attr( $set[ $tab ] ) . '" placeholder="https://docs.google.com/spreadsheets/d/e/…/pub?gid=…&amp;single=true&amp;output=csv">' . $state . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $state is escaped above
	}
	echo '<tr><th scope="row"><label for="apt_fig_figures_page">' . esc_html__( 'Figures page address', 'apt-figures' ) . '</label></th><td><input type="text" id="apt_fig_figures_page" name="apt_fig_figures_page" value="' . esc_attr( $set['figures_page'] ) . '" class="regular-text"><p class="description">' . esc_html__( 'Where the "in figures" page lives, for the link under the country table. Leave empty for no link.', 'apt-figures' ) . '</p></td></tr>';
	echo '</table><p><button class="button button-primary" name="apt_fig_go" value="1">' . esc_html__( 'Save and read the sheets now', 'apt-figures' ) . '</button> <button class="button" name="apt_fig_now" value="1">' . esc_html__( 'Read the sheets now', 'apt-figures' ) . '</button></p></form>';
	echo '<p class="description">' . esc_html__( 'The site reads the sheets once a day and keeps a saved copy. Visitors never wait for Google.', 'apt-figures' ) . '</p></div>';
}

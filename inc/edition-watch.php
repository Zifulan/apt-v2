<?php
/**
 * New-edition alert for the home page figures.
 *
 * The figures cite ASEANstats publications ("ASEANstats, Statistical
 * Highlights 2025"). Once a day the site reads ASEANstats' publication feed;
 * when a newer edition of a publication that a figure cites appears (e.g.
 * "ASEAN Statistical Highlights 2026"), it emails once and shows a notice on
 * Appearance → Home page content and in Tools → Content check, until the
 * figures cite the new edition. Nothing on the site changes by itself.
 *
 * @package apt-v2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_EW_FEED = 'https://www.aseanstats.org/category/publication/feed/';
const APT_EW_CRON = 'apt_edition_watch';

/** A publication's series, for comparing editions: "ASEAN KEY FIGURES 2025" → "key figures". */
function apt_ew_series( $title ) {
	$t = strtolower( html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' ) );
	$t = preg_replace( '/\b(19|20)\d\d\b|\basean\b|\bvol(ume)?\.?\s*\d+\b|\([^)]*\)/', ' ', $t );
	return trim( preg_replace( '/[^a-z]+/', ' ', $t ) );
}

/** Read the feed and keep its publications: [ [ title, link, year, series, date ] ]. */
function apt_ew_check() {
	$state = (array) get_option( 'apt_ew_state', array() );
	$res   = wp_remote_get( APT_EW_FEED, array( 'timeout' => 20, 'redirection' => 3 ) );
	$state['checked'] = time();
	$body = is_wp_error( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
	$xml  = '' !== $body && function_exists( 'simplexml_load_string' ) ? @simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NOCDATA ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a broken feed is reported below
	if ( ! $xml || ! isset( $xml->channel->item ) ) {
		$state['error'] = is_wp_error( $res ) ? $res->get_error_message() : sprintf( 'The feed could not be read (HTTP %d).', (int) wp_remote_retrieve_response_code( $res ) );
		update_option( 'apt_ew_state', $state, false );
		return;
	}
	$items = array();
	foreach ( $xml->channel->item as $it ) {
		$title = trim( html_entity_decode( (string) $it->title, ENT_QUOTES, 'UTF-8' ) );
		if ( preg_match( '/\b((?:19|20)\d\d)\b/', $title, $m ) ) {
			$items[] = array( $title, esc_url_raw( (string) $it->link ), (int) $m[1], apt_ew_series( $title ), strtotime( (string) $it->pubDate ) );
		}
	}
	$state['error'] = '';
	$state['items'] = $items;
	update_option( 'apt_ew_state', $state, false );

	// Email each new edition once.
	$alerts = apt_ew_alerts();
	$sent   = isset( $state['emailed'] ) ? (array) $state['emailed'] : array();
	$new    = array_filter( $alerts, function ( $a ) use ( $sent ) { return ! in_array( $a['title'], $sent, true ); } );
	if ( $new ) {
		$to = function_exists( 'apt_sw_settings' ) && is_email( apt_sw_settings()['email'] ?? '' ) ? apt_sw_settings()['email'] : get_option( 'admin_email' );
		$lines = array();
		foreach ( $new as $a ) {
			$lines[] = sprintf( "%s is out: %s\nThe home page figures still cite the %d edition:\n- %s", $a['title'], $a['link'], $a['used'], implode( "\n- ", $a['figures'] ) );
		}
		wp_mail( $to, '[ASEAN Plus Three] New edition of a source for the home page figures', implode( "\n\n", $lines ) . "\n\nUpdate the figures: " . admin_url( 'themes.php?page=apt-home-content&tab=figures' ) );
		$state['emailed'] = array_slice( array_merge( $sent, wp_list_pluck( $new, 'title' ) ), -20 );
		update_option( 'apt_ew_state', $state, false );
	}
}

/**
 * Newer editions of the publications the figures cite: [ [ title, link,
 * used (year cited), figures (labels) ] ], from the last check.
 */
function apt_ew_alerts() {
	$state = (array) get_option( 'apt_ew_state', array() );
	$items = isset( $state['items'] ) ? (array) $state['items'] : array();
	$out   = array();
	foreach ( $items as $it ) {
		list( $title, $link, $year, $series ) = $it;
		if ( strlen( $series ) < 6 ) {
			continue; // too short to match reliably
		}
		$figures = array();
		$used    = 0;
		foreach ( apt_home_content( 'figures' ) as $f ) {
			$src = strtolower( html_entity_decode( wp_strip_all_tags( (string) ( $f['source'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
			if ( false !== strpos( preg_replace( '/[^a-z]+/', ' ', $src ), $series ) && preg_match( '/\b((?:19|20)\d\d)\b/', $src, $m ) && (int) $m[1] < $year ) {
				$used      = max( $used, (int) $m[1] );
				$figures[] = wp_strip_all_tags( html_entity_decode( $f['value'] . ' ' . $f['text'], ENT_QUOTES, 'UTF-8' ) );
			}
		}
		if ( $figures ) {
			$out[ $title ] = array( 'title' => $title, 'link' => $link, 'used' => $used, 'figures' => $figures );
		}
	}
	return array_values( $out );
}

// Once a day; stopped when the theme is switched off.
add_action( APT_EW_CRON, 'apt_ew_check' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( APT_EW_CRON ) ) {
		wp_schedule_event( time() + 600, 'daily', APT_EW_CRON );
	}
} );
add_action( 'switch_theme', function () {
	wp_clear_scheduled_hook( APT_EW_CRON );
} );

/** The notice on Appearance → Home page content: new editions, last check, "Check now". */
function apt_ew_notice_html() {
	$state  = (array) get_option( 'apt_ew_state', array() );
	$alerts = apt_ew_alerts();
	$now    = wp_nonce_url( admin_url( 'themes.php?page=apt-home-content&apt_ew_check=1' ), 'apt_ew_check' );
	$out    = '';
	foreach ( $alerts as $a ) {
		$out .= '<div class="notice notice-info"><p><strong>' . esc_html( sprintf( /* translators: %s: publication */ __( 'New edition: %s', 'akseki-vi' ), $a['title'] ) ) . '</strong> · <a href="' . esc_url( $a['link'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open it', 'akseki-vi' ) . '</a></p><p>'
			. esc_html( sprintf( /* translators: 1: count, 2: year */ _n( '%1$d figure still cites the %2$d edition:', '%1$d figures still cite the %2$d edition:', count( $a['figures'] ), 'akseki-vi' ), count( $a['figures'] ), $a['used'] ) ) . '</p><ul class="apt-hc-due">';
		foreach ( $a['figures'] as $f ) {
			$out .= '<li>' . esc_html( wp_html_excerpt( $f, 90, '…' ) ) . '</li>';
		}
		$out .= '</ul><p class="description">' . esc_html__( 'Update the value, text and year of each from the new edition, and change "Source" to the new edition: the notice then goes.', 'akseki-vi' ) . '</p></div>';
	}
	$when = ! empty( $state['checked'] ) ? sprintf( /* translators: %s: date */ __( 'ASEANstats publications last checked %s.', 'akseki-vi' ), wp_date( 'j M Y, H:i', (int) $state['checked'] ) ) : __( 'ASEANstats publications not checked yet.', 'akseki-vi' );
	$err  = ! empty( $state['error'] ) ? ' <span style="color:#b32d2e">' . esc_html( sprintf( /* translators: %s: error */ __( 'Last check failed: %s', 'akseki-vi' ), $state['error'] ) ) . '</span>' : '';
	return $out . '<p class="description">' . esc_html( $when ) . $err . ' <a href="' . esc_url( $now ) . '">' . esc_html__( 'Check now', 'akseki-vi' ) . '</a></p>';
}

// "Check now".
add_action( 'admin_init', function () {
	if ( isset( $_GET['apt_ew_check'], $_GET['page'] ) && 'apt-home-content' === $_GET['page'] && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked next
		check_admin_referer( 'apt_ew_check' );
		apt_ew_check();
		wp_safe_redirect( admin_url( 'themes.php?page=apt-home-content&tab=figures' ) );
		exit;
	}
} );

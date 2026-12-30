<?php
/**
 * The headline figures of the home page (investment, trade and visitors)
 * taken from the ASEANstats API instead of being typed in.
 *
 * - Investment: foreign direct investment into ASEAN from China, Japan and
 *   the Republic of Korea (indicator FDI.AMS.DES.INF.TOT, all three added).
 * - Trade: two-way trade in goods (exports plus imports) between ASEAN and
 *   China, Japan and the Republic of Korea, all products.
 * - Visitors: visitor arrivals in ASEAN from China, Japan and the Republic of
 *   Korea (/tourism/visitors, destination ASEAN as a whole).
 * Each card also lists the three countries, largest first.
 *
 * How it works
 * - Once a day (and on "Update now") the figures are fetched and stored in
 *   one option, "apt_as_figures". Visitors never wait for the API: the page
 *   reads the stored option only.
 * - The newest year for which all three countries have data is used.
 * - If the API cannot be reached, or the answer is incomplete, the figures
 *   from the last good update stay on the page, and the reason is shown on
 *   Appearance → Home page content → Figures.
 * - Until the first successful update, the figures that were typed in before
 *   (kept as a backup) or the original text are shown.
 *
 * The API token is never printed, logged or sent anywhere except to
 * api.aseanstats.org. Put it in wp-config.php:
 *   define( 'APT_ASEANSTATS_TOKEN', '...' );
 * or, if that is not possible, paste it on the Figures screen (kept in the
 * database, and never shown again).
 *
 * @package apt-v2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'APT_AS_CRON', 'apt_as_refresh' );

/** The three partners. */
function apt_as_partners() {
	return array( 'CN', 'JP', 'KR' );
}

/** The API address (a filter lets tests point it elsewhere). */
function apt_as_base() {
	return untrailingslashit( apply_filters( 'apt_aseanstats_base', 'https://api.aseanstats.org/api/v1' ) );
}

/** The token: wp-config.php first, then the saved one. Empty if none. */
function apt_as_token() {
	if ( defined( 'APT_ASEANSTATS_TOKEN' ) && '' !== (string) APT_ASEANSTATS_TOKEN ) {
		return (string) APT_ASEANSTATS_TOKEN;
	}
	return (string) get_option( 'apt_as_token', '' );
}

/**
 * One request. Returns the decoded body, or a WP_Error whose message never
 * contains the token.
 */
function apt_as_request( $method, $path, $query = array(), $body = null ) {
	$token = apt_as_token();
	if ( '' === $token ) {
		return new WP_Error( 'apt_as_no_token', __( 'No ASEANstats token has been added yet.', 'akseki-vi' ) );
	}
	$url  = apt_as_base() . $path;
	$args = array(
		'method'  => $method,
		'timeout' => 20,
		'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ),
	);
	if ( $query ) {
		// years as years[]=2022&years[]=2023, the form the API is documented with
		$parts = array();
		foreach ( $query as $k => $v ) {
			foreach ( (array) $v as $one ) {
				$parts[] = rawurlencode( $k . ( is_array( $v ) ? '[]' : '' ) ) . '=' . rawurlencode( (string) $one );
			}
		}
		$url .= '?' . str_replace( '%5B%5D', '%5B%5D', implode( '&', $parts ) );
	}
	if ( null !== $body ) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = wp_json_encode( $body );
	}
	$res = wp_remote_request( $url, $args );
	if ( is_wp_error( $res ) ) {
		/* translators: %s: error text */
		return new WP_Error( 'apt_as_net', sprintf( __( 'ASEANstats could not be reached (%s).', 'akseki-vi' ), str_replace( $token, '***', $res->get_error_message() ) ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( 401 === $code || 403 === $code ) {
		return new WP_Error( 'apt_as_auth', __( 'ASEANstats refused the token. It may be wrong or expired.', 'akseki-vi' ) );
	}
	if ( 429 === $code ) {
		return new WP_Error( 'apt_as_busy', __( 'ASEANstats is busy (too many requests). It will be tried again tomorrow.', 'akseki-vi' ) );
	}
	$json = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code || ! is_array( $json ) || ! isset( $json['data'] ) || ! is_array( $json['data'] ) ) {
		/* translators: %d: HTTP status */
		return new WP_Error( 'apt_as_bad', sprintf( __( 'ASEANstats gave an answer that could not be used (status %d).', 'akseki-vi' ), $code ) );
	}
	return $json['data'];
}

/**
 * Trade: rows from /trade/goods for each partner => the newest year that has
 * both exports and imports for all three, and the total in US$.
 * $rows_by_partner: [ 'CN' => [ rows ], ... ]
 */
function apt_as_compute_trade( $rows_by_partner ) {
	$sum = array(); // year => [ partner => [ flow => value ] ]
	foreach ( $rows_by_partner as $p => $rows ) {
		foreach ( (array) $rows as $r ) {
			if ( ! isset( $r['year'], $r['flow'], $r['value'] ) || ! is_numeric( $r['value'] ) ) {
				continue;
			}
			$flow = strtolower( (string) $r['flow'] );
			if ( 'export' === $flow || 'import' === $flow ) {
				$sum[ (int) $r['year'] ][ $p ][ $flow ] = (float) $r['value'];
			}
		}
	}
	krsort( $sum );
	foreach ( $sum as $year => $by_p ) {
		$total = 0.0;
		$by    = array();
		$ok    = true;
		foreach ( apt_as_partners() as $p ) {
			if ( ! isset( $by_p[ $p ]['export'], $by_p[ $p ]['import'] ) ) {
				$ok = false;
				break;
			}
			$by[ $p ] = $by_p[ $p ]['export'] + $by_p[ $p ]['import'];
			$total   += $by[ $p ];
		}
		if ( $ok && $total > 0 ) {
			return array( 'usd' => $total, 'year' => (int) $year, 'prelim' => false, 'by' => $by );
		}
	}
	return null;
}

/** Investment: rows from /fdi/query for each partner => newest complete year, total in US$ (the API gives US$ million). */
function apt_as_compute_fdi( $rows_by_partner ) {
	$sum = array(); // year => [ partner => [ value, prelim ] ]
	foreach ( $rows_by_partner as $p => $rows ) {
		foreach ( (array) $rows as $r ) {
			if ( ! isset( $r['year'], $r['value'] ) || ! is_numeric( $r['value'] ) ) {
				continue;
			}
			$sum[ (int) $r['year'] ][ $p ] = array( (float) $r['value'] * 1000000, ! empty( $r['flag'] ) && 'P' === strtoupper( (string) $r['flag'] ) );
		}
	}
	krsort( $sum );
	foreach ( $sum as $year => $by_p ) {
		$total  = 0.0;
		$prelim = false;
		$by     = array();
		$ok     = true;
		foreach ( apt_as_partners() as $p ) {
			if ( ! isset( $by_p[ $p ] ) ) {
				$ok = false;
				break;
			}
			$by[ $p ] = $by_p[ $p ][0];
			$total   += $by_p[ $p ][0];
			$prelim   = $prelim || $by_p[ $p ][1];
		}
		if ( $ok && $total > 0 ) {
			return array( 'usd' => $total, 'year' => (int) $year, 'prelim' => $prelim, 'by' => $by );
		}
	}
	return null;
}

/**
 * Visitors: rows from /tourism/visitors for each country of origin => the
 * newest year with arrivals in ASEAN as a whole (destination "00") from all
 * three, and the number of people.
 */
function apt_as_compute_visitors( $rows_by_partner ) {
	$sum = array(); // year => [ partner => arrivals ]
	foreach ( $rows_by_partner as $p => $rows ) {
		foreach ( (array) $rows as $r ) {
			if ( ! isset( $r['year'], $r['arrivals'], $r['destination_code'] ) || '00' !== (string) $r['destination_code'] || ! is_numeric( $r['arrivals'] ) ) {
				continue;
			}
			$sum[ (int) $r['year'] ][ $p ] = (float) $r['arrivals'];
		}
	}
	krsort( $sum );
	foreach ( $sum as $year => $by_p ) {
		$by    = array();
		$total = 0.0;
		foreach ( apt_as_partners() as $p ) {
			if ( ! isset( $by_p[ $p ] ) ) {
				continue 2;
			}
			$by[ $p ] = $by_p[ $p ];
			$total   += $by_p[ $p ];
		}
		if ( $total > 0 ) {
			return array( 'people' => $total, 'year' => (int) $year, 'prelim' => false, 'by' => $by );
		}
	}
	return null;
}

/** US$ amount as shown on the page: "US$1.4 trillion", "US$42.9 billion" or "US$850 million". */
function apt_as_format( $usd ) {
	if ( $usd >= 1e12 ) {
		return 'US$' . number_format( $usd / 1e12, 1, '.', '' ) . ' trillion';
	}
	if ( $usd >= 1e9 ) {
		return 'US$' . number_format( $usd / 1e9, 1, '.', '' ) . ' billion';
	}
	return 'US$' . number_format( $usd / 1e6, 0, '.', '' ) . ' million';
}

/** People as shown on the page: "35.0 million". */
function apt_as_format_people( $n ) {
	return number_format( $n / 1e6, 1, '.', '' ) . ' million';
}

/**
 * Fetch the three datasets and store them. Each one is kept apart: if one
 * cannot be fetched, the figures from its last good update stay and the
 * others are still updated. Returns true, or the first WP_Error (the reason
 * is also stored and shown on the Figures screen).
 */
function apt_as_refresh() {
	$state = (array) get_option( 'apt_as_figures', array() );
	$year  = (int) gmdate( 'Y' );
	$years = range( $year - 4, $year - 1 ); // the last four full years (the year in progress has no data yet)
	$first = null;
	$any   = false;

	$sets = array(
		'trade'    => function ( $p ) use ( $years ) {
			return apt_as_request( 'POST', '/trade/goods', array(), array(
				'reporter' => '00', 'partner' => $p, 'years' => $years, 'frequency' => 'A', 'period' => array( 'Annual' ),
				'commodity' => 'HS2', 'commodityCode' => array( '00' ),
			) );
		},
		'fdi'      => function ( $p ) use ( $years ) {
			return apt_as_request( 'GET', '/fdi/query', array( 'indicator' => 'FDI.AMS.DES.INF.TOT', 'host_country' => '00', 'source_country' => $p, 'years' => $years ) );
		},
		'visitors' => function ( $p ) use ( $years ) {
			return apt_as_request( 'GET', '/tourism/visitors', array( 'country_origin' => $p, 'years' => $years ) );
		},
	);
	foreach ( $sets as $key => $fetch ) {
		$rows = array();
		$err  = null;
		foreach ( apt_as_partners() as $p ) {
			$r = $fetch( $p );
			if ( is_wp_error( $r ) ) {
				$err = $r;
				break;
			}
			$rows[ $p ] = $r;
		}
		if ( ! $err ) {
			$fn  = 'apt_as_compute_' . $key;
			$out = $fn( $rows );
			if ( ! $out ) {
				$err = new WP_Error( 'apt_as_incomplete', __( 'ASEANstats has no complete year yet for China, Japan and the Republic of Korea together.', 'akseki-vi' ) );
			} else {
				$state[ $key ] = $out;
				$any           = true;
			}
		}
		if ( $err && ! $first ) {
			$first = $err;
		}
	}
	if ( $any ) {
		$state['fetched'] = time();
	}
	if ( $first ) {
		return apt_as_fail( $state, $first );
	}
	$state['error']    = '';
	$state['error_at'] = 0;
	update_option( 'apt_as_figures', $state, false );
	return true;
}

/** Keep the last good figures; remember why the update failed. */
function apt_as_fail( $state, $err ) {
	$state['error']    = $err->get_error_message();
	$state['error_at'] = time();
	update_option( 'apt_as_figures', $state, false );
	return $err;
}

add_action( APT_AS_CRON, 'apt_as_refresh' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( APT_AS_CRON ) ) {
		wp_schedule_event( time() + 900, 'daily', APT_AS_CRON );
	}
} );
add_action( 'switch_theme', function () {
	wp_clear_scheduled_hook( APT_AS_CRON );
} );

/** "China US$x" lines for a card, largest first: [ [ label, amount ], ... ]. */
function apt_as_split( $by, $people = false ) {
	$names = array( 'CN' => 'China', 'JP' => 'Japan', 'KR' => 'Republic of Korea' );
	arsort( $by );
	$out = array();
	foreach ( $by as $p => $v ) {
		$out[] = array( $names[ $p ], $people ? apt_as_format_people( $v ) : apt_as_format( $v ) );
	}
	return $out;
}

/**
 * The three cards: investment, trade, visitors. Live ones where there is a
 * good update; otherwise the figures that were typed in before (backup),
 * otherwise the original text.
 */
function apt_as_figure_rows() {
	$state = (array) get_option( 'apt_as_figures', array() );
	$src   = 'ASEANstats';
	$url   = 'https://www.aseanstats.org/';
	$live  = array();
	if ( ! empty( $state['fdi']['usd'] ) ) {
		$f              = $state['fdi'];
		$live['investment'] = array(
			'value' => apt_as_format( $f['usd'] ), 'text' => 'of foreign direct investment into ASEAN came from China, Japan and the Republic of Korea',
			'note' => (int) $f['year'] . ( ! empty( $f['prelim'] ) ? ', preliminary' : '' ), 'source' => $src, 'source_url' => $url, 'as_of' => '', 'icon' => 'investment',
			'split' => isset( $f['by'] ) ? apt_as_split( $f['by'] ) : array(),
		);
	}
	if ( ! empty( $state['trade']['usd'] ) ) {
		$t              = $state['trade'];
		$live['trade'] = array(
			'value' => apt_as_format( $t['usd'] ), 'text' => 'two-way trade in goods between ASEAN and China, Japan and the Republic of Korea',
			'note' => (string) (int) $t['year'], 'source' => $src, 'source_url' => $url, 'as_of' => '', 'icon' => 'trade',
			'split' => isset( $t['by'] ) ? apt_as_split( $t['by'] ) : array(),
		);
	}
	if ( ! empty( $state['visitors']['people'] ) ) {
		$v              = $state['visitors'];
		$live['travel'] = array(
			'value' => apt_as_format_people( $v['people'] ), 'text' => 'visitor arrivals in ASEAN came from China, Japan and the Republic of Korea',
			'note' => (string) (int) $v['year'], 'source' => $src, 'source_url' => $url, 'as_of' => '', 'icon' => 'travel',
			'split' => isset( $v['by'] ) ? apt_as_split( $v['by'], true ) : array(),
		);
	}
	// The figures typed in before (backup), else the original text, for any card without a live one.
	$old = array_merge( (array) get_option( 'apt_home_figures_backup', array() ), (array) apt_home_content_defaults()['figures'] );
	$out = array();
	foreach ( array( 'investment', 'trade', 'travel' ) as $icon ) {
		if ( isset( $live[ $icon ] ) ) {
			$out[] = $live[ $icon ];
			continue;
		}
		foreach ( $old as $r ) {
			if ( is_array( $r ) && isset( $r['icon'], $r['value'] ) && $icon === $r['icon'] ) {
				$out[] = array_merge( array( 'value' => '', 'text' => '', 'note' => '', 'source' => '', 'source_url' => '', 'as_of' => '', 'icon' => $icon ), $r );
				break;
			}
		}
	}
	return $out;
}

/** The figures for the home page: the two live ones, then any the editors added. */
function apt_home_figures() {
	return array_merge( apt_as_figure_rows(), array_values( apt_home_content( 'figures' ) ) );
}

/**
 * One time: the five figures that were typed in (investment, trade,
 * population, economy, visitors) are put away in a backup option, and the
 * editable list starts empty. Population, GDP and visitor arrivals for China,
 * Japan and the Republic of Korea are not in the API, so they are removed.
 */
function apt_as_migrate() {
	if ( get_option( 'apt_home_figures_v2' ) ) {
		return;
	}
	$saved = get_option( 'apt_home_content', array() );
	if ( is_array( $saved ) && ! empty( $saved['figures'] ) && is_array( $saved['figures'] ) ) {
		update_option( 'apt_home_figures_backup', array_values( $saved['figures'] ), false );
		unset( $saved['figures'] );
		update_option( 'apt_home_content', $saved );
	}
	update_option( 'apt_home_figures_v2', gmdate( 'c' ), false );
}
add_action( 'init', 'apt_as_migrate', 5 );

/** The box on Appearance → Home page content → Figures. */
function apt_as_admin_box() {
	$state = (array) get_option( 'apt_as_figures', array() );
	$have  = '' !== apt_as_token();
	$const = defined( 'APT_ASEANSTATS_TOKEN' ) && '' !== (string) APT_ASEANSTATS_TOKEN;
	$msg   = isset( $_GET['apt_as'] ) ? sanitize_key( wp_unslash( $_GET['apt_as'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="postbox"><h2 class="hndle">' . esc_html__( 'Investment, trade and visitors: from ASEANstats', 'akseki-vi' ) . '</h2><div class="inside">';
	if ( 'ok' === $msg ) {
		echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Updated.', 'akseki-vi' ) . '</p></div>';
	} elseif ( 'saved' === $msg ) {
		echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Token saved.', 'akseki-vi' ) . '</p></div>';
	} elseif ( 'fail' === $msg && ! empty( $state['error'] ) ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $state['error'] ) . '</p></div>';
	}
	echo '<p>' . esc_html__( 'The first three figures on the home page (investment, trade and visitors) are fetched from the ASEANstats API once a day, so nobody has to type them. The newest year with data for China, Japan and the Republic of Korea is used.', 'akseki-vi' ) . '</p>';
	foreach ( array( 'fdi' => __( 'Investment', 'akseki-vi' ), 'trade' => __( 'Trade', 'akseki-vi' ), 'visitors' => __( 'Visitors', 'akseki-vi' ) ) as $k => $label ) {
		$amount = '';
		if ( ! empty( $state[ $k ]['usd'] ) ) {
			$amount = apt_as_format( $state[ $k ]['usd'] );
		} elseif ( ! empty( $state[ $k ]['people'] ) ) {
			$amount = apt_as_format_people( $state[ $k ]['people'] );
		}
		if ( '' !== $amount ) {
			/* translators: 1: label, 2: amount, 3: year */
			echo '<p><strong>' . esc_html( sprintf( __( '%1$s: %2$s (%3$d)', 'akseki-vi' ), $label, $amount, $state[ $k ]['year'] ) ) . '</strong></p>';
		}
	}
	if ( ! empty( $state['fetched'] ) ) {
		/* translators: %s: date and time */
		echo '<p>' . esc_html( sprintf( __( 'Last updated: %s', 'akseki-vi' ), wp_date( 'j M Y, H:i', (int) $state['fetched'] ) ) ) . '</p>';
	} else {
		echo '<p>' . esc_html__( 'Not updated yet. Until then the figures typed in before are shown.', 'akseki-vi' ) . '</p>';
	}
	if ( ! empty( $state['error'] ) && 'fail' !== $msg ) {
		/* translators: 1: reason, 2: date */
		echo '<p class="description" style="color:#b32d2e">' . esc_html( sprintf( __( 'Last update failed (%2$s): %1$s The figures from the last good update stay on the page.', 'akseki-vi' ), $state['error'], wp_date( 'j M Y, H:i', (int) $state['error_at'] ) ) ) . '</p>';
	}
	echo '<p>' . esc_html( $have ? __( 'A token is set.', 'akseki-vi' ) : __( 'No token is set yet.', 'akseki-vi' ) ) . '</p>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'apt_as_admin', 'apt_as_nonce' );
		echo '<input type="hidden" name="action" value="apt_as_admin">';
		if ( ! $const ) {
			echo '<p><label>' . esc_html__( 'ASEANstats token', 'akseki-vi' ) . '<br><input type="password" name="apt_as_token" value="" autocomplete="off" class="regular-text" placeholder="' . esc_attr( $have ? '••••••••' : '' ) . '"></label></p>';
			echo '<button class="button" name="do" value="save">' . esc_html__( 'Save token', 'akseki-vi' ) . '</button> ';
		}
		echo '<button class="button button-primary" name="do" value="update">' . esc_html__( 'Update now', 'akseki-vi' ) . '</button></form>';
	}
	echo '</div></div>';
}
add_action( 'apt_hc_figures_top', 'apt_as_admin_box' );

/** Save the token / update now. Administrators only. */
add_action( 'admin_post_apt_as_admin', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'akseki-vi' ), 403 );
	}
	check_admin_referer( 'apt_as_admin', 'apt_as_nonce' );
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$flag = 'ok';
	if ( 'save' === $do && isset( $_POST['apt_as_token'] ) && '' !== trim( (string) wp_unslash( $_POST['apt_as_token'] ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a secret, trimmed only
		update_option( 'apt_as_token', trim( (string) wp_unslash( $_POST['apt_as_token'] ) ), false ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$flag = 'saved';
	} elseif ( 'update' === $do ) {
		$flag = is_wp_error( apt_as_refresh() ) ? 'fail' : 'ok';
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'apt-home-content', 'tab' => 'figures', 'apt_as' => $flag ), admin_url( 'themes.php' ) ) );
	exit;
} );

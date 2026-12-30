<?php
/**
 * Test for inc/aseanstats-figures.php. Run on a throwaway WordPress with the
 * theme active:
 *   wp eval-file tests/aseanstats-figures-test.php
 * The API is imitated with the answers recorded in
 * extras/apt-data-sync/test/fixtures.json (real ASEANstats answers).
 */
global $pass, $fail;
$pass = 0; $fail = 0;
function t( $name, $ok, $extra = '' ) { global $pass, $fail; if ( $ok ) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name $extra\n"; } }

update_option( 'apt_as_token', 'SECRET-TOKEN-1234567890' ); // (a define( 'APT_ASEANSTATS_TOKEN' ) in wp-config.php is used first)
$fx = json_decode( file_get_contents( get_template_directory() . '/extras/apt-data-sync/test/fixtures.json' ), true );
$trade = array(); $fdi = array(); $vis = array();
foreach ( $fx as $k => $v ) {
	$body = json_decode( $v[1], true );
	if ( false !== strpos( $k, '/trade/goods' ) && false !== strpos( $k, '"reporter":"00"' ) ) {
		preg_match( '/"partner":"(..)"/', $k, $m ); $trade[ $m[1] ] = $body['data'];
	}
	if ( false !== strpos( $k, 'FDI.AMS.DES.INF.TOT' ) ) {
		preg_match( '/source_country=(..)/', $k, $m ); $fdi[ $m[1] ] = $body['data'];
	}
	if ( false !== strpos( $k, 'tourism/visitors' ) ) {
		preg_match( '/country_origin=(..)/', $k, $m ); $vis[ $m[1] ] = $body['data'];
	}
}
$mode = 'good'; $seen_auth = array(); $calls = 0;
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$mode, &$seen_auth, &$calls, $trade, $fdi, $vis ) {
	if ( false === strpos( $url, 'api.aseanstats.org' ) ) { return $pre; }
	$calls++;
	$seen_auth[] = isset( $args['headers']['Authorization'] ) ? $args['headers']['Authorization'] : '';
	if ( 'down' === $mode )    { return new WP_Error( 'http_request_failed', 'cURL error 28: timeout talking with SECRET-TOKEN-1234567890' ); }
	if ( 'refused' === $mode ) { return array( 'response' => array( 'code' => 401 ), 'body' => '{}', 'headers' => array() ); }
	if ( 'junk' === $mode )    { return array( 'response' => array( 'code' => 200 ), 'body' => '<html>', 'headers' => array() ); }
	if ( 'tourismDown' === $mode && false !== strpos( $url, '/tourism/' ) ) { return array( 'response' => array( 'code' => 500 ), 'body' => '{}', 'headers' => array() ); }
	if ( false !== strpos( $url, '/tourism/visitors' ) ) {
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
		$rows = $vis[ $q['country_origin'] ];
		if ( 'noKR2025' === $mode && 'KR' === $q['country_origin'] ) { $rows = array_values( array_filter( $rows, function ( $r ) { return 2025 !== $r['year']; } ) ); }
		return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'status' => 'success', 'data' => $rows ) ), 'headers' => array() );
	}
	if ( false !== strpos( $url, '/trade/goods' ) ) {
		$b = json_decode( $args['body'], true ); $rows = $trade[ $b['partner'] ];
		if ( 'noKR2025' === $mode && 'KR' === $b['partner'] ) { $rows = array_values( array_filter( $rows, function ( $r ) { return 2025 !== $r['year']; } ) ); }
		return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'status' => 'success', 'data' => $rows ) ), 'headers' => array() );
	}
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
	if ( ! isset( $q['years'] ) || ! is_array( $q['years'] ) || array_map( 'intval', array_values( $q['years'] ) ) !== range( (int) gmdate( 'Y' ) - 4, (int) gmdate( 'Y' ) - 1 ) || false === strpos( $url, 'years%5B%5D=' ) ) { return new WP_Error( 'bad_query', 'years must be years[]=... for the last four full years: ' . $url ); }
	return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'status' => 'success', 'data' => $fdi[ $q['source_country'] ] ) ), 'headers' => array() );
}, 10, 3 );

// Start from a site that had the five typed-in figures saved.
$old = array(
	array( 'value' => 'US$44.8 billion', 'text' => 'FDI', 'note' => '2025, preliminary', 'source' => 'Overview', 'source_url' => '', 'as_of' => '2026-10-13', 'icon' => 'investment' ),
	array( 'value' => 'US$1.4 trillion', 'text' => 'trade', 'note' => '2025', 'source' => 'Overview', 'source_url' => '', 'as_of' => '2026-10-13', 'icon' => 'trade' ),
	array( 'value' => '2,277.5 million', 'text' => 'people', 'note' => '2024', 'source' => 'ASEANstats', 'source_url' => '', 'as_of' => '', 'icon' => 'people' ),
	array( 'value' => 'US$28.6 trillion', 'text' => 'gdp', 'note' => '2024', 'source' => 'ASEANstats', 'source_url' => '', 'as_of' => '', 'icon' => 'economy' ),
	array( 'value' => '26.7%', 'text' => 'visitors', 'note' => '2024', 'source' => 'ASEANstats', 'source_url' => '', 'as_of' => '', 'icon' => 'travel' ),
);
delete_option( 'apt_as_figures' ); delete_option( 'apt_home_figures_v2' ); delete_option( 'apt_home_figures_backup' );
update_option( 'apt_home_content', array( 'figures' => $old, 'about' => array( 'text' => 'keep me' ) ) );

// 1. migration
apt_as_migrate();
$c = get_option( 'apt_home_content' );
t( 'migration: typed-in figures cleared from the editable list', empty( $c['figures'] ) );
t( 'migration: other saved tabs untouched', 'keep me' === $c['about']['text'] );
t( 'migration: backup holds all five', 5 === count( get_option( 'apt_home_figures_backup' ) ) );
apt_as_migrate();
t( 'migration runs once only', 5 === count( get_option( 'apt_home_figures_backup' ) ) );

// 2. before any update: the figures typed in before, just two cards
$rows = apt_home_figures();
t( 'before first update: three cards, the typed-in investment, trade and visitors', 3 === count( $rows ) && 'US$44.8 billion' === $rows[0]['value'] && 'US$1.4 trillion' === $rows[1]['value'] && '26.7%' === $rows[2]['value'] );

// 3. good update
$r = apt_as_refresh();
$s = get_option( 'apt_as_figures' );
t( 'update succeeds', true === $r, is_wp_error( $r ) ? $r->get_error_message() : '' );
t( 'sent the token as Bearer, to every call', 9 === $calls && 9 === count( array_filter( $seen_auth, function ( $a ) { return 'Bearer SECRET-TOKEN-1234567890' === $a; } ) ) );
t( 'investment 2025 = US$42.9 billion, preliminary', 2025 === $s['fdi']['year'] && 42.9 === round( $s['fdi']['usd'] / 1e9, 1 ) && $s['fdi']['prelim'] );
t( 'trade 2025 = US$1.36 trillion', 2025 === $s['trade']['year'] && 1362.3 === round( $s['trade']['usd'] / 1e9, 1 ) );
$rows = apt_home_figures();
t( 'trade split (2025): China 898.4, Japan 241.6, Korea 222.3 billion', array( array( 'China', 'US$898.4 billion' ), array( 'Japan', 'US$241.6 billion' ), array( 'Republic of Korea', 'US$222.3 billion' ) ) === $rows[1]['split'] );
t( 'visitors 2025 = 35.0 million', '35.0 million' === $rows[2]['value'] && '2025' === $rows[2]['note'] && 'visitor arrivals in ASEAN came from China, Japan and the Republic of Korea' === $rows[2]['text'] );
t( 'visitors split: China 21.8, Korea 9.2, Japan 4.0 million', array( array( 'China', '21.8 million' ), array( 'Republic of Korea', '9.2 million' ), array( 'Japan', '4.0 million' ) ) === $rows[2]['split'] );
t( 'investment split (2025): China 25.1, Korea 9.0, Japan 8.8 billion', array( array( 'China', 'US$25.1 billion' ), array( 'Republic of Korea', 'US$9.0 billion' ), array( 'Japan', 'US$8.8 billion' ) ) === $rows[0]['split'] );
t( 'page shows three cards, from the API', 3 === count( $rows ) && 'US$42.9 billion' === $rows[0]['value'] && 'US$1.4 trillion' === $rows[1]['value'] && 'ASEANstats' === $rows[0]['source'] );
t( 'notes: year, and preliminary for investment', '2025, preliminary' === $rows[0]['note'] && '2025' === $rows[1]['note'] );
t( 'cards are investment, trade, visitors; no population or GDP card', array( 'investment', 'trade', 'travel' ) === wp_list_pluck( $rows, 'icon' ) );

// 4. an editor-added figure still comes after the two
update_option( 'apt_home_content', array_merge( get_option( 'apt_home_content' ), array( 'figures' => array( array( 'value' => '59', 'text' => 'mechanisms', 'note' => '', 'source' => 'Overview', 'source_url' => '', 'as_of' => '2026-10-13', 'icon' => 'investment' ) ) ) ) );
$rows = apt_home_figures();
t( 'an added figure comes after the three live ones', 4 === count( $rows ) && '59' === $rows[3]['value'] );
$c = get_option( 'apt_home_content' ); unset( $c['figures'] ); update_option( 'apt_home_content', $c );

// 5. failures keep the last good figures
foreach ( array( 'down' => 'could not be reached', 'refused' => 'refused the token', 'junk' => 'could not be used' ) as $m => $word ) {
	$mode = $m; $r = apt_as_refresh(); $s = get_option( 'apt_as_figures' );
	t( "$m: update fails with a plain reason", is_wp_error( $r ) && false !== strpos( $r->get_error_message(), $word ), is_wp_error( $r ) ? $r->get_error_message() : 'no error' );
	t( "$m: last good figures stay", 2025 === $s['trade']['year'] && 'US$42.9 billion' === apt_home_figures()[0]['value'] );
	t( "$m: the token is not in the stored message", false === strpos( (string) $s['error'], 'SECRET-TOKEN' ) );
}

// 6. a year that is not complete for all three is skipped
$mode = 'noKR2025'; $r = apt_as_refresh(); $s = get_option( 'apt_as_figures' );
t( 'trade year without Korea is skipped: 2024 used', true === $r && 2024 === $s['trade']['year'] && 1217.7 === round( $s['trade']['usd'] / 1e9, 1 ) );
t( 'investment unaffected', 2025 === $s['fdi']['year'] );
t( 'visitors year without Korea is skipped: 2024 used (34.6 million)', 2024 === $s['visitors']['year'] && '34.6 million' === apt_as_format_people( $s['visitors']['people'] ) );
$mode = 'good'; apt_as_refresh();

// 6b. one dataset failing does not stop the others
$st = get_option( 'apt_as_figures' ); $st['trade']['year'] = 2023; $st['trade']['usd'] = 1.0e12; update_option( 'apt_as_figures', $st );
$mode = 'tourismDown'; $r = apt_as_refresh(); $s = get_option( 'apt_as_figures' );
t( 'visitors down: error reported', is_wp_error( $r ) );
t( 'visitors down: trade and investment still updated', 2025 === $s['trade']['year'] && 2025 === $s['fdi']['year'] );
t( 'visitors down: the last good visitors figure stays', 2025 === $s['visitors']['year'] && '35.0 million' === apt_home_figures()[2]['value'] );
$mode = 'good'; apt_as_refresh();

// 7. no token: a clear message and no request at all
$tok = get_option( 'apt_as_token' ); delete_option( 'apt_as_token' ); $calls = 0;
$r = apt_as_refresh();
t( 'no token: plain message, no call to the API', is_wp_error( $r ) && 0 === $calls && false !== strpos( $r->get_error_message(), 'No ASEANstats token' ) );
update_option( 'apt_as_token', $tok );
$mode = 'good'; apt_as_refresh();

// 8. what is printed never holds the token
$adm = wp_insert_user( array( 'user_login' => 'ad_' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'administrator' ) );
wp_set_current_user( $adm );
ob_start(); apt_as_admin_box(); $box = ob_get_clean();
t( 'admin box prints no token', false === strpos( $box, 'SECRET-TOKEN' ) && false !== strpos( $box, 'type="password"' ) && false !== strpos( $box, 'value=""' ) );
t( 'admin box shows the three figures and the date', false !== strpos( $box, 'US$42.9 billion (2025)' ) && false !== strpos( $box, 'US$1.4 trillion (2025)' ) && false !== strpos( $box, 'Visitors: 35.0 million (2025)' ) && false !== strpos( $box, 'Last updated' ) );
$home = '';
ob_start(); $totmincount = 276; $totsummit = 29; $apt_years = 29; get_template_part( 'template-parts/front-about_bento' ); $home = ob_get_clean();
t( 'home section prints three figure cards, each with the three countries', 3 === substr_count( $home, 'class="stat-card stat-card-detail' ) && 3 === substr_count( $home, '<ul class="stat-split">' ) && 9 === substr_count( $home, '<li><span>' ), (string) substr_count( $home, 'stat-card-detail' ) );
t( 'heading can wrap: no forced one-line span', false === strpos( $home, 'text-nowrap' ) && false !== strpos( $home, 'About ASEAN Plus Three' ) );
t( 'home section has the figures and no token', false !== strpos( $home, 'US$42.9 billion' ) && false !== strpos( $home, 'US$1.4 trillion' ) && false !== strpos( $home, '35.0 million' ) && false === strpos( $home, 'SECRET-TOKEN' ) && false === strpos( $home, '2,277.5' ) );

// 9. only administrators can save a token or start an update
$u = wp_insert_user( array( 'user_login' => 'ed_' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'editor' ) );
wp_set_current_user( $u );
add_filter( 'wp_die_handler', function () { return function ( $m, $t = '', $a = array() ) { throw new Exception( 'died:' . ( is_array( $a ) ? ( isset( $a['response'] ) ? $a['response'] : '' ) : $a ) ); }; } );
$blocked = false;
try { do_action( 'admin_post_apt_as_admin' ); } catch ( Exception $e ) { $blocked = 0 === strpos( $e->getMessage(), 'died:403' ); }
t( 'an editor cannot save a token or update (403)', $blocked );
ob_start(); apt_as_admin_box(); $box2 = ob_get_clean();
t( 'an editor sees the status but no token form', false === strpos( $box2, 'type="password"' ) && false === strpos( $box2, 'Update now' ) );

// 10. the amount wording
t( 'wording: 999.94 bn -> billion, 1.04 tn -> trillion, 850 m -> million', 'US$999.9 billion' === apt_as_format( 999.94e9 ) && 'US$1.0 trillion' === apt_as_format( 1.04e12 ) && 'US$850 million' === apt_as_format( 850e6 ) );

echo "\n---- passed $pass, failed $fail\n";
exit( $fail ? 1 : 0 );

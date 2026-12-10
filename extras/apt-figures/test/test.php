<?php
// Run on a throwaway WordPress site with the plugin active:
//   php wp-cli.phar eval-file extras/apt-figures/test/test.php
// Needs a web server on 127.0.0.1:8098 that serves country-profile.csv, trade-in-goods.csv,
// fdi-from-partners.csv and visitors-from-partners.csv (made by apt-data-sync/test/run-tests.js with DUMP_DIR),
// plus bad.csv (wrong header) and page.html (a web page).
$GLOBALS['pass'] = 0; $GLOBALS['fail'] = 0;
function ok( $c, $l ) { if ( $c ) { $GLOBALS['pass']++; echo "  PASS  $l\n"; } else { $GLOBALS['fail']++; echo "  FAIL  $l\n"; } }
add_filter( 'apt_fig_allowed_hosts', function ( $h ) { $h[] = '127.0.0.1'; return $h; } );
$B = 'http://127.0.0.1:8098/';
$good = array( 'profile' => $B . 'country-profile.csv', 'trade' => $B . 'trade-in-goods.csv', 'fdi' => $B . 'fdi-from-partners.csv', 'visitors' => $B . 'visitors-from-partners.csv', 'figures_page' => '/about-apt/figures/' );
delete_option( 'apt_fig_data' );

echo "nothing set up yet\n";
update_option( 'apt_fig_settings', array() );
wp_set_current_user( 0 );
ok( '' === do_shortcode( '[apt_figures]' ) && '' === do_shortcode( '[apt_country_table]' ), 'visitors see nothing when there is no data' );
wp_set_current_user( 1 );
ok( false !== strpos( do_shortcode( '[apt_figures]' ), 'no data yet' ), 'an admin is told what to do' );
wp_set_current_user( 0 );

echo "first read\n";
update_option( 'apt_fig_settings', $good );
$d = apt_fig_refresh();
ok( empty( $d['errors'] ), 'no errors: ' . json_encode( $d['errors'] ) );
ok( count( $d['tabs']['profile']['rows'] ) === 14, '14 countries read' );
ok( 2025 === $d['tabs']['profile']['year'], 'data year 2025' );
ok( 1408900.0 === $d['tabs']['profile']['rows']['CN']['pop'], 'a typed value with a thousands comma is read (1,408,900)' );
ok( null === $d['tabs']['profile']['rows']['JP']['pop'], 'Japan is still empty' );
ok( abs( $d['tabs']['trade']['China'][2024][0] - 291300.0 ) < 100, 'ASEAN-China exports 2024 read (' . round( $d['tabs']['trade']['China'][2024][0] ) . ' US$ million)' );
ok( isset( $d['tabs']['fdi']['Japan'][2025] ) && isset( $d['tabs']['visitors']['Republic of Korea'][2025] ), 'FDI and visitors read' );

echo "the country table\n";
$t = do_shortcode( '[apt_country_table]' );
ok( false !== strpos( $t, 'id="countries"' ), 'has the #countries anchor' );
ok( false !== strpos( $t, 'Timor-Leste' ), 'Timor-Leste listed' );
ok( 14 === substr_count( $t, '<th scope="row"><img' ), '14 country rows' );
ok( false !== strpos( $t, '1,408.9' ), 'China population shown in millions (1,408.9)' );
ok( false !== strpos( $t, '12 of 14' ) && false !== strpos( $t, '11 of 14' ), 'counts: 12 of 14 where China was typed, 11 of 14 elsewhere' );
preg_match( '#<tr class="aptf-sum">(.*?)</tr>#s', $t, $m );
preg_match_all( '#<td>([^<]*)</td>#', $m[1], $cells );
ok( '2,102.1' === $cells[1][0], 'population total = 11 members + typed China = 2,102.1 million (' . $cells[1][0] . ')' );
ok( false !== strpos( $t, 'Latest figures for each APT country, 2025.' ), 'subtitle names the year' );
ok( false !== strpos( $t, 'position:sticky;left:0' ), 'sticky country column in the CSS' );
ok( false !== strpos( $t, 'href="http://127.0.0.1:8099/about-apt/figures/"' ), 'link to the figures page' );
ok( 1 === substr_count( $t . do_shortcode( '[apt_figures]' ), '<style id="aptf-css">' ), 'styles printed once for two blocks' );

echo "the figures page\n";
$f = do_shortcode( '[apt_figures]' );
ok( 3 === substr_count( $f, 'class="aptf-card"' ), 'three charts' );
ok( false !== strpos( $f, 'US$1.36 trillion' ), 'trade key figure US$1.36 trillion' );
ok( false !== strpos( $f, 'US$42.9 billion' ), 'FDI key figure US$42.9 billion' );
ok( false !== strpos( $f, '35.0 million' ), 'visitor key figure 35.0 million' );
ok( 3 === substr_count( $f, '<span>2025</span>' ) && 3 === substr_count( $f, '<span>2020</span>' ) && 0 === substr_count( $f, '<span>2019</span>' ), 'six years (2020 to 2025) in each chart' );
ok( false !== strpos( $f, 'role="img"' ) && false !== strpos( $f, '<details>' ), 'charts have a text label and a data table' );
ok( false === strpos( $f, '<svg' ), 'no SVG: chart text is real text' );
ok( false !== strpos( $f, '/about-apt/#countries' ), 'link to the table' );

echo "when something goes wrong\n";
$s = $good; $s['profile'] = $B . 'nope.csv'; update_option( 'apt_fig_settings', $s );
$d = apt_fig_refresh();
ok( isset( $d['errors']['profile'] ) && false !== strpos( $d['errors']['profile'], '404' ), 'a 404 is reported: ' . $d['errors']['profile'] );
ok( 14 === count( $d['tabs']['profile']['rows'] ), 'the last good copy is kept' );
$s['profile'] = $B . 'bad.csv'; update_option( 'apt_fig_settings', $s );
$d = apt_fig_refresh();
ok( isset( $d['errors']['profile'] ) && false !== strpos( $d['errors']['profile'], 'not found' ), 'a changed header is reported: ' . $d['errors']['profile'] );
ok( 14 === count( $d['tabs']['profile']['rows'] ), 'old data still there after a bad file' );
$s['profile'] = $B . 'page.html'; update_option( 'apt_fig_settings', $s );
$d = apt_fig_refresh();
ok( false !== strpos( $d['errors']['profile'], 'web page' ), 'a web page instead of CSV is explained: ' . $d['errors']['profile'] );
$s['profile'] = 'https://example.org/x.csv'; update_option( 'apt_fig_settings', $s );
$d = apt_fig_refresh();
ok( false !== strpos( $d['errors']['profile'], 'docs.google.com' ), 'other websites are refused' );
$s['profile'] = $B . 'country-profile.csv'; update_option( 'apt_fig_settings', $s );
$d = apt_fig_refresh();
ok( empty( $d['errors'] ), 'the error clears when the file is fixed' );
ok( false !== strpos( do_shortcode( '[apt_country_table]' ), 'id="countries"' ), 'the page still shows data' );

echo "settings and schedule\n";
ok( false !== wp_next_scheduled( 'apt_fig_refresh_event' ), 'a daily refresh is scheduled' );
ok( '' === esc_url_raw( 'javascript:alert(1)' ), 'a javascript: address would be dropped when saved' );
wp_set_current_user( 1 );
ob_start(); apt_fig_screen(); $scr = ob_get_clean();
ok( false !== strpos( $scr, 'name="apt_fig_profile"' ) && 4 === preg_match_all( '#type="url"#', $scr ), 'settings screen has the four address fields' );
wp_set_current_user( 0 );
ob_start(); apt_fig_screen(); $scr2 = ob_get_clean();
ok( '' === $scr2, 'settings screen shows nothing without the right permission' );
echo "\n{$GLOBALS['pass']} passed, {$GLOBALS['fail']} failed\n";
exit( $GLOBALS['fail'] ? 1 : 0 );

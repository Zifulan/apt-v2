<?php
// Run: php test.php  (plain PHP, no WordPress needed)
define( 'ABSPATH', __DIR__ . '/' );
require __DIR__ . '/../apt-quiet-old-theme.php';
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; } else { $fail++; echo "FAIL: $m\n"; } }

$tmp = sys_get_temp_dir() . '/aqot-' . getmypid();
$old = "$tmp/wp-content/themes/akseki-apt-improvement/template-parts";
$oth = "$tmp/wp-content/themes/other-theme";
mkdir( $old, 0777, true ); mkdir( $oth, 0777, true );
$code = '<?php $aa=["a"]; $cats=[["x"],["y"],"a"]; $ab = array_intersect($aa, $cats); echo "RESULT:" . implode(",", $ab);';
file_put_contents( "$old/front-topnew4.php", $code );
file_put_contents( "$oth/x.php", $code );
file_put_contents( "$old/fatalish.php", '<?php trigger_error("custom user error", E_USER_ERROR);' );

ini_set( 'display_errors', '1' ); error_reporting( E_ALL );
$log = "$tmp/log.txt"; ini_set( 'log_errors', '1' ); ini_set( 'error_log', $log );

ob_start(); include "$old/front-topnew4.php"; $o = ob_get_clean();
ok( false === strpos( $o, 'Warning' ), 'old theme warning not printed' );
ok( false !== strpos( $o, 'RESULT:a' ), 'old theme output unchanged' );
ok( count( apt_qot_seen() ) >= 1, 'warnings counted' );

ob_start(); include "$oth/x.php"; $o2 = ob_get_clean();
ok( false !== strpos( $o2, 'Array to string conversion' ), 'other theme warning still printed' );

ob_start(); @include "$old/missing-file.php"; $o3 = ob_get_clean();
ok( true, 'no crash on a missing include' );

// A real error must still stop and show: run it in its own PHP process.
$o4 = shell_exec( escapeshellarg( PHP_BINARY ) . ' -d display_errors=1 -r ' . escapeshellarg( 'define("ABSPATH","/"); require ' . var_export( realpath( __DIR__ . '/../apt-quiet-old-theme.php' ), true ) . '; include ' . var_export( "$old/fatalish.php", true ) . ';' ) );
ok( false !== strpos( (string) $o4, 'custom user error' ), 'E_USER_ERROR from the old theme still shown' );

apt_qot_report();
ok( is_file( $log ) && false !== strpos( file_get_contents( $log ), 'hid ' ), 'one log line written' );
echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );

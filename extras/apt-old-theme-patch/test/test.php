<?php
// Run on a throwaway WordPress holding the ORIGINAL akseki-apt-improvement theme: FIXDIR=<fixed theme> OLDDIR=<original theme> wp eval-file test.php
$GLOBALS['p']=0;$GLOBALS['f']=0; function ok($c,$m){ if($c){$GLOBALS['p']++;}else{$GLOBALS['f']++; echo "FAIL: $m\n";}}
$fix = getenv('FIXDIR'); $old = getenv('OLDDIR'); $dir = apt_otp_theme_dir();
$man = apt_otp_manifest(); ok( count($man)===16, '16 files in the manifest' );
$st = apt_otp_status(); $c = array_count_values($st);
ok( ($c['original']??0)===14 && ($c['new']??0)===2, 'before: 14 original, 2 new ('.json_encode($c).')' );
$r = apt_otp_apply();
ok( count(array_filter($r, fn($m)=>in_array($m,['patched','added'],true)))===16, 'apply: 16 changed ('.json_encode(array_count_values($r)).')' );
foreach ($man as $rel=>$h) ok( hash_file('sha256',$dir.$rel)===hash_file('sha256',"$fix/$rel"), "patched file identical to the tested one: $rel" );
ok( array_unique(apt_otp_status())===['patched'] || array_values(array_unique(apt_otp_status()))===['patched'], 'status all patched' );
$r2 = apt_otp_apply(); ok( array_values(array_unique($r2))===['already patched'], 'second apply changes nothing' );
ok( is_file(apt_otp_backup_dir().'functions.php.bak') && is_file(apt_otp_backup_dir().'.htaccess'), 'backup and .htaccess written' );
$rs = apt_otp_restore();
ok( count($rs)===16, 'restore: 16 handled ('.json_encode(array_count_values($rs)).')' );
foreach ($man as $rel=>$h) { if ($h[0]===null) ok(!file_exists($dir.$rel),"added file removed: $rel"); else ok( hash_file('sha256',$dir.$rel)===hash_file('sha256',"$old/$rel"), "restored to the original: $rel" ); }
// a file the user changed by hand is left alone
file_put_contents($dir.'template-parts/detail.php', file_get_contents($dir.'template-parts/detail.php')."\n// my own edit\n");
$r3 = apt_otp_apply();
ok( strpos($r3['template-parts/detail.php'],'skipped')===0, 'hand-edited file skipped' );
ok( strpos(file_get_contents($dir.'template-parts/detail.php'),'my own edit')!==false, 'hand edit still there' );
ok( count(array_filter($r3, fn($m)=>in_array($m,['patched','added'],true)))===15, 'the other 15 patched' );
$big = apt_otp_big_images(); ok( count($big)===2, 'two big images listed' );
echo $GLOBALS['p']." passed, ".$GLOBALS['f']." failed\n";
// Upgrade from v1.0: theme = original + the 11 files of v1.0 already in place; v1.1 must patch only the rest.
$v10 = getenv('V10DIR');
if ( $v10 ) {
	foreach ( apt_otp_restore() as $x ) {} // back to the original
	foreach ( apt_otp_manifest() as $rel => $h ) { if ( null === $h[0] ) { @unlink( $dir.$rel ); } else { copy( "$old/$rel", $dir.$rel ); } }
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $v10, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $f ) { $rel = substr( $f->getPathname(), strlen( $v10 ) + 1 ); wp_mkdir_p( dirname( $dir.$rel ) ); copy( $f->getPathname(), $dir.$rel ); }
	$r4 = apt_otp_apply(); $cc = array_count_values( $r4 );
	ok( ( $cc['already patched'] ?? 0 ) >= 10 && ( $cc['patched'] ?? 0 ) + ( $cc['added'] ?? 0 ) >= 1, 'upgrade from v1.0 ('.json_encode( $cc ).')' );
	foreach ( apt_otp_manifest() as $rel => $h ) ok( hash_file( 'sha256', $dir.$rel ) === hash_file( 'sha256', "$fix/$rel" ), "after upgrade identical: $rel" );
}
echo $GLOBALS['p']." passed, ".$GLOBALS['f']." failed (with upgrade)\n";

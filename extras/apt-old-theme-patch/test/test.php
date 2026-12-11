<?php
// Run on a throwaway WordPress holding the ORIGINAL akseki-apt-improvement theme: FIXDIR=<fixed theme> OLDDIR=<original theme> wp eval-file test.php
$GLOBALS['p']=0;$GLOBALS['f']=0; function ok($c,$m){ if($c){$GLOBALS['p']++;}else{$GLOBALS['f']++; echo "FAIL: $m\n";}}
$fix = getenv('FIXDIR'); $old = getenv('OLDDIR'); $dir = apt_otp_theme_dir();
$man = apt_otp_manifest(); ok( count($man)===11, '11 files in the manifest' );
$st = apt_otp_status(); $c = array_count_values($st);
ok( ($c['original']??0)===9 && ($c['new']??0)===2, 'before: 9 original, 2 new ('.json_encode($c).')' );
$r = apt_otp_apply();
ok( count(array_filter($r, fn($m)=>in_array($m,['patched','added'],true)))===11, 'apply: 11 changed ('.json_encode(array_count_values($r)).')' );
foreach ($man as $rel=>$h) ok( hash_file('sha256',$dir.$rel)===hash_file('sha256',"$fix/$rel"), "patched file identical to the tested one: $rel" );
ok( array_unique(apt_otp_status())===['patched'] || array_values(array_unique(apt_otp_status()))===['patched'], 'status all patched' );
$r2 = apt_otp_apply(); ok( array_values(array_unique($r2))===['already patched'], 'second apply changes nothing' );
ok( is_file(apt_otp_backup_dir().'functions.php.bak') && is_file(apt_otp_backup_dir().'.htaccess'), 'backup and .htaccess written' );
$rs = apt_otp_restore();
ok( count($rs)===11, 'restore: 11 handled ('.json_encode(array_count_values($rs)).')' );
foreach ($man as $rel=>$h) { if ($h[0]===null) ok(!file_exists($dir.$rel),"added file removed: $rel"); else ok( hash_file('sha256',$dir.$rel)===hash_file('sha256',"$old/$rel"), "restored to the original: $rel" ); }
// a file the user changed by hand is left alone
file_put_contents($dir.'template-parts/detail.php', file_get_contents($dir.'template-parts/detail.php')."\n// my own edit\n");
$r3 = apt_otp_apply();
ok( strpos($r3['template-parts/detail.php'],'skipped')===0, 'hand-edited file skipped' );
ok( strpos(file_get_contents($dir.'template-parts/detail.php'),'my own edit')!==false, 'hand edit still there' );
ok( count(array_filter($r3, fn($m)=>in_array($m,['patched','added'],true)))===10, 'the other 10 patched' );
$big = apt_otp_big_images(); ok( count($big)===2, 'two big images listed' );
echo $GLOBALS['p']." passed, ".$GLOBALS['f']." failed\n";

<?php
// Run on a throwaway WordPress with a theme folder "tt-theme" (needs style.css, index.php, a nested file, error_log, debug.log, .git/, a symlink): wp eval-file test.php
$GLOBALS["p"]=0;$GLOBALS["f"]=0; function ok($c,$m){ if($c){$GLOBALS["p"]++;}else{$GLOBALS["f"]++; echo "FAIL: $m\n";}}
ok( function_exists('apt_td_build_zip'), 'plugin loaded' );
$z = apt_td_build_zip('tt-theme');
ok( is_string($z) && is_file($z), 'zip built' );
$names=[]; $a=new ZipArchive(); $a->open($z); for($i=0;$i<$a->numFiles;$i++) $names[]=$a->getNameIndex($i); $a->close();
sort($names); echo implode(', ',$names),"\n";
ok( in_array('tt-theme/style.css',$names), 'style.css inside the theme folder' );
ok( in_array('tt-theme/template-parts/a.php',$names), 'nested file kept' );
ok( !in_array('tt-theme/error_log',$names) && !in_array('tt-theme/debug.log',$names), 'logs left out' );
ok( !array_filter($names, fn($n)=>strpos($n,'.git')!==false), '.git left out' );
ok( !in_array('tt-theme/link.txt',$names), 'symlink left out' );
unlink($z);
foreach (['../../etc','nonexistent','','../tt-theme','tt-theme/../tt-theme'] as $bad) { $r=apt_td_build_zip($bad); ok( is_wp_error($r), "refuses '$bad'" ); }
ok( is_wp_error(apt_td_build_zip(['tt-theme'])), 'refuses a non-string' );
echo $GLOBALS["p"]." passed, ".$GLOBALS["f"]." failed\n";

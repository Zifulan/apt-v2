<?php
// Run on a throwaway WordPress with the plugin active: wp eval-file test.php
$GLOBALS['p']=0;$GLOBALS['f']=0; function ok($c,$m){ if($c){$GLOBALS['p']++;}else{$GLOBALS['f']++; echo "FAIL: $m\n";}}
$rows = apt_ag_rows();
ok( count($rows)===13, '13 rows' );
ok( count(array_unique(array_column($rows,'n')))===13, 'calendar numbers are unique' );
foreach ($rows as $r) { ok( in_array($r['tag'],array('','SC_month','SC_year'),true), 'known tag: '.$r['n'] ); ok( strtotime($r['date'])>strtotime('2026-12-17'), 'future date: '.$r['n'] ); ok( $r['title']!=='' && $r['cat']!=='', 'title and category set: '.$r['n'] ); }
// 1. categories missing: nothing is created
delete_option('x'); $plan = apt_ag_plan(); $st = array_count_values(array_column($plan,'state'));
ok( ($st['nocat']??0) === 13 || ($st['new']??0) > 0, 'plan runs ('.json_encode($st).')' );
// make the categories as they exist on the live site (all but afcdm3, to test the missing case)
$parent = get_category_by_slug('statements-and-declarations'); $pid = $parent ? $parent->term_id : 0;
foreach (array_unique(array_column($rows,'cat')) as $slug) { if ($slug==='afcdm3'||get_category_by_slug($slug)) continue; wp_insert_term($slug, 'category', array('slug'=>$slug,'parent'=>$pid)); }
foreach (array('SC_month','SC_year','SC_nodate') as $t) { if (!term_exists($t,'post_tag')) wp_insert_term($t,'post_tag'); }
$r1 = apt_ag_create();
ok( $r1['created']===12 && $r1['skipped']===0 && $r1['missing']===array('afcdm3'), 'first run: 12 created, afcdm3 reported missing ('.json_encode($r1).')' );
$posts = get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'posts_per_page'=>-1));
ok( count($posts)===12, '12 posts exist' );
$bad = array_filter($posts, fn($p)=>$p->post_status!=='pending'); ok( !$bad, 'every entry is Pending Review (what the Agenda reads)' );
$pub = get_posts(array('post_type'=>'post','post_status'=>'publish','meta_key'=>APT_AG_META,'posts_per_page'=>-1)); ok( !$pub, 'none published as a post page' );
$task = get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-21'))[0];
ok( $task->post_title==='2<sup>nd</sup> ASEAN+3 Task Force Meeting', 'title keeps the <sup>' );
ok( substr($task->post_date,0,10)==='2027-03-16' && $task->post_date_gmt!=='0000-00-00 00:00:00', 'exact date kept, GMT date set ('.$task->post_date.')' );
ok( get_post_meta($task->ID,'mec_location',true)==='Singapore', 'location stored' );
ok( wp_list_pluck(get_the_category($task->ID),'slug')===array('asean3-task-force-meeting'), 'one category: the body category' );
ok( !has_tag('SC_month',$task->ID) && !has_tag('SC_year',$task->ID), 'exact date has no SC tag' );
$kor = get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-2'))[0]; ok( get_post_meta($kor->ID,'mec_location',true)==='', 'no location where only ROK is given' );
$fmm = get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-84'))[0]; ok( has_tag('SC_month',$fmm->ID) && substr($fmm->post_date,0,7)==='2027-07', 'APT FMM is month-only: July' );
$sum = get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-158'))[0]; ok( has_tag('SC_month',$sum->ID) && wp_list_pluck(get_the_category($sum->ID),'slug')===array('summit-level-statements'), 'APT Summit: month-only, Summit Level category' );
ok( strpos($task->post_content,'ASEAN Notional Calendar 2027')!==false && strpos($task->post_content,'item 21')!==false, 'source note in the body' );
// 2. run again: no duplicates
$r2 = apt_ag_create(); ok( $r2['created']===0 && $r2['skipped']===12, 'second run adds nothing ('.json_encode($r2).')' );
// 3. the missing category appears: only that one is added
wp_insert_term('afcdm3','category',array('slug'=>'afcdm3','parent'=>$pid)); $r3 = apt_ag_create(); ok( $r3['created']===1 && $r3['skipped']===12 && !$r3['missing'], 'afcdm3 added later ('.json_encode($r3).')' );
$af = get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-167'))[0]; ok( has_tag('SC_year',$af->ID), 'AFCDM+3 is year-only' );
// 4. a trashed draft is not recreated
wp_trash_post($task->ID); $r4 = apt_ag_create(); ok( $r4['created']===0, 'trashed draft is not recreated' );
// 5. one set back to Draft by hand is left alone
wp_update_post(array('ID'=>$kor->ID,'post_status'=>'draft')); $r5 = apt_ag_create(); ok( $r5['created']===0, 'a draft one is left alone' );
clean_post_cache($kor->ID); $kor2 = get_post($kor->ID); ok( substr($kor2->post_date,0,10)==='2027-01-13' && $kor2->post_date_gmt!=='0000-00-00 00:00:00', 'changing the status keeps its 2027 date ('.$kor2->post_date.')' );
wp_update_post(array('ID'=>$fmm->ID,'post_status'=>'draft')); wp_update_post(array('ID'=>$fmm->ID,'post_status'=>'pending')); clean_post_cache($fmm->ID); ok( substr(get_post($fmm->ID)->post_date,0,7)==='2027-07' && has_tag('SC_month',$fmm->ID), 'month-only entry keeps its date and tag after the change' );
// 6. permission: a subscriber cannot run it
$sub = wp_insert_user(array('user_login'=>'ag_sub_'.wp_rand(),'user_pass'=>wp_generate_password(),'role'=>'subscriber')); wp_set_current_user($sub);
add_filter('wp_die_handler', function(){ return function($m,$t='',$a=array()){ throw new Exception('DIED:'.(is_array($a)?($a['response']??''):$a)); }; });
$_REQUEST['_wpnonce'] = wp_create_nonce('apt_ag_create'); $died=''; try { do_action('admin_post_apt_ag_create'); } catch (Exception $e) { $died=$e->getMessage(); }
ok( strpos($died,'DIED:403')===0, 'subscriber refused ('.$died.')' );
// no stray public output: the page function escapes titles
wp_set_current_user(1); ob_start(); apt_ag_page(); $html = ob_get_clean(); ok( strpos($html,'<script')===false && strpos($html,'<h1>Agenda 2027</h1>')!==false && strpos($html,'Pending Review')!==false, 'admin page renders' );
foreach (array(114,115,121,167) as $n) { $q=get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-'.$n))[0]; ok( has_tag('SC_year',$q->ID) && !has_tag('SC_month',$q->ID), "TBC entry #$n uses SC_year" ); }
// short-name tags where the title has no ordinal
foreach (array(58=>'SM_SOMY+3',84=>'SM_APT FMM',158=>'SM_APT Summit',167=>'SM_AFCDM+3') as $n=>$sm) { $q=get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-'.$n))[0]; ok( has_tag($sm,$q->ID), "short-name tag $sm on #$n" ); }
foreach (array(21,46,114,115,121,150) as $n) { $q=get_posts(array('post_type'=>'post','post_status'=>'any','meta_key'=>APT_AG_META,'meta_value'=>'2027-cal-'.$n))[0]; $tg=wp_list_pluck(get_the_tags($q->ID)?:array(),'name'); ok( !array_filter($tg,fn($x)=>strpos($x,'SM_')===0), "no SM_ tag on the numbered meeting #$n" ); }
ok( apt_ag_short($rows[4],null)==='APT SOM June' && apt_ag_short($rows[9],null)==='APT SOM October', 'APT SOM shows with its month' );
$afm = get_category_by_slug('afmgm3'); ok( apt_ag_short($rows[2],$afm)==='30th '.$afm->name, 'ordinal + category name' );
ok( apt_ag_short($rows[5],null)==='APT FMM' && apt_ag_short($rows[11],null)==='APT Summit', 'FMM and Summit use their short names' );
echo $GLOBALS['p']." passed, ".$GLOBALS['f']." failed\n";

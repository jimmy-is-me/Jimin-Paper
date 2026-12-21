<?php
defined('ABSPATH') || exit;
add_filter('query_vars',function($vars){$vars[]='jp_timeline';return $vars;});
function jp_timeline_url(){
 return add_query_arg('jp_timeline','1',get_post_type_archive_link('post')?:home_url('/'));
}
function jp_is_timeline(){
 return !is_admin()&&is_home()&&get_query_var('jp_timeline')==='1'&&jp_appearance('timeline');
}
add_action('pre_get_posts',function($q){
 if(is_admin()||!$q->is_main_query()||!$q->is_home()||$q->get('jp_timeline')!=='1'||!jp_appearance('timeline'))return;
 $q->set('post_type','post');$q->set('post_status','publish');$q->set('has_password',false);
 $q->set('orderby',['date'=>'DESC','ID'=>'DESC']);$q->set('ignore_sticky_posts',true);$q->set('posts_per_page',20);
},20);
function jp_timeline_render(){
 echo '<div class="jp-top"><div><h1>文章時間軸</h1><p class="jp-timeline-intro">依發布日期回顧所有公開筆記。</p></div><a class="jp-timeline-back" href="'.esc_url(get_post_type_archive_link('post')?:home_url('/')).'">← 所有筆記</a></div>';
 echo '<section class="jp-timeline" aria-label="依月份排列的文章">';
 if(!have_posts())echo '<div class="jp-empty"><p>目前沒有公開筆記。</p></div>';
 $month='';$open=false;
 while(have_posts()){the_post();
  $key=get_the_date('Y-m');
  if($key!==$month){
   if($open)echo '</ol></section>';
   $month=$key;$open=true;
   echo '<section class="jp-timeline-month"><h2>'.esc_html(get_the_date('Y 年 n 月')).'</h2><ol>';
  }
  echo '<li class="jp-timeline-entry"><time datetime="'.esc_attr(get_the_date('Y-m-d')).'">'.esc_html(get_the_date('m/d')).'</time><div>';
  echo '<a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()?:'未命名文章').'</a>';
  $cats=get_the_category();if($cats)echo '<small>'.esc_html(implode(' · ',wp_list_pluck($cats,'name'))).'</small>';
  echo '</div><span aria-hidden="true">↗</span></li>';
 }
 if($open)echo '</ol></section>';
 echo '</section>';the_posts_pagination(['add_args'=>['jp_timeline'=>'1'],'mid_size'=>1]);
}

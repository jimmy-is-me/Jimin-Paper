<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme',function(){
 foreach(['title-tag','post-thumbnails','automatic-feed-links','responsive-embeds','align-wide','wp-block-styles'] as $feature) add_theme_support($feature);
 add_theme_support('html5',['search-form','comment-form','comment-list','gallery','caption','style','script']);
 register_nav_menus(['journal'=>'側邊選單','jp-footer'=>'頁尾選單']);
});
add_action('wp_enqueue_scripts',function(){
 wp_enqueue_style('jimin-paper',get_stylesheet_uri(),[],'2.5.0');
 wp_enqueue_script('jimin-paper',get_theme_file_uri('paper.js'),[],'2.5.0',true);
 if(is_singular() && comments_open() && get_option('thread_comments')) wp_enqueue_script('comment-reply');
});
add_action('pre_get_posts',function($q){
 if(is_admin() || !$q->is_main_query()) return;
 if($q->is_search()){$q->set('has_password',false);$q->set('post_status','publish');}
 if($q->is_search() || $q->is_category() || $q->is_home()){
  $q->set('post_type','post');
  if(isset($_GET['oldest']) && $_GET['oldest']==='1'){
   $q->set('orderby','date');$q->set('order','ASC');$q->set('ignore_sticky_posts',true);
  }
 }
});
function jmp_name($c){return $c->slug==='uncategorized'?'未分類':$c->name;}
function jmp_terms(){
 return get_categories(['hide_empty'=>false,'orderby'=>'id','order'=>'ASC']);
}
function jmp_meta(){
 echo '<div class="jp-meta"><time>'.esc_html(get_the_date('Y.m.d')).'</time>';
 foreach(get_the_category() as $c) echo '<a href="'.esc_url(get_category_link($c)).'">'.esc_html(jmp_name($c)).'</a>';
 if(!post_password_required()){
 $s=wp_strip_all_tags(strip_shortcodes(get_post_field('post_content',get_the_ID())));
 $count=preg_match_all('/[^\s]/u',$s);
 echo '<span>約 '.max(1,(int)ceil($count/450)).' 分鐘</span>';
 }
 echo '</div>';
}
function jmp_icon($key){
 $paths=[
 'timeline'=>'M5 3v18M5 6h3M5 12h3M5 18h3M11 6h10M11 12h10M11 18h10',
 'user'=>'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21v-2a8 8 0 0 1 16 0v2',
 'book'=>'M12 6Q8 2 2 4v15q6-2 10 1 4-3 10-1V4q-6-2-10 2v14',
 'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6',
 'menu'=>'M3 6h18M3 12h18M3 18h18',
 'folder'=>'M2 6q0-2 2-2h5l3 3h8q2 0 2 2v9q0 2-2 2H4q-2 0-2-2Z',
 'journal'=>'M20 7C20 1 12 3 12 7 11 2 3 2 3 8q0 4 9 12 9-8 8-13Z',
 'travel'=>'M3 12a9 9 0 1 0 18 0 9 9 0 1 0-18 0M8 16l2-6 6-2-2 6Z',
 'research'=>'M9 3h6M10 3v7L4 19q-1 2 2 2h12q3 0 2-2l-6-9V3M8 14h8',
 'reviews'=>'M4 4q0-1 2-1h12q2 0 2 2v14q0 2-2 2H6q-2 0-2-2ZM8 8h8M8 12h8M8 16h4',
 'mode'=>'M3 12a9 9 0 1 0 18 0 9 9 0 1 0-18 0M12 3v18M15 4v16M18 6v12',
 'share'=>'M12 15V2m-5 5 5-5 5 5M5 11H3v10h18V11h-2',
 'toc'=>'M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1',
 'close'=>'M5 5l14 14M5 19 19 5',
 'up'=>'M12 21V4M5 11l7-7 7 7',
 'play'=>'M6 4v16l14-8Z'
 ];
 echo '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="'.esc_attr($paths[$key]??$paths['folder']).'"/></svg>';
}

add_action('widgets_init',function(){
 register_sidebar([
  'name'=>'側欄小工具',
  'id'=>'paper-tools',
  'description'=>'顯示於主要選單下方，桌機與手機共用。可加入自訂 HTML、圖片或分潤連結；未設定時不顯示。',
  'before_widget'=>'<section class="paper-widget">',
  'after_widget'=>'</section>',
  'before_title'=>'<h3>', 'after_title'=>'</h3>'
 ]);
});
function paper_filter_url($category,$old){
 $url=$category && !is_search()?get_category_link($category):home_url('/');
 $args=[];
 if(is_search()){
  $args['s']=get_search_query(false);
  if($category) $args['cat']=$category;
 }
 if($old) $args['oldest']=1;
 return esc_url(add_query_arg($args,$url));
}

require_once __DIR__.'/presentation.php';
require_once __DIR__.'/appearance.php';
require_once __DIR__.'/timeline.php';
require_once __DIR__.'/setup.php';
require_once __DIR__.'/manager.php';
require_once __DIR__.'/journal.php';
require_once __DIR__.'/ads.php';
require_once __DIR__.'/studio.php';

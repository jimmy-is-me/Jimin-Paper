<?php
defined('ABSPATH') || exit;
function jp_toolbox_card(){
 require_once ABSPATH.'wp-admin/includes/plugin.php';
 $file='wu-toolbox-modular/wu-toolbox-modular.php';
 $installed=get_plugins();
 echo '</div><div class="card"><h2>WU Toolbox Modular</h2><p>選配外掛，需另行輸入授權碼。Paper 與閱讀擴充免費。</p>';
 if(!isset($installed[$file])){
  if(current_user_can('install_plugins')) echo '<a class="button" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=jp_install_wu'),'jp_install_wu')).'">安裝官方穩定版</a>';
 }elseif(!is_plugin_active($file)){
  if(current_user_can('activate_plugin',$file)) echo '<a class="button" href="'.esc_url(wp_nonce_url(admin_url('plugins.php?action=activate&plugin='.urlencode($file)),'activate-plugin_'.$file)).'">啟用 Toolbox</a>';
 }else{
  $state=function_exists('wutm_paper_status')?wutm_paper_status():[];
  $needs=isset($state['licensed']) && $state['licensed']===false;
  $url=$state[$needs?'license_url':'settings_url']??admin_url('admin.php?page=wu-toolbox-modular');
  echo 'v'.esc_html($installed[$file]['Version']).' <a class="button" href="'.esc_url(wp_validate_redirect($url,admin_url('plugins.php'))).'">'.($needs?'前往授權':'Toolbox 設定').'</a>';
 }
 echo '</div><div class="card"><h2>閱讀擴充設定</h2><a href="'.esc_url(admin_url('themes.php?page=jp-ads')).'">廣告與文章選項</a>';
}
add_action('admin_post_jp_install_wu',function(){
 if(!current_user_can('install_plugins'))wp_die('沒有安裝權限');
 check_admin_referer('jp_install_wu');
 require_once ABSPATH.'wp-admin/includes/plugin.php';
 require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
 $file='wu-toolbox-modular/wu-toolbox-modular.php';
 if(isset(get_plugins()[$file]))wp_die('已安裝，請返回外掛列表。');
 $url='https://github.com/jimmy-is-me/wu-toolbox-modular/releases/latest/download/wu-toolbox-modular.zip';
 $up=new Plugin_Upgrader(new Automatic_Upgrader_Skin());
 add_filter('upgrader_source_selection',function($src)use($file){
  global $wp_filesystem;
  if(is_wp_error($src))return $src;
  if(basename($src)!==dirname($file)||!$wp_filesystem->is_file(trailingslashit($src).basename($file)))return new WP_Error('jp_package','外掛套件不符');
  return $src;
 },20);
 $ok=$up->install($url);
 if($ok!==true)wp_die(is_wp_error($ok)?esc_html($ok->get_error_message()):'無法寫入，請由網路管理員或外掛頁手動安裝。');
 wp_safe_redirect(admin_url('themes.php?page=jp-paper'));exit;
});
add_action('widgets_init',function(){
 foreach(['before'=>'列表上方','after'=>'列表下方','end'=>'文章下方','foot'=>'全站頁尾'] as $k=>$v)
 register_sidebar(['id'=>'paper-'.$k,'name'=>'Paper · '.$v,'before_widget'=>'<section class="paper-widget">','after_widget'=>'</section>']);
});
function jp_bio(){
 if(!is_singular('post')||post_password_required())return;
 echo '<section class="jp-bio"><strong>'.esc_html(get_the_author()).'</strong><p>'.esc_html(get_the_author_meta('description')).'</p><a href="'.esc_url(get_feed_link()).'">RSS 訂閱</a>';
 if(jp_opt('favorite'))echo ' · <a target="_blank" rel="noopener" href="'.esc_url('https://www.google.com/preferences/favorites?q='.rawurlencode(wp_parse_url(home_url(),PHP_URL_HOST))).'">加入 Google 偏好來源</a>';
 echo '</section>';
 $series=get_post_meta(get_the_ID(),'paper_series',true);
 if(is_string($series)&&$series!==''){
  echo '<details><summary>系列 · '.esc_html($series).'</summary>';
  foreach(get_posts(['meta_key'=>'paper_series','meta_value'=>$series,'has_password'=>false,'numberposts'=>50,'order'=>'ASC']) as $post)
   echo '<p><a href="'.esc_url(get_permalink($post)).'">'.esc_html(get_the_title($post)).'</a></p>';
  echo '</details>';
 }
}
add_action('wp_enqueue_scripts',function(){
 wp_enqueue_script('jp-reader',get_theme_file_uri('reader.js'),['jimin-paper'],'2.3.0',true);
},99);

<?php
defined('ABSPATH') || exit;
function jp_experience_enabled(){
 return !class_exists('WUBE') && get_option('jp_experience',0);
}
if(jp_experience_enabled()) require_once __DIR__.'/experience/wu-blog-experience.php';
add_filter('body_class',function($classes){
 if(!jp_experience_enabled() || JP_Experience::on('font')) $classes[]='jp-huninn';
 return $classes;
});
add_action('admin_menu',function(){
 add_menu_page('Jimin Paper','Jimin Paper','manage_options','jp-paper','jp_studio','dashicons-book-alt',3);
});
// Preserve saved bookmarks to the settings page from the previous theme versions.
add_action('admin_init',function(){
 global $pagenow;
 if($pagenow==='themes.php'&&($_GET['page']??'')==='jp-paper'&&current_user_can('manage_options')){
  wp_safe_redirect(jp_url(jp_tab()));exit;
 }
});
function jp_extensions(){
  echo '<div class="wrap"><h1>Jimin Paper · 擴充管理</h1><p>內建 jf open 粉圓 2.1，擴充隨佈景主題更新。</p><div class="card"><h2>WU Blog Experience</h2><p>文章探索、標籤雲、閱讀收藏、搜尋及歷史紀錄。切換主題時保留設定。</p>';

  if(class_exists('WUBE')) echo '<p>正在使用獨立外掛。請先在外掛頁停用 WU Blog Experience，再回來啟用內建版。無須刪除舊資料。</p>';
  else {
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="jp_toggle">';
   wp_nonce_field('jp_toggle');
   echo '<input type="hidden" name="enabled" value="'.(jp_experience_enabled()?0:1).'">';
   submit_button(jp_experience_enabled()?'停用內建擴充':'啟用內建擴充');
   echo '</form>';
  }
  if(jp_experience_enabled() || class_exists('WUBE')) echo '<a class="button" href="'.esc_url(class_exists('WUBE')?admin_url('options-general.php?page=wu-blog-experience'):jp_url('read')).'">閱讀與互動設定</a>';
  jp_toolbox_card();echo '</div></div>';
}
add_action('admin_post_jp_toggle',function(){
 if(!current_user_can('manage_options')) wp_die('權限不足');
 check_admin_referer('jp_toggle');
 update_option('jp_experience',empty($_POST['enabled'])?0:1);
 wp_safe_redirect(jp_url('extensions'));exit;
});
add_filter('update_themes_github.com',function($result,$data,$slug){
 if($slug!=='jimin-paper' || get_template()!==$slug) return $result;
 $repo='https://github.com/jimmy-is-me/Jimin-Paper';
 $response=wp_safe_remote_get('https://api.github.com/repos/jimmy-is-me/Jimin-Paper/releases/latest',['timeout'=>6]);
 if(wp_remote_retrieve_response_code($response)!==200) return $result;
 $release=json_decode(wp_remote_retrieve_body($response),true);
 if(!preg_match('/^v(\d+\.\d+\.\d+)$/D',$release['tag_name']??'',$match)) return $result;
 $package=$repo.'/releases/download/'.$match[0].'/jimin-paper.zip';
 foreach($release['assets']??[] as $asset){
  if(($asset['browser_download_url']??'')===$package)
   return ['theme'=>$slug,'version'=>$match[1],'new_version'=>$match[1],'url'=>$repo.'/releases/tag/'.$match[0],'package'=>$package];
 }
 return $result;
},10,3);
add_action('admin_notices',function(){
 if(get_template()!=='jimin-paper'&&current_user_can('update_themes'))
 echo '<div class="notice notice-warning"><p>目前使用不同資料夾名稱。請安裝 <a href="https://github.com/jimmy-is-me/Jimin-Paper/releases/latest/download/jimin-paper.zip">jimin-paper.zip</a> 並啟用正式版本，以取得後台更新。</p></div>';
});

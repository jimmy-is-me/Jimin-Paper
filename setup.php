<?php
defined('ABSPATH') || exit;
// after_switch_theme runs on activation, not on a normal theme version update.
add_action('after_switch_theme',function(){
 if(get_option('jp_setup_state',false))return;
 foreach(['jp_identity','jp_display_options','jp_appearance_options','jp_paper_options','jp_experience'] as $key){
  if(get_option($key,null)!==null){update_option('jp_setup_state','existing');return;}
 }
 update_option('jp_setup_state','pending');
});
add_action('admin_notices',function(){
 if(!current_user_can('manage_options')||!current_user_can('edit_theme_options')||get_option('jp_setup_state')!=='pending'||($_GET['page']??'')==='jp-paper')return;
 echo '<div class="notice notice-info"><p><strong>歡迎使用 Jimin Paper。</strong> <a href="'.esc_url(jp_url('setup')).'">開始首次安裝設定</a>，也可以稍後再做。</p></div>';
});
function jp_setup_panel(){
 $o=jp_appearance_options();
 echo '<form class="jp-setup-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="jp_setup">';
 wp_nonce_field('jp_setup');
 echo '<div class="jp-steps" aria-label="設定步驟"><span data-step-label="0">1 網站資訊</span><span data-step-label="1">2 選擇外觀</span><span data-step-label="2">3 閱讀與完成</span></div>';
 echo '<section class="card" data-jp-step><h2>網站基本資訊</h2><p>先確認網站名稱、說明與識別圖片。圖片可留空。</p><label>網站名稱<input required type="text" name="title" value="'.esc_attr(get_option('blogname')).'"></label><label>網站說明<textarea name="description" rows="3">'.esc_textarea(get_option('blogdescription')).'</textarea></label><h3>網站 Logo</h3>';
 jp_picker('logo',get_theme_mod('jp_logo'));echo '<h3>網站圖示（Favicon）</h3>';jp_picker('site_icon',get_option('site_icon'));echo '</section>';
 echo '<section class="card" data-jp-step><h2>選擇外觀</h2><p>之後可在全站外觀重新調整色彩、字型與間距。</p><div class="jp-appearance-grid"><div>';jp_appearance_fields($o,true);echo '</div>';jp_appearance_preview($o);echo '</div></section>';
 echo '<section class="card" data-jp-step><h2>首頁與閱讀功能</h2>';
 jp_select_field('home_layout','首頁文章排列',jp_layouts(),jp_display('home'));
 echo '<label class="jp-check"><input type="checkbox" name="timeline" value="1"'.checked($o['timeline'],1,false).'> 顯示文章時間軸</label>';
 if(!class_exists('WUBE'))echo '<label class="jp-check"><input type="checkbox" name="experience" value="1"'.checked((bool)get_option('jp_experience',get_option('jp_setup_state')==='pending'),true,false).'> 啟用內建 Blog Experience（探索、搜尋、收藏與閱讀歷史）</label>';
 else echo '<p>已偵測到獨立版 Blog Experience，保留現有外掛。</p>';
 echo '<p>廣告維持原有設定，新網站預設不投放。頁尾固定顯示 Powered by Wumetax。</p></section>';
 echo '<div class="jp-setup-actions"><button type="button" class="button" data-jp-prev hidden>上一步</button><button type="button" class="button button-primary" data-jp-next hidden>下一步</button><button type="submit" class="button button-primary" data-jp-finish>儲存並完成</button><button type="submit" class="button-link" name="skip" value="1" formnovalidate>暫時跳過</button></div></form>';
}
add_action('admin_post_jp_setup',function(){
 if(!current_user_can('manage_options')||!current_user_can('edit_theme_options'))wp_die('權限不足');
 check_admin_referer('jp_setup');
 $p=wp_unslash($_POST);
 if(isset($p['skip'])){
  if(get_option('jp_setup_state')==='pending')update_option('jp_setup_state','skipped');
  wp_safe_redirect(jp_url('overview'));exit;
 }
 $title=sanitize_text_field($p['title']??'');if(!$title)wp_die('請填寫網站名稱。');
 update_option('blogname',$title);update_option('blogdescription',sanitize_textarea_field($p['description']??''));
 foreach(['logo','site_icon'] as $key){
  if(!isset($p[$key]))continue;$id=jp_checked_image($p[$key]);
  if($key==='logo')set_theme_mod('jp_logo',$id);else update_option('site_icon',$id);
 }
 $o=jp_appearance_options();
 foreach(['preset','font','mode'] as $k)if(isset($p[$k]))$o[$k]=$p[$k];
 $o['timeline']=!empty($p['timeline'])?1:0;
 update_option('jp_appearance_options',jp_sanitize_appearance($o));
 $d=jp_display_options();
 if(is_string($p['home_layout']??null)&&isset(jp_layouts()[$p['home_layout']]))$d['home']=$p['home_layout'];
 update_option('jp_display_options',$d);
 if(!class_exists('WUBE'))update_option('jp_experience',!empty($p['experience'])?1:0);
 update_option('jp_setup_state','complete');
 wp_safe_redirect(jp_url('overview').'&done=1');exit;
});

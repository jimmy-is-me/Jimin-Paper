<?php
defined('ABSPATH')||exit;
function jp_brand($k){
 $defaults=['name'=>(string)get_option('blogname',''),'tag'=>'所有筆記','about'=>(string)get_option('blogdescription',''),'credit'=>0];
 $saved=get_option('jp_identity',[]);
 return (is_array($saved)?($saved[$k]??null):null)??($defaults[$k]??'');
}
function jp_has_author_identity(){
 $saved=get_option('jp_identity',[]);
 return (is_array($saved)&&(!empty($saved['name'])||!empty($saved['about'])))||get_theme_mod('jp_avatar');
}
function jp_image($id,$size=36){
 if(!$id)return false;
 $url=wp_get_attachment_image_url($id,'thumbnail');
 if(!$url)return false;
 echo '<img src="'.esc_url($url).'" width="'.$size.'" height="'.$size.'" style="object-fit:contain;border-radius:6px" alt="">';return true;
}
function jp_cat_icon($c){
 $id=get_term_meta($c->term_id,'jp_image',true);
 if(!jp_image($id,21))jmp_icon(get_term_meta($c->term_id,'jp_symbol',true)?:$c->slug);
}
function jp_tab(){return sanitize_key($_GET['tab']??'brand');}
function jp_url($tab){return admin_url('themes.php?page=jp-paper&tab='.$tab);}
add_action('admin_enqueue_scripts',function($hook){
 if($hook!=='appearance_page_jp-paper')return;
 wp_enqueue_media();
 if(jp_experience_enabled()&&jp_tab()==='read')JP_Experience::admin_assets('settings_page_wu-blog-experience');
 wp_enqueue_style('jp-studio',get_template_directory_uri().'/studio.css',[],'2.4.3');
 wp_enqueue_script('jp-studio',get_template_directory_uri().'/studio.js',['jquery'],'2.4.3',true);
});
function jp_studio(){
 $tab=jp_tab();
 echo '<div class="wrap" id="jp-studio"><header><small>WUMETAX　 /　 PAPER 2.4.3</small><h1>Jimin Paper</h1><a href="'.esc_url(home_url('/')).'" target="_blank">查看網站 ↗</a></header><nav>';
 foreach(['brand'=>'網站與關於我','icons'=>'分類圖示','read'=>'閱讀與探索','display'=>'文章外觀與動畫','widgets'=>'側欄小工具','ads'=>'廣告與版位','extensions'=>'擴充管理'] as $k=>$v)
 echo '<a '.($tab===$k?'aria-current="page"':'').' href="'.esc_url(jp_url($k)).'">'.$v.'</a>';
 echo '</nav>';settings_errors();
 if(isset($_GET['done']))echo '<p role="status">已儲存變更。</p>';
 if($tab==='ads')jp_ads_panel();
 elseif($tab==='extensions')jp_extensions();
 elseif($tab==='display')jp_display_panel();
 elseif($tab==='widgets'){
 echo '<section class="card"><h2>側欄與頁尾</h2><p>桌機與手機共用 paper-tools。從下方開啟 WordPress 編輯器，依需求加入自訂 HTML、聯盟行銷或其他小工具；未設定時不顯示推廣內容。建議使用響應式寬度。固定寬度的 iframe 會自動縮放。</p><a class="button" href="'.esc_url(admin_url('widgets.php')).'">編輯小工具 ↗</a></section>';
 }elseif($tab==='read'){
 if(jp_experience_enabled())JP_Experience::admin();
 else echo '<p>請先在擴充管理啟用內建 Blog Experience。若使用獨立版，請由該外掛管理。</p>';
 }else{
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="jp_identity">';
 wp_nonce_field('jp_identity');
 if($tab==='icons'){
 echo '<input type="hidden" name="icons" value="1"><div class="card"><h2>分類圖示</h2><p>自訂圖片優先，移除後會顯示選取的圖示。建議透明正方形 PNG 或 WebP。</p>';
 foreach(get_categories(['hide_empty'=>false]) as $c){
 $id=$c->term_id;
 echo '<div class="jp-category"><strong>'.esc_html($c->name).'</strong><select aria-label="分類圖示" name="symbol['.$id.']">';
 foreach([''=>'依分類代稱','travel'=>'指南針','journal'=>'愛心','research'=>'燒瓶','reviews'=>'筆記','book'=>'書籍','folder'=>'資料夾'] as $key=>$name)
 echo '<option value="'.$key.'" '.selected(get_term_meta($id,'jp_symbol',true),$key,false).'>'.$name.'</option>';
 echo '</select>';jp_picker("images[$id]",get_term_meta($id,'jp_image',true));echo '</div>';
 }
 echo '</div>';
 }else{
 echo '<section class="card"><h2>網站識別</h2><p>網站標題和網站圖示會同步修改 WordPress 全站設定。未設定關於我時，沿用網站名稱與網站說明。</p>';
 foreach(['title'=>'網站標題','tag'=>'桌面頁首短標題','name'=>'關於我顯示名稱'] as $k=>$v)
 echo '<label>'.$v.'<input required type="text" name="'.$k.'" value="'.esc_attr($k==='title'?get_option('blogname'):jp_brand($k)).'"></label>';
 echo '<label>關於我 · 點擊側欄作者時顯示<textarea name="about" rows="5">'.esc_textarea(jp_brand('about')).'</textarea></label><label><input type="checkbox" name="credit" value="1"'.checked(jp_brand('credit'),1,false).'> 在頁尾顯示 Powered by Wumetax（預設關閉）</label></section><section class="card"><h2>網站圖片</h2><p>建議使用正方形圖片，未指定時使用通用圖示。</p>';
 foreach(['logo'=>'側欄 Logo','site_icon'=>'Favicon · 建議 512 × 512','avatar'=>'關於我頭像'] as $k=>$v){
 echo '<h3>'.$v.'</h3>';jp_picker($k,$k==='site_icon'?get_option($k):get_theme_mod('jp_'.$k));
 }
 echo '</section>';
 }
 submit_button('儲存本頁設定');echo '</form>';
 }
 echo '</div>';
}
function jp_picker($name,$id){
 echo '<div class="jp-picker"><input type="hidden" name="'.esc_attr($name).'" value="'.absint($id).'"><span>';jp_image($id,48);
 echo '</span><button type="button" class="button">選擇圖片</button><button type="button" class="button-link">移除</button></div>';
}
function jp_checked_image($value){$id=absint($value);return wp_attachment_is_image($id)?$id:0;}
add_action('admin_post_jp_identity',function(){
 if(!current_user_can('manage_options')||!current_user_can('edit_theme_options'))wp_die('權限不足');
 check_admin_referer('jp_identity');
 $p=wp_unslash($_POST);
 if(isset($p['icons'])){
 foreach($p['symbol']??[] as $id=>$key){
 $id=absint($id);if(!current_user_can('edit_term',$id)||!term_exists($id,'category'))continue;
 update_term_meta($id,'jp_symbol',in_array($key,['travel','journal','research','reviews','book','folder'],true)?$key:'');
 if(isset($p['images'][$id]))update_term_meta($id,'jp_image',jp_checked_image($p['images'][$id]));
 }
 }else{
 $title=sanitize_text_field($p['title']??'');if(!$title)wp_die('請填入網站標題');
 update_option('blogname',$title);
 update_option('jp_identity',['name'=>sanitize_text_field($p['name']),'tag'=>sanitize_text_field($p['tag']),'about'=>sanitize_textarea_field($p['about']??''),'credit'=>isset($p['credit'])&&$p['credit']==='1'?1:0]);
 foreach(['logo','avatar'] as $k)if(isset($p[$k]))set_theme_mod('jp_'.$k,jp_checked_image($p[$k]));
 if(isset($p['site_icon']))update_option('site_icon',jp_checked_image($p['site_icon']));
 }
 wp_safe_redirect(jp_url(isset($p['icons'])?'icons':'brand').'&done=1');exit;
});

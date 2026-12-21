<?php
defined('ABSPATH') || exit;

/** Visual preferences are independent of ads, identity and Blog Experience settings. */
add_action('init',function(){
 register_block_style('core/group',['name'=>'jp-callout','label'=>'Paper 提示框','inline_style'=>'.wp-block-group.is-style-jp-callout{border-left:3px solid #999;padding:16px 20px;background:rgba(127,127,127,.08);border-radius:0 8px 8px 0}']);
});
function jp_display_defaults(){
 return ['home'=>'mixed','archive'=>'list','dock'=>'auto','motion'=>1,'resume'=>1,'layout_switch'=>1,'toc_h3'=>1];
}
function jp_display_options(){
 $saved=get_option('jp_display_options',[]);
 return wp_parse_args(is_array($saved)?$saved:[],jp_display_defaults());
}
function jp_display($key){return jp_display_options()[$key]??null;}
function jp_layouts(){return ['mixed'=>'混合式','cards'=>'圖片卡片','list'=>'橫式列表','text'=>'純文字'];}
function jp_current_layout(){
 $layout=jp_display(is_home()?'home':'archive');
 return isset(jp_layouts()[$layout])?$layout:'list';
}
add_action('admin_post_jp_display',function(){
 if(!current_user_can('manage_options')||!current_user_can('edit_theme_options'))wp_die('權限不足');
 check_admin_referer('jp_display');
 $p=wp_unslash($_POST);$out=jp_display_defaults();
 foreach(['home','archive'] as $key){
  if(is_string($p[$key]??null)&&isset(jp_layouts()[$p[$key]]))$out[$key]=$p[$key];
 }
 if(in_array($p['dock']??null,['auto','fixed','off'],true))$out['dock']=$p['dock'];
 foreach(['motion','resume','layout_switch','toc_h3'] as $key)$out[$key]=isset($p[$key])&&$p[$key]==='1'?1:0;
 update_option('jp_display_options',$out);
 wp_safe_redirect(jp_url('display').'&done=1');exit;
});
function jp_display_panel(){
 $o=jp_display_options();
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="jp_display">';
 wp_nonce_field('jp_display');
 echo '<section class="card"><h2>文章卡片</h2><p>混合式首篇為重點卡片，其餘以兩欄顯示；手機自動調整。純文字不顯示封面。訪客可自行切換版型，偏好只保存在自己的瀏覽器。</p>';
 foreach(['home'=>'首頁預設排列','archive'=>'分類、搜尋與其他列表預設排列'] as $key=>$label){
  echo '<label>'.esc_html($label).' <select name="'.esc_attr($key).'">';
  foreach(jp_layouts() as $v=>$name)echo '<option value="'.esc_attr($v).'"'.selected($o[$key],$v,false).'>'.esc_html($name).'</option>';
  echo '</select></label>';
 }
 echo '<label><input type="checkbox" name="layout_switch" value="1"'.checked($o['layout_switch'],1,false).'> 允許訪客切換文章排列</label>';
 echo '<label><input type="checkbox" name="resume" value="1"'.checked($o['resume'],1,false).'> 首頁顯示繼續閱讀（需啟用 Blog Experience 的閱讀歷史）</label></section>';
 echo '<section class="card"><h2>閱讀工具列與目錄</h2><label>工具列 <select name="dock">';
 foreach(['auto'=>'自動收合','fixed'=>'固定展開','off'=>'關閉底部工具列'] as $v=>$label)echo '<option value="'.esc_attr($v).'"'.selected($o['dock'],$v,false).'>'.esc_html($label).'</option>';
 echo '</select></label><p>自動模式向下閱讀時收成小按鈕，向上閱讀或點擊時重新展開；朗讀中維持控制鍵。關閉時仍保留頁首文章目錄。</p>';
 echo '<label><input type="checkbox" name="toc_h3" value="1"'.checked($o['toc_h3'],1,false).'> 目錄顯示 H3 次標題</label></section>';
 echo '<section class="card"><h2>動畫效果</h2><label><input type="checkbox" name="motion" value="1"'.checked($o['motion'],1,false).'> 啟用卡片、圖片和閱讀面板微動畫</label><p>始終尊重裝置的減少動態效果偏好。</p></section>';
 submit_button('儲存本頁設定');echo '</form>';
}
add_filter('body_class',function($classes){
 $classes[]='jp-dock-'.(in_array(jp_display('dock'),['auto','fixed','off'],true)?jp_display('dock'):'auto');
 if(!jp_display('motion'))$classes[]='jp-no-motion';
 return $classes;
});
add_action('wp_enqueue_scripts',function(){
 wp_enqueue_style('jp-presentation',get_theme_file_uri('presentation.css'),['jimin-paper'],'2.5.0');
 $config=['motion'=>(bool)jp_display('motion'),'tocH3'=>(bool)jp_display('toc_h3'),'mode'=>jp_appearance('mode'),'size'=>jp_appearance('size')];
 wp_add_inline_script('jimin-paper','window.JPDisplay='.wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');
},100);
function jp_layout_switch(){
 if(!jp_display('layout_switch')||!have_posts())return;
 echo '<label class="jp-layout-switch" hidden>排列方式 <select aria-label="文章排列方式">';
 foreach(jp_layouts() as $key=>$name)echo '<option value="'.esc_attr($key).'"'.selected(jp_current_layout(),$key,false).'>'.esc_html($name).'</option>';
 echo '</select></label>';
}
function jp_resume_placeholder(){
 if(!is_home()||is_paged()||!jp_display('resume'))return;
 echo '<aside class="jp-home-resume" aria-label="繼續閱讀" hidden></aside>';
}
/** A series always uses the existing paper_series field; only public posts qualify. */
function jp_series_posts($post){
 static $cache=[];
 if(!$post||$post->post_type!=='post'||$post->post_status!=='publish'||$post->post_password!=='')return [];
 if(isset($cache[$post->ID]))return $cache[$post->ID];
 $series=get_post_meta($post->ID,'paper_series',true);
 if(!is_string($series)||trim($series)==='')return $cache[$post->ID]=[];
 return $cache[$post->ID]=get_posts(['post_type'=>'post','post_status'=>'publish','has_password'=>false,'meta_key'=>'paper_series','meta_value'=>$series,'numberposts'=>50,'orderby'=>['date'=>'ASC','ID'=>'ASC'],'suppress_filters'=>false]);
}
function jp_series_navigation($post){
 $items=jp_series_posts($post);
 if(count($items)<2)return;
 $series=get_post_meta($post->ID,'paper_series',true);
 echo '<section class="jp-series" aria-label="系列文章"><h2>'.esc_html($series).'</h2><p>'.count($items).' 篇系列筆記</p><ol>';
 foreach($items as $item){
  echo '<li>';
  if($item->ID===$post->ID)echo '<span aria-current="page">'.esc_html(get_the_title($item)).' <small>目前閱讀</small></span>';
  else echo '<a href="'.esc_url(get_permalink($item)).'">'.esc_html(get_the_title($item)).' <span aria-hidden="true">↗</span></a>';
  echo '</li>';
 }
 echo '</ol></section>';
}
/** Related posts only share a category or tag; series members are linked separately. */
function jp_related_posts($post){
 if(!$post||$post->post_type!=='post'||$post->post_status!=='publish'||$post->post_password!=='')return '';
 $tags=wp_get_post_tags($post->ID,['fields'=>'ids']);$cats=wp_get_post_categories($post->ID);
 $tax=[];
 if(!is_wp_error($tags)&&$tags)$tax[]=['taxonomy'=>'post_tag','field'=>'term_id','terms'=>$tags];
 if(!is_wp_error($cats)&&$cats)$tax[]=['taxonomy'=>'category','field'=>'term_id','terms'=>$cats];
 if(!$tax)return '';
 $exclude=array_merge([$post->ID],wp_list_pluck(jp_series_posts($post),'ID'));
 $items=get_posts(['post_type'=>'post','post_status'=>'publish','has_password'=>false,'post__not_in'=>array_unique($exclude),'numberposts'=>3,'ignore_sticky_posts'=>true,'tax_query'=>array_merge(['relation'=>'OR'],$tax),'suppress_filters'=>false]);
 if(!$items)return '';
 $html='<section class="jp-related" aria-label="延伸閱讀"><h2>讀完這篇，接著看看</h2><div class="jp-related-grid">';
 foreach($items as $item){
  $image=get_the_post_thumbnail($item,'medium',['loading'=>'lazy','alt'=>'']);
  $category=implode(' · ',wp_list_pluck(get_the_category($item->ID),'name'));
  $html.='<a class="jp-related-card" href="'.esc_url(get_permalink($item)).'">'.($image?'<span class="jp-related-photo">'.$image.'</span>':'').'<span class="jp-related-copy"><small>'.esc_html($category?:get_the_date('Y.m.d',$item)).'</small><strong>'.esc_html(get_the_title($item)).'</strong><span class="jp-related-arrow" aria-hidden="true">↗</span></span></a>';
 }
 return $html.'</div></section>';
}

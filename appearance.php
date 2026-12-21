<?php
defined('ABSPATH') || exit;

function jp_appearance_presets(){
 return [
  'classic'=>['label'=>'Paper Classic · 黑白簡約','paper'=>'#fafafa','card'=>'#ffffff','ink'=>'#18181b','accent'=>'#18181b','font'=>'current'],
  'editorial'=>['label'=>'Editorial · 編輯專欄','paper'=>'#f5f3ef','card'=>'#ffffff','ink'=>'#29241e','accent'=>'#805330','font'=>'serif'],
  'minimal'=>['label'=>'Minimal · 純粹閱讀','paper'=>'#ffffff','card'=>'#ffffff','ink'=>'#18181b','accent'=>'#454545','font'=>'system'],
  'gallery'=>['label'=>'Gallery · 圖像誌','paper'=>'#f3f4f6','card'=>'#ffffff','ink'=>'#1f2937','accent'=>'#455b78','font'=>'current'],
  'knowledge'=>['label'=>'Knowledge · 知識筆記','paper'=>'#f4f6f8','card'=>'#ffffff','ink'=>'#1c2734','accent'=>'#305a8b','font'=>'system'],
  'warm'=>['label'=>'Warm Paper · 暖色紙張','paper'=>'#faf4e8','card'=>'#fffaf1','ink'=>'#42362b','accent'=>'#8b593c','font'=>'current']
 ];
}
function jp_appearance_defaults(){
 return ['preset'=>'classic','mode'=>'light','font'=>'preset','accent'=>'','paper'=>'','card'=>'','ink'=>'','radius'=>14,'width'=>980,'reader'=>720,'size'=>18,'timeline'=>1];
}
function jp_appearance_fonts(){return ['preset'=>'依照風格預設','current'=>'沿用原本字型設定','huninn'=>'jf open 粉圓','system'=>'系統黑體','serif'=>'明體／襯線'];}
function jp_appearance_modes(){return ['light'=>'淺色','dark'=>'深色','auto'=>'跟隨裝置'];}
function jp_sanitize_appearance($raw){
 $raw=is_array($raw)?$raw:[];$out=jp_appearance_defaults();
 foreach(['preset'=>jp_appearance_presets(),'font'=>jp_appearance_fonts(),'mode'=>jp_appearance_modes()] as $k=>$choices){
  if(is_string($raw[$k]??null)&&isset($choices[$raw[$k]]))$out[$k]=$raw[$k];
 }
 foreach(['accent','paper','card','ink'] as $k){
  $hex=is_string($raw[$k]??null)?sanitize_hex_color(trim($raw[$k])):'';
  $out[$k]=$hex?:'';
 }
 foreach(['radius'=>[0,28],'width'=>[760,1320],'reader'=>[520,920],'size'=>[16,24]] as $k=>$range){
  if(isset($raw[$k])&&is_numeric($raw[$k]))$out[$k]=max($range[0],min($range[1],(int)$raw[$k]));
 }
 $out['timeline']=!empty($raw['timeline'])?1:0;
 return $out;
}
function jp_appearance_options(){
 $saved=get_option('jp_appearance_options',[]);
 return jp_sanitize_appearance(wp_parse_args(is_array($saved)?$saved:[],jp_appearance_defaults()));
}
function jp_appearance($key){return jp_appearance_options()[$key]??null;}
function jp_luminance($hex){
 $hex=ltrim($hex,'#');if(strlen($hex)===3)$hex=$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
 $rgb=array_map(function($v){$v=hexdec($v)/255;return $v<=.04045?$v/12.92:pow(($v+.055)/1.055,2.4);},str_split($hex,2));
 return .2126*$rgb[0]+.7152*$rgb[1]+.0722*$rgb[2];
}
function jp_contrast($a,$b){
 $x=jp_luminance($a);$y=jp_luminance($b);return (max($x,$y)+.05)/(min($x,$y)+.05);
}
function jp_accent_fg($a){return jp_contrast($a,'#000000')>=jp_contrast($a,'#ffffff')?'#000000':'#ffffff';}
function jp_appearance_palette($o){
 $base=jp_appearance_presets()[$o['preset']];$p=$base;
 foreach(['paper','card','ink','accent'] as $k)if($o[$k]!=='')$p[$k]=$o[$k];
 // Preserve legible text on both surfaces, including custom light-mode palettes.
 if(min(jp_contrast($p['ink'],$p['paper']),jp_contrast($p['ink'],$p['card']))<4.5){
  $candidates=[$base['ink'],'#18181b','#ffffff'];$found=false;
  foreach($candidates as $ink)if(min(jp_contrast($ink,$p['paper']),jp_contrast($ink,$p['card']))>=4.5){$p['ink']=$ink;$found=true;break;}
  if(!$found)foreach(['paper','card','ink'] as $k)$p[$k]=$base[$k];
 }
 $p['font']=$o['font']==='preset'?$base['font']:$o['font'];
 return $p;
}
add_filter('body_class',function($classes){
 $o=jp_appearance_options();$p=jp_appearance_palette($o);$classes[]='jp-style-'.$o['preset'];$classes[]='jp-font-'.$p['font'];
 return $classes;
},20);
add_action('wp_enqueue_scripts',function(){
 $o=jp_appearance_options();$p=jp_appearance_palette($o);
 wp_enqueue_style('jp-appearance',get_theme_file_uri('appearance.css'),['jp-presentation'],'2.5.0');
 $css=':root{--jp-radius:'.$o['radius'].'px;--jp-content-width:'.$o['width'].'px;--jp-reader-width:'.$o['reader'].'px;--jp-reading-size:'.$o['size'].'px;}';
 $css.=':root:not([data-paper=dark]){--paper:'.$p['paper'].';--card:'.$p['card'].';--ink:'.$p['ink'].';--muted:color-mix(in srgb,var(--ink) 73%,var(--paper));--line:color-mix(in srgb,var(--ink) 12%,var(--card));--tint:color-mix(in srgb,var(--ink) 5%,var(--paper));--jp-accent:'.$p['accent'].';--jp-accent-fg:'.jp_accent_fg($p['accent']).';}';
 wp_add_inline_style('jp-appearance',$css);
},110);
add_action('wp_head',function(){
 // Set the initial mode before the page is painted; browser choices remain local.
 $mode=jp_appearance('mode');
 echo '<script>(function(){var m='.wp_json_encode($mode).';try{var s=localStorage.getItem("paper-mode");if(s==="light"||s==="dark")m=s;}catch(e){}document.documentElement.dataset.paper=m==="auto"?(matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light"):m;})();</script>'."\n";
},1);
function jp_select_field($name,$label,$choices,$value){
 echo '<label>'.esc_html($label).'<select name="'.esc_attr($name).'">';
 foreach($choices as $k=>$v)echo '<option value="'.esc_attr($k).'"'.selected($value,$k,false).'>'.esc_html($v).'</option>';
 echo '</select></label>';
}
function jp_preset_choices(){
 $choices=[];foreach(jp_appearance_presets() as $key=>$preset)$choices[$key]=$preset['label'];
 return $choices;
}
function jp_appearance_fields($o,$compact=false){
 echo '<div class="jp-admin-fields">';
 jp_select_field('preset','外觀風格',jp_preset_choices(),$o['preset']);
 jp_select_field('font','全站字型',jp_appearance_fonts(),$o['font']);
 jp_select_field('mode','預設深淺色',jp_appearance_modes(),$o['mode']);
 if(!$compact){
  foreach(['accent'=>'強調色','paper'=>'背景色','card'=>'卡片底色','ink'=>'文字色'] as $key=>$label){
   echo '<label>'.esc_html($label).'<span class="jp-color-field"><input type="color" data-jp-color-for="'.esc_attr($key).'" value="#000000" aria-label="'.esc_attr($label).' 選色"><input class="jp-color-code" type="text" name="'.esc_attr($key).'" aria-label="'.esc_attr($label).' 十六進位色碼" value="'.esc_attr($o[$key]).'" pattern="#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})" placeholder="留空使用風格色彩"></span></label>';
  }
  foreach(['radius'=>['圓角（px）',0,28],'width'=>['列表最大寬度（px）',760,1320],'reader'=>['內文最大寬度（px）',520,920],'size'=>['預設閱讀字級（px）',16,24]] as $key=>$v){
   echo '<label>'.esc_html($v[0]).'<input required type="number" name="'.esc_attr($key).'" min="'.$v[1].'" max="'.$v[2].'" value="'.absint($o[$key]).'"></label>';
  }
 }
 echo '</div>';
}
function jp_appearance_preview($o){
 $p=jp_appearance_palette($o);
 echo '<div class="jp-style-preview" data-jp-preview data-values="'.esc_attr(wp_json_encode($o)).'" data-presets="'.esc_attr(wp_json_encode(jp_appearance_presets())).'" style="--preview-paper:'.esc_attr($p['paper']).';--preview-card:'.esc_attr($p['card']).';--preview-ink:'.esc_attr($p['ink']).';--preview-accent:'.esc_attr($p['accent']).';--preview-fg:'.esc_attr(jp_accent_fg($p['accent'])).';--preview-radius:'.absint($o['radius']).'px"><div class="jp-preview-head"><b>'.esc_html(get_bloginfo('name')).'</b><span>所有筆記</span></div><div class="jp-preview-card"><small>研究筆記 · 文章示範</small><h3>在日常中留下值得記錄的事</h3><p>閱讀、整理想法，發現新的觀點。建立自己的筆記空間。</p><span class="jp-preview-button">閱讀全文 ↗</span></div></div>';
}
function jp_appearance_panel(){
 $o=jp_appearance_options();
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="jp_appearance">';
 wp_nonce_field('jp_appearance');
 echo '<section class="card"><h2>全站外觀</h2><p>選擇風格後可個別調整色彩。留空使用風格預設色。低對比文字會使用可閱讀的替代色，必要時回復風格背景；深色模式保留獨立配色。</p><div class="jp-appearance-grid"><div>';
 jp_appearance_fields($o);echo '</div>';jp_appearance_preview($o);echo '</div></section>';
 echo '<section class="card"><h2>文章時間軸</h2><label class="jp-check"><input type="checkbox" name="timeline" value="1"'.checked($o['timeline'],1,false).'> 在側欄顯示文章時間軸</label><p>依年份與月份排列公開、非密碼保護的文章，可分頁瀏覽。</p>';
 if($o['timeline'])echo '<a class="button" href="'.esc_url(jp_timeline_url()).'" target="_blank" rel="noopener">預覽時間軸 ↗</a>';
 echo '</section>';submit_button('儲存全站外觀');echo '</form>';
}
add_action('admin_post_jp_appearance',function(){
 if(!current_user_can('manage_options')||!current_user_can('edit_theme_options'))wp_die('權限不足');
 check_admin_referer('jp_appearance');
 update_option('jp_appearance_options',jp_sanitize_appearance(wp_unslash($_POST)));
 wp_safe_redirect(jp_url('appearance').'&done=1');exit;
});

<?php
defined('ABSPATH') || exit;
function jp_opt($key,$default=''){return get_option('jp_paper_options',[])[$key]??$default;}
function jp_slots(){return ['list'=>'列表間隔','start'=>'文章開頭','mid'=>'第二個 H2 章節後','end'=>'文章結尾','sidebar'=>'側欄','foot'=>'頁尾','manual'=>'手動 [jp_ad]'];}
add_action('admin_init',function(){
 register_setting('jp_paper','jp_paper_options',['sanitize_callback'=>function($raw){
  $o=[];
  foreach(['favorite','ads','auto','txt','banner','bridge','mobile','desktop','guest'] as $k)$o[$k]=!empty($raw[$k]);
  $o['publisher']=preg_match('/^ca-pub-\d{16}$/D',$raw['publisher']??'')?$raw['publisher']:'';
  foreach(['image','link'] as $k)$o[$k]=esc_url_raw($raw[$k]??'',['https']);
  foreach(['limit','interval','min'] as $k)$o[$k]=absint($raw[$k]??0);
  foreach(['exclude','cats'] as $k)$o[$k]=implode(',',wp_parse_id_list($raw[$k]??''));
  foreach(jp_slots() as $k=>$label)if(isset($raw['mode_'.$k])&&$raw['mode_'.$k]!=='unit')$raw[$k]=$raw['mode_'.$k]==='banner'?'banner':'';
  foreach(jp_slots() as $k=>$label)$o[$k]=preg_match('/^(?:\d{1,20}|banner)$/D',$raw[$k]??'')?$raw[$k]:'';
  return $o;
 }]);
});
function jp_ads_panel(){
 echo '<div class="wrap"><h1>Paper 廣告與文章</h1><form action="options.php" method="post">';
 settings_fields('jp_paper');
 echo '<section class="card"><h2>文章與收益設定</h2>';
 foreach(['favorite'=>'顯示 Google 偏好來源（請先確認收錄資格）','ads'=>'啟用廣告（僅公開文章與列表）','desktop'=>'桌面顯示','mobile'=>'手機顯示','guest'=>'僅訪客','bridge'=>'等待 Toolbox 廣告同意訊號，未知時不載入','auto'=>'載入 AdSense 自動廣告（版位及裝置由 Google 管理）','txt'=>'啟用虛擬 ads.txt（僅限網域根目錄，實體檔優先）','banner'=>'允許聯盟圖片廣告'] as $k=>$label)
 echo '<p><label><input type="checkbox" name="jp_paper_options['.$k.']" value="1" '.checked(jp_opt($k,in_array($k,['desktop','mobile','bridge','guest'])),true,false).'>'.$label.'</label></p>';
 echo '</section><section class="card"><h2>先選擇廣告來源</h2><p>尚未申請廣告？保持「啟用廣告」關閉即可。如有自行安裝的廣告或聯盟行銷小工具，可繼續透過 WordPress 小工具管理；主題不提供任何預設推廣連結。</p><p>AdSense 請從廣告程式碼複製 data-ad-client 至發布商欄位。使用自動廣告時可將下方手動版位全部停用。聯盟圖片只需開啟允許聯盟圖片並填入圖片及目的網址。</p><p>若勾選等待同意，Toolbox 未提供同意訊號時不會顯示。管理員與預覽頁無廣告，請使用登出視窗測試。</p>';
 $examples=['publisher'=>'ca-pub-1234567890123456','image'=>'https://example.com/banner.webp','link'=>'https://example.com/offer','limit'=>'建議 2～3，最高 10，0 關閉手動廣告','min'=>'例如 1500，較短的文章略過','interval'=>'建議 5，最少每 2 篇','exclude'=>'例如 17,35，留空不排除','cats'=>'例如 1,7，留空不排除'];
 foreach(['publisher'=>'ca-pub- 加 16 位數','image'=>'聯盟圖片 HTTPS','link'=>'聯盟網址 HTTPS','limit'=>'每頁手動廣告上限','min'=>'文章最低字元','interval'=>'列表每幾篇','exclude'=>'排除文章 ID（逗號）','cats'=>'排除分類 ID（逗號）'] as $k=>$label)
 echo '<p><label>'.$label.'<br><input class="regular-text" placeholder="'.esc_attr($examples[$k]).'" name="jp_paper_options['.$k.']" value="'.esc_attr(jp_opt($k,['limit'=>3,'min'=>800,'interval'=>5][$k]??'')).'"></label><small>'.esc_html($examples[$k]).'</small></p>';
 echo '</section><section class="card"><h2>手動版位</h2><p>AdSense 單元請填 data-ad-slot 的純數字，例如 1234567890。聯盟圖片共用上方素材。手動版位可在文章插入短碼 [jp_ad]。</p>';
 foreach(jp_slots() as $k=>$label){
 $v=jp_opt($k);
 echo '<label>'.$label.'　<select data-slot-choice name="jp_paper_options[mode_'.$k.']"><option value="">停用</option><option value="banner" '.selected($v,'banner',false).'>聯盟圖片</option><option value="unit" '.selected(is_numeric($v),true,false).'>AdSense 單元</option></select><input type="text" pattern="[0-9]{1,20}" name="jp_paper_options['.$k.']" placeholder="廣告單元 ID" value="'.esc_attr(is_numeric($v)?$v:'').'"></label>';
 }
 echo '</section>';submit_button();echo '</form></div>';
}
add_action('template_redirect',function(){
 if(!jp_opt('txt')||!jp_opt('publisher')||is_multisite()||wp_parse_url(home_url('/'),PHP_URL_PATH)!=='/'||wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)!=='/ads.txt'||file_exists(ABSPATH.'ads.txt'))return;
 status_header(200);header('Content-Type: text/plain; charset=utf-8');
 echo 'google.com, '.substr(jp_opt('publisher'),3).", DIRECT, f08c47fec0942fa0\n";exit;
},1);
function jp_can_ads(){
 if(!jp_opt('ads')||is_admin()||is_feed()||is_preview()||is_customize_preview()||is_search()||is_404()||wp_doing_ajax()||defined('REST_REQUEST')||current_user_can('manage_options')||(jp_opt('guest')&&is_user_logged_in()))return false;
 $cats=wp_parse_id_list(jp_opt('cats'));
 if(is_category())return !in_array(get_queried_object_id(),$cats,true);
 if(is_home())return true;
 $p=get_queried_object();
 return is_singular('post')&&$p instanceof WP_Post&&$p->post_status==='publish'&&$p->post_password===''&&!in_array($p->ID,wp_parse_id_list(jp_opt('exclude')),true)&&!array_intersect($cats,wp_get_post_categories($p->ID))&&preg_match_all('/./us',wp_strip_all_tags($p->post_content))>=jp_opt('min',800);
}
function jp_ad_html($key){
 static $total=0;
 global $wp_query;
 $slot=jp_opt($key);
 if(!$slot||!jp_can_ads()||$total>=min(10,jp_opt('limit',3)))return '';
 if($key==='list'&&(($wp_query->current_post+1)%max(2,jp_opt('interval',5))||post_password_required()||in_array(get_the_ID(),wp_parse_id_list(jp_opt('exclude')),true)||array_intersect(wp_parse_id_list(jp_opt('cats')),wp_get_post_categories())))return '';
 if($slot==='banner'){
  if(!jp_opt('banner')||!jp_opt('image')||!jp_opt('link'))return '';
  $html='<a href="'.esc_url(jp_opt('link')).'" rel="sponsored nofollow noopener" target="_blank"><img alt="合作推廣" data-jp-src="'.esc_url(jp_opt('image')).'"></a>';
 }else{
  if(!jp_opt('publisher'))return '';
  $html='<ins class="adsbygoogle" style="display:block" data-ad-client="'.esc_attr(jp_opt('publisher')).'" data-ad-slot="'.esc_attr($slot).'" data-ad-format="auto" data-full-width-responsive="true"></ins>';
 }
 $total++;
 return '<aside class="jp-ad" hidden><small>廣告</small>'.$html.'</aside>';
}
function jp_ad($key){echo jp_ad_html($key);}
add_shortcode('jp_ad',function(){return is_singular('post')&&in_the_loop()&&is_main_query()?jp_ad_html('manual'):'';});
add_filter('the_content',function($html){
 if(!jp_opt('mid')||!is_singular('post')||!in_the_loop()||!is_main_query()||!jp_can_ads())return $html;
 $blocks=parse_blocks(get_post()->post_content);
 $heads=0;
 foreach($blocks as $b){
  if($b['blockName']!=='core/heading'||($b['attrs']['level']??2)!=2||++$heads!==3)continue;
  $tag=trim($b['innerHTML']);
  if($tag&&substr_count($html,$tag)===1)$html=str_replace($tag,jp_ad_html('mid').$tag,$html);
  break;
 }
 return $html;
},12);
add_action('wp_footer',function(){
 if(!jp_can_ads())return;
 $config=['desktop'=>jp_opt('desktop'),'mobile'=>jp_opt('mobile'),'bridge'=>jp_opt('bridge',true),'auto'=>jp_opt('auto'),'publisher'=>jp_opt('publisher')];
 ?>
<script>
(()=>{
 const c=<?php echo wp_json_encode($config,JSON_HEX_TAG); ?>;
 let granted=window.wutmAdsConsent===true,loaded=false;
 function run(){
  if(c.bridge&&!granted)return;
  if(!(matchMedia('(max-width:759px)').matches?c.mobile:c.desktop))return;
  const units=[...document.querySelectorAll('.jp-ad')];
  const network=c.publisher&&(c.auto||units.some(x=>x.querySelector('ins')));
  if(network&&!loaded&&!document.querySelector('script[src*="/adsbygoogle.js"]')){
   const s=document.createElement('script');s.async=true;s.crossOrigin='anonymous';
   s.src='https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='+c.publisher;
   document.head.append(s);loaded=true;
  }
  units.forEach(x=>{
   x.hidden=false;
   if(x.dataset.sent)return;
   const img=x.querySelector('img');
   if(img)img.src=img.dataset.jpSrc;
   else if(network&&!x.querySelector('ins').hasAttribute('data-adsbygoogle-status'))(window.adsbygoogle=window.adsbygoogle||[]).push({});
   x.dataset.sent='1';
  });
 }
 addEventListener('wutm:ads-consent',e=>{
  granted=e.detail?.granted===true;
  if(c.bridge&&!granted){document.querySelectorAll('.jp-ad').forEach(x=>x.hidden=true);if(loaded){loaded=false;location.reload()}}else run();
 });
 run();
})();
</script>
<?php
},40);

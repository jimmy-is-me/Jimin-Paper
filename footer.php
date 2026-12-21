<?php dynamic_sidebar("paper-foot"); jp_ad("foot"); ?>
<footer id="jp-foot"><small>© <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?></small><?php if(has_nav_menu('jp-footer'))wp_nav_menu(['theme_location'=>'jp-footer','container'=>'nav','container_class'=>'jp-footer-nav','container_aria_label'=>'頁尾選單','menu_class'=>'jp-footer-menu','depth'=>1,'fallback_cb'=>false]); ?><a href="https://wumetax.com/" target="_blank" rel="noopener"><em>Powered by Wumetax</em></a><a href="#jp-start">回到頂端 ↑</a></footer></div>
<?php wp_footer(); ?></body></html>

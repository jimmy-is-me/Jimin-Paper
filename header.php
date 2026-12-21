<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="screen-reader-text" href="#notes">跳至內容</a>
<?php $home=esc_url(home_url('/')); ?>
<div id="jp-start"></div><div id="jp-shade" hidden></div>
<aside id="jp-side" aria-label="筆記導覽">
<div class="jp-row"><a class="jp-brand" href="<?php echo $home; ?>"><?php if(!jp_image(get_theme_mod('jp_logo'))): ?><b><?php jmp_icon('book'); ?></b><?php endif; ?><span class="jp-brand-title"><?php bloginfo('name'); ?></span></a><button class="jp-mobile" id="jp-hide" aria-label="關閉選單"><?php jmp_icon('close'); ?></button></div>
<div class="paper-scroll"><nav aria-label="主要選單">
<button data-open="jp-find"><?php jmp_icon('search'); ?>搜尋筆記<kbd>Ctrl K</kbd></button>
<a <?php if(is_home()&&!jp_is_timeline()) echo 'aria-current="page"'; ?> href="<?php echo $home; ?>"><?php jmp_icon('book'); ?>所有筆記<small><?php echo (int)wp_count_posts('post')->publish; ?></small></a>
<?php if(jp_appearance('timeline')): ?><a <?php if(jp_is_timeline())echo 'aria-current="page"'; ?> href="<?php echo esc_url(jp_timeline_url()); ?>"><?php jmp_icon('timeline'); ?>文章時間軸</a><?php endif; ?>
<h2>筆記分類</h2>
<?php foreach(jmp_terms() as $c): if($c->slug==='uncategorized' && !$c->count) continue; ?>
<a <?php if(is_category($c->term_id)) echo 'aria-current="page"'; ?> href="<?php echo esc_url(get_category_link($c)); ?>"><?php jp_cat_icon($c); echo esc_html(jmp_name($c)); ?><small><?php echo (int)$c->count; ?></small></a>
<?php endforeach; if(has_nav_menu('journal')) wp_nav_menu(['theme_location'=>'journal','container'=>false,'depth'=>1]); ?>
</nav>
<?php $sidebar_ad=jp_ad_html('sidebar'); if($sidebar_ad!==''||is_active_sidebar('paper-tools')): ?>
<div class="paper-widgets">
<?php echo $sidebar_ad; dynamic_sidebar('paper-tools'); ?>
</div>
<?php endif; ?>
</div>
<button class="jp-user" data-open="jp-about"><?php if(!jp_image(get_theme_mod('jp_avatar'))): ?><i><?php jmp_icon('user'); ?></i><?php endif; ?><span><?php echo esc_html(jp_brand('name')); ?><small><?php echo esc_html(jp_has_author_identity()?'關於我':'關於本站'); ?></small></span><span>↗</span></button>
</aside>
<div class="jp-work">
<header class="jp-head jp-row">
<button id="jp-menu" class="jp-mobile" aria-label="開啟選單" aria-controls="jp-side" aria-expanded="false"><?php jmp_icon('menu'); ?></button>
<a href="<?php echo $home; ?>" class="jp-crumb"><?php if(is_singular()): ?>← 所有筆記<?php else: ?><span class="jp-desktop-name"><?php echo esc_html(jp_brand('tag')); ?></span><span class="jp-phone-name"><?php bloginfo('name'); ?></span><?php endif; ?></a>
<div class="jp-tools">
<?php if(is_singular()): ?><button id="jp-list" data-open="jp-toc" hidden><?php jmp_icon('toc'); ?>目錄</button><button id="jp-share" aria-label="分享文章"><?php jmp_icon('share'); ?></button><?php endif; ?>
<button data-open="jp-find" aria-label="開啟搜尋"><?php jmp_icon('search'); ?></button>
<button id="jp-mode" aria-label="切換深淺色"><?php jmp_icon('mode'); ?></button>
</div><div id="jp-progress"></div></header>
<dialog id="jp-find" aria-labelledby="searchtitle"><div class="jp-row"><strong id="searchtitle">搜尋筆記</strong><button data-close aria-label="關閉搜尋"><?php jmp_icon('close'); ?></button></div>
<?php get_search_form(); ?><small>只搜尋文章　·　Enter 搜尋，Esc 關閉</small></dialog>
<dialog id="jp-about"><div class="jp-row"><strong><?php echo esc_html(jp_brand('name')); ?></strong><button data-close aria-label="關閉"><?php jmp_icon('close'); ?></button></div><?php if(jp_brand('about')!==''): ?><p><?php echo nl2br(esc_html(jp_brand('about'))); ?></p><?php endif; ?></dialog>
<dialog id="jp-toc" aria-labelledby="jp-toc-title"><div class="jp-row"><strong id="jp-toc-title">文章目錄</strong><button data-close aria-label="關閉目錄"><?php jmp_icon('close'); ?></button></div><nav aria-label="文章章節"></nav></dialog>
<div id="jp-notice" role="status"></div>


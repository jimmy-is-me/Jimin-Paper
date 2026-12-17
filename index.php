<?php get_header(); ?>
<main id="notes">
<?php if(is_singular() && have_posts()): the_post(); ?>
<article class="jp-read">
<h1><?php the_title(); ?></h1>
<?php if(is_single()){jmp_meta();if(!post_password_required()) echo "<small>最後更新 ".esc_html(get_the_modified_date())."</small>";} jp_ad("start"); ?>
<?php if(has_post_thumbnail() && !post_password_required()) the_post_thumbnail('large',['class'=>'jp-cover']); ?>
<div class="jp-body"><?php the_content(); wp_link_pages(); ?></div>
<?php jp_ad("end"); jp_bio();dynamic_sidebar("paper-end"); the_tags('<p>＃','　＃','</p>'); the_post_navigation(); if(comments_open() || get_comments_number()) comments_template(); ?>
</article>
<div class="jp-bar" aria-label="閱讀工具" role="group">
<button id="jp-minus" aria-label="縮小字級">A−</button>
<button id="jp-size" title="按一下還原預設字級" aria-live="polite">字級 18 px</button>
<button id="jp-plus" aria-label="放大字級">A+</button>
<button id="jp-play" hidden><?php jmp_icon('play'); ?><span>朗讀</span></button>
<button id="jp-stop" hidden aria-label="停止朗讀">■</button>
<a href="#jp-start" aria-label="回到頂端"><?php jmp_icon('up'); ?></a></div>
<?php else:
$selected=(int)get_query_var('cat');
$old=isset($_GET['oldest']) && $_GET['oldest']==='1'; ?>
<div class="jp-top">
<div><small class="jp-kicker">JIMMY’S NOTEBOOK</small>
<h1><?php if(is_404()) echo '找不到這一頁'; elseif(is_search()) echo get_search_query()?'搜尋「'.esc_html(get_search_query(false)).'」':'搜尋結果'; elseif(is_category()) echo esc_html(jmp_name(get_queried_object())); elseif(is_archive()) the_archive_title(); else echo '所有筆記'; ?></h1></div>
<?php if(is_home()||is_category()||is_search()): ?>
<nav class="paper-order" aria-label="文章排序">
<?php foreach([0=>'最新',1=>'最早'] as $order=>$label): ?>
<a href="<?php echo paper_filter_url($selected,$order); ?>" <?php if((int)$old===$order) echo 'aria-current="true"'; ?>><?php echo esc_html($label); ?></a>
<?php endforeach; ?>
</nav><?php endif; ?></div>
<?php if(is_home()||is_category()||is_search()): ?>
<nav class="paper-cats" aria-label="篩選分類">
<a href="<?php echo paper_filter_url(0,$old); ?>" <?php if(!$selected) echo 'aria-current="page"'; ?>>全部</a>
<?php foreach(jmp_terms() as $c): ?>
<a href="<?php echo paper_filter_url($c->term_id,$old); ?>" <?php if($selected===$c->term_id) echo 'aria-current="page"'; ?>><i></i><?php echo esc_html(jmp_name($c)); ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<?php dynamic_sidebar("paper-before"); ?>
<section aria-label="文章列表">
<?php if(!have_posts()): ?><div class="jp-empty"><h2><?php echo is_search()?'找不到符合的文章':'這裡還沒有筆記'; ?></h2><a href="<?php echo esc_url(home_url('/')); ?>">回到所有筆記 →</a></div><?php endif; ?>
<?php while(have_posts()): the_post(); ?>
<article class="jp-entry">
<div><?php jmp_meta(); ?><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
<p><?php echo esc_html(wp_html_excerpt(wp_strip_all_tags(get_the_excerpt()),120,'…')); ?></p>
<a class="jp-more" href="<?php the_permalink(); ?>">閱讀全文　↗</a></div>
<?php if(has_post_thumbnail() && !post_password_required()): ?><a class="jp-photo" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>"><?php the_post_thumbnail('large'); ?></a><?php endif; ?>
</article>
<?php jp_ad("list"); endwhile; the_posts_pagination(); dynamic_sidebar("paper-after"); ?></section>
<?php endif; ?></main>
<?php get_footer(); ?>

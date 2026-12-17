<?php if(post_password_required()) return; ?>
<section id="comments"><h2>留言</h2><?php if(have_comments()){ echo '<ol>'; wp_list_comments(['avatar_size'=>36]); echo '</ol>'; the_comments_pagination(); } comment_form(); ?></section>

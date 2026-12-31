<article id="post-<?php the_ID(); ?>" <?php post_class('article-default'); ?>>
    <div class="post-inner">
        <?php industras_post_thumbnail('post-thumbnail', true); ?>
        <div class="post-content">
            <?php
            /**
             * Functions hooked in to industras_loop_post action.
             *
             * @see industras_post_header          - 15
             * @see industras_post_content         - 30
             */
            do_action('industras_loop_post');
            ?>
        </div>
    </div>
</article><!-- #post-## -->
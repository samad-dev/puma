<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<?php
	/**
	 * Functions hooked in to industras_page action
	 *
	 * @see industras_page_header          - 10
	 * @see industras_page_content         - 20
	 *
	 */
	do_action( 'industras_page' );
	?>
</article><!-- #post-## -->

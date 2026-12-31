<?php
/**
 * =================================================
 * Hook industras_page
 * =================================================
 */
add_action('industras_page', 'industras_page_header', 10);
add_action('industras_page', 'industras_page_content', 20);

/**
 * =================================================
 * Hook industras_single_post_top
 * =================================================
 */

/**
 * =================================================
 * Hook industras_single_post
 * =================================================
 */
add_action('industras_single_post', 'industras_post_thumbnail', 10);
add_action('industras_single_post', 'industras_post_header', 15);
add_action('industras_single_post', 'industras_post_content', 30);

/**
 * =================================================
 * Hook industras_single_post_bottom
 * =================================================
 */
add_action('industras_single_post_bottom', 'industras_post_taxonomy', 5);
add_action('industras_single_post_bottom', 'industras_post_nav', 10);
add_action('industras_single_post_bottom', 'industras_single_author', 15);
add_action('industras_single_post_bottom', 'industras_display_comments', 20);

/**
 * =================================================
 * Hook industras_loop_post
 * =================================================
 */
add_action('industras_loop_post', 'industras_post_header', 15);
add_action('industras_loop_post', 'industras_post_content', 30);

/**
 * =================================================
 * Hook industras_after_container
 * =================================================
 */
add_action('industras_after_container', 'industras_output_related_products', 20);

/**
 * =================================================
 * Hook industras_footer
 * =================================================
 */
add_action('industras_footer', 'industras_footer_default', 20);

/**
 * =================================================
 * Hook industras_after_footer
 * =================================================
 */

/**
 * =================================================
 * Hook wp_footer
 * =================================================
 */
add_action('wp_footer', 'industras_template_account_dropdown', 1);
add_action('wp_footer', 'industras_mobile_nav', 1);

/**
 * =================================================
 * Hook wp_head
 * =================================================
 */
add_action('wp_head', 'industras_pingback_header', 1);

/**
 * =================================================
 * Hook industras_before_header
 * =================================================
 */

/**
 * =================================================
 * Hook industras_before_content
 * =================================================
 */

/**
 * =================================================
 * Hook industras_before_container
 * =================================================
 */
add_action('industras_before_container', 'industras_archive_blog_top', 10);

/**
 * =================================================
 * Hook industras_content_top
 * =================================================
 */

/**
 * =================================================
 * Hook industras_post_content_before
 * =================================================
 */

/**
 * =================================================
 * Hook industras_post_content_after
 * =================================================
 */

/**
 * =================================================
 * Hook industras_sidebar
 * =================================================
 */
add_action('industras_sidebar', 'industras_get_sidebar', 10);

/**
 * =================================================
 * Hook industras_loop_before
 * =================================================
 */

/**
 * =================================================
 * Hook industras_loop_after
 * =================================================
 */
add_action('industras_loop_after', 'industras_paging_nav', 10);

/**
 * =================================================
 * Hook industras_page_after
 * =================================================
 */
add_action('industras_page_after', 'industras_display_comments', 10);

/**
 * =================================================
 * Hook industras_woocommerce_list_item_title
 * =================================================
 */

/**
 * =================================================
 * Hook industras_woocommerce_list_item_content
 * =================================================
 */

/**
 * =================================================
 * Hook industras_woocommerce_before_shop_loop_item
 * =================================================
 */

/**
 * =================================================
 * Hook industras_woocommerce_before_shop_loop_item_image
 * =================================================
 */

/**
 * =================================================
 * Hook industras_woocommerce_shop_loop_item_caption
 * =================================================
 */

/**
 * =================================================
 * Hook industras_woocommerce_after_shop_loop_item
 * =================================================
 */

/**
 * =================================================
 * Hook industras_product_list_start
 * =================================================
 */

/**
 * =================================================
 * Hook industras_product_list_image
 * =================================================
 */

/**
 * =================================================
 * Hook industras_product_list_content
 * =================================================
 */

/**
 * =================================================
 * Hook industras_product_list_end
 * =================================================
 */

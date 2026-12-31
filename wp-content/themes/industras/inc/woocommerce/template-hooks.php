<?php
/**
 * =================================================
 * Hook industras_page
 * =================================================
 */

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

/**
 * =================================================
 * Hook industras_single_post_bottom
 * =================================================
 */

/**
 * =================================================
 * Hook industras_loop_post
 * =================================================
 */

/**
 * =================================================
 * Hook industras_after_container
 * =================================================
 */

/**
 * =================================================
 * Hook industras_footer
 * =================================================
 */

/**
 * =================================================
 * Hook industras_after_footer
 * =================================================
 */
add_action('industras_after_footer', 'industras_sticky_single_add_to_cart', 999);

/**
 * =================================================
 * Hook wp_footer
 * =================================================
 */
add_action('wp_footer', 'industras_render_woocommerce_shop_canvas', 1);

/**
 * =================================================
 * Hook wp_head
 * =================================================
 */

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

/**
 * =================================================
 * Hook industras_content_top
 * =================================================
 */
add_action('industras_content_top', 'industras_shop_messages', 10);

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

/**
 * =================================================
 * Hook industras_page_after
 * =================================================
 */

/**
 * =================================================
 * Hook industras_woocommerce_list_item_title
 * =================================================
 */
add_action('industras_woocommerce_list_item_title', 'industras_product_label', 5);
add_action('industras_woocommerce_list_item_title', 'industras_woocommerce_product_list_image', 10);

/**
 * =================================================
 * Hook industras_woocommerce_list_item_content
 * =================================================
 */
add_action('industras_woocommerce_list_item_content', 'woocommerce_template_loop_product_title', 10);
add_action('industras_woocommerce_list_item_content', 'industras_woocommerce_get_product_description', 15);
add_action('industras_woocommerce_list_item_content', 'woocommerce_template_loop_rating', 15);
add_action('industras_woocommerce_list_item_content', 'woocommerce_template_loop_price', 20);
add_action('industras_woocommerce_list_item_content', 'industras_stock_label', 25);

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
add_action('industras_woocommerce_before_shop_loop_item_image', 'industras_product_label', 10);
add_action('industras_woocommerce_before_shop_loop_item_image', 'woocommerce_template_loop_product_thumbnail', 15);
add_action('industras_woocommerce_before_shop_loop_item_image', 'industras_woocommerce_product_loop_action_start', 20);
add_action('industras_woocommerce_before_shop_loop_item_image', 'industras_quickview_button', 30);
add_action('industras_woocommerce_before_shop_loop_item_image', 'industras_woocommerce_product_loop_action_close', 40);
add_action('industras_woocommerce_before_shop_loop_item_image', 'industras_single__quantity_cart', 50);

/**
 * =================================================
 * Hook industras_woocommerce_shop_loop_item_caption
 * =================================================
 */
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_woocommerce_get_product_category', 5);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_single__rating_brands', 10);
add_action('industras_woocommerce_shop_loop_item_caption', 'woocommerce_template_loop_product_title', 15);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_woocommerce_get_product_description', 20);
add_action('industras_woocommerce_shop_loop_item_caption', 'woocommerce_template_loop_price', 30);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_single_product_extra_label', 25);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_woocommerce_product_loop_action_start', 30);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_wishlist_button', 30);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_quickview_button', 30);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_compare_button', 30);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_woocommerce_product_loop_action_close', 30);
add_action('industras_woocommerce_shop_loop_item_caption', 'industras_single__quantity_cart', 35);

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
add_action('industras_product_list_image', 'industras_woocommerce_product_list_image', 10);

/**
 * =================================================
 * Hook industras_product_list_content
 * =================================================
 */
add_action('industras_product_list_content', 'woocommerce_template_loop_rating', 10);
add_action('industras_product_list_content', 'woocommerce_template_loop_product_title', 10);
add_action('industras_product_list_content', 'industras_single_product_extra_label', 15);
add_action('industras_product_list_content', 'woocommerce_template_loop_price', 20);

/**
 * =================================================
 * Hook industras_product_list_end
 * =================================================
 */

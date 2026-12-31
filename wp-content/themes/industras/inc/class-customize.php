<?php
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('Industras_Customize')) {

    class Industras_Customize {


        public function __construct() {
            add_action('customize_register', array($this, 'customize_register'));
        }

        public function get_banner() {
            global $post;

            $options[''] = esc_html__('Select Banner', 'industras');
            if (!industras_is_elementor_activated()) {
                return;
            }
            $args = array(
                'post_type'      => 'elementor_library',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                's'              => 'Banner ',
                'order'          => 'ASC',
            );

            $query1 = new WP_Query($args);
            while ($query1->have_posts()) {
                $query1->the_post();
                $options[$post->post_name] = $post->post_title;
            }

            wp_reset_postdata();
            return $options;
        }

        public function get_page() {
            global $post;

            $options[''] = esc_html__('Select Page', 'industras');

            $args = array(
                'post_type'      => 'page',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            );

            $query1 = new WP_Query($args);
            while ($query1->have_posts()) {
                $query1->the_post();
                $options[$post->ID] = $post->post_title;
            }

            wp_reset_postdata();
            return $options;
        }

        private function get_top_blog_template() {
            global $post;

            $options[''] = esc_html__('Select Block', 'industras');
            if (!industras_is_elementor_activated()) {
                return;
            }
            $args = array(
                'post_type'      => 'elementor_library',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                's'              => 'Blog ',
                'order'          => 'ASC',
            );

            $query1 = new WP_Query($args);
            while ($query1->have_posts()) {
                $query1->the_post();
                $options[$post->post_name] = $post->post_title;
            }

            wp_reset_postdata();
            return $options;
        }
        
        public function get_cf7_forms() {
            $cf7               = get_posts('post_type="wpcf7_contact_form"&numberposts=-1');
            $contact_forms[''] = esc_html__('Please select form', 'industras');
            if ($cf7) {
                foreach ($cf7 as $cform) {
                    $hash = get_post_meta( $cform->ID, '_hash', true );
                    if ($hash) {
                        $contact_forms[$hash] = $cform->post_title;
                    }
                }
            } else {
                $contact_forms[0] = esc_html__('No contact forms found', 'industras');
            }

            wp_reset_postdata();
            return $contact_forms;
        }

        public function customize_register($wp_customize) {

            /**
             * Theme options.
             */
            require_once get_theme_file_path('inc/customize-control/editor.php');
            $this->init_industras_blog($wp_customize);
            $this->industras_register_theme_customizer($wp_customize);

            if (industras_is_woocommerce_activated()) {
                $this->init_woocommerce($wp_customize);
            }

            if (post_type_exists('service')) {
                $this->init_industras_service($wp_customize);
            }
            
            if (post_type_exists('project')) {
                $this->init_industras_project($wp_customize);
            }

            do_action('industras_customize_register', $wp_customize);
        }

        function industras_register_theme_customizer($wp_customize) {

        } // end industras_register_theme_customizer

        public function industras_active_callback_show_top_block($control) {
            $setting = $control->manager->get_setting( 'industras_options_show_top_blog' );
            $show = $setting->value();

            return $show === 'yes';
        }

        public function industras_active_callback_show_column($control) {
            $setting = $control->manager->get_setting( 'industras_options_blog_style' );
            $style = $setting->value();
            return $style === 'style-1';
        }

        public function industras_active_callback_show_sticky_post($control) {
            $setting = $control->manager->get_setting( 'industras_options_show_sticky' );
            $show = $setting->value();
            return $show === 'yes';
        }

        /**
         * @param $wp_customize WP_Customize_Manager
         *
         * @return void
         */
        public function init_industras_blog($wp_customize) {

            $wp_customize->add_panel('industras_blog', array(
                'title' => esc_html__('Blog', 'industras'),
            ));

            // =========================================
            // Blog Archive
            // =========================================
            $wp_customize->add_section('industras_blog_archive', array(
                'title'      => esc_html__('Archive', 'industras'),
                'panel'      => 'industras_blog',
                'capability' => 'edit_theme_options',
            ));

            if (industras_is_elementor_activated()) {
                $wp_customize->add_setting('industras_options_show_top_blog', array(
                    'type'              => 'option',
                    'default'           => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ));
    
                $wp_customize->add_control('industras_options_show_top_blog', array(
                    'section' => 'industras_blog_archive',
                    'label'   => esc_html__('Show Top Block', 'industras'),
                    'type'    => 'select',
                    'choices' => [
                        'no' => esc_html__('No', 'industras'),
                        'yes' => esc_html__('Yes', 'industras'),
                    ]
                ));

                $wp_customize->add_setting('industras_options_top_blog_template', array(
                    'type'              => 'option',
                    'default'           => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ));

                $wp_customize->add_control('industras_options_top_blog_template', array(
                    'section'     => 'industras_blog_archive',
                    'label'       => esc_html__('Choose Block', 'industras'),
                    'type'        => 'select',
                    'description' => __('Block will take templates name prefix is "Blog"', 'industras'),
                    'choices'     => $this->get_top_blog_template(),
                    'active_callback' => [$this, 'industras_active_callback_show_top_block'],
                ));
            }

            $wp_customize->add_setting('industras_options_exclude_sticky', array(
                'type'              => 'option',
                'default'           => 'no',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_exclude_sticky', array(
                'section' => 'industras_blog_archive',
                'label'   => esc_html__('Exclude Sticky Post', 'industras'),
                'type'    => 'select',
                'choices' => [
                    'no' => esc_html__('No', 'industras'),
                    'yes' => esc_html__('Yes', 'industras'),
                ]
            ));

            $wp_customize->add_setting('industras_options_blog_sidebar', array(
                'type'              => 'option',
                'default'           => 'left',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_sidebar', array(
                'section' => 'industras_blog_archive',
                'label'   => esc_html__('Sidebar Position', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'none'  => esc_html__('None', 'industras'),
                    'left'  => esc_html__('Left', 'industras'),
                    'right' => esc_html__('Right', 'industras'),
                ),
            ));

            $wp_customize->add_setting('industras_options_blog_style', array(
                'type'              => 'option',
                'default'           => 'standard',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_style', array(
                'section' => 'industras_blog_archive',
                'label'   => esc_html__('Blog style', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'standard' => esc_html__('Blog Standard', 'industras'),
                    'list'     => esc_html__('Blog List', 'industras'),
                    'style-1'  => esc_html__('Blog Grid', 'industras'),
                ),
            ));

            $wp_customize->add_setting('industras_options_blog_columns', array(
                'type'              => 'option',
                'default'           => 3,
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_columns', array(
                'section' => 'industras_blog_archive',
                'label'   => esc_html__('Colunms', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    1 => esc_html__('1', 'industras'),
                    2 => esc_html__('2', 'industras'),
                    3 => esc_html__('3', 'industras'),
                    4 => esc_html__('4', 'industras'),
                ),
                'active_callback' => [$this, 'industras_active_callback_show_column'],
            ));

            $wp_customize->add_setting('industras_options_blog_columns_laptop', array(
                'type'              => 'option',
                'default'           => 3,
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_columns_laptop', array(
                'section' => 'industras_blog_archive',
                'label'   => esc_html__('Colunms Laptop', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    1 => esc_html__('1', 'industras'),
                    2 => esc_html__('2', 'industras'),
                    3 => esc_html__('3', 'industras'),
                    4 => esc_html__('4', 'industras'),
                ),
                'active_callback' => [$this, 'industras_active_callback_show_column'],
            ));

            $wp_customize->add_setting('industras_options_blog_columns_tablet', array(
                'type'              => 'option',
                'default'           => 2,
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_columns_tablet', array(
                'section' => 'industras_blog_archive',
                'label'   => esc_html__('Colunms Tablet', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    1 => esc_html__('1', 'industras'),
                    2 => esc_html__('2', 'industras'),
                    3 => esc_html__('3', 'industras'),
                    4 => esc_html__('4', 'industras'),
                ),
                'active_callback' => [$this, 'industras_active_callback_show_column'],
            ));

            $wp_customize->add_setting('industras_options_blog_columns_mobile', array(
                'type'              => 'option',
                'default'           => 1,
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_columns_mobile', array(
                'section' => 'industras_blog_archive',
                'label'   => esc_html__('Colunms Mobile', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    1 => esc_html__('1', 'industras'),
                    2 => esc_html__('2', 'industras'),
                    3 => esc_html__('3', 'industras'),
                    4 => esc_html__('4', 'industras'),
                ),
                'active_callback' => [$this, 'industras_active_callback_show_column'],
            ));

            // $wp_customize->add_setting('industras_options_number_sticky', array(
            //     'type'              => 'option',
            //     'default'           => 1,
            //     'transport'         => 'postMessage',
            //     'sanitize_callback' => 'absint',
            // ));

            // $wp_customize->add_control('industras_options_number_sticky', array(
            //     'section' => 'industras_blog_archive',
            //     'label'   => esc_html__('Number Sticky Posts', 'industras'),
            //     'type'    => 'number',
            //     'active_callback' => [$this, 'industras_active_callback_show_sticky_post'],
            // ));

            // =========================================
            // Blog Single
            // =========================================
            $wp_customize->add_section('industras_blog_single', array(
                'title'      => esc_html__('Singular', 'industras'),
                'panel'      => 'industras_blog',
                'capability' => 'edit_theme_options',
            ));

            $wp_customize->add_setting('industras_options_blog_single_sidebar', array(
                'type'              => 'option',
                'default'           => 'left',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_single_sidebar', array(
                'section' => 'industras_blog_single',
                'label'   => esc_html__('Sidebar Position', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'none'  => esc_html__('None', 'industras'),
                    'left'  => esc_html__('Left', 'industras'),
                    'right' => esc_html__('Right', 'industras'),
                ),
            ));
            
            $wp_customize->add_setting('industras_options_blog_single_style', array(
                'type'              => 'option',
                'default'           => '',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_blog_single_style', array(
                'section' => 'industras_blog_single',
                'label'   => esc_html__('Template style', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    ''  => esc_html__('Style 1', 'industras'),
                    '2'  => esc_html__('Style 2', 'industras'),
                ),
            ));
        }

        /**
         * @param $wp_customize WP_Customize_Manager
         *
         * @return void
         */


        public function init_woocommerce($wp_customize) {

            $wp_customize->add_panel('woocommerce', array(
                'title' => esc_html__('Woocommerce', 'industras'),
            ));

            $wp_customize->add_section('industras_woocommerce_archive', array(
                'title'      => esc_html__('Archive', 'industras'),
                'capability' => 'edit_theme_options',
                'panel'      => 'woocommerce',
                'priority'   => 1,
            ));

            if (industras_is_elementor_activated()) {
                $wp_customize->add_setting('industras_options_shop_banner', array(
                    'type'              => 'option',
                    'default'           => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ));

                $wp_customize->add_control('industras_options_shop_banner', array(
                    'section'     => 'industras_woocommerce_archive',
                    'label'       => esc_html__('Banner', 'industras'),
                    'type'        => 'select',
                    'description' => __('Banner will take templates name prefix is "Banner"', 'industras'),
                    'choices'     => $this->get_banner()
                ));

                $wp_customize->add_setting('industras_options_shop_banner_position', array(
                    'type'              => 'option',
                    'default'           => 'top',
                    'sanitize_callback' => 'sanitize_text_field',
                ));

                $wp_customize->add_control('industras_options_shop_banner_position', array(
                    'section' => 'industras_woocommerce_archive',
                    'label'   => esc_html__('Banner Position', 'industras'),
                    'type'    => 'select',
                    'choices' => array(
                        'top'     => __('Top Page', 'industras'),
                        'content' => __('Before Products', 'industras'),
                    ),
                ));

            }

            $wp_customize->add_setting('industras_options_woocommerce_archive_layout', array(
                'type'              => 'option',
                'default'           => 'default',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_woocommerce_archive_layout', array(
                'section' => 'industras_woocommerce_archive',
                'label'   => esc_html__('Layout Style', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'default'  => esc_html__('Sidebar', 'industras'),
                    'canvas'   => esc_html__('Canvas Filter', 'industras'),
                    'dropdown' => esc_html__('Dropdown Filter', 'industras'),
                    'drawing'  => esc_html__('Drawing Filter', 'industras'),
                ),
            ));

            $wp_customize->add_setting('industras_options_woocommerce_archive_sidebar', array(
                'type'              => 'option',
                'default'           => 'left',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_woocommerce_archive_sidebar', array(
                'section' => 'industras_woocommerce_archive',
                'label'   => esc_html__('Sidebar Position', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'left'  => esc_html__('Left', 'industras'),
                    'right' => esc_html__('Right', 'industras'),

                ),
            ));

            $wp_customize->add_setting('industras_options_woocommerce_shop_pagination', array(
                'type'              => 'option',
                'default'           => 'default',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_woocommerce_shop_pagination', array(
                'section' => 'industras_woocommerce_archive',
                'label'   => esc_html__('Products pagination', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'default'  => esc_html__('Pagination', 'industras'),
                    'more-btn' => esc_html__('Load More', 'industras'),
                    'infinit'  => esc_html__('Infinit Scroll', 'industras'),
                ),
            ));

            // =========================================
            // Single Product
            // =========================================

            $wp_customize->add_section('industras_woocommerce_single', array(
                'title'      => esc_html__('Singular', 'industras'),
                'capability' => 'edit_theme_options',
                'panel'      => 'woocommerce',
                'priority'   => 1,
            ));

            $wp_customize->add_setting('industras_options_wocommerce_single_style', array(
                'type'              => 'option',
                'default'           => '',
                'transport'         => 'refresh',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_wocommerce_single_style', array(
                'section' => 'industras_woocommerce_single',
                'label'   => esc_html__('Single Style', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    '1' => esc_html__('Default', 'industras'),
                    '2' => esc_html__('With Background', 'industras'),
                ),
            ));

            $wp_customize->add_setting('industras_options_wocommerce_single_sidebar', array(
                'type'              => 'option',
                'default'           => '',
                'transport'         => 'refresh',
                'sanitize_callback' => 'sanitize_text_field',
            ));
            
            $wp_customize->add_control('industras_options_wocommerce_single_sidebar', array(
                'section' => 'industras_woocommerce_single',
                'label'   => esc_html__('Single Sidebar', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    '' => esc_html__('Hidden', 'industras'),
                    'show' => esc_html__('Show Sidebar', 'industras'),
                ),
            ));

            $wp_customize->add_setting('industras_options_single_product_gallery_layout', array(
                'type'              => 'option',
                'default'           => 'horizontal',
                'transport'         => 'refresh',
                'sanitize_callback' => 'sanitize_text_field',
            ));
            $wp_customize->add_control('industras_options_single_product_gallery_layout', array(
                'section' => 'industras_woocommerce_single',
                'label'   => esc_html__('Gallery Style', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'horizontal'     => esc_html__('Bottom Thumbnail', 'industras'),
                    'vertical'       => esc_html__('Left Thumbnail', 'industras'),
                    'right_vertical' => esc_html__('Right Thumbnail', 'industras'),
                    'without-thumb'  => esc_html__('Without Thumbnail', 'industras'),
                    'gallery'        => esc_html__('Gallery Thumbnail', 'industras'),
                    'sticky'         => esc_html__('Sticky Content', 'industras'),
                ),
            ));

            $wp_customize->add_setting('industras_options_single_product_tab_layout', array(
                'type'              => 'option',
                'default'           => 'horizontal',
                'transport'         => 'refresh',
                'sanitize_callback' => 'sanitize_text_field',
            ));
            $wp_customize->add_control('industras_options_single_product_tab_layout', array(
                'section'     => 'industras_woocommerce_single',
                'label'       => esc_html__('Content In Tabs?', 'industras'),
                'description' => esc_html__('Show content in tabs or accordion .....?', 'industras'),
                'type'        => 'select',
                'choices'     => array(
                    'default'       => esc_html__('Default Tabs', 'industras'),
                    'vertical'      => esc_html__('Vertical Tabs', 'industras'),
                    'accordion'     => esc_html__('Accordion', 'industras'),
                    'expand'        => esc_html__('Expand all', 'industras'),
                ),
            ));

            $wp_customize->add_setting(
                'industras_options_single_security_logo',
                array(
                    /* translators: %s privacy policy page name and link */
                    'type'              => 'upload',
                    'sanitize_callback' => 'wp_kses_post',
                    'capability'        => 'edit_theme_options',
                    'transport'         => 'postMessage',
                )
            );

            $wp_customize->add_control(
                'industras_options_single_security_logo',
                array(

                    'label'    => esc_html__('Security logo', 'industras'),
                    'section'  => 'industras_woocommerce_single',
                    'settings' => 'industras_options_single_security_logo',
                    'context'    => '' ,
                    'priority'   => 30,
                )
            );

            $wp_customize->add_setting(
                'industras_options_single_product_content_meta',
                array(
                    /* translators: %s privacy policy page name and link */
                    'type'              => 'option',
                    'sanitize_callback' => 'wp_kses_post',
                    'capability'        => 'edit_theme_options',
                    'transport'         => 'postMessage',
                )
            );

            $wp_customize->add_control(new Industras_Customize_Control_Editor($wp_customize, 'industras_options_single_product_content_meta', array(
                'section' => 'industras_woocommerce_single',
                'label'   => esc_html__('Single extra description', 'industras'),
            )));
            
            $wp_customize->add_setting('industras_options_single_product_ask', array(
                'type'              => 'option',
                'default'           => '',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_single_product_ask', array(
                'section'     => 'industras_woocommerce_single',
                'label'       => esc_html__('Form asking question', 'industras'),
                'type'        => 'select',
                'choices'     => $this->get_cf7_forms()
            ));

            // =========================================
            // Product Item Reponsive
            // =========================================
            $wp_customize->add_setting('industras_options_wocommerce_row_laptop', array(
                'type'              => 'option',
                'default'           => 3,
                'transport'         => 'postMessage',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_wocommerce_row_laptop', array(
                'section' => 'woocommerce_product_catalog',
                'label'   => esc_html__('Products per row Laptop', 'industras'),
                'type'    => 'number',
            ));

            $wp_customize->add_setting('industras_options_wocommerce_row_tablet', array(
                'type'              => 'option',
                'default'           => 2,
                'transport'         => 'postMessage',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_wocommerce_row_tablet', array(
                'section' => 'woocommerce_product_catalog',
                'label'   => esc_html__('Products per row tablet', 'industras'),
                'type'    => 'number',
            ));

            $wp_customize->add_setting('industras_options_wocommerce_row_mobile', array(
                'type'              => 'option',
                'default'           => 1,
                'transport'         => 'postMessage',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_wocommerce_row_mobile', array(
                'section' => 'woocommerce_product_catalog',
                'label'   => esc_html__('Products per row mobile', 'industras'),
                'type'    => 'number',
            ));

            // =========================================
            // Product Item Reponsive List View
            // =========================================
            $wp_customize->add_setting('industras_options_wocommerce_column_list_view', array(
                'type'              => 'option',
                'default'           => 2,
                'transport'         => 'postMessage',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_wocommerce_column_list_view', array(
                'section' => 'woocommerce_product_catalog',
                'label'   => esc_html__('Products per row list view Laptop', 'industras'),
                'description' => esc_html__('The number of products in each row of the list view)', 'industras'),
                'type'    => 'number',
            ));

            // =========================================
            // Product
            // =========================================


            $wp_customize->add_section('industras_woocommerce_product', array(
                'title'      => esc_html__('Product Block', 'industras'),
                'capability' => 'edit_theme_options',
                'panel'      => 'woocommerce',
            ));
            $attribute_array      = [
                '' => esc_html__('None', 'industras')
            ];
            $attribute_taxonomies = wc_get_attribute_taxonomies();

            if (!empty($attribute_taxonomies)) {
                foreach ($attribute_taxonomies as $tax) {
                    if (taxonomy_exists(wc_attribute_taxonomy_name($tax->attribute_name))) {
                        $attribute_array[$tax->attribute_name] = $tax->attribute_label;
                    }
                }
            }

            $wp_customize->add_setting('industras_options_wocommerce_attribute', array(
                'type'              => 'option',
                'default'           => '',
                'transport'         => 'refresh',
                'sanitize_callback' => 'sanitize_text_field',
            ));
            $wp_customize->add_control('industras_options_wocommerce_attribute', array(
                'section' => 'industras_woocommerce_product',
                'label'   => esc_html__('Attributes Show', 'industras'),
                'type'    => 'select',
                'choices' => $attribute_array,
            ));

            $wp_customize->add_setting('industras_options_wocommerce_grid_list_layout', array(
                'type'              => 'option',
                'default'           => '',
                'transport'         => 'refresh',
                'sanitize_callback' => 'sanitize_text_field',
            ));

            $wp_customize->add_control('industras_options_wocommerce_grid_list_layout', array(
                'section' => 'industras_woocommerce_product',
                'label'   => esc_html__('Grid - List Layout', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    ''     => esc_html__('Grid', 'industras'),
                    'list' => esc_html__('List', 'industras'),
                ),
            ));

            $wp_customize->add_setting('industras_options_woocommerce_product_hover', array(
                'type'              => 'option',
                'default'           => 'none',
                'transport'         => 'refresh',
                'sanitize_callback' => 'sanitize_text_field',
            ));
            $wp_customize->add_control('industras_options_woocommerce_product_hover', array(
                'section' => 'industras_woocommerce_product',
                'label'   => esc_html__('Animation Image Hover', 'industras'),
                'type'    => 'select',
                'choices' => array(
                    'none'          => esc_html__('None', 'industras'),
                    'bottom-to-top' => esc_html__('Bottom to Top', 'industras'),
                    'top-to-bottom' => esc_html__('Top to Bottom', 'industras'),
                    'right-to-left' => esc_html__('Right to Left', 'industras'),
                    'left-to-right' => esc_html__('Left to Right', 'industras'),
                    'swap'          => esc_html__('Swap', 'industras'),
                    'fade'          => esc_html__('Fade', 'industras'),
                    'zoom-in'       => esc_html__('Zoom In', 'industras'),
                    'zoom-out'      => esc_html__('Zoom Out', 'industras'),
                ),
            ));
        }


        /**
         * @param $wp_customize WP_Customize_Manager
         *
         * @return void
         */
        public function init_industras_service($wp_customize) {

            $wp_customize->add_panel('industras_service', array(
                'title' => esc_html__('Service', 'industras'),
            ));

            $wp_customize->add_section('industras_service_archive', array(
                'title'      => esc_html__('Archive', 'industras'),
                'panel'      => 'industras_service',
                'capability' => 'edit_theme_options',
            ));

            $wp_customize->add_setting(
                'industras_options_service_page',
                array(
                    'default'    => industras_get_theme_option('service_page', ''),
                    'type'       => 'option',
                    'sanitize_callback' => 'sanitize_text_field'
                    // 'capability' => 'manage_options',
                )
            );
    
            $wp_customize->add_control(
                'industras_options_service_page',
                array(
                    'label'   => __( 'Choose service page', 'industras' ),
                    'section' => 'industras_service_archive',
                    'type'        => 'select',
                    'choices'     => $this->get_page()
                )
            );
            
            $wp_customize->add_section('industras_service_settings', array(
                'title'      => esc_html__('Settings', 'industras'),
                'panel'      => 'industras_service',
                'capability' => 'edit_theme_options',
            ));

            $wp_customize->add_setting(
                'industras_options_service_slug',
                array(
                    'default'    => industras_get_theme_option('service_slug', ''),
                    'type'       => 'option',
                    'sanitize_callback' => 'sanitize_title'
                    // 'capability' => 'manage_options',
                )
            );
    
            $wp_customize->add_control(
                'industras_options_service_slug',
                array(
                    'label'   => __( 'Service Slug', 'industras' ),
                    'section' => 'industras_service_settings',
                    'description' => __('After change the slug, If error 404 appears, please update <a target="_blank" href="'.admin_url('options-permalink.php').'">the permalinks</a> in the Settings page', 'industras'),
                )
            );
            
            $wp_customize->add_setting(
                'industras_options_service_label',
                array(
                    'default'    => industras_get_theme_option('service_label', ''),
                    'type'       => 'option',
                    'sanitize_callback' => 'sanitize_text_field'
                    // 'capability' => 'manage_options',
                )
            );
    
            $wp_customize->add_control(
                'industras_options_service_label',
                array(
                    'label'   => __( 'Service Label', 'industras' ),
                    'section' => 'industras_service_settings',
                )
            );
        }
        
        /**
         * @param $wp_customize WP_Customize_Manager
         *
         * @return void
         */
        public function init_industras_project($wp_customize) {

            $wp_customize->add_panel('industras_project', array(
                'title' => esc_html__('Project', 'industras'),
            ));

            $wp_customize->add_section('industras_project_archive', array(
                'title'      => esc_html__('Archive', 'industras'),
                'panel'      => 'industras_project',
                'capability' => 'edit_theme_options',
            ));

            $wp_customize->add_setting(
                'industras_options_project_page',
                array(
                    'default'    => industras_get_theme_option('project_page', ''),
                    'type'       => 'option',
                    'sanitize_callback' => 'sanitize_text_field'
                    // 'capability' => 'manage_options',
                )
            );
    
            $wp_customize->add_control(
                'industras_options_project_page',
                array(
                    'label'   => __( 'Choose project page', 'industras' ),
                    'section' => 'industras_project_archive',
                    'type'        => 'select',
                    'choices'     => $this->get_page()
                )
            );

            $wp_customize->add_section('industras_project_settings', array(
                'title'      => esc_html__('Settings', 'industras'),
                'panel'      => 'industras_project',
                'capability' => 'edit_theme_options',
            ));

            $wp_customize->add_setting(
                'industras_options_project_slug',
                array(
                    'default'    => industras_get_theme_option('project_slug', ''),
                    'type'       => 'option',
                    'sanitize_callback' => 'sanitize_title'
                    // 'capability' => 'manage_options',
                )
            );
    
            $wp_customize->add_control(
                'industras_options_project_slug',
                array(
                    'label'   => __( 'Project Slug', 'industras' ),
                    'section' => 'industras_project_settings',
                    'description' => __('After change the slug, If error 404 appears, please update <a target="_blank" href="'.admin_url('options-permalink.php').'">the permalinks</a> in the Settings page', 'industras'),
                )
            );
            
            $wp_customize->add_setting(
                'industras_options_project_label',
                array(
                    'default'    => industras_get_theme_option('project_label', ''),
                    'type'       => 'option',
                    'sanitize_callback' => 'sanitize_text_field'
                    // 'capability' => 'manage_options',
                )
            );
    
            $wp_customize->add_control(
                'industras_options_project_label',
                array(
                    'label'   => __( 'Project Label', 'industras' ),
                    'section' => 'industras_project_settings',
                )
            );
            
        }
    }
}
return new Industras_Customize();

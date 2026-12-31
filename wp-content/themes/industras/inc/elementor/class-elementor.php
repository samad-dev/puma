<?php


if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Industras_Elementor')) :

    /**
     * The Industras Elementor Integration class
     */
    class Industras_Elementor {
        private $suffix = '';

        public function __construct() {
            $this->suffix = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) ? '' : '.min';

            add_action('elementor/frontend/after_enqueue_scripts', [$this, 'register_auto_scripts_frontend']);
            add_action('elementor/init', array($this, 'add_category'));
            add_action('wp_enqueue_scripts', [$this, 'add_scripts'], 15);
            add_action('elementor/widgets/register', array($this, 'include_widgets'));
            add_action('elementor/frontend/after_enqueue_scripts', [$this, 'add_js']);

            // Custom Animation Scroll
            add_filter('elementor/controls/animations/additional_animations', [$this, 'add_animations_scroll']);

            // Elementor Fix Noitice WooCommerce
            add_action('elementor/editor/before_enqueue_scripts', array($this, 'woocommerce_fix_notice'));

            // Backend
            add_action('elementor/editor/after_enqueue_styles', [$this, 'add_style_editor'], 99);

            // Add Icon Custom
            add_action('elementor/icons_manager/native', [$this, 'add_icons_native']);
            add_action('elementor/controls/register', [$this, 'add_icons']);


            // Add Breakpoints
            add_action('wp_enqueue_scripts', 'industras_elementor_breakpoints', 9999);

            if (!industras_is_elementor_pro_activated()) {
                require trailingslashit(get_template_directory()) . 'inc/elementor/class-custom-css.php';
                require trailingslashit(get_template_directory()) . 'inc/elementor/class-section-sticky.php';
                if (is_admin()) {
                    add_action('manage_elementor_library_posts_columns', [$this, 'admin_columns_headers']);
                    add_action('manage_elementor_library_posts_custom_column', [$this, 'admin_columns_content'], 10, 2);
                }
            }

            add_filter('elementor/fonts/additional_fonts', [$this, 'additional_fonts']);

            if ( version_compare( ELEMENTOR_VERSION, '3.26.0', '>=' ) ) {
                add_action('wp_enqueue_scripts', function() {
                    wp_enqueue_style('e-swiper');
                }, -1);
            }

        }

        public function additional_fonts($fonts) {
            $fonts["Outfit"] = 'googlefonts';
            return $fonts;
        }

        public function admin_columns_headers($defaults) {
            $defaults['shortcode'] = esc_html__('Shortcode', 'industras');

            return $defaults;
        }

        public function admin_columns_content($column_name, $post_id) {
            if ('shortcode' === $column_name) {
                ob_start();
                ?>
                <input class="elementor-shortcode-input" type="text" readonly onfocus="this.select()" value="[hfe_template id='<?php echo esc_attr($post_id); ?>']"/>
                <?php
                ob_get_contents();
            }
        }

        public function add_js() {
            global $industras_version;
            wp_enqueue_script('industras-elementor-frontend', get_theme_file_uri('/assets/js/elementor-frontend.js'), [], $industras_version);
        }

        public function add_style_editor() {
            global $industras_version;
            wp_enqueue_style('industras-elementor-editor-icon', get_theme_file_uri('/assets/css/admin/elementor/icons.css'), [], $industras_version);
        }

        public function add_scripts() {
            global $industras_version;
            $suffix = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) ? '' : '.min';
            wp_enqueue_style('industras-elementor', get_template_directory_uri() . '/assets/css/base/elementor.css', '', $industras_version);
            wp_style_add_data('industras-elementor', 'rtl', 'replace');

            // Add Scripts
            wp_register_script('tweenmax', get_theme_file_uri('/assets/js/libs/TweenMax.min.js'), array('jquery'), '1.11.1');
            wp_enqueue_script('tweenmax');

            wp_register_script('industras-gsap', get_theme_file_uri('/assets/js/libs/gsap.min.js'), [], '3.11.4', true);
            wp_register_script('industras-scrolltrigger', get_theme_file_uri('/assets/js/libs/ScrollTrigger.min.js'), [], '3.11.4', true);
            wp_register_script('industras-scrollsmoother', get_theme_file_uri('/assets/js/libs/ScrollSmoother.min.js'), array('industras-gsap', 'industras-scrolltrigger'), '3.11.4', true);

            if(is_page_template('page-smoothscroll.php')) {
                wp_enqueue_script('industras-scrollsmoother');
            }

            if (industras_elementor_check_type('animated-bg-parallax')) {
                wp_enqueue_script('jquery-panr', get_theme_file_uri('/assets/js/libs/jquery-panr' . $suffix . '.js'), array('jquery'), '0.0.1');
            }
        }

        public function register_auto_scripts_frontend() {
            global $industras_version;
            wp_register_script('industras-elementor-banner-carousel', get_theme_file_uri('/assets/js/elementor/banner-carousel.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-brand', get_theme_file_uri('/assets/js/elementor/brand.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-countdown', get_theme_file_uri('/assets/js/elementor/countdown.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-image-before-after', get_theme_file_uri('/assets/js/elementor/image-before-after.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-image-carousel', get_theme_file_uri('/assets/js/elementor/image-carousel.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-image-gallery', get_theme_file_uri('/assets/js/elementor/image-gallery.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-image-hotspots', get_theme_file_uri('/assets/js/elementor/image-hotspots.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-info-canvas', get_theme_file_uri('/assets/js/elementor/info-canvas.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-link-showcase', get_theme_file_uri('/assets/js/elementor/link-showcase.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-posts-grid', get_theme_file_uri('/assets/js/elementor/posts-grid.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-process', get_theme_file_uri('/assets/js/elementor/process.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-product-categories', get_theme_file_uri('/assets/js/elementor/product-categories.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-products', get_theme_file_uri('/assets/js/elementor/products.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-project', get_theme_file_uri('/assets/js/elementor/project.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-service', get_theme_file_uri('/assets/js/elementor/service.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-slide-scrolling', get_theme_file_uri('/assets/js/elementor/slide-scrolling.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-team-box', get_theme_file_uri('/assets/js/elementor/team-box.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-testimonial', get_theme_file_uri('/assets/js/elementor/testimonial.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-text-carousel', get_theme_file_uri('/assets/js/elementor/text-carousel.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-text-scrolling', get_theme_file_uri('/assets/js/elementor/text-scrolling.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-timeline-slider', get_theme_file_uri('/assets/js/elementor/timeline-slider.js'), array('jquery','elementor-frontend'), $industras_version, true);
            wp_register_script('industras-elementor-video', get_theme_file_uri('/assets/js/elementor/video.js'), array('jquery','elementor-frontend'), $industras_version, true);
           
        }

        public function add_category() {
            Elementor\Plugin::instance()->elements_manager->add_category(
                'industras-addons',
                array(
                    'title' => esc_html__('Industras Addons', 'industras'),
                    'icon'  => 'fa fa-plug',
                ), 1);
        }

        public function add_animations_scroll($animations) {
            $animations['Industras Animation'] = [
                'opal-move-up'    => 'Move Up',
                'opal-move-down'  => 'Move Down',
                'opal-move-left'  => 'Move Left',
                'opal-move-right' => 'Move Right',
                'opal-flip'       => 'Flip',
                'opal-helix'      => 'Helix',
                'opal-scale-up'   => 'Scale',
                'opal-am-popup'   => 'Popup',
            ];

            return $animations;
        }

        /**
         * @param $widgets_manager Elementor\Widgets_Manager
         */
        public function include_widgets($widgets_manager) {
            require 'base_widgets.php';

            $files_custom = glob(get_theme_file_path('/inc/elementor/custom-widgets/*.php'));
            foreach ($files_custom as $file) {
                if (file_exists($file)) {
                    require_once $file;
                }
            }

            $files = glob(get_theme_file_path('/inc/elementor/widgets/*.php'));
            foreach ($files as $file) {
                if (file_exists($file)) {
                    require_once $file;
                }
            }
        }

        public function woocommerce_fix_notice() {
            if (industras_is_woocommerce_activated()) {
                remove_action('woocommerce_cart_is_empty', 'woocommerce_output_all_notices', 5);
                remove_action('woocommerce_shortcode_before_product_cat_loop', 'woocommerce_output_all_notices', 10);
                remove_action('woocommerce_before_shop_loop', 'woocommerce_output_all_notices', 10);
                remove_action('woocommerce_before_single_product', 'woocommerce_output_all_notices', 10);
                remove_action('woocommerce_before_cart', 'woocommerce_output_all_notices', 10);
                remove_action('woocommerce_before_checkout_form', 'woocommerce_output_all_notices', 10);
                remove_action('woocommerce_account_content', 'woocommerce_output_all_notices', 10);
                remove_action('woocommerce_before_customer_login_form', 'woocommerce_output_all_notices', 10);
            }
        }

        public function add_icons( $manager ) {
            $new_icons = json_decode( '{"industras-icon-3d-printer":"3d-printer","industras-icon-acc1":"acc1","industras-icon-acc2":"acc2","industras-icon-account":"account","industras-icon-ask":"ask","industras-icon-badge1":"badge1","industras-icon-breadcrumb":"breadcrumb","industras-icon-bullet-list-line":"bullet-list-line","industras-icon-check1":"check1","industras-icon-checked":"checked","industras-icon-circle-o":"circle-o","industras-icon-clock":"clock","industras-icon-connection":"connection","industras-icon-conveyor":"conveyor","industras-icon-copy":"copy","industras-icon-eco-car":"eco-car","industras-icon-eco-friendly":"eco-friendly","industras-icon-exp":"exp","industras-icon-factory":"factory","industras-icon-factory2":"factory2","industras-icon-filters":"filters","industras-icon-freeship":"freeship","industras-icon-happy":"happy","industras-icon-information1":"information1","industras-icon-instagram-o":"instagram-o","industras-icon-large-o":"large-o","industras-icon-linkedin-in":"linkedin-in","industras-icon-list-ul":"list-ul","industras-icon-machinery":"machinery","industras-icon-mail":"mail","industras-icon-management":"management","industras-icon-medal":"medal","industras-icon-menu-bar":"menu-bar","industras-icon-mountain":"mountain","industras-icon-movies":"movies","industras-icon-phone-call":"phone-call","industras-icon-phone":"phone","industras-icon-phone1":"phone1","industras-icon-phone2":"phone2","industras-icon-play-fill":"play-fill","industras-icon-play":"play","industras-icon-plus-m":"plus-m","industras-icon-post-on":"post-on","industras-icon-quote1":"quote1","industras-icon-quote2":"quote2","industras-icon-renewable-energy":"renewable-energy","industras-icon-reply-line":"reply-line","industras-icon-service1":"service1","industras-icon-setting":"setting","industras-icon-share-all":"share-all","industras-icon-share1":"share1","industras-icon-shopping-bag":"shopping-bag","industras-icon-shoppingcart-o":"shoppingcart-o","industras-icon-skill":"skill","industras-icon-sliders-v":"sliders-v","industras-icon-square-o":"square-o","industras-icon-start1":"start1","industras-icon-tags":"tags","industras-icon-th-large-o":"th-large-o","industras-icon-thunder":"thunder","industras-icon-two-line":"two-line","industras-icon-unchecked":"unchecked","industras-icon-worker":"worker","industras-icon-wrench":"wrench","industras-icon-360":"360","industras-icon-arrow-down":"arrow-down","industras-icon-arrow-left":"arrow-left","industras-icon-arrow-right":"arrow-right","industras-icon-arrow-up":"arrow-up","industras-icon-bars":"bars","industras-icon-bullet-list-line2":"bullet-list-line2","industras-icon-caret-down":"caret-down","industras-icon-caret-left":"caret-left","industras-icon-caret-right":"caret-right","industras-icon-caret-up":"caret-up","industras-icon-cart-1":"cart-1","industras-icon-cart-empty":"cart-empty","industras-icon-cart":"cart","industras-icon-Check-mark":"Check-mark","industras-icon-check-square":"check-square","industras-icon-chevron-down":"chevron-down","industras-icon-chevron-left":"chevron-left","industras-icon-chevron-right":"chevron-right","industras-icon-chevron-up":"chevron-up","industras-icon-circle":"circle","industras-icon-Clip-path-group":"Clip-path-group","industras-icon-cloud-download-alt":"cloud-download-alt","industras-icon-comment":"comment","industras-icon-comments":"comments","industras-icon-compare":"compare","industras-icon-credit-card":"credit-card","industras-icon-delivery-truck":"delivery-truck","industras-icon-dot-circle":"dot-circle","industras-icon-edit":"edit","industras-icon-envelope":"envelope","industras-icon-expand-alt":"expand-alt","industras-icon-external-link-alt":"external-link-alt","industras-icon-eye_1":"eye_1","industras-icon-file-alt":"file-alt","industras-icon-file-archive":"file-archive","industras-icon-filter":"filter","industras-icon-fire1":"fire1","industras-icon-folder-open":"folder-open","industras-icon-folder":"folder","industras-icon-frown":"frown","industras-icon-gift":"gift","industras-icon-grid-view-line":"grid-view-line","industras-icon-grip-horizontal":"grip-horizontal","industras-icon-heart-fill":"heart-fill","industras-icon-heart":"heart","industras-icon-history":"history","industras-icon-home":"home","industras-icon-info-circle":"info-circle","industras-icon-instagram":"instagram","industras-icon-level-up-alt":"level-up-alt","industras-icon-list":"list","industras-icon-Mail":"Mail","industras-icon-map-marker-check":"map-marker-check","industras-icon-meh":"meh","industras-icon-minus-circle":"minus-circle","industras-icon-minus":"minus","industras-icon-mobile-android-alt":"mobile-android-alt","industras-icon-money-bill":"money-bill","industras-icon-money":"money","industras-icon-Online_Support":"Online_Support","industras-icon-paper-plane":"paper-plane","industras-icon-pencil-alt":"pencil-alt","industras-icon-plus-circle":"plus-circle","industras-icon-plus":"plus","industras-icon-quickview":"quickview","industras-icon-random":"random","industras-icon-rating-stroke":"rating-stroke","industras-icon-rating":"rating","industras-icon-repeat":"repeat","industras-icon-reply-all":"reply-all","industras-icon-reply":"reply","industras-icon-search-plus":"search-plus","industras-icon-search":"search","industras-icon-shield-check":"shield-check","industras-icon-shopping-basket":"shopping-basket","industras-icon-shopping-cart":"shopping-cart","industras-icon-sign-out-alt":"sign-out-alt","industras-icon-smile":"smile","industras-icon-spinner":"spinner","industras-icon-square":"square","industras-icon-star":"star","industras-icon-store":"store","industras-icon-sync_alt":"sync_alt","industras-icon-sync":"sync","industras-icon-tachometer-alt":"tachometer-alt","industras-icon-th-large":"th-large","industras-icon-th-list":"th-list","industras-icon-thumbtack":"thumbtack","industras-icon-ticket":"ticket","industras-icon-times-circle":"times-circle","industras-icon-times":"times","industras-icon-trophy-alt":"trophy-alt","industras-icon-truck1":"truck1","industras-icon-user-headset":"user-headset","industras-icon-user-shield":"user-shield","industras-icon-user":"user","industras-icon-video":"video","industras-icon-wishlist-empty":"wishlist-empty","industras-icon-wishlist":"wishlist","industras-icon-adobe":"adobe","industras-icon-amazon":"amazon","industras-icon-android":"android","industras-icon-angular":"angular","industras-icon-apper":"apper","industras-icon-apple":"apple","industras-icon-atlassian":"atlassian","industras-icon-behance":"behance","industras-icon-bitbucket":"bitbucket","industras-icon-bitcoin":"bitcoin","industras-icon-bity":"bity","industras-icon-bluetooth":"bluetooth","industras-icon-btc":"btc","industras-icon-centos":"centos","industras-icon-chrome":"chrome","industras-icon-codepen":"codepen","industras-icon-cpanel":"cpanel","industras-icon-discord":"discord","industras-icon-dochub":"dochub","industras-icon-docker":"docker","industras-icon-dribbble":"dribbble","industras-icon-dropbox":"dropbox","industras-icon-drupal":"drupal","industras-icon-ebay":"ebay","industras-icon-facebook-f":"facebook-f","industras-icon-facebook-o":"facebook-o","industras-icon-facebook":"facebook","industras-icon-figma":"figma","industras-icon-firefox":"firefox","industras-icon-google-plus":"google-plus","industras-icon-google":"google","industras-icon-grunt":"grunt","industras-icon-gulp":"gulp","industras-icon-html5":"html5","industras-icon-joomla":"joomla","industras-icon-link-brand":"link-brand","industras-icon-linkedin":"linkedin","industras-icon-mailchimp":"mailchimp","industras-icon-opencart":"opencart","industras-icon-paypal":"paypal","industras-icon-pinterest-p":"pinterest-p","industras-icon-reddit":"reddit","industras-icon-skype":"skype","industras-icon-slack":"slack","industras-icon-snapchat":"snapchat","industras-icon-spotify":"spotify","industras-icon-trello":"trello","industras-icon-twitter":"twitter","industras-icon-vimeo":"vimeo","industras-icon-whatsapp":"whatsapp","industras-icon-wordpress":"wordpress","industras-icon-yoast":"yoast","industras-icon-youtube":"youtube"}', true );
			$icons     = $manager->get_control( 'icon' )->get_settings( 'options' );
			$new_icons = array_merge(
				$new_icons,
				$icons
			);
			// Then we set a new list of icons as the options of the icon control
			$manager->get_control( 'icon' )->set_settings( 'options', $new_icons ); 
        }

        public function add_icons_native($tabs) {
            global $industras_version;
            $tabs['opal-custom'] = [
                'name'          => 'industras-icon',
                'label'         => esc_html__('Industras Icon', 'industras'),
                'prefix'        => 'industras-icon-',
                'displayPrefix' => 'industras-icon-',
                'labelIcon'     => 'fab fa-font-awesome-alt',
                'ver'           => $industras_version,
                'fetchJson'     => get_theme_file_uri('/inc/elementor/icons.json'),
                'native'        => true,
            ];

            return $tabs;
        }
    }

endif;

return new Industras_Elementor();

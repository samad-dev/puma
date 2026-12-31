<header id="masthead" class="site-header header-1" role="banner">
    <div class="header-container">
        <div class="container header-main">
            <div class="header-left">
                <?php
                industras_site_branding();
                if (industras_is_woocommerce_activated()) {
                    ?>
                    <div class="site-header-cart header-cart-mobile">
                        <?php industras_cart_link(); ?>
                    </div>
                    <?php
                }
                ?>
                <?php industras_mobile_nav_button(); ?>
            </div>
            <div class="header-center">
                <?php industras_primary_navigation(); ?>
            </div>
            <div class="header-right desktop-hide-down">
                <div class="header-group-action">
                    <?php
                    industras_header_account();
                    if (industras_is_woocommerce_activated()) {
                        industras_header_wishlist();
                        industras_header_cart();
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</header><!-- #masthead -->

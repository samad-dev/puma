(function ($) {
    "use strict";
    $(window).on('elementor/frontend/init', () => {
        const addHandler = ($element) => {
            const Swipes_wrap = $('.industras-swiper', $element);

            if (Swipes_wrap.length > 0) {
                elementorFrontend.elementsHandler.addHandler(industrasSwiperBase, {
                    $element,
                });
            }

        };
        elementorFrontend.hooks.addAction('frontend/element_ready/industras-services.default', addHandler);
    });

})(jQuery);

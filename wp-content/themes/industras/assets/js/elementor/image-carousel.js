(function ($) {
    "use strict";
    $(window).on('elementor/frontend/init', () => {
        const addHandler = ($element) => {
            if(!$element.hasClass('smoot-carousel-yes')) {
                elementorFrontend.elementsHandler.addHandler(industrasSwiperBase, {
                    $element,
                })
            }
            else {
                var par = $('.elementor-widget-industras-image-carousel.smoot-carousel-yes .industras-con .industras-con-inner'),
                    wrapper = $('.elementor-image-carousel-item-wrapper.industras-wrapper');
                wrapper.css('--e-global-wrapper-width', wrapper.width()+'px');
                par.children('.elementor-item-image-carousel').clone().appendTo(par);
            }
        }

        elementorFrontend.hooks.addAction('frontend/element_ready/industras-image-carousel.default', addHandler);
    })
})(jQuery);

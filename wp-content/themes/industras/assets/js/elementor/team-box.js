(function ($) {
    "use strict";
    $(window).on('elementor/frontend/init', () => {
        const addHandler = ($element) => {
            elementorFrontend.elementsHandler.addHandler(industrasSwiperBase, {
                $element,
            });
            if ($element.hasClass('team-box-style-2') && $element.find('.elementor-inner-item-teambox').length) {
                var $sliderEffect = $element.find('.swiper-team-effect'),
                    $teamEffect = $element.find('.team-effect'),
                    $teamItem = $element.find('.elementor-inner-item-teambox');

                if($sliderEffect.length){
                    const asyncSwiper = elementorFrontend.utils.swiper;
                    const $slider = new asyncSwiper($sliderEffect, {
                        spaceBetween: 0,
                        direction:'vertical',
                        effect: 'cube',
                        on: {
                            afterInit: function (swiperIns) {
                                $teamItem.on('mouseenter', function (e) {
                                    e.preventDefault();
                                    var $that = $(this);
                                    var goto = $that.attr('data-goto');
                                    swiperIns.slideToLoop(goto);
                                    let top = $(this).position().top;
                                    let height = $(this).height();
                                    $teamEffect.css({
                                        top: top + (height/2)
                                    })
                                });
                            },
                        }
                    });

                }
            }
        };
        elementorFrontend.hooks.addAction('frontend/element_ready/industras-team-box.default', addHandler);
    });
})(jQuery);


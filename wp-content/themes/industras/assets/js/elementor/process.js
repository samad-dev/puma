(function ($) {
    "use strict";
    $(window).on('elementor/frontend/init', () => {
        const addHandler = ($element) => {
            elementorFrontend.elementsHandler.addHandler(industrasSwiperBase, {
                $element,
            });

            if ($element.hasClass('elementor-process-layout-2')) {
                function hoverProcess() {
                    var items = $element.find('.industras-inner-process');
                    if (items.length) {
                        items.on({
                            mouseenter: function() {
                                var index = $(this).data('index'),
                                    targetImg = $element.find(`.industras-process-image.img-${index}`);
                    
                                if($(this).hasClass('activate')) return;

                                items.removeClass('activate');
                                $(this).addClass('activate');

                                $element.find('.industras-process-image').removeClass('show');
                                targetImg.addClass('show');
                            },
                            mouseleave: function() {
                                //stuff to do on mouse leave
                            }
                        });
                    }
                }

                if ($element.find('.industras-swiper').length) {
                    $element.find('.industras-swiper').on('swiperInit', function(e, slider) {
                        hoverProcess(); 
                    })
                } 
                else {
                    hoverProcess();    
                }
            }
        };
        elementorFrontend.hooks.addAction('frontend/element_ready/industras-process.default', addHandler);
    });
})(jQuery);


(function ($) {
    "use strict";
    $(window).on('elementor/frontend/init', () => {
        const addHandler = ($element) => {
            if (typeof elementorModules.frontend.handlers.Base != 'undefined') {
                var $gallery = new elementorModules.frontend.handlers.Base({'$element': $element});
                var $settings = $gallery.getElementSettings();
                var $gutter = $gallery.getCurrentDeviceSetting('column_spacing');
                let $iso = $element.find('.isotope-grid');
                if ($iso && $settings) {
                    let currentIsotope = $iso.isotope({
                        filter: '*',
                        layoutMode: 'fitRows',
                        fitRows: {
                            columnWidth: '.grid__item',
                            gutter: ($gutter.size) ? $gutter.size : $settings.column_spacing.size,
                        }
                    });
                    $element.find('.elementor-galerry__filters li').on('click', function () {
                        $(this).parents('ul.elementor-galerry__filters').find('li.elementor-galerry__filter').removeClass('elementor-active');
                        $(this).addClass('elementor-active');
                        let selector = $(this).attr('data-filter');
                        currentIsotope.isotope({
                            filter: selector,
                            layoutMode: 'fitRows',
                            fitRows: {
                                columnWidth: '.grid__item',
                                gutter: ($gutter.size) ? $gutter.size : $settings.column_spacing.size,
                            }
                        });
                    });
                    $(window).on('resize', function(){
                        var $gallery = new elementorModules.frontend.handlers.Base({'$element': $element});
                        // var $settings = $gallery.getElementSettings();
                        var $gutter = $gallery.getCurrentDeviceSetting('column_spacing');
                        currentIsotope.isotope({
                            filter: '*',
                            layoutMode: 'fitRows',
                            fitRows: {
                                columnWidth: '.grid__item',
                                gutter: ($gutter.size) ? $gutter.size : $settings.column_spacing.size,
                            }
                        });
                    });
                }
    
                
            }
        };

        elementorFrontend.hooks.addAction('frontend/element_ready/industras-image-gallery.default', addHandler);
    });
})(jQuery);


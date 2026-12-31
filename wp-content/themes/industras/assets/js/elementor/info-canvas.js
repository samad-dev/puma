(function ($) {
    "use strict";
    $(window).on('elementor/frontend/init', () => {
        const addHandler = ($element) => {
            var canvasInfo = $('.industras-canvas-info');
            canvasInfo.css('--info-canvas-height', canvasInfo.height()+'px');
        }

        elementorFrontend.hooks.addAction('frontend/element_ready/industras-info-canvas.default', addHandler);
    })
})(jQuery);

(function ($) {
    "use strict";

    function updateIndexAccordion() {
        var items = $('.elementor-widget-n-accordion .e-n-accordion-item .e-n-accordion-item-title');
        if (items.length < 1) return false;

        items.each(function(i) {
            i = i+1;
            let ind = (i < 10) ? '0'+i : i;
            $(this).attr('data-index-render', ind);
        });
    }

    $(window).on('elementor/frontend/init', function () {
        updateIndexAccordion();

        elementorFrontend.hooks.addAction('frontend/element_ready/column', function ($scope) {
            if ($scope.hasClass('animated-slide-column')) {
                new Waypoint({
                    element: $scope, offset: '50%', handler: function () {
                        $scope.addClass('col-loaded');
                    }
                });
            }

            if ($scope.hasClass('animated-bg-parallax')) {
                var $wrap = $scope.find('>[class*="elementor-column-"]');
                var linkImage = $wrap.css('backgroundImage').replace('url(', '').replace(')', '').replace(/\"/gi, "");
                if (linkImage === 'none') {
                    return;
                }
                $wrap.prepend('<img src="' + linkImage + '" class="img-banner-parallax" alt="banner-parallax"/>')

                $wrap.find('>.img-banner-parallax').panr({
                    moveTarget: $wrap,
                    sensitivity: 20,
                    scale: false,
                    scaleOnHover: true,
                    scaleTo: 1.1,
                    scaleDuration: .25,
                    panY: true,
                    panX: true,
                    panDuration: 1.25,
                    resetPanOnMouseLeave: true
                });
            }
        });
        elementorFrontend.hooks.addAction('frontend/element_ready/section', function ($scope) {
            $(window).load(function () {
                if ($scope.hasClass('animated-bg-parallax')) {
                    var linkImage = $scope.css('backgroundImage').replace('url(', '').replace(')', '').replace(/\"/gi, "");
                    if (linkImage === 'none') {
                        return;
                    }
                    $scope.prepend('<img src="' + linkImage + '" class="img-banner-parallax" alt="banner-parallax" />')
                    $scope.find('>.img-banner-parallax').panr({
                        moveTarget: $scope,
                        sensitivity: 20,
                        scale: false,
                        scaleOnHover: true,
                        scaleTo: 1.1,
                        scaleDuration: .25,
                        panY: true,
                        panX: true,
                        panDuration: 1.25,
                        resetPanOnMouseLeave: false
                    });
                }

                
            })
        });
        elementorFrontend.hooks.addAction('frontend/element_ready/nested-accordion.default', function ($scope) {
            updateIndexAccordion();
        });
        elementorFrontend.hooks.addAction('frontend/element_ready/container', function ($scope) {
            if ($scope.hasClass('mostion_image')) {
                $('.mostion_image').each(function() {
                    $(this).mousemove(function(e){
                        var imageBox = $(this).find('.elementor-widget-image .elementor-widget-container img');
                        imageBox.each(function(index) {
                            var mouseX = (e.pageX / 50),
                                mouseY = (e.pageY / 50); 
    
                            var arrow = (index % 2 == 0) ? '-' : '';
                            
                            $(this).css({
                                'transform' : 'translateX(var(--translateX)) translateY(var(--translateY))',
                                '--translateX' : arrow + mouseX + 'px',
                                '--translateY' : arrow + mouseY + 'px',
                            });
                        });
                    });
                })
            }

            if($('.effects-background-deco-yes').length > 0) {
                $('.effects-background-deco-yes .elementor-icon').each(function() {
                    var icon = $(this);
                    icon.mousemove(function(e){
                        var heightBox = $(this).outerHeight(),
                            widthBox = $(this).outerWidth()
                        
                        var offsetBox = $(this).offset(),
                            offsetTop = offsetBox.top,
                            offsetLeft = offsetBox.left;
                            
                        var mouseX = (e.pageX),
                            mouseY = (e.pageY); 
                    
                        var beforeTop = mouseY - offsetTop,
                            beforeLeft = mouseX - offsetLeft;
                        
                        var typeY = '',
                            typeX = '';
                        
                        if(beforeTop < (heightBox / 2)) {
                            var typeY = '-';
                        }
                        if(beforeLeft < (widthBox / 2)) {
                            var typeX = '-';
                        }
                        
                        icon.css({
                            '--top-before' : typeY + '5%',
                            '--left-before' : typeX + '5%',
                        });
                    });
                })
            }
        })

        var $ele = $('.page-template-page-override [data-elementor-type="wp-page"] > .elementor-element:first-child');
        if($ele.length) {
            var $eh = $ele.height(),
                $header = $('.page-template-page-override.ehf-header #masthead');
            $ele.next('.elementor-element').css('margin-top', $eh);
            $(window).on('scroll', function() {
                var $st = $(this).scrollTop(),
                    $top = $eh - $st;
                if($top >= 0) {
                    $ele.css({
                        'opacity': '1',
                        'z-index': '1',
                    });

                    $header.fadeIn(100);
                }
                else {
                    $ele.css({
                        'opacity': '0',
                        'z-index': '-1',
                    });

                    $header.fadeOut(50);
                }
            });

        }

        elementorFrontend.hooks.addAction('frontend/element_ready/container', function ($scope) {

            $(window).on('scroll', function() {
                var fixed = $(".scrollup");
        
                var fixed_position = $(".scrollup").offset().top;
                var fixed_height = $(".scrollup").height();
        
                var addClass = false;
                $('.industras-scrollup-change-color-yes').each(function() {
        
                    var toCross_position = $(this).offset().top;
                    var toCross_height = $(this).height();
        
                    if (fixed_position + fixed_height < toCross_position) {
                        //fixed.removeClass('white');
                    } else if (fixed_position > toCross_position + toCross_height) {
                        //fixed.removeClass('white');
                    } else {
                        addClass = true;
                        fixed.attr('data-id', $(this).data('id'));
                    }
                });
                if (addClass == true) {
                    fixed.addClass('change-color');
                    
                } else {
                    fixed.removeClass('change-color');
                    fixed.attr('data-id', '');
                }
        
            });
        })
        

    })

})(jQuery)


class industrasSwiperBase extends elementorModules.frontend.handlers.SwiperBase {

    getDefaultSettings() {
        return {
            selectors: {
                carousel: '.industras-swiper', slideContent: '.swiper-slide'
            }
        };
    }

    getDefaultElements() {
        const selectors = this.getSettings('selectors');
        const elements = {
            $swiperContainer: this.$element.find(selectors.carousel)
        };
        elements.$slides = elements.$swiperContainer.find(selectors.slideContent);
        return elements;
    }

    getSwiperSettings() {

        const elementSettings = this.getElementSettings(), slidesToShow = +elementSettings.column || 3,
            isSingleSlide = 1 === slidesToShow,
            elementorBreakpoints = elementorFrontend.config.responsive.activeBreakpoints, defaultSlidesToShowMap = {
                mobile: 1, tablet: isSingleSlide ? 1 : 2
            };

        // console.log(this.elements.$slides.length);
        const swiperOptions = {
            slidesPerView: slidesToShow,
            loop: 'yes' === elementSettings.infinite,
            speed: elementSettings.speed,
            handleElementorBreakpoints: true,
            watchSlidesProgress: true,
            watchSlidesVisibility: true,
            loopedSlides: this.elements.$swiperContainer.data('count'),
        };

        if ('true' === this.elements.$swiperContainer.data('center')) {
            swiperOptions.centeredSlides = true;
        }

        swiperOptions.breakpoints = {};
        let lastBreakpointSlidesToShowValue = slidesToShow;
        Object.keys(elementorBreakpoints).reverse().forEach(breakpointName => {
            // Tablet has a specific default `column`.
            const defaultSlidesToShow = defaultSlidesToShowMap[breakpointName] ? defaultSlidesToShowMap[breakpointName] : lastBreakpointSlidesToShowValue;
            let slidesPerView = +elementSettings['column_' + breakpointName] || defaultSlidesToShow;
            swiperOptions.breakpoints[elementorBreakpoints[breakpointName].value] = {
                slidesPerView: slidesPerView,
                slidesPerGroup: (elementSettings.views_as_group === 'yes') ? slidesPerView : 1
            };
            lastBreakpointSlidesToShowValue = slidesPerView;
        });

        if ('yes' === elementSettings.autoplay) {
            var reverseDirection = false;
            if ('yes' === elementSettings.reverse_direction) {
                reverseDirection = true;
            }
            swiperOptions.autoplay = {
                delay: elementSettings.autoplay_speed,
                disableOnInteraction: 'yes' === elementSettings.pause_on_interaction,
                reverseDirection: reverseDirection
            };
        }

        if (elementSettings.direction == 'vertical') {
            swiperOptions.direction = 'vertical';
        }

        if (isSingleSlide) {
            swiperOptions.effect = elementSettings.effect;

            if ('fade' === elementSettings.effect) {
                swiperOptions.fadeEffect = {
                    crossFade: true
                };
            }
        } else {
            swiperOptions.slidesPerGroup = (elementSettings.views_as_group === 'yes') ? +slidesToShow : 1;
        }

        if (elementSettings.column_spacing_swiper) {
            swiperOptions.spaceBetween = elementSettings.column_spacing_swiper.size;
        }

        const showArrows = 'arrows' === elementSettings.navigation || 'both' === elementSettings.navigation,
            showDots = 'dots' === elementSettings.navigation || 'both' === elementSettings.navigation;

        if (showArrows) {
            if ('yes' === elementSettings.custom_navigation) {
                swiperOptions.navigation = {
                    prevEl: elementSettings.custom_navigation_previous, nextEl: elementSettings.custom_navigation_next,
                };
            } else {
                swiperOptions.navigation = {
                    prevEl: '.elementor-swiper-button-prev-' + this.$element.data('id'),
                    nextEl: '.elementor-swiper-button-next-' + this.$element.data('id')
                };
            }
        }

        if (showDots) {
            swiperOptions.pagination = {
                el: '.swiper-pagination-' + this.$element.data('id'), type: 'bullets', clickable: true
            };
        }

        if ('yes' === elementSettings.lazyload) {
            swiperOptions.lazy = {
                loadPrevNext: true, loadPrevNextAmount: 1
            };
        }

        return swiperOptions;
    }

    async onInit() {
        super.onInit(...arguments);

        if (!this.elements.$swiperContainer.length || 2 > this.elements.$slides.length) {
            return;
        }

        

        const Swiper = elementorFrontend.utils.swiper;
        this.swiper = await new Swiper(this.elements.$swiperContainer, this.getSwiperSettings()); // Expose the swiper instance in the frontend

        this.elements.$swiperContainer.trigger("swiperInit", [this.swiper]);

        this.elements.$swiperContainer.data('swiper', this.swiper);
        const elementSettings = this.getElementSettings();

        if ('yes' === elementSettings.pause_on_hover) {
            this.togglePauseOnHover(true);
        }
    }

    updateSwiperOption(propertyName) {
        const elementSettings = this.getElementSettings(), newSettingValue = elementSettings[propertyName],
            params = this.swiper.params; // Handle special cases where the value to update is not the value that the Swiper library accepts.

        switch (propertyName) {
            case 'column_spacing_swiper':
                params.spaceBetween = newSettingValue.size || 30;
                break;

            case 'autoplay_speed':
                params.autoplay.delay = newSettingValue;
                break;

            case 'speed':
                params.speed = newSettingValue;
                break;
        }

        this.swiper.update();
    }

    getChangeableProperties() {
        return {
            pause_on_hover: 'pauseOnHover',
            autoplay_speed: 'delay',
            speed: 'speed',
            column_spacing_swiper: 'spaceBetween'
        };
    }

    onElementChange(propertyName) {
        const changeableProperties = this.getChangeableProperties();

        if (changeableProperties[propertyName]) {
            // 'pause_on_hover' is implemented by the handler with event listeners, not the Swiper library.
            if ('pause_on_hover' === propertyName) {
                const newSettingValue = this.getElementSettings('pause_on_hover');
                this.togglePauseOnHover('yes' === newSettingValue);
            } else {
                this.updateSwiperOption(propertyName);
            }
        }
    }

    onEditSettingsChange(propertyName) {
        if ('activeItemIndex' === propertyName) {
            this.swiper.slideToLoop(this.getEditSettings('activeItemIndex') - 1);
        }
    }
}
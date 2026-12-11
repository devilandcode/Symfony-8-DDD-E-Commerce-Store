$(document).ready(function(){
//CUSTOM JS LUTOVICH//
////////////validation close
    $('._js-b-close-validation-alert').on('click', function () {
        $('._js-validation-alert').addClass('hide');
        return false;
    });
////////////cookie close
    $('._js-b-cookie-alert').on('click', function () {
        $('._js-cookie-alert').addClass('hide');
        return false;
    });
////////////b-wrapper min-height
    $(window).on('resize scroll load', function () {
        var footer_H = $('.s-footer').height();
        var b_wrapper_H = $(window).height() - footer_H;
        $('.b-wrapper').css("min-height" , ""+b_wrapper_H +"px");
    });
////////////device type
    $(window).on('scroll resize load', function () {
        var touchscreen = jQuery.browser.mobile;
        if (touchscreen) {
            $('body').removeClass('_desk').addClass('_touch');
        }
        else {
            $('body').removeClass('_touch').addClass('_desk');
        }
    })
////////////article scroll tables mobile
    $(document).each(function(e){
        $('._js-article-table-mobile-scroll table').wrap('<div class="w-scrollable-table-shades"><div class="w-scrollable-table"></div></div>');
    });
////////////article float images mobile
    $('article img').each(function(e){
        if($(this).css('float') === 'left'){$(this).addClass('img-article-left');} 
        if($(this).css('float') === 'right'){$(this).addClass('img-article-right');} 
    });
////////////article fancy images
    $(function(){
        $('._js-article-fancy-images img').each(function () {
            var $this = $(this);
            var $thisparentdatafancy = $(this).parents('._js-article-fancy-images').attr('data-images-fancy')
            $this.wrap('<a class="block__link grouped_elements" data-fancybox="' + $thisparentdatafancy + '" rel="" href="' + $this.attr('src') + '" title="' + $this.attr('alt') + '"></a>');
        });
    });
////////////pop open
    $('body').on('click', '._js-b-pop', function () {
        var pop_id = $(this).attr('data-pop-id');
        $('.s-popup').show();
        $('.s-popup__background').show();
        $('._js-popup.' + pop_id ).addClass('animate');
        $('._js-popup.' + pop_id ).css("display" , "inline-block");
        return false;
    });
////////////popup CLOSE
    $('._js-pop-close').on('click', function () {
        $('.s-popup').hide();
        $('.w-popup').hide();
        $('.s-popup__background').hide();
        $('.w-popup').removeClass('animate');
        return false;
    });
////////////toggler-button-inset-default
    $('._js-b-toggler-button').on('click', function () {
        let insetCurrent = $(this).closest('._js-toggler-button-parrent').find('._js-inset');
        if (insetCurrent.is(":visible")){
            insetCurrent.slideUp();
            $(this).removeClass('_toggled');
            /*$(this).closest('._js-toggler-button-parrent').removeClass('_toggled');*/
            setTimeout(function() {
                $(this).parents('._js-toggler-button-parrent').removeClass('');
            }.bind(this), 200);
        }
        else {
            insetCurrent.slideDown();
            $(this).addClass('_toggled');
            /*$(this).closest('._js-toggler-button-parrent').addClass('_toggled');*/
            setTimeout(function() {
                $(this).parents('._js-toggler-button-parrent').addClass('');
            }.bind(this), 100);
        }
        $(this).closest('._js-toggler-button-parrent').toggleClass('_toggled');
        return false;
    });
////////////double-changed-button
    $('._js-b-double-changed').on('click', function () {
        $(this).find('.info').toggleClass('_active');
        return false;
    });
////////////mobile-menu-new
    $('._js-b-toggle-mobile-menu').on('click', function () {
        $('._js-s-toggle-mobile-menu').toggleClass('_toggled');
        $('body').toggleClass('_blocked-mobile');
        $('body').toggleClass('_js-header-nav-shown');
        return false;
    });
////////////mobile-menu-new-toggle-inset
    $('._js-s-toggle-mobile-menu .ul-mobile-menu.default ._js-b-dropper').on('click', function () {
        let insetMenuCurrent = $(this).closest('._js-li-dropper').children('._js-inset');
        if (insetMenuCurrent.is(":visible")){
            insetMenuCurrent.slideUp();
            $(this).removeClass('_toggled');
            $(this).siblings('.b-dropper').removeClass('_toggled');
            $(this).closest('._js-li-dropper').removeClass('_toggled');
        }
        else {
            insetMenuCurrent.slideDown();
            $(this).siblings('.b-dropper').addClass('_toggled');
            $(this).addClass('_toggled');
            $(this).closest('._js-li-dropper').addClass('_toggled');
        }
        return false;
    });
////////////js cloud-dropper
    $('._js-b-click-dropper').on('click', function () {
        /*$('._js-click-dropper').removeClass('_toggled');*/
        if ($(this).parents('._js-click-dropper').hasClass('_toggled')) {
            $(this).parents('._js-click-dropper').removeClass('_toggled')
        }
        else {
            $(this).parents('._js-click-dropper').addClass('_toggled');
        }
        return false;
    });
    $(document).on('click', function (e) {
        if ($('._js-click-dropper ._js-inset').has(e.target).length === 0){
            $('._js-click-dropper').removeClass('_toggled');
        }
    });
////////////pager up
    $(function () {
        $(window).scroll(function () {
            if ($(this).scrollTop() != 0) {
                $('._js-w-pager-up').fadeIn();
            } else {
                $('._js-w-pager-up').fadeOut();
            }
        });
        $('._js-b-pager-up').click(function () {
            $('body,html').animate({scrollTop: 0}, 300);
            return false;
        });
    });
////////////mobile-search
    $('._js-b-mobile-search').on('click', function () {
        $('._js-click-dropper').removeClass('_toggled');
        $('body').toggleClass('_js-mobile-search-toggled');
        $('#site-search-input').focus();
        return false;
    });
    $(document).on('click', function (e) {
        if ($('.w-header-search-field').has(e.target).length === 0){
            $('body').removeClass('_js-mobile-search-toggled');
        }
    });
////////////fixed header responsive
    $(window).on('resize scroll load', function () {
        var windowSize = $(window).width();
        var header_H = $('.s-header').height();
        var header_top_H = $('.header-top').height();
        var header_middle_H = $('.header-middle').height();
        var header_bottom_H = $('.header-bottom').height();
        var offsetTop = $('.s-header').offset().top;
        var scrollTop = $(window).scrollTop();
        if (windowSize >= 310) {
            if (scrollTop >= header_H - header_middle_H - header_bottom_H) {
                $('.s-header').addClass('fixed');
            } 
            if (scrollTop < header_H - header_middle_H - header_bottom_H) {
                $('.s-header').removeClass('fixed');
            } 
        }
        $('.header-empty').css("height" , +header_middle_H +"px");
    });
//fixed top menu 
    /*
        $(window).scroll(function() {
            if ($(window).scrollTop() > 241) {$('header').addClass('fixed');} 
            else {$('header').removeClass('fixed');}
        });
    */
//dublicate HTML content
    $(document).ready(function() {
        $('[class^="_js-desktop-content-dublicate"]').each(function() {
            var mobileContent = '._js-desktop-content-dublicate.' + $(this).attr('data-id');
            $(mobileContent).html($(this).html());
        });
    });
//change-tabs
    if ($('._js-switchible-tabs').length) {
        $('._js-w-tabs ._js-change-tab').on('click', function () {
            var tabs_id = $(this).attr('data-tabs-id');
            $(this).parents('._js-switchible-tabs.' + tabs_id).find('._js-w-tabs-content ._js-tab-content.' + tabs_id).removeClass('_active').eq($(this).parents('._js-parent-element.' + tabs_id).index()).addClass('_active');
            $(this).parents('._js-w-tabs.' + tabs_id).find('._js-parent-element.' + tabs_id).removeClass('_active').eq($(this).parents('._js-parent-element.' + tabs_id).index()).addClass('_active');
            $(this).parents('._js-w-tabs.' + tabs_id).find('._js-change-tab').removeClass('_active').eq($(this).parents('._js-parent-element.' + tabs_id).index()).addClass('_active');

            $('._js-mobile-select-overlay').removeClass('_toggled-mobile');
            return false;
        });
    }



$(function () {
    var windowSize = $(window).width();
    if (windowSize < 768) {
        $('._js-product-page-main-info').find('._js-switchible-tabs ._js-change-tab').removeClass('_active');
        $('._js-product-page-main-info').find('._js-switchible-tabs ._js-change-tab').parent().removeClass('_active');
        $('._js-product-page-main-info').find('._js-switchible-tabs ._js-tab-content').removeClass('_active');
    }
});
//toggle-navigation-menu CUSTOM
    $('._js-b-toggle-navigation-menu').on('click', function () {
        var nav_id = $(this).attr('data-nav-id');
        $('._js-navigation-menu.' + nav_id ).toggleClass('_toggled');
        $('._js-navigation-menu.' + nav_id ).children('.menu-layout').toggleClass('_toggled');
        $('._js-mobile-menu.' + nav_id ).toggleClass('_toggled');
        $('body').toggleClass('_blocked-mobile');
        $('body').toggleClass('_nav-menu-shown');
        return false;
    });
//fancybox
    if ($('._js-w-fancy').length > 0) {    
        $("a.grouped_elements").fancybox();
    }
//select2
    if ($('.select__default').length > 0) {
        $(".select__default").select2({
            maximumSelectionLength: 10,
            placeholder: "Выбрать",
            minimumResultsForSearch: Infinity,
            tags: true,
            allowClear: false
        });
    };
//OWL INDEX SLIDER
    $('.owl-index-slider').owlCarousel({
      items: 1,
      navText: false,
      loop: false,
      mouseDrag: true,
      touchDrag: true,
      nav: true,
      dots: true,
      loop: false,
      smartSpeed: 800,
      navSpeed: 800,
      dotsSpeed: 200,
      autoplaySpeed: 600,
    });
//MORE PRODUCTS SLIDER
    $('.owl-products-more-slider').owlCarousel({
        autoplay: true,
        autoplayTimeout: 5000,
        autoplayHoverPause: true,
        autoplaySpeed: 1000,
        navSpeed: 200,
        navRewind: false,
        nav: false,
        dots: true,
        navText: ['', ''],
        loop: true,
        margin: 15,
        navRewind: true,
        mouseDrag: true,
        touchDrag: true,
        responsive: {
            0: {
                items: 1,
                margin: 30
            },
            576: {
                items: 2,
                margin: 10
            },
            768: {
                items: 3,
                margin: 20
            },
            992: {
                items: 2,
                margin: 20
            },
            1200: {
                items: 4,
                margin: 30
            }
        }
    });
//MORE PRODUCTS SLIDER
    $('.owl-index-sales-slider').owlCarousel({
        autoplay: true,
        autoplayTimeout: 5000,
        autoplayHoverPause: true,
        autoplaySpeed: 400,
        navSpeed: 200,
        navRewind: false,
        nav: false,
        dots: true,
        navText: ['', ''],
        loop: true,
        margin: 15,
        navRewind: true,
        mouseDrag: true,
        touchDrag: true,
        responsive: {
            0: {
                items: 1,
                margin: 30
            },
            576: {
                items: 1,
                margin: 10
            },
            768: {
                items: 2,
                margin: 20
            },
            992: {
                items: 2,
                margin: 20
            },
            1200: {
                items: 3,
                margin: 30
            }
        }
    });
//OWL PRDUCT-SLIDER
    var mainSlider = $('.owl-product-slider');
    mainSlider.owlCarousel({
      items: 1,
      navText: false,
      loop: false,
      mouseDrag: true,
      touchDrag: true,
      nav: true,
      dots: true,
      loop: false,
      smartSpeed: 800,
      navSpeed: 800,
      dotsSpeed: 200,
      autoplaySpeed: 600,
    });
    var thumbSlider = $('.owl-product-slider-thumb');
    thumbSlider.owlCarousel({
      items: 5,
      loop: false,
      nav: false,
      dots: false,
      margin: 10,
      mouseDrag: true,
      touchDrag: true,
      center: false,
      responsive:{
        0:{
          items:4,
          margin: 15
      },
      360:{
          items:5,
          margin: 15
      },
      576:{
          items:5,
          margin: 15
      },
      768:{
          items:5,
          margin: 15
      },
      992:{
          items:5,
          margin: 15
      },
      1200:{
          items:5,
          margin: 20
      }
    }
    });
    thumbSlider.on('click', '.owl-item', function(e){
      e.preventDefault();
      var index = $(this).index();
      mainSlider.trigger('to.owl.carousel', [index, 300, true]);
    });
    mainSlider.on('changed.owl.carousel', function(event) {
      var current = event.item.index;
      thumbSlider.find('.owl-item').removeClass('current');
      thumbSlider.find('.owl-item').eq(current).addClass('current');
    });

//cabinet order products counter
    $('._js-cabinet-order-item-products-parent-counter-more-val').each(function(e) {
        var thisVal = $(this).parents('._js-cabinet-order-item-products-parent-counter').children('.col').length;
        var moreValCount = thisVal - 5 - 1;
        $(this).html(moreValCount);
        $(this).parents('._js-toggler-button-parrent').find('._js-cabinet-order-item-products-parent-counter-val').html(thisVal - 1);
    });
// jQuery UI 1.8 measures the slider with $.curCSS and $.fn.andSelf, both removed in jQuery 3.
    if (!$.curCSS) {
        $.curCSS = function (element, property, extra) {
            return $.css(element, property, extra);
        };
    }
    if (!$.fn.andSelf) {
        $.fn.andSelf = $.fn.addBack;
    }
    if ($.expr && !$.expr.filters && $.expr.pseudos) {
        $.expr.filters = $.expr.pseudos;
    }
    $('._range-slider').each(function () {
        var $slider = $(this);
        var boundsMin = Number($slider.attr('data-bounds-min'));
        var boundsMax = Number($slider.attr('data-bounds-max'));
        var valueMin = Number($slider.attr('data-value-min'));
        var valueMax = Number($slider.attr('data-value-max'));
        var fractionDigits = Number($slider.attr('data-fraction-digits'));
        var step = Number($slider.attr('data-step'));
        var currency = $slider.attr('data-currency') || '';
        if (!$.fn.rangeSlider || !Number.isFinite(boundsMin) || !Number.isFinite(boundsMax) || boundsMax <= boundsMin) {
            return;
        }
        if (!Number.isFinite(fractionDigits) || fractionDigits < 0) {
            fractionDigits = 0;
        }
        if (!Number.isFinite(step) || step < 1) {
            step = Math.pow(10, fractionDigits) || 1;
        }
        if (!Number.isFinite(valueMin)) {
            valueMin = boundsMin;
        }
        if (!Number.isFinite(valueMax)) {
            valueMax = boundsMax;
        }
        var factor = Math.pow(10, fractionDigits) || 1;
        var $form = $slider.closest('form');
        $slider.rangeSlider({
            bounds: {min: boundsMin, max: boundsMax},
            defaultValues: {min: valueMin, max: valueMax},
            step: step,
            arrows: false,
            formatter: function (value) {
                var major = value / factor;
                var text = fractionDigits === 0 ? String(Math.round(major)) : major.toFixed(fractionDigits);
                return currency === '' ? text : text + ' ' + currency;
            }
        });
        // The track is often still 0px wide when the plugin's own 1ms resize runs.
        var placeSlider = function () {
            $slider.rangeSlider('resize');
        };
        placeSlider();
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(placeSlider);
        });
        $(window).on('load', placeSlider);
        $slider.on('userValuesChanged', function (event, data) {
            $form.find('input[name="priceMin"]').val(String(Math.round(data.values.min)));
            $form.find('input[name="priceMax"]').val(String(Math.round(data.values.max)));
            // The slider emits this event from a timeout inside another jQuery event.
            // jQuery's trigger('submit') then skips the browser's native submit, so call it directly.
            HTMLFormElement.prototype.submit.call($form[0]);
        });
    });
//psccontrolls: handled in cart.js (quantity must be validated and saved on the server)
//Input label top
    $('.input._js-label-top-absolute .val').blur(function(){
        tmpval = $(this).val();
        if(tmpval == '') {
            $(this).parent('.input').addClass('empty');
            $(this).parent('.input').removeClass('not-empty');
        } else {
            $(this).parent('.input').addClass('not-empty');
            $(this).parent('.input').removeClass('empty');
        }
    });
//Tippy-pop https://atomiks.github.io/tippyjs
    if ($('.tippy-light, .tippy-custom').length >= 0) {
        tippy('.tippy-custom', {
            animation: 'scale',
            duration: 100,
            arrow: true,
            delay: [100, 50],
            theme: 'custom'
        });
        document.querySelectorAll('.tippy-light[data-template]').forEach(btn => {
            tippy(btn, {
                animation: 'scale',
                duration: 100,
                arrow: true,
                delay: [100, 50],
                theme: 'custom-light',
                content(reference) {
                    const id = reference.getAttribute('data-template');
                    const template = document.getElementById(id);
                    return template.innerHTML;
                },
                allowHTML: true,
                interactive: true
            })
        })
    }
//show password btn    
    $('.input-password .btn').click(function(){
        var type = $(this).parents('.input-password').find('.input__default').attr('type') == "text" ? "password" : 'text';
        $(this).parents('.input-password').find('.input__default').prop('type', type);
        $(this).toggleClass('_active');
        return false;
    });

////////////show filters btn mobile
    $(function () {
        $(window).scroll(function () {
            if ($(this).scrollTop() <= 120) {
                $('.w-button.mobile-filter-btn').removeClass('_shown');
            } else {
                $('.w-button.mobile-filter-btn').addClass('_shown');
            }
        });
    });




//MORE PRODUCTS SLIDER
    $('.owl-brands-slider').owlCarousel({
        autoplay: true,
        autoplayTimeout: 5000,
        autoplayHoverPause: true,
        autoplaySpeed: 1000,
        navSpeed: 200,
        navRewind: false,
        nav: false,
        dots: true,
        navText: ['', ''],
        loop: true,
        margin: 15,
        navRewind: true,
        mouseDrag: true,
        touchDrag: true,
        responsive: {
            0: {
                items: 1,
                margin: 15
            },
            360: {
                items: 2,
                margin: 15
            },
            576: {
                items: 2,
                margin: 10
            },
            768: {
                items: 3,
                margin: 20
            },
            992: {
                items: 2,
                margin: 20
            },
            1200: {
                items: 4,
                margin: 30
            }
        }
    });






});
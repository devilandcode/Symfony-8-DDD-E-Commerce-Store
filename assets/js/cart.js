import $ from 'jquery';

$(document).ready(function() {

    let timeout;

    $(document).on('click', '.btn-to-cart', function () {
        window.location = '/cart'
    });


    $(document).on('click', '._js-preview-add-to-cart', function(e) {
        e.preventDefault();

        let button = $(this);
        let productId = button.data('product-id');
        let quantity = parseInt(button.closest('._js-product-to-cart').find('._js-pcscontrolls input').val(), 10);

        sendToCart('/cart/add', 'POST', {
            productId: productId,
            quantity: quantity > 0 ? quantity : 1,
        });

    });

    $(document).on('click', '._js-b-plus', function(e) {
        e.preventDefault();

        let input = $(this).closest('._js-pcscontrolls').find('input');
        let availability = input.data('max');
        let value = parseInt(input.val());

        if (value >= availability) {
            showValidationPopup('The maximum available quantity is already selected', 'info');
            setTimeout(function() { $('._js-validation-alert').hide(); }, 3000);
            return;
        }

        value++;
        input.val(value);

        if (window.location.pathname == '/cart') {
            clearTimeout(timeout);
            timeout = setTimeout(function () {
                let productId = input.data('product-id');
                let count = value;
                let method = 'PATCH';
                let url = "/cart/update";
                let data = {
                    productId: productId,
                    quantity: count
                };

                sendToCart(url, method, data);
            }.bind(this), 1000);
        }

    });

    $(document).on('click', '._js-b-minus', function(e) {
        e.preventDefault();

        let input = $(this).closest('._js-pcscontrolls').find('input');
        let value = parseInt(input.val());

        if (value <= 1) {
            return;
        }

        value--;
        input.val(value);

        if (window.location.pathname == '/cart') {
            clearTimeout(timeout);
            timeout = setTimeout(function () {
                let productId = input.data('product-id');
                let count = value;
                let method = 'PATCH';
                let url = "/cart/update";
                let data = {
                    productId: productId,
                    quantity: count
                };

                sendToCart(url, method, data);
            }.bind(this), 1000);
        }

    });


    $(document).on('click', '._js-b-remove', function(e) {
        e.preventDefault();

        let input = $(this).closest('._js-cart-item').find('input');
        let productId = input.data('product-id');

        clearTimeout(timeout);

        sendToCart('/cart/remove', 'DELETE', {
            productId: productId,
        });

    });


    function showValidationPopup(message, type) {
        let colors = {info: 'color001', error: 'color002', success: 'color003'};

        $('._js-validation-alert').remove();

        $('body').append(
            '<section class="s-validation _js-validation-alert">' +
                '<div class="container">' +
                    '<div class="w-validation-alert ' + (colors[type] || colors.info) + '">' +
                        '<div class="validation-content">' + $('<div>').text(message).html() + '</div>' +
                    '</div>' +
                '</div>' +
            '</section>'
        );
    }


    /*
     * Cart page refresh after a quantity change or removal. Only the changed item row and the server-rendered
     * order summary fragment (._js-cart-summary, which holds no form fields) are touched, so whatever the customer
     * already typed into the checkout form stays as it is.
     */
    function refreshCartPage(response) {
        if (response.removedProductId) {
            $('._js-cart-item').has('input[data-product-id="' + response.removedProductId + '"]').remove();
        }

        if (response.item) {
            let input = $('input[data-product-id="' + response.item.productId + '"]');
            let controls = input.closest('._js-pcscontrolls');
            let row = input.closest('._js-cart-item');

            input.val(response.item.quantity);
            input.attr('data-count', response.item.quantity);
            input.attr('data-max', response.item.availableUnits);
            input.data('max', response.item.availableUnits);

            controls.find('._js-b-minus').toggleClass('disabled', response.item.quantity <= 1);
            controls.find('._js-b-plus').toggleClass('disabled', !response.item.canIncrease);

            row.find('._js-cart-item-total').text(response.item.total);
            row.find('._js-cart-item-old-total').text(response.item.oldTotal);
        }

        if (typeof response.summaryHtml === 'string') {
            $('._js-cart-summary').html(response.summaryHtml);
        }

        if (response.isEmpty) {
            $('._js-cart-page').remove();
            $('._js-cart-empty').removeClass('hidden');
        }
    }


    function showPromoMessage(message, isError) {
        $('._js-promo-message').empty().append(
            $('<span>').toggleClass('color-red', !!isError).text(message || '')
        );
        $('._js-promo-input').toggleClass('_error', !!isError);
    }


    function applyPromoCode() {
        let button = $('._js-promo-apply');
        let input = $('._js-promo-input');

        button.prop('disabled', true);

        $.ajax({
            url: button.data('url'),
            method: 'POST',
            contentType: 'application/json',
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') || '',
            },
            data: JSON.stringify({code: $.trim(input.val() || '')}),
            success: function (response) {
                $('._js-cart-summary').html(response.summaryHtml);
                showPromoMessage(response.message, false);
            },
            error: function (xhr) {
                let response = xhr.responseJSON || {};

                if (typeof response.summaryHtml === 'string') {
                    $('._js-cart-summary').html(response.summaryHtml);
                }
                showPromoMessage(response.message || 'The promo code could not be applied', true);
            },
            complete: function () {
                button.prop('disabled', false);
            }
        });
    }


    $(document).on('click', '._js-promo-apply', function (e) {
        e.preventDefault();
        applyPromoCode();
    });

    $(document).on('keydown', '._js-promo-input', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyPromoCode();
        }
    });

    $(document).on('input change blur', '._js-checkout-form ._js-label-top-absolute .val', function () {
        let empty = $(this).val() === '';
        $(this).parent('.input').toggleClass('empty', empty).toggleClass('not-empty', !empty);
    });


    let latestCartRequest = 0;

    function sendToCart(url, method, data) {
        let requestId = ++latestCartRequest;

        $.ajax({
            url: url,
            method: method,
            contentType: 'application/json',
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') || '',
            },
            data: JSON.stringify(data),
            success: function (response) {
                if (requestId !== latestCartRequest) {
                    return;
                }
 
                // if (!response.totalSum) {
                //     window.location = '/'
                // }

                // if (window.location.pathname == '/cart') {
                //     $('._js-cart-form').html(response.cartBlockHtml);
                // }

                $('.cart .count').text(response.cartCount || '');

                if (window.location.pathname == '/cart') {
                    refreshCartPage(response);
                    return;
                }

                if (response.cartUrl) {
                    $('[data-cart-link]').addClass('_active').attr('href', response.cartUrl);

                    let addButtons = $('._js-preview-add-to-cart[data-product-id="' + data.productId + '"]');

                    addButtons.filter('[data-in-cart-label]').each(function () {
                        $(this).text($(this).data('in-cart-label'));
                    });
                    addButtons.closest('._js-product-to-cart').find('._js-pcscontrolls').remove();

                    addButtons
                        .removeClass('_js-preview-add-to-cart')
                        .addClass('_active btn-to-cart')
                        .attr('href', response.cartUrl)
                        .attr('title', 'In cart');
                }

            },
            error: function(xhr) {
                if (requestId !== latestCartRequest) {
                    return;
                }

                let message = xhr.responseJSON && xhr.responseJSON.message;

                showValidationPopup(message || 'The cart could not be updated', 'error');
                setTimeout(function() { $('._js-validation-alert').hide(); }, 3000);

                if (window.location.pathname == '/cart') {
                    let input = $('input[data-product-id="' + data.productId + '"]');

                    input.val(input.attr('data-count'));
                }
            }
        });
    }
});



import $ from 'jquery';

$(document).ready(function() {

    let latestFavoriteRequest = 0;

    $(document).on('click', '._js-favorite', function(e) {
        e.preventDefault();

        let label = $(this);
        let checkbox = label.find('.selector');
        let productId = parseInt(label.data('product-id'), 10);
        let remove = checkbox.prop('checked');
        let requestId = ++latestFavoriteRequest;

        $.ajax({
            url: remove ? '/favorite/remove' : '/favorite/add',
            method: remove ? 'DELETE' : 'POST',
            contentType: 'application/json',
            headers: {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') || '',
            },
            data: JSON.stringify({productId: productId}),
            success: function(response) {
                if (requestId !== latestFavoriteRequest) {
                    return;
                }

                $('._js-favorite[data-product-id="' + productId + '"] .selector').prop('checked', !remove);

                let count = response.favoriteCount || 0;
                let badges = $('.mobile-btn__link.fcm.fav');
                badges.find('.count').text(count > 0 ? count : '');
                badges.toggleClass('_active', count > 0);
            }
        });
    });
});

import $ from 'jquery';

$(document).ready(function() {
    let searchTimer = null;
    let searchSerial = 0;

    $('#site-search-input').on('input', function() {
        let query = $.trim($(this).val());
        let results = $('#site-search-results');
        let serial = ++searchSerial;

        if (searchTimer) {
            clearTimeout(searchTimer);
        }

        if (query.length <= 3) {
            results.hide().empty();
            return;
        }

        searchTimer = setTimeout(function() {
            if (serial !== searchSerial) {
                return;
            }

            $.ajax({
                url: '/search',
                method: 'GET',
                data: { q: query },
                success: function(html) {
                    if (serial !== searchSerial) {
                        return;
                    }

                    results.html(html).show();
                },
                error: function() {
                    if (serial !== searchSerial) {
                        return;
                    }

                    results.hide().empty();
                }
            });
        }, 300);
    });
});

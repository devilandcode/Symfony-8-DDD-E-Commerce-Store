import $ from 'jquery';

$(document).ready(function() {

        $(document).on('submit', '.form-register', function(e) {
        e.preventDefault();

        let form = $('.form-register');
        form.find('.input__default').removeClass('error');
        form.find('.styled-figure').removeClass('error');

        $.ajax({
            url: '/register',
            method: 'POST',
            data: form.serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                window.location = response.redirect;
            },
            error: function(xhr) {
                let errors = xhr.responseJSON.errors;
                let errorMessages = [];
                console.log(errors);
                if (errors) {
                    $.each(errors, function(field, messages) {
                        errorMessages.push(messages[0]);

                        if (field === 'agree') {
                            form.find(`[name="${field}"]`).closest('.custom-selector').find('.styled-figure').addClass('error');
                        } else {
                            form.find(`[name="${field}"]`).addClass('error');
                        }
                    });
                }

                showValidationPopup(errorMessages, 'error');
                setTimeout(function() { $('._js-validation-alert').hide(); }, 3000);
            }
        });
    });

    function showValidationPopup(messages, type) {
        let popup = $('.s-validation');
        let content = popup.find('.w-icon-left .content ul');
        let alertBox = popup.find('.w-validation-alert');

        content.empty();
        if (Array.isArray(messages)) {
            $.each(messages, function(index, message) {
                content.append('<li>' + message + '</li>');
            });
        } else {
            content.append('<li>' + messages + '</li>');
        }

        if (type === 'success') {
            alertBox.removeClass('color002').addClass('color001');
        } else {
            alertBox.removeClass('color001').addClass('color002');
        }

        popup.removeClass('hide').fadeIn(300);
    }
});
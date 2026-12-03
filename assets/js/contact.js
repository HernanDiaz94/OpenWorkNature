(function ($) {
    'use strict';

    var texts = {
        name: {
            required: 'Ingresa tu nombre.',
            minlength: 'El nombre debe tener al menos 2 caracteres.'
        },
        subject: {
            required: 'Ingresa un asunto.',
            minlength: 'El asunto debe tener al menos 4 caracteres.'
        },
        email: {
            required: 'Ingresa tu correo electronico.',
            email: 'Ingresa un correo electronico valido.'
        },
        message: {
            required: 'Escribi tu mensaje.',
            minlength: 'El mensaje debe tener al menos 20 caracteres.'
        }
    };

    function showAlert(ok, text) {
        var box = document.getElementById('contactAlert');
        if (!box) {
            return;
        }
        box.className = 'alert alert-' + (ok ? 'success' : 'danger') + ' fade show mb-4';
        box.setAttribute('role', 'alert');
        box.textContent = text;
        if (box.scrollIntoView) {
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    $(function () {
        var $form = $('#contactForm');
        if (!$form.length || !$.fn.validate) {
            return;
        }

        var $btn = $('#contactSubmitBtn');
        var label = $btn.text();

        $form.validate({
            rules: {
                name: { required: true, minlength: 2 },
                subject: { required: true, minlength: 4 },
                email: { required: true, email: true },
                message: { required: true, minlength: 20 }
            },
            messages: texts,
            submitHandler: function (form) {
                var $f = $(form);

                $btn.prop('disabled', true).text('Enviando...');
                showAlert(true, '');
                $('#contactAlert').removeClass('alert-success alert-danger fade show').empty();

                $.ajax({
                    url: 'contact_process.php',
                    type: 'POST',
                    dataType: 'json',
                    data: $f.serialize(),
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function (res) {
                        if (res && res.ok) {
                            showAlert(true, res.message);
                            form.reset();
                            var token = $f.find('input[name="csrf_token"]');
                            if (token.length && res.csrf) {
                                token.val(res.csrf);
                            }
                        } else {
                            showAlert(false, (res && res.message) ? res.message : 'No pudimos enviar el mensaje.');
                        }
                    },
                    error: function (xhr) {
                        var msg = 'No pudimos enviar el mensaje. Intenta nuevamente en unos minutos.';
                        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        showAlert(false, msg);
                    },
                    complete: function () {
                        $btn.prop('disabled', false).text(label);
                    }
                });
            }
        });
    });
})(jQuery);

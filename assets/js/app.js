document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });
    if (new URLSearchParams(window.location.search).get('print') === '1') {
        window.setTimeout(function () { window.print(); }, 150);
    }

    document.querySelectorAll('.form-validation').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var firstInvalid = null;
            form.querySelectorAll('[required]').forEach(function (field) {
                var error = field.parentElement.querySelector('.field-error');
                var message = '';
                if (!field.value.trim()) {
                    message = 'Ce champ est obligatoire.';
                } else if (field.type === 'date') {
                    var selectedDate = new Date(field.value + 'T00:00:00');
                    var today = new Date();
                    today.setHours(0, 0, 0, 0);
                    if (Number.isNaN(selectedDate.getTime()) || selectedDate > today) {
                        message = 'Saisissez une date valide qui ne se trouve pas dans le futur.';
                    }
                }
                if (error) {
                    error.textContent = message;
                }
                if (message && !firstInvalid) {
                    firstInvalid = field;
                }
            });
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        form.querySelectorAll('[required]').forEach(function (field) {
            field.addEventListener('input', function () {
                var error = field.parentElement.querySelector('.field-error');
                if (error && field.value.trim()) {
                    error.textContent = '';
                }
            });
        });
    });
});

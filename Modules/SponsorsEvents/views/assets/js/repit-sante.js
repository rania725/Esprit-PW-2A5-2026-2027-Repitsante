(function () {
    'use strict';

    var menuToggle = document.querySelector('.nav-toggle');
    var frontNavigation = document.querySelector('.front-nav');
    if (menuToggle && frontNavigation) {
        menuToggle.addEventListener('click', function () {
            var isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!isOpen));
            frontNavigation.classList.toggle('is-open', !isOpen);
        });
    }

    var sidebarToggle = document.querySelector('.sidebar-toggle');
    var sidebar = document.querySelector('.admin-sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            var isOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
            sidebarToggle.setAttribute('aria-expanded', String(!isOpen));
            sidebar.classList.toggle('is-open', !isOpen);
        });
    }

    var slider = document.querySelector('[data-slider]');
    if (slider) {
        var slides = Array.prototype.slice.call(slider.querySelectorAll('.hero-slide'));
        var dots = Array.prototype.slice.call(slider.querySelectorAll('.slider-dots button'));
        var status = slider.querySelector('[data-slider-status]');
        var current = 0;
        var timer;

        function showSlide(index) {
            current = (index + slides.length) % slides.length;
            slides.forEach(function (slide, position) {
                slide.classList.toggle('is-active', position === current);
            });
            dots.forEach(function (dot, position) {
                dot.classList.toggle('is-active', position === current);
                dot.setAttribute('aria-pressed', position === current ? 'true' : 'false');
            });
            if (status) {
                status.textContent = 'Diapositive ' + (current + 1) + ' sur ' + slides.length;
            }
        }

        function restartTimer() {
            window.clearInterval(timer);
            timer = window.setInterval(function () {
                showSlide(current + 1);
            }, 5000);
        }

        dots.forEach(function (dot, position) {
            dot.addEventListener('click', function () {
                showSlide(position);
                restartTimer();
            });
        });
        var previous = slider.querySelector('.slider-prev');
        var next = slider.querySelector('.slider-next');
        if (previous) {
            previous.addEventListener('click', function () {
                showSlide(current - 1);
                restartTimer();
            });
        }
        if (next) {
            next.addEventListener('click', function () {
                showSlide(current + 1);
                restartTimer();
            });
        }
        slider.addEventListener('mouseenter', function () {
            window.clearInterval(timer);
        });
        slider.addEventListener('mouseleave', restartTimer);
        showSlide(0);
        restartTimer();
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var online = form.querySelector('[name="en_ligne"]');
            var link = form.querySelector('[name="lien"]');
            if (online && online.checked && link && !link.value.trim()) {
                event.preventDefault();
                link.setCustomValidity('Le lien est obligatoire pour un événement en ligne.');
                link.reportValidity();
            } else if (link) {
                link.setCustomValidity('');
            }

            var start = form.querySelector('[name="date_debut"]');
            var end = form.querySelector('[name="date_fin"]');
            if (start && end && end.value && start.value && end.value <= start.value) {
                event.preventDefault();
                end.setCustomValidity('La date de fin doit être postérieure à la date de début.');
                end.reportValidity();
            } else if (end) {
                end.setCustomValidity('');
            }

            var eventDate = form.querySelector('[name="date"]');
            var eventStatus = form.querySelector('[name="statut"]');
            if (eventDate && eventStatus && eventDate.value) {
                var today = new Date();
                var localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000)
                    .toISOString().slice(0, 10);
                var invalidStatusDate =
                    (eventStatus.value === 'termine' && eventDate.value >= localToday) ||
                    (eventStatus.value === 'en_cours' && eventDate.value !== localToday) ||
                    (eventStatus.value === 'a_venir' && eventDate.value <= localToday);
                if (invalidStatusDate) {
                    event.preventDefault();
                    eventDate.setCustomValidity('La date ne correspond pas au statut sélectionné.');
                    eventDate.reportValidity();
                } else {
                    eventDate.setCustomValidity('');
                }
            }

            var amount = form.querySelector('[name="montant"]');
            if (amount && amount.value !== '' && Number(amount.value) < 0) {
                event.preventDefault();
                amount.setCustomValidity('Le montant ne peut pas être négatif.');
                amount.reportValidity();
            } else if (amount) {
                amount.setCustomValidity('');
            }
        });
    });
}());

/**
 * assets/js/validation.js
 * Validation côté client des formulaires (attributs data-*).
 * La validation PHP reste la référence : ce script n'améliore que l'expérience.
 *
 * Attributs reconnus : required, minlength, maxlength, data-not-past, data-no-sunday,
 * data-time-min / data-time-max, data-step-15, data-max-size (octets), data-types (mimes), type=email
 */
(function () {
  'use strict';

  function checkField(f) {
    var v = (f.type === 'file') ? '' : (f.value || '').trim();
    var label = f.getAttribute('data-label') || 'Ce champ';

    if (f.type === 'file') {
      if (!f.files || !f.files.length) return '';
      var file = f.files[0];
      var max = parseInt(f.getAttribute('data-max-size') || '0', 10);
      if (max && file.size > max) return 'Le fichier ne doit pas dépasser ' + Math.round(max / 1048576) + ' Mo.';
      var types = (f.getAttribute('data-types') || '').split(',').filter(Boolean);
      if (types.length && types.indexOf(file.type) === -1) return 'Format accepté : PDF, JPG ou PNG.';
      return '';
    }

    if (f.hasAttribute('required') && v === '') return label + ' est obligatoire.';
    if (v === '') return '';

    var min = parseInt(f.getAttribute('minlength') || '0', 10);
    var maxl = parseInt(f.getAttribute('maxlength') || '0', 10);
    if (min && v.length < min) return label + ' doit contenir au moins ' + min + ' caractères.';
    if (maxl && v.length > maxl) return label + ' ne doit pas dépasser ' + maxl + ' caractères.';

    if (f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Adresse email invalide.';

    if (f.hasAttribute('data-letters') && !/^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ\s'\-]*$/.test(v))
      return label + ' ne doit contenir que des lettres.';
    if (f.hasAttribute('data-phone') && !/^(\+216)?\d{8}$/.test(v.replace(/\s+/g, '')))
      return 'Téléphone invalide (8 chiffres, ex. 71234567).';

    if (f.type === 'date') {
      if (f.hasAttribute('data-not-past')) {
        var today = new Date(); today.setHours(0, 0, 0, 0);
        if (new Date(v + 'T00:00:00') < today) return 'La date ne peut pas être dans le passé.';
      }
      if (f.hasAttribute('data-no-sunday') && new Date(v + 'T00:00:00').getDay() === 0)
        return 'Aucun créneau le dimanche.';
    }

    if (f.type === 'time') {
      var tmin = f.getAttribute('data-time-min'), tmax = f.getAttribute('data-time-max');
      if ((tmin && v < tmin) || (tmax && v > tmax)) return "L'heure doit être comprise entre " + tmin + ' et ' + tmax + '.';
      if (f.hasAttribute('data-step-15') && parseInt(v.split(':')[1], 10) % 15 !== 0)
        return 'Les créneaux sont fixés par pas de 15 minutes.';
    }
    return '';
  }

  function showError(f, msg) {
    var holder = f.parentNode.querySelector('.field-error[data-for="' + f.name + '"]');
    if (!msg) {
      if (holder) holder.remove();
      f.classList.remove('invalid', 'rs-invalid');
      f.removeAttribute('aria-invalid');
      return;
    }
    if (!holder) {
      holder = document.createElement('div');
      holder.className = 'field-error rs-inline-error';
      holder.setAttribute('data-for', f.name);
      holder.setAttribute('role', 'alert');
      f.insertAdjacentElement('afterend', holder);
    }
    holder.textContent = msg;
    f.classList.add('invalid', 'rs-invalid');
    f.setAttribute('aria-invalid', 'true');
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.setAttribute('novalidate', '');
    var fields = form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]), select, textarea');

    fields.forEach(function (f) {
      f.addEventListener('blur', function () { showError(f, checkField(f)); });
      f.addEventListener('input', function () {
        if (f.classList.contains('rs-invalid')) showError(f, checkField(f));
      });
      f.addEventListener('change', function () { showError(f, checkField(f)); });
    });

    form.addEventListener('submit', function (ev) {
      var firstBad = null;
      fields.forEach(function (f) {
        var msg = checkField(f);
        showError(f, msg);
        if (msg && !firstBad) firstBad = f;
      });
      if (firstBad) { ev.preventDefault(); firstBad.focus(); }
    });
  });

  // Confirmation avant suppression / annulation
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });
})();

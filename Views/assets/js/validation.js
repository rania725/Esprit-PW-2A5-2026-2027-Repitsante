document.querySelectorAll('form[data-validate]').forEach((form) => {
    const controls = Array.from(form.querySelectorAll('input, select, textarea'))
        .filter((control) => control.type !== 'hidden' && !control.disabled);

    form.addEventListener('submit', (event) => {
        form.querySelectorAll('[data-client-error="true"]').forEach((message) => message.remove());
        controls.forEach((control) => {
            control.removeAttribute('aria-invalid');
            const describedBy = (control.getAttribute('aria-describedby') || '')
                .split(/\s+/).filter((id) => !id.endsWith('-client-error'));
            if (describedBy.length) control.setAttribute('aria-describedby', describedBy.join(' '));
            else control.removeAttribute('aria-describedby');
        });

        let firstInvalid = null;
        controls.forEach((control) => {
            let message = '';
            if (control.required && !control.value.trim()) {
                message = 'Ce champ est obligatoire.';
            } else if (control.type === 'email' && control.value && !control.validity.valid) {
                message = 'Entre une adresse e-mail valide.';
            } else if (control.name === 'first_name' || control.name === 'last_name') {
                if (control.value && !/^[\p{L}\p{M}][\p{L}\p{M} .'-]{0,79}$/u.test(control.value.trim())) {
                    message = 'Entre un nom valide (lettres, espaces, apostrophes ou traits d’union).';
                }
            } else if (control.type === 'tel' && control.value) {
                const digits = (control.value.match(/[0-9]/g) || []).length;
                if (!/^\+?[0-9\s().-]+$/.test(control.value) || digits < 6 || digits > 20) {
                    message = 'Entre un numéro valide de 6 à 20 chiffres.';
                }
            } else if (control.type === 'password' && new TextEncoder().encode(control.value).length > 72) {
                message = 'Le mot de passe ne doit pas dépasser 72 octets.';
            } else if (control.type === 'password' && control.minLength > 0 && control.value.length < control.minLength) {
                message = `Le mot de passe doit contenir au moins ${control.minLength} caractères.`;
            } else if (control.name === 'code' && control.value && !/^[0-9]{6}$/.test(control.value)) {
                message = 'Entre le code de vérification à 6 chiffres.';
            } else if (control.dataset.match) {
                const original = form.elements.namedItem(control.dataset.match);
                if (original && control.value !== original.value) {
                    message = 'Les deux mots de passe doivent être identiques.';
                }
            }

            if (!message && !control.validity.valid) {
                message = control.type === 'password'
                    ? 'Vérifie la longueur minimale requise et la limite de 72 caractères.'
                    : 'Vérifie la valeur saisie.';
            }
            if (message) {
                const errorId = `${control.id || control.name}-client-error`;
                const error = document.createElement('p');
                error.className = 'field-error';
                error.id = errorId;
                error.dataset.clientError = 'true';
                error.setAttribute('role', 'alert');
                error.textContent = message;
                control.insertAdjacentElement('afterend', error);
                control.setAttribute('aria-invalid', 'true');
                const describedBy = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
                control.setAttribute('aria-describedby', [...describedBy, errorId].join(' '));
                if (!firstInvalid) firstInvalid = control;
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
        }
    });
});

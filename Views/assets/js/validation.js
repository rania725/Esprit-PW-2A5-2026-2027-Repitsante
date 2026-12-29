(() => {
    const STYLE_ID = 'rs-red-validation-css';
    if (!document.getElementById(STYLE_ID)) {
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
            .rs-invalid,
            [aria-invalid="true"]:not(form) {
                border: 1.8px solid #dc2626 !important;
                background-color: #fef2f2 !important;
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
            }
            .rs-invalid:focus,
            [aria-invalid="true"]:not(form):focus {
                border-color: #b91c1c !important;
                outline: none !important;
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.2) !important;
            }
            .field-error,
            .rs-inline-error {
                display: flex !important;
                align-items: center;
                gap: 6px;
                margin: 5px 0 4px !important;
                color: #dc2626 !important;
                font-size: 0.85rem !important;
                font-weight: 600 !important;
                line-height: 1.35 !important;
                text-align: left !important;
            }
            .field-error::before,
            .rs-inline-error::before {
                content: "!";
                display: inline-grid;
                place-items: center;
                width: 16px;
                height: 16px;
                flex: 0 0 16px;
                border-radius: 50%;
                background: #dc2626;
                color: #fff;
                font-size: 11px;
                font-weight: 800;
                line-height: 1;
            }
        `;
        document.head.appendChild(style);
    }

    const getAnchor = (control) => control.closest('.rs-input-wrap') || control;

    const getMessage = (control, form) => {
        const name = (control.name || control.id || '').toLowerCase();
        const trimmed = control.value.trim();
        if (control.type === 'checkbox' && control.required && !control.checked) {
            return 'Veuillez cocher cette case obligatoire.';
        }
        if (control.required && !trimmed) {
            if (name === 'current_password') return 'Veuillez saisir votre mot de passe actuel.';
            if (name === 'new_password') return 'Veuillez saisir votre nouveau mot de passe.';
            if (name === 'password_confirm' || name === 'new_password_confirm') return 'Veuillez confirmer votre nouveau mot de passe.';
            if (name === 'password') return form.querySelector('[name="current_password"]')
                ? 'Veuillez saisir votre nouveau mot de passe.'
                : 'Veuillez saisir votre mot de passe.';
            if (name === 'email') return 'Veuillez saisir votre adresse e-mail.';
            return 'Ce champ est obligatoire.';
        }
        if (control.type === 'email' && control.value && !control.validity.valid) {
            return 'Veuillez saisir une adresse e-mail valide.';
        }
        if (control.name === 'first_name' || control.name === 'last_name') {
            if (trimmed && !/^[\p{L}\p{M}][\p{L}\p{M} .'-]{0,79}$/u.test(trimmed)) {
                return 'Entre un nom valide (lettres, espaces, apostrophes ou traits d’union).';
            }
        }
        if (control.type === 'tel' && control.value) {
            const digits = (control.value.match(/[0-9]/g) || []).length;
            if (!/^\+?[0-9\s().-]+$/.test(control.value) || digits < 6 || digits > 20) {
                return 'Entre un numéro valide de 6 à 20 chiffres.';
            }
        }
        if (control.type === 'password' && new TextEncoder().encode(control.value).length > 72) {
            return 'Le mot de passe ne doit pas dépasser 72 octets.';
        }
        if (control.type === 'password' && control.value && control.minLength > 0 && control.value.length < control.minLength) {
            return `Le mot de passe doit contenir au moins ${control.minLength} caractères.`;
        }
        if (control.name === 'code' && control.value && !/^[0-9]{6}$/.test(control.value)) {
            return 'Entre le code de vérification à 6 chiffres.';
        }
        if (control.dataset.match) {
            const original = form.elements.namedItem(control.dataset.match);
            if (original && control.value && control.value !== original.value) {
                return 'Les mots de passe ne correspondent pas.';
            }
        }
        if (!control.validity.valid) {
            return control.type === 'password'
                ? 'Le nouveau mot de passe ne respecte pas les règles de sécurité (8 caractères minimum, 72 octets maximum).'
                : 'Veuillez vérifier la valeur saisie.';
        }
        return '';
    };

    const clearControlError = (control) => {
        control.classList.remove('rs-invalid');
        control.removeAttribute('aria-invalid');
        const describedBy = (control.getAttribute('aria-describedby') || '')
            .split(/\s+/).filter((id) => id && !id.endsWith('-client-error'));
        if (describedBy.length) control.setAttribute('aria-describedby', describedBy.join(' '));
        else control.removeAttribute('aria-describedby');

        const anchor = getAnchor(control);
        const next = anchor.nextElementSibling;
        if (next && (next.dataset.clientError === 'true' || next.classList.contains('field-error'))) {
            next.remove();
        }
    };

    const renderControlError = (control, message) => {
        clearControlError(control);
        control.classList.add('rs-invalid');
        control.setAttribute('aria-invalid', 'true');
        const errorId = `${control.id || control.name}-client-error`;
        const error = document.createElement('p');
        error.className = 'field-error';
        error.id = errorId;
        error.dataset.clientError = 'true';
        error.setAttribute('role', 'alert');
        error.textContent = message;
        getAnchor(control).insertAdjacentElement('afterend', error);
        const describedBy = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        control.setAttribute('aria-describedby', [...describedBy, errorId].join(' '));
    };

    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.setAttribute('novalidate', '');
        const controls = Array.from(form.querySelectorAll('input, select, textarea'))
            .filter((control) => control.type !== 'hidden' && !control.disabled);

        form.addEventListener('submit', (event) => {
            form.querySelectorAll('[data-client-error="true"]').forEach((message) => message.remove());
            let firstInvalid = null;
            controls.forEach((control) => {
                const message = getMessage(control, form);
                if (message) {
                    renderControlError(control, message);
                    if (!firstInvalid) firstInvalid = control;
                } else {
                    clearControlError(control);
                }
            });

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        const revalidateIfInvalid = (event) => {
            const control = event.target;
            if (!control || control.type === 'hidden' || control.disabled) return;
            const wasInvalid = control.classList.contains('rs-invalid') || control.getAttribute('aria-invalid') === 'true';
            if (!wasInvalid) return;
            const message = getMessage(control, form);
            if (message) {
                renderControlError(control, message);
            } else {
                clearControlError(control);
            }
        };

        form.addEventListener('input', revalidateIfInvalid);
        form.addEventListener('change', revalidateIfInvalid);
    });
})();

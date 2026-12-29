/**
 * Validation personnalisée Répit Santé — remplace TOUTES les bulles natives orange
 * du navigateur par des bordures rouges, une petite icône d'erreur et des messages
 * rouges inline directement sous chaque champ.
 */
(() => {
    const STYLE_ID = 'rs-red-validation-css';
    if (!document.getElementById(STYLE_ID)) {
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
            .rs-invalid {
                border: 1.8px solid #dc2626 !important;
                background-color: #fef2f2 !important;
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
            }
            .rs-invalid:focus {
                border-color: #b91c1c !important;
                outline: none !important;
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.2) !important;
            }
            .rs-inline-error {
                display: flex !important;
                align-items: center;
                gap: 6px;
                margin: 5px 0 2px !important;
                color: #dc2626 !important;
                font-size: 0.85rem !important;
                font-weight: 600 !important;
                line-height: 1.35 !important;
                text-align: left !important;
            }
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

    const customMessageFor = (el) => {
        const name = (el.name || el.id || '').toLowerCase();
        const labelEl = el.id ? document.querySelector(`label[for="${CSS.escape(el.id)}"]`) : null;
        const labelText = labelEl ? labelEl.textContent.replace(/[*:\s]+$/g, '').trim() : '';

        if (el.validity.valueMissing) {
            if (name === 'current_password') return 'Veuillez saisir votre mot de passe actuel.';
            if (name === 'new_password') return 'Veuillez saisir votre nouveau mot de passe.';
            if (name === 'password_confirm' || name === 'new_password_confirm') return 'Veuillez confirmer votre mot de passe.';
            if (name === 'password') return 'Veuillez saisir votre mot de passe.';
            if (name === 'email') return 'Veuillez saisir votre adresse e-mail.';
            if (labelText) return `Veuillez renseigner : ${labelText}.`;
            return 'Veuillez renseigner ce champ obligatoire.';
        }
        if (el.validity.typeMismatch && el.type === 'email') {
            return 'Veuillez saisir une adresse e-mail valide.';
        }
        if (el.validity.typeMismatch && el.type === 'url') {
            return 'Veuillez saisir une URL valide (ex. https://...).';
        }
        if (el.validity.tooShort) {
            return `Ce champ doit contenir au moins ${el.minLength} caractères.`;
        }
        if (el.validity.tooLong) {
            return `Ce champ ne doit pas dépasser ${el.maxLength} caractères.`;
        }
        if (el.validity.rangeUnderflow) {
            return `La valeur minimale autorisée est ${el.min}.`;
        }
        if (el.validity.rangeOverflow) {
            return `La valeur maximale autorisée est ${el.max}.`;
        }
        if (el.validity.patternMismatch) {
            return el.title || 'Le format saisi est invalide.';
        }
        return '';
    };

    const getErrorAnchor = (el) => {
        const wrap = el.closest('.rs-input-wrap');
        return wrap || el;
    };

    const clearFieldError = (el) => {
        el.classList.remove('rs-invalid');
        el.removeAttribute('aria-invalid');
        const anchor = getErrorAnchor(el);
        const next = anchor.nextElementSibling;
        if (next && next.classList.contains('rs-inline-error')) {
            next.remove();
        }
    };

    const showFieldError = (el, msg) => {
        clearFieldError(el);
        el.classList.add('rs-invalid');
        el.setAttribute('aria-invalid', 'true');
        const p = document.createElement('p');
        p.className = 'rs-inline-error';
        p.setAttribute('role', 'alert');
        p.textContent = msg;
        const anchor = getErrorAnchor(el);
        anchor.insertAdjacentElement('afterend', p);
    };

    const validateField = (el, form) => {
        if (!el || el.disabled || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') {
            return true;
        }
        if (el.type === 'checkbox' && el.required && !el.checked) {
            showFieldError(el, 'Veuillez cocher cette case obligatoire.');
            return false;
        }
        const msg = customMessageFor(el);
        if (msg) {
            showFieldError(el, msg);
            return false;
        }
        // Contrôle spécifique de confirmation de mot de passe
        const name = (el.name || '').toLowerCase();
        if (name === 'password_confirm' || name === 'new_password_confirm') {
            const target = form.querySelector('[name="new_password"]') || form.querySelector('[name="password"]');
            if (target && el.value !== '' && el.value !== target.value) {
                showFieldError(el, 'Les mots de passe ne correspondent pas.');
                return false;
            }
        }
        if (name === 'new_password' && el.value !== '' && el.value.length < 8) {
            showFieldError(el, 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
            return false;
        }
        clearFieldError(el);
        return true;
    };

    const attachForm = (form) => {
        if (!form || form.dataset.rsValidated === '1') return;
        // Skip tiny search bars & chatbot input forms
        if (form.getAttribute('role') === 'search' || form.id === 'chat-form' || form.id === 'form-don' || form.id === 'form-article' || form.hasAttribute('data-validate')) {
            if (!form.hasAttribute('novalidate')) form.setAttribute('novalidate', '');
            return;
        }
        form.dataset.rsValidated = '1';
        form.setAttribute('novalidate', '');

        const fields = () => Array.from(form.querySelectorAll('input, select, textarea'));

        form.addEventListener('submit', (ev) => {
            let firstInvalid = null;
            fields().forEach((el) => {
                if (!validateField(el, form) && !firstInvalid) {
                    firstInvalid = el;
                }
            });
            if (firstInvalid) {
                ev.preventDefault();
                ev.stopPropagation();
                firstInvalid.focus({ preventScroll: false });
            }
        });

        form.addEventListener('input', (ev) => {
            const el = ev.target;
            if (el && el.classList && el.classList.contains('rs-invalid')) {
                validateField(el, form);
            }
        });
        form.addEventListener('change', (ev) => {
            const el = ev.target;
            if (el && el.classList && el.classList.contains('rs-invalid')) {
                validateField(el, form);
            }
        });
    };

    const initAll = () => {
        document.querySelectorAll('form').forEach(attachForm);
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();

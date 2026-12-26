document.addEventListener('DOMContentLoaded', function () {
    function dismissToast(toast) {
        toast.classList.add('toast-leave');
        window.setTimeout(function () {
            toast.remove();
        }, 220);
    }

    function showToast(message, type) {
        var stack = document.querySelector('.toast-stack');
        if (!stack) {
            return;
        }
        var toast = document.createElement('div');
        toast.className = 'notice notice-' + type + ' toast';
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        var content = document.createElement('span');
        content.textContent = message;
        var close = document.createElement('button');
        close.className = 'toast-dismiss';
        close.type = 'button';
        close.setAttribute('aria-label', 'Fermer la notification');
        close.textContent = '×';
        close.addEventListener('click', function () {
            dismissToast(toast);
        });
        toast.appendChild(content);
        toast.appendChild(close);
        stack.appendChild(toast);
        window.setTimeout(function () {
            if (toast.isConnected) {
                dismissToast(toast);
            }
        }, type === 'error' ? 9000 : 5500);
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return;
            }
            event.preventDefault();
            if (form.dataset.confirming === 'true') {
                return;
            }
            form.dataset.confirming = 'true';
            var action = new URL(form.action, window.location.href).searchParams.get('page') || '';
            var isDelete = action.endsWith('-delete');
            var message = form.dataset.confirm || 'Confirmer cette action ?';
            if (!window.Swal) {
                form.dataset.confirming = 'false';
                if (window.confirm(message)) {
                    form.dataset.confirmed = 'true';
                    form.requestSubmit();
                }
                return;
            }
            window.Swal.fire({
                title: isDelete ? 'Confirmer la suppression ?' : 'Confirmer cette action ?',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: isDelete ? 'Supprimer' : 'Continuer',
                cancelButtonText: 'Annuler',
                confirmButtonColor: '#f32972',
                cancelButtonColor: '#082653',
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {
                form.dataset.confirming = 'false';
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.requestSubmit();
                }
            });
        });
    });

    document.querySelectorAll('.toast').forEach(function (toast) {
        var close = toast.querySelector('.toast-dismiss');
        if (close) {
            close.addEventListener('click', function () {
                dismissToast(toast);
            });
        }
        window.setTimeout(function () {
            if (toast.isConnected) {
                dismissToast(toast);
            }
        }, toast.classList.contains('notice-error') ? 9000 : 5500);
    });

    document.querySelectorAll('.button[title], .icon-action[title]').forEach(function (element) {
        element.dataset.tooltip = element.title;
        element.removeAttribute('title');
    });

    var shell = document.querySelector('.admin-shell');
    var sidebarKey = document.body.classList.contains('back-layout')
        ? 'repit-sante-doctor-sidebar-collapsed'
        : 'repit-sante-patient-sidebar-collapsed';
    if (shell && window.localStorage.getItem(sidebarKey) === 'true') {
        shell.classList.add('sidebar-collapsed');
    }
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (toggle) {
        function updateToggleLabel() {
            var expanded = !shell || !shell.classList.contains('sidebar-collapsed');
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            toggle.setAttribute('aria-label', expanded ? 'Réduire la barre latérale' : 'Déployer la barre latérale');
            var label = toggle.querySelector('.sidebar-control-label');
            if (label) {
                label.textContent = expanded ? 'Réduire le menu' : 'Déployer le menu';
            }
        }
        updateToggleLabel();
        toggle.addEventListener('click', function () {
            if (!shell) {
                return;
            }
            shell.classList.toggle('sidebar-collapsed');
            window.localStorage.setItem(sidebarKey, shell.classList.contains('sidebar-collapsed') ? 'true' : 'false');
            updateToggleLabel();
        });
    });

    var theme = window.localStorage.getItem('repit-sante-theme') === 'dark' ? 'dark' : 'light';
    document.documentElement.dataset.theme = theme;
    function updateThemeControls() {
        document.querySelectorAll('[data-theme-toggle]').forEach(function (toggle) {
            var dark = document.documentElement.dataset.theme === 'dark';
            var label = dark ? 'Mode clair' : 'Mode sombre';
            toggle.setAttribute('aria-label', 'Activer le ' + label.toLowerCase());
            var text = toggle.querySelector('.theme-toggle-label');
            if (text) {
                text.textContent = label;
            }
        });
    }
    updateThemeControls();
    document.querySelectorAll('[data-theme-toggle]').forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            theme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = theme;
            window.localStorage.setItem('repit-sante-theme', theme);
            updateThemeControls();
        });
    });

    var scrollTop = document.querySelector('[data-scroll-top]');
    if (scrollTop) {
        window.addEventListener('scroll', function () {
            scrollTop.classList.toggle('is-visible', window.scrollY > 320);
        }, { passive: true });
        scrollTop.addEventListener('click', function () {
            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var revealTargets = document.querySelectorAll('.hero, .page-heading, .content-section, .card');
    if (!reduceMotion && 'IntersectionObserver' in window) {
        var revealObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    var counter = entry.target.querySelector('[data-count-up]');
                    if (counter) {
                        animateCounter(counter);
                    }
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -35px 0px', threshold: 0.08 });
        revealTargets.forEach(function (element, index) {
            element.classList.add('reveal-ready');
            element.style.setProperty('--reveal-delay', Math.min(index % 6, 5) * 45 + 'ms');
            revealObserver.observe(element);
        });
    }

    function animateCounter(element) {
        if (element.dataset.countAnimated === 'true') {
            return;
        }
        var target = Number.parseInt(element.textContent.trim(), 10);
        if (!Number.isFinite(target) || target < 0) {
            return;
        }
        element.dataset.countAnimated = 'true';
        var startTime = null;
        var duration = 650;
        function step(timestamp) {
            if (startTime === null) {
                startTime = timestamp;
            }
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            element.textContent = String(Math.round(target * eased));
            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                element.textContent = String(target);
            }
        }
        window.requestAnimationFrame(step);
    }

    document.querySelectorAll('[data-gemini-summary-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('[data-summary-generate]');
            var loading = form.querySelector('[data-summary-loading]');
            if (button) {
                button.disabled = true;
                button.textContent = 'Génération…';
            }
            if (loading) {
                loading.hidden = false;
            }
            form.setAttribute('aria-busy', 'true');
        });
    });

    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });
    document.querySelectorAll('[data-copy-summary]').forEach(function (button) {
        button.addEventListener('click', function () {
            var summary = document.querySelector(button.dataset.copySummary);
            var status = document.querySelector('[data-copy-summary-status]');
            if (!summary || !status) {
                return;
            }
            if (!navigator.clipboard || !window.isSecureContext) {
                status.textContent = 'La copie n’est pas disponible dans ce navigateur.';
                return;
            }
            navigator.clipboard.writeText(summary.innerText.trim()).then(function () {
                status.textContent = 'Résumé copié.';
            }).catch(function () {
                status.textContent = 'La copie a échoué. Sélectionnez le texte du résumé.';
            });
        });
    });
    document.querySelectorAll('[data-gemini-chat-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('[data-chat-send]');
            var loading = form.querySelector('[data-chat-loading]');
            if (button) {
                button.disabled = true;
                button.textContent = 'Envoi…';
            }
            if (loading) {
                loading.hidden = false;
            }
            form.setAttribute('aria-busy', 'true');
        });
    });
    if (new URLSearchParams(window.location.search).get('print') === '1') {
        window.setTimeout(function () { window.print(); }, 150);
    }

    document.querySelectorAll('.form-validation').forEach(function (form) {
        var fields = Array.prototype.slice.call(form.querySelectorAll('[required][data-validation]'));

        function validDate(value) {
            if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
                return false;
            }
            var parsedDate = new Date(value + 'T00:00:00Z');
            return !Number.isNaN(parsedDate.getTime()) && parsedDate.toISOString().slice(0, 10) === value;
        }

        function todayValue() {
            var today = new Date();
            return today.getFullYear() + '-' +
                String(today.getMonth() + 1).padStart(2, '0') + '-' +
                String(today.getDate()).padStart(2, '0');
        }

        function errorFor(field) {
            var value = field.value;
            var error = '';
            switch (field.dataset.validation) {
                case 'medicaments':
                    if (value === '') {
                        error = 'Veuillez renseigner les médicaments prescrits.';
                    } else if (!value.trim()) {
                        error = 'Veuillez saisir un nom de médicament valide.';
                    }
                    break;
                case 'prescription-date':
                    if (!value) {
                        error = 'La date de prescription est obligatoire.';
                    } else if (!validDate(value)) {
                        error = 'Veuillez saisir une date de prescription valide.';
                    } else if (value > todayValue()) {
                        error = 'La date de prescription ne peut pas être dans le futur.';
                    }
                    break;
                case 'medical-date':
                    if (!value) {
                        error = 'Veuillez renseigner la date de la fiche médicale.';
                    } else if (!validDate(value) || value > todayValue()) {
                        error = 'Veuillez saisir une date valide.';
                    }
                    break;
                case 'blood-type':
                    var validBloodTypes = (field.dataset.validationValues || '').split(',');
                    if (!value) {
                        error = 'Veuillez sélectionner un groupe sanguin.';
                    } else if (validBloodTypes.indexOf(value) === -1) {
                        error = 'Veuillez sélectionner un groupe sanguin valide.';
                    }
                    break;
                case 'patient':
                    if (!Array.prototype.some.call(field.options, function (option) {
                        return option.value === value && (value === '9001' || value === '9002');
                    })) {
                        error = 'Veuillez sélectionner un patient.';
                    }
                    break;
                case 'record':
                    if (!Array.prototype.some.call(field.options, function (option) {
                        return option.value === value && value !== '';
                    })) {
                        error = 'Veuillez sélectionner une fiche médicale.';
                    }
                    break;
                case 'required':
                    if (!value.trim()) {
                        error = field.name === 'maladies'
                            ? 'Veuillez renseigner les antécédents médicaux.'
                            : (field.name === 'description'
                                ? 'Veuillez renseigner la description médicale.'
                                : 'Veuillez renseigner les conseils.');
                    }
                    break;
            }
            return error;
        }

        function validateField(field) {
            var message = errorFor(field);
            var fieldContainer = field.closest('.field');
            var error = fieldContainer ? fieldContainer.querySelector('.field-error') : null;
            var errorText = error ? error.querySelector('.field-error-text') : null;
            if (error && errorText) {
                errorText.textContent = message;
                error.classList.toggle('has-error', Boolean(message));
            }
            field.setAttribute('aria-invalid', message ? 'true' : 'false');
            if (fieldContainer) {
                fieldContainer.classList.toggle('field-invalid', Boolean(message));
            }
            return message;
        }

        form.addEventListener('submit', function (event) {
            var firstInvalid = null;
            fields.forEach(function (field) {
                if (validateField(field) && !firstInvalid) {
                    firstInvalid = field;
                }
            });
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        fields.forEach(function (field) {
            ['input', 'change'].forEach(function (eventName) {
                field.addEventListener(eventName, function () {
                    validateField(field);
                });
            });
        });
    });

    var medicineSearch = document.querySelector('[data-medicine-search]');
    if (medicineSearch) {
        var medicineInput = medicineSearch.querySelector('#medicine-search-query');
        var medicineButton = medicineSearch.querySelector('[data-medicine-search-submit]');
        var medicineStatus = medicineSearch.querySelector('[data-medicine-search-status]');
        var medicineResults = medicineSearch.querySelector('[data-medicine-search-results]');

        function joinedValues(values) {
            return Array.isArray(values)
                ? values.filter(function (value) { return typeof value === 'string' && value.trim(); }).join(' · ')
                : '';
        }

        function appendMedicineField(container, label, value, fallback) {
            var paragraph = document.createElement('p');
            var heading = document.createElement('strong');
            heading.textContent = label + ': ';
            paragraph.appendChild(heading);
            paragraph.appendChild(document.createTextNode(value || fallback || ''));
            container.appendChild(paragraph);
        }

        function renderMedicine(item) {
            var article = document.createElement('article');
            article.className = 'medicine-result';
            var heading = document.createElement('h3');
            heading.textContent = joinedValues(item.brand_names) || 'Nom commercial non renseigné';
            article.appendChild(heading);
            appendMedicineField(article, 'Substances actives / nom générique', joinedValues(item.active_ingredients), 'Non renseignés dans le résultat');
            appendMedicineField(article, 'Fabricant', joinedValues(item.manufacturers), 'Non renseigné');

            var detailsContent = document.createElement('div');
            detailsContent.className = 'medicine-result-details-content';
            appendMedicineField(detailsContent, 'Utilisation prévue', joinedValues(item.purpose), 'Non renseignée');
            appendMedicineField(detailsContent, 'Indications', joinedValues(item.indications), 'Non renseignées');
            appendMedicineField(detailsContent, 'Avertissements', joinedValues(item.warnings), 'Non renseignés');

            var details = document.createElement('details');
            details.className = 'medicine-result-details';
            var summary = document.createElement('summary');
            summary.textContent = 'Afficher les informations de l’étiquette';
            details.appendChild(summary);
            details.appendChild(detailsContent);
            article.appendChild(details);

            var source = document.createElement('a');
            source.href = 'https://open.fda.gov/apis/drug/label/';
            source.target = '_blank';
            source.rel = 'noopener noreferrer';
            source.textContent = 'Source officielle openFDA';
            article.appendChild(source);
            medicineResults.appendChild(article);
        }

        async function searchMedicines() {
            var query = medicineInput.value.trim();
            if (query.length < 2) {
                medicineResults.replaceChildren();
                medicineStatus.textContent = 'Saisissez au moins deux caractères.';
                medicineInput.focus();
                return;
            }

            var endpoint = new URL(medicineSearch.dataset.endpoint, window.location.href);
            endpoint.searchParams.set('q', query);
            medicineButton.disabled = true;
            medicineSearch.setAttribute('aria-busy', 'true');
            medicineResults.replaceChildren();
            medicineStatus.classList.add('is-loading');
            medicineStatus.textContent = 'Recherche des informations openFDA…';

            try {
                var response = await fetch(endpoint.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                var payload;
                try {
                    payload = await response.json();
                } catch (error) {
                    throw new Error('La réponse du serveur de recherche est invalide.');
                }
                if (!response.ok) {
                    throw new Error(payload && typeof payload.error === 'string'
                        ? payload.error
                        : 'La recherche openFDA a échoué (HTTP ' + response.status + ').');
                }
                if (!payload || !Array.isArray(payload.items)) {
                    throw new Error('La réponse openFDA ne contient pas de résultats exploitables.');
                }
                if (payload.items.length === 0) {
                    medicineStatus.textContent = 'Aucun résultat trouvé dans openFDA.';
                    return;
                }

                payload.items.forEach(renderMedicine);
                medicineStatus.textContent = payload.items.length + ' résultat(s). Vérifiez chaque information avant toute décision.';
            } catch (error) {
                medicineResults.replaceChildren();
                var message = error instanceof Error
                    ? error.message
                    : 'Connexion à openFDA impossible. Vérifiez la connexion puis réessayez.';
                medicineStatus.textContent = message;
                showToast(message, 'error');
            } finally {
                medicineButton.disabled = false;
                medicineSearch.removeAttribute('aria-busy');
                medicineStatus.classList.remove('is-loading');
            }
        }

        medicineButton.addEventListener('click', searchMedicines);
        medicineInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchMedicines();
            }
        });
    }
});

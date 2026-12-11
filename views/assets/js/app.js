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
            medicineResults.replaceChildren();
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
                medicineStatus.textContent = error instanceof Error
                    ? error.message
                    : 'Connexion à openFDA impossible. Vérifiez la connexion puis réessayez.';
            } finally {
                medicineButton.disabled = false;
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

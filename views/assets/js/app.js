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

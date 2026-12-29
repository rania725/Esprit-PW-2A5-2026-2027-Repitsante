(() => {
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    document.querySelectorAll('[data-speech-target]').forEach((button) => {
        const field = document.getElementById(button.dataset.speechTarget);
        const status = document.querySelector(`[data-speech-status="${button.dataset.speechTarget}"]`);
        if (!field) return;

        const setStatus = (message) => {
            if (status) status.textContent = message;
        };
        if (!Recognition) {
            button.disabled = true;
            setStatus('La dictée locale en français n’est pas disponible dans ce navigateur. Essaie Chrome à jour sur ordinateur.');
            return;
        }

        let recognition = null;
        let active = false;
        let recognitionFailed = false;
        const language = 'fr-FR';
        const updateButton = () => {
            button.textContent = active ? '■ Arrêter la dictée' : '🎙 Dicter';
            button.setAttribute('aria-pressed', String(active));
        };

        async function prepareLocalFrench() {
            const probe = new Recognition();
            if (!('processLocally' in probe)) {
                throw new Error('Ce navigateur ne garantit pas le traitement local de la voix.');
            }
            if (typeof Recognition.available !== 'function') return;

            // Certains navigateurs ont un modèle français local, mais pas au
            // niveau « dictée ». Essayer les niveaux par ordre de qualité.
            for (const quality of ['dictation', 'conversation', 'command']) {
                const options = { langs: [language], processLocally: true, quality };
                const availability = await Recognition.available(options);
                if (availability === 'available') return;
                if ((availability === 'downloadable' || availability === 'downloading') && typeof Recognition.install === 'function') {
                    setStatus('Préparation du modèle français sur cet appareil…');
                    const installed = await Recognition.install(options);
                    if (installed) return;
                }
            }
            throw new Error('Aucun modèle français local n’est disponible dans cette installation de Chrome. Vérifie que Chrome est à jour, puis réessaie.');
        }

        button.addEventListener('click', async () => {
            if (active) {
                recognition?.stop();
                return;
            }
            button.disabled = true;
            setStatus('Vérification de la dictée locale…');
            try {
                await prepareLocalFrench();
                recognition = new Recognition();
                recognition.lang = language;
                recognition.continuous = true;
                recognition.interimResults = false;
                recognition.processLocally = true;
                recognition.onresult = (event) => {
                    const phrases = [];
                    for (let index = event.resultIndex; index < event.results.length; index += 1) {
                        if (event.results[index].isFinal) phrases.push(event.results[index][0].transcript.trim());
                    }
                    const texte = phrases.filter(Boolean).join(' ');
                    if (!texte) return;
                    field.value += `${field.value && !/\s$/.test(field.value) ? ' ' : ''}${texte}`;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                };
                recognition.onerror = (event) => {
                    recognitionFailed = true;
                    const messages = {
                        'not-allowed': 'Autorise le microphone dans le navigateur pour dicter.',
                        'service-not-allowed': 'Le modèle local français n’est pas installé ou autorisé.',
                        'audio-capture': 'Aucun microphone utilisable n’a été trouvé.',
                        'no-speech': 'Aucune parole détectée. Tu peux réessayer.',
                    };
                    setStatus(messages[event.error] || 'La dictée a rencontré un problème. Réessaie.');
                };
                recognition.onstart = () => {
                    recognitionFailed = false;
                    active = true;
                    updateButton();
                    setStatus('Écoute en cours — transcription traitée sur cet appareil.');
                };
                recognition.onend = () => {
                    active = false;
                    updateButton();
                    if (!recognitionFailed && button.isConnected && !button.disabled) setStatus('Dictée arrêtée. Tu peux relire le texte avant l’envoi.');
                };
                recognition.start();
            } catch (error) {
                setStatus(error instanceof Error ? error.message : 'La dictée locale n’a pas pu démarrer.');
            } finally {
                button.disabled = false;
            }
        });
        updateButton();
    });
})();

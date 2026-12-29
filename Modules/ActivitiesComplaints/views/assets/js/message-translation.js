(() => {
    const buttons = [...document.querySelectorAll('[data-translate-message]')];
    const sourceSelect = document.querySelector('[data-translation-source]');
    const targetSelect = document.querySelector('[data-translation-target]');
    const status = document.querySelector('[data-translation-status]');
    if (!buttons.length) return;

    const translatorCache = new Map();
    const setStatus = (message) => {
        if (status) status.textContent = message;
    };

    const createTranslator = (sourceLanguage, targetLanguage) => {
        const key = `${sourceLanguage}:${targetLanguage}`;
        if (translatorCache.has(key)) return translatorCache.get(key);
        if (!('Translator' in window)) {
            throw new Error('La traduction locale requiert Chrome 138 ou une version compatible sur ordinateur.');
        }
        setStatus('Préparation du modèle de traduction sur cet appareil…');
        const promise = window.Translator.create({
            sourceLanguage,
            targetLanguage,
            monitor(monitor) {
                monitor.addEventListener('downloadprogress', (event) => {
                    setStatus(`Téléchargement du modèle de langue : ${Math.round(event.loaded * 100)} %`);
                });
            },
        });
        translatorCache.set(key, promise);
        promise.catch(() => translatorCache.delete(key));
        return promise;
    };

    if (!('Translator' in window)) {
        setStatus('Traduction locale indisponible dans ce navigateur. Utilise Chrome 138 ou plus récent sur ordinateur.');
    } else if (targetSelect) {
        setStatus('Traduction locale sur cet appareil. Au premier usage, Chrome peut télécharger le modèle de langue.');
    }

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            const item = button.closest('.thread-message');
            const sourceElement = item?.querySelector('[data-translation-source-text]');
            const resultElement = item?.querySelector('[data-translation-result]');
            if (!sourceElement || !resultElement) return;
            if (button.dataset.translated === 'true') {
                resultElement.hidden = true;
                delete button.dataset.translated;
                button.textContent = 'Traduire';
                return;
            }

            const sourceLanguage = sourceSelect?.value || 'fr';
            const targetLanguage = targetSelect?.value || 'ar';
            if (sourceLanguage === targetLanguage) {
                resultElement.textContent = sourceElement.textContent;
                resultElement.lang = targetLanguage;
                resultElement.dir = targetLanguage === 'ar' ? 'rtl' : 'ltr';
                resultElement.hidden = false;
                setStatus('Le message est déjà dans la langue choisie.');
                return;
            }

            button.disabled = true;
            button.textContent = 'Traduction…';
            resultElement.hidden = true;
            try {
                const original = sourceElement.textContent || '';
                const translator = await createTranslator(sourceLanguage, targetLanguage);
                const usage = typeof translator.measureInputUsage === 'function'
                    ? await translator.measureInputUsage(original)
                    : 0;
                if (translator.inputQuota && usage > translator.inputQuota) {
                    throw new Error('Ce message est trop long pour une seule traduction.');
                }
                const translated = await translator.translate(original);
                resultElement.textContent = translated;
                resultElement.lang = targetLanguage;
                resultElement.dir = targetLanguage === 'ar' ? 'rtl' : 'ltr';
                resultElement.hidden = false;
                button.textContent = 'Masquer la traduction';
                button.dataset.translated = 'true';
                setStatus('Traduction terminée. Compare le résultat avec le message original.');
            } catch (error) {
                const message = error instanceof Error ? error.message : 'Traduction indisponible.';
                setStatus(message);
                button.textContent = 'Réessayer';
            } finally {
                button.disabled = false;
            }
        });
    });
})();

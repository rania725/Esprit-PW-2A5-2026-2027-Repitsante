(() => {
    const button = document.querySelector('[data-voice-record]');
    const fileInput = document.querySelector('[data-voice-file]');
    const status = document.querySelector('[data-voice-status]');
    const preview = document.querySelector('[data-voice-preview]');
    const form = button?.closest('form');
    if (!button || !fileInput || !status || !preview) return;

    const maximumBytes = 2 * 1024 * 1024;
    const maximumDurationMs = 120000;
    let recorder = null;
    let stream = null;
    let parts = [];
    let stopTimer = null;
    let previewUrl = null;

    const setStatus = (message) => { status.textContent = message; };
    const clearPreview = () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        preview.removeAttribute('src');
        preview.hidden = true;
    };
    const extensionFor = (mime) => {
        if (mime.includes('ogg')) return 'ogg';
        if (mime.includes('mp4') || mime.includes('m4a')) return 'm4a';
        if (mime.includes('mpeg')) return 'mp3';
        if (mime.includes('wav')) return 'wav';
        if (mime.includes('aac')) return 'aac';
        return 'webm';
    };
    const attachRecording = (blob) => {
        if (blob.size < 1 || blob.size > maximumBytes) {
            fileInput.value = '';
            clearPreview();
            setStatus('L’enregistrement dépasse 2 Mo ou est vide. Fais une prise plus courte.');
            return;
        }
        const mime = blob.type || 'audio/webm';
        const file = new File([blob], `reclamation-vocale.${extensionFor(mime)}`, { type: mime });
        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;
        clearPreview();
        previewUrl = URL.createObjectURL(blob);
        preview.src = previewUrl;
        preview.hidden = false;
        setStatus('Enregistrement prêt. Il sera envoyé avec la réclamation quand tu valideras le formulaire.');
    };

    fileInput.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (!file) {
            clearPreview();
            return;
        }
        if (file.size < 1 || file.size > maximumBytes || !file.type.startsWith('audio/')) {
            fileInput.value = '';
            clearPreview();
            setStatus('Choisis un fichier audio de moins de 2 Mo.');
            return;
        }
        clearPreview();
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        setStatus(`Fichier prêt à être envoyé (${(file.size / 1024).toFixed(0)} Ko).`);
    });

    button.addEventListener('click', async () => {
        if (recorder?.state === 'recording') {
            recorder.stop();
            return;
        }
        if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
            setStatus('L’enregistrement vocal n’est pas disponible dans ce navigateur. Choisis un fichier audio à la place.');
            return;
        }
        try {
            fileInput.value = '';
            clearPreview();
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const types = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4'];
            const mimeType = types.find((type) => MediaRecorder.isTypeSupported(type));
            recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
            parts = [];
            recorder.addEventListener('dataavailable', (event) => {
                if (event.data?.size) parts.push(event.data);
            });
            recorder.addEventListener('stop', () => {
                window.clearTimeout(stopTimer);
                stream?.getTracks().forEach((track) => track.stop());
                stream = null;
                button.textContent = '● Enregistrer à nouveau';
                attachRecording(new Blob(parts, { type: recorder.mimeType || 'audio/webm' }));
            }, { once: true });
            recorder.start();
            button.textContent = '■ Arrêter l’enregistrement';
            setStatus('Enregistrement en cours. La durée est limitée à deux minutes.');
            stopTimer = window.setTimeout(() => {
                if (recorder?.state === 'recording') recorder.stop();
            }, maximumDurationMs);
        } catch (error) {
            stream?.getTracks().forEach((track) => track.stop());
            stream = null;
            setStatus(error?.name === 'NotAllowedError'
                ? 'Autorise le microphone dans le navigateur pour enregistrer.'
                : 'Le microphone ne peut pas démarrer. Vérifie les réglages du navigateur.');
        }
    });

    form?.addEventListener('submit', (event) => {
        if (recorder?.state === 'recording') {
            event.preventDefault();
            recorder.stop();
            setStatus('Enregistrement arrêté. Vérifie le lecteur, puis renvoie le formulaire.');
        }
    });
})();

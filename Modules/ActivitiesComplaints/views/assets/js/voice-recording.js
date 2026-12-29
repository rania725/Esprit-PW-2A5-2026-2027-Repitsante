/**
 * Studio vocal moderne — Répit Santé (réclamations & messages vocaux).
 * Chronomètre temps réel (limite 2 min), indicateur pulsant, visualisation audio,
 * boutons Arrêter / Écouter / Supprimer et recommencer, gestion propre des permissions micro.
 */
(() => {
    const button = document.querySelector('[data-voice-record]');
    const fileInput = document.querySelector('[data-voice-file]');
    const status = document.querySelector('[data-voice-status]');
    const preview = document.querySelector('[data-voice-preview]');
    if (!button || !fileInput || !status || !preview) return;

    const maximumBytes = 2 * 1024 * 1024;
    const maximumDurationMs = 120000;
    let recorder = null;
    let stream = null;
    let parts = [];
    let stopTimer = null;
    let tickTimer = null;
    let startedAt = 0;
    let previewUrl = null;
    let audioCtx = null;
    let rafId = null;

    // UI enrichie autour des contrôles existants
    const ui = document.createElement('div');
    ui.style.cssText = 'display:none;align-items:center;gap:12px;flex-wrap:wrap;margin:10px 0;padding:10px 14px;border-radius:12px;background:#fff0f7;border:1px solid #f5c9dd;';
    const dot = document.createElement('span');
    dot.style.cssText = 'width:12px;height:12px;border-radius:50%;background:#e11d48;display:inline-block;animation:rsPulse 1s infinite;';
    const timer = document.createElement('strong');
    timer.textContent = '00:00 / 02:00';
    timer.style.cssText = 'color:#082653;font-variant-numeric:tabular-nums;font-size:.92rem;';
    const canvas = document.createElement('canvas');
    canvas.width = 160;
    canvas.height = 28;
    canvas.style.cssText = 'border-radius:6px;background:#fff;border:1px solid #f3c4d7;';
    ui.append(dot, timer, canvas);
    button.insertAdjacentElement('afterend', ui);

    const resetBtn = document.createElement('button');
    resetBtn.type = 'button';
    resetBtn.textContent = '🗑️ Supprimer et recommencer';
    resetBtn.style.cssText = 'display:none;margin:8px 0 0;padding:7px 14px;border-radius:10px;border:1px solid #f3bfd0;background:#fff0f4;color:#b42350;font-weight:700;cursor:pointer;';
    preview.insertAdjacentElement('afterend', resetBtn);

    if (!document.getElementById('rs-pulse-style')) {
        const st = document.createElement('style');
        st.id = 'rs-pulse-style';
        st.textContent = '@keyframes rsPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.35;transform:scale(1.25)}}';
        document.head.appendChild(st);
    }

    const fmt = (ms) => {
        const s = Math.floor(ms / 1000);
        return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    };
    const setStatus = (msg, isErr = false) => {
        status.textContent = msg;
        status.style.color = isErr ? '#b42350' : '#475569';
        status.style.fontWeight = isErr ? '700' : '500';
    };
    const stopMeters = () => {
        if (tickTimer) { window.clearInterval(tickTimer); tickTimer = null; }
        if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
        if (audioCtx) { audioCtx.close().catch(() => {}); audioCtx = null; }
        ui.style.display = 'none';
    };
    const clearPreview = () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        preview.removeAttribute('src');
        preview.hidden = true;
        preview.style.display = 'none';
        resetBtn.style.display = 'none';
    };
    const showPreview = (blobOrFile) => {
        clearPreview();
        previewUrl = URL.createObjectURL(blobOrFile);
        preview.src = previewUrl;
        preview.hidden = false;
        preview.style.display = 'block';
        preview.load();
        resetBtn.style.display = 'inline-flex';
    };
    const extensionFor = (mime) => {
        if (mime.includes('ogg')) return 'ogg';
        if (mime.includes('mp4') || mime.includes('m4a')) return 'm4a';
        if (mime.includes('mpeg')) return 'mp3';
        if (mime.includes('wav')) return 'wav';
        if (mime.includes('aac')) return 'aac';
        return 'webm';
    };
    const drawWaveform = (mediaStream) => {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            audioCtx = new Ctx();
            const src = audioCtx.createMediaStreamSource(mediaStream);
            const analyser = audioCtx.createAnalyser();
            analyser.fftSize = 64;
            src.connect(analyser);
            const data = new Uint8Array(analyser.frequencyBinCount);
            const ctx = canvas.getContext('2d');
            const render = () => {
                rafId = requestAnimationFrame(render);
                analyser.getByteFrequencyData(data);
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                const w = canvas.width / data.length;
                data.forEach((v, i) => {
                    const h = Math.max(2, (v / 255) * canvas.height);
                    ctx.fillStyle = '#f32972';
                    ctx.fillRect(i * w, (canvas.height - h) / 2, Math.max(1, w - 2), h);
                });
            };
            render();
        } catch {}
    };

    const attachRecording = (blob) => {
        if (!blob || blob.size < 1) {
            fileInput.value = '';
            clearPreview();
            setStatus('L’enregistrement est vide. Vérifiez votre microphone et réessayez.', true);
            return;
        }
        if (blob.size > maximumBytes) {
            fileInput.value = '';
            clearPreview();
            setStatus('L’enregistrement dépasse 2 Mo. Effectuez une prise plus courte (max 2 min).', true);
            return;
        }
        const mime = blob.type || 'audio/webm';
        const file = new File([blob], `reclamation-vocale.${extensionFor(mime)}`, { type: mime });
        if (typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
        }
        showPreview(blob);
        setStatus(`✅ Audio prêt (${(blob.size / 1024).toFixed(0)} Ko). Écoutez-le puis envoyez le formulaire.`);
    };

    // Initial state: masquer le lecteur vide 0:00 / 0:00
    clearPreview();

    resetBtn.addEventListener('click', () => {
        fileInput.value = '';
        clearPreview();
        button.textContent = '🎙️ Enregistrer ma voix';
        setStatus('Enregistrement supprimé. Vous pouvez recommencer ou choisir un fichier audio.');
    });

    fileInput.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (!file) { clearPreview(); return; }
        if (file.size < 1 || file.size > maximumBytes || !file.type.startsWith('audio/')) {
            fileInput.value = '';
            clearPreview();
            setStatus('Choisissez un fichier audio valide (max 2 Mo : webm, ogg, mp3, m4a, wav).', true);
            return;
        }
        showPreview(file);
        setStatus(`✅ Fichier prêt (${(file.size / 1024).toFixed(0)} Ko).`);
    });

    button.addEventListener('click', async () => {
        if (recorder && recorder.state === 'recording') {
            recorder.stop();
            return;
        }
        if (!navigator.mediaDevices?.getUserMedia || typeof window.MediaRecorder === 'undefined') {
            setStatus('⚠️ Votre navigateur ne prend pas en charge l’enregistrement micro. Importez un fichier audio ci-dessous.', true);
            return;
        }
        try {
            fileInput.value = '';
            clearPreview();
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
            const mimeType = candidates.find((t) => MediaRecorder.isTypeSupported?.(t));
            recorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
            parts = [];
            recorder.addEventListener('dataavailable', (ev) => {
                if (ev.data && ev.data.size > 0) parts.push(ev.data);
            });
            recorder.addEventListener('stop', () => {
                window.clearTimeout(stopTimer);
                stopMeters();
                if (stream) { stream.getTracks().forEach((t) => t.stop()); stream = null; }
                button.textContent = '🎙️ Enregistrer à nouveau';
                attachRecording(new Blob(parts, { type: recorder.mimeType || 'audio/webm' }));
            }, { once: true });

            recorder.start(250);
            startedAt = Date.now();
            ui.style.display = 'flex';
            timer.textContent = '00:00 / 02:00';
            tickTimer = window.setInterval(() => {
                timer.textContent = fmt(Date.now() - startedAt) + ' / 02:00';
            }, 500);
            drawWaveform(stream);
            button.textContent = '⏹️ Arrêter l’enregistrement';
            setStatus('🔴 Enregistrement en cours (maximum 2 minutes)…');
            stopTimer = window.setTimeout(() => {
                if (recorder && recorder.state === 'recording') recorder.stop();
            }, maximumDurationMs);
        } catch (err) {
            stopMeters();
            if (stream) { stream.getTracks().forEach((t) => t.stop()); stream = null; }
            setStatus('⚠️ Accès au microphone refusé ou indisponible. Autorisez le micro dans votre navigateur ou importez un fichier audio.', true);
        }
    });
})();

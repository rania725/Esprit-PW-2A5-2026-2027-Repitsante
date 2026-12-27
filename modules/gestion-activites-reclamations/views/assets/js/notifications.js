(() => {
    const script = document.currentScript;
    const streamUrl = script?.dataset.streamUrl;
    if (!streamUrl || !('EventSource' in window)) return;

    const stack = document.createElement('div');
    stack.className = 'live-notification-stack';
    stack.setAttribute('aria-live', 'polite');
    stack.setAttribute('aria-relevant', 'additions');
    document.body.appendChild(stack);

    const source = new EventSource(streamUrl);
    source.addEventListener('notification', (event) => {
        let data;
        try {
            data = JSON.parse(event.data);
        } catch {
            return;
        }
        const link = document.createElement('a');
        link.className = 'live-notification';
        link.href = data.url || '#';
        const title = document.createElement('strong');
        title.textContent = data.title || 'Nouvelle notification';
        const message = document.createElement('span');
        message.textContent = data.message || '';
        link.append(title, message);
        stack.appendChild(link);
        window.setTimeout(() => link.remove(), 15000);
    });
})();

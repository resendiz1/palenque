const POLL_INTERVAL_MS = 5000;

export const initRoomComments = () => {
    const root = document.querySelector('#room-comments');
    if (!root || root.dataset.bound === '1') return;

    const list = root.querySelector('[data-comment-list]');
    const apiUrl = root.dataset.url;
    if (!list || !apiUrl) return;

    root.dataset.bound = '1';

    const countEl = document.querySelector('[data-comment-count]');
    const form = document.querySelector('#room-comment-form');
    const errorEl = document.querySelector('[data-comment-error]');

    let lastHtml = list.innerHTML;
    let timer = null;

    const render = (html, count) => {
        if (typeof html === 'string' && html !== lastHtml) {
            list.innerHTML = html;
            lastHtml = list.innerHTML;
        }
        if (countEl && typeof count === 'number') {
            countEl.textContent = `${count} ${count === 1 ? 'mensaje' : 'mensajes'}`;
        }
    };

    const setError = (message) => {
        if (!errorEl) return;
        errorEl.textContent = message || '';
        errorEl.hidden = !message;
    };

    const load = async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(apiUrl, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) return;
            const data = await response.json();
            render(data.html, data.count);
        } catch {
            // Se reintenta en el siguiente ciclo.
        }
    };

    const submit = async (event) => {
        event.preventDefault();
        setError('');

        const input = form.querySelector('input[name="body"]');
        const button = form.querySelector('button[type="submit"]');
        const body = input ? input.value.trim() : '';

        if (body === '') {
            setError('Escribe un comentario antes de enviar.');
            input?.focus();
            return;
        }

        if (button) button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 422) {
                let payload = null;
                try {
                    payload = await response.json();
                } catch {
                    payload = null;
                }
                setError(payload?.errors?.body?.[0] || 'No se pudo publicar el comentario.');
                return;
            }

            if (!response.ok) {
                setError('No se pudo publicar el comentario. Intenta de nuevo.');
                return;
            }

            const data = await response.json();
            if (input) input.value = '';
            render(data.html, data.count);
            input?.focus();
        } catch {
            setError('No se pudo conectar. Revisa tu conexión e intenta de nuevo.');
        } finally {
            if (button) button.disabled = false;
        }
    };

    const stop = () => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const start = () => {
        if (timer === null) timer = window.setInterval(load, POLL_INTERVAL_MS);
    };

    if (form) form.addEventListener('submit', submit);

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else {
            load();
            start();
        }
    });

    start();
};

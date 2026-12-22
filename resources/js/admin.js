const adminForm = document.getElementById('stream-form');

if (adminForm) {
    const streamDialog = document.getElementById('stream-dialog');
    const modalFrame = document.getElementById('modal-embed-frame');
    const modalEmpty = document.getElementById('modal-embed-empty');
    const modalError = document.getElementById('modal-embed-error');
    const modalErrorText = document.getElementById('modal-embed-error-text');
    const formError = document.getElementById('embed-error-text');
    const embedInput = document.getElementById('stream-embed');
    const previewUrl = adminForm.dataset.previewUrl;
    const storeUrl = adminForm.dataset.storeUrl;
    const updateTemplate = adminForm.dataset.updateTemplate;
    const formTitle = document.getElementById('stream-form-title');
    const saveLabel = document.getElementById('save-stream');
    const cancelEdit = document.getElementById('cancel-stream-edit');
    const methodField = adminForm.querySelector('input[name="_method"]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const codeInput = adminForm.querySelector('[name="code"]');
    const regenerateButton = document.getElementById('regenerate-stream-code');

    let previewTimer = null;

    const randomSuffix = (length) => {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let suffix = '';
        for (let i = 0; i < length; i += 1) {
            suffix += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return suffix;
    };

    const generateStreamCode = () => {
        const now = new Date();
        const date = [
            now.getFullYear(),
            String(now.getMonth() + 1).padStart(2, '0'),
            String(now.getDate()).padStart(2, '0'),
        ].join('');
        return `${date}-${randomSuffix(3)}`;
    };

    const openDialog = () => {
        if (!streamDialog) return;
        if (!streamDialog.open) streamDialog.showModal();
    };

    const renderModalEmbed = (src) => {
        if (!modalFrame) return;

        if (src) {
            if (modalFrame.getAttribute('src') !== src) modalFrame.src = src;
            modalFrame.hidden = false;
            if (modalEmpty) modalEmpty.hidden = true;
            if (modalError) modalError.hidden = true;
        } else {
            modalFrame.hidden = true;
            modalFrame.removeAttribute('src');
            if (modalEmpty) modalEmpty.hidden = false;
        }
    };

    const showError = (message) => {
        if (formError) {
            formError.textContent = message;
            formError.hidden = false;
        }
        if (modalError) modalError.hidden = false;
        if (modalErrorText) modalErrorText.textContent = message;
        if (modalFrame) modalFrame.hidden = true;
        if (modalEmpty) modalEmpty.hidden = true;
    };

    const clearError = () => {
        if (formError) formError.hidden = true;
        if (modalError) modalError.hidden = true;
    };

    const setColorChoice = (name, value) => {
        adminForm.querySelectorAll(`input[name="${name}"]`).forEach((input) => {
            input.checked = input.value === value;
        });
    };

    const resetUi = () => {
        adminForm.action = storeUrl;
        if (methodField) methodField.value = 'POST';
        if (formTitle) formTitle.textContent = 'Nueva transmisión';
        if (saveLabel) saveLabel.textContent = 'Guardar transmisión';
        if (cancelEdit) cancelEdit.hidden = true;
        if (regenerateButton) regenerateButton.hidden = false;
        if (codeInput) codeInput.value = generateStreamCode();
        setColorChoice('left_color', 'rojo');
        setColorChoice('right_color', 'verde');
        renderModalEmbed('');
        clearError();
    };

    const clearForm = () => {
        adminForm.reset();
        resetUi();
    };

    const runPreview = async () => {
        const value = embedInput?.value.trim() || '';
        clearError();
        if (!value) {
            renderModalEmbed('');
            return;
        }
        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ embed: value }),
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok) {
                showError(payload.reason || 'No se pudo validar el embed.');
                return;
            }
            if (modalFrame && payload.platform_label) {
                modalFrame.title = `Vista previa de ${payload.platform_label}`;
            }
            renderModalEmbed(payload.embed_src || '');
        } catch {
            showError('No se pudo validar el embed en este momento.');
        }
    };

    if (embedInput) {
        embedInput.addEventListener('input', () => {
            clearTimeout(previewTimer);
            previewTimer = setTimeout(runPreview, 450);
        });
    }

    document.getElementById('preview-embed')?.addEventListener('click', () => {
        clearTimeout(previewTimer);
        runPreview();
    });

    document.getElementById('open-stream-form')?.addEventListener('click', () => {
        clearForm();
        openDialog();
    });

    regenerateButton?.addEventListener('click', () => {
        if (codeInput) codeInput.value = generateStreamCode();
    });

    adminForm.addEventListener('reset', () => {
        window.setTimeout(resetUi, 0);
    });

    adminForm.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement)) return;
        if (target.name !== 'left_color' && target.name !== 'right_color') return;
        const otherName = target.name === 'left_color' ? 'right_color' : 'left_color';
        setColorChoice(otherName, target.value === 'rojo' ? 'verde' : 'rojo');
    });

    cancelEdit?.addEventListener('click', clearForm);

    streamDialog?.addEventListener('close', clearForm);

    if (streamDialog?.dataset.openOnLoad === 'true') {
        openDialog();
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-edit-stream]');
        if (!button) return;
        const stream = JSON.parse(button.dataset.editStream || '{}');

        adminForm.action = updateTemplate.replace('__ID__', stream.id);
        if (methodField) methodField.value = 'PUT';
        if (formTitle) formTitle.textContent = `Editar ${stream.code || ''}`;
        if (saveLabel) saveLabel.textContent = 'Guardar cambios';
        if (cancelEdit) cancelEdit.hidden = false;
        if (regenerateButton) regenerateButton.hidden = true;

        adminForm.querySelector('[name="code"]').value = stream.code || '';
        adminForm.querySelector('[name="title"]').value = stream.title || '';
        setColorChoice('left_color', stream.left_color || 'rojo');
        setColorChoice('right_color', stream.right_color || 'verde');
        adminForm.querySelector('[name="start_at"]').value = stream.start_at || '';
        if (embedInput) embedInput.value = stream.embed_input || '';

        clearError();
        renderModalEmbed(stream.embed_url || stream.embed_src || '');
        openDialog();
    });

    const replaceAdminPanel = (html) => {
        const current = document.querySelector('.admin-grid');
        if (!current) return;
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        const next = template.content.firstElementChild;
        if (next) current.replaceWith(next);
    };

    document.addEventListener('palenque:ajax-success', (event) => {
        const { form, payload } = event.detail || {};
        if (form?.id !== 'stream-form' || !payload?.panel) return;

        replaceAdminPanel(payload.panel);

        if (payload.stream_id) {
            const url = new URL(window.location.href);
            url.searchParams.set('stream', String(payload.stream_id));
            window.history.replaceState({}, '', url);
        }

        streamDialog?.close();
        window.showToast?.(payload.message || 'Transmisión guardada.', {
            icon: payload.icon || 'stream',
            tone: payload.tone || 'success',
        });
        window.Palenque?.bootAjaxForms?.();
    });
}

// Detalle de movimiento
const movementDialog = document.getElementById('movement-dialog');
document.querySelectorAll('[data-movement]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!movementDialog) return;
        const data = JSON.parse(button.dataset.movement || '{}');
        const list = document.getElementById('movement-detail');
        if (!list) return;
        list.replaceChildren();
        Object.entries(data).forEach(([label, value]) => {
            const dt = document.createElement('dt');
            dt.textContent = label;
            const dd = document.createElement('dd');
            dd.textContent = value;
            list.append(dt, dd);
        });
        movementDialog.showModal();
    });
});

movementDialog?.querySelectorAll('[data-close-admin]').forEach((button) =>
    button.addEventListener('click', () => movementDialog.close()),
);

// Comprobante de movimiento
const receiptDialog = document.getElementById('receipt-dialog');
const receiptImage = document.getElementById('receipt-image');
const receiptFrame = document.getElementById('receipt-frame');
const receiptName = document.getElementById('receipt-dialog-name');
const receiptOpen = document.getElementById('receipt-open');

const resetReceipt = () => {
    if (receiptImage) {
        receiptImage.hidden = true;
        receiptImage.removeAttribute('src');
    }
    if (receiptFrame) {
        receiptFrame.hidden = true;
        receiptFrame.removeAttribute('src');
    }
};

document.querySelectorAll('[data-receipt-url]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!receiptDialog) return;

        const url = button.dataset.receiptUrl;
        const type = button.dataset.receiptType;

        resetReceipt();

        if (receiptName) receiptName.textContent = button.dataset.receiptName || 'Archivo adjunto';
        if (receiptOpen) receiptOpen.href = url;

        if (type === 'image' && receiptImage) {
            receiptImage.src = url;
            receiptImage.hidden = false;
        } else if (receiptFrame) {
            receiptFrame.src = url;
            receiptFrame.hidden = false;
        }

        receiptDialog.showModal();
    });
});

receiptDialog?.addEventListener('close', resetReceipt);

receiptDialog?.querySelectorAll('[data-close-receipt]').forEach((button) =>
    button.addEventListener('click', () => receiptDialog.close()),
);

// Copiar embed
document.addEventListener('click', async (event) => {
    const button = event.target.closest('#copy-embed');
    if (!button) return;
    const frame = document.getElementById('embed-frame');
    const src = frame?.getAttribute('src');
    if (!src) return;
    const code = `<iframe src="${src}" width="100%" height="100%" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>`;
    try {
        await navigator.clipboard.writeText(code);
        if (typeof window.showToast === 'function') {
            window.showToast('Código embed copiado', { icon: 'settings', tone: 'success' });
        }
    } catch {
        // Silencioso si el navegador bloquea el portapapeles.
    }
});

// Historial de apuestas y movimientos por usuario
const historyDialog = document.getElementById('user-history-dialog');

if (historyDialog) {
    const historyBody = document.getElementById('user-history-body');
    const historyTitle = document.getElementById('user-history-title');
    const historySubtitle = document.getElementById('user-history-subtitle');
    const historyFull = document.getElementById('user-history-full');

    const loadHistory = async (url) => {
        if (!historyBody) return;
        historyBody.innerHTML = '<p class="form-note">Cargando historial…</p>';

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('request failed');
            }

            historyBody.innerHTML = await response.text();
        } catch {
            historyBody.innerHTML = '<p class="form-note">No se pudo cargar el historial en este momento.</p>';
        }
    };

    document.querySelectorAll('[data-history-url]').forEach((button) => {
        button.addEventListener('click', () => {
            if (historyTitle) historyTitle.textContent = button.dataset.historyTitle || 'Historial';
            if (historySubtitle) historySubtitle.textContent = button.dataset.historySubtitle || '';
            if (historyFull) historyFull.href = button.dataset.historyFull || '#';

            loadHistory(button.dataset.historyUrl);
            historyDialog.showModal();
        });
    });

    historyBody?.addEventListener('click', (event) => {
        const pageButton = event.target.closest('[data-history-page]');

        if (!pageButton) return;

        event.preventDefault();
        loadHistory(pageButton.dataset.historyPage);
    });

    historyDialog.querySelectorAll('[data-close-history]').forEach((button) =>
        button.addEventListener('click', () => historyDialog.close()),
    );

    historyDialog.addEventListener('close', () => {
        if (historyBody) historyBody.replaceChildren();
    });
}

// Bloqueo de usuario
const blockDialog = document.getElementById('block-user-dialog');
const blockForm = document.getElementById('block-user-form');
const blockTitle = document.getElementById('block-user-title');
const blockSubtitle = document.getElementById('block-user-subtitle');
const blockReason = document.getElementById('block-user-reason');

document.querySelectorAll('[data-block-url]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!blockDialog || !blockForm) return;

        blockForm.action = button.dataset.blockUrl || '#';
        if (blockTitle) blockTitle.textContent = `Bloquear a ${button.dataset.blockName || 'usuario'}`;
        if (blockSubtitle) blockSubtitle.textContent = 'El usuario no podrá iniciar sesión mientras esté bloqueado.';
        if (blockReason) blockReason.value = '';

        if (typeof window.Palenque?.bootAjaxForms === 'function') window.Palenque.bootAjaxForms();

        blockDialog.showModal();
    });
});

blockDialog?.querySelectorAll('[data-close-block]').forEach((button) =>
    button.addEventListener('click', () => blockDialog.close()),
);

blockDialog?.addEventListener('close', () => {
    if (blockForm) {
        blockForm.action = '#';
        blockForm.querySelectorAll('[data-js-error]').forEach((node) => node.remove());
        blockForm.querySelectorAll('.invalid').forEach((field) => {
            field.classList.remove('invalid');
            field.removeAttribute('aria-invalid');
        });
        const alert = blockForm.querySelector('.form-alert');
        if (alert) alert.hidden = true;
    }
    if (blockReason) blockReason.value = '';
});

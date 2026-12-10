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

    const resetUi = () => {
        adminForm.action = storeUrl;
        if (methodField) methodField.value = 'POST';
        if (formTitle) formTitle.textContent = 'Nueva transmisión';
        if (saveLabel) saveLabel.textContent = 'Guardar transmisión';
        if (cancelEdit) cancelEdit.hidden = true;
        if (regenerateButton) regenerateButton.hidden = false;
        if (codeInput) codeInput.value = generateStreamCode();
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

    adminForm.addEventListener('reset', resetUi);

    cancelEdit?.addEventListener('click', clearForm);

    streamDialog?.addEventListener('close', clearForm);

    if (streamDialog?.dataset.openOnLoad === 'true') {
        openDialog();
    }

    document.querySelectorAll('[data-edit-stream]').forEach((button) => {
        button.addEventListener('click', () => {
            const stream = JSON.parse(button.dataset.editStream || '{}');

            adminForm.action = updateTemplate.replace('__ID__', stream.id);
            if (methodField) methodField.value = 'PUT';
            if (formTitle) formTitle.textContent = `Editar ${stream.code || ''}`;
            if (saveLabel) saveLabel.textContent = 'Guardar cambios';
            if (cancelEdit) cancelEdit.hidden = false;
            if (regenerateButton) regenerateButton.hidden = true;

            adminForm.querySelector('[name="code"]').value = stream.code || '';
            adminForm.querySelector('[name="title"]').value = stream.title || '';
            adminForm.querySelector('[name="red_participant"]').value = stream.red_participant || '';
            adminForm.querySelector('[name="green_participant"]').value = stream.green_participant || '';
            adminForm.querySelector('[name="start_at"]').value = stream.start_at || '';
            adminForm.querySelector('[name="status"]').value = stream.status || 'programada';
            if (embedInput) embedInput.value = stream.embed_input || '';

            clearError();
            renderModalEmbed(stream.embed_url || stream.embed_src || '');
            openDialog();
        });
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

// Copiar embed
document.getElementById('copy-embed')?.addEventListener('click', async () => {
    const frame = document.getElementById('embed-frame');
    const src = frame?.getAttribute('src');
    const toast = document.getElementById('toast');
    if (!src) return;
    const code = `<iframe src="${src}" width="100%" height="100%" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>`;
    try {
        await navigator.clipboard.writeText(code);
        if (toast) {
            toast.textContent = 'Código embed copiado';
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 2800);
        }
    } catch {
        // Silencioso si el navegador bloquea el portapapeles.
    }
});

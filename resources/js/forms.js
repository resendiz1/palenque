const csrfMeta = () =>
    document.querySelector('meta[name="csrf-token"]')?.content || '';

const fieldLabel = (field) => {
    if (!field) return '';
    if (field.dataset.label) return field.dataset.label;
    if (field.id) {
        const label = document.querySelector(`label[for="${field.id}"]`);
        if (label) return label.textContent.replace(/\s+/g, ' ').trim();
    }
    const closest = field.closest('label');
    if (closest) return closest.textContent.replace(/\s+/g, ' ').trim();
    return field.name || 'Este campo';
};

const luhn = (digits) => {
    let sum = 0;
    let alternate = false;
    for (let index = digits.length - 1; index >= 0; index -= 1) {
        let value = Number(digits[index]);
        if (alternate) {
            value *= 2;
            if (value > 9) value -= 9;
        }
        sum += value;
        alternate = !alternate;
    }
    return sum % 10 === 0;
};

const validateCardNumber = (value) => {
    const digits = value.replace(/\D/g, '');
    if (digits.length < 13 || digits.length > 19) {
        return 'El número de tarjeta debe tener entre 13 y 19 dígitos.';
    }
    if (!luhn(digits)) return 'El número de tarjeta no es válido.';
    return null;
};

const validateCardExpiry = (value) => {
    const match = value.trim().match(/^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/);
    if (!match) return 'La fecha de vencimiento debe tener el formato MM/AA.';
    const month = Number(match[1]);
    const year = 2000 + Number(match[2]);
    const expiresAt = new Date(year, month, 0, 23, 59, 59, 999);
    if (expiresAt < new Date()) return 'La tarjeta está vencida.';
    return null;
};

const validateClabe = (value) => {
    const digits = value.replace(/\D/g, '');
    if (digits.length !== 18) return 'La CLABE debe contener exactamente 18 dígitos.';
    const weights = [3, 7, 1];
    let sum = 0;
    for (let index = 0; index < 17; index += 1) {
        sum += (Number(digits[index]) * weights[index % 3]) % 10;
    }
    const checkDigit = (10 - (sum % 10)) % 10;
    if (checkDigit !== Number(digits[17])) return 'La CLABE no es válida.';
    return null;
};

const validateMatch = (field, form) => {
    const targetName = field.dataset.match;
    const target =
        (targetName && form.querySelector(`[name="${targetName}"]`)) ||
        (targetName && document.getElementById(targetName));
    if (target && field.value !== target.value) return 'Los valores no coinciden.';
    return null;
};

const validateFile = (field) => {
    const file = field.files?.[0];
    if (!file) return null;

    const maxKb = Number(field.dataset.maxSize || 0);
    if (maxKb && file.size > maxKb * 1024) {
        const mb = (maxKb / 1024).toFixed(maxKb % 1024 === 0 ? 0 : 1);
        return `El archivo no debe superar ${mb} MB.`;
    }

    const accept = field.dataset.accept;
    if (accept) {
        const list = accept.split(',').map((item) => item.trim()).filter(Boolean);
        const valid = list.some((rule) => {
            if (rule.endsWith('/*')) return file.type.startsWith(rule.slice(0, -1));
            if (rule.startsWith('.')) return file.name.toLowerCase().endsWith(rule.toLowerCase());
            return file.type === rule;
        });
        if (!valid) return 'El formato del archivo no es válido.';
    }

    return null;
};

const validityMessage = (field) => {
    const wrapper = field.closest('label');
    const isSwitch = field.type === 'checkbox' || field.type === 'radio';
    const label = (isSwitch && wrapper ? wrapper.textContent : fieldLabel(field))
        .replace(/\s+/g, ' ')
        .trim();
    const v = field.validity;

    if (v.valueMissing) {
        if (isSwitch) return 'Debes aceptar para continuar.';
        return `${label}: este campo es obligatorio.`;
    }
    if (v.typeMismatch) {
        return field.type === 'email'
            ? 'Ingresa un correo electrónico válido.'
            : `${label}: el formato no es válido.`;
    }
    if (v.patternMismatch) return `${label}: el formato no es válido.`;
    if (v.tooShort) return `${label}: mínimo ${field.minLength} caracteres.`;
    if (v.tooLong) return `${label}: máximo ${field.maxLength} caracteres.`;
    if (v.rangeUnderflow) return `${label}: el valor mínimo es ${field.min}.`;
    if (v.rangeOverflow) return `${label}: el valor máximo es ${field.max}.`;
    if (v.stepMismatch) return `${label}: usa incrementos de ${field.step}.`;
    if (v.badInput) return `${label}: el valor no es válido.`;
    return `${label}: el valor no es válido.`;
};

const customRuleMessage = (field, form) => {
    const value = field.value ?? '';
    const rules = (field.dataset.rule || '').split(/\s+/).filter(Boolean);
    for (const rule of rules) {
        let message = null;
        if (rule === 'clabe') message = validateClabe(value);
        else if (rule === 'match') message = validateMatch(field, form);
        else if (rule === 'file') message = validateFile(field);
        if (message) return message;
    }
    return null;
};

const collectErrors = (form) => {
    const errors = {};
    form.querySelectorAll('input, select, textarea').forEach((field) => {
        if (!field.name || field.disabled || field.type === 'hidden') return;
        const methodGroup = field.closest('[data-method-fields]');
        if (methodGroup && methodGroup.hidden) return;
        if (!field.validity.valid) {
            errors[field.name] = validityMessage(field);
            return;
        }
        const custom = customRuleMessage(field, form);
        if (custom) errors[field.name] = custom;
    });
    return errors;
};

const containerFor = (field) => {
    const container =
        field.closest('.field, .settings-row, .file-field') || field.closest('label');
    if (!container || container === field || container.tagName === 'FORM') return null;
    return container;
};

const ensureAlert = (form) => {
    let alert = form.querySelector('[data-js-alert]');
    if (!alert) {
        alert = document.createElement('div');
        alert.className = 'form-alert';
        alert.setAttribute('role', 'alert');
        alert.dataset.jsAlert = '1';
        alert.hidden = true;
        alert.innerHTML = '<b>Revisa la información</b><ul></ul>';
        form.prepend(alert);
    }
    return alert;
};

const clearErrors = (form) => {
    form.querySelectorAll('[data-js-error]').forEach((node) => node.remove());
    form.querySelectorAll('.invalid').forEach((node) => {
        node.classList.remove('invalid');
        node.removeAttribute('aria-invalid');
    });
    const alert = form.querySelector('[data-js-alert]');
    if (alert) {
        alert.hidden = true;
        alert.querySelector('ul')?.replaceChildren();
    }
};

const renderErrors = (form, errors) => {
    clearErrors(form);
    const leftovers = [];
    let firstInvalid = null;

    Object.entries(errors).forEach(([name, message]) => {
        const text = Array.isArray(message) ? message[0] : message;
        const field = form.querySelector(`[name="${name}"]`);
        if (!field || field.type === 'hidden') {
            leftovers.push(text);
            return;
        }
        field.classList.add('invalid');
        field.setAttribute('aria-invalid', 'true');
        const note = document.createElement('small');
        note.className = 'form-error';
        note.dataset.jsError = '1';
        note.textContent = text;
        const container = containerFor(field);
        if (container) {
            container.insertAdjacentElement('afterend', note);
        } else {
            field.insertAdjacentElement('afterend', note);
        }
        if (!firstInvalid) firstInvalid = field;
    });

    const alert = ensureAlert(form);
    const list = alert.querySelector('ul');
    const items = leftovers.length
        ? leftovers
        : Object.values(errors).map((value) => (Array.isArray(value) ? value[0] : value));
    list.replaceChildren(
        ...items.map((message) => {
            const li = document.createElement('li');
            li.textContent = message;
            return li;
        }),
    );
    alert.hidden = false;

    if (firstInvalid) {
        firstInvalid.focus({ preventScroll: true });
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
        alert.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
};

const showBanner = (form, messages) => {
    const alert = ensureAlert(form);
    alert.querySelector('ul').replaceChildren(
        ...messages.map((message) => {
            const li = document.createElement('li');
            li.textContent = message;
            return li;
        }),
    );
    alert.hidden = false;
    alert.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

const shouldSkip = (form) => {
    if (form.dataset.noAjax !== undefined) return true;
    if (form.dataset.ajaxBound === '1') return true;
    const method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method === 'get') return true;
    const action = form.getAttribute('action') || '';
    if (/\/(admin\/)?logout$/.test(action)) return true;
    return false;
};

const submitHandler = (form) => async (event) => {
    event.preventDefault();

    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;

    const errors = collectErrors(form);
    if (Object.keys(errors).length) {
        renderErrors(form, errors);
        return;
    }

    const button =
        event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
    const previousDisabled = button ? button.disabled : false;
    if (button) button.disabled = true;

    const wantsPopup = form.dataset.openPopup !== undefined;
    let popup = null;
    if (wantsPopup) {
        const width = 900;
        const height = 720;
        const left = Math.max(0, Math.round((window.screen.width - width) / 2));
        const top = Math.max(0, Math.round((window.screen.height - height) / 2));
        const features = `popup=yes,width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`;
        popup = window.open('about:blank', 'palenque-ficha-deposito', features);
    }

    const closePopup = () => {
        if (popup && !popup.closed) popup.close();
        popup = null;
    };

    try {
        const token =
            form.querySelector('input[name="_token"]')?.value || csrfMeta();
        const response = await fetch(form.action, {
            method: 'post',
            body: new FormData(form),
            credentials: 'same-origin',
            redirect: 'manual',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-CSRF-TOKEN': token } : {}),
            },
        });

        if (response.status === 422) {
            closePopup();
            let payload = null;
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }
            const serverErrors = payload?.errors;
            if (serverErrors && Object.keys(serverErrors).length) {
                renderErrors(form, serverErrors);
            } else {
                showBanner(form, ['No se pudo validar la información enviada.']);
            }
            if (button) button.disabled = previousDisabled;
            return;
        }

        // Algunos flujos (p. ej. ficha de depósito) responden JSON con una URL a abrir.
        const contentType = response.headers.get('content-type') || '';
        if (response.ok && contentType.includes('application/json')) {
            let payload = null;
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }
            const target = payload?.open || payload?.redirect;
            if (target) {
                if (payload.open && wantsPopup) {
                    const width = 900;
                    const height = 720;
                    const left = Math.max(0, Math.round((window.screen.width - width) / 2));
                    const top = Math.max(0, Math.round((window.screen.height - height) / 2));
                    const features = `popup=yes,width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`;
                    if (popup && !popup.closed) {
                        popup.location.replace(target);
                        popup.focus();
                    } else {
                        const opened = window.open(target, 'palenque-ficha-deposito', features);
                        if (!opened) {
                            closePopup();
                            showBanner(form, ['Permite las ventanas emergentes para abrir la ficha de depósito.']);
                            if (button) button.disabled = previousDisabled;
                            return;
                        }
                    }
                    if (payload.reload) {
                        window.location.reload();
                    } else {
                        if (button) button.disabled = previousDisabled;
                    }
                    return;
                }
                closePopup();
                window.location.assign(target);
                return;
            }
        }

        // Una redirección (302) llega como respuesta opaca al no seguirla.
        // Recargamos para que el navegador consuma el flash y muestre el toast.
        if (response.type === 'opaqueredirect' || response.status === 0 || response.ok) {
            closePopup();
            const target = form.dataset.successUrl;
            if (target) {
                window.location.assign(target);
            } else {
                window.location.reload();
            }
            return;
        }

        closePopup();
        showBanner(form, [
            response.status === 419
                ? 'Tu sesión expiró. Recarga la página e intenta de nuevo.'
                : 'Ocurrió un error al enviar el formulario. Intenta de nuevo.',
        ]);
        if (button) button.disabled = previousDisabled;
    } catch {
        closePopup();
        showBanner(form, ['No se pudo conectar. Revisa tu conexión e intenta de nuevo.']);
        if (button) button.disabled = previousDisabled;
    }
};

export const initAjaxForms = () => {
    document.querySelectorAll('form').forEach((form) => {
        if (shouldSkip(form)) return;
        form.dataset.ajaxBound = '1';
        form.setAttribute('novalidate', 'novalidate');
        form.addEventListener('submit', submitHandler(form));
        form.querySelectorAll('[data-methods] .method-option').forEach((option) => {
            option.addEventListener('click', () => clearErrors(form));
        });
    });
};

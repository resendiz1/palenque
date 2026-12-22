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

        const contentType = response.headers.get('content-type') || '';
        if (response.ok && contentType.includes('application/json')) {
            let payload = null;
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }

            if (payload?.panel) {
                document.dispatchEvent(new CustomEvent('palenque:ajax-success', {
                    detail: { form, payload },
                }));
                if (button) button.disabled = previousDisabled;
                return;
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

        if (response.type === 'opaqueredirect' || (response.status >= 300 && response.status < 400)) {
            closePopup();
            window.location.assign(response.headers.get('Location') || window.location.href);
            return;
        }

        closePopup();
        window.location.assign(window.location.href);
    } catch (error) {
        closePopup();
        showBanner(form, ['Ocurrió un problema de conexión. Inténtalo de nuevo.']);
        if (button) button.disabled = previousDisabled;
    }
};

const bootAjaxForms = () => {
    document.querySelectorAll('form').forEach((form) => {
        if (shouldSkip(form)) return;
        form.setAttribute('novalidate', '');
        form.addEventListener('submit', submitHandler(form));
        form.dataset.ajaxBound = '1';
    });
};

bootAjaxForms();
window.Palenque = { ...(window.Palenque || {}), bootAjaxForms };

const peso = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
});

const money = (value) => peso.format(Number(value) || 0);
const chips = (value) => {
    const amount = Number(value) || 0;
    const fixed = amount % 1 === 0 ? 0 : 2;
    return amount.toLocaleString('es-MX', {
        minimumFractionDigits: fixed,
        maximumFractionDigits: 2,
    }) + ' fichas';
};
const centsOf = (value) => Math.round((Number(value) || 0) * 100);
const fromCents = (cents) => cents / 100;

const bindDialog = (dialog) => {
    dialog.addEventListener('click', (event) => {
        const rect = dialog.getBoundingClientRect();
        const outside =
            event.clientX < rect.left ||
            event.clientX > rect.right ||
            event.clientY < rect.top ||
            event.clientY > rect.bottom;
        if (outside) dialog.close();
    });
};

document.querySelectorAll('[data-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.open);
        if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
    });
});
document.querySelectorAll('dialog').forEach(bindDialog);

const updateSummary = (form) => {
    const input = form.querySelector('[data-amount]');
    if (!input) return;
    const amountCents = Math.max(centsOf(input.value), 0);
    const amount = fromCents(amountCents);
    const availableCents = centsOf(form.dataset.available || 0);
    const remaining = fromCents(availableCents - amountCents);
    const format = form.dataset.unit === 'chips' ? chips : money;
    const amountNode = form.querySelector('[data-summary-amount]');
    const totalNode = form.querySelector('[data-summary-total]');
    const remainingNode = form.querySelector('[data-summary-remaining]');
    const commissionNode = form.querySelector('[data-summary-commission]');
    const prizeNode = form.querySelector('[data-summary-prize]');
    const gainNode = form.querySelector('[data-summary-gain]');
    const lossNode = form.querySelector('[data-summary-loss]');
    const modalityNode = form.querySelector('[data-summary-modality]');
    const percentageNode = form.querySelector('[data-summary-percentage]');
    const modalityInput = form.querySelector('input[name="modality"]');
    const percentageInput = form.querySelector('[data-percentage], input[name="percentage"]');
    const termFields = form.querySelector('[data-term-fields]');
    const percentageRow = form.querySelector('[data-summary-row-percentage]');
    const gainRow = form.querySelector('[data-summary-row-gain]');
    const lossRow = form.querySelector('[data-summary-row-loss]');
    const commissionRow = form.querySelector('[data-summary-row-commission]');
    const prizeRow = form.querySelector('[data-summary-row-prize]');
    const clearButton = form.querySelector('[data-clear-amount]');
    const submitButton = form.id === 'offer-form' ? form.querySelector('button[type="submit"]') : null;

    if (amountNode) amountNode.textContent = format(amount);
    if (totalNode) totalNode.textContent = format(amount);
    if (remainingNode) remainingNode.textContent = format(Math.max(remaining, 0));

    const modality = modalityInput?.value || '';
    const hasModality = modality === 'dar' || modality === 'agarra';
    const percentage = Math.min(Math.max(parseInt(percentageInput?.value || '80', 10) || 80, 60), 90);

    if (percentageInput) percentageInput.disabled = !hasModality;
    if (termFields) termFields.hidden = !hasModality;
    if (percentageRow) percentageRow.hidden = !hasModality;
    if (gainRow) gainRow.hidden = !hasModality;
    if (lossRow) lossRow.hidden = !hasModality;
    if (commissionRow) commissionRow.hidden = false;
    if (prizeRow) prizeRow.hidden = false;
    if (clearButton) clearButton.disabled = amountCents <= 0;
    if (submitButton) submitButton.disabled = amountCents <= 0;

    if (modalityNode) modalityNode.textContent = hasModality ? (modality === 'agarra' ? 'AGARRAR' : 'DAR') : 'Sin modalidad';
    if (percentageNode) percentageNode.textContent = hasModality ? `${percentage}%` : '—';

    const commissionRate = Number(form.dataset.commissionRate || 0);
    const percentCents = Math.round((amountCents * percentage) / 100);
    const gainCents = modality === 'agarra' ? amountCents : percentCents;
    const lossCents = modality === 'agarra' ? percentCents : amountCents;
    const winProfitCents = hasModality ? gainCents : amountCents;
    const grossPayoutCents = amountCents + winProfitCents;
    const commissionCents = Math.round((winProfitCents * commissionRate) / 100);
    const payoutCents = grossPayoutCents - commissionCents;
    const netProfitCents = payoutCents - amountCents;

    if (gainNode) gainNode.textContent = format(fromCents(hasModality ? netProfitCents : 0));
    if (lossNode) lossNode.textContent = format(fromCents(hasModality ? lossCents : 0));

    if (commissionNode) {
        commissionNode.textContent = format(fromCents(commissionCents));
    }
    if (prizeNode) {
        prizeNode.textContent = format(fromCents(payoutCents));
    }

    if (form.id === 'offer-form' && form.dataset.available !== undefined) {
        form.querySelectorAll('.denom-grid button[data-value]').forEach((button) => {
            const buttonCents = centsOf(button.dataset.value);
            button.disabled = amountCents + buttonCents > availableCents;
        });
    }
};

document.querySelectorAll('form').forEach((form) => {
    const input = form.querySelector('[data-amount]');
    if (input) {
        input.addEventListener('input', () => updateSummary(form));
        updateSummary(form);

        const clearButton = form.querySelector('[data-clear-amount]');
        if (clearButton) {
            clearButton.addEventListener('click', () => {
                input.value = '';
                updateSummary(form);
            });
        }

        form.querySelectorAll('[data-denoms] button, .denom-grid button[data-value]').forEach((button) => {
            button.addEventListener('click', () => {
                if (button.disabled) return;

                const scope = button.closest('[data-denoms], .denom-grid');
                if (scope && !scope.classList.contains('denom-grid')) {
                    scope.querySelectorAll('button').forEach((item) => item.classList.remove('selected'));
                    button.classList.add('selected');
                    input.value = button.dataset.value;
                    updateSummary(form);
                    return;
                }

                const nextCents = centsOf(input.value) + centsOf(button.dataset.value);
                input.value = nextCents > 0 ? (nextCents / 100).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1') : '';
                updateSummary(form);
            });
        });
    }

    form.querySelectorAll('[data-methods] .method-option').forEach((option) => {
        option.addEventListener('click', () => {
            option.parentElement.querySelectorAll('.method-option').forEach((item) => item.classList.remove('selected'));
            option.classList.add('selected');
            const methodInput = form.querySelector('input[name="method"]');
            if (methodInput) methodInput.value = option.dataset.method;
            form.querySelectorAll('[data-method-fields]').forEach((group) => {
                group.hidden = group.dataset.methodFields !== option.dataset.method;
            });

            const submit = form.querySelector('button[type="submit"]');
            const oxxoBlocked = form.dataset.oxxoReady === '0' && option.dataset.method === 'oxxo';
            if (submit) {
                submit.disabled = oxxoBlocked;
                submit.title = oxxoBlocked ? 'Configura la cuenta de depósitos para habilitar este método.' : '';
            }
        });
    });
});

document.querySelectorAll('.choose-side').forEach((group) => {
    group.querySelectorAll('.side-choice').forEach((button) => {
        button.addEventListener('click', () => {
            group.querySelectorAll('.side-choice').forEach((item) => item.classList.remove('selected'));
            button.classList.add('selected');
            const form = document.querySelector('#offer-form');
            if (form) {
                const side = button.dataset.side;
                let hidden = form.querySelector('input[name="side"]');
                if (!hidden) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'side';
                    form.appendChild(hidden);
                }
                hidden.value = side;
            }
        });
    });
});

document.querySelectorAll('[data-modality-group]').forEach((group) => {
    group.querySelectorAll('[data-modality]').forEach((button) => {
        button.addEventListener('click', () => {
            group.querySelectorAll('[data-modality]').forEach((item) => item.classList.remove('selected'));
            button.classList.add('selected');
            const form = button.closest('form');
            if (form) {
                const input = form.querySelector('input[name="modality"]');
                if (input) input.value = button.dataset.modality;
                updateSummary(form);
            }
        });
    });
});

document.querySelectorAll('[data-percentage]').forEach((select) => {
    select.addEventListener('change', () => {
        const form = select.closest('form');
        if (form) updateSummary(form);
    });
});

document.querySelectorAll('[data-receipt-input]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = input.closest('form')?.querySelector('[data-receipt-preview]');
        if (!preview) return;

        preview.replaceChildren();
        const file = input.files?.[0];

        if (!file) {
            preview.hidden = true;
            return;
        }

        preview.hidden = false;

        if (file.type.startsWith('image/')) {
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = 'Vista previa del comprobante';
            preview.appendChild(image);
            return;
        }

        const name = document.createElement('strong');
        name.textContent = file.name;
        const note = document.createElement('p');
        note.className = 'form-note';
        note.style.textAlign = 'left';
        note.textContent = 'Se subirá este archivo como comprobante.';
        preview.append(name, note);
    });
});

const bootCopyButtons = () => {
    document.querySelectorAll('[data-copy-target]').forEach((button) => {
        if (button.dataset.copyBound === '1') return;
        button.dataset.copyBound = '1';

        button.addEventListener('click', async () => {
            const target = document.querySelector(button.dataset.copyTarget);
            const value = target?.textContent.trim();
            if (!value) return;

            const restore = button.textContent;
            const flash = (text) => {
                button.textContent = text;
                window.setTimeout(() => {
                    button.textContent = restore;
                }, 1800);
            };

            try {
                await navigator.clipboard.writeText(value);
                flash('Copiado');
            } catch {
                const field = document.createElement('textarea');
                field.value = value;
                field.setAttribute('readonly', '');
                field.style.position = 'absolute';
                field.style.left = '-9999px';
                document.body.appendChild(field);
                field.select();
                flash(document.execCommand('copy') ? 'Copiado' : 'No se pudo copiar');
                document.body.removeChild(field);
            }
        });
    });
};

bootCopyButtons();

const bootOxxoCashPage = () => {
    const page = document.querySelector('[data-oxxo-cash-page]');
    if (!page) return;

    page.querySelectorAll('[data-print-oxxo]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });
};

bootOxxoCashPage();

const bootUserHistory = () => {
    const root = document.querySelector('[data-user-history]');
    if (!root) return;

    const swap = async (link) => {
        const panel = link.closest('[data-history-panel]');
        if (!panel) return;

        const url = new URL(link.href, window.location.href);
        panel.classList.add('is-loading');

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                window.location.assign(url);
                return;
            }

            const payload = await response.json();
            panel.innerHTML = payload.html;
            window.history.replaceState({}, '', url);
            bootAjaxForms();
            bootCopyButtons();
            panel.classList.remove('is-loading');
        } catch {
            window.location.assign(url);
        }
    };

    root.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-history-link]');
        if (!link) return;

        event.preventDefault();
        swap(link);
    });
};

bootUserHistory();

const room = document.querySelector('#room-comments');
const roomForm = document.querySelector('#room-comment-form');

const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

const avatarMarkup = (comment) => {
    if (comment.user?.avatar) {
        return `<img src="${escapeHtml(comment.user.avatar)}" alt="${escapeHtml(comment.user.name)}" class="avatar" style="object-fit:cover">`;
    }

    return `<div class="avatar" style="background:var(--green2);color:var(--green)">${escapeHtml(comment.user?.initials || 'US')}</div>`;
};

const commentMarkup = (comment) => `
<article class="comment">
  ${avatarMarkup(comment)}
  <div>
    <b>${escapeHtml(comment.user?.name || 'Usuario')} <small>· ${escapeHtml(comment.created_at)}</small></b>
    <p>${escapeHtml(comment.body)}</p>
  </div>
</article>`;

if (room && roomForm) {
    const list = room.querySelector('[data-comment-list]');
    const count = document.querySelector('[data-comment-count]');
    const error = roomForm.parentElement.querySelector('[data-comment-error]');
    const input = roomForm.querySelector('input[name="body"]');
    const button = roomForm.querySelector('button[type="submit"]');

    const updateCount = (value) => {
        if (!count) return;
        const total = Number(value) || 0;
        count.textContent = `${total} ${total === 1 ? 'mensaje' : 'mensajes'}`;
    };

    const renderComments = (comments) => {
        if (!list) return;
        if (!comments.length) {
            list.innerHTML = '<p class="form-note">Sé la primera persona en comentar esta sala.</p>';
            return;
        }
        list.innerHTML = comments.map(commentMarkup).join('');
    };

    const refreshComments = async () => {
        const response = await fetch(room.dataset.url, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) return;

        const payload = await response.json();
        renderComments(payload.comments || []);
        updateCount(payload.count || 0);
    };

    roomForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (error) {
            error.hidden = true;
            error.textContent = '';
        }

        if (button) button.disabled = true;

        try {
            const response = await fetch(roomForm.action, {
                method: 'POST',
                body: new FormData(roomForm),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfMeta(),
                },
            });

            if (response.status === 422) {
                let payload = null;
                try {
                    payload = await response.json();
                } catch {
                    payload = null;
                }
                if (error) {
                    error.textContent = payload?.errors?.body?.[0] || 'No se pudo enviar el comentario.';
                    error.hidden = false;
                }
                return;
            }

            if (!response.ok) {
                if (error) {
                    error.textContent = 'No se pudo enviar el comentario.';
                    error.hidden = false;
                }
                return;
            }

            roomForm.reset();
            await refreshComments();
            if (input) input.focus();
        } catch {
            if (error) {
                error.textContent = 'Ocurrió un problema de conexión. Inténtalo de nuevo.';
                error.hidden = false;
            }
        } finally {
            if (button) button.disabled = false;
        }
    });

    window.setInterval(() => {
        refreshComments().catch(() => {});
    }, 10000);
}

const notificationIconTemplates = document.getElementById('notification-icon-templates');
const toastNode = document.getElementById('toast');
const toastMessage = toastNode?.querySelector('[data-toast-message]');
const toastIcon = toastNode?.querySelector('[data-toast-icon]');
let toastTimer = null;

const resolveNotificationIcon = (icon) => {
    if (!notificationIconTemplates) return null;
    const template = notificationIconTemplates.querySelector(`[data-icon-template="${icon}"]`);
    return template?.content?.cloneNode(true) || null;
};

const renderNotificationIcon = (icon) => {
    if (!toastIcon) return;
    const resolved = resolveNotificationIcon(icon || 'success') || resolveNotificationIcon('success');
    if (resolved) {
        toastIcon.replaceChildren(resolved);
    }
};

const showToast = (message, options = {}) => {
    if (!toastNode || !toastMessage) return;

    const icon = options.icon || 'success';
    const tone = options.tone || 'success';

    toastNode.classList.remove('toast-success', 'toast-warning', 'toast-danger', 'toast-info');
    toastNode.classList.add(`toast-${tone}`);
    toastNode.dataset.icon = icon;
    toastNode.dataset.tone = tone;
    renderNotificationIcon(icon);
    toastMessage.textContent = message;
    toastNode.hidden = false;
    toastNode.classList.add('show');

    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
        toastNode.classList.remove('show');
        toastNode.hidden = true;
    }, options.duration || 3000);
};

window.showToast = showToast;

document.querySelectorAll('[data-auto-hide]').forEach((node) => {
    const duration = Number(node.dataset.autoHide || 5000);
    window.setTimeout(() => {
        node.classList.remove('show');
        node.hidden = true;
    }, Number.isFinite(duration) && duration > 0 ? duration : 5000);
});

const topnav = document.querySelector('.topnav');
const navToggle = topnav?.querySelector('.nav-toggle');
const primaryNav = topnav?.querySelector('.nav-scroll');

const setNavOpen = (open) => {
    if (!topnav || !navToggle) return;
    topnav.classList.toggle('menu-open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    navToggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
};

if (topnav && navToggle && primaryNav) {
    navToggle.addEventListener('click', () => {
        setNavOpen(!topnav.classList.contains('menu-open'));
    });

    primaryNav.addEventListener('click', (event) => {
        const link = event.target.closest('a.nav-link');
        if (link) setNavOpen(false);
    });

    document.addEventListener('click', (event) => {
        if (!topnav.classList.contains('menu-open')) return;
        if (topnav.contains(event.target)) return;
        setNavOpen(false);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !topnav.classList.contains('menu-open')) return;
        setNavOpen(false);
        navToggle.focus();
    });

    const desktopNav = window.matchMedia('(min-width: 961px)');
    const syncNav = () => {
        if (desktopNav.matches) setNavOpen(false);
    };
    if (desktopNav.addEventListener) desktopNav.addEventListener('change', syncNav);
    else desktopNav.addListener(syncNav);
}

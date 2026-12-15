import { initAjaxForms } from './forms';
import { initRoomComments } from './room';

const money = (value) =>
    '$' +
    Number(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const chips = (value) => {
    const amount = Number(value || 0);
    const decimals = Number.isInteger(amount) ? 0 : 2;

    return (
        amount.toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: 2,
        }) + (Math.abs(amount - 1) < 0.005 ? ' ficha' : ' fichas')
    );
};

// Menú de navegación responsive
const topnav = document.querySelector('.topnav');
const navToggle = document.querySelector('.nav-toggle');
if (topnav && navToggle) {
    const navDropdowns = Array.from(topnav.querySelectorAll('.nav-dropdown'));
    const closeDropdowns = () => navDropdowns.forEach((item) => (item.open = false));
    const setMenu = (open) => {
        topnav.classList.toggle('menu-open', open);
        navToggle.setAttribute('aria-expanded', String(open));
        navToggle.textContent = open ? '✕' : '☰';
        if (!open) closeDropdowns();
    };
    navToggle.addEventListener('click', () => setMenu(!topnav.classList.contains('menu-open')));
    topnav.querySelectorAll('a.nav-link').forEach((link) =>
        link.addEventListener('click', () => {
            setMenu(false);
            closeDropdowns();
        }),
    );
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeDropdowns();
        if (topnav.classList.contains('menu-open')) setMenu(false);
    });
    document.addEventListener('click', (event) => {
        if (topnav.classList.contains('menu-open') && !topnav.contains(event.target)) setMenu(false);
        if (!event.target.closest('.nav-dropdown')) closeDropdowns();
    });
}

// Modales
const bindDialog = (dialog) => {
    dialog.querySelectorAll('[data-close]').forEach((button) =>
        button.addEventListener('click', () => dialog.close()),
    );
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

// Resúmenes de importe y selección de fichas
const updateSummary = (form) => {
    const input = form.querySelector('[data-amount]');
    if (!input) return;
    const amount = Number(input.value) || 0;
    const remaining = Number(form.dataset.available || 0) - amount;
    const format = form.dataset.unit === 'chips' ? chips : money;
    const amountNode = form.querySelector('[data-summary-amount]');
    const totalNode = form.querySelector('[data-summary-total]');
    const remainingNode = form.querySelector('[data-summary-remaining]');
    const commissionNode = form.querySelector('[data-summary-commission]');
    const prizeNode = form.querySelector('[data-summary-prize]');
    if (amountNode) amountNode.textContent = format(amount);
    if (totalNode) totalNode.textContent = format(amount);
    if (remainingNode) remainingNode.textContent = format(Math.max(remaining, 0));

    const commissionRate = Number(form.dataset.commissionRate || 0);
    if (commissionNode) {
        commissionNode.textContent = format(Math.round(((amount * commissionRate) / 100) * 100) / 100);
    }
    if (prizeNode) {
        const commission = (amount * commissionRate) / 100;
        prizeNode.textContent = format(Math.round((amount * 2 - commission) * 100) / 100);
    }
};
document.querySelectorAll('form').forEach((form) => {
    const input = form.querySelector('[data-amount]');
    if (input) {
        input.addEventListener('input', () => updateSummary(form));
        updateSummary(form);
        form.querySelectorAll('[data-denoms] button, .denom-grid button[data-value]').forEach((button) => {
            button.addEventListener('click', () => {
                const scope = button.closest('[data-denoms], .denom-grid');
                if (scope) {
                    scope.querySelectorAll('button').forEach((item) => item.classList.remove('selected'));
                }
                button.classList.add('selected');
                input.value = button.dataset.value;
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

// Selección de lado dentro de la sala (solo visual del formulario)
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



// Vista previa del comprobante OXXO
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
            image.addEventListener('load', () => URL.revokeObjectURL(image.src));
            preview.append(image);
        } else {
            const label = document.createElement('span');
            label.textContent = `PDF listo para enviar: ${file.name}`;
            preview.append(label);
        }
    });
});

// Confirmación simple para acciones destructivas
// (gestionada ahora dentro de initAjaxForms)

// Auto-ocultar el aviso superior
document.querySelectorAll('.toast[data-auto-hide]').forEach((toast) => {
    setTimeout(() => toast.classList.remove('show'), 4200);
});

initAjaxForms();
initRoomComments();

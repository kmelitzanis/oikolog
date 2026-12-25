// The parts of the interface every page shares: toasts, the "are you sure"
// dialog, forms that save without a page load, and amounts typed with a comma.

const text = (key) => document.getElementById('ui-text')?.dataset[key] ?? '';
const greek = () => (document.documentElement.lang || 'el').startsWith('el');

/** "1.326,09" or "1,326.09" or "12,5" as a plain number string. */
window.parseAmount = function (value, kind = '') {
    let s = String(value ?? '').replace(/[^\d.,-]/g, '');
    if (kind === 'int') return s.replace(/[.,]/g, '');
    const comma = s.lastIndexOf(','), dot = s.lastIndexOf('.');
    if (comma > -1 && dot > -1) {
        const thousands = comma > dot ? /\./g : /,/g;
        s = s.replace(thousands, '');
    } else if (kind !== 'fine' && dot > -1 && (greek() && /^-?\d{1,3}(\.\d{3})+$/.test(s))) {
        // On a Greek page a dot before three digits groups thousands.
        s = s.replace(/\./g, '');
    }
    return s.replace(',', '.');
};

window.formatAmount = (value, decimals = 2) => new Intl.NumberFormat(greek() ? 'el-GR' : 'en-GB', {
    minimumFractionDigits: decimals, maximumFractionDigits: decimals,
}).format(Number(value) || 0);

window.toast = (title, options = {}) =>
    window.dispatchEvent(new CustomEvent('toast', { detail: { title, ...options } }));

/** The app's own confirm(): resolves true or false. */
window.askConfirm = (question, ok = '') => new Promise((resolve) =>
    window.dispatchEvent(new CustomEvent('ask-confirm', { detail: { question, ok, resolve } })));

document.addEventListener('formdata', (event) => {
    event.target.querySelectorAll('input[data-amount]').forEach((input) => {
        if (input.name && !input.disabled && event.formData.has(input.name)) {
            event.formData.set(input.name, window.parseAmount(input.value, input.dataset.amount));
        }
    });
});

document.addEventListener('submit', async (event) => {
    const form = event.target;
    const button = event.submitter;
    const question = button?.dataset.confirm ?? form.dataset.confirm;

    if (question && !form._confirmed) {
        event.preventDefault();
        event.stopImmediatePropagation();
        if (await window.askConfirm(question, button?.dataset.confirmOk ?? form.dataset.confirmOk)) {
            form._confirmed = true;
            form.requestSubmit(button ?? undefined);
            form._confirmed = false;
        }
        return;
    }

    if ('inplace' in form.dataset && !event.defaultPrevented) {
        event.preventDefault();
        submitInPlace(form, button);
    }
}, true);

/**
 * Send a form that answers with "back to this page", and put the fresh page in
 * place of the old one: the row changes, the scroll position does not.
 */
async function submitInPlace(form, button) {
    // "quiet" forms save field by field: only the confirmation shows, and the
    // page under the fingers stays put. A change made meanwhile goes next.
    const quiet = form.dataset.inplace === 'quiet';
    if (form._sending) { form._again = quiet; return; }
    form._sending = true;
    if (button) button.disabled = true;
    const here = location.pathname + location.search;

    try {
        const body = new FormData(form, button?.name ? button : undefined);
        const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'text/html' } });
        const url = new URL(response.url);
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');

        // Signed out meanwhile, or sent elsewhere: go there.
        if (!page.getElementById('page')) {
            location.assign(response.ok ? response.url : here);
            return;
        }

        const flash = JSON.parse(page.getElementById('flash')?.textContent || 'null');
        const failed = !!flash?.errors;
        if (quiet) {
            if (!failed) form.querySelectorAll('input[type=file]').forEach((input) => { input.value = ''; });
        } else if (!failed) {
            document.getElementById('page').innerHTML = page.getElementById('page').innerHTML;
            document.querySelectorAll('[data-live]').forEach((node) => {
                const fresh = page.querySelector(`[data-live="${node.dataset.live}"]`);
                if (fresh) node.innerHTML = fresh.innerHTML;
            });
            if (url.pathname + url.search !== here) history.pushState({}, '', url);
            document.title = page.title;
            window.dispatchEvent(new CustomEvent('close-sheets'));
            if (form.isConnected && form.dataset.inplace === 'reset') form.reset();
        }
        if (flash) window.dispatchEvent(new CustomEvent('toast', { detail: flash }));
    } catch (e) {
        window.toast(text('failed'), { error: true });
    } finally {
        form._sending = false;
        if (button) button.disabled = false;
        if (form._again) { form._again = false; submitInPlace(form); }
    }
}

// An open sheet keeps the keyboard to itself.
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Tab') return;
    const sheet = [...document.querySelectorAll('[data-sheet-open] [role=dialog]')].pop();
    if (!sheet) return;
    const stops = [...sheet.querySelectorAll('a[href],button:not(:disabled),input:not([type=hidden]),select,textarea')]
        .filter((el) => el.offsetParent !== null);
    if (!stops.length) return;
    const first = stops[0], last = stops[stops.length - 1];
    if (!sheet.contains(document.activeElement) || (event.shiftKey && [first, sheet].includes(document.activeElement))) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

import { t } from './i18n.js';

/*
 * An eye button on every password field, to show or hide what was typed.
 * Works on any <input type="password"> (add data-no-reveal to skip one).
 */
const eye = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
const eyeOff = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

function addReveal(input) {
    if (input.dataset.revealReady || input.hasAttribute('data-no-reveal')) return;
    input.dataset.revealReady = '1';

    const wrap = document.createElement('span');
    wrap.className = 'pw-field';
    // The wrapper takes the field's top margin, so the eye stays centred on the field.
    wrap.style.marginTop = getComputedStyle(input).marginTop;
    input.style.marginTop = '0';
    input.parentNode.insertBefore(wrap, input);
    wrap.append(input);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pw-toggle focus-ring';
    const set = (shown) => {
        input.type = shown ? 'text' : 'password';
        button.innerHTML = shown ? eyeOff : eye;
        button.setAttribute('aria-pressed', String(shown));
        button.setAttribute('aria-label', shown ? t('Hide password') : t('Show password'));
        button.title = button.getAttribute('aria-label');
    };
    button.addEventListener('click', () => {
        const start = input.selectionStart;
        const end = input.selectionEnd;
        set(input.type === 'password');
        input.focus();
        try { input.setSelectionRange(start, end); } catch { /* not supported */ }
    });
    // Hide it again when the form is sent, so the browser saves it as a password.
    input.form?.addEventListener('submit', () => set(false));
    set(false);
    wrap.append(button);
}

const scan = (root = document) => root.querySelectorAll('input[type="password"]').forEach(addReveal);
scan();
new MutationObserver((changes) => changes.forEach((change) => change.addedNodes.forEach((node) => {
    if (node.nodeType === 1) {
        if (node.matches?.('input[type="password"]')) addReveal(node);
        else scan(node);
    }
}))).observe(document.body, { childList: true, subtree: true });

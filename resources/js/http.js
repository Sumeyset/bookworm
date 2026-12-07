import { t } from './i18n.js';
// One way to talk to Bookworm's JSON endpoints from the browser.

/** The page's CSRF token (Laravel checks it on every POST/PATCH/DELETE). */
export const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/** A readable message from a Laravel error response (validation errors first). */
export function errorMessage(payload, fallback = t('Something went wrong. Please try again.')) {
    const validation = payload?.errors ? Object.values(payload.errors).flat().join(' ') : null;
    return validation || payload?.error || payload?.message || fallback;
}

/**
 * fetch() with the usual headers, returning the parsed JSON.
 * `body` may be a JSON string, FormData, or a plain object (sent as JSON).
 * Throws an Error with a readable message when the response isn't OK.
 */
export async function requestJson(url, { fallback, ...options } = {}) {
    let { body } = options;
    if (body && typeof body === 'object' && !(body instanceof FormData) && !(body instanceof Blob)) {
        body = JSON.stringify(body);
    }
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        body,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(typeof body === 'string' ? { 'Content-Type': 'application/json' } : {}),
            'X-CSRF-TOKEN': csrf(),
            ...options.headers,
        },
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(errorMessage(payload, fallback));
    return payload;
}

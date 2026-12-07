// Translations for text the scripts write on the page. The page carries the current language's
// strings in <script type="application/json" id="bw-strings"> (see App\Support\JsStrings);
// every key used with t() must be listed in resources/js/strings.json (a test checks this).
let strings = null;

function load() {
    if (strings === null) {
        try {
            strings = JSON.parse(document.getElementById('bw-strings')?.textContent || '{}');
        } catch {
            strings = {};
        }
    }
    return strings;
}

/** t('Hello :name', { name }) — the English text is the key, like __() in PHP. */
export function t(key, params = {}) {
    let text = load()[key] ?? key;
    Object.keys(params).sort((a, b) => b.length - a.length).forEach((name) => {
        text = text.split(`:${name}`).join(String(params[name]));
    });
    return text;
}

/** For plural forms: tn('one|many', count, params). English: 1 → first form; Russian picks by rule. */
export function tn(key, count, params = {}) {
    const forms = t(key, params).split('|');
    let index = 0;
    if (forms.length === 3) {
        const n10 = count % 10;
        const n100 = count % 100;
        index = n10 === 1 && n100 !== 11 ? 0 : (n10 >= 2 && n10 <= 4 && (n100 < 12 || n100 > 14) ? 1 : 2);
    } else if (forms.length === 2) {
        index = count === 1 ? 0 : 1;
    }
    return forms[Math.min(index, forms.length - 1)].split(':count').join(String(count));
}

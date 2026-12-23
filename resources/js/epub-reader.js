// EPUB reader (epub.js): paginated pages, themes, fonts, text size, contents,
// progress saved to the shelf (as a page of the book), and Barnaby's recap.
import ePub from 'epubjs';
import { askBarnaby, renderBarnaby, typingIndicator, upgradeLink } from './barnaby.js';
import { playPageSound } from './page-flip.js';
import { createInkLayer } from './reader-ink.js';
import { t } from './i18n.js';

// The reading fonts, split by alphabet like on the rest of the site, so Azerbaijani (ə, İ) and
// Russian letters get the chosen font too. Atkinson has no Cyrillic or ə: those letters come from
// Nunito Sans (the site's own font) instead of a random system font.
const FONT_FILES = import.meta.glob([
    '/node_modules/@fontsource/{literata,eb-garamond,nunito-sans}/files/*-{latin,latin-ext,cyrillic}-400-normal.woff2',
    '/node_modules/@fontsource/{atkinson-hyperlegible,uncial-antiqua}/files/*-{latin,latin-ext}-400-normal.woff2',
], { query: '?url', import: 'default', eager: true });
const SUBSET_RANGES = {
    latin: 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
    'latin-ext': 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
    cyrillic: 'U+0301,U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116',
};
const FONT_NAMES = { literata: 'Literata', 'eb-garamond': 'EB Garamond', 'atkinson-hyperlegible': 'Atkinson Hyperlegible', 'nunito-sans': 'Nunito Sans', 'uncial-antiqua': 'Uncial Antiqua' };
const FONT_FACES = Object.entries(FONT_FILES).map(([file, url]) => {
    const [, family, subset] = file.match(/files\/(.+?)-(latin-ext|latin|cyrillic)-400-normal/);
    return `@font-face { font-family: "${FONT_NAMES[family]}"; src: url("${new URL(url, window.location.href).href}") format("woff2"); font-display: swap; unicode-range: ${SUBSET_RANGES[subset]}; }`;
}).join('\n');

const THEMES = {
    paper: { body: { background: '#fffdf8', color: '#2a1a1d' } },
    sepia: { body: { background: '#f4ead5', color: '#4a3524' } },
    night: { body: { background: '#1d1416', color: '#e9ddd4' }, a: { color: '#f0a8b4' } },
};

// Reading places: the page itself is drawn behind the book's frame (with the scenery around it),
// so the book's own background stays see-through and only the ink and headings change.
const place = (ink, accent, heading, extra = {}) => ({
    body: { background: 'transparent !important', color: `${ink} !important` },
    a: { color: `${accent} !important` },
    'h1, h2, h3': { 'font-family': `${heading} !important`, color: `${accent} !important` },
    ...extra,
});
const PLACES = {
    medieval: place('#2b1a0e', '#9b1c1c', '"Uncial Antiqua", "EB Garamond", Georgia, serif', {
        'h1 + p::first-letter, h2 + p::first-letter, h3 + p::first-letter': {
            float: 'left', 'font-family': '"Uncial Antiqua", Georgia, serif', 'font-size': '3.1em', 'line-height': '.85', margin: '.06em .1em 0 0', color: '#9b1c1c',
        },
    }),
    library: place('#2a1d16', '#6d1a2b', 'Lora, Georgia, serif'),
    space: place('#dbe4ff', '#7cc4ff', '"Nunito Sans", system-ui, sans-serif'),
    seaside: place('#1f3447', '#1f6f8b', 'Lora, Georgia, serif'),
    teahouse: place('#2a2622', '#9c2f2f', '"EB Garamond", Georgia, serif'),
    desert: place('#f1dcb4', '#e0a458', 'Lora, Georgia, serif'),
};
const DARK = ['night', 'space', 'desert'];
Object.assign(THEMES, PLACES);

const root = document.querySelector('[data-epub-reader]');
if (root) {
    const $ = (selector) => root.querySelector(selector);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const store = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* blocked */ } };
    const load = (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; } };
    const settings = { theme: 'paper', font: 'Literata', size: 100, turn: 'curl', sound: 'off', ...load('bookworm-epub-settings', {}) };
    const totalPages = Number(root.dataset.totalPages) || 0;

    const book = ePub(root.dataset.fileUrl, { openAs: 'epub', requestCredentials: true });
    const rendition = book.renderTo($('[data-epub-view]'), { width: '100%', height: '100%', spread: 'auto', flow: 'paginated', allowScriptedContent: false });
    Object.entries(THEMES).forEach(([name, rules]) => rendition.themes.register(name, rules));

    // The book is drawn in its own frame: give it the reading fonts and comfortable spacing.
    rendition.hooks.content.register((contents) => {
        const style = contents.document.createElement('style');
        style.textContent = `${FONT_FACES}\n p { line-height: 1.65 !important; } img { max-width: 100%; height: auto; }`;
        contents.document.head.append(style);
    });

    const apply = () => {
        rendition.themes.select(settings.theme);
        rendition.themes.fontSize(`${settings.size}%`);
        if (settings.font !== 'original') rendition.themes.override('font-family', `"${settings.font}", "Nunito Sans", Georgia, serif`);
        else rendition.themes.override('font-family', '');
        root.dataset.theme = settings.theme;
        if (PLACES[settings.theme]) root.dataset.place = settings.theme; else delete root.dataset.place;
        $('[data-epub-size-label]').textContent = `${settings.size}%`;
        root.querySelectorAll('[data-epub-theme]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.epubTheme === settings.theme)));
        root.querySelectorAll('[data-epub-font]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.epubFont === settings.font)));
        root.querySelectorAll('[data-epub-turn]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.epubTurn === settings.turn)));
        root.querySelectorAll('[data-epub-sound]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.epubSound === settings.sound)));
        ink?.redraw();
        store('bookworm-epub-settings', settings);
    };

    // Drawing on the pages: ink belongs to the page it was drawn on (at the text size it was drawn at).
    let ink = null;
    const pageRect = () => view.getBoundingClientRect();
    if (root.dataset.drawingsUrl && root.querySelector('[data-ink-toolbar]')) {
        ink = createInkLayer({
            stage: $('.epub__stage'),
            toolbar: root.querySelector('[data-ink-toolbar]'),
            toggle: root.querySelector('[data-ink-toggle]'),
            csrfToken: csrf,
            announce: (message, isError) => window.bookwormToast?.(message, isError ? 'error' : 'success'),
            urls: {
                index: root.dataset.drawingsUrl,
                store: root.dataset.drawingsUrl,
                clear: `${root.dataset.drawingsUrl}/clear`,
                destroy: `${root.dataset.drawingsUrl}/__DRAWING__`,
            },
            onModeChange: () => closePanels(),
            adapter: {
                tone: () => (DARK.includes(settings.theme) ? 'dark' : 'light'),
                begin(x, y) {
                    const rect = pageRect();
                    if (!currentCfi || x < rect.left || x > rect.right || y < rect.top || y > rect.bottom) return null;
                    return { key: `epub:${currentCfi}`, scale: rect.width, toLocal: (px, py) => [(px - rect.left) / rect.width, (py - rect.top) / rect.width] };
                },
                project(key) {
                    if (!currentCfi || key !== `epub:${currentCfi}`) return null;
                    const rect = pageRect();
                    return {
                        scale: rect.width,
                        clip: { left: rect.left, top: rect.top, width: rect.width, height: rect.height },
                        toClient: (a, b) => [rect.left + a * rect.width, rect.top + b * rect.width],
                    };
                },
            },
        });
    }

    // Where you were (this device), then the contents list.
    const saved = load(root.dataset.bookKey, null);
    rendition.display(saved || undefined).then(apply);

    book.loaded.navigation.then((nav) => {
        const list = $('[data-epub-toc]');
        const add = (items, depth = 0) => items.forEach((item) => {
            const li = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = item.label.trim();
            button.style.paddingLeft = `${0.75 + depth}rem`;
            button.addEventListener('click', () => { rendition.display(item.href); closePanels(); });
            li.append(button);
            list.append(li);
            if (item.subitems?.length) add(item.subitems, depth + 1);
        });
        add(nav.toc);
    });

    let percent = 0;
    let saveTimer;
    let currentCfi = null;
    rendition.on('relocated', (location) => {
        store(root.dataset.bookKey, location.start.cfi);
        currentCfi = location.start.cfi;
        ink?.redraw();
        // Progress: which chapter you're in, and how far through it.
        const sections = book.spine.length || 1;
        const shown = location.start.displayed || { page: 1, total: 1 };
        const atEnd = location.atEnd ? 1 : 0;
        const value = atEnd || Math.min(1, (location.start.index + (shown.page - 1) / Math.max(1, shown.total)) / sections);
        percent = Math.round((value || 0) * 100);
        $('[data-epub-bar]').style.width = `${percent}%`;
        $('[data-epub-percent]').textContent = `${percent}%`;
        const chapter = book.navigation?.get(location.start.href);
        $('[data-epub-chapter]').textContent = chapter?.label?.trim() || ' ';
        // Move the bookmark on the shelf (pages of the book, when we know how many).
        window.clearTimeout(saveTimer);
        saveTimer = window.setTimeout(() => {
            if (!totalPages) return;
            const page = Math.max(1, Math.round(totalPages * (value || 0)));
            const body = new FormData();
            body.append('_token', csrf);
            body.append('status', value >= 0.995 ? 'read' : (root.dataset.readingStatus === 'read' ? 'read' : 'reading'));
            body.append('current_page', String(page));
            body.append('total_pages', String(totalPages));
            fetch(root.dataset.progressUrl, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } }).catch(() => {});
        }, 2500);
    });

    // Turning a page: it lifts away from the spine, the next one settles in.
    const view = $('[data-epub-view]');
    let turning = false;
    const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    async function turnPage(direction) {
        const go = () => (direction > 0 ? rendition.next() : rendition.prev());
        if (settings.sound === 'on' && settings.turn !== 'none') playPageSound();
        if (settings.turn !== 'curl' || reducedMotion() || !view.animate) return go();
        if (turning) return go();
        turning = true;
        ink?.hide(true);
        try {
            view.style.transformOrigin = direction > 0 ? 'left center' : 'right center';
            const out = view.animate([
                { transform: 'perspective(1800px) rotateY(0deg)', opacity: 1, filter: 'brightness(1)' },
                { transform: `perspective(1800px) rotateY(${direction > 0 ? -38 : 38}deg)`, opacity: 0, filter: 'brightness(.85)' },
            ], { duration: 240, easing: 'cubic-bezier(.45,0,.9,.55)', fill: 'forwards' });
            await out.finished;
            await go();
            view.style.transformOrigin = direction > 0 ? 'right center' : 'left center';
            const back = view.animate([
                { transform: `perspective(1800px) rotateY(${direction > 0 ? 16 : -16}deg)`, opacity: 0 },
                { transform: 'perspective(1800px) rotateY(0deg)', opacity: 1 },
            ], { duration: 300, easing: 'cubic-bezier(.2,.75,.3,1)' });
            out.cancel();
            await back.finished;
        } finally {
            view.style.transformOrigin = '';
            turning = false;
            ink?.hide(false);
        }
    }
    const next = () => turnPage(1);
    const prev = () => turnPage(-1);
    $('[data-epub-next]').addEventListener('click', next);
    $('[data-epub-prev]').addEventListener('click', prev);
    const keys = (event) => {
        if (event.key === 'ArrowRight' || event.key === 'PageDown') next();
        if (event.key === 'ArrowLeft' || event.key === 'PageUp') prev();
        if (event.key === 'Escape') closePanels();
    };
    document.addEventListener('keydown', keys);
    rendition.on('keyup', keys);
    // Swipe inside the book.
    let startX = null;
    rendition.on('touchstart', (event) => { startX = event.changedTouches[0].screenX; });
    rendition.on('touchend', (event) => {
        if (startX === null) return;
        const dx = event.changedTouches[0].screenX - startX;
        if (Math.abs(dx) > 50) (dx < 0 ? next : prev)();
        startX = null;
    });

    // Panels
    const panels = root.querySelectorAll('[data-epub-panel]');
    const closePanels = () => panels.forEach((p) => { p.hidden = true; });
    const openPanel = (name) => panels.forEach((p) => { p.hidden = p.dataset.epubPanel !== name ? true : !p.hidden; });
    root.querySelectorAll('[data-epub-toggle]').forEach((b) => b.addEventListener('click', () => openPanel(b.dataset.epubToggle)));
    root.querySelectorAll('[data-epub-theme]').forEach((b) => b.addEventListener('click', () => { settings.theme = b.dataset.epubTheme; apply(); }));
    root.querySelectorAll('[data-epub-font]').forEach((b) => b.addEventListener('click', () => { settings.font = b.dataset.epubFont; apply(); }));
    root.querySelectorAll('[data-epub-turn]').forEach((b) => b.addEventListener('click', () => { settings.turn = b.dataset.epubTurn; apply(); }));
    root.querySelectorAll('[data-epub-sound]').forEach((b) => b.addEventListener('click', () => { settings.sound = b.dataset.epubSound; apply(); }));
    root.querySelectorAll('[data-epub-size]').forEach((b) => b.addEventListener('click', () => {
        settings.size = Math.min(180, Math.max(70, settings.size + Number(b.dataset.epubSize) * 10));
        apply();
    }));

    // Barnaby: the story so far, up to where you are
    $('[data-epub-recap]').addEventListener('click', async () => {
        openPanel('barnaby');
        const bubble = $('[data-epub-barnaby]');
        if (!totalPages) {
            bubble.textContent = t('Add the book’s page count on its page, and Barnaby can recap everything up to where you are.');
            return;
        }
        bubble.replaceChildren(typingIndicator(t('Barnaby is flipping back through the pages…')));
        const page = Math.max(1, Math.round(totalPages * percent / 100));
        const result = await askBarnaby(root.dataset.barnabyRecapUrl, { page });
        bubble.innerHTML = renderBarnaby(result.reply || '') + upgradeLink(result);
    });
}

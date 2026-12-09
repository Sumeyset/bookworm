import { fetchReaders, markMatch, readerAvatar, readerMeta } from './reader-search.js';

// @tags: type "@" in a post, caption or reply ([data-mention]) and the matching readers appear;
// pick one (click, or arrows + Enter/Tab) and "@username " goes into the text.

const TAG = /(?:^|[\s(])@([A-Za-z0-9_-]{0,30})$/;

let box;
let following;

// A bare "@": the readers you follow (fetched once per page).
async function fetchFollowing(signal) {
    if (following) return following;
    const response = await fetch('/users/suggest?following=1', { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal });
    if (!response.ok) throw new Error('suggest failed');
    following = await response.json();
    return following;
}
let field;
let start = 0;
let active = -1;
let controller;
let timer;

function ensureBox() {
    if (box) return box;
    box = document.createElement('div');
    box.className = 'reader-suggest mention-suggest';
    box.id = 'mention-suggestions';
    box.setAttribute('role', 'listbox');
    box.hidden = true;
    // Keep focus in the text field while choosing.
    box.addEventListener('mousedown', (event) => event.preventDefault());
    document.body.append(box);
    return box;
}

function close() {
    if (!box || box.hidden) return;
    box.hidden = true;
    active = -1;
    field?.setAttribute('aria-expanded', 'false');
    field?.removeAttribute('aria-activedescendant');
}

function place() {
    const rect = field.getBoundingClientRect();
    const width = Math.min(320, window.innerWidth - 16);
    box.style.width = `${width}px`;
    box.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - width - 8))}px`;
    const below = rect.bottom + 6;
    const height = box.offsetHeight || 240;
    box.style.top = below + height > window.innerHeight && rect.top > height ? `${rect.top - height - 6}px` : `${below}px`;
}

function setActive(index) {
    const options = [...box.querySelectorAll('[role="option"]')];
    if (!options.length) return;
    active = (index + options.length) % options.length;
    options.forEach((option, i) => option.classList.toggle('is-active', i === active));
    field.setAttribute('aria-activedescendant', options[active].id);
}

function choose(username) {
    const before = field.value.slice(0, start);
    const after = field.value.slice(field.selectionStart).replace(/^[A-Za-z0-9_-]*/, '');
    const insert = `@${username} `;
    field.value = before + insert + after.replace(/^\s/, '');
    const caret = before.length + insert.length;
    field.setSelectionRange(caret, caret);
    // Let Alpine's x-model see the new text.
    field.dispatchEvent(new Event('input', { bubbles: true }));
    close();
    field.focus();
}

function render(readers, query) {
    box.replaceChildren();
    if (!readers.length) {
        close();
        return;
    }
    readers.forEach((reader, index) => {
        const option = document.createElement('button');
        option.type = 'button';
        option.id = `mention-option-${index}`;
        option.className = 'reader-suggest__item';
        option.setAttribute('role', 'option');
        const text = document.createElement('span');
        text.className = 'reader-suggest__text';
        const username = document.createElement('b');
        username.append('@', query ? markMatch(reader.username, query) : reader.username);
        const meta = document.createElement('small');
        meta.textContent = readerMeta(reader);
        text.append(username, meta);
        option.append(readerAvatar(reader), text);
        option.addEventListener('click', () => choose(reader.username));
        box.append(option);
    });
    box.hidden = false;
    field.setAttribute('aria-expanded', 'true');
    field.setAttribute('aria-controls', box.id);
    place();
    setActive(0);
}

function check(input) {
    const caret = input.selectionStart ?? input.value.length;
    const match = input.value.slice(0, caret).match(TAG);
    if (!match) {
        close();
        return;
    }
    field = input;
    ensureBox();
    start = caret - match[1].length - 1;
    const query = match[1];
    clearTimeout(timer);
    timer = setTimeout(() => {
        controller?.abort();
        controller = new AbortController();
        (query ? fetchReaders(query, controller.signal) : fetchFollowing(controller.signal))
            .then((readers) => {
                if (field === input && document.activeElement === input) render(readers.slice(0, 5), query);
            })
            .catch(() => {});
    }, 120);
}

document.addEventListener('input', (event) => {
    if (event.target.matches?.('[data-mention]') && event.isTrusted !== false) check(event.target);
});

document.addEventListener('keydown', (event) => {
    if (!box || box.hidden || event.target !== field) return;
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        setActive(active + (event.key === 'ArrowDown' ? 1 : -1));
    } else if (event.key === 'Enter' || event.key === 'Tab') {
        const option = box.querySelectorAll('[role="option"]')[active];
        if (option) {
            event.preventDefault();
            event.stopImmediatePropagation();
            option.click();
        }
    } else if (event.key === 'Escape') {
        event.stopPropagation();
        close();
    }
}, true);

document.addEventListener('focusout', (event) => {
    if (event.target === field) setTimeout(close, 150);
});
window.addEventListener('resize', close);
document.addEventListener('scroll', () => { if (box && !box.hidden) place(); }, true);

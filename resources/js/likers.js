// "N likes" under a post or review opens a sheet with everyone who liked it.
import { readerAvatar } from './reader-search.js';
import { t } from './i18n.js';

let sheet = null;

function build() {
    sheet = document.createElement('dialog');
    sheet.className = 'likers';
    sheet.setAttribute('aria-labelledby', 'likers-title');
    sheet.innerHTML = '<div class="likers__head"><h2 id="likers-title" class="likers__title"></h2><button type="button" class="likers__close" data-likers-close></button></div><div class="likers__body" data-likers-body></div>';
    sheet.querySelector('#likers-title').textContent = t('Likes');
    const close = sheet.querySelector('[data-likers-close]');
    close.textContent = '×';
    close.setAttribute('aria-label', t('Close'));
    close.addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', (event) => { if (event.target === sheet) sheet.close(); });
    document.body.append(sheet);
}

function note(text) {
    const p = document.createElement('p');
    p.className = 'likers__note';
    p.textContent = text;
    return p;
}

function row(person) {
    const link = document.createElement('a');
    link.href = person.url;
    link.className = 'likers__person';
    link.append(readerAvatar(person));
    const words = document.createElement('span');
    words.className = 'likers__words';
    const name = document.createElement('b');
    name.textContent = person.name;
    const handle = document.createElement('small');
    handle.textContent = '@' + person.username;
    words.append(name, handle);
    link.append(words);
    if (person.me || person.following) {
        const tag = document.createElement('span');
        tag.className = 'likers__tag';
        tag.textContent = person.me ? t('You') : t('You follow');
        link.append(tag);
    }
    const item = document.createElement('li');
    item.append(link);
    return item;
}

async function open(button) {
    if (!sheet) build();
    const body = sheet.querySelector('[data-likers-body]');
    body.replaceChildren(note(t('Loading…')));
    sheet.showModal();
    try {
        const response = await fetch(button.dataset.likersUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();
        const { people } = await response.json();
        if (!people.length) {
            body.replaceChildren(note(t('No likes yet.')));
            return;
        }
        const list = document.createElement('ul');
        list.className = 'likers__list';
        people.forEach((person) => list.append(row(person)));
        body.replaceChildren(list);
    } catch {
        body.replaceChildren(note(t('Couldn’t load the likes. Please try again.')));
    }
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-likers-url]');
    if (!button) return;
    event.preventDefault();
    open(button);
});

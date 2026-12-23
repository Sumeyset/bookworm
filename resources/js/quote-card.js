import { t } from './i18n.js';
// Builds the same quote card markup as resources/views/components/quote-card.blade.php.

export const CARD_STYLES = [
    { value: 'wine', label: t('Wine') },
    { value: 'paper', label: t('Paper') },
    { value: 'midnight', label: t('Midnight') },
    { value: 'sage', label: t('Sage') },
    { value: 'sunset', label: t('Sunset') },
    { value: 'noir', label: t('Noir') },
    { value: 'blush', label: t('Blush') },
    { value: 'ocean', label: t('Ocean') },
    { value: 'gilded', label: t('Gilded'), pro: true },
    { value: 'marble', label: t('Marble'), pro: true },
    { value: 'aurora', label: t('Aurora'), pro: true },
    { value: 'letter', label: t('Old letter'), pro: true },
];

export const CARD_FONTS = [
    { value: 'serif', label: t('Serif') },
    { value: 'classic', label: t('Classic') },
    { value: 'hand', label: t('Handwritten') },
    { value: 'sans', label: t('Modern') },
    { value: 'mono', label: t('Typewriter') },
];

export function cardLength(text) {
    const length = [...String(text)].length;
    if (length <= 80) return 's';
    if (length <= 180) return 'm';
    if (length <= 320) return 'l';
    if (length <= 520) return 'xl';
    return 'xxl';
}

export function buildQuoteCard({ text, design = 'wine', font = 'serif', title = '', meta = '', thought = false }) {
    const figure = document.createElement('figure');
    figure.className = `qcard qcard--${design} qcard--f-${font} qcard--len-${cardLength(text)}${thought ? ' qcard--thought' : ''}`;

    const inner = document.createElement('div');
    inner.className = 'qcard__inner';

    const mark = document.createElement('span');
    mark.className = 'qcard__mark';
    mark.setAttribute('aria-hidden', 'true');
    mark.textContent = '“';

    const quote = document.createElement('blockquote');
    quote.className = 'qcard__text';
    quote.textContent = text;

    inner.append(mark, quote);

    if (title || meta) {
        const credit = document.createElement('figcaption');
        credit.className = 'qcard__credit';
        if (title) {
            const titleElement = document.createElement('span');
            titleElement.className = 'qcard__title';
            titleElement.textContent = title;
            credit.append(titleElement);
        }
        if (meta) {
            const metaElement = document.createElement('span');
            metaElement.className = 'qcard__meta';
            metaElement.textContent = meta;
            credit.append(metaElement);
        }
        inner.append(credit);
    }

    const brand = document.createElement('span');
    brand.className = 'qcard__brand';
    brand.setAttribute('aria-hidden', 'true');
    brand.textContent = 'Bookworm';

    figure.append(inner, brand);
    return figure;
}

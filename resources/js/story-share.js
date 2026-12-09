// "Share to Instagram story": draws the post as a 1080×1920 story picture in the browser, then hands it
// to the phone's share sheet (pick Instagram → Story). Websites can't post to Instagram directly, so this
// is the same route other sites use. Without a share sheet (computers) the picture is downloaded.
import { t } from './i18n.js';

const W = 1080;
const H = 1920;

// Same colours as the quote-card designs in resources/css/posts.css.
const DESIGNS = {
    wine: { stops: ['#4a1220', '#6d1a2b', '#8b2a3d'], ink: '#fff8ef', soft: '#f2c38b' },
    paper: { stops: ['#fffdf7', '#f7efe2', '#efe2cd'], ink: '#2a1a1d', soft: '#8a6a55' },
    midnight: { stops: ['#2b3a6b', '#141b38', '#0b0f22'], ink: '#f3ecdc', soft: '#d6b778' },
    sage: { stops: ['#e7eedf', '#dbe5d3', '#cfdcc6'], ink: '#1f3328', soft: '#4f6b58' },
    sunset: { stops: ['#ffcf9f', '#f58f7c', '#c2547a', '#6c3b85'], ink: '#fffaf3', soft: '#fff4e8' },
    noir: { stops: ['#1a1a1a', '#0d0d0d'], ink: '#fafafa', soft: '#a3a3a3' },
    blush: { stops: ['#fdeef0', '#f6d5db'], ink: '#5a1527', soft: '#a0566a' },
    ocean: { stops: ['#1f6f78', '#164e63', '#0f2e45'], ink: '#effaf8', soft: '#a7d7d1' },
};
const FONTS = {
    serif: { family: 'Lora, Georgia, serif', weight: 500, scale: 1 },
    classic: { family: '"EB Garamond", Garamond, Georgia, serif', weight: 500, scale: 1.1, italic: true },
    hand: { family: 'Caveat, cursive', weight: 700, scale: 1.32 },
    sans: { family: '"Nunito Sans", system-ui, sans-serif', weight: 600, scale: 0.95 },
    mono: { family: '"Courier New", Courier, monospace', weight: 400, scale: 0.9 },
};

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.crossOrigin = 'anonymous';
        image.decoding = 'async';
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('image failed'));
        image.src = src;
    });
}

function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

// Words onto lines that fit maxWidth; the last line gets "…" if the text runs over.
function wrap(ctx, text, maxWidth, maxLines) {
    const lines = [];
    for (const paragraph of String(text).split(/\n+/)) {
        let line = '';
        for (const word of paragraph.split(/\s+/).filter(Boolean)) {
            const test = line ? `${line} ${word}` : word;
            if (ctx.measureText(test).width <= maxWidth || !line) {
                line = test;
            } else {
                lines.push(line);
                line = word;
            }
        }
        if (line) lines.push(line);
    }
    if (lines.length > maxLines) {
        const kept = lines.slice(0, maxLines);
        let last = kept[maxLines - 1];
        while (last && ctx.measureText(`${last}…`).width > maxWidth) last = last.slice(0, -1);
        kept[maxLines - 1] = `${last.trimEnd()}…`;
        return kept;
    }
    return lines;
}

function gradient(ctx, stops) {
    const fill = ctx.createLinearGradient(0, 0, W * 0.6, H);
    stops.forEach((colour, i) => fill.addColorStop(i / Math.max(1, stops.length - 1), colour));
    return fill;
}

// A soft, dark copy of the photo behind it: shrink it to a few pixels, then stretch it back.
function blurredBackdrop(ctx, image) {
    const small = document.createElement('canvas');
    small.width = 27;
    small.height = 48;
    const s = small.getContext('2d');
    const scale = Math.max(small.width / image.width, small.height / image.height);
    s.drawImage(image, (small.width - image.width * scale) / 2, (small.height - image.height * scale) / 2, image.width * scale, image.height * scale);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(small, 0, 0, W, H);
    ctx.fillStyle = 'rgb(20 8 12 / 45%)';
    ctx.fillRect(0, 0, W, H);
}

// The card's words: size by length, like the quote cards on the site.
function cardText(ctx, data, font) {
    const length = [...data.text].length;
    const base = length <= 80 ? 84 : length <= 180 ? 66 : length <= 320 ? 54 : length <= 520 ? 44 : 38;
    const size = Math.round(base * font.scale);
    const css = `${font.italic ? 'italic ' : ''}${font.weight} ${size}px ${font.family}`;
    ctx.font = css;
    const lineHeight = size * 1.35;
    const lines = wrap(ctx, data.text, W - 200, Math.floor(900 / lineHeight));
    return { css, size, lineHeight, lines, height: lines.length * lineHeight + (data.isQuote ? size * 1.2 : 0) };
}

export async function buildStory(data) {
    const design = DESIGNS[data.design] || DESIGNS.wine;
    const font = FONTS[data.font] || FONTS.serif;
    await Promise.allSettled([
        document.fonts?.load(`${font.weight} 60px ${font.family}`),
        document.fonts?.load('600 40px "Nunito Sans"'),
        document.fonts?.load('700 40px Lora'),
    ]);

    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');

    let photo = null;
    if (data.photo) {
        try { photo = await loadImage(data.photo); } catch { photo = null; }
    }

    // Background
    if (photo) {
        blurredBackdrop(ctx, photo);
    } else {
        ctx.fillStyle = gradient(ctx, design.stops);
        ctx.fillRect(0, 0, W, H);
    }
    const ink = photo ? '#fff8ef' : design.ink;
    const soft = photo ? '#f2c38b' : design.soft;

    // Top: who posted it
    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';
    ctx.font = '700 40px "Nunito Sans", system-ui, sans-serif';
    ctx.fillStyle = ink;
    ctx.fillText(`@${data.username}`, 90, 170);
    ctx.font = '600 30px "Nunito Sans", system-ui, sans-serif';
    ctx.fillStyle = soft;
    ctx.fillText(t('on Bookworm'), 90, 222);

    // Measure first, so the photo (or words), book and caption sit together in the middle.
    ctx.font = '700 38px Lora, Georgia, serif';
    const bookLines = data.book ? wrap(ctx, `📖 ${data.book}`, W - 180, 2) : [];
    ctx.font = '500 36px "Nunito Sans", system-ui, sans-serif';
    const captionLines = data.caption ? wrap(ctx, data.caption, W - 180, 4) : [];
    const textBelow = (bookLines.length ? bookLines.length * 52 + 16 : 0) + captionLines.length * 50;

    let photoBox = null;
    let card = null;
    let mainHeight;
    if (photo) {
        const scale = Math.min(900 / photo.width, (textBelow ? 1080 : 1260) / photo.height);
        photoBox = { w: Math.round(photo.width * scale), h: Math.round(photo.height * scale) };
        mainHeight = photoBox.h;
    } else {
        card = cardText(ctx, data, font);
        mainHeight = card.height;
    }
    const gap = textBelow ? 80 : 0;
    let y = 300 + Math.max(0, (1420 - mainHeight - gap - textBelow) / 2);

    if (photoBox) {
        const x = (W - photoBox.w) / 2;
        ctx.save();
        ctx.shadowColor = 'rgb(0 0 0 / 45%)';
        ctx.shadowBlur = 60;
        ctx.shadowOffsetY = 24;
        roundRect(ctx, x, y, photoBox.w, photoBox.h, 36);
        ctx.fillStyle = '#120b0d';
        ctx.fill();
        ctx.restore();
        ctx.save();
        roundRect(ctx, x, y, photoBox.w, photoBox.h, 36);
        ctx.clip();
        ctx.drawImage(photo, x, y, photoBox.w, photoBox.h);
        ctx.restore();
        y += photoBox.h;
    } else {
        ctx.textAlign = 'center';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = design.ink;
        if (data.isQuote) {
            ctx.save();
            ctx.font = `700 ${card.size * 2.6}px Georgia, serif`;
            ctx.globalAlpha = 0.22;
            ctx.fillText('“', W / 2, y + card.size * 1.5);
            ctx.restore();
            y += card.size * 1.2;
        }
        ctx.font = card.css;
        card.lines.forEach((line) => {
            ctx.fillText(line, W / 2, y + card.size);
            y += card.lineHeight;
        });
    }
    y += gap;

    // Under it: the book and the caption
    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';
    if (bookLines.length) {
        ctx.font = '700 38px Lora, Georgia, serif';
        ctx.fillStyle = soft;
        bookLines.forEach((line) => {
            ctx.fillText(line, W / 2, y);
            y += 52;
        });
        y += 16;
    }
    ctx.font = '500 36px "Nunito Sans", system-ui, sans-serif';
    ctx.fillStyle = ink;
    captionLines.forEach((line) => {
        ctx.fillText(line, W / 2, y);
        y += 50;
    });

    // Bottom: the brand
    ctx.font = '700 46px Lora, Georgia, serif';
    ctx.fillStyle = ink;
    ctx.fillText('Bookworm', W / 2, 1790);
    ctx.font = '600 28px "Nunito Sans", system-ui, sans-serif';
    ctx.fillStyle = soft;
    ctx.fillText(window.location.host, W / 2, 1840);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
    if (!blob) throw new Error(t('Could not make the story picture.'));
    return new File([blob], `bookworm-story-${data.username}.png`, { type: 'image/png' });
}

export function storyData(button) {
    const d = button.dataset;
    return {
        username: d.storyUser || 'bookworm',
        photo: d.storyPhoto || null,
        text: d.storyText || '',
        isQuote: d.storyQuote === '1',
        design: d.storyDesign || 'wine',
        font: d.storyFont || 'serif',
        caption: d.storyCaption || '',
        book: d.storyBook || '',
    };
}

/** Share the picture (phone) or save it (computer). Call from a tap, with the file already made. */
export async function shareStory(file, link) {
    try { await navigator.clipboard?.writeText(link); } catch { /* the picture matters more than the link */ }
    if (navigator.canShare?.({ files: [file] })) {
        try {
            await navigator.share({ files: [file] });
            window.bookwormToast?.(t('Pick Instagram → Story. The post’s link is copied: add it with the Link sticker.'));
        } catch (error) {
            if (error?.name !== 'AbortError') window.bookwormToast?.(error.message, 'error');
        }
        return;
    }
    const url = URL.createObjectURL(file);
    const a = document.createElement('a');
    a.href = url;
    a.download = file.name;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 5000);
    window.bookwormToast?.(t('Story picture saved. Open Instagram, add it to your story, and paste the copied link in a Link sticker.'));
}

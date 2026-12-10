const pptxgen = require('pptxgenjs');
const { applyTheme } = require('/root/.claude/skills/synced/c98b9b58-e74b-492f-9489-27836c7fadf9_98d1c4ea-ba2d-429e-a26b-b48d79b6e5fc/pptx/scripts/apply_theme.js');
const fs = require('fs');
const D = __dirname, L = D + '/layers6/';
const META = JSON.parse(fs.readFileSync(D + '/layers6.json'));
const HOT = JSON.parse(fs.readFileSync(D + '/hot6.json'));
const NAMES = Object.keys(META).sort();
const HIDDEN = [];
const OUT = process.argv[2] || D + '/Bookworm-v6.pptx';
const PX = 144;
const THEME = { name: 'Bookworm Book', headFontFace: 'Arial', bodyFontFace: 'Arial', colors: { dk1: '2A1419', lt1: 'FFFCF8', dk2: '6E1A33', lt2: 'F8D9E1', accent1: 'F2B3C2', accent2: 'E9849C', accent3: '7A1F3A', accent4: '5A1022', accent5: 'B9AEAB', accent6: '8E1B36', hlink: 'F2B3C2', folHlink: 'E9849C' } };
const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE'; pres.title = 'Bookworm — pitch'; pres.author = 'Bookworm';
pres.theme = { headFontFace: 'Arial', bodyFontFace: 'Arial' };
pres.defineSlideMaster({ title: 'ART', background: { color: 'FFFCF8' }, objects: [] });
const NOTES = {
  '08-quote': 'INTERACTIVE. Walk the room through it: click the glowing sentence (it gets highlighted), click “Make a card”, click a few design swatches so they see the card change, then click Share — it lands in the feed. “↺ Try it again” restarts. Press → to move on.',
  '01-cover': 'Open on the cover and let it sit for a second. “This is Bookworm — a home for your reading life. And because it’s a reading app, this pitch is a book: six short chapters.” Click to open it.',
  '02-contents': 'Click six times to reveal the chapters. Keep it quick: “Ten minutes, six chapters.” Barnaby, our logo, travels through every page with us.',
  '03-hook': 'Chapter one. Ask the room, and click once per line: “Think of the last book that changed you.” Give them a few seconds. “Where’s the line that stopped you? Who did you tell about it?” Let a few people answer in their heads. Then: “Most reading apps can’t help you answer.” The line is in a screenshot folder, the book is on a list, the friend is in another app.',
  '04-problem': 'Click: Cold, Noisy, Scattered, then the trust line. Readers here tell us about accounts locked without a reason, support that never answers, charges after cancelling. Don’t name any competitor.',
  '05-solution': 'Chapter two. “Every book you finish takes a place in your own room — seasons, decorations, a window that shows the weather. People come back because it’s theirs.”',
  '06-shelves': 'INTERACTIVE. Click the shelf names on the left to switch the shelf, just like in the app (Library bookcase has a pulsing hint). “Pick the shelf that feels like you. Decorate it with acorns you earn by reading; the Christmas tree shelf only comes out in December.” When done, click anywhere else on the slide (or press →) to move on.',
  '07-bento': '“Here’s everything in one view.” Point at each tile briefly.',
  '09-quotes': 'Click through the three steps. “Any line you loved becomes a card — eight designs, five typefaces. Share it to the feed, send it to a friend, or post the link anywhere.” Every card carries the Bookworm name, so each share brings new readers.',
  '10-barnaby': 'Chapter three. INTERACTIVE: click a question on the right and Barnaby “types” and answers in the phone. Start with “Catch me up — no spoilers, please”. The answers are a sample written for the demo. Press → to move on.',
  '11-loop': '“This is the retention engine. Reading earns acorns, acorns decorate your room, a nicer room brings you back. Every December, readers share their Year in books — free marketing.”',
  '12-together': 'Chapter four. Calm by design: an “about books only” filter, muted words, unsend anything, and fair moderation — a written reason and an appeal for every suspension.',
  '13-trust': 'Chapter five arrives with a hard cut, no page turn. Say nothing for two seconds. Then: “Zero irrelevant ads. On free, on Pro, forever. If we ever show an ad, it will be about books — a new release or a bookshop near you — never random products.” Then the five promises.',
  '14-import': 'Click three times. “Switching costs readers nothing: bring your whole library from another app or a spreadsheet in a minute, see a preview first, and download everything any time you want to leave.” Readers trust an app that doesn’t lock them in.',
  '15-languages': 'Click four times and read each greeting out loud: Xoş gəldiniz. Hoş geldin. Dobro pozhalovat. Welcome. “Bookworm speaks Azerbaijani — every page, button and email.”',
  '16-insights': 'Part of Pro. “Pages per month, your habits, the authors you return to — and this year next to the last. Readers love seeing themselves in numbers.”',
  '17-pricing': 'Click: Free, then Pro. “We only earn when readers think it’s worth it.” Push yearly — payment fees take far less of a yearly plan.',
  '18-numbers': 'Click four times, one number each. Pause on the red zero.',
  '19-next': 'Chapter six. Click through the roadmap. On “Then”, point at the row of names: “Find a copy is already on every book page — Open Library, a library near you, Amazon, Audible, Google Books. Next, neighbourhood bookshops join as partners, so a reader can find the book down the street.” Later: schools and libraries.',
  '20-close': '“Think back to that last book that changed you. With Bookworm, its lines, its shelf and its friends all have a home.” Leave the QR code up so people can scan it. Thank them, then stop talking.',
};
const TR = { '06-shelves': 'morphQuick', '08-quote': 'morphQuick', '01-cover': 'fade', '02-contents': 'curlSingle', '03-hook': 'curl', '05-solution': 'curl', '10-barnaby': 'curl', '12-together': 'curl', '13-trust': 'none', '19-next': 'curl', '20-close': 'curl' };
const ANIM = {}, TRANS = {}; let n = 0;
const W = (n) => ({ t: 'with', el: 'a:worm', fx: 'wobble', dur: 220, n });
const SEQ = {
  '01-cover': [{ t: 'after', el: 'a:worm', fx: 'appear', delay: 500 }, { t: 'with', el: 'a:worm', fx: 'path', path: 'M -0.55 0 L 0 0 E', dur: 3600, delay: 500 }, { ...W(8), delay: 500 }, { t: 'after', el: 'a:worm', fx: 'wobble', dur: 700, n: 'indefinite' }],
  '02-contents': [
    { t: 'after', el: 'a:trunk', fx: 'wipe', dir: 'up', dur: 900, delay: 300 },
    { t: 'after', el: 'a:br1', fx: 'wipe', dir: 'left', dur: 500 }, { t: 'with', el: 'a:br2', fx: 'wipe', dir: 'right', dur: 500, delay: 150 }, { t: 'with', el: 'a:br3', fx: 'wipe', dir: 'up', dur: 500, delay: 250 },
    ...['leaf1', 'leaf2', 'leaf3', 'leaf4', 'leaf5'].map((k, i) => ({ t: i ? 'with' : 'after', el: 'a:' + k, fx: 'pop', dur: 550, delay: i * 160 })),
    { t: 'after', el: 'a:book1', fx: 'pop', dur: 450 }, { t: 'with', el: 'a:book2', fx: 'pop', dur: 450, delay: 150 },
    { t: 'after', el: 's:barnaby', fx: 'pop', dur: 600 },
    ...[1, 2, 3, 4, 5, 6].map(i => ({ t: 'click', el: 'l:' + i, fx: 'float', dur: 600 })),
  ],
  '08-highlights': [{ t: 'after', el: 'a:hlbar', fx: 'wipe', dir: 'right', dur: 800, delay: 600 }, ...[1, 2, 3].map(i => ({ t: 'click', el: 'l:' + i, fx: 'float', dur: 700 }))],
  '11-loop': [
    { t: 'after', el: 'a:arrow1', fx: 'wipe', dir: 'down', dur: 450, delay: 400 }, { t: 'after', el: 'a:arrow2', fx: 'wipe', dir: 'down', dur: 450 },
    { t: 'after', el: 'a:arrow3', fx: 'wipe', dir: 'up', dur: 450 }, { t: 'after', el: 'a:arrow4', fx: 'wipe', dir: 'up', dur: 450 },
    { t: 'after', el: 's:barnaby', fx: 'spin', dur: 1100 },
  ],
  '19-next': [
    { t: 'click', el: 'l:1', fx: 'float', dur: 700 },
    ...[['M 0 0 L 0.1302 0 E', 2], ['M 0.1302 0 L 0.375 0 E', 3], ['M 0.375 0 L 0.6198 0 E', 4]].map(([p, i]) => [{ t: 'click', el: 'a:worm', fx: 'path', path: p, dur: 1700 }, W(4), { t: 'with', el: 'l:' + i, fx: 'float', dur: 700, delay: 900 }]).flat(),
  ],
  '20-close': [1, 2, 3, 4].map(i => ({ t: i === 1 ? 'after' : 'with', el: 'a:card' + i, fx: 'pop', dur: 650, delay: 300 + (i - 1) * 220 })),
};
for (const name of NAMES) {
  const s = pres.addSlide({ masterName: 'ART' });
  s.background = { path: L + name + '-base.jpg' };
  const ls = META[name];
  const on = (l) => l.kind === 's' ? '!!' + l.id : l.kind === 'a' ? `${name} anim ${l.id}` : `${name} part ${l.id}`;
  const order = [...ls.filter(l => l.kind === 'l'), ...ls.filter(l => l.kind === 'a'), ...ls.filter(l => l.kind === 's')];
  for (const l of order) s.addImage({ path: L + l.file, x: l.x / PX, y: l.y / PX, w: l.w / PX, h: l.h / PX, objectName: on(l), altText: l.id === 'barnaby' ? 'Barnaby, the Bookworm mascot' : l.id === 'worm' ? 'A little bookworm' : `${name.slice(3)} detail ${l.id}` });
  for (const h of HOT[name] || []) s.addImage({ path: D + '/hot.png', x: h.x / PX, y: h.y / PX, w: h.w / PX, h: h.h / PX, objectName: 'Button: ' + h.go, altText: 'Button', hyperlink: { slide: NAMES.indexOf(h.go) + 1, tooltip: '' } });
  s.addNotes(NOTES[name] || '');
  n++;
  const byKey = (k) => { const [kind, id] = k.split(':'); return on(ls.find(l => l.kind === kind && l.id === id)); };
  const has = (k) => ls.some(l => l.kind + ':' + l.id === k);
  if (!SEQ[name] && has('a:typing')) SEQ[name] = [{ t: 'after', el: 'a:typing', fx: 'appear', delay: 250 }, { t: 'after', el: 'a:typing', fx: 'disappear', delay: 1100 }, { t: 'with', el: 'a:answer', fx: 'float', dur: 500 }];
  if (!SEQ[name] && has('a:pulse')) SEQ[name] = [{ t: 'after', el: 'a:pulse', fx: 'pulse', dur: 650, n: 'indefinite', delay: 400 }];
  if (name === '10-barnaby' && has('a:pulse')) SEQ[name] = [{ t: 'after', el: 'a:pulse', fx: 'pulse', dur: 650, n: 'indefinite', delay: 400 }];
  const seq = SEQ[name] || ls.filter(l => l.kind === 'l').map(l => ({ t: 'click', el: 'l:' + l.id, fx: 'float', dur: name === '03-hook' ? 900 : 700 }));
  if (seq.length) ANIM[n] = seq.map(e => ({ ...e, name: byKey(e.el) }));
  TRANS[n] = name.includes('~') ? 'morphQuick' : (TR[name] || 'morph');
  if (name.includes('~')) HIDDEN.push(n);
}
(async () => {
  await pres.writeFile({ fileName: OUT });
  await applyTheme(OUT, THEME);
  fs.writeFileSync(D + '/anim6.json', JSON.stringify({ ANIM, TRANS, HIDDEN }));
  console.log('wrote', n);
})();

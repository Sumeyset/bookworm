const pptxgen = require('pptxgenjs');
const { applyTheme } = require('/root/.claude/skills/synced/c98b9b58-e74b-492f-9489-27836c7fadf9_98d1c4ea-ba2d-429e-a26b-b48d79b6e5fc/pptx/scripts/apply_theme.js');
const fs = require('fs');
const D = __dirname, L = D + '/layers4/';
const META = JSON.parse(fs.readFileSync(D + '/layers4.json'));
const OUT = process.argv[2] || D + '/Bookworm-v4.pptx';
const PX = 144;
const THEME = { name: 'Bookworm Book', headFontFace: 'Arial', bodyFontFace: 'Arial', colors: { dk1: '2A1419', lt1: 'FFFCF8', dk2: '6E1A33', lt2: 'F8D9E1', accent1: 'F2B3C2', accent2: 'E9849C', accent3: '7A1F3A', accent4: '5A1022', accent5: 'B9AEAB', accent6: '8E1B36', hlink: 'F2B3C2', folHlink: 'E9849C' } };
const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE'; pres.title = 'Bookworm — pitch'; pres.author = 'Bookworm';
pres.theme = { headFontFace: 'Arial', bodyFontFace: 'Arial' };
pres.defineSlideMaster({ title: 'ART', background: { color: 'FFFCF8' }, objects: [] });
const NOTES = {
  '01-cover': 'Open on the cover and let it sit for a second. “This is Bookworm — a home for your reading life. And because it’s a reading app, this pitch is a book: six short chapters.” Click to open it.',
  '02-contents': 'Click six times to reveal the chapters. Keep it quick: “Ten minutes, six chapters.” Barnaby, our logo, travels through every page with us.',
  '03-hook': 'Chapter one. Ask the room, and click once per line: “Think of the last book that changed you.” Give them a few seconds. “Where’s the line that stopped you? Who did you tell about it?” Let a few people answer in their heads. Then: “Most reading apps can’t help you answer.” The line is in a screenshot folder, the book is on a list, the friend is in another app.',
  '04-problem': 'Click: Cold, Noisy, Scattered, then the trust line. Readers here tell us about accounts locked without a reason, support that never answers, charges after cancelling. Don’t name any competitor.',
  '05-solution': 'Chapter two. “Every book you finish takes a place in your own room — seasons, decorations, a window that shows the weather. People come back because it’s theirs.”',
  '06-shelves': 'Click four times, one shelf each. “Pick the shelf that feels like you. Decorate it with acorns you earn by reading, gift decorations to friends, leave notes in their rooms. The Christmas tree shelf only comes out in December — people wait for it.”',
  '07-bento': '“Here’s everything in one view.” Point at each tile briefly.',
  '08-highlights': 'Click through the three steps. “The line that stopped you now has a home — and a wall where friends can see it.”',
  '09-quotes': 'Click through the three steps. “Any line you loved becomes a card — eight designs, five typefaces. Share it to the feed, send it to a friend, or post the link anywhere.” Every card carries the Bookworm name, so each share brings new readers.',
  '10-barnaby': 'Chapter three. Barnaby grows big here. Click to reveal the questions. “An AI reading friend that lives inside your book. ‘Catch me up’ gives a spoiler-free recap when you come back after a week.”',
  '11-loop': '“This is the retention engine. Reading earns acorns, acorns decorate your room, a nicer room brings you back. Every December, readers share their Year in books — free marketing.”',
  '12-together': 'Chapter four. Calm by design: an “about books only” filter, muted words, unsend anything, and fair moderation — a written reason and an appeal for every suspension.',
  '13-trust': 'Chapter five arrives with a hard cut, no page turn. Say nothing for two seconds. Then: “Zero. On free, on Pro, forever.” Then the five promises.',
  '14-import': 'Click three times. “Switching costs readers nothing: bring your whole library from another app or a spreadsheet in a minute, see a preview first, and download everything any time you want to leave.” Readers trust an app that doesn’t lock them in.',
  '15-languages': 'Click four times and read each greeting out loud: Xoş gəldiniz. Hoş geldin. Dobro pozhalovat. Welcome. “Bookworm speaks Azerbaijani — every page, button and email.”',
  '16-insights': 'Part of Pro. “Pages per month, your habits, the authors you return to — and this year next to the last. Readers love seeing themselves in numbers.”',
  '17-pricing': 'Click: Free, then Pro. “We only earn when readers think it’s worth it.” Push yearly — payment fees take far less of a yearly plan.',
  '18-numbers': 'Click four times, one number each. Pause on the red zero.',
  '19-next': 'Chapter six. Click through the roadmap. On “Then”, point at the row of names: “Find a copy is already on every book page — Open Library, a library near you, Amazon, Audible, Google Books. Next, neighbourhood bookshops join as partners, so a reader can find the book down the street.” Later: schools and libraries.',
  '20-close': '“Think back to that last book that changed you. With Bookworm, its lines, its shelf and its friends all have a home.” Leave the QR code up so people can scan it. Thank them, then stop talking.',
};
const TR = { '01-cover': 'fade', '02-contents': 'curlSingle', '03-hook': 'curl', '05-solution': 'curl', '10-barnaby': 'curl', '12-together': 'curl', '13-trust': 'none', '19-next': 'curl', '20-close': 'curl' };
const ANIM = {}, TRANS = {}; let n = 0;
for (const name of Object.keys(META).sort()) {
  const s = pres.addSlide({ masterName: 'ART' });
  s.background = { path: L + name + '-base.jpg' };
  const ls = META[name];
  const reveals = ls.filter(l => l.kind === 'l'), statics = ls.filter(l => l.kind === 's');
  for (const l of [...reveals, ...statics]) s.addImage({ path: L + l.file, x: l.x / PX, y: l.y / PX, w: l.w / PX, h: l.h / PX, objectName: l.kind === 's' ? '!!' + l.id : `${name} part ${l.id}`, altText: l.id === 'barnaby' ? 'Barnaby, the Bookworm mascot' : `${name.slice(3)} detail ${l.id}` });
  s.addNotes(NOTES[name] || '');
  n++;
  if (reveals.length) ANIM[n] = { names: reveals.map(l => `${name} part ${l.id}`), dur: name === '03-hook' ? 900 : 700 };
  TRANS[n] = TR[name] || 'morph';
}
(async () => {
  await pres.writeFile({ fileName: OUT });
  await applyTheme(OUT, THEME);
  fs.writeFileSync(D + '/anim4.json', JSON.stringify({ ANIM, TRANS }));
  console.log('wrote', n);
})();

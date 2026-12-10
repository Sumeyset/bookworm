const pptxgen = require('pptxgenjs');
const { applyTheme } = require('/root/.claude/skills/synced/c98b9b58-e74b-492f-9489-27836c7fadf9_98d1c4ea-ba2d-429e-a26b-b48d79b6e5fc/pptx/scripts/apply_theme.js');
const fs = require('fs');
const D = __dirname, L = D + '/layers/';
const META = JSON.parse(fs.readFileSync(D + '/layers.json'));
const OUT = process.argv[2] || D + '/Bookworm-pitch.pptx';
const PX = 144; // 1920px slide = 13.333in

const THEME = { name: 'Bookworm Night', headFontFace: 'Arial', bodyFontFace: 'Arial', colors: { dk1: '0B0809', lt1: 'F5EFEA', dk2: '140C0E', lt2: 'F3EDE6', accent1: 'F2B3C2', accent2: 'E9849C', accent3: '7A1F3A', accent4: '5A1022', accent5: 'B9AEAB', accent6: '8E1B36', hlink: 'F2B3C2', folHlink: 'E9849C' } };
const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE';
pres.title = 'Bookworm — pitch';
pres.author = 'Bookworm';
pres.theme = { headFontFace: 'Arial', bodyFontFace: 'Arial' };
pres.defineSlideMaster({ title: 'ART', background: { color: '0B0809' }, objects: [] });

const ANIM = {}; const TRANS = {}; let n = 0;
// reveal: order of layer ids to reveal on click; z: order to stack them
function slide(name, section, notes, { reveal = true, z, trans = 'fade', native = [] } = {}) {
  const s = pres.addSlide({ masterName: 'ART', sectionTitle: section });
  s.background = { path: L + name + '-base.jpg' };
  const layers = META[name] || [];
  const stack = z ? z.map(id => layers.find(l => l.id === id)) : layers;
  for (const l of stack) s.addImage({ path: L + l.file, x: l.x / PX, y: l.y / PX, w: l.w / PX, h: l.h / PX, objectName: `${name} part ${l.id}`, altText: `${name.replace(/^\d+-|^x-/, '')} detail ${l.id}` });
  for (const t of native) s.addText(t.text, { isTextBox: true, margin: 0, objectName: t.name, ...t.o });
  s.addNotes(notes);
  n++;
  if (reveal && layers.length) ANIM[n] = { names: layers.map(l => `${name} part ${l.id}`), dur: name === '02-hook' ? 900 : 600 };
  TRANS[n] = trans;
  return s;
}
const mono = (o) => ({ fontFace: 'Courier New', fontSize: 13, bold: true, color: 'E9849C', charSpacing: 3, ...o });

pres.addSection({ title: 'Opening' });
slide('01-cover', 'Opening', 'Open warm and slow. “This is Bookworm — a home for your reading life.” Then click.', { trans: 'fade', native: [{ name: 'Presenter', text: '[YOUR NAME] · [YOUR ROLE]', o: mono({ x: 110 / PX, y: 760 / PX, w: 7, h: 0.35 }) }] });
slide('02-hook', 'Opening', 'Click three times, one line at a time. Say it slowly. After “Where does it go?” wait three seconds before clicking. Then: “The book goes on a list, a spreadsheet, or nowhere. The quote lives in a screenshot folder. The friend you wanted to tell is in another app.”', { trans: 'fadeBlack' });
slide('03-problem', 'Opening', 'Click to reveal Cold, Noisy, Scattered, then the trust line. Readers in our region tell us about accounts locked without a reason, support that never answers, and charges after cancelling. Don’t name any competitor — describe the pain.');

pres.addSection({ title: 'Product' });
slide('04-solution', 'Product', '“Every book you finish takes a place in your own room — with seasons, decorations, and a window that shows the weather outside. People come back because it’s theirs.”');
slide('05-bento', 'Product', '“Here’s everything in one view. Let me open three of these.” This slide is the menu for the next four.');
slide('06-places', 'Product', 'Bold move: a 45-second live demo here. Open a PDF, switch to the scriptorium, highlight a line. Have the app already open on the right book before you start.');
slide('07-barnaby', 'Product', 'Click to reveal the three questions. “An AI reading friend that lives inside your book. Catch me up gives a spoiler-free recap when you come back after a week.” Tip: replace the phone with a fresh screenshot of Barnaby answering a real question.');
slide('08-loop', 'Product', '“This is the retention engine. Reading earns acorns, acorns decorate your room, a nicer room brings you back. And every December readers share their Year in books — free marketing.”');
slide('09-together', 'Product', 'Calm by design: an “about books only” filter, muted words, unsend anything, and fair moderation — a written reason and an appeal for every suspension.');
slide('10-trust', 'Product', 'Hard cut from dark to light — no transition. Say nothing for two seconds. Then: “Zero. On free, on Pro, forever.” Then the five promises.', { trans: 'none' });
slide('11-languages', 'Product', 'Click four times and read each greeting out loud: Xoş gəldiniz. Hoş geldin. Dobro pozhalovat. Welcome. “Most reading apps ignore Azerbaijani. Bookworm speaks it — every page, button and email.”');

pres.addSection({ title: 'Business' });
slide('12-pricing', 'Business', 'Click: Free, then Pro. “We only earn when readers think it’s worth it.” Push yearly — payment fees take far less of a yearly plan than a monthly one.');
slide('13-numbers', 'Business', 'Click four times, one number each. Pause on the zero.');
slide('x-market', 'Business', 'Click three times — each ring with its line. Only use numbers you can cite, and put the source next to each one. If you can’t cite a number, delete it.', {
  z: ['3', '2', '1'],
  native: [0, 1, 2].map(i => ({ name: 'Market number ' + (i + 1), text: '[number of readers · source]', o: { x: 110 / PX, y: (480 + i * 175 + 92) / PX, w: 5.6, h: 0.35, fontFace: 'Arial', fontSize: 17, color: '9C918E' } })),
});
slide('x-traction', 'Business', 'Real numbers only, from Admin → Dashboard. If they are still small, keep the title “Early signals” and show week-over-week growth. Use a real reader quote or delete the quote line — never invent one.', {
  native: [...[0, 1, 2, 3].map(i => ({ name: 'Traction number ' + (i + 1), text: '[X]', o: { x: (110 + i * 425 + (i ? 40 : 0)) / PX, y: 470 / PX, w: 2.7, h: 1.15, fontFace: 'Arial', fontSize: 96, bold: true, color: 'F5EFEA', valign: 'bottom', charSpacing: -4 } })),
    { name: 'Reader quote', text: '“[A real quote from one of your readers]” — [Name]', o: { x: 110 / PX, y: 830 / PX, w: 11.5, h: 0.6, fontFace: 'Times New Roman', italic: true, fontSize: 28, color: 'F2B3C2' } }],
});
slide('x-ask', 'Business', 'Second hard cut to light — it signals this matters. Say the ask in one sentence, then what it unlocks.', {
  trans: 'none',
  native: [{ name: 'The ask', text: '[Amount / partnership / pilot]', o: { x: 110 / PX, y: 250 / PX, w: 11.7, h: 2.5, fontFace: 'Arial', fontSize: 72, bold: true, color: '140C0E', valign: 'top', charSpacing: -3, lineSpacingMultiple: 0.95 } },
    { name: 'What it unlocks', text: 'to reach our first 10,000 readers and launch on the Play Store.', o: { x: 110 / PX, y: 700 / PX, w: 11.7, h: 1.2, fontFace: 'Times New Roman', italic: true, fontSize: 36, color: '8E1B36' } }],
});
slide('14-close', 'Business', 'End on the 11 pm moment: “Now that book has somewhere to go.” Thank them, then stop talking.', { native: [{ name: 'Email', text: '[YOUR EMAIL]', o: mono({ x: 0, y: 852 / PX, w: 13.333, h: 0.35, align: 'center', color: 'B3A7A9' }) }] });

(async () => {
  await pres.writeFile({ fileName: OUT });
  await applyTheme(OUT, THEME);
  fs.writeFileSync(D + '/anim.json', JSON.stringify({ ANIM, TRANS }));
  console.log('wrote', OUT, n);
})();

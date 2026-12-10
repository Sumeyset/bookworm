const pptxgen = require('pptxgenjs');
const { applyTheme } = require('/root/.claude/skills/synced/c98b9b58-e74b-492f-9489-27836c7fadf9_98d1c4ea-ba2d-429e-a26b-b48d79b6e5fc/pptx/scripts/apply_theme.js');
const fs = require('fs');
const D = __dirname, L = D + '/layers2/';
const META = JSON.parse(fs.readFileSync(D + '/layers2.json'));
const OUT = process.argv[2] || D + '/Bookworm-v2.pptx';
const PX = 144;
const THEME = { name: 'Bookworm Night', headFontFace: 'Arial', bodyFontFace: 'Arial', colors: { dk1: '0B0809', lt1: 'F5EFEA', dk2: '140C0E', lt2: 'F3EDE6', accent1: 'F2B3C2', accent2: 'E9849C', accent3: '7A1F3A', accent4: '5A1022', accent5: 'B9AEAB', accent6: '8E1B36', hlink: 'F2B3C2', folHlink: 'E9849C' } };
const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE'; pres.title = 'Bookworm — pitch'; pres.author = 'Bookworm';
pres.theme = { headFontFace: 'Arial', bodyFontFace: 'Arial' };
pres.defineSlideMaster({ title: 'ART', background: { color: '0B0809' }, objects: [] });
const NOTES = {
  '01-cover': 'Open warm and slow: “This is Bookworm — a home for your reading life.” Meet Barnaby, top-left: he will travel with us through the whole deck.',
  '02-hook': 'Click three times, one line at a time. Say it slowly. After “Where does it go?” wait three seconds. “The book goes on a list, a spreadsheet, or nowhere. The quote lives in a screenshot folder. The friend you wanted to tell is in another app.”',
  '03-problem': 'Click: Cold, Noisy, Scattered, then the trust line. Readers in our region tell us about accounts locked without a reason, support that never answers, and charges after cancelling. Don’t name any competitor.',
  '04-solution': '“Every book you finish takes a place in your own room — seasons, decorations, a window that shows the weather. People come back because it’s theirs.”',
  '05-shelves': 'Click four times, one shelf each. “Pick the shelf that feels like you. Decorate it with acorns you earn by reading, gift decorations to friends, and leave notes in their rooms. The Christmas tree shelf only comes out in December — people wait for it.”',
  '06-bento': '“Here’s everything in one view. Let me show you a few.”',
  '07-places': 'Click to bring in each reading place. Bold move: a 45-second live demo — open a PDF, switch to the scriptorium, highlight a line. Have the app open on the right book before you start.',
  '08-highlights': 'Click through the three steps. “The sentence that stopped you at 11 pm now has a home — and a wall where friends can see it.”',
  '09-barnaby': 'Barnaby grows to full size here. Click to reveal the three questions. “An AI reading friend that lives inside your book. ‘Catch me up’ gives a spoiler-free recap when you come back after a week.”',
  '10-loop': 'Barnaby sits in the middle of the loop. “This is the retention engine. Reading earns acorns, acorns decorate your room, a nicer room brings you back. Every December, readers share their Year in books — free marketing.”',
  '11-together': 'Calm by design: an “about books only” filter, muted words, unsend anything, and fair moderation — a written reason and an appeal for every suspension.',
  '12-insights': 'Part of Pro. “Pages per month, your habits, the authors you return to, how you rate — and this year next to the last. Readers love seeing themselves in numbers.”',
  '13-trust': 'Hard cut from dark to light — no transition. Say nothing for two seconds. Then: “Zero. On free, on Pro, forever.” Then the five promises.',
  '14-languages': 'Click four times and read each greeting out loud: Xoş gəldiniz. Hoş geldin. Dobro pozhalovat. Welcome. “Most reading apps ignore Azerbaijani. Bookworm speaks it — every page, button and email.”',
  '15-pricing': 'Click: Free, then Pro. “We only earn when readers think it’s worth it.” Push yearly — payment fees take far less of a yearly plan than a monthly one.',
  '16-numbers': 'Click four times, one number each. Pause on the zero.',
  '17-next': 'Click through the roadmap. On “Then”, point at the screenshot: “Find a copy is already on every book page — library, Open Library, stores. Next, local bookshops join as partners, so a reader can find the book down the street.” Later: schools and libraries.',
  '18-close': 'End on the 11 pm moment: “Now that book has somewhere to go.” Thank them, then stop talking.',
};
const TR = { '01-cover': 'fade', '13-trust': 'none' };
const ANIM = {}, TRANS = {}; let n = 0;
for (const name of Object.keys(META).sort()) {
  const s = pres.addSlide({ masterName: 'ART' });
  s.background = { path: L + name + '-base.jpg' };
  const ls = META[name];
  const reveals = ls.filter(l => l.kind === 'l'), statics = ls.filter(l => l.kind === 's');
  for (const l of [...reveals, ...statics]) s.addImage({ path: L + l.file, x: l.x / PX, y: l.y / PX, w: l.w / PX, h: l.h / PX, objectName: l.kind === 's' ? '!!' + l.id : `${name} part ${l.id}`, altText: l.id === 'barnaby' ? 'Barnaby, the Bookworm mascot' : `${name.slice(3)} detail ${l.id}` });
  s.addNotes(NOTES[name] || '');
  n++;
  if (reveals.length) ANIM[n] = { names: reveals.map(l => `${name} part ${l.id}`), dur: name === '02-hook' ? 1000 : 700 };
  TRANS[n] = TR[name] || 'morph';
}
(async () => {
  await pres.writeFile({ fileName: OUT });
  await applyTheme(OUT, THEME);
  fs.writeFileSync(D + '/anim2.json', JSON.stringify({ ANIM, TRANS }));
  console.log('wrote', n);
})();

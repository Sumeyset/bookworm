// Modern pitch visuals: full 16:9 slides + transparent device mockups
const { chromium } = require('playwright');
const fs = require('fs');
const OUT = '/home/user/bookworm/pitch/modern/';
const SC = 'file:///home/user/bookworm/pitch/visuals/screens/';
const IMG = 'file:///home/user/bookworm/public/images/';
const F = 'file://' + __dirname + '/node_modules/@fontsource/';
const TMP = __dirname + '/tmp/';
for (const d of ['', 'slides', 'devices', 'backgrounds']) fs.mkdirSync(OUT + d, { recursive: true });
fs.mkdirSync(TMP, { recursive: true });

const ff = (fam, dir, w, sub, style = 'normal') => `@font-face{font-family:'${fam}';font-weight:${w};font-style:${style};src:url(${F}${dir}/files/${dir}-${sub}-${w}-${style}.woff2)}`;
let FONTS = '';
for (const w of [400, 500, 600, 700]) for (const sub of ['latin', 'latin-ext', 'cyrillic']) FONTS += ff('Inter', 'inter-tight', w, sub);
FONTS += ff('Serif', 'instrument-serif', 400, 'latin', 'italic') + ff('Serif', 'instrument-serif', 400, 'latin-ext', 'italic') + ff('Serif', 'instrument-serif', 400, 'latin');
FONTS += ff('Mono', 'jetbrains-mono', 500, 'latin');

const GRAIN = `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 .06 0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E")`;

const CSS = `<style>${FONTS}
*{box-sizing:border-box;margin:0}
body{background:transparent;font-family:Inter;color:#F5EFEA;-webkit-font-smoothing:antialiased}
.s{width:1920px;height:1080px;position:relative;overflow:hidden;background:#0B0809}
.s.light{background:#F3EDE6;color:#140C0E}
.glow{position:absolute;border-radius:50%;filter:blur(120px);pointer-events:none}
.grain{position:absolute;inset:0;background:${GRAIN};pointer-events:none;mix-blend-mode:overlay}
.eye{font:500 17px Mono;letter-spacing:.18em;text-transform:uppercase;color:#E9849C}
.light .eye{color:#9B1C3A}
h1,.h1{font:600 92px/1 Inter;letter-spacing:-.045em}
h2,.h2{font:600 72px/1.02 Inter;letter-spacing:-.04em}
i,.ser{font-family:Serif;font-style:italic;font-weight:400;letter-spacing:-.01em;color:#F2B3C2}
.light i{color:#8E1B36}
.mut{color:#9C918E}.light .mut{color:#6E6461}
.lede{font:400 28px/1.4 Inter;letter-spacing:-.01em;color:#B9AEAB}
.light .lede{color:#5D5350}
.glass{background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.025));border:1px solid rgba(255,255,255,.1);border-radius:28px;box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}
.phone{position:absolute;width:var(--w);aspect-ratio:1170/1992;padding:calc(var(--w)*.035);border-radius:calc(var(--w)*.15);background:linear-gradient(145deg,#3a3537,#141113 40%,#2a2527);box-shadow:0 0 0 1.5px rgba(255,255,255,.14) inset,0 60px 120px -30px rgba(0,0,0,.85),0 30px 60px -20px rgba(80,10,30,.45)}
.phone>img{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:calc(var(--w)*.118);display:block}
.phone:after{content:'';position:absolute;left:50%;top:calc(var(--w)*.06);width:calc(var(--w)*.28);height:calc(var(--w)*.075);transform:translateX(-50%);background:#050405;border-radius:99px}
.win{position:absolute;width:var(--w);border-radius:18px;overflow:hidden;background:#1a1416;box-shadow:0 0 0 1px rgba(255,255,255,.12),0 80px 140px -40px rgba(0,0,0,.9),0 30px 80px -30px rgba(90,15,35,.5)}
.win .bar{height:38px;display:flex;align-items:center;gap:9px;padding:0 16px;background:#1d1719;border-bottom:1px solid rgba(255,255,255,.06)}
.win .bar i{width:12px;height:12px;border-radius:50%;background:#3a3235;display:block}
.win .bar span{margin-left:auto;margin-right:auto;font:500 13px Mono;color:#7d7173;letter-spacing:.04em}
.win img{display:block;width:100%}
.chip{display:inline-flex;align-items:center;gap:10px;padding:14px 24px;border-radius:99px;font:500 22px Inter;letter-spacing:-.01em;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);color:#EDE4E1}
.light .chip{background:#fff;border-color:rgba(0,0,0,.08);color:#2a1d20}
.tag{font:500 15px Mono;letter-spacing:.14em;text-transform:uppercase;color:#8d8183}
.foot{position:absolute;left:96px;right:96px;bottom:52px;display:flex;justify-content:space-between;font:500 15px Mono;letter-spacing:.14em;text-transform:uppercase;color:#5f5557}
.light .foot{color:#a2989a}
</style>`;

const base = (inner, { light = false, glows = true, n = '' } = {}) => `<div id="f" class="s${light ? ' light' : ''}">${glows && !light ? `<div class="glow" style="width:1100px;height:900px;left:-250px;top:-420px;background:#5A1022;opacity:.75"></div><div class="glow" style="width:900px;height:700px;right:-300px;bottom:-380px;background:#7A1F3A;opacity:.5"></div>` : ''}${glows && light ? `<div class="glow" style="width:1000px;height:800px;right:-300px;top:-400px;background:#F2B3C2;opacity:.55"></div>` : ''}${inner}<div class="grain"></div>${n ? `<div class="foot"><span>Bookworm</span><span>${n}</span></div>` : ''}</div>`;
const phone = (src, w, style) => `<div class="phone" style="--w:${w}px;${style}"><img src="${SC + src}.jpg"></div>`;
const win = (src, w, style, url = 'bookworm.shamz.dev') => `<div class="win" style="--w:${w}px;${style}"><div class="bar"><i></i><i></i><i></i><span>${url}</span></div><img src="${SC + src}.jpg"></div>`;

const SLIDES = {
  '01-cover': base(`
    <div style="position:absolute;left:110px;top:300px;width:780px">
      <div class="eye">A living library for readers</div>
      <div style="font:600 190px/0.9 Inter;letter-spacing:-.06em;margin:28px 0 34px">Bookworm</div>
      <div style="font:400 58px/1.1 Serif;font-style:italic;color:#F2B3C2">Your reading life,<br>beautifully shelved.</div>
    </div>
    <div style="position:absolute;right:-180px;top:170px;perspective:2200px"><div style="transform:rotateY(-22deg) rotateX(6deg);transform-origin:left center">${win('room_desk_crop', 1100, 'position:relative')}</div></div>
    ${phone('room_phone', 300, 'right:250px;top:470px;transform:rotate(-4deg)')}
  `, { n: 'bookworm.shamz.dev' }),

  '02-hook': base(`
    <div style="position:absolute;inset:0;display:flex;flex-direction:column;justify-content:center;padding:0 160px">
      <div class="eye" style="margin-bottom:40px">11:04 pm</div>
      <div style="font:600 200px/0.92 Inter;letter-spacing:-.06em">It’s 11 pm.</div>
      <div class="lede" style="font-size:44px;margin-top:46px;color:#B9AEAB">You just finished a book that changed something in you.</div>
      <div style="font:400 112px/1.1 Serif;font-style:italic;color:#F2B3C2;margin-top:26px">Where does it go?</div>
    </div>`, { n: '01 / The moment' }),

  '03-problem': base(`
    <div style="position:absolute;left:110px;top:120px;width:1700px">
      <div class="eye">The problem</div>
      <h1 style="margin-top:28px;font-size:104px">Reading is personal.<br><i>Reading apps aren’t.</i></h1>
    </div>
    <div style="position:absolute;left:110px;right:110px;top:540px;display:grid;grid-template-columns:repeat(3,1fr);gap:28px">
      ${[['01', 'Cold', 'Trackers feel like spreadsheets.'], ['02', 'Noisy', 'Feeds drift into ads and drama.'], ['03', 'Scattered', 'Books, PDFs, quotes and friends live in five different places.']].map(([n, h, t]) => `<div class="glass" style="padding:44px 44px 48px;height:300px"><div class="tag">${n}</div><div style="font:600 54px Inter;letter-spacing:-.035em;margin:26px 0 14px">${h}</div><div class="lede" style="font-size:26px">${t}</div></div>`).join('')}
    </div>
    <div class="lede" style="position:absolute;left:110px;bottom:120px;font-size:26px">And readers don’t trust them — <span style="color:#F5EFEA">locked accounts, silent support, charges after cancelling.</span></div>
  `, { n: '02 / Problem' }),

  '04-solution': base(`
    <div style="position:absolute;left:110px;top:110px;width:1700px;display:flex;justify-content:space-between;align-items:flex-end">
      <div><div class="eye">The solution</div><h1 style="margin-top:26px">A room that grows<br><i>with every book.</i></h1></div>
      <div class="lede" style="width:520px;font-size:26px;margin-bottom:10px">Your shelf, a real reader, your friends and an AI reading companion — in one place that feels like yours.</div>
    </div>
    ${win('room_desk_crop', 1240, 'left:200px;top:470px')}
    ${phone('room_phone', 290, 'right:230px;top:420px')}
  `, { n: '03 / Solution' }),

  '05-bento': base(`
    <div style="position:absolute;left:96px;top:84px"><div class="eye">What’s inside</div><h2 style="margin-top:20px">Everything a reader needs. <i>Nothing they don’t.</i></h2></div>
    <div style="position:absolute;left:96px;right:96px;top:300px;bottom:110px;display:grid;grid-template-columns:1.5fr 1fr 1fr;grid-template-rows:1fr 1fr;gap:22px">
      <div class="glass" style="grid-row:span 2;overflow:hidden;position:relative;padding:40px"><div class="tag">Reader</div><div style="font:600 40px/1.1 Inter;letter-spacing:-.03em;margin-top:14px">Your PDFs and EPUBs,<br><i>as a real book.</i></div><div style="position:absolute;left:40px;right:-60px;bottom:-30px;height:420px;border-radius:16px;overflow:hidden;box-shadow:0 0 0 1px rgba(255,255,255,.1),0 40px 80px -20px #000"><img src="${SC}reader_medieval_desk.jpg" style="width:100%;margin-top:-40px"></div></div>
      ${[['Barnaby', 'An AI that’s read<br><i>everything.</i>', 'barnaby_phone', '0'], ['Clubs', 'Book clubs &<br><i>buddy reads.</i>', 'club_phone', '-60px'], ['Quote wall', 'The lines<br><i>that stay.</i>', 'quotes_phone', '-150px'], ['Year in books', 'A story to<br><i>share.</i>', 'year_phone', '-110px']].map(([t, h, img, off]) => `<div class="glass" style="overflow:hidden;position:relative;padding:34px"><div class="tag">${t}</div><div style="font:600 32px/1.1 Inter;letter-spacing:-.03em;margin-top:12px;position:relative;z-index:2">${h}</div><div style="position:absolute;right:-30px;top:110px;width:260px;border-radius:26px;overflow:hidden;box-shadow:0 0 0 6px #1a1517,0 0 0 7px rgba(255,255,255,.12),0 30px 60px -10px #000;transform:rotate(-6deg)"><img src="${SC + img}.jpg" style="width:100%;display:block;margin-top:${off}"></div></div>`).join('')}
    </div>`, { n: '04 / Product' }),

  '06-places': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">The reader</div><h1 style="margin-top:26px">Read anywhere.<br><i>Even on a starship.</i></h1></div>
    <div class="lede" style="position:absolute;right:110px;top:190px;width:560px;font-size:26px">Six reading places — a medieval scriptorium, an old library, a starship, a seaside cottage, a tea house and a desert caravan.</div>
    <div style="position:absolute;left:-60px;right:-60px;top:520px;display:flex;gap:30px;justify-content:center;perspective:2400px">
      ${[['reader_medieval_desk', 'Scriptorium', -8], ['reader_library_desk', 'Old library', -3], ['reader_space_desk', 'Starship', 3], ['reader_seaside_desk', 'Seaside', 8]].map(([s, l, r]) => `<div style="transform:rotateY(${-r * 1.6}deg) translateY(${Math.abs(r) * 4}px)"><div class="win" style="--w:470px;position:relative"><div class="bar"><i></i><i></i><i></i></div><img src="${SC + s}.jpg"></div><div class="tag" style="margin-top:26px;text-align:center;color:#b3a7a9">${l}</div></div>`).join('')}
    </div>`, { n: '05 / Reader' }),

  '07-barnaby': base(`
    <div class="glow" style="width:700px;height:700px;left:250px;top:250px;background:#C2416A;opacity:.35"></div>
    ${phone('barnaby_phone', 400, 'left:300px;top:150px;transform:rotate(-5deg)')}
    <img src="${IMG}barnaby.png" style="position:absolute;left:600px;top:120px;width:190px;border-radius:50%;box-shadow:0 30px 60px -10px rgba(0,0,0,.7);transform:rotate(8deg)">
    <div style="position:absolute;left:960px;top:250px;width:860px">
      <div class="eye">Meet Barnaby</div>
      <h1 style="margin-top:26px;font-size:80px">The bookworm who<br>has <i>read everything.</i></h1>
      <div class="lede" style="margin-top:34px;font-size:28px;width:760px">An AI reading friend that lives inside your book. It recommends, explains, and catches you up — without spoilers.</div>
      <div style="display:flex;flex-direction:column;gap:16px;margin-top:46px;align-items:flex-start">
        <span class="chip">What should I read next?</span>
        <span class="chip" style="background:#F2B3C2;color:#2a0d16;border-color:transparent;margin-left:80px">Catch me up — no spoilers, please</span>
        <span class="chip">Explain this passage</span>
      </div>
    </div>`, { n: '06 / Barnaby' }),

  '08-loop': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Retention</div><h1 style="margin-top:26px">A habit loop<br><i>people love.</i></h1></div>
    <svg style="position:absolute;left:150px;top:470px" width="560" height="500" viewBox="0 0 560 500">
      <defs><marker id="a" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#E9849C"/></marker></defs>
      <ellipse cx="280" cy="250" rx="200" ry="175" fill="none" stroke="rgba(233,132,156,.35)" stroke-width="2" stroke-dasharray="4 10"/>
      ${[[280, 75, 'Read'], [480, 250, 'Earn acorns'], [280, 425, 'Decorate'], [80, 250, 'Come back']].map(([x, y, t], i) => `<g><circle cx="${x}" cy="${y}" r="${i === 0 ? 62 : 56}" fill="${i === 0 ? '#F2B3C2' : '#1c1517'}" stroke="rgba(255,255,255,.14)"/><text x="${x}" y="${y + 8}" text-anchor="middle" font-family="Inter" font-weight="600" font-size="${t.length > 6 ? 19 : 22}" fill="${i === 0 ? '#2a0d16' : '#F5EFEA'}">${t}</text></g>`).join('')}
      <path d="M345 92 Q440 130 462 186" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/><path d="M462 314 Q440 380 345 410" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/><path d="M215 410 Q120 380 98 314" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/><path d="M98 186 Q120 120 215 92" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/>
    </svg>
    ${phone('chall_phone', 330, 'left:900px;top:250px;transform:rotate(-6deg)')}
    ${phone('year_phone', 360, 'left:1300px;top:180px;transform:rotate(4deg)')}
    <div class="lede" style="position:absolute;left:880px;bottom:110px;width:900px;font-size:24px">Monthly challenges, streaks with freezes, a room to decorate — and a <span style="color:#F5EFEA">“Year in books”</span> story readers share every December.</div>
  `, { n: '07 / Habits' }),

  '09-together': base(`
    <div style="position:absolute;left:110px;top:110px;width:720px"><div class="eye">Community</div><h1 style="margin-top:26px">Better with friends.<br><i>Calm by design.</i></h1>
      <div class="lede" style="margin-top:34px;font-size:27px">A feed about books, book clubs, buddy reads, live reading rooms and a wall of favourite lines.</div>
      <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:44px">${['“About books only” filter', 'Muted words', 'Unsend anything', 'Fair moderation with appeals'].map(t => `<span class="chip" style="font-size:20px;padding:12px 22px">${t}</span>`).join('')}</div></div>
    ${phone('feed_phone', 330, 'left:960px;top:240px;transform:rotate(-8deg)')}
    ${phone('club_phone', 350, 'left:1230px;top:150px;z-index:2')}
    ${phone('buddy_phone', 330, 'left:1520px;top:240px;transform:rotate(8deg)')}
  `, { n: '08 / Together' }),

  '10-trust': base(`
    <div style="position:absolute;left:70px;top:20px;font:600 980px/1 Inter;letter-spacing:-.08em;color:#140C0E">0</div>
    <div style="position:absolute;left:120px;top:925px;font-size:22px" class="eye">ads. ever. on any plan.</div>
    <div style="position:absolute;left:1120px;top:140px;width:700px">
      <div class="eye">Built on trust</div><h2 style="margin-top:22px;font-size:64px">Promises,<br><i>not policies.</i></h2>
      <div style="margin-top:40px;display:flex;flex-direction:column;gap:2px">
      ${['Every suspension comes with a reason and an appeal', 'Download everything, any time', 'Cancel in one click, inside the app', 'A real person answers every message', 'Unsend anything you sent'].map(t => `<div style="display:flex;gap:20px;align-items:center;padding:20px 0;border-top:1px solid rgba(0,0,0,.1);font:500 26px Inter;letter-spacing:-.015em"><span style="width:30px;height:30px;border-radius:50%;background:#140C0E;color:#F3EDE6;display:grid;place-items:center;font-size:16px;flex:none">✓</span>${t}</div>`).join('')}</div></div>
  `, { light: true, n: '09 / Trust' }),

  '11-languages': base(`
    <div style="position:absolute;left:110px;top:100px;right:110px;display:flex;justify-content:space-between;align-items:flex-end"><div><div class="eye">Local first</div><h1 style="margin-top:26px">Speaks your <i>language.</i></h1></div><div class="lede" style="width:560px;font-size:25px">Every page, button and email in Azerbaijani, Turkish, Russian and English.</div></div>
    <div style="position:absolute;left:0;right:0;top:360px;display:flex;justify-content:center;gap:70px">
    ${[['lang_az', 'Xoş gəldiniz'], ['lang_tr', 'Hoş geldin'], ['lang_ru', 'Добро пожаловать'], ['lang_en', 'Welcome']].map(([s, g], i) => `<div style="position:relative;width:300px;height:600px"><div style="font:600 ${g.length > 12 ? 30 : 38}px Inter;letter-spacing:-.03em;text-align:center;margin-bottom:30px;white-space:nowrap">${g}</div>${phone(s, 300, `left:0;top:76px;transform:translateY(${[30, 0, 30, 0][i]}px)`)}</div>`).join('')}
    </div>`, { n: '10 / Languages' }),

  '12-pricing': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Business model</div><h1 style="margin-top:26px">Free is complete.<br><i>Pro is more.</i></h1></div>
    <div style="position:absolute;left:110px;bottom:120px;width:640px" class="lede"><span style="color:#F5EFEA">No ads on any plan.</span> 7-day free trial, cancel in one click. Later: bookshop partnerships and school & library plans.</div>
    <div style="position:absolute;right:110px;top:150px;display:flex;gap:26px">
      <div class="glass" style="width:440px;padding:48px"><div class="tag">Free</div><div style="font:600 96px Inter;letter-spacing:-.05em;margin:22px 0 6px">$0</div><div class="mut" style="font-size:22px">forever</div>
        <div style="margin-top:40px;display:flex;flex-direction:column;gap:18px;font:400 23px Inter;color:#D9CFCC">${['Shelves, rooms & tracking', 'The full reader', 'Clubs, buddy reads, messages', 'Import & export everything', 'Barnaby — 40 questions a day'].map(t => `<div>— ${t}</div>`).join('')}</div></div>
      <div class="glass" style="width:480px;padding:48px;background:linear-gradient(180deg,rgba(242,179,194,.16),rgba(242,179,194,.04));border-color:rgba(242,179,194,.35);position:relative;box-shadow:0 40px 120px -30px rgba(194,65,106,.55)"><div class="tag" style="color:#F2B3C2">Pro</div><div style="font:600 96px Inter;letter-spacing:-.05em;margin:22px 0 6px">$2.99<span style="font-size:30px;color:#9C918E;letter-spacing:0"> /mo</span></div><div style="font-size:22px;color:#F2B3C2">or $19.99 a year — most choose this</div>
        <div style="margin-top:40px;display:flex;flex-direction:column;gap:18px;font:400 23px Inter;color:#EDE4E1">${['Everything in Free', 'Full reading insights', 'Barnaby — 150 questions a day', '10 GB for your own books', 'Extra streak freezes'].map(t => `<div>— ${t}</div>`).join('')}</div></div>
    </div>`, { n: '11 / Business' }),

  '13-numbers': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Bookworm today</div><h1 style="margin-top:26px">Small app. <i>Big shelf.</i></h1></div><div class="lede" style="position:absolute;right:110px;top:200px;width:560px;font-size:26px">Live at bookworm.shamz.dev. Installs on any phone from the browser and works offline.</div>
    <div style="position:absolute;left:110px;right:110px;bottom:150px;display:grid;grid-template-columns:repeat(4,1fr);gap:0">
      ${[['4', 'languages'], ['6', 'reading places'], ['2', 'formats: PDF & EPUB'], ['0', 'ads, ever']].map(([n, l], i) => `<div style="padding:0 40px;border-left:1px solid rgba(255,255,255,${i ? .12 : 0});${i ? '' : 'padding-left:0'}"><div style="font:600 260px/0.9 Inter;letter-spacing:-.07em;${i === 3 ? 'color:#F2B3C2' : ''}">${n}</div><div class="tag" style="margin-top:26px;font-size:17px;color:#b3a7a9">${l}</div></div>`).join('')}
    </div>`, { n: '12 / Today' }),

  '14-close': base(`
    <div class="glow" style="width:1200px;height:900px;left:360px;top:200px;background:#7A1F3A;opacity:.45"></div>
    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center">
      <img src="${IMG}barnaby.png" style="width:150px;border-radius:50%;margin-bottom:56px;box-shadow:0 30px 70px -10px rgba(0,0,0,.7)">
      <div style="font:600 118px/1 Inter;letter-spacing:-.055em">Let’s give every reader</div>
      <div style="font:400 150px/1.05 Serif;font-style:italic;color:#F2B3C2;margin-top:8px">a room of their own.</div>
      <div class="tag" style="margin-top:70px;font-size:20px;color:#b3a7a9">bookworm.shamz.dev</div>
    </div>`, {}),
};

const BACKGROUNDS = {
  'dark': base(''),
  'dark-with-footer': base('', { n: '' }),
  'light': base('', { light: true }),
  'dark-plain': base('', { glows: false }),
};

const PHONES = ['room_phone', 'barnaby_phone', 'book_phone', 'feed_phone', 'club_phone', 'buddy_phone', 'quotes_phone', 'year_phone', 'chall_phone', 'shop_phone', 'rooms_phone', 'reader_phone', 'reader_hl_phone', 'insights_phone', 'home_phone', 'landing_phone', 'lang_az', 'lang_tr', 'lang_ru', 'lang_en', 'notifs_phone', 'help_phone'];
const WINS = ['room_desk_crop', 'reader_medieval_desk', 'reader_library_desk', 'reader_space_desk', 'reader_seaside_desk', 'reader_hl_desk', 'reader_settings_desk', 'insights_desk', 'pro_desk', 'landing_desk'];

let k = 0;
const render = async (pg, html, path, opts = {}) => {
  const f = TMP + 'm' + (k++) + '.html';
  fs.writeFileSync(f, '<html><head><meta charset="utf-8">' + CSS + '</head><body>' + html + '</body></html>');
  await pg.goto('file://' + f); await pg.evaluate(() => document.fonts.ready); await pg.waitForTimeout(250);
  await (await pg.$('#f')).screenshot({ path, omitBackground: !!opts.transparent, ...(opts.jpeg ? { type: 'jpeg', quality: 92 } : {}) });
};

(async () => {
  const which = process.argv[2] || 'slides,bg,devices';
  const b = await chromium.launch();
  const pg = await b.newPage({ viewport: { width: 1920, height: 1080 }, deviceScaleFactor: 2 });
  if (which.includes('slides')) for (const [n, h] of Object.entries(SLIDES)) if (!process.argv[3] || n.startsWith(process.argv[3])) await render(pg, h, OUT + 'slides/' + n + '.jpg', { jpeg: true });
  if (which.includes('bg')) for (const [n, h] of Object.entries(BACKGROUNDS)) await render(pg, h, OUT + 'backgrounds/' + n + '.jpg', { jpeg: true });
  if (which.includes('devices')) {
    for (const p of PHONES) await render(pg, `<div id="f" style="display:inline-block;padding:60px 70px 130px;position:relative;width:620px;height:1050px">${phone(p, 480, 'left:70px;top:60px')}</div>`, OUT + 'devices/phone-' + p.replace(/_phone$/, '').replace(/_/g, '-') + '.png', { transparent: true });
    for (const w of WINS) await render(pg, `<div id="f" style="display:inline-block;padding:60px 90px 150px">${win(w, 1600, 'position:relative')}</div>`, OUT + 'devices/browser-' + w.replace(/_desk(_crop)?$/, '').replace(/_/g, '-') + '.png', { transparent: true });
  }
  await b.close();
})();

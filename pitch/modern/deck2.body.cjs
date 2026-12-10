
// ---------- v2 slides: data-l = reveal on click (in order), data-s = static named layer (Morph target) ----------
const BL = 'file://' + __dirname + '/barnaby-logo.png';
const bw = (x, y, w) => `<img data-s="barnaby" src="${BL}" style="position:absolute;left:${x}px;top:${y}px;width:${w}px;height:${w}px;border-radius:50%;box-shadow:0 24px 60px -12px rgba(0,0,0,.75),0 0 0 1px rgba(255,255,255,.08);z-index:5">`;
const at = (attr, html) => `<div ${attr}>${html}</div>`;
const shelfTile = (img, label, sub, x, y, w, h, l) => `<div data-l="${l}" style="position:absolute;left:${x}px;top:${y}px;width:${w}px;height:${h}px;border-radius:22px;overflow:hidden;box-shadow:0 0 0 1px rgba(255,255,255,.12),0 40px 80px -25px rgba(0,0,0,.9)"><img src="${SC + img}.jpg" style="width:100%;height:100%;object-fit:cover;object-position:center 40%;display:block"><div style="position:absolute;inset:auto 0 0 0;height:45%;background:linear-gradient(to top,rgba(11,8,9,.85),transparent)"></div><div style="position:absolute;left:24px;bottom:20px"><div style="font:600 28px Inter;letter-spacing:-.02em">${label}</div>${sub ? `<div class="tag" style="color:#F2B3C2;margin-top:6px;font-size:13px">${sub}</div>` : ''}</div></div>`;

const SLIDES = {
  '01-cover': base(`
    ${bw(110, 150, 120)}
    <div style="position:absolute;left:110px;top:330px;width:780px">
      <div class="eye">A living library for readers</div>
      <div style="font:600 190px/0.9 Inter;letter-spacing:-.06em;margin:28px 0 34px">Bookworm</div>
      <div style="font:400 58px/1.1 Serif;font-style:italic;color:#F2B3C2">Your reading life,<br>beautifully shelved.</div>
    </div>
    <div style="position:absolute;right:-180px;top:170px;perspective:2200px"><div style="transform:rotateY(-22deg) rotateX(6deg);transform-origin:left center">${win('room_desk_crop', 1100, 'position:relative')}</div></div>
    ${phone('room_phone', 300, 'right:250px;top:470px;transform:rotate(-4deg)')}
  `, { n: 'bookworm.shamz.dev' }),

  '02-hook': base(`
    ${bw(1730, 90, 80)}
    <div style="position:absolute;inset:0;display:flex;flex-direction:column;justify-content:center;padding:0 160px">
      <div data-l="1" class="eye" style="margin-bottom:40px">11:04 pm</div>
      <div data-l="1" style="font:600 200px/0.92 Inter;letter-spacing:-.06em">It’s 11 pm.</div>
      <div data-l="2" class="lede" style="font-size:44px;margin-top:46px;color:#B9AEAB">You just finished a book that changed something in you.</div>
      <div data-l="3" style="font:400 112px/1.1 Serif;font-style:italic;color:#F2B3C2;margin-top:26px">Where does it go?</div>
    </div>`, { n: '01 / The moment' }),

  '03-problem': base(`
    ${bw(1720, 110, 96)}
    <div style="position:absolute;left:110px;top:120px;width:1500px">
      <div class="eye">The problem</div>
      <h1 style="margin-top:28px;font-size:104px">Reading is personal.<br><i>Reading apps aren’t.</i></h1>
    </div>
    <div style="position:absolute;left:110px;right:110px;top:540px;display:grid;grid-template-columns:repeat(3,1fr);gap:28px">
      ${[['01', 'Cold', 'Trackers feel like spreadsheets.'], ['02', 'Noisy', 'Feeds drift into ads and drama.'], ['03', 'Scattered', 'Books, PDFs, quotes and friends live in five different places.']].map(([n, h, t], i) => `<div data-l="${i + 1}" class="glass" style="padding:44px 44px 48px;height:300px"><div class="tag">${n}</div><div style="font:600 54px Inter;letter-spacing:-.035em;margin:26px 0 14px">${h}</div><div class="lede" style="font-size:26px">${t}</div></div>`).join('')}
    </div>
    <div data-l="4" class="lede" style="position:absolute;left:110px;bottom:120px;font-size:26px">And readers don’t trust them — <span style="color:#F5EFEA">locked accounts, silent support, charges after cancelling.</span></div>
  `, { n: '02 / Problem' }),

  '04-solution': base(`
    <div style="position:absolute;left:110px;top:110px;width:1700px;display:flex;justify-content:space-between;align-items:flex-end">
      <div><div class="eye">The solution</div><h1 style="margin-top:26px">A room that grows<br><i>with every book.</i></h1></div>
      <div class="lede" style="width:520px;font-size:26px;margin-bottom:10px">Your shelf, a real reader, your friends and an AI reading companion — in one place that feels like yours.</div>
    </div>
    ${win('room_desk_crop', 1240, 'left:200px;top:470px')}
    ${phone('room_phone', 290, 'right:230px;top:420px')}
    ${bw(1615, 360, 100)}
  `, { n: '03 / Solution' }),

  '05-shelves': base(`
    ${bw(110, 860, 90)}
    <div style="position:absolute;left:110px;top:150px;width:560px">
      <div class="eye">Make it yours</div>
      <h1 style="margin-top:26px;font-size:86px">Your shelf,<br><i>your way.</i></h1>
      <div class="lede" style="margin-top:30px;font-size:25px">A living tree you decorate, a library bookcase, a window nook — and a Christmas tree shelf that only comes out in December.</div>
      <div style="display:flex;flex-direction:column;gap:12px;margin-top:34px;align-items:flex-start">
        <span class="chip" style="font-size:19px;padding:11px 20px">🌰 Earn acorns by reading</span>
        <span class="chip" style="font-size:19px;padding:11px 20px">🎁 Gift decorations to friends</span>
        <span class="chip" style="font-size:19px;padding:11px 20px">📝 Leave notes in a friend’s room</span>
      </div>
    </div>
    ${shelfTile('shelf_tree_desk', 'Living tree', 'Decorate with acorns', 740, 110, 520, 420, 1)}
    ${shelfTile('shelf_wall_desk', 'Library bookcase', '', 1284, 110, 526, 420, 2)}
    ${shelfTile('shelf_window_desk', 'Window nook', 'View changes with the season', 740, 554, 520, 420, 3)}
    ${shelfTile('shelf_christmas_desk', 'Christmas tree shelf', 'December only', 1284, 554, 526, 420, 4)}
  `, { n: '04 / Your shelf' }),

  '06-bento': base(`
    ${bw(1720, 70, 90)}
    <div style="position:absolute;left:96px;top:84px"><div class="eye">What’s inside</div><h2 style="margin-top:20px">Everything a reader needs. <i>Nothing they don’t.</i></h2></div>
    <div style="position:absolute;left:96px;right:96px;top:300px;bottom:110px;display:grid;grid-template-columns:1.5fr 1fr 1fr;grid-template-rows:1fr 1fr;gap:22px">
      <div class="glass" style="grid-row:span 2;overflow:hidden;position:relative;padding:40px"><div class="tag">Reader</div><div style="font:600 40px/1.1 Inter;letter-spacing:-.03em;margin-top:14px">Your PDFs and EPUBs,<br><i>as a real book.</i></div><div style="position:absolute;left:40px;right:-60px;bottom:-30px;height:420px;border-radius:16px;overflow:hidden;box-shadow:0 0 0 1px rgba(255,255,255,.1),0 40px 80px -20px #000"><img src="${SC}reader_medieval_desk.jpg" style="width:100%;margin-top:-40px"></div></div>
      ${[['Barnaby', 'An AI that’s read<br><i>everything.</i>', 'barnaby_phone', '0'], ['Clubs', 'Book clubs &<br><i>buddy reads.</i>', 'club_phone', '-60px'], ['Reading rooms', 'Read together,<br><i>live.</i>', 'rooms_phone', '-70px'], ['Year in books', 'A story to<br><i>share.</i>', 'year_phone', '-110px']].map(([t, h, img, off]) => `<div class="glass" style="overflow:hidden;position:relative;padding:34px"><div class="tag">${t}</div><div style="font:600 32px/1.1 Inter;letter-spacing:-.03em;margin-top:12px;position:relative;z-index:2">${h}</div><div style="position:absolute;right:-30px;top:110px;width:260px;border-radius:26px;overflow:hidden;box-shadow:0 0 0 6px #1a1517,0 0 0 7px rgba(255,255,255,.12),0 30px 60px -10px #000;transform:rotate(-6deg)"><img src="${SC + img}.jpg" style="width:100%;display:block;margin-top:${off}"></div></div>`).join('')}
    </div>`, { n: '05 / Product' }),

  '07-places': base(`
    ${bw(860, 110, 84)}
    <div style="position:absolute;left:110px;top:110px"><div class="eye">The reader</div><h1 style="margin-top:26px">Read anywhere.<br><i>Even on a starship.</i></h1></div>
    <div class="lede" style="position:absolute;right:110px;top:190px;width:560px;font-size:26px">Six reading places — a medieval scriptorium, an old library, a starship, a seaside cottage, a tea house and a desert caravan.</div>
    <div style="position:absolute;left:-60px;right:-60px;top:520px;display:flex;gap:30px;justify-content:center;perspective:2400px">
      ${[['reader_medieval_desk', 'Scriptorium', -8], ['reader_library_desk', 'Old library', -3], ['reader_space_desk', 'Starship', 3], ['reader_seaside_desk', 'Seaside', 8]].map(([s, l, r], i) => `<div data-l="${i + 1}" style="transform:rotateY(${-r * 1.6}deg) translateY(${Math.abs(r) * 4}px)"><div class="win" style="--w:470px;position:relative"><div class="bar"><i></i><i></i><i></i></div><img src="${SC + s}.jpg"></div><div class="tag" style="margin-top:26px;text-align:center;color:#b3a7a9">${l}</div></div>`).join('')}
    </div>`, { n: '06 / Reader' }),

  '08-highlights': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Highlight · keep · share</div><h1 style="margin-top:26px">The lines that<br><i>stay with you.</i></h1></div>
    <div style="position:absolute;left:1130px;top:120px;display:flex;flex-direction:column;gap:14px;align-items:flex-start">
      ${['<b style="color:#F2B3C2">1</b>&nbsp; Highlight a line as you read', '<b style="color:#F2B3C2">2</b>&nbsp; Keep it as a quote', '<b style="color:#F2B3C2">3</b>&nbsp; Share it on your quote wall'].map((t, i) => `<span data-l="${i + 1}" class="chip" style="margin-left:${i * 40}px">${t}</span>`).join('')}
    </div>
    ${win('reader_hl_desk', 1150, 'left:110px;top:400px')}
    ${phone('quotes_phone', 320, 'left:1360px;top:390px;transform:rotate(5deg)')}
    ${bw(1600, 330, 84)}
  `, { n: '07 / Quotes' }),

  '09-barnaby': base(`
    <div class="glow" style="width:700px;height:700px;left:250px;top:250px;background:#C2416A;opacity:.35"></div>
    ${phone('barnaby_phone', 400, 'left:300px;top:150px;transform:rotate(-5deg)')}
    ${bw(590, 105, 200)}
    <div style="position:absolute;left:960px;top:250px;width:860px">
      <div class="eye">Meet Barnaby</div>
      <h1 style="margin-top:26px;font-size:80px">The bookworm who<br>has <i>read everything.</i></h1>
      <div class="lede" style="margin-top:34px;font-size:28px;width:760px">An AI reading friend that lives inside your book. It recommends, explains, and catches you up — without spoilers.</div>
      <div style="display:flex;flex-direction:column;gap:16px;margin-top:46px;align-items:flex-start">
        <span data-l="1" class="chip">What should I read next?</span>
        <span data-l="2" class="chip" style="background:#F2B3C2;color:#2a0d16;border-color:transparent;margin-left:80px">Catch me up — no spoilers, please</span>
        <span data-l="3" class="chip">Explain this passage</span>
      </div>
    </div>`, { n: '08 / Barnaby' }),

  '10-loop': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Retention</div><h1 style="margin-top:26px">A habit loop<br><i>people love.</i></h1></div>
    <svg style="position:absolute;left:150px;top:470px" width="560" height="500" viewBox="0 0 560 500">
      <defs><marker id="a" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#E9849C"/></marker></defs>
      <ellipse cx="280" cy="250" rx="200" ry="175" fill="none" stroke="rgba(233,132,156,.35)" stroke-width="2" stroke-dasharray="4 10"/>
      ${[[280, 75, 'Read'], [480, 250, 'Earn acorns'], [280, 425, 'Decorate'], [80, 250, 'Come back']].map(([x, y, t], i) => `<g><circle cx="${x}" cy="${y}" r="${i === 0 ? 62 : 56}" fill="${i === 0 ? '#F2B3C2' : '#1c1517'}" stroke="rgba(255,255,255,.14)"/><text x="${x}" y="${y + 8}" text-anchor="middle" font-family="Inter" font-weight="600" font-size="${t.length > 6 ? 19 : 22}" fill="${i === 0 ? '#2a0d16' : '#F5EFEA'}">${t}</text></g>`).join('')}
      <path d="M345 92 Q440 130 462 186" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/><path d="M462 314 Q440 380 345 410" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/><path d="M215 410 Q120 380 98 314" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/><path d="M98 186 Q120 120 215 92" fill="none" stroke="#E9849C" stroke-width="2.5" marker-end="url(#a)"/>
    </svg>
    ${bw(373, 663, 114)}
    ${phone('chall_phone', 330, 'left:900px;top:250px;transform:rotate(-6deg)')}
    ${phone('year_phone', 360, 'left:1300px;top:180px;transform:rotate(4deg)')}
    <div class="lede" style="position:absolute;left:880px;bottom:110px;width:900px;font-size:24px">Monthly challenges, streaks with freezes, a room to decorate — and a <span style="color:#F5EFEA">“Year in books”</span> story readers share every December.</div>
  `, { n: '09 / Habits' }),

  '11-together': base(`
    ${bw(110, 860, 84)}
    <div style="position:absolute;left:110px;top:110px;width:720px"><div class="eye">Community</div><h1 style="margin-top:26px">Better with friends.<br><i>Calm by design.</i></h1>
      <div class="lede" style="margin-top:34px;font-size:27px">A feed about books, book clubs, buddy reads, live reading rooms and a wall of favourite lines.</div>
      <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:44px">${['“About books only” filter', 'Muted words', 'Unsend anything', 'Fair moderation with appeals'].map(t => `<span class="chip" style="font-size:20px;padding:12px 22px">${t}</span>`).join('')}</div></div>
    ${phone('feed_phone', 330, 'left:960px;top:240px;transform:rotate(-8deg)')}
    ${phone('club_phone', 350, 'left:1230px;top:150px;z-index:2')}
    ${phone('buddy_phone', 330, 'left:1520px;top:240px;transform:rotate(8deg)')}
  `, { n: '10 / Together' }),

  '12-insights': base(`
    ${bw(1730, 70, 84)}
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Pro · reading insights</div><h1 style="margin-top:26px">Your reading,<br><i>understood.</i></h1></div>
    <div class="lede" style="position:absolute;left:110px;top:470px;width:430px;font-size:25px">Pages per month, your habits, the authors you return to, how you rate — and this year next to the last.</div>
    ${win('insights_desk', 1180, 'left:800px;top:290px')}
    ${phone('insights_phone', 280, 'left:560px;top:470px;transform:rotate(-5deg);z-index:3')}
  `, { n: '11 / Insights' }),

  '13-trust': base(`
    ${bw(1730, 880, 90)}
    <div style="position:absolute;left:70px;top:20px;font:600 980px/1 Inter;letter-spacing:-.08em;color:#140C0E">0</div>
    <div style="position:absolute;left:120px;top:925px;font-size:22px" class="eye">ads. ever. on any plan.</div>
    <div style="position:absolute;left:1120px;top:140px;width:700px">
      <div class="eye">Built on trust</div><h2 style="margin-top:22px;font-size:64px">Promises,<br><i>not policies.</i></h2>
      <div style="margin-top:40px;display:flex;flex-direction:column;gap:2px">
      ${['Every suspension comes with a reason and an appeal', 'Download everything, any time', 'Cancel in one click, inside the app', 'A real person answers every message', 'Unsend anything you sent'].map(t => `<div style="display:flex;gap:20px;align-items:center;padding:20px 0;border-top:1px solid rgba(0,0,0,.1);font:500 26px Inter;letter-spacing:-.015em"><span style="width:30px;height:30px;border-radius:50%;background:#140C0E;color:#F3EDE6;display:grid;place-items:center;font-size:16px;flex:none">✓</span>${t}</div>`).join('')}</div></div>
  `, { light: true, n: '12 / Trust' }),

  '14-languages': base(`
    ${bw(1735, 70, 80)}
    <div style="position:absolute;left:110px;top:100px;right:260px;display:flex;justify-content:space-between;align-items:flex-end"><div><div class="eye">Local first</div><h1 style="margin-top:26px">Speaks your <i>language.</i></h1></div><div class="lede" style="width:500px;font-size:25px">Every page, button and email in Azerbaijani, Turkish, Russian and English.</div></div>
    <div style="position:absolute;left:0;right:0;top:360px;display:flex;justify-content:center;gap:70px">
    ${[['lang_az', 'Xoş gəldiniz'], ['lang_tr', 'Hoş geldin'], ['lang_ru', 'Добро пожаловать'], ['lang_en', 'Welcome']].map(([s, g], i) => `<div data-l="${i + 1}" style="position:relative;width:300px;height:600px"><div style="font:600 ${g.length > 12 ? 30 : 38}px Inter;letter-spacing:-.03em;text-align:center;margin-bottom:30px;white-space:nowrap">${g}</div>${phone(s, 300, `left:0;top:76px;transform:translateY(${[30, 0, 30, 0][i]}px)`)}</div>`).join('')}
    </div>`, { n: '13 / Languages' }),

  '15-pricing': base(`
    ${bw(560, 92, 70)}
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Business model</div><h1 style="margin-top:26px">Free is complete.<br><i>Pro is more.</i></h1></div>
    <div style="position:absolute;left:110px;bottom:120px;width:640px" class="lede"><span style="color:#F5EFEA">No ads on any plan.</span> 7-day free trial, cancel in one click.</div>
    <div style="position:absolute;right:110px;top:150px;display:flex;gap:26px">
      <div data-l="1" class="glass" style="width:440px;padding:48px"><div class="tag">Free</div><div style="font:600 96px Inter;letter-spacing:-.05em;margin:22px 0 6px">$0</div><div class="mut" style="font-size:22px">forever</div>
        <div style="margin-top:40px;display:flex;flex-direction:column;gap:18px;font:400 23px Inter;color:#D9CFCC">${['Shelves, rooms & tracking', 'The full reader', 'Clubs, buddy reads, messages', 'Import & export everything', 'Barnaby — 40 questions a day'].map(t => `<div>— ${t}</div>`).join('')}</div></div>
      <div data-l="2" class="glass" style="width:480px;padding:48px;background:linear-gradient(180deg,rgba(242,179,194,.16),rgba(242,179,194,.04));border-color:rgba(242,179,194,.35);position:relative;box-shadow:0 40px 120px -30px rgba(194,65,106,.55)"><div class="tag" style="color:#F2B3C2">Pro</div><div style="font:600 96px Inter;letter-spacing:-.05em;margin:22px 0 6px">$2.99<span style="font-size:30px;color:#9C918E;letter-spacing:0"> /mo</span></div><div style="font-size:22px;color:#F2B3C2">or $19.99 a year — most choose this</div>
        <div style="margin-top:40px;display:flex;flex-direction:column;gap:18px;font:400 23px Inter;color:#EDE4E1">${['Everything in Free', 'Full reading insights', 'Barnaby — 150 questions a day', '10 GB for your own books', 'Extra streak freezes'].map(t => `<div>— ${t}</div>`).join('')}</div></div>
    </div>`, { n: '14 / Business' }),

  '16-numbers': base(`
    ${bw(1735, 330, 80)}
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Bookworm today</div><h1 style="margin-top:26px">Small app. <i>Big shelf.</i></h1></div>
    <div class="lede" style="position:absolute;right:110px;top:200px;width:560px;font-size:26px">Live at bookworm.shamz.dev. Installs on any phone from the browser and works offline.</div>
    <div style="position:absolute;left:110px;right:110px;bottom:150px;display:grid;grid-template-columns:repeat(4,1fr);gap:0">
      ${[['4', 'languages'], ['6', 'reading places'], ['4', 'shelf styles'], ['0', 'ads, ever']].map(([n, l], i) => `<div data-l="${i + 1}" style="padding:0 40px;border-left:1px solid rgba(255,255,255,${i ? .12 : 0});${i ? '' : 'padding-left:0'}"><div style="font:600 260px/0.9 Inter;letter-spacing:-.07em;${i === 3 ? 'color:#F2B3C2' : ''}">${n}</div><div class="tag" style="margin-top:26px;font-size:17px;color:#b3a7a9">${l}</div></div>`).join('')}
    </div>`, { n: '15 / Today' }),

  '17-next': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">What’s next</div><h1 style="margin-top:26px">The next <i>chapters.</i></h1></div>
    <div style="position:absolute;left:141px;right:250px;top:470px;height:2px;background:linear-gradient(90deg,#F2B3C2,rgba(242,179,194,.15))"></div>
    ${[['Now', 'Live & installable', 'On the web, on any phone, offline, in four languages.'], ['Next', 'Play Store app', 'The same Bookworm, one tap from the Play Store.'], ['Then', 'Local bookshops', '“Find a copy” is already on every book page. Next: your neighbourhood bookshop, as a partner.'], ['Later', 'Schools & libraries', 'Reading challenges for classrooms and libraries, and clearly labeled publisher spotlights.']].map(([t, h, d], i) => `<div data-l="${i + 1}" style="position:absolute;left:${140 + i * 470 - 14}px;top:456px;width:350px">${i ? `<div style="width:30px;height:30px;border-radius:50%;background:#0B0809;border:2px solid #F2B3C2;box-shadow:0 0 30px rgba(242,179,194,.5)"></div>` : '<div style="width:30px;height:30px"></div>'}<div class="tag" style="color:#F2B3C2;margin-top:44px">${t}</div><div style="font:600 38px/1.1 Inter;letter-spacing:-.03em;margin-top:12px">${h}</div><div class="lede" style="font-size:22px;margin-top:12px;width:330px">${d}</div></div>`).join('')}
    <div data-l="3" style="position:absolute;left:560px;top:830px;width:1250px"><div class="tag" style="margin-bottom:14px;color:#b3a7a9">Already live on every book page</div><div style="border-radius:16px;overflow:hidden;box-shadow:0 0 0 1px rgba(255,255,255,.14),0 30px 70px -20px #000"><img src="${SC}findcopy_row.jpg" style="display:block;width:100%"></div></div>
    ${bw(96, 427, 90)}
  `, { n: '16 / Next' }),

  '18-close': base(`
    <div class="glow" style="width:1200px;height:900px;left:360px;top:200px;background:#7A1F3A;opacity:.45"></div>
    ${bw(870, 200, 180)}
    <div style="position:absolute;left:0;right:0;top:450px;text-align:center">
      <div style="font:600 118px/1 Inter;letter-spacing:-.055em">Let’s give every reader</div>
      <div style="font:400 150px/1.05 Serif;font-style:italic;color:#F2B3C2;margin-top:8px">a room of their own.</div>
      <div class="tag" style="margin-top:70px;font-size:20px;color:#b3a7a9">bookworm.shamz.dev</div>
    </div>`, {}),
};

const LOUT = __dirname + '/layers2/';
fs.mkdirSync(LOUT, { recursive: true });
(async () => {
  const b = await chromium.launch();
  const pg = await b.newPage({ viewport: { width: 1920, height: 1080 }, deviceScaleFactor: 2 });
  const mf = __dirname + '/layers2.json';
  const meta = fs.existsSync(mf) ? JSON.parse(fs.readFileSync(mf)) : {};
  for (const k of Object.keys(meta)) if (!SLIDES[k]) delete meta[k];
  for (const [name, html] of Object.entries(SLIDES)) {
    if (process.argv[2] && !name.startsWith(process.argv[2])) continue;
    const f = TMP + 'V' + name + '.html';
    fs.writeFileSync(f, '<html><head><meta charset="utf-8">' + CSS + '<style id="mode"></style></head><body>' + html + '</body></html>');
    await pg.goto('file://' + f); await pg.evaluate(() => document.fonts.ready); await pg.waitForTimeout(300);
    const groups = await pg.evaluate(() => {
      const l = [...new Set([...document.querySelectorAll('[data-l]')].map(e => e.dataset.l))].sort((a, b) => a - b).map(v => ({ kind: 'l', v }));
      const s = [...new Set([...document.querySelectorAll('[data-s]')].map(e => e.dataset.s))].map(v => ({ kind: 's', v }));
      return [...s, ...l];
    });
    await pg.evaluate(() => document.getElementById('mode').textContent = '[data-l],[data-s]{visibility:hidden!important}[data-l] *,[data-s] *{visibility:hidden!important}');
    await pg.screenshot({ path: LOUT + name + '-base.jpg', type: 'jpeg', quality: 92, clip: { x: 0, y: 0, width: 1920, height: 1080 } });
    meta[name] = [];
    for (const g of groups) {
      const sel = `[data-${g.kind}="${g.v}"]`;
      const box = await pg.evaluate((sel) => {
        document.getElementById('mode').textContent = `.s{background:transparent!important}.glow,.grain,.foot{display:none!important}.s *{visibility:hidden}${sel},${sel} *{visibility:visible}`;
        let x0 = 1e9, y0 = 1e9, x1 = -1e9, y1 = -1e9;
        for (const root of document.querySelectorAll(sel)) for (const e of [root, ...root.querySelectorAll('*')]) { const r = e.getBoundingClientRect(); if (!r.width || !r.height) continue; x0 = Math.min(x0, r.left); y0 = Math.min(y0, r.top); x1 = Math.max(x1, r.right); y1 = Math.max(y1, r.bottom); }
        return { x0, y0, x1, y1 };
      }, sel);
      const P = 110, x = Math.max(0, Math.floor(box.x0 - P)), y = Math.max(0, Math.floor(box.y0 - P)), w = Math.min(1920, Math.ceil(box.x1 + P)) - x, h = Math.min(1080, Math.ceil(box.y1 + P)) - y;
      const file = `${name}-${g.kind}${g.v}.png`;
      await pg.screenshot({ path: LOUT + file, omitBackground: true, clip: { x, y, width: w, height: h } });
      meta[name].push({ kind: g.kind, id: g.v, file, x, y, w, h });
    }
  }
  fs.writeFileSync(mf, JSON.stringify(meta, null, 1));
  await b.close();
})();

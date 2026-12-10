
// ---------- v3 "the book": data-l = reveal on click (in order), data-s = static named layer (Morph target) ----------
const BL = 'file://' + __dirname + '/barnaby-logo.png';
const QR = 'file://' + __dirname + '/qr.png';
const APPB = '/home/user/bookworm/public/build/assets/';
const fx = (c) => c.replace(/url\(\/build\//g, 'url(file:///home/user/bookworm/public/build/');
const pick = (re) => fs.readFileSync(APPB + fs.readdirSync(APPB).find(f => re.test(f)), 'utf8');
const QCSS = '<style>' + fx((pick(/^app-.*\.css$/).match(/@font-face\{[^}]*\}/g) || []).join('')) + fx(pick(/^posts-.*\.css$/)) + '</style>';
const qlen = (t) => t.length <= 80 ? 's' : t.length <= 180 ? 'm' : 'l';
const qc = (t, d, f, title, meta, style, l = '', a = '') => `<div ${l ? `data-l="${l}"` : ''} ${a ? `data-a="${a}"` : ''} style="position:absolute;${style}"><figure class="qcard qcard--${d} qcard--f-${f} qcard--len-${qlen(t)}" style="border-radius:22px;box-shadow:0 40px 70px -28px rgba(60,10,25,.6),0 0 0 1px rgba(255,255,255,.08)"><div class="qcard__inner"><span class="qcard__mark" aria-hidden="true">“</span><blockquote class="qcard__text">${t}</blockquote><figcaption class="qcard__credit"><span class="qcard__title">${title}</span><span class="qcard__meta">${meta}</span></figcaption></div><span class="qcard__brand">Bookworm</span></figure></div>`;
const WORM = (w) => `<svg viewBox="0 0 250 125" width="${w}" style="display:block;overflow:visible"><g stroke="#3A1520" stroke-width="5" stroke-linejoin="round">${[[34, 98, 19], [66, 90, 22], [100, 84, 24], [136, 84, 24], [168, 76, 24]].map(([x, y, r]) => `<circle cx="${x}" cy="${y}" r="${r}" fill="#E08B6D"/>`).join('')}<ellipse cx="200" cy="52" rx="34" ry="32" fill="#E8977A"/></g><g fill="none" stroke="#3A1520" stroke-width="3.5" stroke-linecap="round"><path d="M60 106 q6 6 12 0M96 101 q6 6 12 0M132 101 q6 6 12 0"/><path d="M190 66 q12 10 26 0"/></g><circle cx="190" cy="42" r="11" fill="#fff" stroke="#3A1520" stroke-width="4"/><circle cx="215" cy="40" r="11" fill="#fff" stroke="#3A1520" stroke-width="4"/><circle cx="193" cy="44" r="4.5" fill="#3A1520"/><circle cx="218" cy="42" r="4.5" fill="#3A1520"/><circle cx="178" cy="60" r="5" fill="#F2A5A0" opacity=".8"/><circle cx="228" cy="58" r="5" fill="#F2A5A0" opacity=".8"/></svg>`;
const TREE_BOX = 'position:absolute;left:150px;top:520px;width:560px;height:480px';
const tsvg = (inner) => `<svg viewBox="0 0 560 480" width="560" height="480" style="display:block;overflow:visible">${inner}</svg>`;
const BR = (d, w) => `<path d="${d}" fill="none" stroke="#7A2E3A" stroke-width="${w}" stroke-linecap="round"/>`;
const LEAF = (x, y, s) => [[0, 0, 46, '#E9849C'], [-34, 14, 32, '#F2B3C2'], [32, 12, 34, '#D45C7E'], [4, -30, 32, '#F6C6D2'], [-14, 22, 22, '#C2416A']].map(([dx, dy, r, c]) => `<circle cx="${x + dx * s}" cy="${y + dy * s}" r="${r * s}" fill="${c}"/>`).join('');
const BOOK = (x, y, c, rot) => `<g transform="rotate(${rot} ${x} ${y})"><rect x="${x - 9}" y="${y - 34}" width="18" height="34" rx="3" fill="${c}" stroke="#3A1520" stroke-width="3"/><rect x="${x - 9}" y="${y - 26}" width="18" height="4" fill="#3A1520" opacity=".35"/></g>`;
const TREE = [
  ['trunk', `<ellipse cx="275" cy="472" rx="120" ry="10" fill="rgba(110,40,55,.12)"/>` + BR('M272 472 C 270 410 262 350 270 300 C 276 250 270 210 276 160', 28)],
  ['br1', BR('M268 340 C 230 312 190 300 132 282', 15)],
  ['br2', BR('M273 262 C 312 236 352 224 412 200', 13)],
  ['br3', BR('M276 190 C 262 150 252 122 238 84', 11)],
  ['leaf1', LEAF(124, 262, 1)], ['leaf2', LEAF(420, 182, 1.05)], ['leaf3', LEAF(236, 74, 1.1)], ['leaf4', LEAF(340, 118, .8)], ['leaf5', LEAF(170, 168, .75)],
  ['book1', BOOK(190, 296, '#9B1C3A', -6) + BOOK(210, 298, '#F6E7D8', 4)], ['book2', BOOK(345, 232, '#D98A6E', 8)],
];
const glassChip = (t) => `<span style="display:inline-flex;align-items:center;gap:10px;padding:13px 22px;border-radius:99px;font:500 21px Inter;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.25);color:#fff;backdrop-filter:blur(8px)">${t}</span>`;
const bw = (x, y, w) => `<img data-s="barnaby" src="${BL}" style="position:absolute;left:${x}px;top:${y}px;width:${w}px;height:${w}px;border-radius:50%;box-shadow:0 22px 46px -14px rgba(90,20,40,.55),0 0 0 4px rgba(255,255,255,.85);z-index:5">`;
const shelfTile = (img, label, sub, x, y, w, h, l) => `<div data-l="${l}" style="position:absolute;left:${x}px;top:${y}px;width:${w}px;height:${h}px;border-radius:22px;overflow:hidden;box-shadow:0 0 0 6px #fff,0 40px 70px -30px rgba(90,20,40,.55)"><img src="${SC + img}.jpg" style="width:100%;height:100%;object-fit:cover;object-position:center 40%;display:block"><div style="position:absolute;inset:auto 0 0 0;height:45%;background:linear-gradient(to top,rgba(30,10,15,.8),transparent)"></div><div style="position:absolute;left:24px;bottom:20px;color:#fff"><div style="font:400 36px Serif;letter-spacing:-.01em">${label}</div>${sub ? `<div class="tag" style="color:#FFD0DB;margin-top:4px;font-size:13px">${sub}</div>` : ''}</div></div>`;
const opener = (num, title) => `<div style="position:absolute;left:110px;top:96px;display:flex;align-items:center;gap:22px"><span class="eye">Chapter ${num}</span><span style="font:400 30px Serif;color:var(--acc)">❦</span><span class="eye" style="opacity:.7">${title}</span></div>`;

const SLIDES = {
  '01-cover': base(`
    <div style="position:absolute;left:110px;top:96px;display:flex;align-items:center;gap:18px"><span class="eye" style="color:#FFD0DB">A pitch in six chapters</span></div>
    ${bw(110, 250, 130)}
    <div style="position:absolute;left:110px;top:420px;width:900px">
      <div style="font:400 200px/.86 Serif;letter-spacing:-.035em;color:#fff">Bookworm</div>
      <div style="font:400 60px/1.15 Serif;font-style:italic;color:#FFD0DB;margin-top:30px">Your reading life,<br>beautifully shelved.</div>
      <div style="display:flex;gap:12px;margin-top:56px;flex-wrap:wrap">${glassChip('● Live at bookworm.shamz.dev')}${glassChip('4 languages')}${glassChip('No irrelevant ads')}</div>
    </div>
    <div style="position:absolute;left:1230px;top:130px;width:600px;height:450px;border-radius:28px;overflow:hidden;transform:rotate(3deg);box-shadow:0 0 0 8px rgba(255,255,255,.95),0 60px 100px -30px rgba(40,5,15,.7)"><img src="${SC}shelf_window_desk.jpg" style="width:100%;height:100%;object-fit:cover;display:block"></div>
    ${phone('room_phone', 290, 'left:1120px;top:430px;transform:rotate(-7deg);z-index:2')}
    ${qc('I am no bird; and no net ensnares me.', 'paper', 'classic', 'Jane Eyre', 'Charlotte Brontë', 'left:1510px;top:590px;width:300px;transform:rotate(6deg);z-index:3')}
    <div style="position:absolute;left:1390px;top:500px;z-index:4;display:inline-flex;align-items:center;gap:12px;padding:12px 20px 12px 12px;border-radius:99px;background:#fff;color:#2A1419;font:500 20px Inter;box-shadow:0 20px 40px -16px rgba(40,5,15,.6)"><img src="${BL}" style="width:40px;height:40px;border-radius:50%">Catch me up — no spoilers?</div>
    <div data-a="worm" style="position:absolute;left:770px;top:960px">${WORM(150)}</div>
  `, { bg: 'cover' }),

  '02-contents': base(`
    ${TREE.map(([k, svg]) => `<div data-a="${k}" style="${TREE_BOX}">${tsvg(svg)}</div>`).join('')}
    ${bw(470, 905, 96)}
    <div style="position:absolute;left:110px;top:150px"><div class="eye">Before we begin</div><div style="font:400 190px/.9 Serif;letter-spacing:-.03em;margin-top:30px">Contents</div>
      <div class="lede" style="margin-top:40px;width:560px">A short book about a reading app — and the readers it was made for. <i style="font-size:32px">Ten minutes to read.</i></div></div>
    <div style="position:absolute;left:900px;right:130px;top:190px">
      ${[['One', 'The last great book', 3], ['Two', 'A room of your own', 5], ['Three', 'Meet Barnaby', 10], ['Four', 'Better together', 12], ['Five', 'Built on trust', 13], ['Six', 'The next chapters', 19]].map(([n, t, p], i) => `<div data-l="${i + 1}" style="display:flex;align-items:baseline;gap:22px;padding:22px 0;border-bottom:1px solid var(--line)"><span class="eye" style="width:110px;flex:none">${n}</span><span style="font:400 50px Serif;letter-spacing:-.01em;white-space:nowrap">${t}</span><span style="flex:1;border-bottom:3px dotted rgba(42,20,25,.22);transform:translateY(-10px)"></span><span style="font:400 44px Serif;font-style:italic;color:var(--acc)">${p}</span></div>`).join('')}
    </div>
  `, { pg: '2' }),

  '03-hook': base(`
    ${opener('one', 'The last great book')}
    ${bw(1690, 80, 110)}
    <div style="position:absolute;left:110px;right:110px;top:230px">
      <div data-l="1" style="font:400 150px/.98 Serif;letter-spacing:-.03em">Think of the last book<br>that <i>changed you.</i></div>
      <div data-l="2" style="font:400 64px/1.2 Serif;margin-top:70px;color:var(--ink)">Where’s the line that stopped you?</div>
      <div data-l="3" style="font:400 64px/1.2 Serif;margin-top:14px;color:var(--ink)">Who did you tell about it?</div>
      <div data-l="4" style="font:400 64px/1.2 Serif;font-style:italic;color:var(--acc);margin-top:14px">Most reading apps can’t help you answer.</div>
    </div>
  `, { bg: 'blush', pg: '3' }),

  '04-problem': base(`
    ${bw(1700, 110, 100)}
    <div style="position:absolute;left:110px;top:130px;width:1500px">
      <div class="eye">The problem</div>
      <h1 style="margin-top:28px;font-size:120px">Reading is personal.<br><i>Reading apps aren’t.</i></h1>
    </div>
    <div style="position:absolute;left:110px;right:110px;top:560px;display:grid;grid-template-columns:repeat(3,1fr);gap:30px">
      ${[['i.', 'Cold', 'Trackers feel like spreadsheets.'], ['ii.', 'Noisy', 'Feeds drift into random ads and drama.'], ['iii.', 'Scattered', 'Books, PDFs, quotes and friends live in five different places.']].map(([n, h, t], i) => `<div data-l="${i + 1}" class="card" style="padding:40px 44px 44px;height:290px"><div style="font:400 40px Serif;font-style:italic;color:var(--acc)">${n}</div><div style="font:400 64px Serif;letter-spacing:-.01em;margin:10px 0 12px">${h}</div><div class="lede" style="font-size:25px">${t}</div></div>`).join('')}
    </div>
    <div data-l="4" class="lede" style="position:absolute;left:110px;bottom:100px;font-size:26px">And readers don’t trust them — <span style="color:var(--ink);font-weight:500">locked accounts, silent support, charges after cancelling.</span></div>
  `, { run: 'Chapter one · The last great book', pg: '4' }),

  '05-solution': base(`
    ${opener('two', 'A room of your own')}
    <div style="position:absolute;left:110px;top:170px;width:1700px;display:flex;justify-content:space-between;align-items:flex-end">
      <h1 style="font-size:118px">A room that grows<br><i>with every book.</i></h1>
      <div class="lede" style="width:520px;font-size:26px;margin-bottom:14px">Your shelf, a real reader, your friends and an AI reading companion — in one place that feels like yours.</div>
    </div>
    ${win('room_desk_crop', 1240, 'left:200px;top:500px')}
    ${phone('room_phone', 290, 'right:230px;top:450px;transform:rotate(4deg)')}
    ${bw(1600, 390, 100)}
  `, { bg: 'blush' }),

  '06-shelves': base(`
    ${bw(110, 850, 96)}
    <div style="position:absolute;left:110px;top:140px;width:570px">
      <div class="eye">Make it yours</div>
      <h1 style="margin-top:26px;font-size:100px">Your shelf,<br><i>your way.</i></h1>
      <div class="lede" style="margin-top:30px;font-size:25px">A living tree you decorate, a library bookcase, a window nook — and a Christmas tree shelf that only comes out in December.</div>
      <div style="display:flex;flex-direction:column;gap:12px;margin-top:34px;align-items:flex-start">
        <span class="chip" style="font-size:19px;padding:11px 20px">🌰 Earn acorns by reading</span>
        <span class="chip" style="font-size:19px;padding:11px 20px">🎁 Gift decorations to friends</span>
        <span class="chip" style="font-size:19px;padding:11px 20px">📝 Leave notes in a friend’s room</span>
      </div>
    </div>
    ${shelfTile('shelf_tree_desk', 'Living tree', 'Decorate with acorns', 750, 120, 515, 400, 1)}
    ${shelfTile('shelf_wall_desk', 'Library bookcase', '', 1295, 120, 515, 400, 2)}
    ${shelfTile('shelf_window_desk', 'Window nook', 'View changes with the season', 750, 552, 515, 400, 3)}
    ${shelfTile('shelf_christmas_desk', 'Christmas tree shelf', 'December only', 1295, 552, 515, 400, 4)}
  `, { run: 'Chapter two · A room of your own', pg: '6' }),

  '07-bento': base(`
    ${bw(1720, 96, 90)}
    <div style="position:absolute;left:110px;top:110px"><div class="eye">What’s inside</div><h2 style="margin-top:20px">Everything a reader needs. <i>Nothing they don’t.</i></h2></div>
    <div style="position:absolute;left:110px;right:110px;top:320px;bottom:110px;display:grid;grid-template-columns:1.5fr 1fr 1fr;grid-template-rows:1fr 1fr;gap:24px">
      <div class="card" style="grid-row:span 2;overflow:hidden;position:relative;padding:40px;background:#F8D9E1"><div class="tag" style="color:#9B1C3A">Reader</div><div style="font:400 48px/1.05 Serif;margin-top:14px">Your PDFs and EPUBs,<br><i>as a real book.</i></div><div style="position:absolute;left:40px;right:-60px;bottom:-30px;height:400px;border-radius:16px;overflow:hidden;box-shadow:0 0 0 6px #fff,0 40px 80px -30px rgba(90,20,40,.6)"><img src="${SC}reader_medieval_desk.jpg" style="width:100%;margin-top:-40px"></div></div>
      ${[['Barnaby', 'An AI that’s read<br><i>everything.</i>', 'barnaby_phone', '0'], ['Clubs', 'Book clubs &<br><i>buddy reads.</i>', 'club_phone', '-60px'], ['Reading rooms', 'Read together,<br><i>live.</i>', 'rooms_phone', '-70px'], ['Year in books', 'A story to<br><i>share.</i>', 'year_phone', '-110px']].map(([t, h, img, off]) => `<div class="card" style="overflow:hidden;position:relative;padding:32px"><div class="tag">${t}</div><div style="font:400 40px/1.02 Serif;margin-top:10px;position:relative;z-index:2">${h}</div><div style="position:absolute;right:-30px;top:120px;width:250px;border-radius:26px;overflow:hidden;box-shadow:0 0 0 6px #2a2224,0 30px 50px -16px rgba(90,20,40,.55);transform:rotate(-6deg)"><img src="${SC + img}.jpg" style="width:100%;display:block;margin-top:${off}"></div></div>`).join('')}
    </div>
  `, { run: 'Chapter two · A room of your own', pg: '7' }),

  '08-highlights': base(`
    <div style="position:absolute;left:110px;top:120px"><div class="eye">Highlight · keep · share</div><h1 style="margin-top:26px">The lines that</h1><div style="position:relative;display:inline-block;margin-top:2px"><div data-a="hlbar" style="position:absolute;left:-8px;right:-14px;top:52%;height:36%;background:#FBE08A;border-radius:6px"></div><div data-a="hltext" class="h1" style="position:relative;font:400 112px/.98 Serif"><i>stay with you.</i></div></div></div>
    <div style="position:absolute;left:1130px;top:130px;display:flex;flex-direction:column;gap:14px;align-items:flex-start">
      ${['<span class="mark">1</span>&nbsp; Highlight a line as you read', '<span class="mark">2</span>&nbsp; Keep it as a quote', '<span class="mark">3</span>&nbsp; Share it on your quote wall'].map((t, i) => `<span data-l="${i + 1}" class="chip" style="margin-left:${i * 40}px">${t}</span>`).join('')}
    </div>
    ${win('reader_hl_desk', 1150, 'left:110px;top:420px')}
    ${phone('quotes_phone', 320, 'left:1370px;top:400px;transform:rotate(5deg)')}
    ${bw(1610, 340, 90)}
  `, { run: 'Chapter two · A room of your own' }),

  '09-quotes': base(`
    <div style="position:absolute;left:110px;top:120px;width:760px"><div class="eye">Quote cards · the post flow</div><h1 style="margin-top:26px;font-size:96px;white-space:nowrap">Every line,<br><i>beautifully shared.</i></h1></div>
    <div style="position:absolute;left:110px;top:490px;width:700px;display:flex;flex-direction:column;gap:18px">
      ${[['1', 'Pick a highlight', 'or type any line you loved.'], ['2', 'Design its card', '8 designs, 5 typefaces, an optional caption.'], ['3', 'Share it', 'to the feed, in a message, or as a public link.']].map(([n, h, d]) => `<div data-l="${n}" class="card" style="display:flex;align-items:center;gap:26px;padding:24px 30px"><span style="flex:none;width:58px;height:58px;border-radius:50%;background:#9B1C3A;color:#fff;display:grid;place-items:center;font:400 32px Serif">${n}</span><div><div style="font:400 38px Serif">${h}</div><div class="lede" style="font-size:22px;margin-top:2px">${d}</div></div></div>`).join('')}
    </div>
    ${qc('There is no charm equal to tenderness of heart.', 'wine', 'serif', 'Emma', 'Jane Austen', 'left:850px;top:200px;width:280px;transform:rotate(-8deg)')}
    ${qc('It was the best of times, it was the worst of times.', 'midnight', 'classic', 'A Tale of Two Cities', 'Charles Dickens', 'left:1150px;top:280px;width:280px;transform:rotate(5deg);z-index:2')}
    ${qc('I’m not afraid of storms, for I’m learning how to sail my ship.', 'sunset', 'hand', 'Little Women', 'Louisa May Alcott', 'left:960px;top:600px;width:280px;transform:rotate(-3deg);z-index:3')}
    <div style="position:absolute;left:1470px;top:250px;width:340px;border-radius:22px;overflow:hidden;box-shadow:0 0 0 6px #fff,0 40px 70px -30px rgba(90,20,40,.55)"><img src="${SC}composer_panel.jpg" style="width:100%;display:block"></div>
    ${bw(1730, 150, 86)}
  `, { run: 'Chapter two · A room of your own', pg: '9' }),

  '10-barnaby': base(`
    ${opener('three', 'Meet Barnaby')}
    <div style="position:absolute;width:760px;height:760px;left:180px;top:200px;border-radius:50%;background:radial-gradient(circle,#fff 0,rgba(255,255,255,.0) 70%)"></div>
    ${phone('barnaby_phone', 400, 'left:310px;top:190px;transform:rotate(-5deg)')}
    ${bw(600, 140, 210)}
    <div style="position:absolute;left:960px;top:250px;width:860px">
      <h1 style="font-size:104px">The bookworm who<br>has <i>read everything.</i></h1>
      <div class="lede" style="margin-top:34px;font-size:28px;width:760px">An AI reading friend that lives inside your book. It recommends, explains, and catches you up — without spoilers.</div>
      <div style="display:flex;flex-direction:column;gap:16px;margin-top:46px;align-items:flex-start">
        <span data-l="1" class="chip">What should I read next?</span>
        <span data-l="2" class="chip" style="background:#9B1C3A;color:#fff;border-color:transparent;margin-left:80px">Catch me up — no spoilers, please</span>
        <span data-l="3" class="chip">Explain this passage</span>
      </div>
    </div>
  `, { bg: 'blush', pg: '10' }),

  '11-loop': base(`
    <div style="position:absolute;left:110px;top:120px"><div class="eye">Retention</div><h1 style="margin-top:26px">A habit loop<br><i>people love.</i></h1></div>
    <svg style="position:absolute;left:150px;top:470px" width="560" height="500" viewBox="0 0 560 500">
      <defs><marker id="a" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#C2416A"/></marker></defs>
      <ellipse cx="280" cy="250" rx="200" ry="175" fill="none" stroke="rgba(160,33,63,.3)" stroke-width="2" stroke-dasharray="4 10"/>
      ${[[280, 75, 'Read'], [480, 250, 'Earn acorns'], [280, 425, 'Decorate'], [80, 250, 'Come back']].map(([x, y, t], i) => `<g><circle cx="${x}" cy="${y}" r="${i === 0 ? 62 : 56}" fill="${i === 0 ? '#9B1C3A' : '#fff'}" stroke="rgba(160,33,63,.25)" stroke-width="2"/><text x="${x}" y="${y + 8}" text-anchor="middle" font-family="Inter" font-weight="600" font-size="${t.length > 6 ? 19 : 22}" fill="${i === 0 ? '#fff' : '#2A1419'}">${t}</text></g>`).join('')}
      
    </svg>
    <div data-a="arrow1" style="position:absolute;left:150px;top:470px;width:560px;height:500px"><svg width="560" height="500" viewBox="0 0 560 500"><defs><marker id="m0" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#C2416A"/></marker></defs><path d="M345 92 Q440 130 462 186" fill="none" stroke="#C2416A" stroke-width="3.5" marker-end="url(#m0)"/></svg></div><div data-a="arrow2" style="position:absolute;left:150px;top:470px;width:560px;height:500px"><svg width="560" height="500" viewBox="0 0 560 500"><defs><marker id="m1" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#C2416A"/></marker></defs><path d="M462 314 Q440 380 345 410" fill="none" stroke="#C2416A" stroke-width="3.5" marker-end="url(#m1)"/></svg></div><div data-a="arrow3" style="position:absolute;left:150px;top:470px;width:560px;height:500px"><svg width="560" height="500" viewBox="0 0 560 500"><defs><marker id="m2" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#C2416A"/></marker></defs><path d="M215 410 Q120 380 98 314" fill="none" stroke="#C2416A" stroke-width="3.5" marker-end="url(#m2)"/></svg></div><div data-a="arrow4" style="position:absolute;left:150px;top:470px;width:560px;height:500px"><svg width="560" height="500" viewBox="0 0 560 500"><defs><marker id="m3" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M0 0L10 5L0 10z" fill="#C2416A"/></marker></defs><path d="M98 186 Q120 120 215 92" fill="none" stroke="#C2416A" stroke-width="3.5" marker-end="url(#m3)"/></svg></div>
    ${bw(373, 663, 114)}
    ${phone('chall_phone', 330, 'left:900px;top:240px;transform:rotate(-6deg)')}
    ${phone('year_phone', 360, 'left:1300px;top:170px;transform:rotate(4deg)')}
    <div class="lede" style="position:absolute;left:880px;bottom:100px;width:900px;font-size:24px">Monthly challenges, streaks with freezes, a room to decorate — and a <span style="color:var(--ink);font-weight:500">“Year in books”</span> story readers share every December.</div>
  `, { run: 'Chapter three · Meet Barnaby', pg: '11' }),

  '12-together': base(`
    ${opener('four', 'Better together')}
    ${bw(110, 850, 96)}
    <div style="position:absolute;left:110px;top:190px;width:800px"><h1 style="font-size:100px">Better with friends.<br><i>Calm by design.</i></h1>
      <div class="lede" style="margin-top:34px;font-size:27px;width:700px">A feed about books, book clubs, buddy reads, live reading rooms and a wall of favourite lines.</div>
      <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:40px;width:720px">${['“About books only” filter', 'Muted words', 'Unsend anything', 'Fair moderation with appeals'].map(t => `<span class="chip" style="font-size:20px;padding:12px 22px">${t}</span>`).join('')}</div></div>
    ${phone('feed_phone', 330, 'left:960px;top:250px;transform:rotate(-8deg)')}
    ${phone('club_phone', 350, 'left:1230px;top:160px;z-index:2')}
    ${phone('buddy_phone', 330, 'left:1520px;top:250px;transform:rotate(8deg)')}
  `, { bg: 'blush', pg: '12' }),

  '13-trust': base(`
    <div style="position:absolute;left:40px;top:-120px;font:400 1180px/1 Serif;letter-spacing:-.04em;color:#FFF6F4">0</div>
    <div style="position:absolute;left:140px;top:950px;font-size:22px" class="eye">irrelevant ads. on any plan.</div>
    <div style="position:absolute;left:1110px;top:130px;width:720px">
      <div class="eye">Chapter five ❦ Built on trust</div><h2 style="margin-top:22px;font-size:84px">Promises,<br><i>not policies.</i></h2>
      <div style="margin-top:40px;display:flex;flex-direction:column">
      ${['Every suspension comes with a reason and an appeal', 'Download everything, any time', 'Cancel in one click, inside the app', 'A real person answers every message', 'Unsend anything you sent'].map(t => `<div style="display:flex;gap:20px;align-items:center;padding:20px 0;border-top:1px solid var(--line);font:500 26px Inter;letter-spacing:-.015em"><span style="width:32px;height:32px;border-radius:50%;background:#FFF6F4;color:#C8324F;display:grid;place-items:center;font-size:17px;flex:none">✓</span>${t}</div>`).join('')}</div></div>
    ${bw(1730, 900, 90)}
  `, { bg: 'red' }),

  '14-import': base(`
    ${bw(1720, 110, 86)}
    <div style="position:absolute;left:110px;top:120px;width:760px"><div class="eye">Switching is easy</div><h1 style="margin-top:26px;font-size:96px;white-space:nowrap">Bring your library.<br><i>Take it anywhere.</i></h1>
      <div class="lede" style="margin-top:34px;font-size:26px">Move your shelves from another reading app or any spreadsheet — statuses, ratings, reviews and finish dates included.</div></div>
    <div style="position:absolute;left:920px;top:300px;width:890px;border-radius:26px;overflow:hidden;box-shadow:0 0 0 6px #fff,0 50px 90px -34px rgba(90,20,40,.55)"><img src="${SC}import_drop.jpg" style="width:100%;display:block"></div>
    <div style="position:absolute;left:110px;right:110px;top:860px;display:grid;grid-template-columns:repeat(3,1fr);gap:28px">
      ${[['⬆', 'Import in a minute', 'One file from your old app.'], ['👀', 'Preview first', 'Nothing changes until you confirm.'], ['⬇', 'Leave any time', 'Download everything you made.']].map(([ic, h, d], i) => `<div data-l="${i + 1}" style="display:flex;align-items:center;gap:20px"><span style="flex:none;width:64px;height:64px;border-radius:20px;background:#F8D9E1;display:grid;place-items:center;font-size:28px">${ic}</span><div><div style="font:400 36px Serif">${h}</div><div class="lede" style="font-size:21px">${d}</div></div></div>`).join('')}
    </div>
  `, { run: 'Chapter five · Built on trust', pg: '14' }),

  '15-languages': base(`
    ${bw(1730, 96, 86)}
    <div style="position:absolute;left:110px;top:120px;right:260px;display:flex;justify-content:space-between;align-items:flex-end"><div><div class="eye">Local first</div><h1 style="margin-top:26px">Speaks your <i>language.</i></h1></div><div class="lede" style="width:480px;font-size:25px">Every page, button and email in Azerbaijani, Turkish, Russian and English.</div></div>
    <div style="position:absolute;left:0;right:0;top:370px;display:flex;justify-content:center;gap:70px">
    ${[['lang_az', 'Xoş gəldiniz'], ['lang_tr', 'Hoş geldin'], ['lang_ru', 'Добро пожаловать'], ['lang_en', 'Welcome']].map(([s, g], i) => `<div data-l="${i + 1}" style="position:relative;width:300px;height:600px"><div style="font:500 ${g.length > 12 ? 30 : 38}px Inter;letter-spacing:-.03em;text-align:center;margin-bottom:30px;white-space:nowrap;color:#9B1C3A">${g}</div>${phone(s, 300, `left:0;top:76px;transform:translateY(${[30, 0, 30, 0][i]}px)`)}</div>`).join('')}
    </div>
  `, { run: 'Chapter five · Built on trust', pg: '15' }),

  '16-insights': base(`
    ${bw(1720, 96, 86)}
    <div style="position:absolute;left:110px;top:120px"><div class="eye">Pro · reading insights</div><h1 style="margin-top:26px">Your reading,<br><i>understood.</i></h1></div>
    <div class="lede" style="position:absolute;left:110px;top:480px;width:430px;font-size:25px">Pages per month, your habits, the authors you return to, how you rate — and this year next to the last.</div>
    ${win('insights_desk', 1180, 'left:800px;top:300px')}
    ${phone('insights_phone', 280, 'left:560px;top:480px;transform:rotate(-5deg);z-index:3')}
  `, { run: 'Chapter five · Built on trust' }),

  '17-pricing': base(`
    ${bw(110, 820, 90)}
    <div style="position:absolute;left:110px;top:120px"><div class="eye">Business model</div><h1 style="margin-top:26px">Free is complete.<br><i>Pro is more.</i></h1></div>
    <div style="position:absolute;left:240px;top:850px;width:520px" class="lede"><span style="color:var(--ink);font-weight:500">No irrelevant ads on any plan.</span> 7-day free trial, cancel in one click.</div>
    <div style="position:absolute;right:110px;top:150px;display:flex;gap:28px;align-items:flex-start">
      <div data-l="1" class="card" style="width:440px;padding:48px"><div class="tag">Free</div><div style="font:400 120px/1 Serif;margin:18px 0 6px">$0</div><div style="font-size:22px;color:#8a7b7e">forever</div>
        <div style="margin-top:40px;display:flex;flex-direction:column;gap:18px;font:400 23px Inter;color:#4a3a3e">${['Shelves, rooms & tracking', 'The full reader', 'Clubs, buddy reads, messages', 'Import & export everything', 'Barnaby — 40 questions a day'].map(t => `<div>— ${t}</div>`).join('')}</div></div>
      <div data-l="2" class="card" style="width:480px;padding:48px;background:radial-gradient(500px 400px at 80% 0,#9B2D4D,transparent 70%),#6E1A33;color:#FFF3F5;border:none;box-shadow:0 50px 100px -40px rgba(110,26,51,.8);transform:translateY(-20px)"><div class="tag" style="color:#FFC2D0">Pro</div><div style="font:400 120px/1 Serif;margin:18px 0 6px">$2.99<span style="font:400 30px Inter;color:#F0C9D2"> /mo</span></div><div style="font-size:22px;color:#FFC2D0">or $19.99 a year — most choose this</div>
        <div style="margin-top:40px;display:flex;flex-direction:column;gap:18px;font:400 23px Inter;color:#FBE9ED">${['Everything in Free', 'Full reading insights', 'Barnaby — 150 questions a day', '10 GB for your own books', 'Extra streak freezes'].map(t => `<div>— ${t}</div>`).join('')}</div></div>
    </div>
  `, { run: 'Chapter five · Built on trust', pg: '17' }),

  '18-numbers': base(`
    ${bw(1720, 330, 90)}
    <div style="position:absolute;left:110px;top:120px"><div class="eye">Bookworm today</div><h1 style="margin-top:26px">Small app. <i>Big shelf.</i></h1></div>
    <div class="lede" style="position:absolute;right:110px;top:180px;width:540px;font-size:26px">Live at bookworm.shamz.dev. Installs on any phone from the browser and works offline.</div>
    <div style="position:absolute;left:110px;right:110px;bottom:140px;display:grid;grid-template-columns:repeat(4,1fr)">
      ${[['4', 'languages'], ['8', 'quote-card designs'], ['4', 'shelf styles'], ['0', 'irrelevant ads']].map(([n, l], i) => `<div data-l="${i + 1}" style="padding:0 40px;border-left:1px solid ${i ? 'var(--line)' : 'transparent'};${i ? '' : 'padding-left:0'}"><div style="font:400 330px/.85 Serif;letter-spacing:-.03em;${i === 3 ? 'color:#C8324F' : ''}">${n}</div><div class="tag" style="margin-top:26px;font-size:17px">${l}</div></div>`).join('')}
    </div>
  `, { run: 'Chapter five · Built on trust', pg: '18' }),

  '19-next': base(`
    ${opener('six', 'The next chapters')}
    <div style="position:absolute;left:110px;top:170px"><h1>The story <i>continues.</i></h1></div>
    <div style="position:absolute;left:141px;right:250px;top:470px;height:2px;background:linear-gradient(90deg,#9B1C3A,rgba(155,28,58,.15))"></div>
    ${[['Now', 'Live & installable', 'On the web, on any phone, offline, in four languages.'], ['Next', 'Play Store app', 'The same Bookworm, one tap from the Play Store.'], ['Then', 'Local bookshops', '“Find a copy” is already on every book page. Next: your neighbourhood bookshop, as a partner.'], ['Later', 'Schools & libraries', 'Reading challenges for classrooms and libraries, and clearly labeled publisher spotlights.']].map(([t, h, d], i) => `<div data-l="${i + 1}" style="position:absolute;left:${140 + i * 470 - 14}px;top:456px;width:350px">${i ? `<div style="width:30px;height:30px;border-radius:50%;background:#fff;border:3px solid #9B1C3A;box-shadow:0 0 0 8px rgba(255,255,255,.5)"></div>` : '<div style="width:30px;height:30px"></div>'}<div class="eye" style="margin-top:44px">${t}</div><div style="font:400 42px/1.05 Serif;margin-top:10px;white-space:nowrap">${h}</div><div class="lede" style="font-size:22px;margin-top:12px;width:330px">${d}</div></div>`).join('')}
    <div data-l="3" style="position:absolute;left:110px;right:110px;top:820px">
      <div class="eye" style="margin-bottom:18px">Find a copy — on every book page today</div>
      <div style="display:flex;flex-wrap:wrap;gap:12px">${['📖 Open Library', '🏛 A library near you', '📦 Amazon', '🎧 Audible', '🔎 Google Books'].map(t => `<span class="chip" style="font-size:21px;padding:12px 22px">${t}</span>`).join('')}<span class="chip" style="font-size:21px;padding:12px 22px;background:transparent;border:2px dashed #9B1C3A;color:#9B1C3A;box-shadow:none">＋ Your neighbourhood bookshop</span></div>
    </div>
    <div data-a="worm" style="position:absolute;left:205px;top:402px">${WORM(140)}</div>
    ${bw(96, 427, 90)}
  `, { bg: 'blush', pg: '19' }),

  '20-close': base(`
    ${bw(110, 110, 120)}
    <div style="position:absolute;left:110px;top:290px;width:1080px">
      <div class="eye" style="color:#FFD0DB">Thank you</div>
      <div style="font:400 100px/1 Serif;letter-spacing:-.025em;color:#fff;margin-top:30px;white-space:nowrap">Let’s give every reader</div>
      <div style="font:400 112px/1.05 Serif;font-style:italic;color:#FFD0DB;margin-top:6px;white-space:nowrap">a room of their own.</div>
      <div style="display:flex;align-items:center;gap:30px;margin-top:70px">
        <div style="background:#fff;border-radius:24px;padding:18px;box-shadow:0 30px 60px -24px rgba(40,5,15,.7)"><img src="${QR}" style="width:150px;height:150px;display:block"></div>
        <div><div style="font:400 44px Serif;color:#fff">bookworm.shamz.dev</div><div style="font:400 24px Inter;color:#FFD0DB;margin-top:8px">Scan to open it — it installs on any phone.</div></div>
      </div>
    </div>
    ${qc('It was the best of times, it was the worst of times.', 'midnight', 'classic', 'A Tale of Two Cities', 'Charles Dickens', 'left:1210px;top:110px;width:300px;transform:rotate(-6deg)', '', 'card1')}
    ${qc('There is no charm equal to tenderness of heart.', 'blush', 'serif', 'Emma', 'Jane Austen', 'left:1530px;top:180px;width:300px;transform:rotate(5deg)', '', 'card2')}
    ${qc('I’m not afraid of storms, for I’m learning how to sail my ship.', 'sunset', 'hand', 'Little Women', 'Louisa May Alcott', 'left:1260px;top:540px;width:300px;transform:rotate(4deg)', '', 'card3')}
    ${qc('I am no bird; and no net ensnares me.', 'paper', 'classic', 'Jane Eyre', 'Charlotte Brontë', 'left:1580px;top:600px;width:300px;transform:rotate(-5deg)', '', 'card4')}
  `, { bg: 'cover' }),
};

// ---------- interactive demos: every state is its own (hidden) slide; data-go = clickable button that jumps to a state ----------
const NS = "'Nunito Sans',Inter,sans-serif";
const phoneUI = (inner, w, style) => `<div class="phone" style="--w:${w}px;${style}"><div style="width:100%;height:100%;border-radius:calc(var(--w)*.118);overflow:hidden;background:#FBF6EF;position:relative;font-family:${NS};color:#2a1a1d">${inner}</div></div>`;
const tap = (style = 'right:-16px;bottom:-20px') => `<span data-a="pulse" style="position:absolute;${style};width:50px;height:50px;border-radius:50%;background:rgba(233,132,156,.3);border:3px solid #D45C7E;display:grid;place-items:center;font-size:22px;z-index:6">👆</span>`;
const tryTag = (style) => `<div style="position:absolute;${style};display:inline-flex;align-items:center;gap:10px;padding:10px 18px;border-radius:99px;background:#2A1419;color:#FFF3F5;font:500 15px Mono;letter-spacing:.14em;text-transform:uppercase"><span style="width:10px;height:10px;border-radius:50%;background:#7CC98A;box-shadow:0 0 0 4px rgba(124,201,138,.3)"></span>Interactive · click to try</div>`;
const card = (t, d, f, title, meta, w) => `<div style="width:${w}px;margin:0 auto"><figure class="qcard qcard--${d} qcard--f-${f} qcard--len-${qlen(t)}" style="border-radius:16px;box-shadow:0 18px 34px -18px rgba(60,10,25,.55)"><div class="qcard__inner"><span class="qcard__mark" aria-hidden="true">“</span><blockquote class="qcard__text">${t}</blockquote><figcaption class="qcard__credit"><span class="qcard__title">${title}</span><span class="qcard__meta">${meta}</span></figcaption></div><span class="qcard__brand">Bookworm</span></figure></div>`;
const PHW = 500;

// ---- Demo 1: switch your shelf ----
const SHELVES = [['06-shelves', 'shelf_tree_desk', '🌳', 'Living tree', 'Decorate it with acorns'], ['06-shelves~2wall', 'shelf_wall_desk', '📚', 'Library bookcase', 'Rows of real spines'], ['06-shelves~3window', 'shelf_window_desk', '🪟', 'Window nook', 'The view changes with the season'], ['06-shelves~4xmas', 'shelf_christmas_desk', '🎄', 'Christmas tree shelf', 'Only in December']];
const shelfState = (i) => base(`
    ${tryTag('left:110px;top:96px')}
    <div style="position:absolute;left:110px;top:170px;width:560px">
      <h1 style="font-size:100px">Your shelf,<br><i>your way.</i></h1>
      <div class="lede" style="margin-top:26px;font-size:24px">Earn acorns by reading, decorate your shelf, gift decorations and leave notes in a friend’s room.</div>
      <div class="eye" style="margin-top:36px">Pick a shelf</div>
      <div style="display:flex;flex-direction:column;gap:12px;margin-top:16px">
        ${SHELVES.map(([go, , ic, label, sub], j) => `<div data-go="${go}" style="position:relative;display:flex;align-items:center;gap:18px;padding:14px 22px;border-radius:20px;${j === i ? 'background:#9B1C3A;color:#fff;box-shadow:0 18px 30px -16px rgba(155,28,58,.7)' : 'background:#fff;border:1px solid rgba(42,20,25,.1);box-shadow:0 10px 24px -16px rgba(122,31,58,.4)'}"><span style="font-size:30px">${ic}</span><div><div style="font:400 30px Serif">${label}</div><div style="font:400 17px Inter;opacity:.75">${sub}</div></div>${i === 0 && j === 1 ? tap('right:18px;top:16px') : ''}</div>`).join('')}
      </div>
    </div>
    <div class="win" style="--w:1060px;left:750px;top:150px"><div class="bar">${DOTS}<span>bookworm.shamz.dev/library</span></div><div style="height:780px;overflow:hidden;background:#1a1416"><img src="${SC + SHELVES[i][1]}.jpg" style="width:100%;height:100%;object-fit:cover;object-position:center 35%"></div></div>
    ${bw(1755, 95, 96)}
  `, { run: 'Chapter two · A room of your own', pg: '6' });

// ---- Demo 2: a line becomes a card ----
const AUSTEN = 'It is a truth universally acknowledged, that a single man in possession of a good fortune, must be in want of a wife.';
const DESIGNS = [['wine', 'linear-gradient(150deg,#4a1220,#6d1a2b,#8b2a3d)'], ['midnight', 'linear-gradient(150deg,#2b3a6b,#141b38,#0b0f22)'], ['sunset', 'linear-gradient(150deg,#ffcf9f,#f58f7c,#c2547a,#6c3b85)'], ['sage', 'linear-gradient(150deg,#e7eedf,#cfdcc6)'], ['blush', 'linear-gradient(150deg,#fdeef0,#f6d5db)'], ['ocean', 'linear-gradient(150deg,#1f6f78,#164e63,#0f2e45)']];
const FONT_OF = { wine: 'serif', midnight: 'classic', sunset: 'hand', sage: 'serif', blush: 'classic', ocean: 'sans' };
const readerScreen = (step) => `
  <div style="background:#6d1a2b;color:#FFF8EF;padding:66px 24px 16px;display:flex;align-items:center;gap:14px"><span style="font-size:26px">‹</span><div><div style="font:600 20px Lora">Pride and Prejudice</div><div style="font:400 14px ${NS};opacity:.75">Jane Austen · Chapter 1</div></div><span style="margin-left:auto;font:700 16px ${NS}">Aa</span></div>
  <div style="padding:28px 30px;font:400 21px/1.62 Lora;color:#2a1a1d">
    <div style="font:700 13px ${NS};letter-spacing:.2em;color:#a0566a;text-transform:uppercase;margin-bottom:16px">Chapter 1</div>
    <div style="position:relative;margin-bottom:16px">
      <span ${step === 1 ? 'data-go="08-quote~2"' : ''} style="${step === 1 ? 'background:rgba(242,179,194,.3);box-shadow:0 0 0 3px rgba(212,92,126,.55);border-radius:4px' : 'background:#FBE08A;border-radius:3px;box-shadow:0 0 0 2px #FBE08A'}">${AUSTEN}</span>
      ${step === 1 ? tap('right:-6px;bottom:-26px') : ''}
      ${step === 2 ? `<div style="position:absolute;left:-6px;top:calc(100% + 10px);display:flex;gap:6px;background:#2a1a1d;border-radius:16px;padding:7px;box-shadow:0 16px 30px -10px rgba(0,0,0,.5);z-index:3;font:700 16px ${NS}"><span style="color:#FBE08A;padding:9px 12px">🖍 Saved</span><span data-go="08-quote~3-wine" style="position:relative;background:#F2B3C2;color:#2a1a1d;border-radius:11px;padding:9px 14px">❝ Make a card${tap('right:-22px;bottom:-30px')}</span><span style="color:#fff;padding:9px 12px;opacity:.8">Copy</span></div>` : ''}
    </div>
    <p style="margin:0 0 16px">However little known the feelings or views of such a man may be on his first entering a neighbourhood, this truth is so well fixed in the minds of the surrounding families, that he is considered as the rightful property of some one or other of their daughters.</p>
    <p style="margin:0">“My dear Mr. Bennet,” said his lady to him one day, “have you heard that Netherfield Park is let at last?”</p>
  </div>
  <div style="position:absolute;left:0;right:0;bottom:0;padding:14px 26px 30px;display:flex;justify-content:space-between;font:700 13px ${NS};color:#8a6a55;background:#F3EADF"><span>p. 1</span><span>Chapter 1 of 61</span></div>`;
const composerScreen = (d) => `
  <div style="padding:64px 20px 14px;display:flex;align-items:center;border-bottom:1px solid #eadfd5"><span style="font-size:28px">‹</span><span style="flex:1;text-align:center;font:800 18px ${NS}">Design & share</span><span data-go="08-quote~4-${d}" style="position:relative;background:#6d1a2b;color:#FFF8EF;border-radius:99px;padding:9px 18px;font:800 16px ${NS}">Share${d !== 'wine' ? tap('right:-6px;top:48px') : ''}</span></div>
  <div style="padding:20px 0 0">${card(AUSTEN, d, FONT_OF[d], 'Pride and Prejudice', 'Jane Austen · p. 1', 360)}</div>
  <div style="padding:18px 26px 0">
    <div style="font:800 12px ${NS};letter-spacing:.18em;color:#8a6a55">DESIGN</div>
    <div style="display:flex;gap:12px;margin-top:10px;position:relative">${DESIGNS.map(([k, g]) => `<span data-go="08-quote~3-${k}" style="width:56px;height:56px;border-radius:14px;background:${g};${k === d ? 'box-shadow:0 0 0 3px #FBF6EF,0 0 0 6px #6d1a2b' : 'box-shadow:inset 0 0 0 1px rgba(0,0,0,.1)'}"></span>`).join('')}${d === 'wine' ? tap('left:84px;bottom:-30px') : ''}</div>
    <div style="font:800 12px ${NS};letter-spacing:.18em;color:#8a6a55;margin-top:18px">TYPEFACE</div>
    <div style="display:flex;gap:8px;margin-top:10px;font:700 15px ${NS}">${['Serif', 'Classic', 'Handwritten', 'Modern'].map((t, i) => `<span style="padding:8px 14px;border-radius:99px;${i === ['serif', 'classic', 'hand', 'sans'].indexOf(FONT_OF[d]) ? 'background:#6d1a2b;color:#fff' : 'border:1px solid #e2d4c8'}">${t}</span>`).join('')}</div>
  </div>`;
const feedScreen = (d) => `
  <div style="padding:64px 20px 14px;display:flex;align-items:center;gap:12px;background:#6d1a2b;color:#FFF8EF"><img src="${BL}" style="width:34px;height:34px;border-radius:50%"><span style="font:700 20px Lora">Bookworm</span><span style="margin-left:auto;font:700 14px ${NS};opacity:.8">Feed</span></div>
  <div style="margin:14px 18px 0;padding:11px 16px;border-radius:14px;background:#E3F1E6;color:#1f5130;font:800 15px ${NS}">✓ Shared to your feed</div>
  <div style="margin:14px 18px;background:#fff;border-radius:20px;padding:16px;box-shadow:0 10px 26px -18px rgba(60,10,25,.5)">
    <div style="display:flex;align-items:center;gap:12px"><span style="width:44px;height:44px;border-radius:50%;background:#F2B3C2;display:grid;place-items:center;font:800 18px ${NS};color:#6d1a2b">L</span><div><div style="font:800 16px ${NS}">Leyla</div><div style="font:600 13px ${NS};color:#8a6a55">shared a quote · just now</div></div></div>
    <div style="font:600 16px ${NS};margin:12px 0">The first line still makes me smile.</div>
    ${card(AUSTEN, d, FONT_OF[d], 'Pride and Prejudice', 'Jane Austen · p. 1', 330)}
    <div style="display:flex;gap:22px;margin-top:14px;font:700 15px ${NS};color:#6d1a2b"><span>♡ Like</span><span>💬 Comment</span><span>↗ Send to a friend</span></div>
  </div>`;
const quoteState = (step, d, inner) => base(`
    ${tryTag('left:110px;top:96px')}
    <div style="position:absolute;left:110px;top:170px;width:880px">
      <h1 style="font-size:104px">A line you love,<br><i>shared beautifully.</i></h1>
      <div style="display:flex;gap:12px;margin-top:40px">${['Highlight', 'Design', 'Share'].map((t, i) => `<span style="display:inline-flex;align-items:center;gap:10px;padding:10px 20px 10px 10px;border-radius:99px;font:500 22px Inter;${i + 1 === Math.min(step, 3) ? 'background:#9B1C3A;color:#fff' : i + 1 < step ? 'background:#F8D9E1;color:#9B1C3A' : 'background:#fff;color:#A3959A;border:1px solid rgba(42,20,25,.1)'}"><span style="width:34px;height:34px;border-radius:50%;display:grid;place-items:center;font:400 20px Serif;background:${i + 1 <= step ? 'rgba(255,255,255,.25)' : '#F3EEEA'}">${i + 1 < step ? '✓' : i + 1}</span>${t}</span>`).join('')}</div>
      <div style="font:400 50px/1.2 Serif;margin-top:46px;width:820px">${['', 'Tap the sentence that <i>stopped you.</i>', 'It’s saved. Now tap <i>“Make a card”.</i>', 'Pick a design — then tap <i>Share.</i>', 'Shared — friends can like it, comment, or send it on.'][step]}</div>
      ${step === 4 ? `<div data-go="08-quote" style="display:inline-flex;margin-top:34px;padding:14px 26px;border-radius:99px;border:2px solid #9B1C3A;color:#9B1C3A;font:500 22px Inter">↺ Try it again</div>` : ''}
    </div>
    ${phoneUI(inner, PHW, 'left:1150px;top:110px')}
    ${bw(1700, 860, 100)}
  `, { run: 'Chapter two · A room of your own', pg: '8' });

// ---- Demo 3: ask Barnaby ----
const ASK = [
  ['10-barnaby~1next', 'What should I read next?', 'You loved the wit in <b>Pride and Prejudice</b>. Try <b>Emma</b> next — the same sharp humour, and a heroine who’s sure she’s always right. Want something shorter instead?'],
  ['10-barnaby~2catch', 'Catch me up — no spoilers, please', 'You stopped at chapter 12. Jane is ill at Netherfield, Elizabeth walked over to look after her, and Mr Darcy is starting to notice her. Nothing past your page — promise. 🐛'],
  ['10-barnaby~3explain', 'Explain the first line', 'Austen is joking. The “truth” isn’t universal at all — it’s what the neighbours want to believe, because a rich single man is a prize for their daughters.'],
];
const bub = (who, html, attr = '') => `<div ${attr} style="display:flex;${who === 'me' ? 'justify-content:flex-end' : ''};margin-top:14px"><div style="max-width:82%;padding:13px 16px;font:500 17px/1.45 ${NS};${who === 'me' ? 'background:#6d1a2b;color:#FFF8EF;border-radius:20px 20px 6px 20px' : 'background:#fff;border:1px solid #eadfd5;border-radius:20px 20px 20px 6px'}">${html}</div></div>`;
const chatScreen = (i) => `
  <div style="padding:64px 20px 14px;display:flex;align-items:center;gap:12px;background:#6d1a2b;color:#FFF8EF"><img src="${BL}" style="width:40px;height:40px;border-radius:50%"><div><div style="font:700 19px Lora">Barnaby</div><div style="font:600 13px ${NS};opacity:.75">your reading worm</div></div></div>
  <div style="padding:6px 18px">
    <div style="text-align:center;margin-top:12px"><span style="display:inline-block;padding:7px 14px;border-radius:99px;background:#F3EADF;font:700 13px ${NS};color:#8a6a55">📖 Reading: Pride and Prejudice · ch. 12</span></div>
    ${bub('bot', 'Hi Leyla! I’m Barnaby — I’ve eaten my way through a lot of books. Ask me anything about what you’re reading.')}
    ${i >= 0 ? bub('me', ASK[i][1]) + `<div data-a="typing" style="display:flex;margin-top:14px"><div style="padding:13px 18px;background:#fff;border:1px solid #eadfd5;border-radius:20px 20px 20px 6px;font:800 20px ${NS};letter-spacing:.2em;color:#C2416A">•••</div></div>` + bub('bot', ASK[i][2], 'data-a="answer"') : ''}
  </div>
  <div style="position:absolute;left:16px;right:16px;bottom:26px;display:flex;gap:10px;align-items:center"><div style="flex:1;padding:14px 18px;border-radius:99px;background:#fff;border:1px solid #eadfd5;font:600 15px ${NS};color:#a3959a">Ask Barnaby about books…</div><span style="width:46px;height:46px;border-radius:50%;background:#6d1a2b;color:#fff;display:grid;place-items:center;font-size:20px">➤</span></div>`;
const barnabyState = (i) => base(`
    ${i < 0 ? opener('three', 'Meet Barnaby') : tryTag('left:110px;top:96px')}
    ${phoneUI(chatScreen(i), PHW, 'left:230px;top:165px')}
    ${bw(650, 120, 160)}
    <div style="position:absolute;left:900px;top:${i < 0 ? 230 : 200}px;width:920px">
      <h1 style="font-size:96px">The bookworm who<br>has <i>read everything.</i></h1>
      <div class="lede" style="margin-top:28px;font-size:26px;width:820px">An AI reading friend that lives inside your book. It recommends, explains, and catches you up — without spoilers.</div>
      <div class="eye" style="margin-top:40px">${i < 0 ? 'Try asking Barnaby' : 'Ask another question'}</div>
      <div style="display:flex;flex-direction:column;gap:14px;margin-top:16px;align-items:flex-start">
        ${ASK.map(([go, q], j) => `<span data-go="${go}" class="chip" style="position:relative;font-size:24px;padding:16px 28px;${j === i ? 'background:#9B1C3A;color:#fff;border-color:transparent' : ''}">${q}${i < 0 && j === 1 ? tap('right:-30px;top:4px') : ''}</span>`).join('')}
      </div>
      <div class="tag" style="margin-top:30px;color:#8a6670">Sample conversation for the demo</div>
    </div>
  `, { bg: 'blush', pg: '10' });

const DEMOS = {
  ...Object.fromEntries(SHELVES.map(([k], i) => [k, shelfState(i)])),
  '08-quote': quoteState(1, 'wine', readerScreen(1)),
  '08-quote~2': quoteState(2, 'wine', readerScreen(2)),
  ...Object.fromEntries(DESIGNS.map(([d]) => [`08-quote~3-${d}`, quoteState(3, d, composerScreen(d))])),
  ...Object.fromEntries(DESIGNS.map(([d]) => [`08-quote~4-${d}`, quoteState(4, d, feedScreen(d))])),
  '10-barnaby': barnabyState(-1),
  ...Object.fromEntries(ASK.map(([k], i) => [k, barnabyState(i)])),
};
for (const k of ['06-shelves', '08-highlights', '10-barnaby']) delete SLIDES[k];
Object.assign(SLIDES, DEMOS);

const LOUT = __dirname + '/layers6/';
fs.mkdirSync(LOUT, { recursive: true });
(async () => {
  const b = await chromium.launch();
  const pg = await b.newPage({ viewport: { width: 1920, height: 1080 }, deviceScaleFactor: 2 });
  const mf = __dirname + '/layers6.json';
  const hf = __dirname + '/hot6.json';
  const HOT = fs.existsSync(hf) ? JSON.parse(fs.readFileSync(hf)) : {};
  for (const k of Object.keys(HOT)) if (!SLIDES[k]) delete HOT[k];
  const meta = fs.existsSync(mf) ? JSON.parse(fs.readFileSync(mf)) : {};
  for (const k of Object.keys(meta)) if (!SLIDES[k]) delete meta[k];
  for (const [name, html] of Object.entries(SLIDES)) {
    if (process.argv[2] && !name.startsWith(process.argv[2])) continue;
    const f = TMP + 'X' + name + '.html';
    fs.writeFileSync(f, '<html><head><meta charset="utf-8">' + CSS + QCSS + '<style id="mode"></style></head><body>' + html + '</body></html>');
    await pg.goto('file://' + f); await pg.evaluate(() => document.fonts.ready); await pg.waitForTimeout(300);
    await pg.screenshot({ path: LOUT + name + '-full.jpg', type: 'jpeg', quality: 80, clip: { x: 0, y: 0, width: 1920, height: 1080 } });
    const groups = await pg.evaluate(() => {
      const l = [...new Set([...document.querySelectorAll('[data-l]')].map(e => e.dataset.l))].sort((a, b) => a - b).map(v => ({ kind: 'l', v }));
      const s = [...new Set([...document.querySelectorAll('[data-s]')].map(e => e.dataset.s))].map(v => ({ kind: 's', v }));
      const a = [...new Set([...document.querySelectorAll('[data-a]')].map(e => e.dataset.a))].map(v => ({ kind: 'a', v }));
      return [...s, ...l, ...a];
    });
    HOT[name] = await pg.evaluate(() => [...document.querySelectorAll('[data-go]')].map(e => { const r = e.getBoundingClientRect(); return { go: e.dataset.go, x: Math.round(r.left), y: Math.round(r.top), w: Math.round(r.width), h: Math.round(r.height) }; }));
    await pg.evaluate(() => document.getElementById('mode').textContent = '[data-l],[data-s],[data-a]{visibility:hidden!important}[data-l] *,[data-s] *,[data-a] *{visibility:hidden!important}');
    await pg.screenshot({ path: LOUT + name + '-base.jpg', type: 'jpeg', quality: 92, clip: { x: 0, y: 0, width: 1920, height: 1080 } });
    meta[name] = [];
    for (const g of groups) {
      const sel = `[data-${g.kind}="${g.v}"]`;
      const box = await pg.evaluate((sel) => {
        document.getElementById('mode').textContent = `.s{background:transparent!important}.grain,.run,.folio,.gutter{display:none!important}.s *{visibility:hidden}${sel},${sel} *{visibility:visible}`;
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
  fs.writeFileSync(hf, JSON.stringify(HOT, null, 1));
  await b.close();
})();

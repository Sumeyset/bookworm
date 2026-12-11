// LinkedIn carousel (1080x1350) in the Bookworm pitch-deck style
const { chromium } = require('playwright');
const fs = require('fs');
// Photos and fonts live outside the repo: put the chosen photos (and their background-removed *-cut.png versions, made with rembg birefnet-portrait) in ./ph and run npm i @fontsource/{inter-tight,instrument-serif,jetbrains-mono}
const D = __dirname, OUT = D + '/out/';
fs.mkdirSync(OUT, { recursive: true });
const F = 'file://' + D + '/node_modules/@fontsource/';
const P = 'file://' + D + '/ph/';
const SC = 'file:///home/user/bookworm/pitch/visuals/screens/';
const ff = (fam, dir, w, sub, style = 'normal') => `@font-face{font-family:'${fam}';font-weight:${w};font-style:${style};src:url(${F}${dir}/files/${dir}-${sub}-${w}-${style}.woff2)}`;
let FONTS = '';
for (const w of [400, 500, 600]) for (const sub of ['latin', 'latin-ext']) FONTS += ff('Inter', 'inter-tight', w, sub);
for (const sub of ['latin', 'latin-ext']) FONTS += ff('Serif', 'instrument-serif', 400, sub, 'italic') + ff('Serif', 'instrument-serif', 400, sub);
FONTS += ff('Mono', 'jetbrains-mono', 500, 'latin');
const GRAIN = `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 .35  0 0 0 0 .15  0 0 0 0 .2  0 0 0 .07 0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E")`;
const CSS = `<style>${FONTS}
*{box-sizing:border-box;margin:0}
body{font-family:Inter;-webkit-font-smoothing:antialiased}
.s{width:1080px;height:1350px;position:relative;overflow:hidden;color:var(--ink)}
.paper{background:#FFFCF8;--ink:#2A1419;--acc:#A0213F;--lede:#6B5B5E;--eye:#B23A57;--line:rgba(42,20,25,.1)}
.blush{background:radial-gradient(900px 700px at 85% 5%,#FFEFF3,transparent 60%),radial-gradient(800px 700px at 0% 100%,#F2BFCC,transparent 60%),#F8D9E1;--ink:#2A1419;--acc:#9B1C3A;--lede:#6E4B53;--eye:#9B1C3A;--line:rgba(42,20,25,.12)}
.cover{background:radial-gradient(700px 600px at 90% 18%,rgba(240,110,140,.75),transparent 62%),radial-gradient(800px 700px at 0% 100%,rgba(160,40,75,.9),transparent 60%),linear-gradient(135deg,#4E0F21,#7A1F3A 55%,#9B2D4D);--ink:#fff;--acc:#FFD0DB;--lede:#FFE1E7;--eye:#FFD0DB;--line:rgba(255,255,255,.22)}
.red{background:radial-gradient(900px 800px at 15% 25%,#E0506E,transparent 65%),#C8324F;--ink:#FFF6F4;--acc:#FFE1E7;--lede:#FFE1E7;--eye:#FFE1E7;--line:rgba(255,255,255,.3)}
.grain{position:absolute;inset:0;background:${GRAIN};pointer-events:none;z-index:50}
.eye{font:500 19px Mono;letter-spacing:.2em;text-transform:uppercase;color:var(--eye)}
h1{font:400 104px/.96 Serif;letter-spacing:-.02em}
h2{font:400 80px/.98 Serif;letter-spacing:-.02em}
i{font-family:Serif;font-style:italic;font-weight:400;color:var(--acc)}
.lede{font:400 30px/1.4 Inter;letter-spacing:-.01em;color:var(--lede)}
.photo{position:absolute;overflow:hidden;border-radius:28px;box-shadow:0 0 0 10px #fff,0 50px 90px -30px rgba(60,10,25,.55)}
.photo img{width:100%;height:100%;object-fit:cover;display:block}
.phone{position:absolute;width:var(--w);aspect-ratio:1170/1992;padding:calc(var(--w)*.035);border-radius:calc(var(--w)*.15);background:linear-gradient(145deg,#4a4346,#1d191b 40%,#3a3437);box-shadow:0 0 0 1.5px rgba(255,255,255,.18) inset,0 50px 90px -30px rgba(90,20,40,.55)}
.phone>img{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:calc(var(--w)*.118);display:block}
.phone:after{content:'';position:absolute;left:50%;top:calc(var(--w)*.06);width:calc(var(--w)*.28);height:calc(var(--w)*.075);transform:translateX(-50%);background:#050405;border-radius:99px}
.chip{display:inline-flex;align-items:center;gap:10px;padding:14px 24px;border-radius:99px;font:500 23px Inter;letter-spacing:-.01em;background:rgba(255,255,255,.75);border:1px solid rgba(155,28,58,.15);color:#2A1419;box-shadow:0 10px 24px -14px rgba(122,31,58,.35)}
.gchip{display:inline-flex;padding:13px 22px;border-radius:99px;font:500 22px Inter;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.28);color:#fff}
.card{background:#fff;border:1px solid rgba(42,20,25,.07);border-radius:24px;box-shadow:0 30px 60px -34px rgba(122,31,58,.35)}
.top{position:absolute;left:80px;right:80px;top:64px;display:flex;justify-content:space-between;align-items:center}
.brand{display:flex;align-items:center;gap:14px;font:400 34px Serif;color:var(--ink)}
.brand img{width:54px;height:54px;border-radius:50%}
.pg{font:500 17px Mono;letter-spacing:.2em;color:var(--eye);opacity:.8}
.swipe{position:absolute;right:80px;bottom:60px;font:500 18px Mono;letter-spacing:.2em;text-transform:uppercase;color:var(--eye)}
.qc{position:absolute;width:250px;height:310px;border-radius:22px;padding:30px 26px;box-shadow:0 30px 60px -24px rgba(40,5,15,.6)}
.qc p{font:400 29px/1.2 Serif;font-style:italic}
.qc small{position:absolute;left:26px;bottom:26px;font:600 13px Inter;opacity:.8}
.qc:before{content:'\\201C';position:absolute;left:22px;top:-4px;font:400 80px Serif;opacity:.25}
</style>`;
const N = 8;
const top = (n, dark) => `<div class="top"><div class="brand"><img src="${P}bookworm-mark.png">Bookworm</div><div class="pg">${String(n).padStart(2, '0')} / ${String(N).padStart(2, '0')}</div></div>`;
const S = (bg, inner) => `<div id="f" class="s ${bg}">${inner}<div class="grain"></div></div>`;
const phone = (src, w, style) => `<div class="phone" style="--w:${w}px;${style}"><img src="${SC + src}.jpg"></div>`;
const photo = (src, style, pos = 'center', zoom = 1) => `<div class="photo" style="${style}"><img src="${P + src}.jpg" style="object-position:${pos};transform:scale(${zoom});transform-origin:${pos}"></div>`;

const slides = {
  '01-pitch-day': S('cover', `
    ${top(1)}
    <div style="position:absolute;left:-180px;top:420px;width:900px;height:900px;border-radius:50%;background:radial-gradient(circle,rgba(255,170,195,.55),rgba(255,140,170,.15) 55%,transparent 70%)"></div>
    <img src="${P}cover-cut.png" style="position:absolute;left:0;bottom:0;height:1040px;filter:drop-shadow(0 30px 50px rgba(40,5,15,.45));z-index:4">
    <div style="position:absolute;left:560px;right:70px;top:190px">
      <div class="eye">Pitch day</div>
      <h1 style="margin-top:24px;font-size:100px">I pitched<br><i>Bookworm.</i></h1>
      <div class="lede" style="margin-top:24px;font-size:27px">A cosy home for your reading life, in six short chapters.</div>
    </div>
    ${phone('room_phone', 260, 'left:600px;top:700px;transform:rotate(-5deg);z-index:2')}
    <div class="qc" style="left:790px;top:860px;width:220px;height:270px;background:#fff;color:#2A1419;transform:rotate(6deg);z-index:3"><p style="font-size:25px">I am no bird; and no net ensnares me.</p><small>Jane Eyre</small></div>
    <div class="swipe" style="z-index:6">Swipe →</div>`),

  '02-problem': S('paper', `
    ${top(2)}
    <div style="position:absolute;left:80px;right:80px;top:170px">
      <div class="eye">Chapter one · The problem</div>
      <h2 style="margin-top:22px">Reading is personal.<br><i>Reading apps aren’t.</i></h2>
    </div>
    <div class="card" style="position:absolute;left:80px;right:80px;top:450px;height:450px;padding:52px 56px;background:#F8D9E1;border:none">
      <div class="eye">The question I asked the room</div>
      <div style="font:400 50px/1.15 Serif;margin-top:26px">Think of the last book that <i>changed you.</i></div>
      <div style="font:400 34px/1.35 Serif;margin-top:26px;color:var(--lede)">Where’s the line that stopped you?<br>Who did you tell about it?</div>
    </div>
    <div style="position:absolute;left:80px;right:80px;top:960px;display:grid;grid-template-columns:repeat(3,1fr);gap:22px">
      ${[['i.', 'Cold', 'Trackers feel like spreadsheets.'], ['ii.', 'Noisy', 'Feeds drift into ads and drama.'], ['iii.', 'Scattered', 'Books, quotes and friends live in five places.']].map(([n, h, t]) => `<div class="card" style="padding:28px 28px 32px;height:250px"><div style="font:400 30px Serif;font-style:italic;color:var(--acc)">${n}</div><div style="font:400 46px Serif;margin-top:6px">${h}</div><div style="font:400 21px/1.35 Inter;color:var(--lede);margin-top:12px">${t}</div></div>`).join('')}
    </div>`),

  '03-solution': S('blush', `
    ${top(3)}
    <div style="position:absolute;left:80px;right:80px;top:170px">
      <div class="eye">Chapter two · A room of your own</div>
      <h2 style="margin-top:22px">A room that grows<br><i>with every book.</i></h2>
      <div class="lede" style="margin-top:22px;width:880px">Your shelf, a real reader, your friends and an AI reading companion — in one place that feels like yours.</div>
    </div>
    ${phone('reader_phone', 290, 'left:70px;top:690px;transform:rotate(-7deg)')}
    ${phone('barnaby_phone', 290, 'right:70px;top:690px;transform:rotate(7deg)')}
    ${phone('room_phone', 330, 'left:375px;top:610px;z-index:3')}
    <div style="position:absolute;left:0;right:0;bottom:56px;display:flex;justify-content:center;gap:14px;z-index:5">${['📖 Reader', '🐛 Barnaby', '🌰 Acorns', '💬 Clubs'].map(t => `<span class="chip">${t}</span>`).join('')}</div>`),

  '04-barnaby': S('cover', `
    ${top(4)}
    <div style="position:absolute;left:80px;right:80px;top:170px">
      <div class="eye">Chapter three · Meet Barnaby</div>
      <h2 style="margin-top:22px">The bookworm who<br><i>has read everything.</i></h2>
      <div class="lede" style="margin-top:22px;width:880px">An AI reading friend that lives inside your book. It recommends, explains and catches you up — without spoilers.</div>
    </div>
    ${phone('barnaby_phone', 360, 'left:80px;top:640px;transform:rotate(-4deg)')}
    <div style="position:absolute;left:500px;right:70px;top:720px;display:flex;flex-direction:column;gap:18px;align-items:flex-start">
      ${['What should I read next?', 'Catch me up — no spoilers, please', 'Explain this passage'].map((t, i) => `<span class="gchip" style="font-size:24px;padding:18px 26px;margin-left:${i * 24}px;background:${i === 1 ? '#fff' : 'rgba(255,255,255,.12)'};color:${i === 1 ? '#7A1F3A' : '#fff'}">${t}</span>`).join('')}
      <div style="margin-top:22px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.25);border-radius:22px;padding:24px 26px;font:400 22px/1.45 Inter;color:#FFE1E7">“You stopped at chapter 12. Jane is ill at Netherfield, and Mr Darcy is starting to notice Elizabeth. Nothing past your page — promise.” 🐛</div>
    </div>`),

  '05-import': S('blush', `
    ${top(5)}
    <div style="position:absolute;left:80px;right:80px;top:170px">
      <div class="eye">Switching is easy</div>
      <h2 style="margin-top:22px">Bring your library.<br><i>Take it anywhere.</i></h2>
      <div class="lede" style="margin-top:22px;width:900px">Move your shelves from another reading app or any spreadsheet — and download everything whenever you like.</div>
    </div>
    <div style="position:absolute;left:-120px;top:620px;width:760px;height:760px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.8),rgba(255,255,255,.2) 55%,transparent 70%)"></div>
    <img src="${P}import-cut.png" style="position:absolute;left:20px;bottom:0;height:740px;filter:drop-shadow(0 30px 50px rgba(40,5,15,.45));z-index:4">
    <div class="card" style="position:absolute;right:70px;top:640px;width:560px;overflow:hidden;transform:rotate(2deg);z-index:2"><img src="${SC}import_drop.jpg" style="width:100%;display:block"></div>
    <div style="position:absolute;right:70px;top:1030px;width:560px;display:flex;flex-wrap:wrap;gap:12px;z-index:3">${['Any reading app', 'Any spreadsheet', 'Preview first', 'Export anytime'].map(t => `<span class="chip" style="font-size:21px">${t}</span>`).join('')}</div>`),

  '06-trust': S('red', `
    ${top(6)}
    <div style="position:absolute;left:60px;top:110px;font:400 820px/1 Serif;letter-spacing:-.04em;color:#FFF6F4">0</div>
    <div class="eye" style="position:absolute;left:90px;top:1010px;font-size:20px">irrelevant ads. on any plan.</div>
    
    <div style="position:absolute;left:80px;right:80px;bottom:70px">
      <div class="eye">Chapter five · Built on trust</div>
      <div style="font:400 58px/1 Serif;margin-top:16px">Promises, <i>not policies.</i></div>
    </div>
    <div style="position:absolute;right:70px;top:330px;width:440px;display:flex;flex-direction:column">
      ${['A reason and an appeal for every suspension', 'Download everything, any time', 'Cancel in one click, inside the app', 'A real person answers every message', 'Unsend anything you sent'].map(t => `<div style="display:flex;gap:16px;align-items:center;padding:15px 0;border-top:1px solid var(--line);font:500 22px/1.25 Inter"><span style="width:30px;height:30px;border-radius:50%;background:#FFF6F4;color:#C8324F;display:grid;place-items:center;font-size:16px;flex:none">✓</span>${t}</div>`).join('')}
    </div>`),

  '07-together': S('paper', `
    ${top(7)}
    <div style="position:absolute;left:80px;right:80px;top:170px">
      <div class="eye">Chapter four · Better together</div>
      <h2 style="margin-top:22px">Better with friends.<br><i>Calm by design.</i></h2>
    </div>
    ${phone('club_phone', 330, 'left:110px;top:500px;transform:rotate(-5deg)')}
    ${phone('feed_phone', 330, 'left:520px;top:470px;transform:rotate(4deg)')}
    <div style="position:absolute;left:80px;right:80px;bottom:40px;display:flex;justify-content:center;gap:12px;z-index:5">${['Book clubs', 'Buddy reads', 'Live rooms', '“About books only” filter'].map(t => `<span class="chip" style="font-size:21px">${t}</span>`).join('')}</div>`),

  '08-try-it': S('cover', `
    ${top(8)}
    <div class="qc" style="right:290px;top:300px;background:#15101a;color:#fff;transform:rotate(-6deg)"><p>It was the best of times, it was the worst of times.</p><small>A Tale of Two Cities</small></div>
    <div class="qc" style="right:60px;top:330px;background:#fff;color:#2A1419;transform:rotate(5deg)"><p style="font-style:normal">There is no charm equal to tenderness of heart.</p><small>Emma</small></div>
    <div class="qc" style="right:170px;top:600px;background:linear-gradient(160deg,#F7B7A3,#E0409A 60%,#9B2DCA);color:#fff;transform:rotate(-2deg);z-index:2"><p>I’m not afraid of storms, for I’m learning how to sail my ship.</p><small>Little Women</small></div>
    <div style="position:absolute;left:80px;top:200px;width:440px">
      <div class="eye">Thank you</div>
      <h2 style="margin-top:22px;font-size:62px">Let’s give every<br>reader <i>a room<br>of their own.</i></h2>
    </div>
    <div style="position:absolute;left:80px;right:80px;bottom:90px;display:flex;align-items:center;gap:40px">
      <div style="background:#fff;padding:18px;border-radius:24px;box-shadow:0 30px 60px -20px rgba(30,0,10,.6)"><img src="${P}qr.png" style="width:220px;height:220px;display:block"></div>
      <div>
        <div style="font:400 64px Serif">Try it <i>now.</i></div>
        <div style="font:500 32px Inter;margin-top:10px">bookworm.shamz.dev</div>
        <div class="lede" style="font-size:22px;margin-top:8px">Scan to open — it installs on any phone.</div>
        <div style="display:flex;gap:10px;margin-top:22px">${['4 languages', 'Free forever', 'No irrelevant ads'].map(t => `<span class="gchip">${t}</span>`).join('')}</div>
      </div>
    </div>`),
};

(async () => {
  const b = await chromium.launch();
  const pg = await b.newPage({ viewport: { width: 1080, height: 1350 }, deviceScaleFactor: 2 });
  const only = process.argv[2];
  for (const [k, html] of Object.entries(slides)) {
    if (only && !k.startsWith(only)) continue;
    fs.writeFileSync(D + '/tmp.html', `<!doctype html><html><head><meta charset="utf-8">${CSS}</head><body>${html}</body></html>`);
    await pg.goto('file://' + D + '/tmp.html', { waitUntil: 'load' });
    await pg.evaluate(() => document.fonts.ready);
    await pg.locator('#f').screenshot({ path: OUT + k + '.png' });
    console.log(k);
  }
  await b.close();
})();

// Builds the eccentric pitch kit into /home/user/bookworm/pitch/kit
const { chromium } = require('playwright');
const fs = require('fs');
const OUT = '/home/user/bookworm/pitch/kit/';
const SC = '/home/user/bookworm/pitch/visuals/screens/';
const TMP = require('os').tmpdir() + '/bookworm-kit/';
const FS = 'file:///home/user/bookworm/node_modules/@fontsource/';
for (const d of ['', 'framed', 'crops', 'props']) fs.mkdirSync(OUT + d, { recursive: true });
fs.mkdirSync(TMP, { recursive: true });

const FONTS = `<style>
@font-face{font-family:Caveat;src:url(${FS}caveat/files/caveat-latin-400-normal.woff2)}
@font-face{font-family:Caveat;font-weight:700;src:url(${FS}caveat/files/caveat-latin-700-normal.woff2)}
@font-face{font-family:Garamond;src:url(${FS}eb-garamond/files/eb-garamond-latin-400-normal.woff2)}
@font-face{font-family:Garamond;font-style:italic;src:url(${FS}eb-garamond/files/eb-garamond-latin-400-italic.woff2)}
@font-face{font-family:Garamond;font-weight:700;src:url(${FS}eb-garamond/files/eb-garamond-latin-700-normal.woff2)}
@font-face{font-family:Nunito;src:url(${FS}nunito-sans/files/nunito-sans-latin-400-normal.woff2)}
@font-face{font-family:Nunito;font-weight:800;src:url(${FS}nunito-sans/files/nunito-sans-latin-800-normal.woff2)}
@font-face{font-family:Uncial;src:url(${FS}uncial-antiqua/files/uncial-antiqua-latin-400-normal.woff2)}
body{margin:0;background:transparent}*{box-sizing:border-box}
</style>`;
let k = 0;
const shot = async (pg, html, path, w = 1400, h = 1400) => {
  await pg.setViewportSize({ width: w, height: h });
  const f = TMP + 'p' + (k++) + '.html'; fs.writeFileSync(f, '<html><head><meta charset="utf-8">' + FONTS + '</head><body>' + html + '</body></html>');
  await pg.goto('file://' + f); await pg.evaluate(() => document.fonts.ready); await pg.waitForTimeout(300);
  await (await pg.$('#f')).screenshot({ path, omitBackground: true });
};

// ---------- Barnaby without his background: just the worm climbing out of a hole ----------
let svg = fs.readFileSync('/home/user/bookworm/public/images/barnaby.svg', 'utf8');
const drop = [/<circle cx="32" cy="32" r="32" fill="url\(#bg\)"\/>/, /<circle cx="32" cy="32" r="30.4"[^>]*\/>/, /<path d="M12.5 18.5[^>]*\/>/, /<circle cx="52" cy="15"[^>]*\/>/, /<circle cx="48.2"[^>]*\/>/, /<path d="M4 50.5q14-5.2 28 .4 14-5.6 28-.4V66H4z"[^>]*\/>/, /<path d="M4 50.5q14-5.2 28 .4 14-5.6 28-.4" [^>]*\/>/, /<path d="M6 49.2[^>]*\/>/, /<path d="M58 49.2[^>]*\/>/, /<path d="M32 49.5V66"[^>]*\/>/, /<path d="M10 54q9[^>]*\/>/];
for (const r of drop) { if (!r.test(svg)) throw new Error('svg part missing ' + r); svg = svg.replace(r, ''); }
svg = svg.replace('<g clip-path="url(#circle)">', '<g>').replace('viewBox="0 0 64 64" width="512" height="512"', 'viewBox="12 0 36 53" width="720" height="1060"');
const peek = svg.replace('rx="6.3" ry="2.1"', 'rx="7.4" ry="2.6"');

// ---------- a torn hole that something chewed through ----------
function holeSvg(seed, size = 900) {
  let s = seed; const rnd = () => (s = (s * 9301 + 49297) % 233280) / 233280;
  const ring = (r0, jit, n) => { const p = []; for (let i = 0; i < n; i++) { const a = i / n * Math.PI * 2; const r = r0 * (1 + (rnd() - .5) * jit); p.push(`${(50 + r * Math.cos(a)).toFixed(2)},${(50 + r * Math.sin(a) * .92).toFixed(2)}`); } return 'M' + p.join('L') + 'Z'; };
  const crumbs = Array.from({ length: 16 }, () => { const a = rnd() * 6.28, r = 36 + rnd() * 10; return `<circle cx="${(50 + r * Math.cos(a)).toFixed(1)}" cy="${(50 + r * Math.sin(a)).toFixed(1)}" r="${(.4 + rnd() * 1.1).toFixed(2)}" fill="#C9AE86"/>`; }).join('');
  return `<svg viewBox="0 0 100 100" width="${size}" height="${size}" xmlns="http://www.w3.org/2000/svg"><defs><radialGradient id="in" cx="50%" cy="42%" r="60%"><stop offset="0" stop-color="#120605"/><stop offset=".7" stop-color="#2A120C"/><stop offset="1" stop-color="#4A2A1C"/></radialGradient><filter id="sh"><feDropShadow dx="0" dy="1.2" stdDeviation="1.2" flood-color="#3a1e10" flood-opacity=".45"/></filter></defs>
  <path d="${ring(33, .16, 46)}" fill="#E9DCC6" filter="url(#sh)"/><path d="${ring(31, .14, 40)}" fill="#D8C3A0"/><path d="${ring(28, .12, 36)}" fill="url(#in)"/>${crumbs}</svg>`;
}

const PHONES = ['room_phone', 'year_phone', 'quotes_phone', 'feed_phone', 'club_phone', 'buddy_phone', 'rooms_phone', 'shop_phone', 'chall_phone', 'barnaby_phone', 'book_phone', 'lang_az', 'lang_tr', 'lang_ru', 'lang_en', 'landing_phone', 'reader_phone', 'reader_hl_phone', 'insights_phone', 'help_phone', 'notifs_phone', 'home_phone'];
const DESKS = ['room_desk_crop', 'reader_medieval_desk', 'reader_library_desk', 'reader_space_desk', 'reader_seaside_desk', 'reader_hl_desk', 'insights_desk', 'pro_desk', 'landing_desk', 'reader_settings_desk'];

(async () => {
  const b = await chromium.launch();
  const pg = await b.newPage({ deviceScaleFactor: 2 });
  const only = process.argv[2];
  const want = (n) => !only || only.split(',').includes(n);

  if (want('framed')) {
    for (const n of PHONES) await shot(pg, `<div id="f" style="display:inline-block;padding:40px 46px 70px"><div style="width:600px;border-radius:84px;background:#151015;padding:18px;box-shadow:0 40px 50px -20px rgba(40,15,20,.55),inset 0 0 0 3px #3a3036"><img src="${SC + n}.jpg" style="display:block;width:100%;border-radius:68px"></div></div>`, OUT + 'framed/phone-' + n.replace(/_phone$/, '').replace(/_/g, '-') + '.png', 800, 1300);
    for (const n of DESKS) await shot(pg, `<div id="f" style="display:inline-block;padding:40px 50px 80px"><div style="width:1600px;border-radius:24px;overflow:hidden;background:#fffaf4;box-shadow:0 50px 60px -30px rgba(40,15,20,.55),0 0 0 2px rgba(0,0,0,.08)"><div style="height:48px;background:#efe4d8;display:flex;align-items:center;gap:11px;padding:0 22px"><i style="width:15px;height:15px;border-radius:50%;background:#e38b7c"></i><i style="width:15px;height:15px;border-radius:50%;background:#e8c06a"></i><i style="width:15px;height:15px;border-radius:50%;background:#8cc48a"></i></div><img src="${SC + n}.jpg" style="display:block;width:100%"></div></div>`, OUT + 'framed/browser-' + n.replace(/_desk(_crop)?$/, '').replace(/_/g, '-') + '.png', 1750, 1300);
  }

  if (want('props')) {
    const P = OUT + 'props/';
    await shot(pg, `<div id="f" style="display:inline-block;padding:10px">${peek}</div>`, P + 'barnaby-peeking-from-hole.png', 760, 1100);
    fs.copyFileSync('/home/user/bookworm/public/images/barnaby.png', P + 'barnaby-badge.png');
    for (const [i, sd] of [[1, 7], [2, 41], [3, 133]]) await shot(pg, `<div id="f" style="display:inline-block">${holeSvg(sd)}</div>`, P + `wormhole-${i}.png`, 900, 900);

    // silver cloche
    await shot(pg, `<div id="f" style="display:inline-block;padding:30px"><svg viewBox="0 0 200 130" width="1000" height="650" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="d" x1="0" x2="1"><stop offset="0" stop-color="#8d939a"/><stop offset=".28" stop-color="#f4f6f8"/><stop offset=".45" stop-color="#cfd4d9"/><stop offset=".8" stop-color="#9aa1a8"/><stop offset="1" stop-color="#6e747b"/></linearGradient><linearGradient id="h" x1="0" x2="1"><stop offset="0" stop-color="#9aa1a8"/><stop offset=".5" stop-color="#f2f4f6"/><stop offset="1" stop-color="#7d838a"/></linearGradient></defs>
      <path d="M22 108 Q22 30 100 28 Q178 30 178 108Z" fill="url(#d)"/><path d="M40 96 Q44 50 86 38" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".7"/>
      <ellipse cx="100" cy="24" rx="13" ry="7" fill="url(#h)"/><rect x="96" y="24" width="8" height="8" fill="#a7adb3"/>
      <rect x="10" y="106" width="180" height="9" rx="4.5" fill="url(#h)"/></svg></div>`, P + 'cloche.png', 1100, 760);

    // menu card
    const item = (course, dish, note) => `<div style="margin:0 0 30px"><div style="font:700 21px Nunito;letter-spacing:.32em;color:#9C7A3C">${course}</div><div style="font:500 44px/1.1 Garamond;color:#4A1220;margin-top:6px">${dish}</div><div style="font:italic 26px Garamond;color:#7B5E4E;margin-top:4px">${note}</div></div>`;
    await shot(pg, `<div id="f" style="display:inline-block;padding:30px"><div style="width:900px;padding:70px 80px 60px;background:#FBF5EA;border:3px solid #B8893B;outline:1.5px solid #B8893B;outline-offset:-16px;box-shadow:0 30px 50px -20px rgba(60,30,20,.45);text-align:center">
      <div style="font:400 64px Uncial;color:#6D1A2B">Bookworm</div><div style="font:italic 30px Garamond;color:#7B5E4E;margin:4px 0 8px">Tonight’s menu · served by Barnaby</div><div style="font:30px Garamond;color:#B8893B;margin-bottom:44px">❦</div>
      ${item('AMUSE-BOUCHE', 'Eleven p.m.', 'one finished book, nowhere to put it')}${item('STARTER', 'What tastes wrong', 'a sharp review of the usual reading app')}${item('MAIN COURSE', 'A room of your own', 'grows with every book you finish')}${item('SIDES', 'The reader · Barnaby · Friends', 'served in four languages')}${item('DESSERT', 'How we earn', 'free is complete, Pro is more')}${item('THE BILL', 'Our ask', 'service included')}
      </div></div>`, P + 'menu-card.png', 1000, 1600);

    // critic's review clipping
    await shot(pg, `<div id="f" style="display:inline-block;padding:30px"><div style="width:860px;padding:46px 54px 50px;background:#EFE8D8;box-shadow:0 24px 40px -16px rgba(0,0,0,.45);clip-path:polygon(0 1%,4% 0,9% 1.2%,15% .2%,22% 1%,30% 0,38% 1.1%,47% .3%,55% 1%,63% 0,71% 1.2%,80% .2%,88% 1%,95% 0,100% 1%,99.4% 30%,100% 60%,99.3% 99%,93% 100%,85% 98.9%,76% 100%,67% 99%,58% 100%,49% 98.8%,40% 100%,31% 99%,22% 100%,13% 98.9%,5% 100%,0 99%,.6% 60%,0 30%);font-family:Garamond;color:#231C17">
      <div style="display:flex;justify-content:space-between;font:700 18px Nunito;letter-spacing:.25em;border-bottom:2px solid #231C17;padding-bottom:10px">DINING OUT<span>THE READER’S GAZETTE</span></div>
      <div style="font:700 62px/1.02 Garamond;margin:22px 0 10px">“I left hungry.”</div>
      <div style="font:italic 27px Garamond;margin-bottom:14px">Our critic visits <b>The Usual Reading App</b> &nbsp;<span style="font-style:normal;color:#9B1C1C;letter-spacing:.08em">★☆☆☆☆</span></div>
      <div style="columns:2;column-gap:34px;font:23px/1.42 Garamond;text-align:justify;hyphens:auto">
      <span style="float:left;font:700 76px/.8 Garamond;margin:6px 8px 0 0">T</span>he ads arrived between every course. When I asked why my table had been taken away, nobody would say — my account was simply suspended. The support desk never wrote back. Years of my saved quotes left with the account. I cancelled on the way out, and was charged anyway. The books were lovely. Everything around them was not.</div>
      <div style="font:italic 22px Garamond;margin-top:16px;text-align:right">— composed from what readers told us</div></div></div>`, P + 'critic-review.png', 1000, 900);

    // chalkboard house rules
    const rule = (n, t) => `<div style="display:flex;gap:22px;margin:0 0 18px"><span style="font:700 50px Caveat;color:#F2C38B;width:40px">${n}</span><span style="font:400 48px/1.15 Caveat;color:#F4F1EA">${t}</span></div>`;
    await shot(pg, `<div id="f" style="display:inline-block;padding:30px"><div style="width:1100px;padding:26px;background:linear-gradient(135deg,#8B5A2B,#5E3A1A 40%,#9A6631 70%,#5E3A1A);border-radius:14px;box-shadow:0 30px 50px -20px rgba(0,0,0,.55)"><div style="padding:50px 70px 44px;background:radial-gradient(ellipse at 30% 20%,#3B4A42,#26302B 60%,#1D2521);border-radius:6px;box-shadow:inset 0 0 40px rgba(0,0,0,.5)">
      <div style="font:700 78px Caveat;color:#F4F1EA;text-align:center;margin-bottom:6px">House rules</div><div style="font:400 34px Caveat;color:#E9849C;text-align:center;margin-bottom:36px">written in chalk, not in small print</div>
      ${rule(1, 'No ads. Ever. Not on Free, not on Pro.')}${rule(2, 'Every suspension comes with a reason — and an appeal.')}${rule(3, 'Your books, quotes and notes are yours. Download them any time.')}${rule(4, 'Cancel in one click, inside the app.')}${rule(5, 'A real person answers every message.')}${rule(6, 'Unsend anything you sent.')}
      </div></div></div>`, P + 'chalkboard-house-rules.png', 1250, 1100);

    // year receipt
    const line = (a, b2) => `<div style="display:flex;justify-content:space-between;gap:12px"><span>${a}</span><span style="flex:1;border-bottom:2px dotted #8d8478;margin-bottom:9px"></span><span>${b2}</span></div>`;
    const bars = Array.from({ length: 64 }, (_, i) => `<i style="display:inline-block;height:70px;width:${[2, 4, 3, 6][(i * 7) % 4]}px;margin-right:${[3, 2, 4][(i * 5) % 3]}px;background:#2b2622"></i>`).join('');
    await shot(pg, `<div id="f" style="display:inline-block;padding:30px 40px 50px"><div style="width:620px;padding:44px 46px 60px;background:#FCFBF7;box-shadow:0 26px 40px -18px rgba(0,0,0,.4);font:500 27px/1.55 'Courier New',monospace;color:#2b2622;clip-path:polygon(0 0,100% 0,100% 98.6%,96% 100%,92% 98.6%,88% 100%,84% 98.6%,80% 100%,76% 98.6%,72% 100%,68% 98.6%,64% 100%,60% 98.6%,56% 100%,52% 98.6%,48% 100%,44% 98.6%,40% 100%,36% 98.6%,32% 100%,28% 98.6%,24% 100%,20% 98.6%,16% 100%,12% 98.6%,8% 100%,4% 98.6%,0 100%)">
      <div style="text-align:center;font-weight:700;font-size:32px;letter-spacing:.08em">BOOKWORM READING CO.</div><div style="text-align:center">bookworm.shamz.dev</div><div style="text-align:center;margin-bottom:18px">*** YEAR IN BOOKS · 2026 ***</div>
      <div>READER: LEYLA</div><div style="border-top:2px dashed #2b2622;margin:12px 0"></div>
      ${line('BOOKS FINISHED', '14')}${line('PAGES TURNED', '4,430')}${line('DAYS SPENT READING', '3')}${line('ACORNS EARNED', '5,169')}${line('ADS SHOWN', '0')}
      <div style="border-top:2px dashed #2b2622;margin:12px 0"></div>${line('TOTAL', '1 HAPPY READER')}
      <div style="text-align:center;margin-top:26px">THANK YOU FOR READING</div><div style="text-align:center">PLEASE COME AGAIN</div><div style="text-align:center;margin-top:20px">${bars}</div></div></div>`, P + 'receipt-year-in-books.png', 760, 1300);

    // dessert menu (pricing)
    await shot(pg, `<div id="f" style="display:inline-block;padding:30px"><div style="width:900px;padding:60px 76px 54px;background:#3A0D18;border:3px solid #C9A14B;outline:1.5px solid #C9A14B;outline-offset:-16px;box-shadow:0 30px 50px -20px rgba(0,0,0,.55);text-align:center;color:#F6E3B4">
      <div style="font:700 21px Nunito;letter-spacing:.4em;color:#E0BD6E">DESSERT MENU</div><div style="font:400 64px Uncial;margin:10px 0 36px">Sweet & fair</div>
      <div style="display:flex;gap:36px;text-align:left">
        <div style="flex:1"><div style="font:700 40px Garamond">Free</div><div style="font:italic 28px Garamond;color:#E9849C;margin-bottom:10px">on the house</div><div style="font:25px/1.5 Garamond;color:#F2E6D0">Shelves & your room · the reader · clubs & buddy reads · import & export everything · no ads</div></div>
        <div style="width:1.5px;background:#C9A14B"></div>
        <div style="flex:1"><div style="font:700 40px Garamond">Pro ✦</div><div style="font:italic 28px Garamond;color:#E9849C;margin-bottom:10px">$2.99 a month</div><div style="font:25px/1.5 Garamond;color:#F2E6D0">Full reading insights · 150 Barnaby questions a day · 10 GB for your own books · extra streak freezes</div></div></div>
      <div style="margin:42px auto 0;display:inline-block;padding:14px 30px;border:2px dashed #C9A14B;border-radius:10px;font:700 34px Garamond">Chef’s recommendation: $19.99 a year</div>
      <div style="font:italic 25px Garamond;color:#E0BD6E;margin-top:22px">7-day free trial · cancel in one click · no ads on any plan</div></div></div>`, P + 'dessert-menu-pricing.png', 1000, 1100);

    // postcards from the four reading places
    const cards = [['reader_medieval_desk', 'Greetings from the', 'Scriptorium', 'Candles, quills and a very quiet monk.', '🕯️', '9%'], ['reader_library_desk', 'Greetings from the', 'Old Library', 'Read until the lamp goes out.', '📚', '92%'], ['reader_space_desk', 'Greetings from the', 'Starship', 'Chapter 3, somewhere past Saturn.', '🪐', '8%'], ['reader_seaside_desk', 'Greetings from the', 'Seaside Cottage', 'Waves, a lighthouse, one more page.', '🌊', '8%']];
    for (const [img, pre, place, msg, em] of cards) {
      await shot(pg, `<div id="f" style="display:inline-block;padding:30px"><div style="width:1500px;height:1000px;background:#FBF6EC;padding:26px;box-shadow:0 30px 50px -22px rgba(40,20,10,.5);position:relative">
        <div style="width:100%;height:100%;border-radius:4px;overflow:hidden;position:relative;background:url(${SC + img}.jpg) 50% 52%/129% auto no-repeat">
          <div style="position:absolute;inset:0;box-shadow:inset 0 0 90px rgba(30,12,8,.45);background:linear-gradient(to top,rgba(25,10,8,.85),rgba(25,10,8,.35) 32%,transparent 52%)"></div>
          <div style="position:absolute;left:40px;bottom:34px;transform:rotate(-3deg)"><div style="font:400 46px Caveat;color:#FFF3E0;text-shadow:0 2px 6px rgba(0,0,0,.7)">${pre}</div><div style="font:700 112px/0.9 Garamond;color:#FFF3E0;letter-spacing:.01em;text-shadow:0 4px 0 #6D1A2B,0 8px 22px rgba(0,0,0,.6)">${place}</div></div>
          <div style="position:absolute;right:34px;bottom:40px;max-width:470px;background:#FFF8EC;padding:14px 24px 16px;transform:rotate(2.5deg);box-shadow:0 10px 20px -8px rgba(0,0,0,.5);font:400 40px/1.15 Caveat;color:#2F2A5A">Wish you were here! ${msg}<div style="text-align:right;font-size:36px">— Barnaby x</div></div>
        </div>
        <div style="position:absolute;right:58px;top:52px;width:150px;height:184px;background:#fff;padding:9px;outline:3px dotted #fff;outline-offset:3px;transform:rotate(4deg);box-shadow:0 8px 16px -6px rgba(0,0,0,.5)"><div style="height:100%;background:#6D1A2B;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#F6E3B4"><div style="font-size:68px">${em}</div><div style="font:800 14px Nunito;letter-spacing:.2em;margin-top:8px">BOOKWORM</div></div></div>
        <div style="position:absolute;right:205px;top:60px;width:170px;height:170px;border:4px solid rgba(255,243,224,.8);border-radius:50%;display:flex;align-items:center;justify-content:center;transform:rotate(-14deg);font:800 18px Nunito;color:rgba(255,243,224,.9);letter-spacing:.14em;text-align:center">READ HERE<br>· 2026 ·</div>
      </div></div>`, P + 'postcard-' + place.toLowerCase().replace(/ /g, '-') + '.png', 1600, 1100);
    }
  }
  await b.close();
})();

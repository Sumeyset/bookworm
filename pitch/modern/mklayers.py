s = open('render.cjs').read()
s = s[:s.index("const PHONES")]
s = s.replace("for (const d of ['', 'slides', 'devices', 'backgrounds']) fs.mkdirSync(OUT + d, { recursive: true });", "")
R = [
 ('<div class="eye" style="margin-bottom:40px">11:04 pm</div>', '<div data-l="1" class="eye" style="margin-bottom:40px">11:04 pm</div>'),
 ('<div style="font:600 200px/0.92 Inter;letter-spacing:-.06em">It’s 11 pm.</div>', '<div data-l="1" style="font:600 200px/0.92 Inter;letter-spacing:-.06em">It’s 11 pm.</div>'),
 ('<div class="lede" style="font-size:44px;margin-top:46px;color:#B9AEAB">', '<div data-l="2" class="lede" style="font-size:44px;margin-top:46px;color:#B9AEAB">'),
 ('<div style="font:400 112px/1.1 Serif;', '<div data-l="3" style="font:400 112px/1.1 Serif;'),
 (".map(([n, h, t]) => `<div class=\"glass\" style=\"padding:44px 44px 48px;height:300px\">", ".map(([n, h, t], i) => `<div data-l=\"${i + 1}\" class=\"glass\" style=\"padding:44px 44px 48px;height:300px\">"),
 ('<div class="lede" style="position:absolute;left:110px;bottom:120px;font-size:26px">And readers', '<div data-l="4" class="lede" style="position:absolute;left:110px;bottom:120px;font-size:26px">And readers'),
 ('<span class="chip">What should I read next?</span>', '<span data-l="1" class="chip">What should I read next?</span>'),
 ('<span class="chip" style="background:#F2B3C2', '<span data-l="2" class="chip" style="background:#F2B3C2'),
 ('<span class="chip">Explain this passage</span>', '<span data-l="3" class="chip">Explain this passage</span>'),
 (".map(([s, g], i) => `<div style=\"position:relative;width:300px;height:600px\">", ".map(([s, g], i) => `<div data-l=\"${i + 1}\" style=\"position:relative;width:300px;height:600px\">"),
 ('<div class="glass" style="width:440px;padding:48px">', '<div data-l="1" class="glass" style="width:440px;padding:48px">'),
 ('<div class="glass" style="width:480px;padding:48px;background:linear-gradient(180deg,rgba(242,179,194,.16)', '<div data-l="2" class="glass" style="width:480px;padding:48px;background:linear-gradient(180deg,rgba(242,179,194,.16)'),
 (".map(([n, l], i) => `<div style=\"padding:0 40px;", ".map(([n, l], i) => `<div data-l=\"${i + 1}\" style=\"padding:0 40px;"),
]
for a, b in R:
    assert s.count(a) == 1, a[:70]
    s = s.replace(a, b)
NEW = r'''
  'x-market': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Market</div><h1 style="margin-top:26px">Start where<br><i>nobody serves readers well.</i></h1></div>
    ${[['Start', 'Readers in Azerbaijan'], ['Next', 'Turkish- & Russian-speaking readers'], ['Then', 'English-speaking readers who want something cosier']].map(([t, l], i) => `<div data-l="${i + 1}" style="position:absolute;left:110px;top:${480 + i * 175}px;width:780px"><div class="tag" style="color:#E9849C">${t}</div><div style="font:600 34px Inter;letter-spacing:-.025em;margin-top:10px">${l}</div></div>`).join('')}
    <div style="position:absolute;left:1110px;top:230px;width:760px;height:760px">
      ${[[760, 'rgba(255,255,255,.03)', 'rgba(242,179,194,.25)', 'English-speaking readers', 40], [520, 'rgba(255,255,255,.04)', 'rgba(242,179,194,.4)', 'Turkish & Russian speakers', 30], [270, '#F2B3C2', '#F2B3C2', 'Azerbaijan', 0]].map(([d, bg, bd, l, ty], i) => `<div data-l="${3 - i}" style="position:absolute;left:${(760 - d) / 2}px;top:${760 - d}px;width:${d}px;height:${d}px;border-radius:50%;background:${bg};border:1.5px solid ${bd};display:flex;justify-content:center;${i === 2 ? 'align-items:center' : 'padding-top:' + ty + 'px'}"><span class="tag" style="color:${i === 2 ? '#2a0d16' : '#cdbfc1'};font-size:${i === 2 ? 19 : 16}px">${l}</span></div>`).join('')}
    </div>`, { n: '13 / Market' }),
  'x-traction': base(`
    <div style="position:absolute;left:110px;top:110px"><div class="eye">Traction</div><h1 style="margin-top:26px">Early <i>signals.</i></h1></div>
    <div style="position:absolute;left:110px;right:110px;top:640px;display:grid;grid-template-columns:repeat(4,1fr)">
      ${['readers', 'weekly active', 'books shelved', 'quotes saved'].map((l, i) => `<div style="padding:0 40px;border-left:1px solid rgba(255,255,255,${i ? .12 : 0});${i ? '' : 'padding-left:0'};height:110px;display:flex;align-items:flex-end"><div class="tag" style="font-size:17px;color:#b3a7a9">${l}</div></div>`).join('')}
    </div>`, { n: '14 / Traction' }),
  'x-ask': base(`
    <div style="position:absolute;left:110px;top:150px" class="eye">The ask</div>
    <div style="position:absolute;left:110px;bottom:52px" class="tag">bookworm.shamz.dev</div>`, { light: true, n: '' }),
'''
i = s.index("  '14-close': base(")
s = s[:i] + NEW + s[i:]
s += r'''
const LOUT = __dirname + '/layers/';
fs.mkdirSync(LOUT, { recursive: true });
(async () => {
  const b = await chromium.launch();
  const pg = await b.newPage({ viewport: { width: 1920, height: 1080 }, deviceScaleFactor: 2 });
  const meta = {};
  for (const [name, html] of Object.entries(SLIDES)) {
    if (process.argv[2] && !name.startsWith(process.argv[2])) continue;
    const f = TMP + 'L' + name + '.html';
    fs.writeFileSync(f, '<html><head><meta charset="utf-8">' + CSS + '<style id="mode"></style></head><body>' + html + '</body></html>');
    await pg.goto('file://' + f); await pg.evaluate(() => document.fonts.ready); await pg.waitForTimeout(250);
    const ids = await pg.evaluate(() => [...new Set([...document.querySelectorAll('[data-l]')].map(e => e.dataset.l))].sort((a, b) => a - b));
    await pg.evaluate(() => document.getElementById('mode').textContent = '[data-l]{visibility:hidden!important}');
    await pg.screenshot({ path: LOUT + name + '-base.jpg', type: 'jpeg', quality: 92, clip: { x: 0, y: 0, width: 1920, height: 1080 } });
    meta[name] = [];
    for (const id of ids) {
      const box = await pg.evaluate((id) => {
        document.getElementById('mode').textContent = `.s{background:transparent!important}.glow,.grain,.foot{display:none!important}.s *{visibility:hidden}[data-l="${id}"],[data-l="${id}"] *{visibility:visible}`;
        let x0 = 1e9, y0 = 1e9, x1 = -1e9, y1 = -1e9;
        for (const e of document.querySelectorAll(`[data-l="${id}"]`)) { const r = e.getBoundingClientRect(); x0 = Math.min(x0, r.left); y0 = Math.min(y0, r.top); x1 = Math.max(x1, r.right); y1 = Math.max(y1, r.bottom); }
        return { x0, y0, x1, y1 };
      }, id);
      const P = 110, x = Math.max(0, Math.floor(box.x0 - P)), y = Math.max(0, Math.floor(box.y0 - P)), w = Math.min(1920, Math.ceil(box.x1 + P)) - x, h = Math.min(1080, Math.ceil(box.y1 + P)) - y;
      const file = `${name}-L${id}.png`;
      await pg.screenshot({ path: LOUT + file, omitBackground: true, clip: { x, y, width: w, height: h } });
      meta[name].push({ id, file, x, y, w, h });
    }
  }
  const mf = __dirname + '/layers.json';
  const old = fs.existsSync(mf) ? JSON.parse(fs.readFileSync(mf)) : {};
  fs.writeFileSync(mf, JSON.stringify({ ...old, ...meta }, null, 1));
  await b.close();
})();
'''
open('layers.cjs', 'w').write(s)

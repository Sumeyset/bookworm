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


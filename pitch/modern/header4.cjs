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
FONTS += ff('Serif', 'instrument-serif', 400, 'latin-ext');
const GRAIN = `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix values='0 0 0 0 .35  0 0 0 0 .15  0 0 0 0 .2  0 0 0 .07 0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E")`;
const LINEN = `repeating-linear-gradient(0deg,rgba(255,255,255,.025) 0 1px,transparent 1px 3px),repeating-linear-gradient(90deg,rgba(0,0,0,.05) 0 1px,transparent 1px 4px)`;
const CSS = `<style>${FONTS}
*{box-sizing:border-box;margin:0}
body{background:transparent;font-family:Inter;-webkit-font-smoothing:antialiased}
.s{width:1920px;height:1080px;position:relative;overflow:hidden;color:var(--ink)}
.paper{background:#FFFCF8;--ink:#2A1419;--acc:#A0213F;--lede:#6B5B5E;--eye:#B23A57;--line:rgba(42,20,25,.1);--chip:#fff;--chipb:rgba(42,20,25,.1)}
.blush{background:radial-gradient(1200px 800px at 80% 10%,#FFEFF3,transparent 60%),radial-gradient(900px 700px at 0% 100%,#F2BFCC,transparent 60%),#F8D9E1;--ink:#2A1419;--acc:#9B1C3A;--lede:#6E4B53;--eye:#9B1C3A;--line:rgba(42,20,25,.12);--chip:rgba(255,255,255,.7);--chipb:rgba(155,28,58,.15)}
.wine{background:radial-gradient(1100px 800px at 75% 20%,#9B2D4D,transparent 65%),#6E1A33;--ink:#FFF3F5;--acc:#FFC2D0;--lede:#F0C9D2;--eye:#FFB3C4;--line:rgba(255,255,255,.18);--chip:rgba(255,255,255,.1);--chipb:rgba(255,255,255,.2)}
.cover{background:radial-gradient(900px 700px at 88% 28%,rgba(240,110,140,.75),transparent 62%),radial-gradient(1000px 800px at 0% 100%,rgba(160,40,75,.9),transparent 60%),linear-gradient(135deg,#4E0F21,#7A1F3A 55%,#9B2D4D);--ink:#fff;--acc:#FFD0DB;--lede:#FFE1E7;--eye:#FFD0DB;--line:rgba(255,255,255,.2);--chip:rgba(255,255,255,.12);--chipb:rgba(255,255,255,.25)}
.red{background:radial-gradient(1200px 900px at 20% 30%,#E0506E,transparent 65%),#C8324F;--ink:#FFF6F4;--acc:#FFE1E7;--lede:#FFE1E7;--eye:#FFE1E7;--line:rgba(255,255,255,.28)}
.grain{position:absolute;inset:0;background:${GRAIN};pointer-events:none}
.gutter{position:absolute;left:0;top:0;bottom:0;width:90px;background:linear-gradient(90deg,rgba(110,40,55,.10),rgba(110,40,55,.03) 40%,transparent);pointer-events:none}
.eye{font:500 17px Mono;letter-spacing:.2em;text-transform:uppercase;color:var(--eye)}
h1,.h1{font:400 112px/.98 Serif;letter-spacing:-.02em}
h2,.h2{font:400 84px/1 Serif;letter-spacing:-.02em}
i,.ser{font-family:Serif;font-style:italic;font-weight:400;color:var(--acc)}
.lede{font:400 27px/1.45 Inter;letter-spacing:-.01em;color:var(--lede)}
.card{background:#fff;border:1px solid rgba(42,20,25,.07);border-radius:26px;box-shadow:0 30px 60px -34px rgba(122,31,58,.35),0 2px 6px rgba(42,20,25,.04)}
.phone{position:absolute;width:var(--w);aspect-ratio:1170/1992;padding:calc(var(--w)*.035);border-radius:calc(var(--w)*.15);background:linear-gradient(145deg,#4a4346,#1d191b 40%,#3a3437);box-shadow:0 0 0 1.5px rgba(255,255,255,.18) inset,0 50px 90px -30px rgba(90,20,40,.5),0 20px 40px -20px rgba(42,20,25,.4)}
.phone>img{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:calc(var(--w)*.118);display:block}
.phone:after{content:'';position:absolute;left:50%;top:calc(var(--w)*.06);width:calc(var(--w)*.28);height:calc(var(--w)*.075);transform:translateX(-50%);background:#050405;border-radius:99px}
.win{position:absolute;width:var(--w);border-radius:18px;overflow:hidden;background:#fff;box-shadow:0 0 0 1px rgba(42,20,25,.08),0 60px 110px -40px rgba(90,20,40,.45),0 20px 40px -24px rgba(42,20,25,.25)}
.win .bar{height:38px;display:flex;align-items:center;gap:9px;padding:0 16px;background:#F6F0EE;border-bottom:1px solid rgba(42,20,25,.06)}
.win .bar b{width:12px;height:12px;border-radius:50%;display:block}
.win .bar span{margin-left:auto;margin-right:auto;font:500 13px Mono;color:#A3959A;letter-spacing:.04em}
.win img{display:block;width:100%}
.chip{display:inline-flex;align-items:center;gap:10px;padding:14px 24px;border-radius:99px;font:500 22px Inter;letter-spacing:-.01em;background:var(--chip);border:1px solid var(--chipb);color:var(--ink);box-shadow:0 10px 24px -14px rgba(122,31,58,.35)}
.tag{font:500 15px Mono;letter-spacing:.16em;text-transform:uppercase;color:#A3959A}
.run{position:absolute;left:110px;right:110px;top:46px;display:flex;justify-content:space-between;font:500 14px Mono;letter-spacing:.2em;text-transform:uppercase;color:#B9A9AD}
.folio{position:absolute;left:0;right:0;bottom:34px;text-align:center;font:400 26px Serif;font-style:italic;color:#B09CA1}
.hl{background:linear-gradient(transparent 58%,#FBE08A 58%,#FBE08A 92%,transparent 92%);padding:0 6px}
.ribbon{position:absolute;width:56px;height:300px;background:linear-gradient(90deg,#B8213F,#E0506E 50%,#B8213F);clip-path:polygon(0 0,100% 0,100% 100%,50% 86%,0 100%);box-shadow:0 10px 20px rgba(0,0,0,.3)}
.mark{font-family:Serif;font-style:normal;color:var(--acc)}
</style>`;
const DOTS = '<b style="background:#F2867E"></b><b style="background:#F5C26B"></b><b style="background:#7CC98A"></b>';
const base = (inner, { bg = 'paper', run = '', pg = '' } = {}) => `<div id="f" class="s ${bg}">${bg === 'paper' ? '<div class="gutter"></div>' : ''}${bg === 'wine' ? `<div style="position:absolute;inset:0;background:${LINEN}"></div>` : ''}${inner}<div class="grain"></div>${run ? `<div class="run"><span>Bookworm</span><span>${run}</span></div>` : ''}${pg ? `<div class="folio">${pg}</div>` : ''}</div>`;
const phone = (src, w, style) => `<div class="phone" style="--w:${w}px;${style}"><img src="${SC + src}.jpg"></div>`;
const win = (src, w, style, url = 'bookworm.shamz.dev') => `<div class="win" style="--w:${w}px;${style}"><div class="bar">${DOTS}<span>${url}</span></div><img src="${SC + src}.jpg"></div>`;

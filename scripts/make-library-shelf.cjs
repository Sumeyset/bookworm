// Draws the "Library bookcase" shelf style (public/images/shelves/wall-shelf.webp):
// a built-in bookcase with walnut frame, deep green back panels and a brass picture light
// over each bay. Drawn in the browser (SVG wood grain + CSS light), saved as a picture.
//
//   node scripts/make-library-shelf.cjs            (needs Playwright; then converts with Python/Pillow)
//
// The geometry matches ShelfScene 'wall': books stand on y = 271, 554, 827, 1082 inside the bays
// x 70–590, 640–1160, 1210–1730, and the band y 575–848 (one row of cubbies and the board under
// them) repeats seamlessly when a reader's shelves grow.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const os = require('os');

const W = 1800;
const H = 1200;
const BAYS = [[70, 590], [640, 1160], [1210, 1730]];
const SHELF_TOPS = [271, 554, 827, 1082]; // where books stand
const BOARD = 21; // board thickness (front edge)
const CROWN = 46; // crown moulding at the top

// Cubby openings: from the bottom of the board above (or the crown) to the next shelf top.
const rows = SHELF_TOPS.map((top, i) => ({ y1: i === 0 ? CROWN : SHELF_TOPS[i - 1] + BOARD, y2: top }));

// Darkening streaks from noise: stretched one way they read as wood grain.
const grain = (id, fx, fy, seed, strength = 2.2) => `
  <filter id="${id}" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
    <feTurbulence type="fractalNoise" baseFrequency="${fx} ${fy}" numOctaves="5" seed="${seed}"/>
    <feColorMatrix type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  ${strength} 0 0 0 -${strength / 2 - 0.05}"/>
  </filter>`;

const cubby = (x1, x2, y1, y2) => {
  const w = x2 - x1;
  const h = y2 - y1;
  const planks = [];
  for (let x = x1 + 87; x < x2 - 20; x += 87) {
    planks.push(`<rect x="${x}" y="${y1}" width="2" height="${h}" fill="#000" opacity=".28"/><rect x="${x + 2}" y="${y1}" width="1" height="${h}" fill="#9fc4b1" opacity=".08"/>`);
  }
  return `
    <rect x="${x1}" y="${y1}" width="${w}" height="${h}" fill="#1f3b31"/>
    <rect x="${x1}" y="${y1}" width="${w}" height="${h}" filter="url(#paint)" opacity=".35"/>
    ${planks.join('')}
    <!-- warm light from the strip under the board above, falling off down the panel -->
    <rect x="${x1}" y="${y1}" width="${w}" height="${h}" fill="url(#glow)"/>
    <rect x="${x1}" y="${y1}" width="${w}" height="${h}" fill="url(#fall)"/>
    <rect x="${x1}" y="${y1}" width="${w}" height="${Math.min(26, h)}" fill="url(#lip)"/>
    <rect x="${x1}" y="${y1}" width="46" height="${h}" fill="url(#sideL)"/>
    <rect x="${x2 - 46}" y="${y1}" width="46" height="${h}" fill="url(#sideR)"/>
    <!-- the light strip itself -->
    <rect x="${x1 + 30}" y="${y1}" width="${w - 60}" height="3" fill="#ffe7b0" opacity=".85"/>
    <!-- the shelf's top surface where the books stand -->
    <rect x="${x1}" y="${y2 - 10}" width="${w}" height="10" fill="#7a4e2c"/>
    <rect x="${x1}" y="${y2 - 10}" width="${w}" height="10" filter="url(#grainH)" opacity=".5"/>
    <rect x="${x1}" y="${y2 - 10}" width="${w}" height="10" fill="url(#surface)"/>`;
};

const html = `<!doctype html><html><head><style>
  html, body { margin: 0; background: #000; }
  .scene { position: relative; width: ${W}px; height: ${H}px; overflow: hidden; }
  svg { position: absolute; inset: 0; }
</style></head><body><div class="scene">
<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">
  <defs>
    ${grain('grainV', 0.012, 0.0009, 7)}
    ${grain('grainH', 0.0009, 0.05, 11)}
    ${grain('paint', 0.4, 0.4, 3, 1.2)}
    <radialGradient id="glow" cx=".5" cy="0" r=".85">
      <stop offset="0" stop-color="#ffd48a" stop-opacity=".55"/>
      <stop offset=".45" stop-color="#ffcf86" stop-opacity=".2"/>
      <stop offset="1" stop-color="#ffcf86" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="fall" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#000" stop-opacity="0"/><stop offset=".7" stop-color="#000" stop-opacity=".12"/><stop offset="1" stop-color="#000" stop-opacity=".32"/>
    </linearGradient>
    <linearGradient id="lip" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#000" stop-opacity=".45"/><stop offset="1" stop-color="#000" stop-opacity="0"/>
    </linearGradient>
    <linearGradient id="sideL" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0" stop-color="#000" stop-opacity=".55"/><stop offset="1" stop-color="#000" stop-opacity="0"/>
    </linearGradient>
    <linearGradient id="sideR" x1="1" y1="0" x2="0" y2="0">
      <stop offset="0" stop-color="#000" stop-opacity=".55"/><stop offset="1" stop-color="#000" stop-opacity="0"/>
    </linearGradient>
    <linearGradient id="surface" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#000" stop-opacity=".35"/><stop offset=".5" stop-color="#ffd9a0" stop-opacity=".08"/><stop offset="1" stop-color="#ffe0b0" stop-opacity=".18"/>
    </linearGradient>
    <linearGradient id="boardFace" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#9b6a3f"/><stop offset=".12" stop-color="#7a4e2c"/>
      <stop offset=".75" stop-color="#5a3519"/><stop offset="1" stop-color="#341d0d"/>
    </linearGradient>
    <linearGradient id="stile" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0" stop-color="#2a160a"/><stop offset=".1" stop-color="#5e381c"/><stop offset=".16" stop-color="#8a5a33"/>
      <stop offset=".5" stop-color="#6c4323"/><stop offset=".84" stop-color="#5e381c"/><stop offset="1" stop-color="#2a160a"/>
    </linearGradient>
    <linearGradient id="crown" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#1e1008"/><stop offset=".18" stop-color="#5a3519"/><stop offset=".3" stop-color="#a77648"/>
      <stop offset=".42" stop-color="#5a3519"/><stop offset=".55" stop-color="#7a4e2c"/><stop offset=".7" stop-color="#b58352"/>
      <stop offset=".82" stop-color="#5a3519"/><stop offset="1" stop-color="#2a160a"/>
    </linearGradient>
    <linearGradient id="brass" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#fbe6ad"/><stop offset=".4" stop-color="#d1a352"/><stop offset="1" stop-color="#7a5620"/>
    </linearGradient>
    <linearGradient id="plinth" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#4a2a14"/><stop offset="1" stop-color="#2a160a"/>
    </linearGradient>
  </defs>

  <rect width="${W}" height="${H}" fill="#5a3519"/>

  ${BAYS.map(([x1, x2]) => rows.map(({ y1, y2 }) => cubby(x1, x2, y1, y2)).join('')).join('')}

  <!-- shelf boards: front edges -->
  ${SHELF_TOPS.map((top) => `
    <rect x="0" y="${top}" width="${W}" height="${BOARD}" fill="url(#boardFace)"/>
    <rect x="0" y="${top}" width="${W}" height="${BOARD}" filter="url(#grainH)" opacity=".7"/>
    <rect x="0" y="${top}" width="${W}" height="1.5" fill="#f0c48d" opacity=".55"/>`).join('')}

  <!-- stiles between the bays and at the sides -->
  ${[[0, 70], [590, 640], [1160, 1210], [1730, 1800]].map(([x1, x2]) => `
    <rect x="${x1}" y="0" width="${x2 - x1}" height="${H}" fill="url(#stile)"/>
    <rect x="${x1}" y="0" width="${x2 - x1}" height="${H}" filter="url(#grainV)" opacity=".75"/>`).join('')}
  <!-- a thin shadow the stiles cast into the bays -->
  ${BAYS.map(([x1, x2]) => `<rect x="${x1}" y="0" width="5" height="${H}" fill="#000" opacity=".3"/><rect x="${x2 - 5}" y="0" width="5" height="${H}" fill="#000" opacity=".3"/>`).join('')}

  <!-- crown moulding -->
  <rect x="0" y="0" width="${W}" height="${CROWN}" fill="url(#crown)"/>
  <rect x="0" y="0" width="${W}" height="${CROWN}" filter="url(#grainH)" opacity=".35"/>
  <rect x="0" y="${CROWN}" width="${W}" height="14" fill="#000" opacity=".4"/>

  <!-- the plinth with three panels -->
  <rect x="0" y="${SHELF_TOPS[3] + BOARD}" width="${W}" height="${H - SHELF_TOPS[3] - BOARD}" fill="url(#plinth)"/>
  <rect x="0" y="${SHELF_TOPS[3] + BOARD}" width="${W}" height="${H - SHELF_TOPS[3] - BOARD}" filter="url(#grainH)" opacity=".5"/>
  <rect x="0" y="${SHELF_TOPS[3] + BOARD}" width="${W}" height="14" fill="#000" opacity=".35"/>
  ${BAYS.map(([x1, x2]) => `
    <rect x="${x1 + 16}" y="${SHELF_TOPS[3] + BOARD + 24}" width="${x2 - x1 - 32}" height="${H - SHELF_TOPS[3] - BOARD - 40}" rx="2" fill="#000" fill-opacity=".12" stroke="#000" stroke-opacity=".45" stroke-width="3"/>
    <rect x="${x1 + 18}" y="${H - 18}" width="${x2 - x1 - 36}" height="1.5" fill="#e0b07a" opacity=".3"/>
    <rect x="${(x1 + x2) / 2 - 34}" y="${SHELF_TOPS[3] + BOARD + 44}" width="68" height="10" rx="5" fill="url(#brass)"/>`).join('')}
</svg>
</div></body></html>`;

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: W, height: H } });
  await page.setContent(html);
  const png = path.join(os.tmpdir(), 'library-shelf.png');
  await page.locator('.scene').screenshot({ path: png });
  await browser.close();
  const out = path.join(__dirname, '..', 'public', 'images', 'shelves', 'wall-shelf.webp');
  execFileSync('python3', ['-c', `from PIL import Image; Image.open(${JSON.stringify(png)}).convert('RGB').save(${JSON.stringify(out)}, quality=84, method=6)`]);
  console.log('saved', out);
})();

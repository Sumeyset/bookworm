// Drawing on the pages of a book: pen, highlighter (marker) and eraser.
//
// The ink layer is one canvas over the reading stage. Where a stroke "lives" is decided by an adapter
// supplied by the reader, so the same code works for:
//   - the original PDF pages  ("pdf:12": points relative to the page),
//   - the reflowed book view   ("book:4821": points next to a word, in units of the text size, so ink
//                               follows its word when the text is resized),
//   - EPUB pages               ("epub:<cfi>": points relative to the page).
//
// adapter = {
//   begin(x, y)        → { key, toLocal(x, y) → [a, b], scale, clip? } or null when (x, y) is not on a page
//   project(key)       → { toClient(a, b) → [x, y], scale, clip? } or null when that page isn't showing
//   tone()             → 'light' | 'dark'
// }
// Strokes are saved through `urls` (index/store/destroy/clear) and are private to the reader.

const PALETTE = ['#1f1a17', '#b91c1c', '#1d4ed8', '#15803d', '#facc15', '#f472b6'];
const SIZES = {
    pen: { fine: 1.4, medium: 2.4, bold: 4.2 },
    marker: { fine: 12, medium: 18, bold: 26 },
};
const ERASER_RADIUS = 12;
const MAX_POINTS = 2000;
const PREFS_KEY = 'bookworm-ink';

const loadPrefs = () => {
    try {
        return { tool: 'pen', color: PALETTE[1], size: 'medium', ...JSON.parse(localStorage.getItem(PREFS_KEY) || '{}') };
    } catch {
        return { tool: 'pen', color: PALETTE[1], size: 'medium' };
    }
};

function distanceToSegment(px, py, ax, ay, bx, by) {
    const dx = bx - ax;
    const dy = by - ay;
    const length = dx * dx + dy * dy;
    const t = length ? Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / length)) : 0;
    return Math.hypot(px - (ax + t * dx), py - (ay + t * dy));
}

export function createInkLayer({ stage, toolbar, toggle, adapter, urls, csrfToken, announce, onModeChange }) {
    const canvas = document.createElement('canvas');
    canvas.className = 'reader-ink';
    canvas.setAttribute('aria-hidden', 'true');
    stage.append(canvas);
    const context = canvas.getContext('2d');

    let drawings = []; // { id, page_key, stroke, pending? }
    let active = false;
    let current = null; // the stroke being drawn
    let erasing = null;
    let prefs = loadPrefs();
    const undoStack = [];
    let tempId = -1;

    /* ---------------- server ---------------- */

    async function request(url, method = 'GET', body = null) {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
            body: body ? JSON.stringify(body) : null,
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(payload.message || 'Your drawing could not be saved.');
        return payload;
    }

    async function load() {
        try {
            drawings = await request(urls.index);
            redraw();
        } catch {
            // Drawing still works; earlier ink just isn't shown.
        }
    }

    function save(drawing) {
        drawing.pending = request(urls.store, 'POST', { page_key: drawing.page_key, stroke: drawing.stroke })
            .then((saved) => {
                drawing.id = saved.id;
                return saved.id;
            })
            .catch((error) => {
                drawings = drawings.filter((entry) => entry !== drawing);
                redraw();
                announce?.(error.message, true);
                return null;
            })
            .finally(() => { drawing.pending = null; });
        return drawing.pending;
    }

    async function remove(list) {
        const ids = [];
        for (const drawing of list) {
            const id = drawing.pending ? await drawing.pending : drawing.id;
            if (id && id > 0) ids.push(id);
        }
        if (!ids.length) return;
        try {
            if (ids.length === 1) await request(urls.destroy.replace('__DRAWING__', String(ids[0])), 'DELETE');
            else await request(urls.clear, 'POST', { ids });
        } catch (error) {
            announce?.(error.message, true);
        }
    }

    /* ---------------- drawing ---------------- */

    function resize() {
        const rect = stage.getBoundingClientRect();
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const width = Math.round(rect.width * ratio);
        const height = Math.round(rect.height * ratio);
        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }
        context.setTransform(ratio, 0, 0, ratio, -rect.left * ratio, -rect.top * ratio);
        return rect;
    }

    const displayColor = (color) => (adapter.tone() === 'dark' && color === PALETTE[0] ? '#efe6da' : color);

    function paintStroke(stroke, projection) {
        const points = stroke.points.map(([a, b, pressure]) => [...projection.toClient(a, b), pressure]);
        if (!points.length) return;
        const width = stroke.width * projection.scale;

        context.save();
        if (projection.clip) {
            const { left, top, width: clipWidth, height } = projection.clip;
            context.beginPath();
            context.rect(left, top, clipWidth, height);
            context.clip();
        }
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = displayColor(stroke.color);
        context.fillStyle = context.strokeStyle;

        if (stroke.tool === 'marker') {
            context.globalAlpha = 0.34;
            context.globalCompositeOperation = adapter.tone() === 'dark' ? 'screen' : 'multiply';
            context.lineWidth = width;
            context.beginPath();
            context.moveTo(points[0][0], points[0][1]);
            if (points.length === 1) context.lineTo(points[0][0] + 0.1, points[0][1]);
            for (let i = 1; i < points.length - 1; i += 1) {
                const mx = (points[i][0] + points[i + 1][0]) / 2;
                const my = (points[i][1] + points[i + 1][1]) / 2;
                context.quadraticCurveTo(points[i][0], points[i][1], mx, my);
            }
            if (points.length > 1) context.lineTo(points.at(-1)[0], points.at(-1)[1]);
            context.stroke();
        } else if (points.length === 1) {
            context.beginPath();
            context.arc(points[0][0], points[0][1], width * (0.5 + points[0][2]) / 2, 0, Math.PI * 2);
            context.fill();
        } else {
            // A pen gets thinner and thicker with pressure (Apple Pencil, styluses), like real ink.
            for (let i = 1; i < points.length; i += 1) {
                const [x0, y0, p0] = points[i - 1];
                const [x1, y1, p1] = points[i];
                const previous = points[i - 2];
                context.lineWidth = width * (0.5 + (p0 + p1) / 2);
                context.beginPath();
                if (previous) {
                    context.moveTo((previous[0] + x0) / 2, (previous[1] + y0) / 2);
                    context.quadraticCurveTo(x0, y0, (x0 + x1) / 2, (y0 + y1) / 2);
                } else {
                    context.moveTo(x0, y0);
                    context.lineTo((x0 + x1) / 2, (y0 + y1) / 2);
                }
                context.stroke();
            }
            const [lx, ly] = points.at(-1);
            const [px, py] = points.at(-2);
            context.lineWidth = width * (0.5 + points.at(-1)[2]);
            context.beginPath();
            context.moveTo((px + lx) / 2, (py + ly) / 2);
            context.lineTo(lx, ly);
            context.stroke();
        }
        context.restore();
    }

    function visible() {
        const cache = new Map();
        const list = [];
        for (const drawing of drawings) {
            if (!cache.has(drawing.page_key)) cache.set(drawing.page_key, adapter.project(drawing.page_key));
            const projection = cache.get(drawing.page_key);
            if (projection) list.push({ drawing, projection });
        }
        return list;
    }

    function redraw() {
        const rect = resize();
        context.clearRect(rect.left, rect.top, rect.width, rect.height);
        if (canvas.dataset.hidden) return;
        for (const { drawing, projection } of visible()) paintStroke(drawing.stroke, projection);
        if (current) paintStroke(current.stroke, current.projection);
    }

    /* ---------------- pointer ---------------- */

    const pressureOf = (event) => (event.pointerType === 'pen' && event.pressure > 0 ? event.pressure : 0.5);

    function eraseAt(x, y) {
        const hits = visible().filter(({ drawing, projection }) => {
            const radius = ERASER_RADIUS + (drawing.stroke.width * projection.scale) / 2;
            const points = drawing.stroke.points.map(([a, b]) => projection.toClient(a, b));
            if (points.length === 1) return Math.hypot(points[0][0] - x, points[0][1] - y) <= radius;
            for (let i = 1; i < points.length; i += 1) {
                if (distanceToSegment(x, y, ...points[i - 1], ...points[i]) <= radius) return true;
            }
            return false;
        }).map(({ drawing }) => drawing);
        if (!hits.length) return;
        drawings = drawings.filter((drawing) => !hits.includes(drawing));
        erasing.push(...hits);
        redraw();
    }

    canvas.addEventListener('pointerdown', (event) => {
        if (!active || (event.pointerType === 'mouse' && event.button !== 0)) return;
        event.preventDefault();
        canvas.setPointerCapture(event.pointerId);

        if (prefs.tool === 'eraser') {
            erasing = [];
            eraseAt(event.clientX, event.clientY);
            return;
        }

        const start = adapter.begin(event.clientX, event.clientY);
        if (!start) return;
        const [a, b] = start.toLocal(event.clientX, event.clientY);
        current = {
            key: start.key,
            toLocal: start.toLocal,
            projection: adapter.project(start.key) || { toClient: () => [event.clientX, event.clientY], scale: start.scale },
            last: [event.clientX, event.clientY],
            stroke: {
                tool: prefs.tool,
                color: prefs.color,
                width: SIZES[prefs.tool][prefs.size] / start.scale,
                points: [[a, b, pressureOf(event)]],
            },
        };
        redraw();
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!active) return;
        if (erasing) {
            for (const sample of event.getCoalescedEvents?.() || [event]) eraseAt(sample.clientX, sample.clientY);
            return;
        }
        if (!current) return;
        for (const sample of event.getCoalescedEvents?.() || [event]) {
            const x = sample.clientX;
            const y = sample.clientY;
            if (Math.hypot(x - current.last[0], y - current.last[1]) < 1.5) continue;
            if (current.stroke.points.length >= MAX_POINTS) break;
            current.last = [x, y];
            const [a, b] = current.toLocal(x, y);
            current.stroke.points.push([a, b, pressureOf(sample)]);
        }
        redraw();
    });

    const round = (value) => Math.round(value * 10000) / 10000;

    function endStroke() {
        if (erasing) {
            if (erasing.length) {
                undoStack.push({ type: 'erase', drawings: erasing });
                remove(erasing);
            }
            erasing = null;
            return;
        }
        if (!current) return;
        const drawing = {
            id: tempId--,
            page_key: current.key,
            stroke: {
                ...current.stroke,
                width: round(current.stroke.width),
                points: current.stroke.points.map(([a, b, p]) => [round(a), round(b), Math.round(p * 100) / 100]),
            },
        };
        current = null;
        drawings.push(drawing);
        undoStack.push({ type: 'add', drawing });
        save(drawing);
        redraw();
    }

    canvas.addEventListener('pointerup', endStroke);
    canvas.addEventListener('pointercancel', endStroke);

    /* ---------------- toolbar ---------------- */

    function undo() {
        const action = undoStack.pop();
        if (!action) return;
        if (action.type === 'add') {
            drawings = drawings.filter((drawing) => drawing !== action.drawing);
            remove([action.drawing]);
        } else {
            action.drawings.forEach((drawing) => {
                const copy = { id: tempId--, page_key: drawing.page_key, stroke: drawing.stroke };
                drawings.push(copy);
                save(copy);
            });
        }
        redraw();
    }

    function clearPage() {
        const shown = visible().map(({ drawing }) => drawing);
        if (!shown.length) return;
        if (!window.confirm(toolbar.dataset.clearConfirm || 'Erase all the ink on these pages?')) return;
        drawings = drawings.filter((drawing) => !shown.includes(drawing));
        undoStack.push({ type: 'erase', drawings: shown });
        remove(shown);
        redraw();
    }

    function storePrefs() {
        try {
            localStorage.setItem(PREFS_KEY, JSON.stringify(prefs));
        } catch {
            // Fine: the choice just isn't remembered.
        }
    }

    function syncToolbar() {
        toolbar.querySelectorAll('[data-ink-tool]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.inkTool === prefs.tool));
        });
        toolbar.querySelectorAll('[data-ink-color]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.inkColor === prefs.color));
        });
        toolbar.querySelectorAll('[data-ink-size]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.inkSize === prefs.size));
        });
        canvas.dataset.tool = prefs.tool;
    }

    toolbar.querySelectorAll('[data-ink-tool]').forEach((button) => button.addEventListener('click', () => {
        prefs.tool = button.dataset.inkTool;
        // A highlighter feels right in yellow; a pen in a darker ink.
        if (prefs.tool === 'marker' && !['#facc15', '#f472b6', '#15803d', '#1d4ed8'].includes(prefs.color)) prefs.color = '#facc15';
        if (prefs.tool === 'pen' && ['#facc15', '#f472b6'].includes(prefs.color)) prefs.color = PALETTE[1];
        storePrefs();
        syncToolbar();
    }));
    toolbar.querySelectorAll('[data-ink-color]').forEach((button) => button.addEventListener('click', () => {
        prefs.color = button.dataset.inkColor;
        if (prefs.tool === 'eraser') prefs.tool = 'pen';
        storePrefs();
        syncToolbar();
    }));
    toolbar.querySelectorAll('[data-ink-size]').forEach((button) => button.addEventListener('click', () => {
        prefs.size = button.dataset.inkSize;
        storePrefs();
        syncToolbar();
    }));
    toolbar.querySelector('[data-ink-undo]')?.addEventListener('click', undo);
    toolbar.querySelector('[data-ink-clear]')?.addEventListener('click', clearPage);
    toolbar.querySelector('[data-ink-done]')?.addEventListener('click', () => setActive(false));
    toggle?.addEventListener('click', () => setActive(!active));

    document.addEventListener('keydown', (event) => {
        if (!active) return;
        if (event.key === 'Escape') {
            setActive(false);
        } else if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z') {
            event.preventDefault();
            undo();
        }
    });

    function setActive(value) {
        active = value;
        canvas.classList.toggle('is-active', active);
        toolbar.hidden = !active;
        toggle?.setAttribute('aria-pressed', String(active));
        stage.classList.toggle('is-inking', active);
        if (active) window.getSelection()?.removeAllRanges();
        onModeChange?.(active);
        redraw();
    }

    syncToolbar();
    load();
    new ResizeObserver(() => redraw()).observe(stage);

    return {
        redraw,
        isActive: () => active,
        setActive,
        // Hide the ink while a page is turning, and bring it back after.
        hide(value) {
            if (value) canvas.dataset.hidden = '1';
            else delete canvas.dataset.hidden;
            redraw();
        },
    };
}

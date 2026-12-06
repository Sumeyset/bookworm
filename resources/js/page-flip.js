// A paper page turning around the spine, like a real book.
//
// The reader gives us pictures of the pages involved (plain DOM elements), and where they sit:
//
//   spread (two facing pages), turning forward:
//     under = the old left page (stays until the leaf lands on it)
//     leaf  = front: the old right page, back: the new left page; it turns from right to left
//     the new right page is the real page underneath
//   spread, turning back: mirrored.
//   single page: the old page lifts away to the left (forward), or the earlier page comes
//     back from the left over the current one (back).
//
// flip.start(...) returns a controller whose progress (0 → 1) can follow a finger or be animated.

const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
const easeOut = (t) => 1 - (1 - t) ** 3;

export function createPageFlip(container) {
    let running = null;

    function place(element, frame) {
        Object.assign(element.style, {
            left: `${frame.left}px`,
            top: `${frame.top}px`,
            width: `${frame.width}px`,
            height: `${frame.height}px`,
        });
    }

    function face(content, side) {
        const element = document.createElement('div');
        element.className = `reader-flip__face reader-flip__face--${side}`;
        if (content) element.append(content);
        const shade = document.createElement('div');
        shade.className = 'reader-flip__shade';
        element.append(shade);
        return element;
    }

    /**
     * mode: 'spread' | 'single'; dir: 1 (forward) | -1 (back)
     * page: { left, top, width, height } of the whole paper (both pages for a spread), relative to the container
     */
    function start({ mode, dir, page, under, front, back, onEnd }) {
        if (running) running.finish(true, true);

        const root = document.createElement('div');
        root.className = `reader-flip reader-flip--${mode} reader-flip--${dir > 0 ? 'next' : 'prev'}`;
        const half = mode === 'spread' ? page.width / 2 : page.width;
        const spine = page.left + page.width / 2;

        // Where the leaf and the page it uncovers sit.
        let leafFrame;
        let underFrame = null;
        if (mode === 'spread') {
            leafFrame = { ...page, left: dir > 0 ? spine : page.left, width: half };
            if (under) underFrame = { ...page, left: dir > 0 ? page.left : spine, width: half };
        } else {
            leafFrame = { ...page };
            if (under) underFrame = { ...page };
        }

        if (under) {
            const underElement = document.createElement('div');
            underElement.className = 'reader-flip__under';
            place(underElement, underFrame);
            underElement.append(under);
            root.append(underElement);
        }

        const shadow = document.createElement('div');
        shadow.className = 'reader-flip__shadow';
        root.append(shadow);

        const leaf = document.createElement('div');
        leaf.className = 'reader-flip__leaf';
        place(leaf, leafFrame);
        // The leaf hinges on the spine: its left edge when turning forward, its right edge when going back.
        const hingeLeft = mode === 'single' || dir > 0;
        leaf.style.transformOrigin = hingeLeft ? 'left center' : 'right center';
        const frontFace = face(front, 'front');
        const backFace = face(back, 'back');
        leaf.append(frontFace, backFace);
        root.append(leaf);
        container.append(root);

        const frontShade = frontFace.querySelector('.reader-flip__shade');
        const backShade = backFace.querySelector('.reader-flip__shade');
        let progress = 0;
        let frame = null;
        let done = false;

        function render(p) {
            progress = Math.max(0, Math.min(1, p));
            // Single-page "back" turns run the other way: the page arrives from the left.
            const turned = mode === 'single' && dir < 0 ? 1 - progress : progress;
            const angle = turned * 180;
            const radians = (angle * Math.PI) / 180;
            const lift = Math.sin(radians);
            const signed = hingeLeft ? -angle : angle;
            // A little bow in the paper while it's in the air.
            leaf.style.transform = `rotateY(${signed}deg) scaleY(${1 + lift * 0.015})`;

            frontShade.style.opacity = String(Math.min(0.55, lift * 0.5 + (angle > 90 ? 0.2 : 0)));
            backShade.style.opacity = String(Math.min(0.55, lift * 0.45));
            frontShade.style.background = `linear-gradient(${hingeLeft ? 90 : 270}deg, rgb(0 0 0 / 22%), rgb(0 0 0 / 0%) 35%, rgb(255 255 255 / ${lift * 18}%) ${55 + (1 - turned) * 30}%, rgb(0 0 0 / 30%))`;
            backShade.style.background = `linear-gradient(${hingeLeft ? 270 : 90}deg, rgb(0 0 0 / 26%), rgb(0 0 0 / 0%) 40%, rgb(255 255 255 / ${lift * 14}%) 70%, rgb(0 0 0 / 22%))`;

            if (mode === 'single') {
                // Past the edge-on point the page leaves the book: fade it, as if it slid off the desk.
                leaf.style.opacity = String(turned < 0.5 ? 1 : Math.max(0, 1 - (turned - 0.5) / 0.45));
            }

            // The shadow the lifted page casts on the paper beneath it.
            const edge = Math.cos(radians) * leafFrame.width; // distance of the free edge from the hinge
            const hingeX = hingeLeft ? leafFrame.left : leafFrame.left + leafFrame.width;
            const edgeX = hingeLeft ? hingeX + edge : hingeX - edge;
            const shadowWidth = Math.max(18, Math.min(70, leafFrame.width * 0.18)) * (0.4 + lift);
            const towardsRight = (edge >= 0) === hingeLeft;
            Object.assign(shadow.style, {
                top: `${page.top}px`,
                height: `${page.height}px`,
                width: `${shadowWidth}px`,
                left: `${towardsRight ? edgeX : edgeX - shadowWidth}px`,
                opacity: String(lift * 0.85),
                background: `linear-gradient(${towardsRight ? 90 : 270}deg, rgb(0 0 0 / 28%), rgb(0 0 0 / 0%))`,
            });
        }

        function cleanup(completed) {
            if (done) return;
            done = true;
            window.cancelAnimationFrame(frame);
            root.remove();
            if (running === controller) running = null;
            onEnd?.(completed);
        }

        function animateTo(target, duration, easing = ease) {
            window.cancelAnimationFrame(frame);
            const from = progress;
            const startedAt = performance.now();
            return new Promise((resolve) => {
                const step = (now) => {
                    const t = Math.min(1, (now - startedAt) / Math.max(1, duration));
                    render(from + (target - from) * easing(t));
                    if (t < 1) frame = window.requestAnimationFrame(step);
                    else resolve();
                };
                frame = window.requestAnimationFrame(step);
            });
        }

        const controller = {
            get progress() {
                return progress;
            },
            set(p) {
                window.cancelAnimationFrame(frame);
                render(p);
            },
            /** Animate the whole turn (keys, buttons, taps). */
            async play(duration = 620) {
                await animateTo(1, duration);
                cleanup(true);
            },
            /** Let go of a dragged page: finish the turn or drop it back. */
            async release(complete) {
                const remaining = complete ? 1 - progress : progress;
                await animateTo(complete ? 1 : 0, 140 + remaining * 420, easeOut);
                cleanup(complete);
            },
            finish(complete = true, immediately = false) {
                if (immediately) cleanup(complete);
                else controller.release(complete);
            },
            hingeLeft,
            leafWidth: leafFrame.width,
            hingeX: hingeLeft ? leafFrame.left : leafFrame.left + leafFrame.width,
        };

        render(0);
        running = controller;
        return controller;
    }

    return {
        start,
        busy: () => Boolean(running),
        finishNow() {
            running?.finish(true, true);
        },
    };
}

/** A soft paper rustle, made on the fly (no sound file to download). */
let audioContext = null;
export function playPageSound() {
    try {
        audioContext ||= new (window.AudioContext || window.webkitAudioContext)();
        const duration = 0.32;
        const buffer = audioContext.createBuffer(1, Math.floor(audioContext.sampleRate * duration), audioContext.sampleRate);
        const data = buffer.getChannelData(0);
        for (let i = 0; i < data.length; i += 1) {
            const t = i / data.length;
            // Noise with a quick swell and a crinkly tail.
            const envelope = Math.sin(Math.PI * Math.min(1, t * 1.6)) ** 2 * (1 - t) ** 1.5;
            data[i] = (Math.random() * 2 - 1) * envelope * (0.6 + 0.4 * Math.random());
        }
        const source = audioContext.createBufferSource();
        source.buffer = buffer;
        const filter = audioContext.createBiquadFilter();
        filter.type = 'bandpass';
        filter.frequency.value = 2400;
        filter.Q.value = 0.7;
        const gain = audioContext.createGain();
        gain.gain.value = 0.18;
        source.connect(filter).connect(gain).connect(audioContext.destination);
        source.start();
    } catch {
        // No sound: that's fine.
    }
}

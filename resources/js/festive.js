// The Christmas season dress-up (see resources/views/layouts/partials/festive.blade.php):
// ticking "Christmas only" countdowns, a banner readers can close, and a switch for the snow.
// What a reader chose is remembered in this browser only.

const remember = (key, value) => {
    try {
        value === null ? localStorage.removeItem(key) : localStorage.setItem(key, value);
    } catch (e) {}
};
const recall = (key) => {
    try {
        return localStorage.getItem(key);
    } catch (e) {
        return null;
    }
};

const pad = (n) => String(n).padStart(2, '0');

function tick() {
    const now = Date.now() / 1000;
    document.querySelectorAll('[data-countdown]').forEach((el) => {
        const left = Math.max(0, Math.floor(Number(el.dataset.countdown) - now));
        const days = Math.floor(left / 86400);
        const rest = left % 86400;
        const clock = `${pad(Math.floor(rest / 3600))}:${pad(Math.floor((rest % 3600) / 60))}:${pad(rest % 60)}`;
        el.textContent = `${(el.dataset.day || ':count d').replace(':count', days)} ${clock}`;
    });
}

function init() {
    if (document.querySelector('[data-countdown]')) {
        tick();
        setInterval(tick, 1000);
    }

    const banner = document.querySelector('[data-festive-banner]');
    if (banner) {
        const key = `bookworm-festive-banner-${banner.dataset.festiveBanner}`;
        banner.hidden = recall(key) === 'closed';
        banner.querySelector('[data-festive-close]')?.addEventListener('click', () => {
            banner.hidden = true;
            remember(key, 'closed');
        });
    }

    const root = document.documentElement;
    document.querySelectorAll('[data-snow-toggle]').forEach((button) => {
        const label = () => {
            const off = root.classList.contains('no-snow');
            button.textContent = off ? button.dataset.on : button.dataset.off;
            button.setAttribute('aria-pressed', off ? 'false' : 'true');
        };
        label();
        button.addEventListener('click', () => {
            const off = !root.classList.contains('no-snow');
            root.classList.toggle('no-snow', off);
            remember('bookworm-snow', off ? 'off' : null);
            label();
        });
    });
}

document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', init) : init();

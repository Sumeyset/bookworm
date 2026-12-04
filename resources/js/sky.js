// What the sky looks like for this visitor right now: the season and the time of day
// (dawn, day, dusk, night), worked out from real sunrise and sunset where they live.
// No location permission needed: the browser's time zone tells us the nearest big city.
// Sun position formulas: the standard NOAA/SunCalc approximations (accurate to a few minutes).
import places from './timezone-places.json';

const rad = Math.PI / 180;
const DAY_MS = 86400000;
const J1970 = 2440588;
const J2000 = 2451545;
const J0 = 0.0009;
const tilt = rad * 23.4397;

const toDays = (date) => date.valueOf() / DAY_MS - 0.5 + J1970 - J2000;
const fromJulian = (j) => new Date((j + 0.5 - J1970) * DAY_MS);
const meanAnomaly = (d) => rad * (357.5291 + 0.98560028 * d);
const eclipticLongitude = (M) => M + rad * (1.9148 * Math.sin(M) + 0.02 * Math.sin(2 * M) + 0.0003 * Math.sin(3 * M)) + rad * 102.9372 + Math.PI;
const transit = (ds, M, L) => J2000 + ds + 0.0053 * Math.sin(M) - 0.0069 * Math.sin(2 * L);

const SAVED_PLACE = 'bookworm-sky-place';

/** Where the visitor is: a place they shared (kept on this device only), else their time zone's main city. */
export function placeOfVisitor() {
    try {
        const saved = JSON.parse(localStorage.getItem(SAVED_PLACE) || 'null');
        if (saved && Number.isFinite(saved.lat) && Number.isFinite(saved.lon)) {
            return { lat: saved.lat, lon: saved.lon, zone: 'location you shared' };
        }
    } catch {
        // storage blocked
    }
    let zone = '';
    try {
        zone = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    } catch {
        // very old browser
    }
    if (places[zone]) {
        const [lat, lon] = places[zone];
        return { lat, lon, zone };
    }
    // Unknown zone: guess the longitude from the clock's offset, and a middle northern latitude.
    return { lat: 40, lon: -new Date().getTimezoneOffset() / 4, zone };
}

/**
 * Ask the browser for the visitor's location once, for the sky only.
 * Rounded to about 10 km and kept on this device; never sent to Bookworm.
 */
export function useMyLocation() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('unsupported'));
            return;
        }
        navigator.geolocation.getCurrentPosition((position) => {
            const place = { lat: Math.round(position.coords.latitude * 10) / 10, lon: Math.round(position.coords.longitude * 10) / 10 };
            try {
                localStorage.setItem(SAVED_PLACE, JSON.stringify(place));
            } catch {
                // storage blocked: use it for this visit only
            }
            resolve(place);
        }, reject, { maximumAge: 24 * 3600 * 1000, timeout: 15000 });
    });
}

/** Sunrise and sunset for a day and place; null on polar days and nights. */
export function sunTimes(date, lat, lon) {
    const lw = rad * -lon;
    const phi = rad * lat;
    const d = toDays(date);
    const n = Math.round(d - J0 - lw / (2 * Math.PI));
    const ds = J0 + lw / (2 * Math.PI) + n;
    const M = meanAnomaly(ds);
    const L = eclipticLongitude(M);
    const dec = Math.asin(Math.sin(tilt) * Math.sin(L));
    const noon = transit(ds, M, L);
    const cosH = (Math.sin(rad * -0.833) - Math.sin(phi) * Math.sin(dec)) / (Math.cos(phi) * Math.cos(dec));
    if (cosH > 1) return { polar: 'night' };
    if (cosH < -1) return { polar: 'day' };
    const w = Math.acos(cosH);
    const set = transit(J0 + (w + lw) / (2 * Math.PI) + n, M, L);
    return { rise: fromJulian(noon - (set - noon)), set: fromJulian(set) };
}

const SEASONS_NORTH = ['winter', 'winter', 'spring', 'spring', 'spring', 'summer', 'summer', 'summer', 'autumn', 'autumn', 'autumn', 'winter'];

/** { season, part } for right now (or a given moment) where the visitor is. */
export function skyNow(now = new Date(), place = placeOfVisitor()) {
    const month = now.getMonth();
    const season = SEASONS_NORTH[place.lat < 0 ? (month + 6) % 12 : month];

    let part;
    const sun = sunTimes(now, place.lat, place.lon);
    if (sun.polar) {
        part = sun.polar;
    } else {
        const t = now.valueOf();
        const min = 60000;
        const rise = sun.rise.valueOf();
        const set = sun.set.valueOf();
        // Twilight: the sky starts to glow well before sunrise and keeps glowing after sunset.
        if (t < rise - 75 * min) part = 'night';
        else if (t < rise + 60 * min) part = 'dawn';
        else if (t < set - 60 * min) part = 'day';
        else if (t < set + 75 * min) part = 'dusk';
        else part = 'night';
    }

    return { season, part, place };
}

/** Add ?sky to the address to see how the window decides (for checking what the browser reports). */
export function showSkyDebug(note = '') {
    if (!new URLSearchParams(window.location.search).has('sky') || document.querySelector('[data-sky-debug]')) return;
    const now = new Date();
    const place = placeOfVisitor();
    const sun = sunTimes(now, place.lat, place.lon);
    const sky = skyNow(now, place);
    const time = (d) => d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const panel = document.createElement('pre');
    panel.dataset.skyDebug = '';
    panel.style.cssText = 'position:fixed;left:12px;bottom:12px;z-index:9999;max-width:calc(100vw - 24px);margin:0;padding:12px 14px;border-radius:12px;background:#2a1a1d;color:#fff8ef;font:12px/1.6 ui-monospace,monospace;white-space:pre-wrap;box-shadow:0 10px 30px rgba(0,0,0,.35)';
    panel.textContent = [
        `Time zone / place:  ${place.zone || '(none reported)'}`,
        `Browser clock:     ${now.toString()}`,
        `Place used:        ${place.lat}, ${place.lon}${place.zone && place.lat === 40 ? ' (guessed)' : ''}`,
        sun.polar ? `Sun:               polar ${sun.polar}` : `Sunrise / sunset:  ${time(sun.rise)} / ${time(sun.set)}`,
        `Window shows:      ${sky.season} · ${sky.part}`,
        note,
    ].filter(Boolean).join('\n');
    document.body.append(panel);
}

/** The window-view file for this element: a 640px version when it is shown small (most phones). */
export function viewFile(season, part, element) {
    const shown = (element?.getBoundingClientRect().width || 0) * (window.devicePixelRatio || 1);

    return `${season}-${part}${shown && shown <= 640 ? '-sm' : ''}.webp`;
}

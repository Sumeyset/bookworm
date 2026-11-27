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

/** Where the visitor is, roughly: their time zone's main city. */
export function placeOfVisitor() {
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

<div align="center">

<img src="public/images/brand/bookworm-logo.png" alt="Bookworm" width="320">

### A cozy home for your reading life

Shelves that grow with the seasons, a reader for your own books, book clubs, live reading rooms,
and **Barnaby**, a bookish AI friend. No ads, ever.

[![Tests](https://github.com/Sumeyset/bookworm/actions/workflows/tests.yml/badge.svg)](https://github.com/Sumeyset/bookworm/actions/workflows/tests.yml)
![Laravel 12](https://img.shields.io/badge/Laravel-12-800020?logo=laravel&logoColor=white)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-800020?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind-3-800020?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3-800020?logo=alpinedotjs&logoColor=white)
![Languages](https://img.shields.io/badge/languages-EN%20·%20AZ%20·%20TR%20·%20RU-800020)
![License: MIT](https://img.shields.io/badge/license-MIT-800020)

[Features](#features) · [Screenshots](#screenshots) · [Quick start](#quick-start) · [Configuration](#configuration) · [Deploy](DEPLOY.md) · [Business plan](BUSINESS.md) · [Security](SECURITY.md)

<br>

<img src="docs/screenshots/landing.webp" alt="Bookworm landing page" width="900">

</div>

---

## Why Bookworm?

Most reading apps are either a spreadsheet of books or a social network with books in it.
Bookworm tries to feel like a **personal library you want to spend time in**: your shelf sits in a window
whose sky follows your real sunrise, sunset and season, every book you finish earns acorns for decorating it,
and the community features (clubs, reading rooms, buddy reads) are built around actually reading.

It is also built to be **fair**: no ads, an export of everything at any time, a written reason and an appeal for
every suspension, and a one-click cancel for Pro.

## Features

<table>
<tr>
<td width="50%" valign="top">

### 📚 Your library
- Search millions of books from Open Library, or **add any book yourself**
- Shelves: *Want to read · Reading · Read · Did not finish*, plus custom shelves
- Progress for **paper, e-book and audiobook** (pages or minutes)
- Ratings, reviews, quotes, private notes
- Import from Goodreads, StoryGraph or LibraryThing; export everything

</td>
<td width="50%" valign="top">

### 🪟 The window nook
- Four shelf styles: window nook, living tree, Christmas tree, wooden wall
- The sky follows **your local time, sunrise and sunset**
- Seasons change through the year, southern hemisphere included
- Acorns from reading buy decorations in the **Tree shop**
- Streaks with freezes and gentle reminders

</td>
</tr>
<tr>
<td valign="top">

### 📖 The reader
- Read your own **PDF and EPUB** files in the browser
- Two-page spreads, themes, bookmarks, highlights
- Your place is saved and synced to your progress

</td>
<td valign="top">

### 🤝 Community
- Feed with filters (*About books / Quotes*) and muted words
- **Book clubs**, **live reading rooms** and **buddy reads**
- Direct messages with voice notes, files and *unsend*
- Followers, reading challenges, report and block everywhere

</td>
</tr>
<tr>
<td valign="top">

### 🐛 Barnaby, the AI friend
- Ask about any book, without spoilers unless you want them
- Weekly personal picks based on your shelves
- Runs on Gemini or Groq (free tiers work)

</td>
<td valign="top">

### ✦ Bookworm Pro
- Full **Reading insights**: pace, habits, authors, year vs year
- 10 GB for your own books, more Barnaby, more streak freezes
- Paddle (works from Azerbaijan, handles VAT) or Stripe
- 7-day trial, cancel or resume inside the app

</td>
</tr>
</table>

**Also:** an installable PWA with push notifications · dark mode · four languages (English, Azərbaycan,
Türkçe, Русский) · a help desk · an admin dashboard with moderation, server health and a bookshop/affiliate manager ·
nightly database and file backups.

## Screenshots

<div align="center">

<img src="docs/screenshots/shelf.webp" alt="The window nook shelf at night in winter" width="900">
<br><sub>The window nook: the sky, the season and the decorations are all yours</sub>

<br><br>

<table>
<tr>
<td><img src="docs/screenshots/book.webp" alt="A book page"><br><sub align="center">Book page: shelf, progress and Barnaby</sub></td>
<td><img src="docs/screenshots/reader.webp" alt="The PDF reader"><br><sub>The built-in reader, two-page spread</sub></td>
</tr>
<tr>
<td><img src="docs/screenshots/insights.webp" alt="Reading insights"><br><sub>Reading insights (Pro)</sub></td>
<td><img src="docs/screenshots/shop-dark.webp" alt="The tree shop in dark mode"><br><sub>The tree shop, in dark mode</sub></td>
</tr>
</table>

<img src="docs/screenshots/home-phone.webp" alt="Home on a phone" width="260">
&nbsp;&nbsp;
<img src="docs/screenshots/feed-phone.webp" alt="Feed on a phone" width="260">
<br><sub>Made for phones too, and installable as an app</sub>

</div>

## Tech stack

| Layer | What |
|---|---|
| Backend | **Laravel 12** (PHP 8.2+), Blade, Breeze authentication |
| Frontend | **Tailwind CSS**, **Alpine.js**, **Vite**; pdf.js and epub.js for the reader |
| Book data | Open Library |
| Database | **MySQL / MariaDB** in production, SQLite for development and tests |
| AI | Google Gemini or Groq for Barnaby |
| Payments | Paddle (merchant of record) or Stripe |
| Extras | Web Push (VAPID), S3-compatible backups (e.g. Cloudflare R2) |
| Tests | **Pest**, run on SQLite and MySQL in GitHub Actions |

## Quick start

You need **PHP 8.2+**, **Composer**, **Node 20+** and either SQLite or MySQL.

```bash
git clone https://github.com/Sumeyset/bookworm.git
cd bookworm
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
composer run dev        # starts the web server, queue, logs and Vite together
```

Open <http://localhost:8000>, sign up, then make yourself an admin:

```bash
php artisan bookworm:admin your-username
```

## Configuration

Everything works without keys; each key turns on one extra feature. Put them in `.env` (never commit it).

| Setting | Turns on |
|---|---|
| `GEMINI_API_KEY` / `GROQ_API_KEY` | Barnaby, the AI friend |
| `MAIL_*` | Password resets, sign-in alerts, the weekly email |
| `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` | Push notifications (`php artisan webpush:keys`) |
| `PADDLE_*` or `STRIPE_*` | Bookworm Pro payments (hidden until set) |
| `BACKUP_DISK` + `BACKUP_S3_*` | Off-server copies of the nightly backups |
| `ADMIN_REQUIRES_TWO_FACTOR` | Two-step sign-in for admins (on by default in production) |

The **Server health** card on `/admin` shows which of these are still missing.

## Security

- Two-step sign-in (TOTP authenticator apps), required for admins in production
- New sign-in alerts by email, rate limits on sign-in, search, posts and uploads
- Strict security headers and Content-Security-Policy on every page
- Photo metadata (EXIF / GPS location) is stripped from uploads
- An admin action log, Dependabot, and Composer + npm audits in CI

Found a problem? Please read [SECURITY.md](SECURITY.md) and report it privately.

## Deploying

[DEPLOY.md](DEPLOY.md) is a step-by-step guide for a free **Oracle Cloud "Always Free"** server with nginx, MySQL,
free HTTPS, scheduled jobs and backups. A domain is all you pay for.

## Tests

```bash
php artisan test
```

The suite runs on every push and pull request against **SQLite and MySQL**.

## Project structure

```
app/
  Http/Controllers/   pages, API endpoints, admin
  Models/             Book, Shelf, Club, ReadingRoom, Bookshop, …
  Support/            Pro, ReadingInsights, TwoFactor, Moderation, Storage quota, …
resources/
  views/              Blade pages and components
  js/                 Alpine components, the reader, the sky
  css/                Tailwind and the hand-drawn shelf styles
lang/                 az, tr, ru translations
docs/screenshots/     images for this README
```

## Roadmap

- [ ] Gift Pro to a friend
- [ ] Partner bookshops in Azerbaijan on every book page
- [ ] A plan for schools and libraries with class reading challenges
- [ ] Printable "my year in books" posters

## License

Bookworm is open-source software under the [MIT license](https://opensource.org/licenses/MIT).

<div align="center">
<br>
<img src="public/images/brand/bookworm-mark.png" alt="" width="48">
<br>
<sub>Made with ☕ and too many open tabs in Baku</sub>
</div>

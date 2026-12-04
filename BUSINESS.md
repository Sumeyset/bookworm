# Bookworm — how it earns money

A practical plan. Numbers marked *≈* are estimates to plan with, not promises; check every provider's
current terms before signing up.

---

## 1. The position: "the reading app that respects you"

The biggest Turkish-speaking competitor, **1000Kitap** (1M+ installs), is loved for its community, but its
public complaints keep repeating the same themes:

| What 1000Kitap readers complain about | What Bookworm does instead |
|---|---|
| Password-reset codes never arrive; locked out | Sign in with **username or email**; reset page explains spam folders; **Help** form works when signed out |
| Accounts suspended or deleted with no explanation; years of quotes lost | Every suspension has a **written reason**, an **email**, and an **appeal** form; readers can **download everything** any time |
| Support never answers | **Help inbox** in the admin dashboard; replies go out by email and in the app |
| Charged after cancelling | **One-click cancel inside Bookworm**; the Pro page always says *renews on* or *ends on* a date |
| Inappropriate ads | **No ads, ever** — not even for free readers |
| Feed turned into social media | Feed filter: **About books / Quotes**; **muted words** |
| Hate speech in comments | Report & block on everything; muted words; fair, explained moderation |
| Voice messages can't be deleted | **Unsend** any message you sent, voice and files included |
| "It doesn't actually help me read" | Shelves, streaks, the reader, challenges, **Reading insights**, Barnaby |

Their Premium is mostly *"no ads + a supporter badge"* (App Store Turkey: ≈ ₺79.99/month, ₺449.99/year).
Bookworm never shows ads, so Pro has to be worth paying for on its own — that is the plan below.

---

## 2. Money stream 1 — Bookworm Pro (the main one)

**Free stays genuinely complete**: shelves and rooms, tracking, the reader, clubs, reading rooms,
messages, import/export, streaks — and no ads. People only pay for *more*, never to remove pain.

| | Free | Pro |
|---|---|---|
| Reading insights (pace, habits, authors, ratings, year vs year) | preview | full |
| Barnaby questions a day | 40 | 150 |
| Storage for own PDFs/EPUBs | 500 MB | 10 GB |
| Streak freezes you can hold | 2 | 4 |
| Acorns | 1× | 1.25× |
| Pro badge | — | ✦ |

**Pricing to start with:** $2.99/month or **$19.99/year**, with a **7-day free trial**.
Show the yearly plan as "Best value" (it already is on the Pro page).

> Payment fees matter at small prices. A "merchant of record" like Paddle charges ≈ 5% + $0.50 per payment,
> so a $2.99 monthly payment loses ≈ 22% to fees, while a $19.99 yearly one loses ≈ 7.5%.
> Push yearly. Paddle can also set **local prices** (e.g. lower prices in AZN/TRY) — use it.

### Taking payments from Azerbaijan

Stripe generally doesn't onboard businesses registered in Azerbaijan, so Bookworm supports **Paddle**,
which does and also handles VAT/sales tax worldwide and sends receipts. Setup:

1. Sign up at paddle.com (start in the **sandbox**), verify your identity/business.
2. Create a product "Bookworm Pro" with two prices: monthly and yearly, each with a 7-day trial.
3. Developer tools → create an **API key** and a **client-side token**.
4. Notifications → add a webhook to `https://YOUR-DOMAIN/paddle/webhook` with the **subscription.*** events; copy its secret.
5. Put them in `.env`: `PADDLE_ENV`, `PADDLE_API_KEY`, `PADDLE_CLIENT_TOKEN`, `PADDLE_WEBHOOK_SECRET`,
   `PADDLE_PRICE_MONTHLY`, `PADDLE_PRICE_YEARLY`, and set `PRO_PRICE_*_LABEL` to match your prices.
6. Test the whole flow with Paddle's test cards, then switch `PADDLE_ENV=production` with live keys.

Payouts go to a bank account or Payoneer. (If you ever register a company in a Stripe country, the Stripe
integration is still there; Paddle is used when both are set.)

**Rough expectation:** apps like this convert ≈ 2–5% of active readers to paid. With 5,000 monthly
active readers, 3% on mostly-yearly plans ≈ 150 subscribers ≈ $200–300 a month after fees.
Pro grows with the community, so growth comes first.

---

## 3. Money stream 2 — "Find a copy" (bookshops and affiliates)

Every book page has **Find a copy** links. They go through Bookworm (`/go/…`), which counts the click
(anonymously: shop, book and country only) and forwards the reader. Manage it all in
**Admin → Bookshops**: add shops, paste affiliate codes, choose countries, mark partners.

### Affiliate programs (international readers)

| Program | What it pays (≈, check current terms) | Where to paste it |
|---|---|---|
| **Amazon Associates** (print + Kindle) | ≈ 4.5% on books; Audible trials pay a flat bounty | Amazon shop → *Affiliate code* = your tag (e.g. `yourtag-20`) |
| **Bookshop.org** (US, UK, Spain) | ≈ 10%, supports independent shops | Bookshop.org shop → *Affiliate code* = your affiliate ID |
| **Kobo** (via Rakuten Advertising) | ≈ a few % on ebooks | add a Kobo shop with your Rakuten link |
| **Libro.fm** (audiobooks, supports indies) | ≈ 10% on audiobooks, more on memberships | add a Libro.fm shop |

Amazon usually requires a live website with real content and a few sales within the first months before it
approves an account — apply **after** Bookworm is live with readers. A small note under the links tells
readers that some links earn a commission (legally required in many countries, and honest).

You can't *resell* Amazon's ebooks or audiobooks yourself — they're licensed — so for Amazon/Audible the
relationship is always through their affiliate program.

### Local partners (Azerbaijan first) — the bigger opportunity

Local bookshops (e.g. the **Ali & Nino** chain, with ≈ 10 stores and an online shop at alinino.az; Libraff and
others) gain a lot from readers who are *already deciding what to read next*. What to offer them:

1. **Partner listing** — shown first on every book page for readers in Azerbaijan, with a "Partner" label.
   Add it in Admin → Bookshops (their search page address with `{query}` where the book name goes).
2. **Pay per result** — ask for a referral fee (≈ 5–10% of orders that come from Bookworm, tracked with a
   code or link parameter they give you), *or* a fixed monthly fee for the partner spot.
3. **A reader discount** — a code like `BOOKWORM10` that you show to Bookworm readers; it lets the shop
   measure results and makes readers like the partnership.
4. **Book club sponsorship** — a shop sponsors a monthly club pick (in stock, with a discount) and hosts the
   live **reading room** for it. Clearly labeled "sponsored by".

**The pitch, in one line:** *"Last month N readers in Baku clicked from Bookworm to look for a book — let's
send them to you instead of to Amazon."* The click numbers per shop and per country are on the
Admin → Bookshops page; start partnering once you have a few hundred clicks a month to show.

---

## 4. Later money streams (when the community is bigger)

- **Publisher & author spotlights** — new-release features or author Q&As in reading rooms, always labeled.
- **Gift Pro** — let readers give Pro to a friend (Paddle supports one-off purchases).
- **Schools and libraries** — class/library reading challenges with a teacher/librarian dashboard (a paid plan).
- **Selling ebooks directly** — only with rights from publishers or authors (e.g. local publishers' DRM-free
  EPUBs); the reader and storage already support EPUB.

What we deliberately don't do: ads, selling reader data, dark patterns around cancelling.

---

## 5. Order of work

1. Launch on the Oracle server (`DEPLOY.md`), invite the first readers, keep everything free.
2. Turn on **Paddle** (sandbox → live) once there are ~500 active readers.
3. Apply to **affiliate programs** once the site has real traffic; paste the codes in Admin → Bookshops.
4. At a few hundred clicks a month, **pitch local bookshops** with the numbers from Admin → Bookshops.
5. Watch Admin → Dashboard (signups, active readers, Pro readers) and the Help inbox every week.

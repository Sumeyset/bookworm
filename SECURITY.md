# Security

## Reporting a problem

Found a security issue? Please don't post it publicly. Email the address in
`https://YOUR-DOMAIN/.well-known/security.txt` (it's the site's `MAIL_FROM_ADDRESS`), or use the
Help page, and describe how to reproduce it. We'll reply within a few days.

## What Bookworm does

- **Accounts:** passwords hashed with bcrypt; strong passwords and a breached-password check in production;
  sign-in limited to 5 tries a minute; optional **two-step sign-in** (authenticator app + recovery codes),
  **required for admins** in production; alerts by email and in the app when a new device signs in;
  "sign out other devices"; optional email confirmation for new accounts.
- **Sessions:** encrypted, HttpOnly, SameSite cookies; `SESSION_SECURE_COOKIE=true` on HTTPS;
  sessions end when the password changes.
- **Browser protections:** Content Security Policy (scripts, styles, frames and connections only from
  Bookworm and Paddle), HSTS on HTTPS, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`,
  `Permissions-Policy`.
- **Requests:** CSRF tokens on every form; signed links (unsubscribe); rate limits on search, posting,
  likes, messages, imports, uploads, sign-up, help requests and payments.
- **Uploads:** type and size checked; photos re-saved on the server (no hidden GPS/EXIF data);
  private files (PDFs, EPUBs, message attachments) stored outside the web root and only served to their owner.
- **Privacy:** private accounts, blocking, muted words; full data download; account deletion removes files
  and cancels any subscription first.
- **Moderation:** reports, explained suspensions with appeals, and a log of every admin action.
- **Payments:** handled by Paddle/Stripe (no card data touches Bookworm); webhooks verified by signature
  and processed once.
- **Operations:** dependency audits in CI (`composer audit`, `npm audit`), Dependabot updates,
  nightly database and file backups with optional off-server copies, error overview on the admin dashboard.

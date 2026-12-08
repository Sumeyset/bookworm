# Deploying Bookworm

A step-by-step guide for putting Bookworm on a real server: an **Oracle Cloud "Always Free" Ubuntu server**,
with **MySQL**, **nginx**, free **HTTPS**, and your own domain (or a free DuckDNS name).
Any Ubuntu 22.04/24.04 server works the same way. See `PERFORMANCE.md` for why the settings matter.

---

## 0. Before you start

- An Oracle Cloud account with an **Always Free** VM (shape *VM.Standard.A1.Flex*, image *Ubuntu 24.04*).
- A domain pointing at the server's public IP (an `A` record), or a free name from duckdns.org.
- Your keys ready (never commit them): Gemini/Groq (Barnaby), SMTP login (email), Stripe (Pro, optional).

### Open the web ports (two places on Oracle)

1. **Oracle console** → your instance → *Subnet* → *Security list* → add *Ingress rules* for TCP **80** and **443** from `0.0.0.0/0`.
2. **On the server** (Oracle's Ubuntu images block them in the firewall too):

```bash
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo netfilter-persistent save
```

## 1. Install the software

```bash
sudo apt update && sudo apt -y upgrade
sudo apt -y install nginx mysql-server unzip git certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-gd php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-intl php8.3-bcmath
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node 22 (to build the CSS/JS)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt -y install nodejs
```

Let PHP accept book uploads (PDF/EPUB up to 20 MB):

```bash
sudo sed -i 's/^upload_max_filesize.*/upload_max_filesize = 25M/; s/^post_max_size.*/post_max_size = 30M/' /etc/php/8.3/fpm/php.ini
sudo tee /etc/php/8.3/fpm/conf.d/99-bookworm.ini >/dev/null <<'INI'
; Speed: keep compiled PHP in memory (reloaded on every deploy, see "Updating").
opcache.enable=1
opcache.memory_consumption=192
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
realpath_cache_size=4096K
realpath_cache_ttl=600
; Security: don't announce the PHP version.
expose_php=Off
INI
sudo systemctl restart php8.3-fpm
```

## 1b. Lock down the server

```bash
# Security updates install themselves
sudo apt -y install unattended-upgrades fail2ban
sudo dpkg-reconfigure -plow unattended-upgrades
# fail2ban blocks addresses that keep guessing SSH passwords (works out of the box)
sudo systemctl enable --now fail2ban
# Sign in to the server only with your SSH key (Oracle sets this up), never a password
sudo sed -i 's/^#\?PasswordAuthentication.*/PasswordAuthentication no/; s/^#\?PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sudo systemctl restart ssh
```

Only ports 22 (SSH), 80 and 443 should be open (step 0). MySQL listens on the server itself only — keep it that way.

## 2. Database

```bash
sudo mysql -e "CREATE DATABASE bookworm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bookworm'@'localhost' IDENTIFIED BY 'CHOOSE-A-LONG-PASSWORD';
GRANT ALL ON bookworm.* TO 'bookworm'@'localhost';"
```

## 3. Get the code

```bash
sudo mkdir -p /var/www && sudo chown $USER /var/www && cd /var/www
git clone https://github.com/Sumeyset/bookworm.git && cd bookworm
composer install --no-dev --classmap-authoritative
npm ci && npm run build
cp .env.example .env && php artisan key:generate
```

## 4. Settings (`.env`)

Edit with `nano .env`. The important lines:

```dotenv
APP_NAME=Bookworm
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bookworm
DB_USERNAME=bookworm
DB_PASSWORD=CHOOSE-A-LONG-PASSWORD

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=database      # emails and notifications are sent in the background (see step 6)
LOG_STACK=daily
LOG_LEVEL=info
TRUSTED_PROXIES=cloudflare     # behind Cloudflare's orange cloud; leave empty if nothing sits in front

# Alerts: an email (and optionally a Telegram/Discord/Slack webhook) when something breaks
ALERT_EMAIL=you@example.com
ALERT_WEBHOOK_URL=

# Email (password resets + the weekly email). Free tiers: Brevo, Resend, Mailgun…
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=2525                 # Netcup blocks outgoing 587 and 465; Brevo also listens on 2525
MAIL_USERNAME=your-login
MAIL_PASSWORD=your-smtp-key
MAIL_FROM_ADDRESS="hello@your-domain.com"   # also shown on the Privacy and Terms pages
MAIL_FROM_NAME="Bookworm"
REQUIRE_EMAIL_VERIFICATION=true   # new readers confirm their email (turn on once email works)
SESSION_ENCRYPT=true
ADMIN_REQUIRES_TWO_FACTOR=true   # admins must use two-step sign-in (the default in production)

# Barnaby (at least one)
GEMINI_API_KEY=...
GROQ_API_KEY=...
```

Push notifications: run `php artisan webpush:keys` and paste the two keys it prints into `.env`.

Bookworm Pro (optional): use **Paddle** (works from Azerbaijan and handles VAT) — the step-by-step is in
`BUSINESS.md` → *Taking payments from Azerbaijan*. In short: set the `PADDLE_*` keys and prices in `.env` and add a
webhook to `https://your-domain.com/paddle/webhook` for the `subscription.*` events.
Only if you have a company in a Stripe country: set the `STRIPE_*` keys instead and add a webhook to
`https://your-domain.com/stripe/webhook` for `checkout.session.completed` and `customer.subscription.*`.
Until these are set, Pro stays hidden.

Then:

```bash
php artisan migrate --force
php artisan storage:link
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chown $USER:www-data .env && chmod 640 .env   # your keys: readable by the web server, hidden from everyone else
php artisan bookworm:admin your-username   # after you sign up on the site
```

## 5. nginx and HTTPS

Create `/etc/nginx/sites-available/bookworm` (replace the domain):

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/bookworm/public;
    index index.php;
    client_max_body_size 30M;
    server_tokens off;   # don't announce the nginx version

    # Speed: compress text (pages shrink about 5×).
    gzip on;
    gzip_comp_level 5;
    gzip_min_length 512;
    gzip_vary on;
    gzip_proxied any;
    gzip_types text/css application/javascript application/json image/svg+xml text/plain application/xml application/manifest+json;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    # Built CSS/JS have a fingerprint in their name: browsers may keep them for a year.
    location /build/ { expires 1y; add_header Cache-Control "public, immutable"; access_log off; try_files $uri =404; }
    # Images and fonts change name (or ?v=) when they change.
    location ~* \.(webp|png|jpg|jpeg|svg|ico|woff2?)$ { expires 30d; add_header Cache-Control "public"; access_log off; try_files $uri /index.php?$query_string; }
    location ~ /\.(?!well-known) { deny all; }
}
```

Turn on HTTP/2 for faster loading after certbot has added HTTPS: in the `listen 443 ssl;` line certbot wrote,
change it to `listen 443 ssl http2;` (or add `http2 on;` on nginx 1.25+), then `sudo systemctl reload nginx`.

```bash
sudo ln -s /etc/nginx/sites-available/bookworm /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d your-domain.com     # free HTTPS, renews by itself
```

## 6. Scheduled jobs

```bash
sudo crontab -u www-data -e
```

Add this one line:

```cron
* * * * * cd /var/www/bookworm && php artisan schedule:run >> /dev/null 2>&1
```

It runs streak reminders and freezes, the weekly email (Sunday evening), Barnaby's weekly picks,
cover downloads, the nightly backups (see below), an hourly health check, and the **background queue**
(emails, sign-in alerts and notifications to followers) once a minute.

For a busy site, run the queue all the time instead, so emails go out within a second:

```bash
sudo tee /etc/systemd/system/bookworm-queue.service >/dev/null <<'UNIT'
[Unit]
Description=Bookworm queue worker
After=network.target mysql.service

[Service]
User=www-data
WorkingDirectory=/var/www/bookworm
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always

[Install]
WantedBy=multi-user.target
UNIT
sudo systemctl enable --now bookworm-queue
```

After each update (step 8) run `php artisan queue:restart` so the worker picks up the new code.

## 6b. Cloudflare

If the domain is on Cloudflare with the orange cloud (proxied):

1. **SSL/TLS → Overview → Full (strict).** Never "Flexible": it sends traffic from Cloudflare to your server unencrypted.
2. Keep Certbot's certificate on the server (step 5), or use a free *Cloudflare Origin Certificate* instead.
3. `TRUSTED_PROXIES=cloudflare` in `.env` (then `php artisan optimize`). Without it, every reader looks like
   they come from Cloudflare's address, so rate limits and sign-in alerts would treat everyone as one person.
   Never use `TRUSTED_PROXIES=*` on a server that is reachable directly: anyone could fake their address.
4. Optional, stricter: in the Oracle firewall only allow ports 80/443 from
   [Cloudflare's addresses](https://www.cloudflare.com/ips/).

## 6c. Know when something breaks

- **Alerts.** With `ALERT_EMAIL` set (or without it: every admin gets them), Bookworm emails you when a page
  crashes (the same error at most once per 30 minutes), when the disk is almost full, when no backup ran for
  a day and a half, or when background jobs keep failing. `ALERT_WEBHOOK_URL` also posts them to a chat
  (Discord/Slack webhook URLs work as they are).
- **Uptime.** Add a free monitor at [UptimeRobot](https://uptimerobot.com) or
  [Better Stack](https://betterstack.com) for `https://your-domain.com/up`, every 5 minutes. It tells you
  when the whole server is down (which the server can't tell you itself).

## 7. Backups (do this!)

Every night the scheduler saves the **database** (`backup:database`, newest 14 kept) and all **readers' files** —
PDFs, EPUBs, photos, voice messages, uploaded covers (`backup:files`, newest 7 kept) — to `storage/app/backups`.

Those copies are on the same server, so also send them somewhere else. The easiest free option is
**Cloudflare R2** (10 GB free): create a bucket and an API token with read/write access, then add to `.env`:

```dotenv
BACKUP_DISK=backups
BACKUP_S3_KEY=your-access-key-id
BACKUP_S3_SECRET=your-secret-access-key
BACKUP_S3_BUCKET=bookworm-backups
BACKUP_S3_ENDPOINT=https://<your-account-id>.r2.cloudflarestorage.com
```

Run `php artisan optimize`, then test it once with `php artisan backup:database && php artisan backup:files`.
Each backup is now copied to the bucket automatically. The admin dashboard shows when the last backup ran.

To restore: import the newest database backup and unpack the newest `files_*.tar.gz` into `storage/app`:

```bash
gunzip -c storage/app/backups/bookworm_2026-01-01_0300.sql.gz | mysql bookworm      # plain .sql: mysql bookworm < file.sql
tar -xzf storage/app/backups/files_2026-01-01_0330.tar.gz -C storage/app
```

If you set `BACKUP_ENCRYPTION_KEY`, the database backups end in `.enc`; decrypt first:

```bash
openssl enc -d -aes-256-cbc -pbkdf2 -pass env:BACKUP_ENCRYPTION_KEY -in bookworm_….sql.gz.enc | gunzip | mysql bookworm
```

Keep a copy of `BACKUP_ENCRYPTION_KEY` (and `APP_KEY`) somewhere safe **off the server**, e.g. a password
manager. Without them the backups can't be opened.

### Test a restore (every few months)

A backup you have never restored is only a hope. On your own computer or a spare server:

```bash
mysql -e "CREATE DATABASE bookworm_restore_test"
gunzip -c bookworm_….sql.gz | mysql bookworm_restore_test
mysql bookworm_restore_test -e "SELECT COUNT(*) FROM users; SELECT MAX(created_at) FROM posts;"
mysql -e "DROP DATABASE bookworm_restore_test"
```

The numbers should match the live site (give or take a day).

## 8. Updating to a new version

```bash
cd /var/www/bookworm
sudo -H -u www-data bash scripts/deploy.sh   # or a branch: … scripts/deploy.sh some-branch
```

`scripts/deploy.sh` puts the site in maintenance mode, pulls the code, installs dependencies, builds the
CSS/JS, runs migrations, refreshes the caches, restarts the queue worker and brings the site back (even if a
step fails). To let it reload PHP's code cache by itself, allow that one command:

```bash
echo 'www-data ALL=NOPASSWD: /bin/systemctl reload php8.3-fpm' | sudo tee /etc/sudoers.d/bookworm-deploy
```

Make sure `public/hot` does **not** exist on the server (it makes pages load assets from a dev server);
the script removes it.

### Automatic deploys (optional)

`.github/workflows/deploy.yml` runs the same script over SSH whenever the tests pass on `main`, or by hand
from **Actions → Deploy → Run workflow**. It does nothing until you switch it on:

1. On the server, make a key just for deploys and allow it to log in as `www-data` (or your deploy user):
   `ssh-keygen -t ed25519 -f deploy_key -N ""`, then add `deploy_key.pub` to that user's `~/.ssh/authorized_keys`.
2. In GitHub: **Settings → Secrets and variables → Actions**
   - secrets: `DEPLOY_HOST` (your domain), `DEPLOY_USER`, `DEPLOY_SSH_KEY` (the private key), `DEPLOY_PATH` (`/var/www/bookworm`)
   - variable: `DEPLOY_ENABLED` = `true`
3. Delete the private key file from the server.

### A staging server (optional)

Try changes on a copy before real readers see them: a second small server (or a second folder and nginx
site on the same one, e.g. `staging.your-domain.com`) with **its own database and `.env`**
(`APP_ENV=staging`, `MAIL_MAILER=log`, Paddle **sandbox** keys). In GitHub, create an environment named
`staging` (**Settings → Environments**) with its own `DEPLOY_*` secrets, then run the Deploy workflow with
*staging* and the branch you want to try.

## 9. Checking it works

- Open `https://your-domain.com` and sign up.
- Log in as the admin and open **/admin**: the *Server health* card shows anything still missing
  (email, Barnaby keys, push keys, Stripe, HTTPS, debug mode).
- `https://your-domain.com/up` returns *OK* when the app is running.

## When one server isn't enough

Bookworm is built to run well on one small server. When it gets busy, in this order:

1. **Run the queue worker as a service** (step 6) instead of once a minute from the scheduler.
2. **Redis** for cache, sessions and the queue (`sudo apt install redis-server php8.3-redis`, then
   `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`). Needed before a second web server,
   because file caches and sessions live on one machine.
3. **Files on object storage** (S3/R2) instead of the local disk, so every web server sees the same uploads.
4. **Live updates over WebSockets** ([Laravel Reverb](https://reverb.laravel.com)) instead of the current
   polling in messages and reading rooms, once polling shows up as real load in the server's graphs.

## Built-in protection

- Login: 5 attempts per minute. Sign-up: 5 per minute per address.
- Rate limits (`app/Providers/AppServiceProvider.php`): book search 40/min, posts and replies 20/min, likes 90/min, imports 10/hour.
- Uploads: PDFs/EPUBs max 20 MB, imports 5 MB, photos and covers 5 MB.
- Security headers on every page; strong passwords required in production.

## Continuous integration

`.github/workflows/tests.yml` runs the whole test suite on **SQLite and MySQL** for every pull request and push to `main`.

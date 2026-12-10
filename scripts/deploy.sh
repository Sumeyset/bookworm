#!/usr/bin/env bash
# Update Bookworm on the server to the newest code on a branch (default: main).
# Run it on the server from the app folder:   bash scripts/deploy.sh [branch]
# The GitHub "Deploy" workflow runs exactly this over SSH.
set -euo pipefail
umask 002 # new files stay writable for the www-data group (the site and the scheduler run as www-data)

BRANCH="${1:-main}"
cd "$(dirname "$0")/.."

echo "→ Fetching ${BRANCH}"
git fetch --quiet origin "$BRANCH"
if [ "$(git rev-parse HEAD)" = "$(git rev-parse "origin/$BRANCH")" ]; then
    echo "Already up to date."
    exit 0
fi

php artisan down --retry=15 --refresh=15 || true
trap 'php artisan up' EXIT # the site comes back even if a step fails

git reset --quiet --hard "origin/$BRANCH"
composer install --no-dev --no-interaction --prefer-dist --classmap-authoritative --no-progress
npm ci --no-audit --no-fund
npm run build
rm -f public/hot

php artisan migrate --force
php artisan optimize
php artisan queue:restart

# Clear PHP's code cache so the new code is used (needs: www-data ALL=NOPASSWD: /bin/systemctl reload php8.3-fpm).
sudo -n systemctl reload php8.3-fpm 2>/dev/null || echo "(Reload PHP-FPM yourself: sudo systemctl reload php8.3-fpm)"

echo "✓ Deployed $(git rev-parse --short HEAD)"

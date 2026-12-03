#!/usr/bin/env bash
set -euo pipefail

echo "==> Installing production PHP dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction

if command -v npm >/dev/null 2>&1; then
    echo "==> Building frontend assets..."
    npm ci --no-audit --no-fund
    npm run build
fi

echo "==> Running database migrations..."
php artisan migrate --force

echo "==> Caching Laravel 13 config, events, routes, and views..."
php artisan optimize

echo "==> Running AdwumaCheck Ghana production pre-flight checks..."
php artisan adwuma:check

echo "==> Deployment complete! Health endpoint active at /up"

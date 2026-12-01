#!/usr/bin/env bash
set -e; cd "$(dirname "$0")"
[ -d vendor ] || composer install
[ -f .env ] || cp .env.example .env
php artisan key:generate --force
php artisan eventra:install
echo "Jalankan: php artisan serve  (http://127.0.0.1:8000)"

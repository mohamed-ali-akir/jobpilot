#!/usr/bin/env bash
# Mise à jour de la démo, à lancer sur le serveur alwaysdata (SSH) depuis le dossier de l'application.
set -euo pipefail
cd "$(dirname "$0")/.."

git fetch origin main
git reset --hard origin/main
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

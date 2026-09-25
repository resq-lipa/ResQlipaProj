#!/usr/bin/env bash
# Redeploys resqlipa.online from the `deploy` branch. Run on the server:
#   ~/resq_lipa_api/deploy.sh
# See DEPLOYMENT.md, "Redeploying with Git".
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

# Portable Node lives in ~/node (the server has no system Node).
export PATH="$HOME/node/bin:$PATH"

env_value() {
    grep -E "^$1=" .env | tail -n 1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'
}

echo "==> Backing up the database"
BACKUP_DIR="$HOME/backups"
BACKUP_FILE="$BACKUP_DIR/resqlipa-$(date +%Y%m%d-%H%M%S).dump"
mkdir -p "$BACKUP_DIR"
PGPASSWORD="$(env_value DB_PASSWORD)" pg_dump -Fc \
    -h "$(env_value DB_HOST)" -p "$(env_value DB_PORT)" \
    -U "$(env_value DB_USERNAME)" "$(env_value DB_DATABASE)" > "$BACKUP_FILE"
if [ ! -s "$BACKUP_FILE" ]; then
    echo "Backup is empty, stopping before anything changes." >&2
    exit 1
fi
echo "    $BACKUP_FILE"
# Keep the 10 newest backups.
ls -1t "$BACKUP_DIR"/resqlipa-*.dump | tail -n +11 | xargs -r rm --

echo "==> Pulling the deploy branch"
git fetch origin deploy
git merge --ff-only origin/deploy
git log --oneline -1

php artisan down --retry=30 || true
trap 'php artisan up' EXIT

echo "==> Installing PHP dependencies"
php "$HOME/composer.phar" install --no-dev --optimize-autoloader --no-interaction

echo "==> Building web assets"
if command -v npm > /dev/null; then
    npm ci --no-audit --no-fund
    npm run build
else
    echo "WARNING: npm not found, keeping the existing public/build." >&2
fi

echo "==> ML model"
cp ml/predict.py ml/model.pkl storage/app/ml/

echo "==> Database migrations"
php artisan migrate --force

if [ ! -L public/storage ]; then
    php artisan storage:link
fi

echo "==> Caching config, routes and views"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Done"

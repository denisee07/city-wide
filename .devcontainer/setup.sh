#!/usr/bin/env bash
# One-time setup for a GitHub Codespace (any Debian/Ubuntu dev container works
# too). Installs MariaDB, writes .env, pulls PHP dependencies, runs the
# migrations and seeds the demo data, so the app is ready the moment the
# codespace opens.
set -euo pipefail

cd "$(dirname "$0")/.."

# --- 1. PHP extension the app cannot run without ---------------------------
# The devcontainer image normally ships pdo_mysql; install it only if missing.
if ! php -m | grep -qi '^pdo_mysql$'; then
    sudo /usr/local/bin/install-php-extensions pdo_mysql
fi

# --- 2. MariaDB, local to the codespace ------------------------------------
if ! command -v mariadbd >/dev/null 2>&1 && ! command -v mysqld >/dev/null 2>&1; then
    sudo apt-get update -qq
    sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq mariadb-server
fi

if ! sudo mariadb -e 'SELECT 1' >/dev/null 2>&1; then
    sudo service mariadb start >/dev/null 2>&1 || sudo /etc/init.d/mariadb start >/dev/null 2>&1 || true
    for _ in $(seq 1 30); do
        sudo mariadb -e 'SELECT 1' >/dev/null 2>&1 && break
        sleep 1
    done
fi

sudo mariadb <<'SQL'
CREATE DATABASE IF NOT EXISTS brgy_based CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'citywide'@'localhost' IDENTIFIED BY 'citywide';
CREATE USER IF NOT EXISTS 'citywide'@'127.0.0.1' IDENTIFIED BY 'citywide';
GRANT ALL PRIVILEGES ON brgy_based.* TO 'citywide'@'localhost';
GRANT ALL PRIVILEGES ON brgy_based.* TO 'citywide'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

# --- 3. .env ---------------------------------------------------------------
# Only the database lines differ from .env.example. The demo credentials are
# local to this codespace; nothing outside it can reach this MariaDB.
[ -f .env ] || cp .env.example .env

set_env() {
    local key="$1" value="$2"
    if grep -q "^${key}=" .env; then
        sed -i "s|^${key}=.*|${key}=${value}|" .env
    else
        printf '%s=%s\n' "$key" "$value" >> .env
    fi
}

set_env APP_ENV local
set_env APP_DEBUG true
set_env DB_CONNECTION mysql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 3306
set_env DB_DATABASE brgy_based
set_env DB_USERNAME citywide
set_env DB_PASSWORD citywide

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

# --- 4. Dependencies -------------------------------------------------------
# composer.lock is committed, so the same versions as anywhere else.
[ -d vendor ] || composer install --no-interaction --prefer-dist

# --- 5. Schema and demo data -----------------------------------------------
php artisan optimize:clear >/dev/null

php artisan migrate --force --no-interaction

# Seed only an empty database so a restart never duplicates the demo accounts.
users="$(php artisan tinker --no-ansi --execute='echo (int) \App\Models\User::count();' 2>/dev/null | tr -dc '0-9')"
if [ "${users:-0}" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

echo
echo "Setup complete. The app starts with the codespace; to start it now run:"
echo "  bash .devcontainer/start.sh"
echo

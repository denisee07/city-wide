#!/usr/bin/env bash
# Runs on every codespace start (and safe to run by hand): makes sure MariaDB
# is up, points APP_URL at this codespace's https address and leaves the
# Laravel server listening on port 8000, which devcontainer.json forwards
# publicly.
set -euo pipefail

cd "$(dirname "$0")/.."

# --- 1. Database -----------------------------------------------------------
if ! sudo mariadb -e 'SELECT 1' >/dev/null 2>&1; then
    sudo service mariadb start >/dev/null 2>&1 || sudo /etc/init.d/mariadb start >/dev/null 2>&1 || true
    for _ in $(seq 1 30); do
        sudo mariadb -e 'SELECT 1' >/dev/null 2>&1 && break
        sleep 1
    done
fi

# --- 2. Public URL ---------------------------------------------------------
# Inside GitHub Codespaces these two variables name the forwarded port's
# address (https://<codespace>-8000.app.github.dev). Outside Codespaces they
# are empty and whatever APP_URL says is kept.
if [ -n "${CODESPACE_NAME:-}" ] && [ -f .env ]; then
    domain="${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
    url="https://${CODESPACE_NAME}-8000.${domain}"
    if grep -q '^APP_URL=' .env; then
        sed -i "s|^APP_URL=.*|APP_URL=${url}|" .env
    else
        printf 'APP_URL=%s\n' "$url" >> .env
    fi
    php artisan config:clear >/dev/null 2>&1 || true
fi

# --- 3. Web server ---------------------------------------------------------
# php artisan serve binds to all interfaces so the forwarded port can reach
# it. setsid + nohup keep it alive after this script (and its shell) exits.
if ! curl -fsS -o /dev/null --max-time 2 http://127.0.0.1:8000/up 2>/dev/null; then
    pkill -f 'artisan serve --host=0.0.0.0 --port=8000' 2>/dev/null || true
    pkill -f 'php -S 0.0.0.0:8000' 2>/dev/null || true
    sleep 0.3

    setsid nohup php artisan serve --host=0.0.0.0 --port=8000 >/tmp/citywide-serve.log 2>&1 </dev/null &

    for _ in $(seq 1 20); do
        curl -fsS -o /dev/null --max-time 2 http://127.0.0.1:8000/up 2>/dev/null && break
        sleep 0.5
    done
fi

if curl -fsS -o /dev/null --max-time 2 http://127.0.0.1:8000/up 2>/dev/null; then
    echo "City Wide is running on port 8000${CODESPACE_NAME:+ (https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev})}."
else
    echo "The web server did not answer. Last lines of /tmp/citywide-serve.log:" >&2
    tail -n 20 /tmp/citywide-serve.log >&2 || true
    exit 1
fi

#!/usr/bin/env bash
# Checks .htaccess and public/.htaccess on a disposable Apache container with the official PHP image.
# Two sites: the right document root (public/) and the wrong one (the whole project).
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
name="skeleton-apache-$$"
temporary_root="${RUNNER_TEMP:-${TMPDIR:-/tmp}}"
stage="$(mktemp -d "$temporary_root/skeleton-apache.XXXXXXXX")"
marker="$stage/.skeleton-apache-stage"
printf '%s\n' "$stage" > "$marker"
cleanup() {
    docker rm -f "$name" >/dev/null 2>&1 || true
    if [[ "$stage" == "$temporary_root"/skeleton-apache.* && -f "$marker" ]] && [[ "$(cat "$marker")" == "$stage" ]]; then
        rm -rf -- "$stage"
    fi
}
trap cleanup EXIT

git -C "$root" archive HEAD | tar -x -C "$stage"
composer install --working-dir="$stage" --no-dev --no-scripts --no-interaction --prefer-dist --no-progress
rm -- "$marker"

docker run -d --name "$name" -e APP_ENV=production -e APP_DEBUG=false -e LOG_CHANNEL=stderr -p 127.0.0.1::80 -p 127.0.0.1::81 php:8.5-apache >/dev/null
docker exec "$name" mkdir -p /srv/app
(
    cd "$stage"
    shopt -s dotglob nullglob
    tar -cf - -- *
) | docker exec -i "$name" tar -xf - -C /srv/app
docker exec "$name" bash -c '
    set -e
    echo "SYNTHETIC=hidden" > /srv/app/public/.hidden
    mkdir -p /srv/app/public/.well-known && echo token > /srv/app/public/.well-known/check
    printf "Listen 81\n" >> /etc/apache2/ports.conf
    for site in "80 /srv/app/public" "81 /srv/app"; do
        set -- $site
        printf "<VirtualHost *:%s>\nDocumentRoot %s\n<Directory /srv/app>\nAllowOverride All\nRequire all granted\n</Directory>\n</VirtualHost>\n" "$1" "$2"
    done > /etc/apache2/sites-available/000-default.conf
    a2enmod rewrite >/dev/null
    apache2ctl configtest
    apache2ctl graceful
'
right="http://$(docker port "$name" 80/tcp)"
wrong="http://$(docker port "$name" 81/tcp)"

for _ in $(seq 30); do curl -fs "$right/health" >/dev/null 2>&1 && break; sleep 1; done

failed=0
expect() {
    local status
    status="$(curl -s -o /dev/null -w '%{http_code}' --path-as-is "$2" || true)"
    if [ "$status" = "$1" ]; then echo "ok: $2 is $status"; else echo "FAILED: $2 is $status, expected $1"; failed=1; fi
}

expect 200 "$right/"
expect 200 "$right/health"
expect 200 "$right/css/app.css"
expect 200 "$right/.well-known/check"
expect 404 "$right/missing"
expect 404 "$right/composer.json"
expect 403 "$right/.hidden"
expect 403 "$right/.htaccess"
expect 403 "$right/css/"
for path in "" composer.json composer.lock .env.example config/app.php vendor/autoload.php storage/logs/ app/Bootstrap/Settings.php; do
    expect 403 "$wrong/$path"
done

[ "$failed" = 0 ] || { docker logs "$name" | tail -30; exit 1; }
echo "Apache rules passed."

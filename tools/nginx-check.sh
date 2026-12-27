#!/usr/bin/env bash
# Exercises the public document root through Nginx and PHP-FPM in disposable Docker containers.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
suffix="$$"
network="skeleton-nginx-network-$suffix"
php="skeleton-php-$suffix"
nginx="skeleton-nginx-$suffix"
temporary_root="${RUNNER_TEMP:-${TMPDIR:-/tmp}}"
stage="$(mktemp -d "$temporary_root/skeleton-nginx.XXXXXXXX")"
marker="$stage/.skeleton-nginx-stage"
printf '%s\n' "$stage" > "$marker"
cleanup() {
    docker rm -f "$nginx" "$php" >/dev/null 2>&1 || true
    docker network rm "$network" >/dev/null 2>&1 || true
    if [[ "$stage" == "$temporary_root"/skeleton-nginx.* && -f "$marker" ]] && [[ "$(cat "$marker")" == "$stage" ]]; then
        rm -rf -- "$stage"
    fi
}
trap cleanup EXIT

git -C "$root" archive HEAD | tar -x -C "$stage"
composer install --working-dir="$stage" --no-dev --no-scripts --no-interaction --prefer-dist --no-progress
rm -- "$marker"

docker network create "$network" >/dev/null
docker run -d --name "$php" --network "$network" --network-alias skeleton-php php:8.5-fpm >/dev/null
docker exec "$php" mkdir -p /srv/app
(
    cd "$stage"
    shopt -s dotglob nullglob
    tar -cf - -- *
) | docker exec -i "$php" tar -xf - -C /srv/app
docker exec "$php" sh -c 'printf "APP_ENV=production\nAPP_DEBUG=false\nLOG_CHANNEL=stderr\n" > /srv/app/.env'
docker run -d --name "$nginx" --network "$network" -p 127.0.0.1::80 \
    -v "$root/tools/nginx-check.conf:/etc/nginx/conf.d/default.conf:ro" nginx:stable-alpine >/dev/null
docker exec "$nginx" mkdir -p /srv/app/public
docker cp "$root/public/." "$nginx:/srv/app/public"

base="http://$(docker port "$nginx" 80/tcp)"
for _ in $(seq 30); do curl -fs "$base/health" >/dev/null 2>&1 && break; sleep 1; done

failed=0
expect() {
    local status
    status="$(curl -s -o /dev/null -w '%{http_code}' --path-as-is "$2" || true)"
    if [ "$status" = "$1" ]; then echo "ok: $2 is $status"; else echo "FAILED: $2 is $status, expected $1"; failed=1; fi
}

expect 200 "$base/"
expect 200 "$base/health"
expect 200 "$base/css/app.css"
expect 404 "$base/composer.json"
expect 403 "$base/.env"
expect 403 "$base/.env.example"
expect 400 "$base/%2e%2e/composer.json"

[ "$failed" = 0 ] || { docker logs "$nginx" | tail -30; docker logs "$php" | tail -30; exit 1; }
echo "Nginx and PHP-FPM checks passed."

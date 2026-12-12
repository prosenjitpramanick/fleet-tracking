#!/bin/sh
set -eu

mkdir -p /etc/nginx/conf.d /etc/nginx/ssl
rm -f /etc/nginx/conf.d/default.conf

# Fallback self-signed SSL certificate generation if not provided at build time
if [ ! -s /etc/nginx/ssl/fleet.crt ] || [ ! -s /etc/nginx/ssl/fleet.key ]; then
    openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
        -keyout /etc/nginx/ssl/fleet.key \
        -out /etc/nginx/ssl/fleet.crt \
        -subj "/C=US/ST=Logistics/L=Fleet/O=GeoTracking/CN=fleet.local" \
        -addext "subjectAltName=DNS:fleet.local,DNS:localhost,IP:127.0.0.1"
fi

# Wait up to 90s for at least one scaled app task/container to appear in Docker DNS
attempt=0
until /usr/local/bin/refresh-upstreams.sh; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 90 ]; then
        echo "Timed out waiting for app service DNS resolution" >&2
        exit 1
    fi
    sleep 1
done

# Background watcher keeps upstream pool synced when `app` scales up or down
(
    while true; do
        sleep 3
        /usr/local/bin/refresh-upstreams.sh || true
    done
) &

exec nginx -g "daemon off;"

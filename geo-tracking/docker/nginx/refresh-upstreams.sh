#!/bin/sh
set -eu

UPSTREAM_FILE="/etc/nginx/conf.d/upstream.conf"
UPSTREAM_JSON="/etc/nginx/upstreams.json"
TMP_FILE="/tmp/upstream.conf.tmp"
TMP_JSON="/tmp/upstreams.json.tmp"

# In Docker Swarm overlay networks, `tasks.app` resolves to all task IPs across all nodes,
# whereas `app` resolves to a single VIP. Fall back to `app` for standalone Compose compatibility.
IPS="$(dig +short tasks.app @127.0.0.11 | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | sort -u || true)"
if [ -z "$IPS" ]; then
    IPS="$(dig +short app @127.0.0.11 | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | sort -u || true)"
fi

if [ -z "$IPS" ]; then
    exit 1
fi

{
    echo "upstream geo_app_pool {"
    for ip in $IPS; do
        echo "    server ${ip}:80 max_fails=3 fail_timeout=10s;"
    done
    echo "    keepalive 32;"
    echo "}"
} > "$TMP_FILE"

{
    printf '{"updated_at":"%s","backends":[' "$(date -u +"%Y-%m-%dT%H:%M:%SZ")"
    first=1
    for ip in $IPS; do
        if [ "$first" -eq 0 ]; then
            printf ','
        fi
        printf '"%s:80"' "$ip"
        first=0
    done
    printf ']}\n'
} > "$TMP_JSON"

if [ ! -f "$UPSTREAM_JSON" ] || ! cmp -s "$TMP_JSON" "$UPSTREAM_JSON"; then
    cp "$TMP_JSON" "$UPSTREAM_JSON"
fi
rm -f "$TMP_JSON"

if [ ! -f "$UPSTREAM_FILE" ] || ! cmp -s "$TMP_FILE" "$UPSTREAM_FILE"; then
    cp "$TMP_FILE" "$UPSTREAM_FILE"
    if [ -s /var/run/nginx.pid ]; then
        nginx -t >/dev/null 2>&1 && nginx -s reload >/dev/null 2>&1 || true
    fi
fi
rm -f "$TMP_FILE"

#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_NAME="${DOCKER_STACK_NAME:-geo-tracking}"
COMPOSE_FILE="$SCRIPT_DIR/docker-compose.yml"
SSL_DIR="$SCRIPT_DIR/docker/ssl"
CERT_FILE="$SSL_DIR/fleet.crt"
KEY_FILE="$SSL_DIR/fleet.key"
DEFAULT_REPLICAS="${DOCKER_APP_REPLICAS:-3}"

IMAGE_PREFIX="${DOCKER_IMAGE_PREFIX:-}"
IMAGE_TAG="${DOCKER_IMAGE_TAG:-latest}"
APP_IMAGE="${IMAGE_PREFIX}geo-tracking-app:${IMAGE_TAG}"
NGINX_IMAGE="${IMAGE_PREFIX}geo-tracking-nginx:${IMAGE_TAG}"
PEER_CALLING_DIR="$(cd "$SCRIPT_DIR/../peer-calling" 2>/dev/null && pwd || true)"
PEER_CALLING_IMAGE="${IMAGE_PREFIX}geo-tracking-peer-calling:${IMAGE_TAG}"

load_optional_env_vars() {
    local env_file="$SCRIPT_DIR/.env"
    [ -f "$env_file" ] || return 0
    while IFS='=' read -r key val; do
        [[ -z "$key" || "$key" =~ ^# ]] && continue
        case "$key" in
            DOCKER_*|DASHCAM_*|AWS_*)
                if [ -z "${!key+x}" ]; then
                    val="${val%$'\r'}"
                    val="${val#\"}"
                    val="${val%\"}"
                    export "$key=$val"
                fi
                ;;
        esac
    done < "$env_file"
}

ensure_docker_running() {
    if ! command -v docker >/dev/null 2>&1; then
        echo "Error: docker CLI is not installed or not in PATH." >&2
        exit 1
    fi
    if ! docker info >/dev/null 2>&1; then
        echo "Docker daemon is not running; attempting to start docker-desktop..."
        systemctl --user start docker-desktop >/dev/null 2>&1 || true
        for _ in $(seq 1 15); do
            if docker info >/dev/null 2>&1; then
                return 0
            fi
            sleep 2
        done
        echo "Error: Docker daemon is not reachable." >&2
        exit 1
    fi
}

ensure_swarm_active() {
    local state
    state="$(docker info --format '{{.Swarm.LocalNodeState}}' 2>/dev/null || echo "inactive")"
    if [ "$state" = "active" ]; then
        return 0
    fi

    echo "Initializing Docker Swarm on this manager node..."
    if ! docker swarm init >/dev/null 2>&1; then
        local adv_ip
        adv_ip="$(ip route get 1.1.1.1 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i=="src"){print $(i+1); exit}}' || true)"
        if [ -z "$adv_ip" ]; then
            adv_ip="$(hostname -I 2>/dev/null | awk '{print $1}' || true)"
        fi
        if [ -n "$adv_ip" ]; then
            docker swarm init --advertise-addr "$adv_ip"
        else
            docker swarm init
        fi
    fi
}

cleanup_legacy_compose_containers() {
    local legacy_ids
    legacy_ids="$(docker ps -a --filter "label=com.docker.compose.project=geo-tracking" -q 2>/dev/null || true)"
    if [ -n "$legacy_ids" ]; then
        echo "Removing pre-Swarm standalone docker-compose containers (data volumes preserved)..."
        docker rm -f $legacy_ids >/dev/null 2>&1 || true
    fi

    local net_scope
    net_scope="$(docker network inspect geo-tracking-net --format '{{.Scope}}' 2>/dev/null || true)"
    if [ "$net_scope" = "local" ]; then
        echo "Removing local bridge network geo-tracking-net so Swarm can create overlay network..."
        docker network rm geo-tracking-net >/dev/null 2>&1 || true
    fi
}

generate_ssl_cert() {
    local force="${1:-false}"
    mkdir -p "$SSL_DIR"

    if [ "$force" != "true" ] && [ -s "$CERT_FILE" ] && [ -s "$KEY_FILE" ]; then
        echo "Self-signed SSL certificate already exists in $SSL_DIR (use 'ssl --force' to regenerate)."
        return 0
    fi

    echo "Generating self-signed SSL certificate in $SSL_DIR..."
    openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
        -keyout "$KEY_FILE" \
        -out "$CERT_FILE" \
        -subj "/C=US/ST=Logistics/L=Fleet/O=GeoTracking/CN=fleet.local" \
        -addext "subjectAltName=DNS:fleet.local,DNS:localhost,IP:127.0.0.1" \
        2>/dev/null
    chmod 644 "$CERT_FILE"
    chmod 600 "$KEY_FILE"
    echo "Generated:"
    echo "  Cert: $CERT_FILE"
    echo "  Key : $KEY_FILE"
}

validate_replicas() {
    local n="${1:-}"
    if ! [[ "$n" =~ ^[1-9][0-9]*$ ]]; then
        echo "Error: replica count must be a positive integer (got '$n')." >&2
        exit 1
    fi
}

build_images() {
    echo "Building Docker images ($APP_IMAGE, $NGINX_IMAGE, $PEER_CALLING_IMAGE)..."
    docker build -t "$APP_IMAGE" -f "$SCRIPT_DIR/Dockerfile" "$SCRIPT_DIR"
    docker build -t "$NGINX_IMAGE" -f "$SCRIPT_DIR/docker/nginx/Dockerfile" "$SCRIPT_DIR/docker"
    if [ -n "$PEER_CALLING_DIR" ] && [ -f "$PEER_CALLING_DIR/Dockerfile" ]; then
        docker build -t "$PEER_CALLING_IMAGE" -f "$PEER_CALLING_DIR/Dockerfile" "$PEER_CALLING_DIR"
    else
        echo "Warning: ../peer-calling/Dockerfile not found; skipping peer-calling image build." >&2
    fi

    if [ "${DOCKER_PUSH:-false}" = "true" ]; then
        echo "Pushing images to registry (${IMAGE_PREFIX:-local})..."
        docker push "$APP_IMAGE"
        docker push "$NGINX_IMAGE"
        docker push "$PEER_CALLING_IMAGE" || true
    fi
}

wait_for_service_replicas() {
    local service="$1"
    local expected="$2"
    local timeout_s="${3:-120}"
    local elapsed=0

    while [ "$elapsed" -lt "$timeout_s" ]; do
        local rep_status running desired
        rep_status="$(docker service ls --filter "name=${service}" --format '{{.Replicas}}' 2>/dev/null | head -n 1 || true)"
        running="${rep_status%%/*}"
        desired="${rep_status##*/}"
        if [ "$running" = "$expected" ] && [ "$desired" = "$expected" ]; then
            return 0
        fi
        sleep 2
        elapsed=$((elapsed + 2))
    done

    echo "Warning: service $service did not reach ${expected}/${expected} within ${timeout_s}s (current: ${rep_status:-unknown})." >&2
    return 1
}

wait_for_stack_removal() {
    local elapsed=0
    while [ "$elapsed" -lt 60 ]; do
        local remaining_services remaining_tasks
        remaining_services="$(docker stack services "$STACK_NAME" -q 2>/dev/null || true)"
        remaining_tasks="$(docker stack ps "$STACK_NAME" -q 2>/dev/null || true)"
        if [ -z "$remaining_services" ] && [ -z "$remaining_tasks" ]; then
            # Wait briefly for overlay network teardown
            for _ in $(seq 1 15); do
                if ! docker network inspect geo-tracking-net >/dev/null 2>&1; then
                    return 0
                fi
                sleep 1
            done
            return 0
        fi
        sleep 2
        elapsed=$((elapsed + 2))
    done
}

refresh_nginx_upstreams_in_swarm() {
    local nginx_cid
    nginx_cid="$(docker ps -q --filter "label=com.docker.swarm.service.name=${STACK_NAME}_nginx" | head -n 1 || true)"
    if [ -n "$nginx_cid" ]; then
        docker exec "$nginx_cid" /usr/local/bin/refresh-upstreams.sh >/dev/null 2>&1 || true
    fi
}

cmd_build() {
    ensure_docker_running
    generate_ssl_cert "false"
    build_images
}

cmd_start() {
    local replicas="${1:-$DEFAULT_REPLICAS}"
    validate_replicas "$replicas"
    load_optional_env_vars
    ensure_docker_running
    ensure_swarm_active
    generate_ssl_cert "false"
    cleanup_legacy_compose_containers
    build_images

    export DOCKER_APP_REPLICAS="$replicas"
    export DOCKER_HTTP_PORT="${DOCKER_HTTP_PORT:-8080}"
    export DOCKER_HTTPS_PORT="${DOCKER_HTTPS_PORT:-443}"
    export DOCKER_IMAGE_PREFIX="$IMAGE_PREFIX"
    export DOCKER_IMAGE_TAG="$IMAGE_TAG"

    local already_deployed="false"
    if docker stack ls --format '{{.Name}}' | grep -qx "$STACK_NAME"; then
        already_deployed="true"
    fi

    echo "Deploying Docker Swarm stack '$STACK_NAME' with $replicas app replica(s)..."
    docker stack deploy --with-registry-auth --resolve-image=never -c "$COMPOSE_FILE" "$STACK_NAME"

    echo "Waiting for Swarm services to converge..."
    wait_for_service_replicas "${STACK_NAME}_mysql" "1" 120 || true
    if [ "$already_deployed" = "true" ]; then
        docker service update --force --image "$APP_IMAGE" "${STACK_NAME}_migrate" >/dev/null 2>&1 || true
        docker service update --force --image "$APP_IMAGE" "${STACK_NAME}_app" >/dev/null 2>&1 || true
        docker service update --force --image "$PEER_CALLING_IMAGE" "${STACK_NAME}_peer-calling" >/dev/null 2>&1 || true
        docker service update --force --image "$NGINX_IMAGE" "${STACK_NAME}_nginx" >/dev/null 2>&1 || true
    fi
    wait_for_service_replicas "${STACK_NAME}_app" "$replicas" 150 || true
    wait_for_service_replicas "${STACK_NAME}_peer-calling" "1" 90 || true
    wait_for_service_replicas "${STACK_NAME}_nginx" "${DOCKER_NGINX_REPLICAS:-1}" 90 || true
    refresh_nginx_upstreams_in_swarm

    echo ""
    echo "GeoTracking Docker Swarm stack '$STACK_NAME' is up!"
    echo "  Public HTTPS : https://fleet.local/"
    echo "  HTTP->HTTPS  : http://fleet.local:${DOCKER_HTTP_PORT}/"
    echo "  Admin Panel  : https://fleet.local/admin (admin@fleet.local / admin12345)"
    echo "  Health Check : https://fleet.local/admin/health"
    echo "  App Replicas : $replicas"
    echo ""
    cmd_status
}

cmd_scale() {
    local replicas="${1:-}"
    if [ -z "$replicas" ]; then
        echo "Usage: $0 scale <replicas>" >&2
        exit 1
    fi
    validate_replicas "$replicas"
    ensure_docker_running

    echo "Scaling Swarm service ${STACK_NAME}_app to $replicas replica(s)..."
    docker service scale "${STACK_NAME}_app=${replicas}"
    wait_for_service_replicas "${STACK_NAME}_app" "$replicas" 120 || true
    refresh_nginx_upstreams_in_swarm
    echo "Scaled ${STACK_NAME}_app to $replicas replica(s)."
    cmd_status
}

cmd_stop() {
    ensure_docker_running
    echo "Removing Swarm stack '$STACK_NAME' (data volumes preserved)..."
    if docker stack ls --format '{{.Name}}' | grep -qx "$STACK_NAME"; then
        docker stack rm "$STACK_NAME"
        wait_for_stack_removal
    else
        echo "Stack '$STACK_NAME' is not deployed."
    fi
}

cmd_restart() {
    local replicas="${1:-$DEFAULT_REPLICAS}"
    validate_replicas "$replicas"
    cmd_stop
    cmd_start "$replicas"
}

cmd_status() {
    ensure_docker_running
    echo "=== Swarm Nodes ==="
    docker node ls 2>/dev/null || echo "Swarm not initialized."
    echo ""
    echo "=== Swarm Services ($STACK_NAME) ==="
    docker stack services "$STACK_NAME" 2>/dev/null || echo "Stack not deployed."
    echo ""
    echo "=== Running Tasks ($STACK_NAME) ==="
    docker stack ps "$STACK_NAME" --filter "desired-state=running" --format "table {{.Name}}\t{{.Image}}\t{{.Node}}\t{{.DesiredState}}\t{{.CurrentState}}" 2>/dev/null || true

    local nginx_cid
    nginx_cid="$(docker ps -q --filter "label=com.docker.swarm.service.name=${STACK_NAME}_nginx" | head -n 1 || true)"
    if [ -n "$nginx_cid" ]; then
        echo ""
        echo "=== Active Nginx Load Balancer Upstream Pool ==="
        docker exec "$nginx_cid" cat /etc/nginx/conf.d/upstream.conf 2>/dev/null || true
    fi
}

cmd_logs() {
    ensure_docker_running
    local svc="${1:-app}"
    if [[ "$svc" != "${STACK_NAME}_"* ]]; then
        svc="${STACK_NAME}_${svc}"
    fi
    docker service logs -f --tail=100 "$svc"
}

cmd_join_token() {
    ensure_docker_running
    ensure_swarm_active
    echo "Run the command below on additional physical servers to join them as Swarm workers:"
    docker swarm join-token worker
}

cmd_delete() {
    ensure_docker_running
    cmd_stop
    echo "Deleting persistent volumes (geo-tracking-mysql-data, geo-tracking-public-storage, geo-tracking-redis-data)..."
    docker volume rm geo-tracking-mysql-data geo-tracking-public-storage geo-tracking-redis-data >/dev/null 2>&1 || true
    echo "All geo-tracking Swarm resources deleted."
}

cmd_ssl() {
    local force="false"
    if [ "${1:-}" = "--force" ]; then
        force="true"
    fi
    generate_ssl_cert "$force"
    if docker info >/dev/null 2>&1 && docker service inspect "${STACK_NAME}_nginx" >/dev/null 2>&1; then
        echo "Rebuilding Nginx image and forcing rolling update..."
        docker build -t "$NGINX_IMAGE" -f "$SCRIPT_DIR/docker/nginx/Dockerfile" "$SCRIPT_DIR/docker"
        if [ "${DOCKER_PUSH:-false}" = "true" ]; then
            docker push "$NGINX_IMAGE"
        fi
        docker service update --force --image "$NGINX_IMAGE" "${STACK_NAME}_nginx"
    fi
}

usage() {
    cat <<EOF
Usage: $0 <command> [args]

Commands:
  start [replicas]    Init Swarm if needed, generate SSL cert, build images & deploy stack (default: $DEFAULT_REPLICAS)
  build               Build app and nginx images (set DOCKER_PUSH=true & DOCKER_IMAGE_PREFIX=<reg>/ for multi-node)
  scale <replicas>    Scale ${STACK_NAME}_app across Swarm nodes and refresh Nginx upstream pool
  status              Show Swarm nodes, services, running tasks, and active Nginx upstreams
  logs [service]      Follow Swarm service logs (app, nginx, mysql, migrate; default: app)
  join-token          Print 'docker swarm join' command for adding physical worker servers
  ssl [--force]       Generate (or --force regenerate) self-signed SSL cert and rolling-update nginx
  stop                Remove Swarm stack while keeping MySQL & dashcam storage volumes
  restart [replicas]  Stop and redeploy Swarm stack with [replicas] app tasks
  delete              Remove Swarm stack and delete persistent data volumes
EOF
}

COMMAND="${1:-}"
shift || true

case "$COMMAND" in
    start)      cmd_start "$@" ;;
    build)      cmd_build ;;
    scale)      cmd_scale "$@" ;;
    stop)       cmd_stop ;;
    restart)    cmd_restart "$@" ;;
    status)     cmd_status ;;
    logs)       cmd_logs "$@" ;;
    join-token) cmd_join_token ;;
    ssl)        cmd_ssl "$@" ;;
    delete)     cmd_delete ;;
    *)          usage; exit 1 ;;
esac

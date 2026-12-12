#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Ensure writable directories exist (important for mounted named volumes)
mkdir -p \
    /var/www/html/storage/app/public/dashcam \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage

# Clear any cached config/routes so container environment variables take precedence
php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true
php artisan view:clear >/dev/null 2>&1 || true

# In Swarm mode, services start concurrently; wait for MySQL & initial migration before serving HTTP
if [ "${WAIT_FOR_DB_MIGRATIONS:-false}" = "true" ]; then
    echo "Waiting for MySQL and migrated schema..."
    for _ in $(seq 1 45); do
        if php -r '
            try {
                $pdo = new PDO(
                    sprintf("mysql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: "3306", getenv("DB_DATABASE")),
                    getenv("DB_USERNAME"),
                    getenv("DB_PASSWORD")
                );
                $pdo->query("SELECT 1 FROM users LIMIT 1");
                exit(0);
            } catch (Throwable $e) {
                exit(1);
            }
        ' >/dev/null 2>&1; then
            echo "Database schema ready."
            break
        fi
        sleep 2
    done
fi

exec "$@"

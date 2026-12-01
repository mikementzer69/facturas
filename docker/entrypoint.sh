#!/usr/bin/env bash
set -e

cd /var/www/html

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

echo "Esperando a que MySQL esté disponible en ${DB_HOST:-db}:${DB_PORT:-3306}..."
until php -r "
try {
    new PDO(
        'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: 3306) . ';dbname=' . getenv('DB_DATABASE'),
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD')
    );
    exit(0);
} catch (Throwable \$e) {
    exit(1);
}
"; do
    sleep 2
done

echo "MySQL listo. Ejecutando migraciones y seeder inicial..."
php artisan migrate --force
php artisan db:seed --force

echo "Optimizando caché de Laravel..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

echo "Iniciando Apache..."
exec apache2-foreground

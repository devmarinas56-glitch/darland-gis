#!/bin/bash

echo "=== Starting DarLand - Land GIS System ==="

# Clear all caches aggressively
rm -rf bootstrap/cache/*.php
rm -rf storage/framework/views/*.php
rm -rf storage/framework/cache/data/*

# Full permissions
chmod -R 777 storage bootstrap/cache

# Only generate key if not already set
if [ -z "$APP_KEY" ]; then
    php artisan key:generate --force --no-interaction
fi

echo "Starting on 0.0.0.0:${PORT:-8080}"
exec php -S 0.0.0.0:${PORT:-8080} -t public

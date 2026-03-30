#!/bin/bash

cd /var/www/laravel/veggold

# Install dependencies
if [ -f "vendor_veggold.zip" ]; then
  unzip -o vendor_veggold.zip -d .
else
  composer install --no-dev --optimize-autoloader
fi

# Set permissions
chown -R www-data:www-data /var/www/laravel/veggold
chmod -R 777 /var/www/laravel/veggold

# Setup env (DO NOT overwrite)
if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate
fi

chown -R www-data:www-data /var/www/laravel/veggold
chmod -R 777 /var/www/laravel/veggold

# Clear cache
composer dump-autoload 
php artisan cache:clear 
php artisan config:clear 
php artisan config:cache 
php artisan route:clear 
php artisan route:cache 
php artisan view:clear 
php artisan view:cache


# Production Deployment Guide — FindMyProperties.xyz

1. **Server Prerequisites:** PHP 8.3+, PostgreSQL 15+ with PostGIS, Redis 7+, Nginx, Supervisor, Node 20+.
2. **Environment:** Set `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=pgsql`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `REDIS_CLIENT=predis`, `FILESYSTEM_DISK=s3` (private bucket for KYC/deeds), and `GTM_CONTAINER_ID=` (or configure via `/admin/gtm`).
3. **Build & Optimize:**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
4. **Queue Workers:** Install `deploy/supervisor-worker.conf` into `/etc/supervisor/conf.d/` and run `supervisorctl reread && supervisorctl update`.
5. **Scheduler:** Add `* * * * * cd /var/www/findmyproperties.xyz && php artisan schedule:run >> /dev/null 2>&1` to crontab.

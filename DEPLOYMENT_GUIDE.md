# Deployment Guide

## Table of Contents
1. [Prerequisites](#prerequisites)
2. [Server Requirements](#server-requirements)
3. [Deployment Steps](#deployment-steps)
4. [Environment Configuration](#environment-configuration)
5. [Database Setup](#database-setup)
6. [Queue Workers](#queue-workers)
7. [Cron Jobs](#cron-jobs)
8. [SSL Configuration](#ssl-configuration)
9. [Performance Optimization](#performance-optimization)
10. [Monitoring & Logging](#monitoring--logging)

---

## Prerequisites

- Ubuntu 20.04 LTS or higher
- Root or sudo access
- Domain name (optional but recommended)

---

## Server Requirements

### Minimum Requirements
- **CPU**: 2 cores
- **RAM**: 4GB
- **Storage**: 20GB SSD
- **Network**: 100 Mbps

### Software Stack
- **PHP**: 8.2 or higher
- **Web Server**: Nginx or Apache
- **Database**: MySQL 8.0 or MariaDB 10.6+
- **Cache**: Redis 6.0+
- **Process Manager**: Supervisor
- **SSL**: Let's Encrypt (Certbot)

### PHP Extensions Required
```bash
php8.2-cli
php8.2-fpm
php8.2-mysql
php8.2-redis
php8.2-mbstring
php8.2-xml
php8.2-bcmath
php8.2-curl
php8.2-zip
php8.2-gd
```

---

## Deployment Steps

### 1. Install Required Software

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Nginx
sudo apt install nginx -y

# Add PHP repository
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# Install PHP 8.2 and extensions
sudo apt install php8.2-fpm php8.2-cli php8.2-mysql php8.2-redis \
    php8.2-mbstring php8.2-xml php8.2-bcmath php8.2-curl \
    php8.2-zip php8.2-gd -y

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install MySQL
sudo apt install mysql-server -y
sudo mysql_secure_installation

# Install Redis
sudo apt install redis-server -y
sudo systemctl enable redis-server
sudo systemctl start redis-server

# Install Supervisor
sudo apt install supervisor -y
sudo systemctl enable supervisor
sudo systemctl start supervisor
```

### 2. Set Up Application Directory

```bash
# Create application directory
sudo mkdir -p /var/www
cd /var/www

# Copy application directory
sudo cp -r /path/to/ORDPRO ecommerce-api
cd ecommerce-api

# Set permissions
sudo chown -R www-data:www-data /var/www/ecommerce-api
sudo chmod -R 755 /var/www/ecommerce-api
sudo chmod -R 775 /var/www/ecommerce-api/storage
sudo chmod -R 775 /var/www/ecommerce-api/bootstrap/cache
```

### 3. Install Dependencies

```bash
cd /var/www/ecommerce-api

# Install Composer dependencies
sudo -u www-data composer install --no-dev --optimize-autoloader
```

### 4. Configure Environment

```bash
# Copy environment file
sudo cp .env.example .env

# Edit environment file
sudo nano .env
```

Update the following in `.env`:
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_HOST=127.0.0.1
DB_DATABASE=order_management
DB_USERNAME=your_db_user
DB_PASSWORD=your_secure_password

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=your_redis_password
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@your-domain.com
```

### 5. Generate Keys

```bash
# Generate application key
sudo -u www-data php artisan key:generate

# Generate JWT secret
sudo -u www-data php artisan jwt:secret

# Cache configuration
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
```

---

## Database Setup

### 1. Create Database

```bash
# Login to MySQL
sudo mysql -u root -p

# Create database and user
CREATE DATABASE order_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'order_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON order_management.* TO 'order_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 2. Run Migrations

```bash
cd /var/www/ecommerce-api
sudo -u www-data php artisan migrate --force
```

### 3. Seed Database (Optional)

```bash
sudo -u www-data php artisan db:seed --force
```

---

## Nginx Configuration

### Create Nginx Site Configuration

```bash
sudo nano /etc/nginx/sites-available/ecommerce-api
```

Add the following configuration:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your-domain.com www.your-domain.com;
    root /var/www/ecommerce-api/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Rate limiting
    limit_req_zone $binary_remote_addr zone=api:10m rate=60r/m;
    location /api/ {
        limit_req zone=api burst=10 nodelay;
    }
}
```

### Enable Site

```bash
# Create symbolic link
sudo ln -s /etc/nginx/sites-available/ecommerce-api /etc/nginx/sites-enabled/

# Remove default site
sudo rm /etc/nginx/sites-enabled/default

# Test configuration
sudo nginx -t

# Restart Nginx
sudo systemctl restart nginx
```

---

## Queue Workers

### Configure Supervisor

```bash
sudo nano /etc/supervisor/conf.d/ecommerce-queue.conf
```

Add the following configuration:

```ini
[program:ecommerce-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/ecommerce-api/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/ecommerce-api/storage/logs/queue-worker.log
stopwaitsecs=3600
```

### Start Queue Workers

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start ecommerce-queue:*
```

### Check Queue Status

```bash
sudo supervisorctl status ecommerce-queue:*
```

---

## Cron Jobs

### Configure Laravel Scheduler

```bash
sudo crontab -u www-data -e
```

Add the following line:

```cron
* * * * * cd /var/www/ecommerce-api && php artisan schedule:run >> /dev/null 2>&1
```

### Register Scheduled Jobs

In `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Check low stock every hour
    $schedule->job(new \App\Jobs\CheckLowStockJob)->hourly();
    
    // Clean failed jobs every day
    $schedule->command('queue:prune-failed')->daily();
    
    // Backup database daily
    $schedule->command('backup:run')->daily()->at('02:00');
}
```

---

## SSL Configuration

### Install Certbot

```bash
sudo apt install certbot python3-certbot-nginx -y
```

### Obtain SSL Certificate

```bash
sudo certbot --nginx -d your-domain.com -d www.your-domain.com
```

### Auto-Renewal

```bash
# Test renewal
sudo certbot renew --dry-run

# Certbot automatically sets up auto-renewal via systemd timer
sudo systemctl status certbot.timer
```

---

## Performance Optimization

### 1. OPcache Configuration

Edit PHP configuration:
```bash
sudo nano /etc/php/8.2/fpm/php.ini
```

Add/update:
```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
```

### 2. PHP-FPM Optimization

```bash
sudo nano /etc/php/8.2/fpm/pool.d/www.conf
```

Update:
```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 20
pm.max_requests = 500
```

Restart PHP-FPM:
```bash
sudo systemctl restart php8.2-fpm
```

### 3. Redis Configuration

```bash
sudo nano /etc/redis/redis.conf
```

Update:
```conf
maxmemory 256mb
maxmemory-policy allkeys-lru
```

Restart Redis:
```bash
sudo systemctl restart redis-server
```

### 4. Laravel Optimization

```bash
cd /var/www/ecommerce-api

# Cache configuration
sudo -u www-data php artisan config:cache

# Cache routes
sudo -u www-data php artisan route:cache

# Cache views
sudo -u www-data php artisan view:cache

# Optimize autoloader
sudo -u www-data composer dump-autoload --optimize
```

---

## Monitoring & Logging

### 1. Application Logs

Location: `/var/www/ecommerce-api/storage/logs/laravel.log`

Monitor logs:
```bash
tail -f /var/www/ecommerce-api/storage/logs/laravel.log
```

### 2. Nginx Logs

Access log: `/var/log/nginx/access.log`
Error log: `/var/log/nginx/error.log`

### 3. Queue Logs

Location: `/var/www/ecommerce-api/storage/logs/queue-worker.log`

### 4. Log Rotation

```bash
sudo nano /etc/logrotate.d/ecommerce-api
```

Add:
```
/var/www/ecommerce-api/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
}
```

### 5. Health Check Endpoint

Create a health check route in `routes/api.php`:

```php
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now(),
        'database' => DB::connection()->getPdo() ? 'connected' : 'disconnected',
        'redis' => Redis::connection()->ping() ? 'connected' : 'disconnected'
    ]);
});
```

---

## Backup Strategy

### Database Backup

```bash
# Manual backup
mysqldump -u order_user -p order_management > backup_$(date +%Y%m%d).sql

# Automated daily backup
sudo crontab -e
```

Add:
```cron
0 2 * * * mysqldump -u order_user -pyour_password order_management | gzip > /var/backups/order_$(date +\%Y\%m\%d).sql.gz
```

### File Backup

```bash
# Backup storage directory
sudo tar -czf /var/backups/storage_$(date +%Y%m%d).tar.gz /var/www/ecommerce-api/storage
```

---

## Security Checklist

- ✅ Set `APP_DEBUG=false` in production
- ✅ Use strong database passwords
- ✅ Configure firewall (ufw)
- ✅ Enable Redis password authentication
- ✅ Install SSL certificate
- ✅ Set proper file permissions (755 for directories, 644 for files)
- ✅ Disable directory listing
- ✅ Configure rate limiting
- ✅ Keep software updated
- ✅ Use environment variables for secrets
- ✅ Configure CORS properly

---

## Rollback Procedure

If deployment fails:

```bash
# Stop queue workers
sudo supervisorctl stop ecommerce-queue:*

# Rollback code
cd /var/www/ecommerce-api
# Restore previous backup files

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rollback migrations (if needed)
php artisan migrate:rollback

# Restart services
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx
sudo supervisorctl start ecommerce-queue:*
```

---

## Troubleshooting

### Permission Issues

```bash
sudo chown -R www-data:www-data /var/www/ecommerce-api
sudo chmod -R 755 /var/www/ecommerce-api
sudo chmod -R 775 /var/www/ecommerce-api/storage
sudo chmod -R 775 /var/www/ecommerce-api/bootstrap/cache
```

### Queue Not Processing

```bash
# Check queue status
sudo supervisorctl status ecommerce-queue:*

# Restart queue workers
sudo supervisorctl restart ecommerce-queue:*

# Check logs
tail -f /var/www/ecommerce-api/storage/logs/queue-worker.log
```

### Database Connection Issues

```bash
# Test connection
php artisan tinker
>>> DB::connection()->getPdo();

# Check MySQL status
sudo systemctl status mysql
```

### Redis Connection Issues

```bash
# Test Redis
redis-cli ping

# Check Redis status
sudo systemctl status redis-server
```

---

## Post-Deployment Checklist

- [ ] Verify all migrations ran successfully
- [ ] Test API endpoints with Postman
- [ ] Check queue workers are running
- [ ] Verify cron jobs are scheduled
- [ ] Test email notifications
- [ ] Verify PDF generation
- [ ] Check SSL certificate
- [ ] Monitor error logs for 24 hours
- [ ] Test rate limiting
- [ ] Verify backup scripts
- [ ] Load test the application
- [ ] Update DNS records (if needed)

---

## Support

For issues or questions:
- Email: your.email@example.com

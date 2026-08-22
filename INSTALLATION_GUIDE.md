# Installation Guide

Complete step-by-step installation guide for the E-Commerce Order Management System.

## 📋 Table of Contents
1. [Prerequisites](#prerequisites)
2. [Windows Installation](#windows-installation)
3. [Linux/Mac Installation](#linuxmac-installation)
4. [Verification](#verification)
5. [Troubleshooting](#troubleshooting)

---

## Prerequisites

Before you begin, ensure you have the following installed on your system:

### Required Software
- **PHP 8.2+** with required extensions
- **Composer** (latest version)
- **MySQL 8.0+** or **MariaDB 10.6+**
- **Redis 6.0+** (for caching and queues)

### Required PHP Extensions
- pdo
- pdo_mysql
- mbstring
- xml
- bcmath
- curl
- zip
- redis

---

## Windows Installation

### Step 1: Install Prerequisites

#### 1.1 Install PHP
1. Download PHP 8.2+ from [windows.php.net](https://windows.php.net/download/)
2. Extract to `C:\php`
3. Add `C:\php` to system PATH
4. Verify: `php --version`

#### 1.2 Install Composer
1. Download from [getcomposer.org](https://getcomposer.org/download/)
2. Run the installer
3. Verify: `composer --version`

#### 1.3 Install MySQL
1. Download MySQL Installer from [mysql.com](https://dev.mysql.com/downloads/installer/)
2. Run installer and select "Developer Default"
3. Set root password during installation
4. Verify: `mysql --version`

#### 1.4 Install Redis (for Windows)
1. Download Redis for Windows release archive
2. Extract and run `redis-server.exe`
3. Or use Docker: `docker run -d -p 6379:6379 redis`

### Step 2: Set Up Application Directory

```cmd
cd C:\
mkdir Projects
cd Projects
# Copy ORDPRO folder into ecommerce-api
cd ecommerce-api
```

### Step 3: Install Dependencies

```cmd
composer install --ignore-platform-req=ext-zip
```

**Note:** The `--ignore-platform-req=ext-zip` flag is needed if you don't have the zip extension installed.

### Step 4: Environment Configuration

```cmd
copy .env.example .env
```

Edit `.env` file with your preferred text editor:

```env
APP_NAME="E-Commerce Order Management"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=order_management
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

CACHE_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Step 5: Generate Application Keys

```cmd
php artisan key:generate
php artisan jwt:secret
```

### Step 6: Create Database

```cmd
mysql -u root -p
```

In MySQL prompt:
```sql
CREATE DATABASE order_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### Step 7: Run Migrations

```cmd
php artisan migrate
```

### Step 8: Seed Database

```cmd
php artisan db:seed
```

This creates:
- 3 roles (Admin, Vendor, Customer)
- 9 users (1 admin, 3 vendors, 5 customers)
- 15 sample products with inventory

### Step 9: Start Development Server

Open **two separate command prompts**:

**Terminal 1 - Application Server:**
```cmd
php artisan serve
```

**Terminal 2 - Queue Worker:**
```cmd
php artisan queue:work
```

### Step 10: Test the Application

Visit: `http://localhost:8000/api/v1`

Test with default credentials:
- Admin: `admin@example.com` / `password`
- Vendor: `vendor1@example.com` / `password`
- Customer: `customer1@example.com` / `password`

---

## Linux/Mac Installation

### Step 1: Install Prerequisites

#### Ubuntu/Debian

```bash
# Update package list
sudo apt update

# Install PHP 8.2 and extensions
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install php8.2-cli php8.2-fpm php8.2-mysql php8.2-redis \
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
```

#### macOS (using Homebrew)

```bash
# Install PHP
brew install php@8.2

# Install Composer
brew install composer

# Install MySQL
brew install mysql
brew services start mysql

# Install Redis
brew install redis
brew services start redis
```

### Step 2: Set Up Application Directory

```bash
cd ~
mkdir projects
cd projects
cp -r /path/to/ORDPRO ecommerce-api
cd ecommerce-api
```

### Step 3: Install Dependencies

```bash
composer install --ignore-platform-req=ext-zip
```

### Step 4: Environment Configuration

```bash
cp .env.example .env
nano .env  # or use vim, code, etc.
```

Update database credentials and other settings.

### Step 5: Set Permissions

```bash
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

### Step 6: Generate Application Keys

```bash
php artisan key:generate
php artisan jwt:secret
```

### Step 7: Create Database

```bash
mysql -u root -p
```

In MySQL prompt:
```sql
CREATE DATABASE order_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'order_user'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON order_management.* TO 'order_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Update `.env`:
```env
DB_USERNAME=order_user
DB_PASSWORD=your_password
```

### Step 8: Run Migrations

```bash
php artisan migrate
```

### Step 9: Seed Database

```bash
php artisan db:seed
```

### Step 10: Start Development Server

Open **two separate terminals**:

**Terminal 1 - Application Server:**
```bash
php artisan serve
```

**Terminal 2 - Queue Worker:**
```bash
php artisan queue:work
```

Visit: `http://localhost:8000/api/v1`

---

## Verification

### Automated Verification

Run the verification script to check if everything is configured correctly:

**Linux/Mac:**
```bash
chmod +x verify-setup.sh
./verify-setup.sh
```

**Windows:**
```cmd
verify-setup.bat
```

### Manual Verification

#### 1. Check PHP Version
```bash
php --version
# Should be 8.2.0 or higher
```

#### 2. Check PHP Extensions
```bash
php -m | grep pdo
php -m | grep redis
php -m | grep mbstring
```

#### 3. Test Database Connection
```bash
php artisan tinker
>>> DB::connection()->getPdo();
>>> exit
```

#### 4. Test Redis Connection
```bash
redis-cli ping
# Should return: PONG
```

#### 5. Verify Migrations
```bash
php artisan migrate:status
```

#### 6. Test API Endpoint
```bash
curl http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
```

---

## Troubleshooting

### Issue: "Class 'Redis' not found"

**Solution:**
```bash
# Install PHP Redis extension
sudo apt install php8.2-redis  # Ubuntu/Debian
brew install php-redis         # macOS

# Restart PHP-FPM (if using)
sudo systemctl restart php8.2-fpm
```

### Issue: "Access denied for user 'root'@'localhost'"

**Solution:**
1. Check MySQL credentials in `.env`
2. Reset MySQL root password if needed:
```bash
sudo mysql
ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY 'new_password';
FLUSH PRIVILEGES;
EXIT;
```

### Issue: "SQLSTATE[HY000] [2002] Connection refused"

**Solution:**
1. Ensure MySQL is running:
```bash
sudo systemctl status mysql      # Linux
brew services list              # macOS
```

2. Start MySQL if not running:
```bash
sudo systemctl start mysql       # Linux
brew services start mysql       # macOS
```

### Issue: "419 | Page Expired" or CSRF Token Mismatch

**Solution:**
API routes don't use CSRF. Ensure you're using `/api/v1/` prefix.

### Issue: Permission Denied on Storage

**Solution:**
```bash
# Linux/Mac
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# Or for development
chmod -R 777 storage bootstrap/cache
```

**Windows:**
Right-click folder → Properties → Security → Edit → Add full control for your user.

### Issue: "No application encryption key has been specified"

**Solution:**
```bash
php artisan key:generate
```

### Issue: JWT Secret Not Set

**Solution:**
```bash
php artisan jwt:secret
```

### Issue: Queue Jobs Not Processing

**Solution:**
1. Start queue worker:
```bash
php artisan queue:work
```

2. Check failed jobs:
```bash
php artisan queue:failed
```

3. Retry failed jobs:
```bash
php artisan queue:retry all
```

### Issue: Composer Install Fails with "Your requirements could not be resolved"

**Solution:**
```bash
composer install --ignore-platform-reqs
# or
composer install --ignore-platform-req=ext-zip
```

### Issue: Port 8000 Already in Use

**Solution:**
```bash
# Use different port
php artisan serve --port=8001
```

### Issue: Redis Connection Failed

**Solution:**
1. Check if Redis is running:
```bash
redis-cli ping
```

2. Start Redis:
```bash
# Linux
sudo systemctl start redis-server

# macOS
brew services start redis

# Windows
redis-server.exe
```

---

## Next Steps

After successful installation:

1. **Import Postman Collection**
   - Open Postman
   - Import `postman_collection.json`
   - Set `base_url` variable to `http://localhost:8000/api/v1`

2. **Run Tests**
   ```bash
   php artisan test
   ```

3. **Read Documentation**
   - `README.md` - Project overview
   - `API_DOCUMENTATION.md` - Complete API reference
   - `TESTING_GUIDE.md` - Testing instructions
   - `QUICK_REFERENCE.md` - Common commands

4. **Explore the API**
   - Login: `POST /api/v1/auth/login`
   - Products: `GET /api/v1/products`
   - Orders: `POST /api/v1/orders`

---

## Default Credentials

After seeding:

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@example.com | password |
| Vendor | vendor1@example.com | password |
| Vendor | vendor2@example.com | password |
| Vendor | vendor3@example.com | password |
| Customer | customer1@example.com | password |
| Customer | customer2@example.com | password |

---

## Getting Help

- **Documentation:** See `API_DOCUMENTATION.md` and other `.md` files
- **API Reference:** `API_DOCUMENTATION.md`
- **Quick Commands:** `QUICK_REFERENCE.md`
- **Email:** your.email@example.com

---

## Development Tools

### Recommended IDE/Editors
- **PHPStorm** (recommended)
- **VS Code** with PHP extensions
- **Sublime Text**

### Useful Extensions (VS Code)
- PHP Intelephense
- Laravel Extension Pack
- Laravel Blade Snippets
- REST Client

### Database Tools
- **MySQL Workbench**
- **phpMyAdmin**
- **DBeaver**
- **TablePlus**

### API Testing Tools
- **Postman** (collection provided)
- **Insomnia**
- **cURL** (command line)

---

## Summary Checklist

- [ ] PHP 8.2+ installed and in PATH
- [ ] Composer installed
- [ ] MySQL installed and running
- [ ] Redis installed and running
- [ ] Application directory set up
- [ ] Dependencies installed (`composer install`)
- [ ] `.env` file configured
- [ ] Application key generated
- [ ] JWT secret generated
- [ ] Database created
- [ ] Migrations run
- [ ] Database seeded
- [ ] Development server started
- [ ] Queue worker started
- [ ] API tested and working

**If all items are checked, you're ready to start developing! 🎉**

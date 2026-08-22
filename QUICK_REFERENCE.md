# Developer Quick Reference

Quick reference guide for common tasks and commands.

## Table of Contents
- [Artisan Commands](#artisan-commands)
- [Database Operations](#database-operations)
- [Queue & Jobs](#queue--jobs)
- [Testing](#testing)
- [Cache Operations](#cache-operations)
- [Common Tasks](#common-tasks)
- [Troubleshooting](#troubleshooting)

---

## Artisan Commands

### Application
```bash
# Start development server
php artisan serve

# Generate application key
php artisan key:generate

# Clear all caches
php artisan optimize:clear

# Cache config, routes, and views
php artisan optimize
```

### JWT Authentication
```bash
# Generate JWT secret key
php artisan jwt:secret

# Refresh JWT secret (invalidates all tokens)
php artisan jwt:secret --force
```

### Database
```bash
# Run all migrations
php artisan migrate

# Rollback last migration
php artisan migrate:rollback

# Rollback all migrations
php artisan migrate:reset

# Fresh migration (drop all tables and re-run)
php artisan migrate:fresh

# Fresh migration with seeding
php artisan migrate:fresh --seed

# Seed database
php artisan db:seed

# Seed specific seeder
php artisan db:seed --class=RoleSeeder
```

### Queue
```bash
# Start queue worker
php artisan queue:work

# Start queue worker for specific connection
php artisan queue:work redis

# Process one job
php artisan queue:work --once

# Restart all queue workers
php artisan queue:restart

# List failed jobs
php artisan queue:failed

# Retry failed job
php artisan queue:retry {id}

# Retry all failed jobs
php artisan queue:retry all

# Delete failed job
php artisan queue:forget {id}

# Flush all failed jobs
php artisan queue:flush
```

### Cache
```bash
# Clear application cache
php artisan cache:clear

# Clear config cache
php artisan config:clear

# Clear route cache
php artisan route:clear

# Clear view cache
php artisan view:clear

# Cache config
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache
```

### Make Commands
```bash
# Create controller
php artisan make:controller Api/V1/ProductController

# Create model with migration and factory
php artisan make:model Product -mf

# Create migration
php artisan make:migration create_products_table

# Create seeder
php artisan make:seeder ProductSeeder

# Create factory
php artisan make:factory ProductFactory

# Create service
php artisan make:service ProductService

# Create repository
php artisan make:repository ProductRepository

# Create request
php artisan make:request ProductRequest

# Create resource
php artisan make:resource ProductResource

# Create job
php artisan make:job SendOrderEmail

# Create event
php artisan make:event OrderCreated

# Create listener
php artisan make:listener HandleOrderCreated

# Create middleware
php artisan make:middleware CheckRole

# Create test
php artisan make:test ProductTest
php artisan make:test ProductTest --unit
```

---

## Database Operations

### MySQL Commands
```bash
# Connect to MySQL
mysql -u root -p

# Show databases
SHOW DATABASES;

# Use database
USE order_management;

# Show tables
SHOW TABLES;

# Describe table structure
DESCRIBE products;

# Show table indexes
SHOW INDEX FROM products;

# Show table size
SELECT 
    table_name AS 'Table',
    round(((data_length + index_length) / 1024 / 1024), 2) 'Size (MB)'
FROM information_schema.TABLES 
WHERE table_schema = 'order_management';
```

### Laravel Tinker
```bash
# Start Tinker
php artisan tinker

# Test database connection
>>> DB::connection()->getPdo();

# Get all users
>>> User::all();

# Create user
>>> User::create(['name' => 'Test', 'email' => 'test@test.com', 'password' => bcrypt('password'), 'role_id' => 3]);

# Find user by ID
>>> User::find(1);

# Update user
>>> User::find(1)->update(['name' => 'Updated Name']);

# Delete user
>>> User::find(1)->delete();

# Count records
>>> Product::count();

# Run raw query
>>> DB::select('SELECT * FROM products LIMIT 5');

# Test Redis connection
>>> Redis::ping();

# Set Redis value
>>> Redis::set('test', 'value');

# Get Redis value
>>> Redis::get('test');
```

---

## Queue & Jobs

### Dispatching Jobs
```php
// Dispatch immediately
SendOrderEmailJob::dispatch($order);

// Dispatch with delay
SendOrderEmailJob::dispatch($order)->delay(now()->addMinutes(5));

// Dispatch to specific queue
SendOrderEmailJob::dispatch($order)->onQueue('emails');

// Dispatch after response
SendOrderEmailJob::dispatchAfterResponse($order);

// Dispatch conditionally
SendOrderEmailJob::dispatchIf($condition, $order);

// Chain jobs
SendOrderEmailJob::withChain([
    new GenerateInvoicePdfJob($order),
    new NotifyVendorJob($order),
])->dispatch($order);
```

### Monitoring Queues
```bash
# Monitor queue in real-time
php artisan queue:monitor redis:default,redis:emails --max=100

# Listen to queue with verbose output
php artisan queue:listen --verbose

# Work queue with memory limit
php artisan queue:work --memory=512

# Work queue with timeout
php artisan queue:work --timeout=60
```

---

## Testing

### PHPUnit
```bash
# Run all tests
php artisan test

# Run with coverage
php artisan test --coverage

# Run specific test file
php artisan test tests/Feature/AuthTest.php

# Run specific test method
php artisan test --filter test_user_can_login

# Run tests in parallel
php artisan test --parallel

# Stop on first failure
php artisan test --stop-on-failure

# Generate HTML coverage report
php artisan test --coverage-html coverage
```

### Factory Usage
```php
// Create single model
$user = User::factory()->create();

// Create multiple models
$products = Product::factory()->count(10)->create();

// Create with specific attributes
$admin = User::factory()->create(['role_id' => 1]);

// Create without persisting
$user = User::factory()->make();

// Create with relationships
$product = Product::factory()
    ->hasInventory()
    ->hasVariants(3)
    ->create();
```

---

## Cache Operations

### Redis Commands
```bash
# Connect to Redis CLI
redis-cli

# Ping Redis
PING

# List all keys
KEYS *

# Get value
GET key_name

# Set value with expiration
SET key_name value EX 3600

# Delete key
DEL key_name

# Flush all keys
FLUSHALL

# Monitor Redis commands
MONITOR

# Get memory usage
INFO memory
```

### Laravel Cache
```php
// Store in cache
Cache::put('key', 'value', 3600);

// Store forever
Cache::forever('key', 'value');

// Get from cache
$value = Cache::get('key');

// Get or default
$value = Cache::get('key', 'default');

// Remember (get or store)
$value = Cache::remember('key', 3600, function () {
    return DB::table('users')->get();
});

// Check if exists
if (Cache::has('key')) {
    // ...
}

// Delete from cache
Cache::forget('key');

// Increment/Decrement
Cache::increment('counter');
Cache::decrement('counter');

// Add if not exists
Cache::add('key', 'value', 3600);

// Pull (get and delete)
$value = Cache::pull('key');
```

---

## Common Tasks

### Adding New Endpoint

1. **Create Route** (`routes/api.php`)
```php
Route::get('/products/{id}', [ProductController::class, 'show']);
```

2. **Create Controller Method**
```php
public function show($id)
{
    $product = $this->productService->findById($id);
    return $this->successResponse(new ProductResource($product));
}
```

3. **Add Service Method**
```php
public function findById($id)
{
    return $this->repository->find($id);
}
```

4. **Add Repository Method**
```php
public function find($id)
{
    return Product::find($id);
}
```

**Note:** Eager loading is handled in the controller where needed:
```php
// In controller show method
$product = $this->productService->findById($id);
$product->load(['vendor', 'inventory']); // Load only when displaying
return new ProductResource($product);
```

5. **Create Test**
```php
/** @test */
public function it_can_get_product_details()
{
    $product = Product::factory()->create();
    
    $response = $this->actingAs($this->user)
        ->getJson("/api/v1/products/{$product->id}");
    
    $response->assertStatus(200);
}
```

### Adding New Queue Job

1. **Create Job**
```bash
php artisan make:job ProcessOrderJob
```

2. **Implement Handle Method**
```php
public function handle()
{
    // Job logic here
}
```

3. **Dispatch Job**
```php
ProcessOrderJob::dispatch($order);
```

4. **Add to Supervisor** (Production)
```ini
[program:process-order-queue]
command=php /var/www/app/artisan queue:work --queue=orders
```

### Adding New Event & Listener

1. **Create Event**
```bash
php artisan make:event OrderCreated
```

2. **Create Listener**
```bash
php artisan make:listener HandleOrderCreated --event=OrderCreated
```

3. **Register in EventServiceProvider**
```php
protected $listen = [
    OrderCreated::class => [
        HandleOrderCreated::class,
    ],
];
```

4. **Fire Event**
```php
event(new OrderCreated($order));
```

---

## Troubleshooting

### Permission Issues
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### Clear All Caches
```bash
php artisan optimize:clear
composer dump-autoload
```

### Fix Database Connection
```bash
# Test connection
php artisan tinker
>>> DB::connection()->getPdo();

# Check .env file
cat .env | grep DB_
```

### Queue Not Processing
```bash
# Restart queue workers
php artisan queue:restart

# Check failed jobs
php artisan queue:failed

# Clear failed jobs
php artisan queue:flush
```

### JWT Token Issues
```bash
# Regenerate JWT secret
php artisan jwt:secret --force

# Clear config cache
php artisan config:clear
```

### Migration Issues
```bash
# Rollback and re-run
php artisan migrate:rollback
php artisan migrate

# Fresh start
php artisan migrate:fresh --seed
```

---

## Environment Variables Quick Reference

```env
# App
APP_NAME="E-Commerce Order Management"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=order_management
DB_USERNAME=root
DB_PASSWORD=

# Cache & Queue
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# JWT
JWT_TTL=60
JWT_REFRESH_TTL=20160

# Mail
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525

# Custom
LOW_STOCK_THRESHOLD=10
API_RATE_LIMIT=60
```

---

## API Testing with cURL

```bash
# Register
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{"role_id":3,"name":"John Doe","email":"john@example.com","password":"password","password_confirmation":"password"}'

# Login
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'

# Get products (with auth)
curl -X GET http://localhost:8000/api/v1/products \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"

# Create product
curl -X POST http://localhost:8000/api/v1/products \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Product","description":"Description","price":99.99,"sku":"SKU001","quantity":100}'
```

---

## Useful Aliases

Add to `~/.bashrc` or `~/.zshrc`:

```bash
# Laravel
alias pa="php artisan"
alias pam="php artisan migrate"
alias pas="php artisan serve"
alias pat="php artisan test"
alias paqw="php artisan queue:work"

# Composer
alias ci="composer install"
alias cu="composer update"
alias cda="composer dump-autoload"
```

---

## Performance Monitoring

```bash
# Check PHP-FPM status
sudo systemctl status php8.2-fpm

# Monitor Nginx logs
tail -f /var/log/nginx/access.log
tail -f /var/log/nginx/error.log

# Monitor Laravel logs
tail -f storage/logs/laravel.log

# Check Redis memory
redis-cli INFO memory

# Monitor MySQL queries
mysql -u root -p -e "SHOW PROCESSLIST;"

# Check disk usage
df -h

# Check memory usage
free -h

# Monitor system resources
htop
```

# Testing Guide

Complete testing documentation for the E-Commerce Order Management System.

## Table of Contents

1. [Test Setup](#test-setup)
2. [Running Tests](#running-tests)
3. [Feature Tests](#feature-tests)
4. [Unit Tests](#unit-tests)
5. [API Testing](#api-testing)
6. [Database Testing](#database-testing)
7. [Coverage Reports](#coverage-reports)

---

## Test Setup

### Prerequisites

```bash
# Ensure PHPUnit is installed
composer require --dev phpunit/phpunit

# Install testing dependencies
composer install
```

### Test Environment Configuration

Create a separate `.env.testing` file:

```bash
cp .env .env.testing
```

Update `.env.testing` with test-specific settings:

```env
APP_ENV=testing
APP_DEBUG=true

DB_CONNECTION=mysql
DB_DATABASE=order_management_test
DB_USERNAME=root
DB_PASSWORD=

CACHE_DRIVER=array
QUEUE_CONNECTION=sync
SESSION_DRIVER=array

MAIL_MAILER=log
```

### Create Test Database

```bash
# Login to MySQL
mysql -u root -p

# Create test database
CREATE DATABASE order_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### Run Migrations

```bash
php artisan migrate --env=testing
```

---

## Running Tests

### Run All Tests

```bash
# Using artisan
php artisan test

# Using PHPUnit directly
./vendor/bin/phpunit
```

### Run Specific Test Suite

```bash
# Feature tests only
php artisan test --testsuite=Feature

# Unit tests only
php artisan test --testsuite=Unit
```

### Run Specific Test File

```bash
php artisan test tests/Feature/AuthTest.php
```

### Run with Coverage

```bash
# Generate coverage report (requires Xdebug)
php artisan test --coverage

# Generate HTML coverage report
php artisan test --coverage-html coverage
```

### Run in Parallel

```bash
php artisan test --parallel
```

---

## Feature Tests

Feature tests verify that multiple components work together correctly.

### Authentication Tests

**File:** `tests/Feature/AuthTest.php`

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /** @test */
    public function user_can_register()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'role_id' => 3,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                    'token_type',
                    'expires_in'
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com'
        ]);
    }

    /** @test */
    public function user_cannot_register_with_existing_email()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'role_id' => 3,
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function user_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => ['user', 'token']
            ]);
    }

    /** @test */
    public function user_cannot_login_with_invalid_credentials()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Invalid credentials']);
    }

    /** @test */
    public function authenticated_user_can_get_profile()
    {
        $user = User::factory()->create();
        $token = auth()->tokenById($user->id);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email
                ]
            ]);
    }

    /** @test */
    public function user_can_logout()
    {
        $user = User::factory()->create();
        $token = auth()->tokenById($user->id);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200);
    }

    /** @test */
    public function user_can_refresh_token()
    {
        $user = User::factory()->create();
        $token = auth()->tokenById($user->id);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/refresh');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['token', 'token_type', 'expires_in']
            ]);
    }
}
```

### Product Tests

**File:** `tests/Feature/ProductTest.php`

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected $vendor;
    protected $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vendor = User::factory()->vendor()->create();
        $this->customer = User::factory()->customer()->create();
    }

    /** @test */
    public function authenticated_user_can_list_products()
    {
        Product::factory()->count(5)->create();

        $response = $this->actingAs($this->customer)
            ->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }

    /** @test */
    public function vendor_can_create_product()
    {
        $response = $this->actingAs($this->vendor)
            ->postJson('/api/v1/products', [
                'name' => 'Test Product',
                'description' => 'Test Description',
                'price' => 99.99,
                'sku' => 'TEST-001',
                'quantity' => 100
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Test Product');

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'sku' => 'TEST-001'
        ]);
    }

    /** @test */
    public function customer_cannot_create_product()
    {
        $response = $this->actingAs($this->customer)
            ->postJson('/api/v1/products', [
                'name' => 'Test Product',
                'price' => 99.99,
                'sku' => 'TEST-001',
                'quantity' => 100
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function vendor_can_update_own_product()
    {
        $product = Product::factory()->create(['vendor_id' => $this->vendor->id]);

        $response = $this->actingAs($this->vendor)
            ->putJson("/api/v1/products/{$product->id}", [
                'name' => 'Updated Product',
                'price' => 149.99,
                'sku' => $product->sku,
                'quantity' => 50
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product'
        ]);
    }

    /** @test */
    public function vendor_cannot_update_other_vendor_product()
    {
        $otherVendor = User::factory()->vendor()->create();
        $product = Product::factory()->create(['vendor_id' => $otherVendor->id]);

        $response = $this->actingAs($this->vendor)
            ->putJson("/api/v1/products/{$product->id}", [
                'name' => 'Updated Product',
                'price' => 149.99,
                'sku' => $product->sku,
                'quantity' => 50
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function user_can_search_products()
    {
        Product::factory()->create(['name' => 'Laptop Computer']);
        Product::factory()->create(['name' => 'Desktop Computer']);
        Product::factory()->create(['name' => 'Mobile Phone']);

        $response = $this->actingAs($this->customer)
            ->getJson('/api/v1/products?search=computer');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}
```

### Order Tests

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected $customer;
    protected $vendor;
    protected $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->customer()->create();
        $this->vendor = User::factory()->vendor()->create();
        $this->product = Product::factory()->create([
            'vendor_id' => $this->vendor->id,
            'price' => 99.99
        ]);
    }

    /** @test */
    public function customer_can_create_order()
    {
        $response = $this->actingAs($this->customer)
            ->postJson('/api/v1/orders', [
                'shipping_address' => '123 Test St, City, State 12345',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'quantity' => 2,
                        'unit_price' => 99.99
                    ]
                ]
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['id', 'order_number', 'total', 'status']
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $this->customer->id,
            'status' => 'pending'
        ]);
    }

    /** @test */
    public function order_creation_reserves_inventory()
    {
        $initialQuantity = $this->product->inventory->quantity;

        $this->actingAs($this->customer)
            ->postJson('/api/v1/orders', [
                'shipping_address' => '123 Test St, City, State 12345',
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'quantity' => 2,
                        'unit_price' => 99.99
                    ]
                ]
            ]);

        $this->product->inventory->refresh();
        $this->assertEquals(2, $this->product->inventory->reserved_quantity);
    }

    /** @test */
    public function customer_can_cancel_pending_order()
    {
        $order = Order::factory()->create([
            'customer_id' => $this->customer->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($this->customer)
            ->postJson("/api/v1/orders/{$order->id}/cancel");

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled'
        ]);
    }

    /** @test */
    public function customer_cannot_cancel_delivered_order()
    {
        $order = Order::factory()->create([
            'customer_id' => $this->customer->id,
            'status' => 'delivered'
        ]);

        $response = $this->actingAs($this->customer)
            ->postJson("/api/v1/orders/{$order->id}/cancel");

        $response->assertStatus(422);
    }

    /** @test */
    public function vendor_can_update_order_status()
    {
        $order = Order::factory()->create([
            'status' => 'pending'
        ]);

        $response = $this->actingAs($this->vendor)
            ->putJson("/api/v1/orders/{$order->id}/status", [
                'status' => 'processing'
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'processing'
        ]);
    }
}
```

---

## Unit Tests

Unit tests verify individual components in isolation.

### Repository Tests

**File:** `tests/Unit/ProductRepositoryTest.php`

```php
<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new ProductRepository(new Product());
    }

    /** @test */
    public function it_can_find_product_by_id()
    {
        $product = Product::factory()->create();

        $found = $this->repository->find($product->id);

        $this->assertEquals($product->id, $found->id);
    }

    /** @test */
    public function it_can_search_products()
    {
        Product::factory()->create(['name' => 'Laptop Computer']);
        Product::factory()->create(['name' => 'Desktop Computer']);
        Product::factory()->create(['name' => 'Phone']);

        $results = $this->repository->search('computer');

        $this->assertCount(2, $results);
    }

    /** @test */
    public function it_can_filter_by_vendor()
    {
        Product::factory()->count(3)->create(['vendor_id' => 1]);
        Product::factory()->count(2)->create(['vendor_id' => 2]);

        $results = $this->repository->findByVendor(1);

        $this->assertCount(3, $results);
    }
}
```

### Service Tests

```php
<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\ProductService;
use App\Repositories\ProductRepository;
use Mockery;

class ProductServiceTest extends TestCase
{
    /** @test */
    public function it_generates_slug_from_name()
    {
        $repository = Mockery::mock(ProductRepository::class);
        $service = new ProductService($repository);

        $slug = $service->generateSlug('Test Product Name');

        $this->assertEquals('test-product-name', $slug);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
```

---

## API Testing with Postman

### Import Collection

1. Open Postman
2. Click Import → Upload Files
3. Select `postman_collection.json`
4. Set environment variables:
    - `base_url`: `http://localhost:8000/api/v1`
    - `access_token`: (will be auto-populated after login)

### Test Workflow

1. **Register/Login** → Saves token automatically
2. **Create Product** → Test as vendor
3. **Create Order** → Test as customer
4. **Update Status** → Test as vendor/admin

---

## Database Testing

### Using RefreshDatabase Trait

```php
use Illuminate\Foundation\Testing\RefreshDatabase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    // Database is reset before each test
}
```

### Using Transactions

```php
use Illuminate\Foundation\Testing\DatabaseTransactions;

class ExampleTest extends TestCase
{
    use DatabaseTransactions;

    // Changes are rolled back after each test
}
```

### Factory Usage

```php
// Create single model
$user = User::factory()->create();

// Create multiple models
$products = Product::factory()->count(10)->create();

// Override attributes or use state methods
$admin = User::factory()->admin()->create();
$vendor = User::factory()->vendor()->create();
$customer = User::factory()->customer()->create();
```

---

## Coverage Reports

### Generate HTML Coverage

```bash
php artisan test --coverage-html coverage
```

Open `coverage/index.html` in browser.

### Target Coverage Goals

-   **Overall**: 80%+
-   **Controllers**: 90%+
-   **Services**: 95%+
-   **Repositories**: 95%+

---

## Best Practices

1. **Test Naming**: Use descriptive names that explain what is being tested
2. **One Assertion Per Test**: Keep tests focused and simple
3. **Setup and Teardown**: Use `setUp()` and `tearDown()` methods
4. **Mock External Dependencies**: Don't make real API calls or send emails in tests
5. **Test Edge Cases**: Include tests for error conditions and edge cases
6. **Keep Tests Fast**: Use in-memory databases where possible

---

## Common Issues

### Issue: Tests fail due to JWT secret

**Solution:**

```bash
php artisan jwt:secret --env=testing
```

### Issue: Database not found

**Solution:**

```bash
# Create test database
mysql -u root -p
CREATE DATABASE order_management_test;
```

### Issue: Permission denied on storage

**Solution:**

```bash
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

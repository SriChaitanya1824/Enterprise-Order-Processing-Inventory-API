# Enterprise Order Processing & Inventory API

[![Laravel](https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Redis](https://img.shields.io/badge/Redis-6.x-DC382D?style=for-the-badge&logo=redis&logoColor=white)](https://redis.io)
[![JWT](https://img.shields.io/badge/JWT-Auth-000000?style=for-the-badge&logo=json-web-tokens&logoColor=white)](https://jwt.io)
[![License](https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge)](LICENSE)

A production-ready, enterprise-grade RESTful API built on **Laravel 10+** for high-concurrency order processing, real-time inventory management, and automated fulfillment tracking. Built using clean architecture patterns, repository interfaces, decoupled service layers, and asynchronous queue workers.

---

## 🌟 Key Features

### 🛒 Product & Inventory Management
* **Full CRUD Operations**: Complete lifecycle management for products and product variants with SKU validation.
* **Real-time Stock Reservations**: Automatic stock holds on order placement to prevent overselling.
* **Smart Rollback & Deductions**: Inventory deductions trigger on order confirmation; cancellations automatically restore reserved quantities.
* **Low Stock Alerts**: Background queue jobs continuously monitor inventory and dispatch automated low-stock warnings.
* **Bulk CSV Import**: Import thousands of products concurrently with built-in validation rules.
* **Full-Text Search**: Optimized MySQL full-text indexing for high-speed product catalog searches.

### 📦 Order Processing Engine
* **Multi-Item Workflows**: Support for complex orders containing multiple items, dynamic totals calculation, and line item tracking.
* **Status Progression**: Full lifecycle tracking (`Pending` ➔ `Processing` ➔ `Shipped` ➔ `Delivered` | `Cancelled`).
* **Asynchronous PDF Invoicing**: Automatic PDF generation dispatched via background Redis queues.
* **Email Notifications**: Event-driven order updates sent asynchronously to customers and vendors.

### 🔐 Security & Access Control
* **JWT Authentication**: Secure JSON Web Token authentication with token rotation, refresh mechanisms, and blacklist support.
* **Role-Based Access Control (RBAC)**: Fine-grained permissions scoped across `Admin`, `Vendor`, and `Customer` roles.
* **Input Validation & Sanitization**: Dedicated Laravel Form Request classes for every endpoint.
* **Rate Limiting**: Configurable API throttling to protect endpoints against brute force attacks.

---

## 🏗️ Architecture Overview

The system follows **Clean Architecture** principles to enforce strict separation of concerns, maintainability, and testability.

```mermaid
graph TD
    Client[Client Application / Postman] --> Router[API Routes / Middleware]
    Router --> Auth[JWT & RBAC Middleware]
    Auth --> Controller[API Controllers]
    Controller --> Request[Form Requests Validation]
    Controller --> Action[Action Handlers / Commands]
    Action --> Service[Business Logic Services]
    Service --> Repo[Repository Interfaces]
    Repo --> Eloquent[Eloquent Models / Database]
    Service --> Events[Event Dispatcher]
    Events --> Queue[Redis Queue / Supervisor Workers]
    Queue --> Mail[Email Notifications]
    Queue --> PDF[Invoice PDF Generation]
```

### Core Architectural Patterns
1. **Repository Pattern**: Hides persistence logic behind interface contracts (`ProductRepositoryInterface`, `OrderRepositoryInterface`, `InventoryRepositoryInterface`).
2. **Service Layer**: Encapsulates core business rules (`AuthService`, `ProductService`, `OrderService`, `InventoryService`).
3. **Action / Command Objects**: Encapsulates single-responsibility complex operations (`ProcessOrderAction`, `CancelOrderAction`, `ImportProductsAction`).
4. **Event-Driven Architecture**: Decouples secondary side-effects using Events (`OrderCreated`, `OrderStatusChanged`, `LowStockDetected`) and Queue Jobs (`SendOrderEmailJob`, `GenerateInvoicePdfJob`, `CheckLowStockJob`).

---

## 📁 Directory Structure

```
ORDPRO/
├── app/
│   ├── Actions/            # Single-purpose action handlers (ProcessOrder, CancelOrder)
│   ├── Console/            # Scheduled tasks & kernel
│   ├── Events/             # Application events
│   ├── Exceptions/         # Custom exception handling
│   ├── Http/
│   │   ├── Controllers/    # RESTful API Controllers (v1)
│   │   ├── Middleware/     # JWT Auth & Role Check middleware
│   │   ├── Requests/       # Validation Form Request classes
│   │   └── Resources/      # API Transformer resources
│   ├── Jobs/               # Async queue jobs (Emails, PDF Invoices, Stock Checks)
│   ├── Listeners/          # Event listeners
│   ├── Models/             # Eloquent domain models (User, Order, Product, Inventory)
│   ├── Providers/          # Service providers & Repository bindings
│   ├── Repositories/       # Data Access Repositories & Interfaces
│   └── Services/           # Core business logic services
├── bootstrap/              # Framework startup configuration
├── config/                 # Application configuration files
├── database/
│   ├── factories/          # Model factories for testing
│   ├── migrations/         # Schema migrations
│   └── seeders/            # Initial dataset seeders
├── public/                 # Web server entry point
├── resources/
│   ├── views/
│   │   ├── emails/         # Responsive HTML email templates
│   │   └── pdf/            # Printable PDF invoice templates
├── routes/                 # API & Console route definitions
├── storage/                # Application logs, cache & generated PDFs
└── tests/                  # Automated Feature & Unit tests
```

---

## ⚡ Quick Start Guide

### Prerequisites
- **PHP**: `^8.2` (with `pdo`, `pdo_mysql`, `mbstring`, `bcmath`, `curl`, `redis` extensions)
- **Composer**: `^2.x`
- **MySQL / MariaDB**: `8.0+` / `10.6+`
- **Redis**: `6.x+`

### Installation Steps

1. **Clone the Repository**
   ```bash
   git clone https://github.com/SriChaitanya1824/Enterprise-Order-Processing-Inventory-API.git
   cd Enterprise-Order-Processing-Inventory-API
   ```

2. **Install Dependencies**
   ```bash
   composer install
   ```

3. **Configure Environment**
   ```bash
   cp .env.example .env
   ```
   Configure your database and Redis settings in `.env`:
   ```env
   APP_NAME="Enterprise Order API"
   APP_ENV=local
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=order_processing_db
   DB_USERNAME=root
   DB_PASSWORD=your_password

   QUEUE_CONNECTION=redis
   CACHE_DRIVER=redis
   REDIS_HOST=127.0.0.1
   REDIS_PORT=6379
   ```

4. **Generate Application Key & JWT Secret**
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```

5. **Run Migrations & Seed Sample Data**
   ```bash
   php artisan migrate --seed
   ```

6. **Start Application Server & Queue Workers**
   - Terminal 1 (API Server):
     ```bash
     php artisan serve
     ```
   - Terminal 2 (Queue Worker):
     ```bash
     php artisan queue:work redis
     ```

---

## 🔑 Default Credentials

After seeding the database (`php artisan db:seed`), the following test accounts are available:

| Role | Email | Password | Access Scope |
|---|---|---|---|
| **Admin** | `admin@example.com` | `password` | Full system access, all routes & user management |
| **Vendor** | `vendor1@example.com` | `password` | Manage own products, update assigned orders, stock management |
| **Customer** | `customer1@example.com` | `password` | Browse products, place orders, track & cancel own orders |

---

## 🔌 API Endpoints Summary

Base URL: `http://localhost:8000/api/v1`

### 🔑 Authentication (`/api/v1/auth`)
| Method | Endpoint | Description | Auth Required |
|---|---|---|---|
| `POST` | `/auth/register` | Register a new user | ❌ |
| `POST` | `/auth/login` | Authenticate user & return JWT token | ❌ |
| `POST` | `/auth/logout` | Invalidate current JWT token | ✅ |
| `POST` | `/auth/refresh` | Refresh JWT token | ✅ |
| `GET` | `/auth/me` | Fetch authenticated user profile | ✅ |

### 🛍️ Products (`/api/v1/products`)
| Method | Endpoint | Description | Auth / Role Required |
|---|---|---|---|
| `GET` | `/products` | List all products (supports search & filter) | ✅ Customer / Vendor / Admin |
| `GET` | `/products/{id}` | Get product details with variants & inventory | ✅ Customer / Vendor / Admin |
| `POST` | `/products` | Create a new product | ✅ Vendor / Admin |
| `PUT` | `/products/{id}` | Update product details | ✅ Vendor (Owner) / Admin |
| `DELETE` | `/products/{id}` | Soft delete product | ✅ Vendor (Owner) / Admin |
| `POST` | `/products/import` | Bulk import products via CSV | ✅ Vendor / Admin |

### 📦 Orders (`/api/v1/orders`)
| Method | Endpoint | Description | Auth / Role Required |
|---|---|---|---|
| `GET` | `/orders` | List orders (filtered by customer/vendor) | ✅ Customer / Vendor / Admin |
| `GET` | `/orders/{id}` | Get order details & line items | ✅ Customer / Vendor / Admin |
| `POST` | `/orders` | Place a new multi-item order | ✅ Customer |
| `PUT` | `/orders/{id}/status` | Update order status workflow | ✅ Vendor / Admin |
| `POST` | `/orders/{id}/cancel` | Cancel order & trigger inventory rollback | ✅ Customer (Owner) / Admin |

### 📊 Inventory (`/api/v1/inventory`)
| Method | Endpoint | Description | Auth / Role Required |
|---|---|---|---|
| `GET` | `/inventory/{id}` | Get product stock level & reserved counts | ✅ Vendor / Admin |
| `PUT` | `/inventory/{id}` | Update product stock quantity | ✅ Vendor (Owner) / Admin |
| `GET` | `/inventory/low-stock/list` | List items below low-stock threshold | ✅ Vendor / Admin |

---

## 🧪 Testing & Verification

The project comes with comprehensive **Feature** and **Unit** test suites using PHPUnit.

```bash
# Run all automated tests
php artisan test

# Run feature tests only
php artisan test --testsuite=Feature

# Run unit tests only
php artisan test --testsuite=Unit
```

---

## 📄 License

This project is open-source and licensed under the [MIT License](LICENSE).

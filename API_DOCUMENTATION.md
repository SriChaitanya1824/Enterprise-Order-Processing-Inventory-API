# API Documentation

## Base URL

```
http://localhost:8000/api/v1
```

## Authentication

All protected endpoints require JWT Bearer token authentication.

### Headers

```http
Authorization: Bearer {your-access-token}
Content-Type: application/json
Accept: application/json
```

---

## 1. Authentication Endpoints

### 1.1 Register User

**Endpoint:** `POST /auth/register`

**Access:** Public

**Request Body:**

```json
{
    "role_id": 3,
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "+1234567890",
    "address": "123 Main St"
}
```

**Validation Rules:**

-   `role_id`: required, integer, exists in roles table (1=Admin, 2=Vendor, 3=Customer)
-   `name`: required, string, max:255
-   `email`: required, email, unique
-   `password`: required, string, min:8, confirmed
-   `phone`: optional, string, max:20
-   `address`: optional, string

**Success Response (201):**

```json
{
    "message": "User registered successfully",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com",
            "role_id": 3,
            "created_at": "2024-01-01T00:00:00.000000Z"
        },
        "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
        "token_type": "bearer",
        "expires_in": 3600
    }
}
```

---

### 1.2 Login

**Endpoint:** `POST /auth/login`

**Access:** Public

**Request Body:**

```json
{
    "email": "admin@example.com",
    "password": "password"
}
```

**Success Response (200):**

```json
{
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "name": "Admin User",
            "email": "admin@example.com",
            "role_id": 1
        },
        "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
        "token_type": "bearer",
        "expires_in": 3600
    }
}
```

**Error Response (401):**

```json
{
    "message": "Invalid credentials"
}
```

---

### 1.3 Get Current User

**Endpoint:** `GET /auth/me`

**Access:** Authenticated

**Success Response (200):**

```json
{
    "message": "User details retrieved successfully",
    "data": {
        "id": 1,
        "name": "Admin User",
        "email": "admin@example.com",
        "role_id": 1,
        "role": {
            "id": 1,
            "name": "Admin"
        }
    }
}
```

---

### 1.4 Refresh Token

**Endpoint:** `POST /auth/refresh`

**Access:** Authenticated

**Success Response (200):**

```json
{
    "message": "Token refreshed successfully",
    "data": {
        "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
        "token_type": "bearer",
        "expires_in": 3600
    }
}
```

---

### 1.5 Logout

**Endpoint:** `POST /auth/logout`

**Access:** Authenticated

**Success Response (200):**

```json
{
    "message": "Successfully logged out"
}
```

---

## 2. Product Endpoints

### 2.1 List Products

**Endpoint:** `GET /products`

**Access:** Authenticated

**Query Parameters:**

-   `page` (optional): Page number, default: 1
-   `per_page` (optional): Items per page, default: 15
-   `search` (optional): Full-text search query

**Example:**

```
GET /products?page=1&per_page=15&search=laptop
```

**Success Response (200):**

```json
{
    "message": "Products retrieved successfully",
    "data": [
        {
            "id": 1,
            "name": "Premium Laptop",
            "slug": "premium-laptop",
            "description": "High-performance laptop",
            "price": "1299.99",
            "sku": "LAPTOP-001",
            "vendor_id": 2,
            "vendor": {
                "id": 2,
                "name": "Vendor One",
                "email": "vendor1@example.com"
            },
            "inventory": {
                "id": 1,
                "quantity": 50,
                "reserved_quantity": 5,
                "available_quantity": 45
            },
            "created_at": "2024-01-01T00:00:00.000000Z"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 3,
        "per_page": 15,
        "total": 42
    }
}
```

---

### 2.2 Get Product Details

**Endpoint:** `GET /products/{id}`

**Access:** Authenticated

**Success Response (200):**

```json
{
    "message": "Product retrieved successfully",
    "data": {
        "id": 1,
        "name": "Premium Laptop",
        "slug": "premium-laptop",
        "description": "High-performance laptop with latest specs",
        "price": "1299.99",
        "sku": "LAPTOP-001",
        "vendor_id": 2,
        "vendor": {
            "id": 2,
            "name": "Vendor One"
        },
        "variants": [],
        "inventory": {
            "id": 1,
            "quantity": 50,
            "reserved_quantity": 5,
            "available_quantity": 45
        }
    }
}
```

**Error Response (404):**

```json
{
    "message": "Product not found"
}
```

---

### 2.3 Create Product

**Endpoint:** `POST /products`

**Access:** Admin, Vendor

**Request Body:**

```json
{
    "name": "Premium Laptop",
    "description": "High-performance laptop",
    "price": 1299.99,
    "sku": "LAPTOP-001",
    "quantity": 50
}
```

**Validation Rules:**

-   `name`: required, string, max:255
-   `description`: optional, string
-   `price`: required, numeric, min:0
-   `sku`: required, string, unique, max:100
-   `quantity`: required, integer, min:0

**Success Response (201):**

```json
{
    "message": "Product created successfully",
    "data": {
        "id": 1,
        "name": "Premium Laptop",
        "slug": "premium-laptop",
        "price": "1299.99",
        "sku": "LAPTOP-001"
    }
}
```

---

### 2.4 Update Product

**Endpoint:** `PUT /products/{id}`

**Access:** Admin, Vendor (own products only)

**Request Body:**

```json
{
    "name": "Premium Laptop - Updated",
    "description": "Updated description",
    "price": 1199.99,
    "sku": "LAPTOP-001",
    "quantity": 45
}
```

**Success Response (200):**

```json
{
    "message": "Product updated successfully",
    "data": {
        "id": 1,
        "name": "Premium Laptop - Updated",
        "price": "1199.99"
    }
}
```

---

### 2.5 Delete Product

**Endpoint:** `DELETE /products/{id}`

**Access:** Admin, Vendor (own products only)

**Success Response (200):**

```json
{
    "message": "Product deleted successfully"
}
```

---

### 2.6 Import Products (CSV)

**Endpoint:** `POST /products/import`

**Access:** Admin, Vendor

**Request:**

-   Content-Type: `multipart/form-data`
-   Field: `file` (CSV file)

**CSV Format:**

```csv
name,description,price,sku,quantity
Product 1,Description 1,99.99,SKU001,100
Product 2,Description 2,149.99,SKU002,50
```

**Success Response (200):**

```json
{
    "message": "Products imported successfully",
    "data": {
        "imported": 2,
        "failed": 0
    }
}
```

---

## 3. Order Endpoints

### 3.1 List Orders

**Endpoint:** `GET /orders`

**Access:** Authenticated

-   Customers: See their own orders
-   Vendors: See orders containing their products
-   Admins: See all orders

**Query Parameters:**

-   `page` (optional): Page number
-   `per_page` (optional): Items per page
-   `status` (optional): Filter by status (pending, processing, shipped, delivered, cancelled)

**Success Response (200):**

```json
{
    "message": "Orders retrieved successfully",
    "data": [
        {
            "id": 1,
            "order_number": "ORD-20240101-0001",
            "customer_id": 3,
            "status": "pending",
            "subtotal": "199.98",
            "tax": "0.00",
            "shipping": "10.00",
            "total": "209.98",
            "shipping_address": "123 Main St",
            "customer": {
                "id": 3,
                "name": "John Doe",
                "email": "john@example.com"
            },
            "items": [
                {
                    "id": 1,
                    "product_id": 1,
                    "quantity": 2,
                    "unit_price": "99.99",
                    "subtotal": "199.98"
                }
            ],
            "created_at": "2024-01-01T00:00:00.000000Z"
        }
    ]
}
```

---

### 3.2 Get Order Details

**Endpoint:** `GET /orders/{id}`

**Access:** Authenticated (role-based visibility)

**Success Response (200):**

```json
{
    "message": "Order retrieved successfully",
    "data": {
        "id": 1,
        "order_number": "ORD-20240101-0001",
        "customer_id": 3,
        "status": "pending",
        "subtotal": "199.98",
        "tax": "0.00",
        "shipping": "10.00",
        "total": "209.98",
        "shipping_address": "123 Main St",
        "billing_address": "123 Main St",
        "customer": {
            "id": 3,
            "name": "John Doe"
        },
        "items": [
            {
                "id": 1,
                "product": {
                    "id": 1,
                    "name": "Premium Laptop"
                },
                "quantity": 2,
                "unit_price": "99.99",
                "subtotal": "199.98"
            }
        ]
    }
}
```

---

### 3.3 Create Order

**Endpoint:** `POST /orders`

**Access:** Customer

**Request Body:**

```json
{
    "shipping_address": "123 Main St, City, State 12345",
    "billing_address": "456 Billing St, City, State 12345",
    "notes": "Please deliver before 5pm",
    "items": [
        {
            "product_id": 1,
            "quantity": 2,
            "unit_price": 99.99
        },
        {
            "product_id": 2,
            "quantity": 1,
            "unit_price": 149.99
        }
    ]
}
```

**Validation Rules:**

-   `shipping_address`: required, string
-   `billing_address`: optional, string
-   `notes`: optional, string
-   `tax`: optional, numeric, min:0
-   `shipping`: optional, numeric, min:0
-   `items`: required, array, min:1
-   `items.*.product_id`: required, exists in products
-   `items.*.product_variant_id`: optional, exists in product_variants
-   `items.*.quantity`: required, integer, min:1
-   `items.*.unit_price`: required, numeric, min:0

**Success Response (201):**

```json
{
    "message": "Order created successfully",
    "data": {
        "id": 1,
        "order_number": "ORD-20240101-0001",
        "status": "pending",
        "subtotal": "349.97",
        "tax": "0.00",
        "shipping": "0.00",
        "total": "349.97"
    }
}
```

**Error Response (422):**

```json
{
    "message": "Insufficient inventory for product ID: 1"
}
```

---

### 3.4 Update Order Status

**Endpoint:** `PUT /orders/{id}/status`

**Access:** Admin, Vendor

**Request Body:**

```json
{
    "status": "processing"
}
```

**Valid Statuses:**

-   `pending`
-   `processing`
-   `shipped`
-   `delivered`
-   `cancelled`

**Success Response (200):**

```json
{
    "message": "Order status updated successfully",
    "data": {
        "id": 1,
        "status": "processing"
    }
}
```

---

### 3.5 Cancel Order

**Endpoint:** `POST /orders/{id}/cancel`

**Access:** Customer (own orders), Admin

**Success Response (200):**

```json
{
    "message": "Order cancelled successfully",
    "data": {
        "id": 1,
        "status": "cancelled"
    }
}
```

**Error Response (422):**

```json
{
    "message": "Only pending or processing orders can be cancelled"
}
```

---

## 4. Inventory Endpoints

### 4.1 Get Inventory

**Endpoint:** `GET /inventory/{id}`

**Access:** Admin, Vendor

**Success Response (200):**

```json
{
    "message": "Inventory retrieved successfully",
    "data": {
        "id": 1,
        "product_id": 1,
        "quantity": 100,
        "reserved_quantity": 10,
        "available_quantity": 90,
        "product": {
            "id": 1,
            "name": "Premium Laptop"
        }
    }
}
```

---

### 4.2 Update Inventory

**Endpoint:** `PUT /inventory/{id}`

**Access:** Admin, Vendor

**Request Body:**

```json
{
    "quantity": 100,
    "reserved_quantity": 5
}
```

**Validation Rules:**

-   `quantity`: required, integer, min:0
-   `reserved_quantity`: optional, integer, min:0

**Success Response (200):**

```json
{
    "message": "Inventory updated successfully",
    "data": {
        "id": 1,
        "quantity": 100,
        "reserved_quantity": 5,
        "available_quantity": 95
    }
}
```

---

### 4.3 Get Low Stock Items

**Endpoint:** `GET /inventory/low-stock/list`

**Access:** Admin, Vendor

**Query Parameters:**

-   `threshold` (optional): Stock threshold, default: 10

**Success Response (200):**

```json
{
    "message": "Low stock items retrieved successfully",
    "data": [
        {
            "id": 1,
            "product_id": 1,
            "quantity": 8,
            "product": {
                "id": 1,
                "name": "Premium Laptop",
                "sku": "LAPTOP-001"
            }
        }
    ]
}
```

---

## Error Responses

### 400 Bad Request

```json
{
    "message": "Invalid request data"
}
```

### 401 Unauthorized

```json
{
    "message": "Unauthenticated"
}
```

### 403 Forbidden

```json
{
    "message": "You do not have permission to perform this action"
}
```

### 404 Not Found

```json
{
    "message": "Resource not found"
}
```

### 422 Unprocessable Entity

```json
{
    "message": "The given data was invalid",
    "errors": {
        "email": ["The email field is required."],
        "password": ["The password must be at least 8 characters."]
    }
}
```

### 500 Internal Server Error

```json
{
    "message": "An error occurred while processing your request"
}
```

---

## Rate Limiting

-   Anonymous requests: 10 per minute
-   Authenticated users: 60 per minute
-   Admin users: 120 per minute

**Rate Limit Headers:**

```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
Retry-After: 60
```

---

## Pagination

All list endpoints support pagination with the following parameters:

**Query Parameters:**

-   `page`: Current page number (default: 1)
-   `per_page`: Items per page (default: 15, max: 100)

**Response Meta:**

```json
{
    "data": [...],
    "meta": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 15,
        "total": 72,
        "from": 1,
        "to": 15
    }
}
```

---

## Webhooks (Future Implementation)

### Order Status Changed

```json
{
    "event": "order.status_changed",
    "data": {
        "order_id": 1,
        "old_status": "pending",
        "new_status": "processing"
    }
}
```

### Low Stock Alert

```json
{
    "event": "inventory.low_stock",
    "data": {
        "product_id": 1,
        "quantity": 5,
        "threshold": 10
    }
}
```

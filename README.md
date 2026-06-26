# OMS — Order Management System

A Symfony 7 PHP application for managing customers, products, inventory, and orders through a web dashboard and REST API.

## Features

- **Customers** — create and manage customer records with shipping addresses
- **Products** — SKU-based catalog with pricing and stock tracking
- **Orders** — draft → pending → confirmed → processing → shipped → delivered lifecycle
- **Inventory** — stock is reserved on order confirmation and released on cancellation
- **Dashboard** — overview of order counts, recent activity, and low-stock alerts
- **REST API** — JSON endpoints under `/api` for integration

## Requirements

- PHP 8.2+
- Composer
- SQLite (default), or MySQL/PostgreSQL

## Quick Start

```bash
# Install dependencies (already done if cloned)
composer install

# Create database schema
php bin/console doctrine:migrations:migrate --no-interaction

# Load sample data
php bin/console app:seed

# Start the dev server
symfony server:start
# or: php -S localhost:8000 -t public
```

Open [http://localhost:8000](http://localhost:8000) for the dashboard.

## Order Status Flow

```
draft → pending → confirmed → processing → shipped → delivered
  ↓         ↓          ↓            ↓          ↓
 cancelled (from any non-terminal status except delivered)
```

Stock is decremented when an order moves to **confirmed** and restored if cancelled afterward.

## REST API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/dashboard` | Dashboard stats |
| GET/POST | `/api/customers` | List / create customers |
| GET/PUT | `/api/customers/{id}` | Show / update customer |
| GET/POST | `/api/products` | List / create products |
| GET/PUT | `/api/products/{id}` | Show / update product |
| GET/POST | `/api/orders` | List / create orders |
| GET | `/api/orders/{id}` | Order details |
| POST | `/api/orders/{id}/items` | Add line item |
| DELETE | `/api/orders/{id}/items/{itemId}` | Remove line item |
| POST | `/api/orders/{id}/submit` | Submit draft order |
| PATCH | `/api/orders/{id}/status` | Update status |
| PATCH | `/api/orders/{id}/pricing` | Set tax & shipping |

### Example: Create an order via API

```bash
# Create order
curl -X POST http://localhost:8000/api/orders \
  -H 'Content-Type: application/json' \
  -d '{"customerId": 1, "notes": "API order"}'

# Add item
curl -X POST http://localhost:8000/api/orders/1/items \
  -H 'Content-Type: application/json' \
  -d '{"productId": 1, "quantity": 2}'

# Submit
curl -X POST http://localhost:8000/api/orders/1/submit

# Confirm (reserves stock)
curl -X PATCH http://localhost:8000/api/orders/1/status \
  -H 'Content-Type: application/json' \
  -d '{"status": "confirmed"}'
```

## Database Configuration

SQLite is configured by default in `.env`. For PostgreSQL or MySQL, update `DATABASE_URL` in `.env.local`:

```env
# PostgreSQL
DATABASE_URL="postgresql://user:pass@127.0.0.1:5432/oms?serverVersion=16&charset=utf8"

# MySQL
DATABASE_URL="mysql://user:pass@127.0.0.1:3306/oms?serverVersion=8.0&charset=utf8mb4"
```

Then run migrations:

```bash
php bin/console doctrine:migrations:migrate
```

## Project Structure

```
src/
├── Command/          # Console commands (seed)
├── Controller/       # Web UI controllers
│   └── Api/          # REST API controllers
├── Entity/           # Doctrine entities
├── Enum/             # OrderStatus enum
├── Repository/       # Doctrine repositories
├── Serializer/       # API response normalizers
└── Service/          # Business logic (OrderService)
```

## License

MIT

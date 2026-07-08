# Sajian

Mini restaurant POS and online ordering system for small, owner-operated restaurants in Indonesia.

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP 8.3](https://img.shields.io/badge/PHP-8.3-8892BF.svg)](https://www.php.net/)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20.svg)](https://laravel.com/)
[![Livewire 4](https://img.shields.io/badge/Livewire-4-FB2C57.svg)](https://livewire.laravel.com/)

## About

Sajian ("serving" in Indonesian) is a single-user, owner-operated application that handles onsite POS, self-service online ordering, menu management, transaction history, and basic reports. Built for the Indonesian market with Indonesian UI labels and Rupiah pricing.

## Features

- **Online Self-Ordering** -- Public kiosk-style interface with category sidebar, product grid, cart, and checkout. Customers track their order status via invoice link.
- **Admin Dashboard** -- Today's orders, revenue, pending online orders, low stock alerts, and monthly summary.
- **Menu Management** -- Product CRUD with image upload, stock tracking, COGS, category assignment, and soft deletes.
- **Category Management** -- Category CRUD with image upload and auto-generated slugs.
- **Onsite POS / Cashier** -- Product search, cart, customer info, discounts, cash calculator with change.
- **Order Processing** -- View pending online orders, update status (waiting > processing > success/cancelled).
- **Transaction History** -- Filterable list of all completed transactions.
- **Reports** -- Date range filter with revenue and profit summary.
- **Settings** -- Profile, appearance, and security (2FA, password confirmation) via Laravel Fortify.

## Tech Stack

| Layer | Technology | Version |
|-------|-----------|---------|
| Language | PHP | 8.3 |
| Framework | Laravel | 13 |
| UI Components | Livewire + Flux UI | 4 + 2 |
| CSS | Tailwind CSS | 4 |
| Build Tool | Vite | 8 |
| Testing | Pest | 4 |
| Database | PostgreSQL | -- |
| Auth | Laravel Fortify | 1 |

## Requirements

- PHP 8.3+ (with `pgsql` extension)
- PostgreSQL
- Composer
- Node.js + npm

## Installation

```bash
# Clone the repository
git clone <repo-url>
cd laravel-sajian

# Install dependencies
composer install
npm install

# Copy environment file and generate app key
cp .env.example .env
php artisan key:generate
```

Configure your database in `.env`:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sajian
DB_USERNAME=sajian
DB_PASSWORD=sajian
```

Run migrations and seed the database:

```bash
php artisan migrate --seed
npm run build
```

Or use the setup script:

```bash
composer setup
```

Start the dev server:

```bash
composer dev
```

## Default Login

```
Email:    admin@sajian.test
Password: password
```

## Database Schema

| Table | Description |
|-------|-------------|
| `users` | Admin users (owner) |
| `categories` | Product categories with images |
| `customers` | Online ordering customers (name + phone) |
| `products` | Menu items with stock, COGS, pricing, soft deletes |
| `orders` | Orders (onsite/online) with invoice, payment status, order status |
| `order_details` | Order line items (qty, COGS, price, subtotal) |
| `general_settings` | Key-value store (store name, tagline, phone, WhatsApp, etc.) |

## Testing

```bash
php artisan test --compact
```

## Project Status

MVP is complete with all core features implemented.

**Phase 2 (planned):** WhatsApp notifications, charts for reports, voucher/promo codes, customer loyalty, thermal printer (ESC/POS).

**Phase 3 (planned):** Payment gateway integration (Midtrans/Xendit), multi-user/staff accounts.

## License

MIT

## Acknowledgements

- [Laravel](https://laravel.com/)
- [Livewire](https://livewire.laravel.com/)
- [Flux UI](https://fluxui.dev/)
- [Tailwind CSS](https://tailwindcss.com/)
- [Pest](https://pestphp.com/)

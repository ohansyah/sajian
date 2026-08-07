# Sajian — Project Memory

## Overview
Mini Resto MVP: handle **onsite POS**, **online ordering**, **menu management**, **transaction history**, and **basic reports**.
Single-user system (owner-operated).

## Tech Stack
- **Backend:** Laravel 13, Livewire 4
- **Frontend:** Flux 2, Blaze 1, Tailwind CSS 4
- **Database:** PostgreSQL (local), SQLite (tests)
- **Printing:** Browser `window.print()` for receipts

## Decisions Log
| Decision | Choice | Why |
|---|---|---|
| Online payment flow | COD / Manual confirmation | MVP simplicity, no gateway overhead |
| Printing | Browser window.print() | Zero setup, works everywhere |
| WhatsApp notification | Deferred to Phase 2 | Reduces MVP scope |
| WhatsApp session name | Configurable via env | `WHATSAPP_WEB_DEFAULT_SESSION` defaults to 'main' |
| UI Kit | Flux 2 (over DaisyUI) | Already installed, native Livewire integration |
| Online ordering audience | Public customer self-service | Core feature |
| Enum types | VARCHAR + model validation | More flexible than native PG enums |

## DB Schema

### tables

#### categories
| Column | Type | Index |
|---|---|---|
| id | Unsigned Big Integer | PK |
| name | Varchar | — |
| slug | Varchar | Unique |
| image | Varchar | — |
| created_at | Timestamp | — |
| updated_at | Timestamp | — |

#### customers
| Column | Type | Index |
|---|---|---|
| id | Unsigned Big Integer | PK |
| name | Varchar | — |
| phone | Varchar | Unique |
| created_at | Timestamp | — |
| updated_at | Timestamp | — |

#### products
| Column | Type | Index |
|---|---|---|
| id | Unsigned Big Integer | PK |
| name | Varchar | Index |
| description | Text | — |
| image | Varchar | — |
| stock | Unsigned Integer | Index |
| daily_stock | Unsigned Integer | — |
| cogs | Unsigned Integer | — |
| price | Unsigned Integer | — |
| is_active | Boolean | — |
| category_id | Unsigned Big Integer | FK → categories |
| deleted_at | Timestamp (soft delete) | — |
| created_at | Timestamp | — |
| updated_at | Timestamp | — |

#### orders
| Column | Type | Index |
|---|---|---|
| id | Unsigned Big Integer | PK |
| invoice | Varchar | Unique |
| user_id | Unsigned Big Integer (nullable) | FK → users |
| customer_id | Unsigned Big Integer (nullable) | FK → customers |
| type | Varchar(10) [onsite\|online] | Index |
| initial_price | Unsigned Integer | — |
| discount | Unsigned Integer | — |
| final_price | Unsigned Integer | — |
| payment_status | Varchar(20) [pending\|paid\|failed\|refunded] | Index |
| order_status | Varchar(20) [waiting\|processing\|success\|cancelled] | Index |
| payment_method | Varchar(10) [cash\|transfer] (nullable) | — |
| created_at | Timestamp | — |
| updated_at | Timestamp | — |

#### order_details
| Column | Type | Index |
|---|---|---|
| id | Unsigned Big Integer | PK |
| order_id | Unsigned Big Integer | FK → orders |
| product_id | Unsigned Big Integer | FK → products |
| qty | Unsigned Integer | — |
| cogs | Unsigned Integer | — |
| price | Unsigned Integer | — |
| subtotal | Unsigned Integer | — |
| created_at | Timestamp | — |
| updated_at | Timestamp | — |

#### general_settings
| Column | Type | Index |
|---|---|---|
| id | Unsigned Big Integer | PK |
| key | Varchar | Unique |
| value | Text | — |
| created_at | Timestamp | — |
| updated_at | Timestamp | — |

### Enums (stored as VARCHAR, validated in model)
- **order.type:** `onsite`, `online`
- **order.payment_status:** `pending`, `paid`, `failed`, `refunded`
- **order.order_status:** `waiting`, `processing`, `success`, `cancelled`
- **order.payment_method:** `cash`, `transfer`

## Route Map

```
Public
  GET   /                         Landing / Online menu (kiosk-style)
  GET   /order/status             Public order tracker (phone auto-fill + recent orders list)
  GET   /order/{id}/status        Track order status (phone + invoice, < 7 days)

Auth (Fortify)
  GET   /login                    Login form
  POST  /login                    Authenticate
  POST  /logout                   Logout

Admin (auth-protected)
  GET   /dashboard                Dashboard
  GET   /admin/menu               Menu management
  GET   /admin/categories         Category management
  GET   /admin/cashier            POS interface
  GET   /admin/orders             Order processing
  GET   /admin/history            Transaction history
  GET   /admin/reports            Reports dashboard

Settings (auth-protected)
  GET   /settings                 Redirect to profile
  GET   /settings/profile         Profile settings
  GET   /settings/whatsapp        WhatsApp settings (link to /whatsapp)
  GET   /settings/appearance      Appearance settings (verified)
  GET   /settings/security        Security settings (verified + password confirm)

WhatsApp (auth + web middleware)
  GET   /whatsapp                 WhatsApp dashboard
  GET   /whatsapp/sessions        Session management
  GET   /whatsapp/compose         Compose messages
  GET   /whatsapp/chats           Chat history
  GET   /whatsapp/groups          Groups
  GET   /whatsapp/contacts        Contacts
  GET   /whatsapp/webhooks        Webhooks log
  GET   /whatsapp/status          Status
```

## Livewire Components
| Component | Purpose | Location |
|---|---|---|
| MenuManager | Product CRUD, stock tracking | `admin/menu` |
| CategoryManager | Category CRUD with images | `admin/categories` |
| CashierPos | Search/add items, cart, discount, cash calculator, checkout | `admin/cashier` |
| OnlineMenu | Kiosk-style public ordering, cart, checkout | `/` (landing) |
| OrderProcessor | List pending orders, change status | `admin/orders` |
| OrderTracker | Public order status tracking (phone auto-fill, recent orders list, < 7 days) | `/order/{id}/status` |
| HistoryList | Filterable transaction history | `admin/history` |
| ReportView | Date range filter, revenue/profit summary | `admin/reports` |
| WhatsAppSettings | Link to WhatsApp dashboard | `settings/whatsapp` |
| DashboardSummary | Today's summary cards (online waiting/processing queue, done online/offline) | `dashboard` |

## Public Client-Side State (Cookies, 7-day lifetime)

- **`sajian_customer`** = `{"name":"...","phone":"..."}` — onboarded public customer profile. Mandatory welcome gate collects name + phone on first visit; checkout auto-prefills from this cookie.
- **`sajian_cart`** = `{"<product_id>":"<qty>"}` — minimal cart payload. Server **rehydrates** each item from DB on mount (fresh name/price/cogs, drops inactive/out-of-stock, clamps qty to stock). Written on every cart mutation; cleared on checkout success and "Pesan Lagi".
- No server-side device identity, no migration. Cart scoped per browser; order access via phone + invoice verification (7-day window).

## Model Relationships

```
User → hasMany → Order
Customer → hasMany → Order
Category → hasMany → Product
Order → belongsTo → User, Customer
Order → hasMany → OrderDetail
OrderDetail → belongsTo → Order, Product
Product → belongsTo → Category
Product → hasMany → OrderDetail
```

## Build Order
1. PostgreSQL config + `.env`
2. Migrations (all tables)
3. Models + relationships
4. Seed: admin user + default settings
5. Auth (login/logout)
6. Menu CRUD (`MenuManager`)
7. Onsite POS (`CashierPos`)
8. Online ordering (`OnlineMenu`)
9. Order processing (`OrderProcessor`)
10. History (`HistoryList`)
11. Reports (`ReportView`)
12. Settings/onboarding page
13. Print CSS

## Phase 2 Backlog
- ~~WhatsApp notifications (owner + buyer)~~ ✅ Implemented: online order creation + status update notifications
- Charts and graphs for reports
- Voucher / promo code system
- Customer loyalty tracking
- Thermal printer (ESC/POS)

## Phase 3 Backlog
- Midtrans/Xendit payment gateway integration
- Multi-user / staff accounts

## Database Setup

```bash
# Install PHP PostgreSQL extension (Ubuntu/Debian)
sudo apt install php-pgsql

# Or check if already installed
php -m | grep pgsql

# Ensure PostgreSQL is running
sudo systemctl status postgresql

# Create database and user
sudo -u postgres psql -c "CREATE USER sajian WITH PASSWORD 'sajian';"
sudo -u postgres psql -c "CREATE DATABASE sajian OWNER sajian;"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE sajian TO sajian;"
```

**Environment Variables:**
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sajian
DB_USERNAME=sajian
DB_PASSWORD=sajian
```

## Changelog

### 2026-08-07
- **Order status tab badges**: `OrderProcessor` now shows live count badges on the Menunggu and Diproses filter tabs (`admin/orders`). Counts are all-time online orders grouped by `order_status` (single grouped query via computed `counts` property); badge renders `9+` when >9. Badges follow the status color scheme (`bg-yellow-400/25` waiting / `bg-blue-400/20` processing, white on the active tab). New `OrderProcessorTest` (6 tests) covers count scope, exact vs `9+` rendering, color tints, and exclusion of success/cancelled/onsite orders.

### 2026-08-06
- **Dashboard cards linked + colored**: `DashboardSummary` cards are now links — Online Menunggu/Diproses → `admin.orders?status=waiting|processing`; Selesai Online/Offline → `admin.history?type=online|onsite`. Backgrounds follow status color (yellow/blue/green soft `/20` tints). `OrderProcessor` and `HistoryList` read the `status`/`type` query param in `mount()` to open pre-filtered.
- **Dashboard cards restyled**: `DashboardSummary` cards now follow the shared layout — label row + inline count with `(Rp total)` in `text-xl`; removed the status color dots and "Est. Omset:" text.
- **Dashboard simplification**: Removed the "Ringkasan Bulan Ini" panel from `dashboard.blade.php`; the page now shows only the `DashboardSummary` cards.
- **Dashboard summary (Feature 10)**: New `DashboardSummary` Livewire component — 4 cards: Online Menunggu (count + est. omset, open queue any date), Online Diproses (count + est. omset, open queue any date), Selesai Online & Offline (today only). Auto-refreshes via `wire:poll.30s`. Replaced the old static stat cards in `dashboard.blade.php`.
- **DashboardTest fixed**: Added `RefreshDatabase` + `on_boarding` setting (was a pre-existing "no such table" failure). New `DashboardSummaryTest` covers queue/sum/date/type logic.
- **Public tracker form resized**: `/order/status` invoice + phone inputs upgraded to kiosk standard (`h-[56px] text-[18px] text-ink!`), Cek Status button to `h-[64px] w-full rounded-[50px]! text-[20px] font-[480]` — matching the Profil Saya / Keranjang forms.
- **Profil Saya modal width fix**: Container widened from `max-w-md` to `max-w-2xl` (matches cart/product modals).
- **Tracker phone locked**: `/order/status` phone field is disabled (read-only) when prefilled from the `sajian_customer` cookie; stays editable when no cookie. Hint shown under the field.
- **Navbar user profile**: Added a person icon button (leftmost of the right icon cluster) opening a "Profil Saya" modal — shows/edits the session name + phone and saves changes back to the `sajian_customer` cookie (`saveUserProfile`). Reuses `customerName`/`customerPhone` so edits propagate to checkout prefill + tracker.
- **Header layout fix**: Track-order + cart buttons grouped tightly on the right; search bar now fills remaining header space (removed `max-w-2xl` cap).
- **Order tracker enhancement**: `/order/status` is the dedicated public tracker — phone auto-fills from `sajian_customer` cookie, recent-orders list (matching phone, < 7 days, limit 10) with inline check on tap. Livewire component name `order-tracker`.
- **Header track-order icon**: Added a clipboard-check icon button beside the cart in the online menu header, linking to `/order/status` (`order.track` route).
- **Order-status page back button**: Added "Kembali ke Menu" button on the tracking page, linking back to the public homepage.
- **Welcome gate width fix**: Container widened from `max-w-xl` to `max-w-2xl` (matches confirmation screen; fixes cramped rendering).
- **Public Customer Onboarding (Feature 9)**: Welcome gate on first visit collects name + phone (required), saved to 7-day `sajian_customer` cookie; returning visitors skip the gate and checkout auto-prefills.
- **Cookie cart**: Cart persisted to 7-day `sajian_cart` cookie (`{product_id: qty}`), rehydrated from DB on mount (tamper-safe, stock-clamped). Cleared on checkout / new order.
- **Order tracking**: `/order/{id}/status` now requires phone + invoice and only serves orders created within the last 7 days. No schema changes.

### 2026-07-12
- **Order without customer data**: `customer_id` column made nullable on orders table, allowing orders to be created without requiring customer information
- **Input sanitization**: Discount and payment amount inputs now sanitized to prevent invalid values
- **Cart UI fixes**: Resolved cart breakpoint and card section styling issues

### 2026-07-09
- **WhatsApp Notifications**: Customer receives WhatsApp message on order creation and status updates
  - Phone format: converts `0812...` → `62812...` (Indonesian)
  - Uses web sidecar backend, configurable session via `WHATSAPP_WEB_DEFAULT_SESSION`
  - Tracking link included in message: `/order/{invoice}/status`
  - Graceful error handling: order still succeeds if WhatsApp fails
- **WhatsApp Settings Page**: Added `/settings/whatsapp` route with link to dashboard
- **Theme Switcher Removed**: WhatsApp UI forced to light mode only
- **QR Dialog Widened**: Modal changed from `max-w-md` to `max-w-2xl` for better QR scanning
- **Auth Middleware**: Added `auth` middleware to WhatsApp UI routes via config

### 2026-07-08
- **Online Menu Rebuild**: Complete redesign of `/` route as kiosk-style self-order interface
  - Large touch targets (56px+), elderly/kid-friendly
  - Category sidebar with images, product grid with cart indicators
  - Cart modal with inline checkout
  - Appetite orange color scheme (#e85d2f)
  - Case-insensitive search
  - Product modal optimized for square images (taller image, compact info)
  - 30 automated tests (87 assertions)
  - Design spec documented in DESIGN-PAGE.md
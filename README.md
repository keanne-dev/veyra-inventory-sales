# Veyra

> Inventory & sales management for small businesses.

**Status: early development.** Milestone 2 (multi-tenancy + product catalogue) is
complete. Stock, sales and reporting are next.

![Veyra sign-in screen](docs/screenshots/login.jpg)

## What is Veyra?

Veyra gives a small business owner one place to manage products, suppliers,
stock and sales — and the numbers that come out of them.

It is built as a realistic, production-minded portfolio project: real auth,
a documented data model, tests, and an accessible interface.

## Screenshots

| Dashboard | Products |
| --- | --- |
| ![Dashboard](docs/screenshots/dashboard.jpg) | ![Products](docs/screenshots/products.jpg) |

| Stock ledger | Categories |
| --- | --- |
| ![Stock ledger](docs/screenshots/stock.jpg) | ![Categories](docs/screenshots/categories.jpg) |

## Features

### Available

- Email/password authentication, password reset, email verification plumbing
- Multi-tenant from the root: businesses, membership and owner/manager/staff roles
- Business onboarding: a new account names its business, picks currency and timezone, and becomes its owner
- Tenant-scoped queries that fail closed, with a documented [data model](docs/erd.md)
- Product catalogue: SKU, barcode, cost, price, reorder level, active/inactive
- Append-only stock ledger: receive and adjust, with full movement history
- On-hand stock derived from the ledger (never a cached column) and a low-stock count on the dashboard
- Categories per business, with product counts and safe deletion
- Search and category filters that live in the URL (shareable, back/forward friendly)
- Role-aware UI: staff can browse the catalogue, managers and owners can change it
- Responsive app shell (desktop sidebar, mobile navigation)
- Profile & settings: name, email, password change, password-gated account deletion
- Branded error pages (401, 403, 404, 419, 429, 500, 503)
- Accessible component layer (focus management, live regions, 44px targets)
- Seeded demo account with a 76-product catalogue for instant exploration

### Planned

- [ ] Creating additional businesses and switching between them
- [ ] Sales entry with automatic stock deduction and voiding
- [ ] Suppliers and purchase receiving
- [ ] Reports (revenue, profit, top products, stock valuation)

## Tech stack

| Layer     | Choice                     |
| --------- | -------------------------- |
| Framework | Laravel 12 (PHP 8.2+)      |
| Frontend  | Blade, Tailwind CSS 3, Alpine.js |
| Database  | MySQL / MariaDB            |
| Auth      | Laravel Breeze             |
| Build     | Vite                       |
| Tests     | PHPUnit                    |

## Getting started

```bash
# 1. Install dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Create the database (MySQL)
mysql -u root -e "CREATE DATABASE veyra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Migrate and seed the demo account
php artisan migrate --seed

# 5. Build assets and run
npm run build
php artisan serve
```

Open http://localhost:8000.

### Demo account

| Email            | Password   |
| ---------------- | ---------- |
| `demo@veyra.app` | `password` |

Created by `DatabaseSeeder`. The sign-in screen also offers a one-click
“Fill demo login” button.

## Design notes

- **Money is stored in minor units** (integer centavos), never floats, and
  parsed with string arithmetic (`App\Support\Money`) so `0.29` cannot become 28.
- **Stock is a ledger, not a column** — an append-only `stock_movements`
  table makes history and reporting correct by construction. That is why
  `products` deliberately has no quantity column: the count is always
  `sum(quantity)`, so it cannot disagree with its own past. Movements cannot be
  edited or deleted; a mistake is corrected with an opposite movement, keeping
  both in the audit trail. Concurrent changes lock the product row, and stock
  can never go below zero.
- **SKUs are permanent identifiers.** The unique index includes soft-deleted
  products, so removing a product never lets a later one silently inherit its
  receipts.
- **Accessibility is part of the build**: one global `:focus-visible` ring,
  skip links, polite live regions, reduced-motion support and contrast-checked
  colours. The sign-in, settings, product and stock screens score 100 on
  Lighthouse accessibility.
- **App screens use native semantics where they exist** — the destructive
  "delete account" flow is a `<details>` disclosure with a password check, not
  a JS modal, so it works without JavaScript and needs no focus trap.
- **Multi-business from the start** — every domain table hangs off a
  `business_id`, and a global scope restricts queries to the current business.
  It fails closed: no context returns no rows, rather than everything. See
  [docs/erd.md](docs/erd.md).

## Roadmap

- [x] Laravel scaffold, auth, database
- [x] Design tokens and accessible component layer
- [x] App shell and redesigned sign-in
- [x] Profile & settings, branded error pages
- [x] Businesses, membership and tenant scoping
- [x] Business onboarding for new accounts
- [x] Products and categories
- [x] Append-only stock ledger with low-stock reporting
- [ ] Sales and dashboard
- [ ] Suppliers and purchases
- [ ] Reports and CSV export
- [ ] Feature tests for sales invariants

## License

MIT — see [LICENSE](LICENSE).

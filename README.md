# Veyra

> Inventory & sales management for small businesses.

**Status: early development.** Milestone 1 (authentication + design system) is complete.
Products, stock, sales and reporting are next.

![Veyra sign-in screen](docs/screenshots/login.jpg)

## What is Veyra?

Veyra gives a small business owner one place to manage products, suppliers,
stock and sales — and the numbers that come out of them.

It is built as a realistic, production-minded portfolio project: real auth,
a documented data model, tests, and an accessible interface.

## Screenshots

| Dashboard | Profile & settings |
| --- | --- |
| ![Dashboard](docs/screenshots/dashboard.jpg) | ![Profile & settings](docs/screenshots/settings.jpg) |

## Features

### Available

- Email/password authentication, password reset, email verification plumbing
- Multi-tenant from the root: businesses, membership and owner/manager/staff roles
- Tenant-scoped queries that fail closed, with a documented [data model](docs/erd.md)
- Responsive app shell (desktop sidebar, mobile navigation)
- Profile & settings: name, email, password change, password-gated account deletion
- Branded error pages (401, 403, 404, 419, 429, 500, 503)
- Accessible component layer (focus management, live regions, 44px targets)
- Seeded demo account for instant exploration

### Planned

- [ ] Business creation and switching in the UI
- [ ] Categories and products (SKU, barcode, cost, price, reorder level)
- [ ] Append-only stock ledger with adjustments and history
- [ ] Sales entry with automatic stock deduction and voiding
- [ ] Suppliers and purchase receiving
- [ ] Dashboard and reports (revenue, profit, low stock, top products)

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

- **Money is stored in minor units** (integer cents), never floats.
- **Stock will be a ledger, not a column** — an append-only `stock_movements`
  table makes history and reporting correct by construction.
- **Accessibility is part of the build**: one global `:focus-visible` ring,
  skip links, polite live regions, reduced-motion support and contrast-checked
  colours. The sign-in and settings screens both score 100 on Lighthouse
  accessibility.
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
- [ ] Products and categories
- [ ] Stock ledger
- [ ] Sales and dashboard
- [ ] Suppliers and purchases
- [ ] Reports and CSV export
- [ ] Feature tests for stock/sales invariants

## License

MIT — see [LICENSE](LICENSE).

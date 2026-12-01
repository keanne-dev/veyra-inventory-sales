# Data model

Veyra is a multi-tenant inventory & sales system: one database, many
businesses, with every row owned by exactly one business.

This diagram is written in Mermaid, so GitHub renders it directly — it cannot
drift out of sync with a stale image export.

```mermaid
erDiagram
    users ||--o{ business_user : "is a member of"
    businesses ||--o{ business_user : "has members"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        timestamp created_at
        timestamp updated_at
    }

    businesses {
        bigint id PK
        string name
        string slug UK
        char currency
        string timezone
        timestamp created_at
        timestamp updated_at
    }

    business_user {
        bigint id PK
        bigint business_id FK
        bigint user_id FK
        string role
        timestamp created_at
        timestamp updated_at
    }
```

## Why this shape

**A pivot table instead of `businesses.owner_id`.**
A business has many members, and a person can belong to more than one
business. `business_user` also makes "one membership per person per business"
a unique constraint, so it cannot be violated by a bug.

**Role on the pivot, stored as a string.**
`owner` / `manager` / `staff` are readable in the database and ordered by
authority in `App\Enums\Role`, rather than scattered magic integers.

**Currency and timezone on the business, not the user.**
They are properties of the shop. A person running two shops in different
countries gets the right currency on each.

**Every future tenant table carries `business_id`.**
Products, suppliers, sales and stock movements are all children of a business.
A global scope (`App\Models\Scopes\BusinessScope`) restricts every query to the
current business and fails closed when no business is resolved, so a missing
context returns nothing rather than everything.

## What comes next

| Table | Purpose |
| --- | --- |
| `categories` | Grouping for products, per business |
| `products` | SKU, barcode, name, cost, price, reorder level |
| `stock_movements` | Append-only ledger of every quantity change |
| `suppliers` | Who products are bought from |
| `purchases` / `purchase_items` | Receiving stock |
| `sales` / `sale_items` | Sales, with stock deducted in the same transaction |

Money is stored as integers in minor units (centavos), never floats. The
`currency` column above is the unit those integers are expressed in.

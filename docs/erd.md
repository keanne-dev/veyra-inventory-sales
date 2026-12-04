# Data model

Veyra is a multi-tenant inventory & sales system: one database, many
businesses, with every row owned by exactly one business.

This diagram is written in Mermaid, so GitHub renders it directly — it cannot
drift out of sync with a stale image export.

```mermaid
erDiagram
    users ||--o{ business_user : "is a member of"
    businesses ||--o{ business_user : "has members"

    businesses ||--o{ categories : "owns"
    businesses ||--o{ products : "owns"
    businesses ||--o{ suppliers : "owns"
    categories ||--o{ products : "groups"
    products ||--o{ stock_movements : "is changed by"
    users ||--o{ stock_movements : "records"

    businesses ||--o{ sales : "owns"
    users ||--o{ sales : "records"
    sales ||--|{ sale_items : "contains"
    products |o--o{ sale_items : "is snapshotted in"

    businesses ||--o{ purchases : "owns"
    suppliers |o--o{ purchases : "supplies"
    users ||--o{ purchases : "receives"
    purchases ||--|{ purchase_items : "contains"
    products |o--o{ purchase_items : "is snapshotted in"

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

    categories {
        bigint id PK
        bigint business_id FK
        string name
        string description
        timestamp created_at
        timestamp updated_at
    }

    products {
        bigint id PK
        bigint business_id FK
        bigint category_id FK
        string name
        string sku
        string barcode
        text description
        bigint price_minor
        bigint cost_minor
        int reorder_level
        boolean is_active
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    suppliers {
        bigint id PK
        bigint business_id FK
        string name
        string contact_name
        string email
        string phone
        string address
        text notes
        boolean is_active
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    stock_movements {
        bigint id PK
        bigint business_id FK
        bigint product_id FK
        bigint user_id FK
        string type
        int quantity
        string note
        timestamp created_at
    }

    sales {
        bigint id PK
        bigint business_id FK
        bigint user_id FK
        datetime sold_at
        bigint subtotal_minor
        bigint discount_minor
        bigint total_minor
        string note
        timestamp voided_at
        timestamp created_at
        timestamp updated_at
    }

    sale_items {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        string product_name
        string sku
        int quantity
        bigint unit_price_minor
        bigint unit_cost_minor
        bigint line_total_minor
        timestamp created_at
        timestamp updated_at
    }

    purchases {
        bigint id PK
        bigint business_id FK
        bigint supplier_id FK
        bigint user_id FK
        string supplier_name
        datetime received_at
        bigint total_minor
        string note
        timestamp voided_at
        timestamp created_at
        timestamp updated_at
    }

    purchase_items {
        bigint id PK
        bigint purchase_id FK
        bigint product_id FK
        string product_name
        string sku
        int quantity
        bigint unit_cost_minor
        bigint line_total_minor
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

**Every tenant table carries `business_id`.**
Products, categories, suppliers, purchases, sales and stock movements are all
children of a business. A global scope (`App\Models\Scopes\BusinessScope`)
restricts every query to the current business and fails closed when no business
is resolved, so a missing context returns nothing rather than everything.

**Creating a business makes you its owner, atomically.**
The business row and the owner membership are written in one transaction
(`BusinessController@store`), so a business can never exist without an owner,
and there is no role-assignment endpoint to abuse later.

The tenant is resolved lazily (`App\Support\CurrentBusiness`), not only in
middleware. Route model binding runs before middleware appended to Laravel's
`web` group, so resolving on first read is what keeps `DELETE /products/5`
from turning into a 404.

**Uniqueness is per business, not global.**
Two shops may both have a "Beverages" category or the SKU `LAMP-001`. The
unique indexes are `(business_id, name)` and `(business_id, sku)`.

**Products have no quantity column.**
Stock is an append-only ledger (`stock_movements`). A cached quantity can
disagree with its history; a derived one cannot. On-hand is therefore
`sum(quantity)` across a product's movements, and the list page loads it as one
correlated aggregate rather than a query per row.

`quantity` is **signed**: a receipt is positive, a shrinkage adjustment
negative. That removes the direction column that would otherwise have to agree
with the sign, and makes the sum the answer by definition. A movement cannot be
updated or deleted, so corrections are opposite movements — both the mistake
and the fix stay in the audit trail. Writes go through `App\Support\StockLedger`,
which locks the product row to serialise concurrent changes and refuses to let
stock fall below zero.

Low stock is a query, not stored state: an active product whose on-hand count is
at or below its reorder level, where a reorder level above zero was set. A level
of zero means "not tracked" rather than "always low".

**A sale is a money record; the ledger is the stock record.**
`sales` and `sale_items` deliberately do not contain a quantity column that the
ledger would have to agree with. The two sides are written in one transaction:
sale rows, line snapshots, then one negative movement per line. If any line is
short of stock, the transaction rolls back and no half-sale survives.

`sale_items` copies `product_name`, `sku`, `unit_price_minor` and
`unit_cost_minor` rather than joining to the product for them. Those are
snapshots: renaming or repricing a product must not rewrite a past receipt or
its profit. The line total and the sale totals are stored for the same reason.

**Voiding replaces deletion.**
A sale keeps its row and its items. `voided_at` marks it, and the ledger gains a
positive `sale_void` movement per line. Revenue queries exclude voided sales;
the history queries do not. Correcting a sale therefore leaves three traceable
facts: what was sold, that it was undone, and what happened to the stock.

**Suppliers are a directory, not a transaction.**
`suppliers` holds who the business buys from and how to reach them. It carries
no money or stock: those belong to purchase records, which reference a supplier
by id. The `is_active` flag lets a supplier drop out of new purchases without
rewriting history, and a soft delete removes it from the directory while leaving
past purchases intact. Names are unique per business, and that unique index
includes soft-deleted rows so a removed name cannot be silently reused.

**Purchases are the mirror of sales.**
Receiving a purchase writes three things in one transaction: the purchase and
its line snapshots, one positive `receipt` movement per line, and the product's
`cost_minor` updated to the latest price paid. `purchase_items` copies the
product name, SKU and unit cost, so a later rename or price change does not
rewrite what that delivery cost. `purchases.supplier_name` is snapshotted for
the same reason; `supplier_id` is nullable so hard-deleting a supplier never
takes the receipt with it.

Voiding a purchase is allowed only while the received units are still on hand.
The reversal writes `purchase_void` movements, and a delivery whose stock has
already been sold keeps its record rather than forcing stock negative.

**Money is integer minor units.**
`price_minor` / `cost_minor` hold centavos: ₱1,250.00 is `125000`. Floats
cannot represent 0.10 exactly, and the error compounds the moment you sum a
month of sales.

**Deletes are soft, and identifiers stay reserved.**
A deleted product may still be referenced by past sales, and a deleted supplier
by past purchases, so `deleted_at` keeps the row. Because the unique indexes
include soft-deleted rows, a removed SKU or supplier name can never be silently
reused by a different record.

## What comes next

Business switching needs no new table: `business_user` already supports a person
belonging to several businesses. After that, reports and CSV export read from the
tables above: revenue, margin, top products, stock valuation and purchase spend.

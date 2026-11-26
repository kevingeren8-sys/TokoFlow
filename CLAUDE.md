# TokoFlow

Web app for managing a small shop (a **kelontong / minimarket**): products, stock, purchase (FIFO cost)
and selling prices, cash sales, low-stock alerts, and sales/profit reports. Built for a web programming
class. UI text is Indonesian.

**Scope was simplified (Nov 2026):** utang & piutang (and their reminders), customers / credit sales,
barang keluar, and stok opname were removed to keep the code easy to explain. Do not add them back
unless I ask. They are "future work" in the presentation.

Features are built in stages (see "Build stages"). **Only build the stage I ask for**, and wait for my
approval between stages.

## Website idea (updated for the final project)
- **Ide:** TokoFlow – Web App Manajemen Toko dan Inventaris.
- **Deskripsi:** membantu toko kelontong / minimarket mengelola operasional sehari-hari dalam satu platform:
  produk dan stok, barang masuk dari supplier, harga modal dan harga jual, serta transaksi penjualan di kasir.
  Harga modal dihitung dengan metode FIFO sehingga estimasi laba lebih akurat. Tujuannya mengurangi kesalahan
  pencatatan manual dan memudahkan pemilik memantau penjualan, stok, dan keuntungan.
- **Fitur:** dashboard ringkasan toko; manajemen produk dan kategori (barcode atau kode otomatis);
  pencatatan barang masuk dari supplier; kasir dengan scan barcode, pembayaran tunai, dan struk;
  pengelolaan harga modal (FIFO) dan harga jual beserta riwayat perubahan harga; riwayat stok;
  notifikasi stok menipis; laporan penjualan dan estimasi laba kotor; void penjualan oleh admin;
  pengelolaan user dengan peran admin dan kasir.

## Stack
- Laravel (latest, 13.x), PHP 8.5, **PostgreSQL** (database `tokoflow_web`; tests use SQLite in-memory)
- Blade, server-rendered. No SPA framework, no Livewire/Inertia unless I ask.
- **Bootstrap 5** + **Bootstrap Icons** via npm and Vite. Plain Bootstrap, no paid template.
  Small custom CSS in `resources/css/app.css` only.
- Approved packages: `bootstrap`, `@popperjs/core`, `bootstrap-icons`. **Ask before adding any other
  Composer/npm package** (charts included; a simple chart can be inline SVG).

## Commands
- Dev server: `php artisan serve` · Assets: `npm run dev` / `npm run build`
- Migrate: `php artisan migrate` · Tests: `php artisan test` · Format: `vendor/bin/pint`
- Create admin (hidden password prompt): `php artisan app:create-admin`
- Sample data: `php artisan db:seed --class=SampleShopSeeder` (safe to rerun)
- Keep this list up to date when commands change.

## Structure
- `app/Models`, `app/Enums` (backed enums), `app/Http/Controllers` (thin), `app/Http/Requests`
  (all validation), `app/Services` (business logic), `app/Console/Commands`
- `config/toko.php`: shop settings (shop name/address on the receipt, unit suggestions)
- `app/Support/MainMenu.php`: the single menu list used by the sidebar and the mobile Menu page
- `resources/views`: layouts in `layouts/`, partials in `partials/`, reusable Blade components in
  `components/` (e.g. `x-rupiah`, `x-input`, `x-select`, `x-page-header`, `x-alerts`)
- `tests/Feature`: one feature test file per main flow

## Roles
- **admin** (pemilik): everything.
- **kasir**: log in, run the till (sell at the system price), view products read-only, view own sales.
- `users.role` cast to `App\Enums\Role`. Login with **username + password** (no public registration;
  admins via `app:create-admin`, other users by an admin).
- Enforce access on the server (`role:admin` middleware, policies, Form Request `authorize`).
  Hiding a menu item is not security. Every role-restricted route gets a feature test (allowed role 200,
  other role 403).

## Domain rules (minimarket: prices are fixed by the system)
- **Money** is an integer in whole Rupiah. Never use float for money. No tax (PPN) in this app.
- **Products**: kode/barcode (`code`: text, unique, leading zeros kept; the package barcode, or an
  automatic code `TF0001`, `TF0002`, ... when the admin leaves it empty because the item has no barcode),
  name, category, unit (pcs, bungkus, botol, dus, kg, ...), **selling price** (harga jual),
  **minimum stock** (stok minimum), active flag.
  Stock starts at 0 and only changes through barang masuk, sales and voids. Stock and quantities are whole
  numbers (integer), also for kg.
- **Selling price is fixed per product** (like a minimarket shelf price). The till always uses it; the
  kasir cannot change prices or give discounts. Only an admin changes the selling price, on the product
  page, and every change is kept in `product_price_histories` (old price, new price, user, time) so
  "penyesuaian harga" stays traceable.
- **Harga modal** comes from Barang Masuk only and is tracked **FIFO**: each received line is a
  `stock_batches` row with its own unit cost; sales take the oldest batch first and record which batches
  they used (`stock_batch_usages`), so HPP is exact. Invariant: `products.stock` = sum of `stock_batches.remaining`.
  The product page shows the current modal (oldest batch with stock) and the margin; warn the admin when
  the selling price is below that modal.
- **Stock** changes only through `StockService`, inside one DB transaction that locks the product row,
  updates `products.stock`, keeps the batches in sync and writes a `stock_movements` row.
  Movement types: `purchase` (barang masuk), `sale`, `sale_void`. Never change stock from a controller.
- **Barang masuk** (from a supplier): supplier, optional invoice number, date, lines (product, qty, unit
  cost). Always paid (lunas). Immutable once saved.
- **Sales (kasir)**: search or scan kode/barcode, add to cart, qty, price from the product, total, payment.
  Payment is **tunai** only (paid amount and change). All buyers are walk-in customers (no customer data).
  Checkout runs in one DB transaction (lock products, check stock, create sale + items with a snapshot of
  name and price, take FIFO batches). Reject if stock is insufficient. Invoice number `INV-YYYYMMDD-00001`.
  Receipt page. A completed sale is never edited or deleted; an admin can **void** it (stock goes back to
  the exact batches).
- **Notifikasi stok menipis**: products with stock at or below their minimum stock are listed on the
  dashboard, counted in the navbar bell, and filterable on the product list.
- **Reports**: for a date range: number of sales, omzet (what customers paid), HPP (FIFO), **estimasi laba
  kotor** = omzet - HPP, best-selling products, and daily totals. Voided sales are
  excluded everywhere.
- Long lists (products, suppliers) are searched by typing, not long `<select>`s.

## Conventions
- snake_case, plural table names; always use foreign keys. Eloquent relationships with eager loading.
- Business logic in Services, validation in Form Requests, controllers stay thin.
- Never edit a migration that has already run; add a new one.
- Clear names over comments. Small, focused changes.
- Pages must work on a laptop and on a phone (Bootstrap grid, responsive tables).

## Workflow
- For anything touching the DB schema or more than 3 files: give a short plan first and wait for my approval.
- Write or update a feature test for any change to checkout, stock, prices or role access.
- Before saying a task is done: run `php artisan test` and `vendor/bin/pint`; for UI changes also
  `npm run build` and check the page in a browser.
- Do not commit unless I ask. If a requirement is unclear, ask instead of guessing.

## Never
- Do not read or edit `.env`.
- Do not run `migrate:fresh`, `migrate:reset` or `db:wipe` on the real database.
- Do not add Composer/npm packages without asking.
- Do not copy code or assets from other projects (including paid templates) into this one.

## Build stages
1. **Setup**: Laravel project, PostgreSQL connection, Bootstrap 5 layout (sidebar + navbar, responsive),
   username login, roles, user management (admin), `app:create-admin`.
2. **Produk**: categories, products (kode/barcode, name, category, unit, selling price, minimum stock), product list
   with search and "stok menipis" filter, selling-price change with history.
3. **Supplier & barang masuk**: suppliers, purchase invoices with FIFO batches, stock movement history.
4. ~~Barang keluar & stok opname~~ (removed in the simplification).
5. **Penjualan**: till (cart, tunai), receipt, sales history (kasir: own; admin: all), void (admin).
6. ~~Utang & piutang~~ (removed); the navbar bell shows low stock only.
7. **Dashboard & laporan**: today/month summary, low stock, daily chart, sales report with
   estimasi laba kotor and best sellers.
8. **Finishing**: sample data seeder, README in Indonesian (install steps, features, screenshots list).

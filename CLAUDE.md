# TokoFlow

Web app for managing a small shop (a **kelontong / minimarket**): products, stock, purchase and
sales prices, sales transactions, payables and receivables with due dates, payment reminders,
low-stock alerts, and sales/profit reports. Built for a web programming class. UI text is Indonesian.

Features are built in stages (see "Build stages"). **Only build the stage I ask for**, and wait for my
approval between stages.

## Website idea (from the class proposal)
- **Ide:** TokoFlow – Web App Manajemen Toko dan Inventaris.
- **Deskripsi:** membantu toko mengelola operasional secara efisien dan terstruktur: produk, stok, harga jual,
  transaksi, serta utang dan piutang dalam satu platform, untuk mengurangi kesalahan pencatatan manual dan
  memudahkan pemilik memantau kondisi bisnis.
- **Fitur:** dashboard ringkasan toko; manajemen produk dan inventaris; pencatatan barang masuk dan keluar;
  transaksi penjualan; pengelolaan harga modal dan harga jual; utang dan piutang dengan tanggal jatuh tempo;
  pengingat pembayaran yang mendekati jatuh tempo; notifikasi stok menipis; laporan penjualan dan estimasi
  keuntungan.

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
- `config/toko.php`: shop settings (`due_soon_days` = 3, default receivable term in days = 14)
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
  Stock starts at 0 and only changes through stock flows below. Stock and quantities are whole numbers
  (integer), also for kg.
- **Selling price is fixed per product** (like a minimarket shelf price). The till always uses it; the
  kasir cannot change prices or give discounts. Only an admin changes the selling price, on the product
  page, and every change is kept in `product_price_histories` (old price, new price, user, time) so
  "penyesuaian harga" stays traceable.
- **Harga modal** comes from Barang Masuk only and is tracked **FIFO**: each received line is a
  `stock_batches` row with its own unit cost; sales and stock-outs take the oldest batch first and record
  which batches they used, so HPP is exact. Invariant: `products.stock` = sum of `stock_batches.remaining`.
  The product page shows the current modal (oldest batch with stock) and the margin; warn the admin when
  the selling price is below that modal.
- **Stock** changes only through `StockService`, inside one DB transaction that locks the product row,
  updates `products.stock`, keeps the batches in sync and writes a `stock_movements` row.
  Movement types: `purchase` (barang masuk), `sale`, `sale_void`, `stock_out` (barang keluar),
  `adjustment` (stok opname). Never change stock from a controller.
- **Barang masuk** (from a supplier): supplier, optional invoice number, date, lines (product, qty, unit
  cost). Payment: **lunas** or **tempo** (creates an **utang** with a due date). Immutable once saved
  (fix mistakes with a stock adjustment).
- **Barang keluar** (stock leaving without a sale): reason required (rusak, kedaluwarsa, hilang, retur ke
  supplier, pemakaian sendiri), takes FIFO batches, and its cost is shown as a loss in reports.
- **Stok opname** (adjustment): the admin enters the counted quantity; the difference becomes an
  `adjustment` movement (decrease takes FIFO; increase adds a batch at the latest batch cost).
- **Sales (kasir)**: search or scan kode/barcode, add to cart, qty, price from the product, total, payment.
  Payment is **tunai** (paid amount and change) or **kredit/tempo** for a registered customer, which
  creates a **piutang** with a due date (default from `config('toko.receivable_days')`, editable).
  Checkout runs in one DB transaction (lock products, check stock, create sale + items with a snapshot of
  name and price, take FIFO batches). Reject if stock is insufficient. Invoice number `INV-YYYYMMDD-00001`.
  Receipt page. A completed sale is never edited or deleted; an admin can **void** it (stock goes back to
  the exact batches, and its piutang is cancelled).
- **Utang & piutang**: each has an amount, due date, paid amount and status (belum lunas, lunas).
  **Partial payments** are recorded in a payments table (date, amount, note, user); a payment can never
  exceed the remaining balance. Overdue = due date passed and not fully paid.
- **Pengingat jatuh tempo**: utang/piutang due within `config('toko.due_soon_days')` days or overdue are
  listed on the dashboard and counted in a navbar bell, with a link to each record.
- **Notifikasi stok menipis**: products with stock at or below their minimum stock are listed on the
  dashboard, counted in the navbar bell, and filterable on the product list.
- **Reports**: for a date range: number of sales, omzet (what customers paid), HPP (FIFO), **estimasi laba
  kotor** = omzet - HPP, loss from barang keluar, best-selling products, and daily totals. Voided sales are
  excluded everywhere.
- Long lists (products, customers, suppliers) are searched by typing, not long `<select>`s.

## Conventions
- snake_case, plural table names; always use foreign keys. Eloquent relationships with eager loading.
- Business logic in Services, validation in Form Requests, controllers stay thin.
- Never edit a migration that has already run; add a new one.
- Clear names over comments. Small, focused changes.
- Pages must work on a laptop and on a phone (Bootstrap grid, responsive tables).

## Workflow
- For anything touching the DB schema or more than 3 files: give a short plan first and wait for my approval.
- Write or update a feature test for any change to checkout, stock, prices, utang/piutang or role access.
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
3. **Supplier & barang masuk**: suppliers, purchase invoices with FIFO batches, lunas/tempo (creates utang).
4. **Barang keluar & stok opname**: stock-out with reasons, stock count adjustment, stock movement history.
5. **Penjualan**: customers, till (cart, tunai/kredit), receipt, sales history (kasir: own; admin: all),
   void (admin), piutang from credit sales.
6. **Utang & piutang**: lists with status and due dates, partial payments, overdue, reminders and the
   navbar bell (also low stock).
7. **Dashboard & laporan**: today/month summary, reminders, low stock, daily chart, sales report with
   estimasi laba kotor and best sellers.
8. **Finishing**: sample data seeder, README in Indonesian (install steps, features, screenshots list).

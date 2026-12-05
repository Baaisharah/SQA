# Suka Dessert Inventory Management

Laravel 12 / PHP 8.2+, with physically separated modules and the original page design. Start with [the pre-conversion analysis and migration map](docs/CURRENT_SYSTEM_ANALYSIS.md), then [the conversion report](docs/CONVERSION_REPORT.md).

## Run locally

1. Run `composer install`. If XAMPP ZIP is disabled, use `php -d extension=zip C:/composer/composer.phar install` or enable ZIP in your PHP configuration.
2. Copy `.env.example` to `.env` if it does not exist, then run `php artisan key:generate`.
3. Set your MySQL connection in `.env`. Take a verified database backup before migration. For a rehearsal, use a **copy** of the existing database with the same tables and IDs.
4. Run `php artisan migrate` against the intended database copy. The baseline adopts existing tables; it creates missing tables only. The second migration adds remarks when missing, extends PO statuses, restricts historical cascades and adds status history. MySQL DDL is not transactionally reversible; rehearse and verify the backup first.
5. Run `php artisan serve`, then open `http://localhost:8000`.

For Apache/XAMPP, set the site document root to this repository's **public/** directory and enable `mod_rewrite`. Never serve the repository root: the original procedural PHP files are retained for reference and still contain their old behavior. Public routes redirect old GET bookmarks to Laravel. Old POST dispatch is not enabled.

The `.env` created during implementation has a local application key and the existing default connection values. It is ignored by Git. No migration or sample SQL import has been run against the existing application database.

## Module ownership

| Module | Owns | Read-only shared dependencies |
| --- | --- | --- |
| [Module 1](app/Modules/Module1SupplierOrders/README.md) | Suppliers, PO creation and final-state transitions, PO history | Material catalog and supplier-reference check |
| [Module 2](app/Modules/Module2InventoryExpiry/README.md) | Dessert batches, expiry, sold deductions, wastage | None |
| [Module 3](app/Modules/Module3RawMaterials/README.md) | Raw material CRUD, stock adjustments, low-stock alerts | Supplier catalog and PO-reference check |

Shared contracts are wired in `AppServiceProvider`. Relationships share the existing tables. The shared dashboard only reads aggregate projections; it never triggers a module workflow. There is no pre-existing login/role system, so this refactor does not invent one. Requests preserve the original administrator access model. `Policies` directories are reserved for module-local policies; Module 1 includes its domain transition policy.

## Rules and intentional corrections

- New POs start Pending. Only Pending can become Received, Cancelled or Voided. Final states cannot change. All transitions are row-locked, transactional and recorded in history.
- Receiving a PO never changes raw-material stock. Record received material quantities manually in Module 3.
- Supplier deletion is allowed only without material/PO references. Material deletion is allowed only without PO references. Restrictive foreign keys also protect history at database level. These corrections are necessary to satisfy the requested historical retention and module boundaries.
- Quantity validation matches existing DECIMAL(10,2) columns: non-negative material balances and positive, at most two-decimal PO/adjustment quantities. New PO quantity accepts decimals as requested.
- Module 2 retains same-day expiry, its three-day warning window, and batch-deletion cascades to wastage logs. The dashboard retains its separate two-day urgency display. Its stored-status counts update when Module 2 refreshes, matching the old workflow.
- All writes use transactions. Expected rule failures become validation messages; database exceptions are logged and return a safe generic message. Keep `APP_DEBUG=false` for user-facing environments.
- Browse tables in pages of 20. Searches, status/category filtering and aggregates execute in SQL. Choice lists select only needed fields; the creation selector includes all suppliers, independently of directory pagination.

## Tests and verification

Run `composer test` or `php vendor/phpunit/phpunit/phpunit --testdox`. PHPUnit **forces** an isolated in-memory SQLite connection, and the test base refuses any other database. It does not touch the configured MySQL database. Tests are separated by module, with shared relationship, capacity and regression tests.

`php artisan route:list --except-vendor` inspects routes. `php artisan view:cache` compiles views. See the conversion report for actual results and the distinction between SQLite verification and MySQL locking/DDL verification.

Additional Windows checks use installed Chrome, Node 24 and XAMPP without Node packages: `node tools/browser-smoke.cjs` creates a uniquely named browser fixture and runs a temporary local server and headless browser. `node tools/mysql-smoke.cjs` initializes a separate temporary MariaDB instance under `storage/testing/mysql-*`, imports the legacy SQL into that instance, verifies migration/locks/history/capacity, and shuts it down. Neither command uses the normal XAMPP database. Test storage is ignored by Git; existing fixture databases are never replaced automatically.

The one-time view conversion scripts in `tools/` document how original markup was retained. Do not rerun them after manually editing Blade without reviewing the resulting changes. They are not needed at runtime.

## Recovery

Keep [the existing recovery instructions](MODULE1_RECOVERY.md). Include `purchase_order_status_history` and `migrations` in a full Laravel database backup, in addition to the original five tables. Prefer a full consistent InnoDB export.

Failed service writes roll back automatically, including history and wastage inserts. Migrations never run during HTTP requests. The adoption/history migrations deliberately refuse destructive `down()` operations: historical rows and adopted legacy tables must not be dropped by rollback. Restore a verified backup to recover from migration problems; do not run `migrate:fresh`, `db:wipe` or the legacy sample-data SQL against existing data.

Serve `public/` only. Review staged changes before committing: `module1_supplier_order.php`, `suka_dessert_inventory.sql`, `MODULE1_RECOVERY.md` and `module1_capacity_seed.sql` already had user changes before this refactor and have been left untouched.

# Suka Dessert Inventory Management

Laravel 12 / PHP 8.2+, with physically separated modules and the original page design. Start with [the pre-conversion analysis and migration map](docs/CURRENT_SYSTEM_ANALYSIS.md), then [the conversion report](docs/CONVERSION_REPORT.md).

## Project status (2026-12-05)

- The migration from procedural PHP to Laravel is complete. Laravel is the active implementation.
- Sign-in and roles were added on 2026-12-09 (see [Sign-in and roles](#sign-in-and-roles)). The database migration is complete on the development database for the first three migrations; the fourth, `2026_12_09_000004_create_users_table`, must be run on every computer with `php artisan migrate`.
  - `2026_11_16_000001_adopt_inventory_tables`
  - `2026_11_16_000002_preserve_purchase_order_history`
  - `2026_12_05_000003_add_missing_purchase_order_indexes`
  - `2026_12_09_000004_create_users_table` (adds only the `users` table)
- Current GitHub branch: [`feature/laravel-migration`](https://github.com/Baaisharah/SQA/tree/feature/laravel-migration). It has not been merged into `main`, which still holds the old PHP version.
- The old PHP pages are archived in [`legacy/`](legacy/README.md). Do not run them.

## Requirements

PHP 8.2+, Composer, and **MySQL 8.0** (verified on 8.0.41, installed as the `MySQL80` Windows service). The application and its tests use MySQL 8 only: XAMPP's bundled MariaDB is not used. XAMPP is still fine for PHP, Apache and phpMyAdmin. Node.js is only needed for the optional checks in `tools/`; the application has no front-end build step. Pages load Tailwind, fonts and icons from the internet.

## Install

```powershell
git clone https://github.com/Baaisharah/SQA.git
cd SQA
git switch feature/laravel-migration
composer install
Copy-Item .env.example .env
php artisan key:generate
```

If XAMPP ZIP is disabled, use `php -d extension=zip C:/composer/composer.phar install` or enable ZIP in your PHP configuration. Do not copy over an existing `.env`.

## Set up the database

Make sure the `MySQL80` Windows service is running (`Get-Service MySQL80`; set it to start automatically if you want it available after a restart), and set your connection in `.env`: `DB_HOST=127.0.0.1`, `DB_PORT=3306` and, by default, `DB_DATABASE=suka_dessert_inventory`. Do not start XAMPP's MariaDB at the same time: it also uses port 3306. phpMyAdmin from XAMPP can browse the same MySQL service. Then choose one case.

**New, empty setup.** Create an empty database named `suka_dessert_inventory`, then run `php artisan migrate`. This creates all tables with no data.

**New setup with sample data.** Only if the database does **not** exist yet: import `suka_dessert_inventory.sql` (it creates the database, tables and sample rows), then run `php artisan migrate`.

**Existing database with data.** Do not import any SQL file. Take a full backup first ([how](MODULE1_RECOVERY.md)), rehearse `php artisan migrate` on a copy, then run it on the real database. The first migration adopts existing tables and creates only missing ones. The second adds remarks when missing, extends PO statuses, restricts historical cascades and adds status history. The third adds missing purchase-order indexes. MySQL DDL is not transactionally reversible.

`module1_capacity_seed.sql` adds 500 test suppliers and orders. Run it only on a disposable test database. It contains `USE suka_dessert_inventory;`, so change that line to your test database first.

Check the result with `php artisan migrate:status`.

## Start the application

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open <http://127.0.0.1:8000>. You are redirected to the sign-in page until you log in. Create the first account as described in [Sign-in and roles](#sign-in-and-roles).

For Apache/XAMPP, set the site document root to this repository's **public/** directory and enable `mod_rewrite`. Never serve the repository root or `legacy/`. Public routes redirect old GET bookmarks to Laravel. Old POST dispatch is not enabled.

## Module ownership

| Module | Owns | Read-only shared dependencies |
| --- | --- | --- |
| [Module 1](app/Modules/Module1SupplierOrders/README.md) | Suppliers, PO creation and final-state transitions, PO history | Material catalog and supplier-reference check |
| [Module 2](app/Modules/Module2InventoryExpiry/README.md) | Dessert batches, expiry, sold deductions, wastage | None |
| [Module 3](app/Modules/Module3RawMaterials/README.md) | Raw material CRUD, stock adjustments, low-stock alerts | Supplier catalog and PO-reference check |

Shared contracts are wired in `AppServiceProvider`. Relationships share the existing tables. The shared dashboard only reads aggregate projections; it never triggers a module workflow. Sign-in is shared by all modules (see [Sign-in and roles](#sign-in-and-roles)); the original system had none. `Policies` directories are reserved for module-local policies; Module 1 includes its domain transition policy.

## Sign-in and roles

Every page except `/login` requires a signed-in user (Laravel session guard). Sessions are regenerated at login, failed logins are limited to 5 attempts per minute per client, passwords are stored hashed, and the existing CSRF protection stays on for all forms.

| Role | Access |
| --- | --- |
| `admin` | Everything, including deleting dessert batches |
| `staff` | Everything except deleting dessert batches (Module 2 delete is `role:admin`); the same `role:` middleware can be added to other routes |

No default password is stored in the repository. After `php artisan migrate`, create accounts with the command below; it asks for the password (twice) without showing it.

```powershell
php artisan suka:create-user admin@sukadessert.test --role=admin --name="Store Admin"
php artisan suka:create-user staff@sukadessert.test --role=staff --name="Kitchen Staff"
```

Running the command again with the same email updates that user. Tests sign in automatically as an admin; `tests/Feature/Shared/AuthTest.php` covers guests, wrong passwords, throttling, hashing and the staff/admin difference.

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

Additional Windows checks use installed Chrome, Node 24 and PHP without Node packages: `node tools/browser-smoke.cjs` creates a uniquely named browser fixture and runs a temporary local server and headless browser. `node tools/mysql-smoke.cjs` uses the installed MySQL 8 server tools (`C:\Program Files\MySQL\MySQL Server 8.0\bin`; set the `MYSQL_HOME` environment variable for another location) to initialize a separate temporary MySQL 8 instance under `storage/testing/mysql-*`, bound to `127.0.0.1` on a free port. It imports the legacy SQL into that instance, verifies migration/locks/history/capacity, shuts it down, and deletes the temporary data folder after a successful run (set `KEEP_TEST_DATA=1` to keep it; a failed run always keeps it). The tools refuse MariaDB, port 3306 and any instance outside `storage/testing/mysql-*`. Neither command touches the `MySQL80` service or the normal database. Test storage is ignored by Git; existing fixture databases are never replaced automatically.

`node tools/verify-preserved-ui.cjs` checks that the Blade views keep the original styling by reading (not running) the archived pages in `legacy/`.

`node tools/mysql-smoke.cjs` needs the `storage/testing/` folder to exist; create it after a fresh clone.

The one-time view conversion scripts are archived in [`legacy/migration-tools/`](legacy/README.md) to document how the original markup was retained. Do not run them. They are not needed at runtime.

## Recovery

Follow [the backup and recovery instructions](MODULE1_RECOVERY.md). Back up the complete database, including `purchase_order_status_history` and `migrations`, and keep backups outside the repository.

Failed service writes roll back automatically, including history and wastage inserts. Migrations never run during HTTP requests. The adoption/history migrations deliberately refuse destructive `down()` operations: historical rows and adopted legacy tables must not be dropped by rollback. Restore a verified backup to recover from migration problems; do not run `migrate:fresh`, `db:wipe` or the legacy sample-data SQL against existing data.

Serve `public/` only. Review staged changes before committing. Never save a database backup over `suka_dessert_inventory.sql`: it is the tracked sample-data file, and phpMyAdmin suggests the same name when exporting.

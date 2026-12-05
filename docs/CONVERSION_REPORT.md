# Laravel MVC conversion report

> **Clarification added 2026-12-05.** This report is kept as a historical record of the conversion; its findings below have not been rewritten. Since it was written:
> - All migrations, including a third one (`2026_12_05_000003_add_missing_purchase_order_indexes`), have been applied to the development database.
> - The old PHP pages and the original logo moved to `legacy/`. The conversion scripts `convert-legacy-views.cjs` and `finish-views.cjs` moved to `legacy/migration-tools/` and must not be run.
> - Leftover browser profile and temporary MariaDB data files under `storage/testing/` were removed. The two SQLite fixtures and the temporary server's error log were kept.
> - Current setup instructions are in the root `README.md`.

## 1. Files created

The complete inventory of 109 source/configuration/documentation files added by this refactor is below. Original user files are excluded. Installed `vendor/` dependencies, generated caches, the local `.env` and isolated test storage are also excluded from the source inventory.

```text
.env.example
.gitignore
README.md
artisan
composer.json
composer.lock
phpunit.xml
app/Providers/AppServiceProvider.php
app/Shared/Contracts/MaterialCatalog.php
app/Shared/Contracts/PurchaseOrderReferences.php
app/Shared/Contracts/SupplierCatalog.php
app/Shared/Controllers/DashboardController.php
app/Shared/Services/DashboardService.php
app/Modules/Module1SupplierOrders/README.md
app/Modules/Module1SupplierOrders/Controllers/PurchaseOrderController.php
app/Modules/Module1SupplierOrders/Controllers/SupplierController.php
app/Modules/Module1SupplierOrders/Models/PurchaseOrder.php
app/Modules/Module1SupplierOrders/Models/PurchaseOrderStatusHistory.php
app/Modules/Module1SupplierOrders/Models/Supplier.php
app/Modules/Module1SupplierOrders/Policies/PurchaseOrderStatusPolicy.php
app/Modules/Module1SupplierOrders/Repositories/PurchaseOrderRepository.php
app/Modules/Module1SupplierOrders/Repositories/SupplierRepository.php
app/Modules/Module1SupplierOrders/Requests/CancelPurchaseOrderRequest.php
app/Modules/Module1SupplierOrders/Requests/ReceivePurchaseOrderRequest.php
app/Modules/Module1SupplierOrders/Requests/StorePurchaseOrderRequest.php
app/Modules/Module1SupplierOrders/Requests/StoreSupplierRequest.php
app/Modules/Module1SupplierOrders/Requests/UpdateSupplierRequest.php
app/Modules/Module1SupplierOrders/Requests/VoidPurchaseOrderRequest.php
app/Modules/Module1SupplierOrders/Services/Module1PageService.php
app/Modules/Module1SupplierOrders/Services/PurchaseOrderService.php
app/Modules/Module1SupplierOrders/Services/SupplierService.php
app/Modules/Module2InventoryExpiry/README.md
app/Modules/Module2InventoryExpiry/Controllers/BatchController.php
app/Modules/Module2InventoryExpiry/Models/DessertBatch.php
app/Modules/Module2InventoryExpiry/Models/WastageLog.php
app/Modules/Module2InventoryExpiry/Policies/.gitignore
app/Modules/Module2InventoryExpiry/Repositories/BatchRepository.php
app/Modules/Module2InventoryExpiry/Requests/AdjustBatchStockRequest.php
app/Modules/Module2InventoryExpiry/Requests/StoreBatchRequest.php
app/Modules/Module2InventoryExpiry/Services/ExpiryService.php
app/Modules/Module2InventoryExpiry/Services/InventoryService.php
app/Modules/Module3RawMaterials/README.md
app/Modules/Module3RawMaterials/Controllers/RawMaterialController.php
app/Modules/Module3RawMaterials/Models/RawMaterial.php
app/Modules/Module3RawMaterials/Policies/.gitignore
app/Modules/Module3RawMaterials/Repositories/RawMaterialRepository.php
app/Modules/Module3RawMaterials/Requests/AdjustRawMaterialStockRequest.php
app/Modules/Module3RawMaterials/Requests/StoreRawMaterialRequest.php
app/Modules/Module3RawMaterials/Requests/UpdateRawMaterialRequest.php
app/Modules/Module3RawMaterials/Services/RawMaterialService.php
bootstrap/app.php
bootstrap/providers.php
bootstrap/cache/.gitignore
config/app.php
config/cache.php
config/database.php
config/logging.php
config/session.php
config/view.php
database/migrations/2026_11_16_000001_adopt_inventory_tables.php
database/migrations/2026_11_16_000002_preserve_purchase_order_history.php
docs/CURRENT_SYSTEM_ANALYSIS.md
docs/CONVERSION_REPORT.md
public/.htaccess
public/index.php
public/sukadessertlogo.jpg
resources/views/dashboard.blade.php
resources/views/errors/database.blade.php
resources/views/module1/layout.blade.php
resources/views/module1/purchase-orders/create.blade.php
resources/views/module1/purchase-orders/details-modal.blade.php
resources/views/module1/purchase-orders/receive.blade.php
resources/views/module1/purchase-orders/show.blade.php
resources/views/module1/purchase-orders/tracking.blade.php
resources/views/module1/suppliers/form.blade.php
resources/views/module1/suppliers/index.blade.php
resources/views/module2/batches/index.blade.php
resources/views/module3/layout.blade.php
resources/views/module3/materials/adjustments.blade.php
resources/views/module3/materials/create.blade.php
resources/views/module3/materials/index.blade.php
resources/views/shared/pagination.blade.php
routes/console.php
routes/module1.php
routes/module2.php
routes/module3.php
routes/web.php
storage/framework/cache/data/.gitignore
storage/framework/sessions/.gitignore
storage/framework/views/.gitignore
storage/logs/.gitignore
tests/TestCase.php
tests/Feature/Module1/PurchaseOrderStatusTest.php
tests/Feature/Module1/PurchaseOrderTest.php
tests/Feature/Module1/SupplierTest.php
tests/Feature/Module2/InventoryTest.php
tests/Feature/Module3/RawMaterialTest.php
tests/Feature/Shared/CapacityTest.php
tests/Feature/Shared/ErrorHandlingTest.php
tests/Feature/Shared/RegressionTest.php
tests/Unit/Module1/PurchaseOrderServiceTest.php
tests/Unit/Module2/ExpiryServiceTest.php
tools/browser-smoke.cjs
tools/convert-legacy-views.cjs
tools/finish-views.cjs
tools/mysql-regression.php
tools/mysql-smoke.cjs
tools/preview.php
tools/verify-preserved-ui.cjs
```

## 2. Existing files modified

None by this refactor. The four original PHP files, SQL, logo and existing recovery/capacity files were retained. `module1_supplier_order.php` and `suka_dessert_inventory.sql` already showed uncommitted changes at the start; `MODULE1_RECOVERY.md` and `module1_capacity_seed.sql` were already untracked. Those changes were not overwritten, reset or attributed to this conversion. No commit was created.

The local generated `.env` is ignored and contains the application key plus connection settings copied from `.env.example`.

## 3. 📦 Module 1 architecture

SupplierController and PurchaseOrderController receive HTTP requests, invoke dedicated Form Requests/services and return Blade/JSON/redirect responses. SupplierService owns supplier lifecycle. PurchaseOrderService owns creation and transitions through PurchaseOrderStatusPolicy. Module1PageService prepares data for the unchanged supplier/PO screens. Repositories query the database; Eloquent entities retain supplier_id/order_id and existing relationships.

Allowed transitions are exactly Pending -> Received, Cancelled or Voided. Every final state is immutable. Both cancellation and voiding retain records. Status history includes creation, transitions and labelled baselines for imported existing orders. The existing details modal loads history; a details Blade page is available at the PO show route. Receiving does not modify material quantities.

## 4. 📅 Module 2 architecture

BatchController -> StoreBatchRequest/AdjustBatchStockRequest -> InventoryService/ExpiryService -> BatchRepository/DessertBatch/WastageLog. It owns only dessert_batches and wastage_logs. The original same-day expiry and three-day warning rules, creation/search, sold/wasted deductions and deletion cascade to wastage logs are preserved. No Module 1/3 service or controller dependency exists.

## 5. 🧱 Module 3 architecture

RawMaterialController -> dedicated create/update/adjust Form Requests -> RawMaterialService -> RawMaterialRepository/RawMaterial. It owns raw_materials CRUD, stock status, received/used adjustments, SQL filters and low-stock alerts. Integer hundredths prevent balance rounding errors. Reorder/Create PO remains a navigation link, with no PO writes in this module.

Each module has its own README, Controllers, Requests, Services, Models, Policies and Repositories locations. No artificial authorization rules were invented: the original system has no role/login system. Module 1's policy is a business transition policy; Module 2/3 policy directories are reserved.

## 6. 🔗 Shared components

- MaterialCatalog: read-only options and supplier-reference checks implemented by Module 3's repository.
- SupplierCatalog: read-only supplier choices implemented by Module 1's repository.
- PurchaseOrderReferences: read-only material-reference checks implemented by Module 1's repository.
- AppServiceProvider binds these interfaces. Cross-module entity relationships are explicit; no tables are duplicated.
- Shared DashboardController/DashboardService produce read-only aggregate projections. Shared pagination is presentation only.
- Laravel bootstrapping, session/CSRF/error handling, environment configuration and public logo are infrastructure.

## 7. 🗄️ Database changes

Prepared two migrations; neither was applied to the user's configured application database. The existing default MySQL server was not running. Verification used isolated databases only.

1. Adopt all existing tables, creating only missing ones. Preserve unsigned custom IDs, decimals, existing fields, unique supplier email, FK/status/date indexes and absence of Eloquent timestamps. Do not import sample rows or reset IDs.
2. Add remarks if missing, extend the MySQL status enum with Voided, replace supplier/material cascades that could erase POs with RESTRICT, and create purchase_order_status_history with a restrictive PO foreign key and an order/time index. Existing orders get labelled current-status baselines; earlier timestamps are explicitly unknown.

Deleting a supplier now requires no material/PO references; deleting a material requires no PO references. This intentional correction is needed for historical retention and module ownership. Batch-to-wastage cascades remain unchanged.

MySQL DDL may commit independently of a transaction. Rehearse against a backup copy before applying migrations. Destructive down migrations are deliberately refused; adoption and audit data must not disappear during rollback. See the root README for backup/recovery instructions.

## 8. 🛣️ Route changes

- / -> dashboard.
- /module1/suppliers: GET/POST; /{supplier}: PATCH/DELETE.
- /module1/purchase-orders: GET/POST; /create and /receiving: GET; /{order}: GET; /{order}/receive, /cancel, /void: POST.
- /module2/batches: GET/POST; /{batch}/adjust: POST; /{batch}: DELETE.
- /module3/materials: GET/POST; /create and /adjustments: GET; /{material}: PATCH/DELETE; /{material}/adjust: POST.

Each module has its own route file, namespace prefix and named routes. Shared web middleware supplies CSRF/session protection. Old GET .php bookmarks redirect to their matching Laravel route, preserving applicable query parameters. Legacy POST action dispatch is not served. The existing JavaScript now selects named endpoint URLs and HTTP method overrides for its modals. Unselected dynamic form endpoints contain a nonnumeric placeholder so missing JavaScript cannot accidentally create a record.

The route-list check displayed 28 application routes with --except-vendor. The framework health route /up is registered separately.

## 9. ✅ Validation changes

Move form validation to module-specific Form Requests. Enforce required strings and database column lengths, supplier email uniqueness and phone format, existing supplier/material references, exact date formats and production/expiry ordering, decimal precision/capacity, unsigned batch quantities, positive adjustments, and conditional wastage reason/staff. PO creation is Pending only; transition target comes from its endpoint. Views show validation errors and restore applicable input values; all POST forms have Laravel CSRF tokens.

Positive decimal PO quantities are accepted, matching the user's requirement and existing DECIMAL column; the legacy integer-only validator was inconsistent with those requirements. Existing material balances retain two-decimal handling.

## 10. 🔒 Transactions and recoverability

All supplier, PO, dessert and material writes use DB::transaction(). Updates/deletes and stock/status operations lock their relevant parent/entity row before checking and writing. PO mutation and history insertion share one transaction. Dessert deductions and wastage insertion share one transaction. Failed rules produce safe validation messages. Query exceptions go to Laravel logs and yield a generic 503 response; technical connection/SQL details are not displayed.

Tests injected history/wastage failures to prove rollback. MariaDB verification confirmed real InnoDB rollback and blocking of a competing writer by the repository's lockForUpdate().

## 11. ⚡ Capacity and performance

Listings use SQL filters/order/aggregates and 20-row pagination. PO supplier/material and material supplier relationships are eager-loaded. Receiving queries Pending orders directly. Low-stock alerts are filtered in SQL and independently paginated. Choice queries select only needed fields and remain separate from paginated directories, so all 500 suppliers are selectable. No PurchaseOrder::all() or view-level SQL is used. Existing join/status/date indexes are retained; history adds an order/time index.

SQLite capacity testing used 500 matching suppliers and POs, verified 20-row pages and at most four queries for the PO listing with related data. The same 500-record filtering/pagination check passed on MariaDB. These checks demonstrate query/pagination behavior, not a production throughput or latency benchmark.

## 12. 🧪 Tests executed and results

| Check | Result |
| --- | --- |
| PHPUnit 11.5.58 on PHP 8.2.12 | **30 tests, 287 assertions passed** |
| Supplier CRUD, duplicate email/invalid phone, referenced deletes, missing IDs | Passed |
| Decimal PO creation, invalid references/dates/status, atomic history | Passed |
| All allowed transitions, immutable finals/replays, endpoint-selected target, stock unchanged | Passed |
| Dessert CRUD/search, expiry thresholds, sold/wasted deductions, conditional fields, rollback | Passed |
| Material CRUD/filtering, decimal adjustments, underflow/overflow/precision, historical references | Passed |
| Nine original screens, show details page, old bookmarks, CSRF, shared custom-ID relationships | Passed |
| Safe logged database failure with no exception-detail exposure | Passed |
| Idempotent adoption/history baselines and preserved IDs | Passed |
| Capacity: 500 suppliers + 500 POs, pagination, bounded eager-loading queries | Passed on SQLite and MariaDB |
| Separate temporary MariaDB 10.4.32: migrations against the actual legacy SQL | Passed; all original rows and IDs in five tables matched snapshots |
| MariaDB restrictive FKs, final states, audit rollback, manual stock, competing connection lock | Passed |
| Headless Chrome: supplier edit/add-after-edit/delete, decimal PO creation, receive/cancel/void/history | Passed |
| Headless Chrome: PO receipt leaves raw stock unchanged, material quick adjustment, dessert wastage, mobile sidebar | Passed; no application JavaScript exceptions |
| CSS/visual asset preservation | All four inline CSS blocks unchanged; original CDN/font references retained; logo byte-identical |
| Composer manifest validation | composer validate --strict passed |
| PHP and compiled Blade syntax | 69 source PHP files and 36 generated/compiled view files passed lint at verification time |
| Routes and Blade compilation | route:list and view:cache passed |
| Node migration/browser/MariaDB helper syntax | Passed |

PHPUnit forces an isolated in-memory SQLite connection and refuses other databases. Browser tests use uniquely named SQLite files under ignored test storage. MariaDB tests initialize a fresh private data directory, use a separate free port, check @@datadir before importing, and shut down the temporary server. No normal XAMPP service or user database was started, migrated, seeded or reset.

Browser smoke tests blocked third-party CSS/font requests for deterministic interaction testing. CSS/source checks establish preservation; no pixel-perfect visual comparison or production load test is claimed.

## 13. Remaining issues / operating steps

- Configure/review .env, back up the existing application database, rehearse migrations on its copy, then apply them deliberately. Set Apache's document root to public/ or use php artisan serve. The configured application database has not been changed.
- Existing transition history before migration cannot be reconstructed; imported baselines label this limitation.
- The dashboard retains the original two-day urgency display and counts based on stored batch statuses; Module 2 retains its separate three-day rule and refresh-on-load behavior.
- Original prototype Reports/Settings links remain placeholders, as they were before. Existing UI CDN resources still require external access in ordinary use. No authentication/role feature was added.
- The manual stock handoff between receiving a PO and adjusting Module 3 remains intentional. Concurrent production workload/throughput and deployment-specific configuration still require the target environment; no evidence of unresolved code-test failures remains.
- Ignored local test fixtures remain available for inspection. They are not deployed application data. The helper servers were shut down after verification.

## 14. Module-separation confirmation

Module 1 writes suppliers/POs/history only. Module 2 writes dessert batches/wastage only. Module 3 writes raw materials only. No module invokes another module's controller, internal service or Blade view. Shared read-only interfaces, entity relationships and the read-only dashboard preserve one database without mixing business responsibility. The existing CSS, page structures, navigation, cards, forms and modals were retained; only Laravel routing/validation integration, pagination, audit-history display and required historical-delete protection were added.

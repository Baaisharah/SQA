# Current system analysis and migration map

> **Clarification added 2026-12-05.** This is the pre-conversion analysis, kept as a historical record. File locations below are the original ones: the old PHP pages and root logo are now in `legacy/`.

Prepared before conversion. Original PHP, SQL, logo, recovery documentation and capacity seed are retained, including pre-existing uncommitted changes.

## Current system

All four pages embed PDO queries, configuration, HTTP dispatch, HTML and UI JavaScript. The three module pages manage their own native PHP sessions and CSRF tokens. No framework, dependency manifest, automated tests, authentication or role model exists. CSS uses Tailwind CDN, Font Awesome, Google Fonts and inline custom rules. Preserve these assets and responsive layouts.

### Module 1: Supplier and Purchase Orders
- File: module1_supplier_order.php. Tabs: suppliers, create-order, orders, receive.
- Actions/forms: create_supplier, update_supplier, delete_supplier, create_order, update_order_status. Modals provide edit, delete, details and status confirmation, with optional remarks.
- Helpers: escaping, redirects/flash, CSRF, date/phone checks, existence and status checks.
- SQL: supplier CRUD and search; material lookup; joined PO listing/search/status-first ordering; supplier/PO statistics; locked PO status update. Also performs status-enum/remarks DDL on page load; move this to migrations.
- Tables owned: suppliers, purchase_orders. Read-only relationship: raw_materials identifiers/name/unit.
- Rules: only Pending -> Received/Cancelled/Voided, final states immutable; receiving never updates raw material quantities. Transactions already wrap supplier/PO mutations.
- Conflicts discovered: deleting suppliers cascades materials and PO history; prohibit referenced-supplier deletion. No separate audit history exists; add an append-only history table. Quantity storage is decimal but old validation requires integers; accept positive two-decimal quantities to match requested rules and existing column.
- Destinations: SupplierController, PurchaseOrderController; SupplierService, PurchaseOrderService; SupplierRepository, PurchaseOrderRepository; Supplier, PurchaseOrder, PurchaseOrderStatusHistory models; Store/UpdateSupplierRequest, StorePurchaseOrderRequest, Receive/Cancel/VoidPurchaseOrderRequest. Views under module1/suppliers and module1/purchase-orders; routes/module1.php.

### Module 2: Inventory and Expiry
- File: module2_inventory_expiry.php. Page: dessert batches, create/adjust/details/delete modals.
- Actions/forms: create_batch, update_stock (sold or wasted), delete_batch. Search: item/category/storage.
- SQL: batch insert/delete; row-locked quantity deduction and optional wastage insert in one transaction; date-derived status refresh; status/expiry-sorted listing; aggregate statistics including wastage-log count.
- Tables owned: dessert_batches, wastage_logs. No dependency on supplier/material/PO workflows.
- Rules: expiry today or earlier is Expired, next three days Expiring Soon, later Fresh. Expiry >= production; stock deductions cannot exceed available quantity. Wastage requires reason and staff; deleting a batch also deletes its wastage logs (preserve existing behavior).
- Destinations: BatchController; InventoryService, ExpiryService; BatchRepository; DessertBatch, WastageLog; StoreBatchRequest, AdjustBatchStockRequest. Views module2/batches; routes/module2.php.

### Module 3: Ingredient and Raw Material
- File: module3_ingredient_raw.php. Tabs: materials, add-material, adjustments.
- Actions/forms: create_material, update_material, adjust_stock (received/used), delete_material; details/edit/quick-adjust/delete modals.
- SQL: material CRUD; supplier join and text/category/stock filtering; category/options queries; full-material lookup; stock aggregates; row-locked adjustment.
- Tables owned: raw_materials. Read-only relationships: supplier identity; PO references solely to prevent historical data loss during material deletion.
- Rules: quantity <= 0 Out of Stock, positive quantity <= reorder level Low Stock, otherwise Available. Non-negative two-decimal balances; adjustments positive; no PO changes. Low-stock PO link is navigation only.
- Conflict: material deletion currently cascades orders; prohibit deletion of referenced materials to retain PO history.
- Destinations: RawMaterialController; RawMaterialService; RawMaterialRepository; RawMaterial; Store/UpdateRawMaterialRequest, AdjustRawMaterialStockRequest. Views module3/materials; routes/module3.php.

### Shared dashboard and schema
- dashboard.php reads totals, six low-stock materials, six urgent expiry batches, six recent orders and overview percentages. Move to shared read-only DashboardController/DashboardService; no module mutations.
- suka_dessert_inventory.sql: five InnoDB tables with unsigned integer custom primary keys, decimals, date/status columns; supplier email unique; FK/status/date indexes. No Eloquent timestamps. Do not import this sample-data script into an existing database.
- module1_capacity_seed.sql: optional development seed for 500 suppliers/orders; never run automatically.
- MODULE1_RECOVERY.md: existing export/restore instructions retained; extend Laravel recovery instructions separately.
- sukadessertlogo.jpg: copy unchanged to public asset directory.

## Migration map (all current files)

| Source | Controller | Service / repository | Model | Request | Blade / route |
| --- | --- | --- | --- | --- | --- |
| module1_supplier_order.php supplier actions | Module1/SupplierController | SupplierService / SupplierRepository | Supplier | StoreSupplierRequest, UpdateSupplierRequest | module1/suppliers/*; module1.suppliers.* |
| module1_supplier_order.php PO actions | Module1/PurchaseOrderController | PurchaseOrderService / PurchaseOrderRepository | PurchaseOrder, PurchaseOrderStatusHistory | StorePurchaseOrderRequest, ReceivePurchaseOrderRequest, CancelPurchaseOrderRequest, VoidPurchaseOrderRequest | module1/purchase-orders/*; module1.purchase-orders.* |
| module2_inventory_expiry.php | Module2/BatchController | InventoryService, ExpiryService / BatchRepository | DessertBatch, WastageLog | StoreBatchRequest, AdjustBatchStockRequest | module2/batches/*; module2.batches.* |
| module3_ingredient_raw.php | Module3/RawMaterialController | RawMaterialService / RawMaterialRepository | RawMaterial | StoreRawMaterialRequest, UpdateRawMaterialRequest, AdjustRawMaterialStockRequest | module3/materials/*; module3.materials.* |
| dashboard.php | Shared/DashboardController | DashboardService | Read-only projections | None (GET) | dashboard; dashboard |
| suka_dessert_inventory.sql | None | None | Existing tables | None | Baseline/adoption and additive migrations; retain original |
| module1_capacity_seed.sql | None | None | None | None | Retain optional development SQL |
| MODULE1_RECOVERY.md | None | None | None | None | Retain; add Laravel operation guide |
| sukadessertlogo.jpg | None | None | None | None | public/sukadessertlogo.jpg unchanged |

## Boundaries and conversion sequence

Each module has its own Controllers, Requests, Services, Models, Policies, Repositories and README; views and routes remain module-scoped. Shared contracts provide read-only catalogs/reference checks. No module calls another module controller/internal service or writes another module table. Shared Eloquent relationships may reference entity models. No duplicate tables.

Create bootstrapping -> models/relationships -> requests -> transactional services -> thin controllers -> preserve HTML as Blade -> named module routes -> independent module tests -> shared-relationship/regression/capacity tests. Keep legacy files outside the served public directory. Database migrations are prepared only; do not run against the existing database. Test using an isolated in-memory SQLite connection and, if available, a separate MySQL test database.

# 📦 Module 1 — Supplier and Purchase Orders

🎯 **Responsibility:** supplier lifecycle, creating POs, tracking/receiving/cancelling/voiding and persisted status history. Received, Cancelled and Voided are final states. Receiving never changes stock.

- 🎮 **Controllers:** SupplierController, PurchaseOrderController. HTTP validation, service calls, views and redirects only.
- 🧠 **Services:** SupplierService (supplier transactions/reference protection), PurchaseOrderService (creation and locked transitions), Module1PageService (read data for the preserved UI).
- 📐 **Policies:** PurchaseOrderStatusPolicy (transitions), OrderQuantityPolicy (countable units).
- 🗃️ **Models:** Supplier, PurchaseOrder, PurchaseOrderStatusHistory. Existing primary keys, no automatic timestamps, explicit relationships. Repositories own paginated queries and persistence.
- ✅ **Form Requests:** StoreSupplierRequest, UpdateSupplierRequest, StorePurchaseOrderRequest, ReceivePurchaseOrderRequest, CancelPurchaseOrderRequest, VoidPurchaseOrderRequest.
- 👁️ **Views:** resources/views/module1/layout.blade.php, suppliers/index and form, purchase-orders/create, tracking (with the Receive, Cancel and Void actions; the old receiving page address redirects here), show and details-modal. Existing modal-based supplier add/edit is preserved in form.blade.php.
- 🛣️ **Routes:** routes/module1.php; module1.suppliers.* and module1.purchase-orders.* under /module1.
- 🗄️ **Database tables:** writes suppliers, purchase_orders, purchase_order_status_history; reads material identifiers/name/unit through MaterialCatalog. Existing orders receive labelled import baselines, not invented historical transitions.
- 🔗 **Relationships:** suppliers -> purchase_orders; suppliers -> raw_materials; raw_materials -> purchase_orders. Catalog contracts expose only read operations, bound by the shared provider. No duplicate material/supplier tables.
- 🔒 **Transactions:** every supplier write and PO creation/transition; lock parent supplier or PO before mutable operations. History insert shares its PO transaction. Restrict supplier deletion when referenced.
- ⚡ **Capacity:** SQL search and pagination, eager-loaded supplier/material relationships, compact choice queries, existing indexes.
- 🧪 **Tests:** tests/Feature/Module1, tests/Unit/Module1; shared capacity/relationship coverage in tests/Feature/Shared.
- 🚫 **Must not modify:** raw-material quantities, reorder rules, dessert batches, expiry or wastage. Must not call another module's controllers/internal services/views or delete final PO history. PurchaseOrderStatusPolicy is a domain policy, not an invented login policy.

## Phase 2 — business rules and data integrity

- 🔗 **Supplier → material:** a new order accepts only a material whose `raw_materials.supplier_id` is the chosen supplier (read through the existing `Supplier::materials()` relationship; Module 3 and the shared contracts are untouched). Enforced in the browser (the material list is disabled until a supplier is chosen and reset when it changes), in `StorePurchaseOrderRequest` and again inside the creation transaction. Historical orders that do not match are left as they are.
- 🧾 **Create:** the Create page opens a review dialog (supplier, material, quantity with unit, order date, initial status Pending). Back/close creates nothing and keeps the values; only *Confirm & Create* submits.
- 🔁 **Duplicate protection:** every form carries a `submission_token` (UUID). The UNIQUE column `purchase_orders.submission_token` guarantees one order per token, even for simultaneous requests; a repeat returns the existing order. New tokens are issued per intentional order, so repeated identical orders stay allowed. Creation and the initial history row are one transaction.
- 🔢 **Quantity and date:** greater than zero, DECIMAL(10,2) maximum. Whole numbers only for clearly countable units (`OrderQuantityPolicy`: piece(s), pc(s), box(es)); every other unit allows two decimals. The order date is always "today" in the application timezone, set on the server; any posted date is ignored. The status selector was removed (new orders are always Pending).
- 📏 **Unit snapshot:** `purchase_orders.unit_snapshot` (nullable) stores the material's unit at creation time, captured on the server under a shared row lock. Tracking, Order Details, history and the confirmation dialogs show it. Older orders have no snapshot and show the material's current unit marked with `*`; nothing is back-filled.
- ✅ **Receive / Cancel / Void:** each opens a confirmation dialog with the order details. Receive remarks are optional (max 500); Cancel and Void require a reason (max 500), checked in the browser and in the Form Requests and service. The text is stored in `purchase_order_status_history.remarks`; the order's own `remarks` is never overwritten. Only Pending orders can change; no stock is updated (do it in Module 3).
- 🗄️ **Migration:** `2026_12_06_000004_add_unit_snapshot_and_submission_token_to_purchase_orders` (adds two nullable columns and one unique index; guarded and non-destructive). It must be run before the updated Module 1 can create orders.

## Phase 3 — details, filtering and error handling

- 🕒 **Details and history:** dates show as `06 Dec 2026`, history times as `06 Dec 2026, 02:06 PM`. Stored `changed_at` values are read once in the application timezone and converted once to `Asia/Kuala_Lumpur` (`Module1PageService::timeline`); stored values are never changed. The history is a vertical, chronological timeline (`purchase-orders/timeline.blade.php`, shared by the page and the modal). Imported baseline rows are labelled "Imported record"; order creation is a separate event; remarks and reasons are shown apart from the transition. Status colours come from one pill style everywhere.
- 🔢 **Quantity display:** countable units drop pointless decimals (`14 pieces`); measured units keep their stored value (`1.13 kg`). Display only: stored values, unit snapshots and the `*` current-unit marker are unchanged.
- 🔎 **Order Tracking toolbar:** search (PO-1585 / 1585, supplier, material, status), status, supplier, From/To date and sort (Pending First default, Newest, Oldest). Parsed by `Support/OrderListingFilters`, executed in SQL by `PurchaseOrderRepository::listing` (EXISTS sub-queries, indexed columns, `order_id` tie-breaker, 20 per page, eager loading). `%` and `_` are literal (`Support/LikeSearch`, escape `!`). Invalid values are ignored, explained in a banner and answered with HTTP 422, never 500; pagination links carry only valid filters.
- 🛡️ **Protection:** `order_status` is not mass-assignable. New orders are set to Pending only in `PurchaseOrderRepository::create`; transitions only in `PurchaseOrderService` after `PurchaseOrderStatusPolicy`. PO and supplier IDs outside `1..4294967295` or not numeric return 404.
- ⚠️ **Errors:** a stale or already-final order shows a banner naming the order and its status (no dialog is reopened). Missing reasons reopen the same Receive/Cancel/Void dialog with the typed text. Supplier add/edit failures reopen the correct dialog with the values, the supplier ID and messages under each field. A blocked supplier deletion explains why.

## Phase 4.1 — corrections

- Creation ignores any client-supplied `order_status` (no validation rule; every new order is Pending, set in `PurchaseOrderRepository::create`).
- `PurchaseOrderRepository::listing()` takes the filter array only.
- `PurchaseOrderService` runs creation and every transition with `PurchaseOrderService::ATTEMPTS` (3) total attempts: Laravel rolls back and re-runs the transaction only for deadlocks and lock-wait timeouts. Validation errors and invalid transitions are never retried. When all attempts fail nothing is saved and the user sees a "system is busy, please try again" message (error key `database_busy`).

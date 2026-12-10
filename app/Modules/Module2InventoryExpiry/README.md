# 📅 Module 2 — Inventory and Expiry

🎯 **Responsibility:** dessert batch creation/deletion/search, expiry refresh, sold deductions and wastage logging. This module has no supplier/PO/material workflow dependency.

- 🎮 **Controllers:** BatchController.
- 🧠 **Services:** InventoryService for dessert inventory transactions and page data; ExpiryService for date boundaries. Expiry today or earlier is Expired; next three days Expiring Soon; later Fresh.
- 🗃️ **Models / repository:** DessertBatch, WastageLog, BatchRepository. Custom batch_id/log_id keys; no Eloquent timestamps; relationship connects wastage to its batch.
- ✅ **Form Requests:** StoreBatchRequest, AdjustBatchStockRequest. Valid dates, expiry >= production, unsigned integer quantity, positive deductions, wastage reason/staff required when wasted.
- 👁️ **Views:** resources/views/module2/batches/index.blade.php preserves the original page, creation, details, adjustment and delete modals.
- 🛣️ **Routes:** routes/module2.php; module2.batches.* under /module2/batches.
- 🗄️ **Database tables:** dessert_batches and wastage_logs only.
- 🔗 **Shared relationships:** none across modules. Internal FK: dessert_batches.batch_id -> wastage_logs.batch_id.
- 🔒 **Transactions:** create/delete/status refresh and stock adjustment. Lock batch before checking quantity; deduction and wastage log commit together. Preserve existing batch-delete cascade to wastage logs.
- ⚡ **Capacity:** SQL text filtering, expiry/status ordering, aggregates and 20-row pages. Existing status/expiry indexes retained.
- 🧪 **Tests:** tests/Feature/Module2 and tests/Unit/Module2.
- 🚫 **Must not modify:** suppliers, purchase orders, purchase-order history, raw material quantities or reorder levels. Do not import Module 1/3 workflows, services, controllers or views. Access: every route requires sign-in; deleting a batch is admin-only (`role:admin` in routes/module2.php) and the delete button is hidden for staff. A module-local policy is not needed yet; the Policies directory stays reserved.

# 📦 Module 1 — Supplier and Purchase Orders

🎯 **Responsibility:** supplier lifecycle, creating POs, tracking/receiving/cancelling/voiding and persisted status history. Received, Cancelled and Voided are final states. Receiving never changes stock.

- 🎮 **Controllers:** SupplierController, PurchaseOrderController. HTTP validation, service calls, views and redirects only.
- 🧠 **Services:** SupplierService (supplier transactions/reference protection), PurchaseOrderService (creation and locked transitions), Module1PageService (read data for the preserved UI).
- 🗃️ **Models:** Supplier, PurchaseOrder, PurchaseOrderStatusHistory. Existing primary keys, no automatic timestamps, explicit relationships. Repositories own paginated queries and persistence.
- ✅ **Form Requests:** StoreSupplierRequest, UpdateSupplierRequest, StorePurchaseOrderRequest, ReceivePurchaseOrderRequest, CancelPurchaseOrderRequest, VoidPurchaseOrderRequest.
- 👁️ **Views:** resources/views/module1/layout.blade.php, suppliers/index and form, purchase-orders/create, tracking, receive, show and details-modal. Existing modal-based supplier add/edit is preserved in form.blade.php.
- 🛣️ **Routes:** routes/module1.php; module1.suppliers.* and module1.purchase-orders.* under /module1.
- 🗄️ **Database tables:** writes suppliers, purchase_orders, purchase_order_status_history; reads material identifiers/name/unit through MaterialCatalog. Existing orders receive labelled import baselines, not invented historical transitions.
- 🔗 **Relationships:** suppliers -> purchase_orders; suppliers -> raw_materials; raw_materials -> purchase_orders. Catalog contracts expose only read operations, bound by the shared provider. No duplicate material/supplier tables.
- 🔒 **Transactions:** every supplier write and PO creation/transition; lock parent supplier or PO before mutable operations. History insert shares its PO transaction. Restrict supplier deletion when referenced.
- ⚡ **Capacity:** SQL search and pagination, eager-loaded supplier/material relationships, compact choice queries, existing indexes.
- 🧪 **Tests:** tests/Feature/Module1, tests/Unit/Module1; shared capacity/relationship coverage in tests/Feature/Shared.
- 🚫 **Must not modify:** raw-material quantities, reorder rules, dessert batches, expiry or wastage. Must not call another module's controllers/internal services/views or delete final PO history. PurchaseOrderStatusPolicy is a domain policy, not an invented login policy.

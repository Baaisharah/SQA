# 🧱 Module 3 — Ingredient and Raw Material

🎯 **Responsibility:** raw material CRUD/search/category and stock filters, manual received/used adjustments, stock status and reorder alerts.

- 🎮 **Controllers:** RawMaterialController.
- 🧠 **Services:** RawMaterialService. Quantity <= 0 is Out of Stock; positive quantity <= reorder level is Low Stock; otherwise Available. Decimal adjustments use integer hundredths and enforce column capacity.
- 🗃️ **Model / repository:** RawMaterial, RawMaterialRepository. Existing material_id key and DECIMAL(10,2) casts; supplier/PO relationships represent shared references only.
- ✅ **Form Requests:** StoreRawMaterialRequest, UpdateRawMaterialRequest, AdjustRawMaterialStockRequest. Existing supplier, valid lengths, non-negative balances/levels, positive two-decimal adjustments.
- 👁️ **Views:** resources/views/module3/layout.blade.php and materials/index, create, adjustments. Original quick-adjust/edit/details/delete modals remain in the module shell.
- 🛣️ **Routes:** routes/module3.php; module3.materials.* under /module3/materials.
- 🗄️ **Database table:** writes raw_materials only. SupplierCatalog reads supplier options. PurchaseOrderReferences checks whether a material can be deleted without losing historical POs.
- 🔗 **Relationships:** suppliers.supplier_id -> raw_materials.supplier_id; raw_materials.material_id -> purchase_orders.material_id. Read-only contracts do not expose another module's mutable workflow.
- 🔒 **Transactions:** all writes; row locks on update/adjust/delete; prevent negative/overflow balances; referenced material deletion rejected. No purchase-order writes.
- ⚡ **Capacity:** SQL category/status/text search, eager supplier loading, 20-row table and alert pages, compact lookup queries. Low-stock filtering happens in SQL.
- 🧪 **Tests:** tests/Feature/Module3 and shared relationship tests.
- 🚫 **Must not modify:** supplier data, PO creation/status/history, dessert stock, expiry or wastage. Reorder/Create PO is a navigation link only. Policies directory is reserved; no new login/role requirements are invented.

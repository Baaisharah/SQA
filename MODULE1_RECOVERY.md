# Module 1 Recovery Procedure

Use these commands against a development or backup environment. They do not run from the web page and do not change Module 2 or Module 3.

## Export supplier and purchase-order data

```powershell
mysqldump -uroot -p --single-transaction suka_dessert_inventory suppliers raw_materials purchase_orders > module1-backup.sql
```

The `--single-transaction` option creates a consistent InnoDB snapshot without locking normal reads.

## Restore a backup

```powershell
mysql -uroot -p suka_dessert_inventory < module1-backup.sql
```

Restore only after confirming the target database and backup file. A restore replaces rows in the selected tables.

## Recovery behavior in the application

Supplier and purchase-order writes use database transactions. If a write fails, Module 1 rolls back the transaction, logs the technical error to the PHP error log, and shows a generic error message without exposing credentials or SQL details.

Normal purchase-order cancellation changes `Pending` to `Cancelled` and retains the record for history. A mistaken or invalid purchase order changes `Pending` to `Voided` and is also retained for audit history. Receiving changes `Pending` to `Received` only; it does not change raw-material quantity. `Received`, `Cancelled`, and `Voided` are final statuses.

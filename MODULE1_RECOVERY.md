# Backup and Recovery Procedure

Back up the **complete** database. Partial, table-by-table exports are not enough: purchase orders depend on suppliers, materials and status history, and Laravel needs the `migrations` table to know which migrations have run.

A full backup contains these seven tables:

`suppliers`, `raw_materials`, `purchase_orders`, `purchase_order_status_history`, `dessert_batches`, `wastage_logs`, `migrations`

The commands below are for Windows PowerShell with XAMPP. They do not run from the web page. Add `-p` after `-uroot` if your MySQL account has a password.

## Back up

Save backups **outside the repository folder**. They contain your data and must not be committed.

```powershell
New-Item -ItemType Directory -Force C:\suka-backups
$file = "C:\suka-backups\suka_full_$(Get-Date -Format yyyyMMdd_HHmmss).sql"
C:\xampp\mysql\bin\mysqldump.exe -uroot --single-transaction --routines --triggers --default-character-set=utf8mb4 --result-file="$file" suka_dessert_inventory
```

`--single-transaction` creates a consistent InnoDB snapshot without blocking normal use. Use `--result-file` rather than `>`: Windows PowerShell redirection can change the file encoding.

Check that every table is in the file (expect the seven names above):

```powershell
Select-String -Path $file -Pattern '^CREATE TABLE'
```

## Restore

First restore into a **new, separate** database and check it. This leaves the current database untouched. Replace `<file>` with your backup's file name.

```powershell
C:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE suka_dessert_restore_check CHARACTER SET utf8mb4"
cmd /c "C:\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 suka_dessert_restore_check < C:\suka-backups\<file>"
```

Only after confirming the contents, and only if the real database must be replaced: stop the application, take one more backup of the current state, then run the same restore command with `suka_dessert_inventory` as the target.

**A restore replaces the tables in the target database.** Changes made after the backup are lost.

After restoring, run `php artisan migrate:status`.

## Recovery behavior in the application

Writes use database transactions. If a write fails, the transaction is rolled back, the technical error is written to `storage/logs/laravel.log`, and the user sees a generic message without credentials or SQL details.

Normal purchase-order cancellation changes `Pending` to `Cancelled` and retains the record for history. A mistaken or invalid purchase order changes `Pending` to `Voided` and is also retained for audit history. Receiving changes `Pending` to `Received` only; it does not change raw-material quantity. `Received`, `Cancelled`, and `Voided` are final statuses.

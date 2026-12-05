# Legacy PHP implementation (archived)

**Laravel is the active implementation.** See the [project README](../README.md) to install and run it.

The files in this folder belong to the previous procedural PHP version of the Suka Dessert Inventory Management System. They are preserved for historical reference and as Software Quality Assurance (SQA) evidence. They were moved here from the repository root on 2026-12-05; their Git history and authorship are retained.

## Do not run these files

**Do not execute any file here against the current Laravel database (`suka_dessert_inventory`).** Each old page connects to that database directly:

- They create and change purchase orders without writing `purchase_order_status_history`, which breaks the audit trail.
- Some of them write to the database as soon as the page is opened.
- They skip the Laravel validation and business rules.

Do not copy this folder into a web server directory such as `htdocs`, do not set it as a document root, and do not start a PHP server in it or in the repository root. The only web root is [`public/`](../public/).

## Contents

| File | Description |
| --- | --- |
| `dashboard.php` | Old dashboard |
| `module1_supplier_order.php` | Old Module 1: suppliers and purchase orders |
| `module2_inventory_expiry.php` | Old Module 2: inventory and expiry |
| `module3_ingredient_raw.php` | Old Module 3: raw materials |
| `sukadessertlogo.jpg` | Original logo used by the old pages (the application uses `public/sukadessertlogo.jpg`) |
| `migration-tools/convert-legacy-views.cjs` | One-time script that converted the old pages to Blade views |
| `migration-tools/finish-views.cjs` | One-time follow-up changes to the converted views |

**Do not execute the conversion scripts.** They were run once during the migration and are kept only to show how the views were produced. Their file paths are relative to their old location, and the Blade views have since been maintained by hand.

`tools/verify-preserved-ui.cjs` still *reads* these files (it never executes them) to check that the Laravel views keep the original styling. Do not edit or remove them without updating that check.

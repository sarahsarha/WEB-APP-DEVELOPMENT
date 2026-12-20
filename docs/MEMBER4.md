# Member 4 - Database, Checkout & Transactions (aligned with the real repo)

## Where each file goes (everything is in the project ROOT, like cart.php and dashboard.php)
| File | Folder |
|---|---|
| checkout.php, process_payment.php, receipt.php | root |
| config/db.php | NEW folder `config/` (this is the file `menu.php` / `cart.php` / `api/*` were missing) |
| includes/checkout_config.php, order_functions.php, mailer.php | includes/ |
| assets/css/checkout.css | assets/css/ |
| sql/leafora.sql | sql/ |
| setup/seed_users.php | setup/ |
| logs/ (+ .htaccess) | logs/ |

Do NOT put a different `helpers.php`, `config.php` or `db.php` into `includes/`. `includes/helpers.php` belongs to Member 3.

## Database setup (phpMyAdmin > Import, in this order)
1. `sql/leafora.sql` (creates database `leafora` and all tables; it DROPs old tables, so only run before real data exists)
2. `sql/member3_real_menu.sql` (the 7 drinks and sizes)
3. `C:\xampp\php\php.exe setup\seed_users.php` (test admin + test member with a filled cart)

## One shared connection
`config/db.php` only loads the root `config.php`, which must create `$pdo`. Keep `config.php` out of Git (`.gitignore`); commit a `config.example.php` with the password blanked.

## Naming rule (important for the online Linux hosting)
All table names are lowercase: member, administrator, category, beverage, beverage_size, cart, cart_item, orders, order_item, payment.
Linux hosting is case-sensitive, XAMPP on Windows is not, so mismatches only show up after deployment.
Member 2 must change these in their files (find and replace):
- login.php: `FROM Member` -> `FROM member`, `FROM Administrator` -> `FROM administrator`
- register.php: `FROM Member` -> `FROM member`, `INSERT INTO Member` -> `INSERT INTO member`
- dashboard.php: `UPDATE Member` -> `UPDATE member` (2 places), `FROM Member` -> `FROM member`, `FROM orders o` -> `FROM orders o`, `JOIN order_item` -> `JOIN order_item`, `JOIN beverage b` -> `JOIN beverage b`
Status values are lowercase too (`available`, `paid`, `success`).

## Other things for Member 2
After a successful member login, call `cart_merge_on_login($pdo);` once (it is in includes/cart_functions.php, written by Member 3). Without it, items added before logging in are not carried into the member's saved cart.

## Member 5 report queries
Paid orders only (`order_status='paid'`). Daily `GROUP BY DATE(order_date)`, weekly `YEARWEEK(order_date,1)`, monthly `DATE_FORMAT(order_date,'%Y-%m')`; sales `SUM(total_amount)`, drinks `SUM(order_item.quantity)`.

## Test cases for the report
1 valid checkout; 2 empty cart redirects; 3 unavailable drink blocks payment; 4 note `<script>alert(1)</script>` shows as text;
5 tampered payment method rejected; 6 POST without CSRF token -> 400; 7 another member opening your receipt -> "Receipt not found";
8 not logged in -> redirected to register/login; 9 refresh on receipt does not create a second order.

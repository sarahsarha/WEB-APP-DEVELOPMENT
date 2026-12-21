# Member 5 - Admin Dashboard, Products & Reports


## Files
| File | What it does | SRS |
|---|---|---|
| admin/includes/admin_init.php | DB connection, admin-only access check, CSRF, flash messages | FR-AD-01 |
| admin/includes/admin_header.php, admin_footer.php | Admin layout (sidebar, top bar, Chart.js) | |
| admin/includes/admin_stats.php | Sales queries (daily / weekly / monthly, best sellers, by series, by payment) | FR-AD-06/07 |
| admin/dashboard.php | KPIs (today vs yesterday, this month, members, menu), 30-day chart, best sellers, latest orders | |
| admin/members.php | Registered members, search, paid orders + total spent (read only) | FR-AD-02 |
| admin/beverages.php | Beverage list, filter, Set available / unavailable, delete | FR-AD-03/05 |
| admin/beverage_form.php | Add / edit beverage: name, series, description, base price, image upload, cup sizes + extra price | FR-AD-03 |
| admin/categories.php | Add / edit / delete beverage series | FR-AD-04 |
| admin/transactions.php | Sales grouped Daily / Weekly / Monthly with Chart.js, summary table, all orders (filter by date, status, member) | FR-AD-06/07 |
| admin/order_view.php | One order with items, sugar/ice, payment | |
| admin/reports.php | Report for any period: on screen, Print / Save as PDF, Download CSV | FR-AD-08 |
| admin/assets/admin.css, admin.js | Admin styles (re-uses style.css colours) and chart/confirm/print helpers | |
| setup/member5_demo_orders.php | DEMO ONLY: 5 demo members + ~120 paid orders over 90 days so charts have data | |
| config.example.php | Template for the git-ignored config.php | |

## How admin login works
Member 2's `login.php` already checks the `administrator` table and sets
`$_SESSION['role'] = 'admin'` and `$_SESSION['admin_id']`, then opens `admin/dashboard.php`.
Every admin page calls `require_admin()` which sends anyone else back to `login.php`
(members included). Logout uses the shared `logout.php`.
Test admin (from `setup/seed_users.php`): **admin / Admin@1**

## Business rules used
- Sales, charts and reports count **paid orders only** (`order_status = 'paid'`), as agreed with Member 4.
- Daily = `DATE(order_date)`, weekly = week starting Monday, monthly = `%Y-%m`. Empty days show as 0.
- A beverage that appears in past orders cannot be deleted (order history needs it). Mark it Unavailable instead.
- A cup size used in past orders cannot be removed (rename or reprice instead). Price changes do not change old orders because `order_item.unit_price` is frozen.
- A category that still has beverages cannot be deleted.
- Uploaded images are saved to `assets/img/beverages/` as `admin-<name>-<random>.jpg|png|webp`, so Member 3's `beverage_image_url()` shows them on the menu.

## Security
- Prepared statements for every query with user input.
- All output escaped with `e()` (Member 3 helper). Chart data is JSON-encoded and escaped.
- CSRF token on every POST form (`admin_check_csrf()`), using Member 3's `csrf_token()`.
- Role check on every admin page; admin pages send `Cache-Control: no-store` so Back after logout does not show data.
- Image upload: size limit 2 MB, real image type checked with `getimagesize()` (not the file name), new random file name.
- CSV export guards against Excel formula injection.
- Members page never selects password hashes.

## Test cases (for the report)
1. Open `admin/dashboard.php` while logged out -> redirected to login.
2. Log in as a member and open `admin/members.php` -> redirected to login.
3. Log in as admin -> admin dashboard opens.
4. Add a beverage with an image and 2 sizes -> appears on `menu.php` with the picture.
5. Upload a `.php` file renamed to `.png` -> "Only JPG, PNG or WEBP images are allowed."
6. Price `-3` or empty name -> validation message, nothing saved.
7. Set a drink Unavailable -> menu shows it as unavailable and cart refuses it.
8. Delete a drink that has orders -> refused with a message.
9. Delete a category that has drinks -> refused with a message.
10. Category name `<b>Test</b>` -> shown as text, not bold (XSS).
11. Submit an admin form without the CSRF token -> HTTP 400.
12. Transactions Daily / Weekly / Monthly -> chart and table totals match.
13. Reports -> "Last month" -> Print / Save as PDF and Download CSV.

## Note for the group (not changed by Member 5)
`login.php` uses `FROM Member` and `FROM Administrator`. This works on XAMPP (Windows) but fails on Linux
hosting, where table names are case sensitive: admin and member login would both break there.
Member 2 should change them to `member` / `administrator` before deployment (see docs/MEMBER4.md).

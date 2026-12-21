<?php
// Member 5 - DEMO DATA ONLY, so the admin charts and reports have something to show.
// Run once from the command line, AFTER leafora.sql, member3_real_menu.sql and seed_users.php:
//   C:\xampp\php\php.exe setup\member5_demo_orders.php
// It adds 5 demo members (demo1@example.com ... password Test@12) and about 120 paid orders
// spread over the last 90 days. Do NOT run this on the real/live database.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require __DIR__ . '/../config.php';      // defines $pdo
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$names = ['Aina Sofea', 'Daniel Lim', 'Nurul Huda', 'Jason Wong', 'Siti Aisyah'];
$hash  = password_hash('Test@12', PASSWORD_DEFAULT);
$memberIds = [];
foreach ($names as $i => $name) {
    $email = 'demo' . ($i + 1) . '@example.com';
    $pdo->prepare('INSERT IGNORE INTO member (full_name, email, phone_number, password_hash, created_at)
                   VALUES (?, ?, ?, ?, NOW() - INTERVAL ? DAY)')
        ->execute([$name, $email, '01' . random_int(10000000, 99999999), $hash, random_int(60, 120)]);
    $st = $pdo->prepare('SELECT member_id FROM member WHERE email = ?');
    $st->execute([$email]);
    $memberIds[] = (int)$st->fetchColumn();
}

$sizes = $pdo->query('SELECT s.size_id, s.beverage_id, b.base_price + s.additional_price AS price
                      FROM beverage_size s JOIN beverage b ON b.beverage_id = s.beverage_id')->fetchAll(PDO::FETCH_ASSOC);
if (!$sizes) { exit("Import sql/member3_real_menu.sql first.\n"); }

$sugar   = ['0%', '25%', '50%', '75%', '100%'];
$ice     = ['No ice', 'Less ice', 'Normal ice'];
$methods = ['Online Banking (Demo)', 'Credit / Debit Card (Demo)', 'DuitNow QR (Demo)'];

$insOrder = $pdo->prepare("INSERT INTO orders (member_id, order_number, order_date, total_amount, order_status)
                           VALUES (?, ?, ?, 0, 'paid')");
$insItem  = $pdo->prepare('INSERT INTO order_item (order_id, beverage_id, size_id, quantity, sugar_level, ice_level, unit_price, subtotal)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$setTotal = $pdo->prepare('UPDATE orders SET total_amount = ? WHERE order_id = ?');
$insPay   = $pdo->prepare("INSERT INTO payment (order_id, payment_date, payment_method, payment_amount, payment_status)
                           VALUES (?, ?, ?, ?, 'success')");

$count = 0;
for ($i = 0; $i < 120; $i++) {
    $when = (new DateTime())->modify('-' . random_int(0, 89) . ' days')
                            ->setTime(random_int(10, 21), random_int(0, 59), random_int(0, 59));
    $pdo->beginTransaction();
    $insOrder->execute([$memberIds[array_rand($memberIds)],
                        'DEMO-' . $when->format('Ymd') . '-' . bin2hex(random_bytes(3)),
                        $when->format('Y-m-d H:i:s')]);
    $orderId = (int)$pdo->lastInsertId();
    $total = 0.0;
    for ($j = 0, $lines = random_int(1, 3); $j < $lines; $j++) {
        $s   = $sizes[array_rand($sizes)];
        $qty = random_int(1, 3);
        $sub = round((float)$s['price'] * $qty, 2);
        $total += $sub;
        $insItem->execute([$orderId, $s['beverage_id'], $s['size_id'], $qty,
                           $sugar[array_rand($sugar)], $ice[array_rand($ice)], $s['price'], $sub]);
    }
    $setTotal->execute([$total, $orderId]);
    $insPay->execute([$orderId, $when->format('Y-m-d H:i:s'), $methods[array_rand($methods)], $total]);
    $pdo->commit();
    $count++;
}
echo "Done. Added $count demo paid orders for 5 demo members (demo1..demo5@example.com / Test@12).\n";

<?php
// Run once from the command line (after importing leafora.sql and member3_real_menu.sql):
//   php setup/seed_users.php
// Creates a test admin + test member and puts two available drinks in the member's cart.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require __DIR__ . '/../config.php';      // defines $pdo
$pdo->prepare("INSERT IGNORE INTO administrator (username, password_hash) VALUES (?, ?)")
    ->execute(['admin', password_hash('Admin@1', PASSWORD_DEFAULT)]);
$pdo->prepare("INSERT IGNORE INTO member (full_name, email, phone_number, password_hash) VALUES (?,?,?,?)")
    ->execute(['Sample Member', 'member@example.com', '0123456789', password_hash('Test@12', PASSWORD_DEFAULT)]);
$mid = (int)$pdo->query("SELECT member_id FROM member WHERE email='member@example.com'")->fetchColumn();
$pdo->prepare("INSERT IGNORE INTO cart (member_id) VALUES (?)")->execute([$mid]);
$st = $pdo->prepare("SELECT cart_id FROM cart WHERE member_id=?"); $st->execute([$mid]); $cid = (int)$st->fetchColumn();
$pdo->prepare("DELETE FROM cart_item WHERE cart_id=?")->execute([$cid]);
$add = $pdo->prepare("INSERT INTO cart_item (cart_id,beverage_id,size_id,quantity,sugar_level,ice_level)
  SELECT ?, b.beverage_id, s.size_id, 1, ?, ? FROM beverage b JOIN beverage_size s ON s.beverage_id=b.beverage_id
  WHERE b.availability_status='available' ORDER BY b.beverage_id, s.size_id LIMIT 1 OFFSET ?");
$add->bindValue(1,$cid,PDO::PARAM_INT); $add->bindValue(2,'50%'); $add->bindValue(3,'Less ice'); $add->bindValue(4,0,PDO::PARAM_INT); $add->execute();
$add->bindValue(2,'25%'); $add->bindValue(3,'Normal ice'); $add->bindValue(4,3,PDO::PARAM_INT); $add->execute();
echo "Done. admin / Admin@1 ; member@example.com / Test@12 (cart filled)\n";

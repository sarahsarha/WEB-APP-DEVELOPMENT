<?php
// Shared database entry point used by menu.php, cart.php and the api/ files.
// It simply loads the ONE real connection in config.php (root folder, not committed to Git),
// so the whole team uses the same $pdo and the same database credentials.
require_once __DIR__ . '/../config.php';   // defines $pdo

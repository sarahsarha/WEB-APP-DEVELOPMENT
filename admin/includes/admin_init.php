<?php
/**
 * LEAFORA Admin (Member 5) - loaded at the top of EVERY admin page.
 *  - connects to the shared database ($pdo from config/db.php)
 *  - loads Member 3's helpers (e(), csrf_token())
 *  - blocks anyone who is not a logged-in administrator (FR-AD-01)
 * Only files inside admin/ use this, so it never affects the customer pages.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';        // $pdo (shared connection)
require_once __DIR__ . '/../../includes/helpers.php'; // e(), csrf_token(), session_start()

date_default_timezone_set('Asia/Kuching');

/* ---------- Access control ---------- */

/** Stop here unless the session belongs to an administrator that still exists in the DB. */
function require_admin(PDO $pdo): array
{
    $adminId = (int)($_SESSION['admin_id'] ?? 0);
    $role    = (string)($_SESSION['role'] ?? '');

    if ($adminId < 1 || $role !== 'admin') {
        header('Location: ../login.php');
        exit;
    }
    $st = $pdo->prepare('SELECT admin_id, username FROM administrator WHERE admin_id = ?');
    $st->execute([$adminId]);
    $admin = $st->fetch();
    if (!$admin) {                       // account removed while logged in
        header('Location: ../logout.php');
        exit;
    }
    // Admin pages must never be cached by the browser (back button after logout).
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    return $admin;
}

$ADMIN = require_admin($pdo);

/* ---------- CSRF for normal HTML forms ---------- */

function admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Every POST in the admin area must carry the session token. */
function admin_check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !is_string($sent) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, refresh the page and try again.');
    }
}

/* ---------- Flash messages (shown once after a redirect) ---------- */

function admin_flash(string $type, string $msg): void
{
    $_SESSION['admin_flash'] = [$type, $msg];
}

function admin_take_flash(): ?array
{
    $f = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $f;
}

function admin_redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Formatting ---------- */

function rm(float|string|null $n): string
{
    return 'RM ' . number_format((float)$n, 2);
}

/** Valid Y-m-d date from user input, or the fallback. */
function admin_date(?string $value, string $fallback): string
{
    $d = DateTime::createFromFormat('!Y-m-d', (string)$value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : $fallback;
}

<?php
/**
 * Small shared helpers (Member 3). Every function is guarded with function_exists()
 * so it will not clash if another member defines the same helper.
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('e')) {
    /** Escape output (XSS defence). Use on EVERY value printed into HTML. */
    function e(?string $s): string
    {
        return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }
}

if (!function_exists('csrf_check')) {
    /** JS sends the token in the X-CSRF-Token header. */
    function csrf_check(): bool
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return !empty($_SESSION['csrf']) && is_string($sent) && hash_equals($_SESSION['csrf'], $sent);
    }
}

if (!function_exists('json_out')) {
    function json_out(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('current_member_id')) {
    /**
     * Logged-in MEMBER id, or 0 for guests/admins.
     * Member 2's login sets $_SESSION['user_id'] (also accepts 'member_id').
     * If their login stores a role (e.g. $_SESSION['role']), admins are not treated as members.
     */
    function current_member_id(): int
    {
        $id   = (int)($_SESSION['user_id'] ?? $_SESSION['member_id'] ?? 0);
        $role = strtolower((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? 'member'));
        return ($id > 0 && in_array($role, ['member', 'customer', 'user', ''], true)) ? $id : 0;
    }
}

if (!function_exists('is_member')) {
    function is_member(): bool
    {
        return current_member_id() > 0;
    }
}

if (!function_exists('beverage_image_url')) {
    /**
     * Directory-traversal / file-inclusion defence: the DB value is never used as a path.
     * We keep only the file name, allow-list the pattern, and confirm the file exists
     * inside assets/img/beverages/. Anything else falls back to the placeholder.
     */
    function beverage_image_url(?string $file): string
    {
        $dir  = 'assets/img/beverages/';
        $name = basename((string)$file);
        if ($name !== '' && preg_match('/^[A-Za-z0-9_\-]+\.(jpe?g|png|webp)$/i', $name)
            && is_file(__DIR__ . '/../' . $dir . $name)) {
            return $dir . $name;
        }
        return 'assets/img/placeholder-cup.svg';
    }
}

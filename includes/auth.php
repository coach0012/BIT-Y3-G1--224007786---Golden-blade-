<?php
/**
 * includes/auth.php - session start, login/role checks, CSRF.
 * Every page requires this file first. Pages set $base ('' or '../') BEFORE calling require_*.
 * Save as: barber-shop-booking/includes/auth.php
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/queries.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['user_id']);
}

/** Called after password_verify() succeeded. */
function login_user(array $row): void
{
    session_regenerate_id(true);                       // defeats session fixation
    unset($_SESSION['csrf_token']);
    $_SESSION['user'] = [
        'user_id'  => (int) $row['user_id'],
        'username' => $row['username'],
        'email'    => $row['email'],
        'role'     => $row['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): void
{
    global $base;
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        redirect($base . 'login.php');
    }
}

function require_role(array $roles): void
{
    global $base;
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        flash('error', 'You do not have permission to open that page.');
        redirect($base . 'dashboard.php');
    }
}

/** Mutating endpoints: anything but POST gets 405. */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>405 Method Not Allowed</title></head>'
           . '<body><h1>405 - Method Not Allowed</h1><p>This action only accepts POST requests.</p></body></html>';
        exit;
    }
}

/** The barber profile linked to a barber login (users.username = barbers.full_name). */
function user_barber_id(array $user): ?int
{
    $b = getBarberByName($user['username']);
    return $b ? (int) $b['barber_id'] : null;
}

/* ------------------------------- CSRF -------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

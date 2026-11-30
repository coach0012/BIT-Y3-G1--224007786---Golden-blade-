<?php
/**
 * config/database.php  (Tier 3 connection + global settings)
 * Save as: barber-shop-booking/config/database.php
 */
const DB_HOST  = 'localhost';
const DB_NAME  = 'barber_shop';
const DB_USER  = 'root';
const DB_PASS  = '';          // default XAMPP root has an empty password
const APP_NAME = 'Golden Blade Barbershop';
const CURRENCY = 'RWF';

date_default_timezone_set('Africa/Kigali');

// Never show raw PHP warnings / SQL errors to visitors: log them instead.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log('[BarberShop] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Something went wrong</title>'
       . '<meta name="viewport" content="width=device-width, initial-scale=1"></head><body>'
       . '<h1>Something went wrong</h1><p>We could not complete your request. Please try again in a moment.</p>'
       . '<p><a href="javascript:history.back()">Go back</a></p></body></html>';
});

/** Shared PDO connection (one per request). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

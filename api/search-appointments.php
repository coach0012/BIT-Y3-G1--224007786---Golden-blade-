<?php
/**
 * JSON API: live search of appointments (role-scoped). GET /api/search-appointments.php?q=alice
 * Admin = all, barber = own, client = own. Prepared statements via getAllAppointments().
 * Save as: barber-shop-booking/api/search-appointments.php
 */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';

function json_out(int $code, array $payload)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    json_out(405, ['ok' => false, 'error' => 'Method not allowed.']);
}
if (!is_logged_in()) {
    json_out(401, ['ok' => false, 'error' => 'Please log in.']);
}

$user = current_user();
$q = mb_substr(input_str($_GET, 'q'), 0, 100);
if (mb_strlen($q) < 2) {
    json_out(200, ['ok' => true, 'total' => 0, 'results' => []]);
}

$filters = ['search' => $q];
if ($user['role'] === 'barber') {
    $filters['barber_id'] = user_barber_id($user) ?? -1;
} elseif ($user['role'] === 'client') {
    $filters['client_name'] = $user['username'];
}

try {
    $res = getAllAppointments($filters, 'newest', 1, 6);
} catch (PDOException $ex) {
    error_log('[api-search] ' . $ex->getMessage());
    json_out(500, ['ok' => false, 'error' => 'Search is unavailable right now.']);
}

$out = [];
foreach ($res['rows'] as $r) {
    $out[] = [
        'id'      => (int) $r['appointment_id'],
        'client'  => $r['client_name'],
        'barber'  => $r['barber_name'],
        'service' => $r['service_name'],
        'when'    => fmt_date($r['appointment_time']) . ' ' . fmt_time($r['appointment_time']),
        'status'  => $r['status'],
        'url'     => 'pages/appointment-detail.php?id=' . (int) $r['appointment_id'],
    ];
}
json_out(200, ['ok' => true, 'total' => (int) $res['total'], 'results' => $out]);

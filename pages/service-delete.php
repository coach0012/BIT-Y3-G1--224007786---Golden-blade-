<?php
/** Delete a service: POST only, CSRF, FK-safe. Save as: barber-shop-booking/pages/service-delete.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_post();
require_role(['admin']);

if (!csrf_verify()) {
    flash('error', 'Security check failed. Please try again.');
    redirect('services.php');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'Invalid service.');
    redirect('services.php');
}

$svc = getServiceById($id);
try {
    if (deleteService($id)) {
        flash('success', 'Service "' . ($svc['name'] ?? '') . '" was deleted.');
    } else {
        flash('warning', 'That service was not found. It may already have been deleted.');
    }
} catch (PDOException $ex) {
    error_log('[service-delete] ' . $ex->getMessage());
    if ($ex->getCode() === '23000') {
        flash('error', 'The service "' . ($svc['name'] ?? '') . '" cannot be deleted because appointments still reference it.');
    } else {
        flash('error', 'The service could not be deleted. Please try again.');
    }
}
redirect('services.php');

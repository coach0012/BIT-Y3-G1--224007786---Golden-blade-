<?php
/** Delete a barber: POST only, CSRF, FK-safe. Save as: barber-shop-booking/pages/barber-delete.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_post();
require_role(['admin']);

if (!csrf_verify()) {
    flash('error', 'Security check failed. Please try again.');
    redirect('barbers.php');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'Invalid barber.');
    redirect('barbers.php');
}

$barber = getBarberById($id);
try {
    if (deleteBarber($id)) {
        flash('success', 'Barber "' . ($barber['full_name'] ?? '') . '" was deleted.');
    } else {
        flash('warning', 'That barber was not found. They may already have been deleted.');
    }
} catch (PDOException $ex) {
    error_log('[barber-delete] ' . $ex->getMessage());
    if ($ex->getCode() === '23000') {
        flash('error', 'The barber "' . ($barber['full_name'] ?? '') . '" cannot be deleted because appointments still reference them.');
    } else {
        flash('error', 'The barber could not be deleted. Please try again.');
    }
}
redirect('barbers.php');

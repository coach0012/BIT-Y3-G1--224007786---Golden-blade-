<?php
/** Delete an appointment: POST only, CSRF. Save as: barber-shop-booking/pages/appointment-delete.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_post();
require_role(['admin']);

if (!csrf_verify()) {
    flash('error', 'Security check failed. Please try again.');
    redirect('appointments.php');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'Invalid appointment.');
    redirect('appointments.php');
}

try {
    if (deleteAppointment($id)) {
        flash('success', 'Appointment #' . $id . ' was deleted.');
    } else {
        flash('warning', 'That appointment was not found. It may already have been deleted.');
    }
} catch (PDOException $ex) {
    error_log('[appointment-delete] ' . $ex->getMessage());
    flash('error', 'The appointment could not be deleted. Please try again.');
}
redirect('appointments.php');

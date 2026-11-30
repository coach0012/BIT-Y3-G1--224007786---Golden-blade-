<?php
/** Delete a user: POST only, CSRF. Save as: barber-shop-booking/pages/user-delete.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_post();
require_role(['admin']);

if (!csrf_verify()) {
    flash('error', 'Security check failed. Please try again.');
    redirect('users.php');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'Invalid user.');
    redirect('users.php');
}
$me = current_user();
if ($id === (int) $me['user_id']) {
    flash('error', 'You cannot delete your own account while you are logged in.');
    redirect('users.php');
}

$target = getUserById($id);
if ($target && $target['role'] === 'admin' && countAdmins() <= 1) {
    flash('error', 'The last administrator cannot be deleted.');
    redirect('users.php');
}

try {
    if (deleteUser($id)) {
        flash('success', 'User "' . ($target['username'] ?? '') . '" was deleted. Their past appointments are kept.');
    } else {
        flash('warning', 'That user was not found. They may already have been deleted.');
    }
} catch (PDOException $ex) {
    error_log('[user-delete] ' . $ex->getMessage());
    flash('error', 'The user could not be deleted. Please try again.');
}
redirect('users.php');

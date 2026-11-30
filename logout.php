<?php
/** Secure logout: POST + CSRF only. Save as: barber-shop-booking/logout.php */
$base = '';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');                 // typing the URL does not log anyone out
}
if (!csrf_verify()) {
    flash('error', 'Security check failed. Please try again.');
    redirect('index.php');
}

logout_user();
session_start();                           // fresh session just to carry the flash message
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('login.php');

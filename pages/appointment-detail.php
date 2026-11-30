<?php
/** Appointment detail with joined data. Save as: barber-shop-booking/pages/appointment-detail.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_login();
$panel = true;

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {          // status button on this page -> PRG back here
    handle_status_post($user);
    redirect('appointment-detail.php?id=' . (int) filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT));
}
$id   = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$appt = $id ? getAppointmentById($id) : null;

// unknown id and "not yours" look the same, so IDs cannot be probed
if (!$appt || !can_access_appointment($user, $appt)) {
    not_found_page('Appointment', 'appointments.php', 'Back to appointments');
}

$pageTitle = 'Appointment #' . $appt['appointment_id'];
include __DIR__ . '/../includes/header.php';
?>
<div class="container panel-page narrow">
  <div class="page-head">
    <div><h1>Appointment #<?= (int) $appt['appointment_id'] ?></h1><p class="muted"><?= status_badge($appt['status']) ?></p></div>
    <a class="btn btn-outline" href="appointments.php">Back to list</a>
  </div>
  <section class="panel">
    <dl class="detail-list">
      <div><dt>Client</dt><dd><?= e($appt['client_name']) ?></dd></div>
      <div><dt>Client phone</dt><dd><?= e($appt['client_phone']) ?></dd></div>
      <div><dt>Barber</dt><dd><?= e($appt['barber_name']) ?></dd></div>
      <div><dt>Service</dt><dd><?= e($appt['service_name']) ?> (<?= (int) $appt['duration_minutes'] ?> min)</dd></div>
      <div><dt>Date</dt><dd><?= e(fmt_date($appt['appointment_time'])) ?></dd></div>
      <div><dt>Time</dt><dd><?= e(fmt_time($appt['appointment_time'])) ?> - <?= e(fmt_time($appt['end_time'])) ?></dd></div>
      <div><dt>Price</dt><dd><?= e(money($appt['price'])) ?></dd></div>
    </dl>
    <div class="form-actions">
      <?= render_status_form($user['role'], $appt) ?>
      <?php if ($user['role'] === 'admin'): ?>
        <a class="btn btn-outline-dark" href="appointment-form.php?id=<?= (int) $appt['appointment_id'] ?>">Edit</a>
      <?php endif; ?>
    </div>
  </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

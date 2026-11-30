<?php
/** Create / edit an appointment (admin). Save as: barber-shop-booking/pages/appointment-form.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_role(['admin']);
$panel = true;

$editing  = isset($_GET['id']);
$id       = input_int($_GET, 'id');
$existing = null;
if ($editing) {
    $existing = $id ? getAppointmentById($id) : null;
    if (!$existing) { not_found_page('Appointment', 'appointments.php', 'Back to appointments'); }
}

$errors = [];
$old = $existing ? [
    'client_name' => $existing['client_name'], 'client_phone' => $existing['client_phone'],
    'barber_id' => $existing['barber_id'], 'service_id' => $existing['service_id'],
    'appointment_date' => substr($existing['appointment_time'], 0, 10),
    'appointment_slot' => substr($existing['appointment_time'], 11, 5), 'status' => $existing['status'],
] : ['client_name' => '', 'client_phone' => '', 'barber_id' => '', 'service_id' => '',
     'appointment_date' => date('Y-m-d'), 'appointment_slot' => '', 'status' => 'pending'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please try again.';
        $old = array_merge($old, [
            'client_name' => input_str($_POST, 'client_name'), 'client_phone' => input_str($_POST, 'client_phone'),
            'barber_id' => input_int($_POST, 'barber_id'), 'service_id' => input_int($_POST, 'service_id'),
            'appointment_date' => input_str($_POST, 'appointment_date'), 'appointment_slot' => input_str($_POST, 'appointment_slot'),
            'status' => input_str($_POST, 'status')]);
    } else {
        [$old, $errors] = validate_appointment($_POST, ['allow_past' => true, 'with_status' => true]);
        if (!$errors) {
            try {
                $res = saveAppointmentGuarded($existing ? (int) $existing['appointment_id'] : null, $old);   // transaction + overlap check
                switch ($res['result']) {
                    case 'conflict':
                        $errors['appointment_slot'] = 'This barber already has an overlapping booking at that time.';
                        break;
                    case 'created':
                        flash('success', 'Appointment #' . $res['id'] . ' was created.');
                        redirect('appointments.php');
                    case 'changed':
                        flash('success', 'Appointment #' . $res['id'] . ' was updated.');
                        redirect('appointments.php');
                    case 'unchanged':
                        flash('info', 'No changes were made.');
                        redirect('appointments.php');
                    default:
                        flash('error', 'That appointment no longer exists.');
                        redirect('appointments.php');
                }
            } catch (PDOException $ex) {
                error_log('[appointment-form] ' . $ex->getMessage());
                $errors['_form'] = 'The appointment could not be saved. Please try again.';
            }
        }
    }
}

$barberOpts = [];
foreach (getAllBarbers() as $b) { $barberOpts[$b['barber_id']] = $b['full_name']; }
$serviceOpts = [];
foreach (getAllServices() as $s) { $serviceOpts[$s['service_id']] = $s['name'] . ' (' . $s['duration_minutes'] . ' min)'; }
$slotOpts = [];
foreach (all_slots() as $sl) { $slotOpts[$sl] = $sl; }
$statusOpts = [];
foreach (APPOINTMENT_STATUSES as $st) { $statusOpts[$st] = ucfirst($st); }

$pageTitle = $existing ? 'Edit appointment' : 'New appointment';
include __DIR__ . '/../includes/header.php';
?>
<div class="container panel-page narrow">
  <div class="page-head"><h1><?= e($pageTitle) ?></h1><a class="btn btn-outline" href="appointments.php">Back</a></div>
  <section class="panel">
    <?= render_form_error($errors) ?>
    <form method="post" action="appointment-form.php<?= $existing ? '?id=' . (int) $existing['appointment_id'] : '' ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <?= render_input(['name' => 'client_name', 'label' => 'Client name', 'value' => $old['client_name'], 'required' => true,
          'hint' => 'Registered clients see bookings stored under their exact username.',
          'attrs' => ['data-rule' => 'person-name', 'minlength' => 2, 'maxlength' => 100]], $errors) ?>
      <?= render_input(['name' => 'client_phone', 'label' => 'Client phone', 'type' => 'tel', 'value' => $old['client_phone'], 'required' => true,
          'attrs' => ['data-rule' => 'phone', 'maxlength' => 20]], $errors) ?>
      <div class="form-row">
        <?= render_select(['name' => 'barber_id', 'label' => 'Barber', 'options' => $barberOpts, 'selected' => $old['barber_id'], 'placeholder' => 'Choose a barber', 'required' => true], $errors) ?>
        <?= render_select(['name' => 'service_id', 'label' => 'Service', 'options' => $serviceOpts, 'selected' => $old['service_id'], 'placeholder' => 'Choose a service', 'required' => true], $errors) ?>
      </div>
      <div class="form-row">
        <?= render_input(['name' => 'appointment_date', 'label' => 'Date', 'type' => 'date', 'value' => $old['appointment_date'], 'required' => true], $errors) ?>
        <?= render_select(['name' => 'appointment_slot', 'label' => 'Start time', 'options' => $slotOpts, 'selected' => $old['appointment_slot'], 'placeholder' => 'Choose a time', 'required' => true], $errors) ?>
      </div>
      <?= render_select(['name' => 'status', 'label' => 'Status', 'options' => $statusOpts, 'selected' => $old['status'], 'required' => true], $errors) ?>
      <div class="form-actions">
        <button class="btn btn-gold" type="submit"><?= $existing ? 'Save changes' : 'Create appointment' ?></button>
        <a class="btn btn-ghost-dark" href="appointments.php">Cancel</a>
      </div>
    </form>
  </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

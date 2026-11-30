<?php
/** Public booking page. Save as: barber-shop-booking/book.php */
$base = '';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

$panel   = true;
$user    = current_user();
$barbers = getAllBarbers();
$services = getAllServices();
$isPost  = ($_SERVER['REQUEST_METHOD'] === 'POST');
$src     = $isPost ? $_POST : $_GET;       // the choose-form is GET, the confirm-form is POST
$errors  = [];

$lockedName = ($user && $user['role'] === 'client') ? $user['username'] : null;
$barberOpts = [];
foreach ($barbers as $b)  { $barberOpts[$b['barber_id']] = $b['full_name']; }
$serviceOpts = [];
foreach ($services as $s) { $serviceOpts[$s['service_id']] = $s['name'] . ' - ' . money($s['price']) . ' (' . $s['duration_minutes'] . ' min)'; }

$selBarber  = input_int($src, 'barber_id') ?? 0;
$selService = input_int($src, 'service_id') ?? 0;
$selDate    = input_str($src, 'appointment_date');
if (!isset($barberOpts[$selBarber]))   { $selBarber = 0; }
if (!isset($serviceOpts[$selService])) { $selService = 0; }
$dateOk = ($selDate !== '' && rule_date($selDate, false) === null);
if ($selDate !== '' && !$dateOk && !$isPost) { $errors['appointment_date'] = rule_date($selDate, false); }

$name  = $lockedName ?? input_str($src, 'client_name');
$phone = input_str($src, 'client_phone');

if ($isPost) {
    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please reload the page and try again.';
    } else {
        [$d, $errors] = validate_appointment($_POST, ['allow_past' => false, 'with_status' => false, 'locked_name' => $lockedName]);
        if (!$user && empty($errors['client_name']) && usernameExists($d['client_name'])) {
            $errors['client_name'] = 'This name belongs to a registered account. Please log in to book under it.';
        }
        if (!$errors) {
            try {
                $res = saveAppointmentGuarded(null, $d);     // transaction + overlap re-check
                if ($res['result'] === 'conflict') {
                    $errors['appointment_slot'] = 'Sorry, that time was just taken. Please choose another slot.';
                } else {
                    flash('success', 'Booking received for ' . fmt_date($d['appointment_time']) . ' at ' . fmt_time($d['appointment_time'])
                        . '. Your barber will confirm it shortly.');
                    redirect(($user && $user['role'] === 'client') ? 'pages/appointments.php' : 'index.php');
                }
            } catch (PDOException $ex) {
                error_log('[book] ' . $ex->getMessage());
                $errors['_form'] = 'We could not save your booking. Please try again.';
            }
        }
    }
}

$slots = ($selBarber && $selService && $dateOk) ? getAvailableSlots($selBarber, $selService, $selDate) : null;
$selSlot = input_str($src, 'appointment_slot');
if ($slots === null || !in_array($selSlot, $slots, true)) { $selSlot = ''; }

$pageTitle = 'Book an appointment';
include __DIR__ . '/includes/header.php';
?>
<div class="container booking-page">
  <div class="page-head">
    <div>
      <h1>Book your chair</h1>
      <p class="muted">Choose a barber, a service and a day, then pick one of the free times.</p>
    </div>
  </div>
  <?= render_form_error($errors) ?>
  <div class="booking-grid">
    <section class="panel">
      <h2>1. What and when</h2>
      <form method="get" action="book.php" data-autosubmit novalidate>
        <?= render_select(['name' => 'barber_id', 'label' => 'Barber', 'options' => $barberOpts, 'selected' => $selBarber, 'placeholder' => 'Choose a barber', 'required' => true], $errors) ?>
        <?= render_select(['name' => 'service_id', 'label' => 'Service', 'options' => $serviceOpts, 'selected' => $selService, 'placeholder' => 'Choose a service', 'required' => true], $errors) ?>
        <?= render_input(['name' => 'appointment_date', 'label' => 'Date', 'type' => 'date', 'value' => $selDate, 'required' => true,
            'attrs' => ['min' => date('Y-m-d'), 'max' => date('Y-m-d', strtotime('+' . BOOKING_WINDOW_DAYS . ' days'))]], $errors) ?>
        <button class="btn btn-outline btn-block js-hide-when-auto" type="submit">Show available times</button>
      </form>
    </section>

    <section class="panel">
      <h2>2. Pick a time and confirm</h2>
<?php if ($slots === null): ?>
      <p class="empty">Choose a barber, a service and a date to see the free times.</p>
<?php elseif (!$slots): ?>
      <p class="empty">No free times for that barber, service and day. Try another date or barber.</p>
<?php else: ?>
      <form method="post" action="book.php" data-validate novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="barber_id" value="<?= (int) $selBarber ?>">
        <input type="hidden" name="service_id" value="<?= (int) $selService ?>">
        <input type="hidden" name="appointment_date" value="<?= e($selDate) ?>">
        <fieldset class="slot-set">
          <legend>Available times on <?= e(fmt_date($selDate . ' 00:00:00')) ?></legend>
          <div class="slot-grid">
            <?php foreach ($slots as $slot): ?>
              <label class="slot"><input type="radio" name="appointment_slot" value="<?= e($slot) ?>"<?= $slot === $selSlot ? ' checked' : '' ?> required><span><?= e($slot) ?></span></label>
            <?php endforeach; ?>
          </div>
          <?= field_error($errors, 'appointment_slot') ?>
        </fieldset>
        <?= render_input(['name' => 'client_name', 'label' => 'Full name', 'value' => $name, 'required' => true,
            'attrs' => ['data-rule' => 'person-name', 'minlength' => 2, 'maxlength' => 100, 'autocomplete' => 'name'] + ($lockedName ? ['readonly' => true] : [])], $errors) ?>
        <?= render_input(['name' => 'client_phone', 'label' => 'Phone number', 'type' => 'tel', 'value' => $phone, 'required' => true,
            'hint' => 'Example: +250 788 123 456',
            'attrs' => ['data-rule' => 'phone', 'maxlength' => 20, 'autocomplete' => 'tel']], $errors) ?>
        <button class="btn btn-gold btn-block" type="submit">Confirm booking</button>
      </form>
<?php endif; ?>
    </section>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

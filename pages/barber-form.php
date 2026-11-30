<?php
/** Create / edit a barber (admin). Save as: barber-shop-booking/pages/barber-form.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_role(['admin']);
$panel = true;

$editing  = isset($_GET['id']);
$id       = input_int($_GET, 'id');
$existing = null;
if ($editing) {
    $existing = $id ? getBarberById($id) : null;
    if (!$existing) { not_found_page('Barber', 'barbers.php', 'Back to barbers'); }
}

$errors = [];
$old = $existing ?: ['full_name' => '', 'phone' => '', 'specialization' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please try again.';
        $old = ['full_name' => input_str($_POST, 'full_name'), 'phone' => input_str($_POST, 'phone'), 'specialization' => input_str($_POST, 'specialization')];
    } else {
        [$old, $errors] = validate_barber($_POST, $existing ? (int) $existing['barber_id'] : 0);
        if (!$errors) {
            try {
                if ($existing) {
                    $r = updateBarber((int) $existing['barber_id'], $old);
                    if ($r === 'changed')       { flash('success', 'Barber "' . $old['full_name'] . '" was updated.'); }
                    elseif ($r === 'unchanged') { flash('info', 'No changes were made.'); }
                    else                        { flash('error', 'That barber no longer exists.'); }
                } else {
                    createBarber($old);
                    flash('success', 'Barber "' . $old['full_name'] . '" was added. To give them a login, create a user with role barber and the exact same name.');
                }
                redirect('barbers.php');
            } catch (PDOException $ex) {
                error_log('[barber-form] ' . $ex->getMessage());
                if ($ex->getCode() === '23000') { $errors['full_name'] = 'A barber with this name already exists.'; }
                else { $errors['_form'] = 'The barber could not be saved. Please try again.'; }
            }
        }
    }
}

$pageTitle = $existing ? 'Edit barber' : 'Add barber';
include __DIR__ . '/../includes/header.php';
?>
<div class="container panel-page narrow">
  <div class="page-head"><h1><?= e($pageTitle) ?></h1><a class="btn btn-outline" href="barbers.php">Back</a></div>
  <section class="panel">
    <?= render_form_error($errors) ?>
    <form method="post" action="barber-form.php<?= $existing ? '?id=' . (int) $existing['barber_id'] : '' ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <?= render_input(['name' => 'full_name', 'label' => 'Full name', 'value' => $old['full_name'], 'required' => true,
          'hint' => 'A barber login must use exactly this name as its username.',
          'attrs' => ['data-rule' => 'person-name', 'minlength' => 2, 'maxlength' => 100]], $errors) ?>
      <?= render_input(['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'value' => $old['phone'], 'required' => true,
          'attrs' => ['data-rule' => 'phone', 'maxlength' => 20]], $errors) ?>
      <?= render_input(['name' => 'specialization', 'label' => 'Specialization', 'value' => $old['specialization'], 'required' => true,
          'attrs' => ['data-rule' => 'text', 'minlength' => 2, 'maxlength' => 100]], $errors) ?>
      <div class="form-actions">
        <button class="btn btn-gold" type="submit"><?= $existing ? 'Save changes' : 'Add barber' ?></button>
        <a class="btn btn-ghost-dark" href="barbers.php">Cancel</a>
      </div>
    </form>
  </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

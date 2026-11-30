<?php
/** Create / edit a service (admin). Save as: barber-shop-booking/pages/service-form.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_role(['admin']);
$panel = true;

$editing  = isset($_GET['id']);
$id       = input_int($_GET, 'id');
$existing = null;
if ($editing) {
    $existing = $id ? getServiceById($id) : null;
    if (!$existing) { not_found_page('Service', 'services.php', 'Back to services'); }
}

$errors = [];
$old = $existing ?: ['name' => '', 'price' => '', 'duration_minutes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please try again.';
        $old = ['name' => input_str($_POST, 'name'), 'price' => input_str($_POST, 'price'), 'duration_minutes' => input_str($_POST, 'duration_minutes')];
    } else {
        [$old, $errors] = validate_service($_POST, $existing ? (int) $existing['service_id'] : 0);
        if (!$errors) {
            try {
                if ($existing) {
                    $r = updateService((int) $existing['service_id'], $old);
                    if ($r === 'changed')        { flash('success', 'Service "' . $old['name'] . '" was updated.'); }
                    elseif ($r === 'unchanged')  { flash('info', 'No changes were made.'); }
                    else                         { flash('error', 'That service no longer exists.'); }
                } else {
                    createService($old);
                    flash('success', 'Service "' . $old['name'] . '" was added.');
                }
                redirect('services.php');                    // Post-Redirect-Get
            } catch (PDOException $ex) {
                error_log('[service-form] ' . $ex->getMessage());
                $errors[$ex->getCode() === '23000' ? 'name' : '_form'] = $ex->getCode() === '23000'
                    ? 'A service with this name already exists.' : 'The service could not be saved. Please try again.';
            }
        }
    }
}

$pageTitle = $existing ? 'Edit service' : 'Add service';
include __DIR__ . '/../includes/header.php';
?>
<div class="container panel-page narrow">
  <div class="page-head"><h1><?= e($pageTitle) ?></h1><a class="btn btn-outline" href="services.php">Back</a></div>
  <section class="panel">
    <?= render_form_error($errors) ?>
    <form method="post" action="service-form.php<?= $existing ? '?id=' . (int) $existing['service_id'] : '' ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <?= render_input(['name' => 'name', 'label' => 'Service name', 'value' => $old['name'], 'required' => true,
          'attrs' => ['data-rule' => 'text', 'minlength' => 2, 'maxlength' => 100]], $errors) ?>
      <?= render_input(['name' => 'price', 'label' => 'Price (' . CURRENCY . ')', 'type' => 'text', 'value' => $old['price'], 'required' => true,
          'hint' => 'Numbers only, up to 2 decimals.', 'attrs' => ['data-rule' => 'price', 'inputmode' => 'decimal', 'maxlength' => 11]], $errors) ?>
      <?= render_input(['name' => 'duration_minutes', 'label' => 'Duration (minutes)', 'type' => 'text', 'value' => $old['duration_minutes'], 'required' => true,
          'hint' => '5 to 240, in steps of 5.', 'attrs' => ['data-rule' => 'duration', 'inputmode' => 'numeric', 'maxlength' => 3]], $errors) ?>
      <div class="form-actions">
        <button class="btn btn-gold" type="submit"><?= $existing ? 'Save changes' : 'Add service' ?></button>
        <a class="btn btn-ghost-dark" href="services.php">Cancel</a>
      </div>
    </form>
  </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

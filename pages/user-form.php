<?php
/**
 * Create / edit a user. Admin: any user (?id=). Barber/client: own profile only.
 * Save as: barber-shop-booking/pages/user-form.php
 */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_login();
$panel = true;

$me      = current_user();
$isAdmin = ($me['role'] === 'admin');

if ($isAdmin) {
    $editing  = isset($_GET['id']);
    $id       = input_int($_GET, 'id');
    $existing = null;
    if ($editing) {
        $existing = $id ? getUserById($id) : null;
        if (!$existing) { not_found_page('User', 'users.php', 'Back to users'); }
    }
} else {
    $existing = getUserById((int) $me['user_id']);            // profile mode: always my own record
    if (!$existing) { not_found_page('Profile', '../dashboard.php', 'Back to dashboard'); }
}
$isOwn = $existing && (int) $existing['user_id'] === (int) $me['user_id'];

$ctx = [
    'existing'         => $existing,
    'role_locked'      => !$isAdmin || $isOwn,                              // nobody changes their own role
    'username_locked'  => !$isAdmin && $me['role'] === 'barber',            // barber name is the link to the barber profile
    'allow_guest_link' => $isAdmin,
    'require_current'  => $isOwn,                                           // new password needs the current one
];

$errors = [];
$old = $existing ? ['username' => $existing['username'], 'email' => $existing['email'], 'role' => $existing['role']]
                 : ['username' => '', 'email' => '', 'role' => 'client'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please try again.';
        $old = ['username' => input_str($_POST, 'username'), 'email' => mb_strtolower(input_str($_POST, 'email')), 'role' => $old['role']];
    } else {
        [$d, $errors] = validate_user($_POST, $ctx);
        $old = ['username' => $d['username'], 'email' => $d['email'], 'role' => $d['role']];
        if (!$errors) {
            try {
                if ($existing) {
                    $r = updateUser((int) $existing['user_id'], $d);
                    if ($isOwn) {                                            // keep the session in step with the record
                        $_SESSION['user']['username'] = $d['username'];
                        $_SESSION['user']['email']    = $d['email'];
                    }
                    if ($r === 'changed')       { flash('success', 'Profile of "' . $d['username'] . '" was updated.'); }
                    elseif ($r === 'unchanged') { flash('info', 'No changes were made.'); }
                    else                        { flash('error', 'That user no longer exists.'); }
                } else {
                    createUser($d);
                    flash('success', 'User "' . $d['username'] . '" was created.');
                }
                redirect($isAdmin ? 'users.php' : 'user-form.php');          // Post-Redirect-Get
            } catch (PDOException $ex) {
                error_log('[user-form] ' . $ex->getMessage());
                if ($ex->getCode() === '23000') { $errors['email'] = 'This email or username is already registered.'; }
                else { $errors['_form'] = 'The user could not be saved. Please try again.'; }
            }
        }
    }
}

$roleOpts = [];
foreach (USER_ROLES as $r) { $roleOpts[$r] = ucfirst($r); }

$pageTitle = !$isAdmin ? 'My profile' : ($existing ? 'Edit user' : 'Add user');
include __DIR__ . '/../includes/header.php';
?>
<div class="container panel-page narrow">
  <div class="page-head">
    <h1><?= e($pageTitle) ?></h1>
    <a class="btn btn-outline" href="<?= $isAdmin ? 'users.php' : '../dashboard.php' ?>">Back</a>
  </div>
  <section class="panel">
    <?= render_form_error($errors) ?>
    <form method="post" action="user-form.php<?= ($isAdmin && $existing) ? '?id=' . (int) $existing['user_id'] : '' ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <?= render_input(['name' => 'username', 'label' => 'Username', 'value' => $old['username'], 'required' => true,
          'hint' => $ctx['username_locked'] ? 'Barber usernames are managed by an admin.' : 'Clients: this name appears on your bookings. Barbers: must equal the barber\'s full name.',
          'attrs' => ['data-rule' => 'username', 'minlength' => 3, 'maxlength' => 50] + ($ctx['username_locked'] ? ['readonly' => true] : [])], $errors) ?>
      <?= render_input(['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $old['email'], 'required' => true,
          'attrs' => ['data-rule' => 'email', 'maxlength' => 100]], $errors) ?>
<?php if ($ctx['role_locked'] && $existing): ?>
      <?= render_input(['name' => 'role_display', 'label' => 'Role', 'value' => ucfirst($old['role']), 'attrs' => ['readonly' => true]], []) ?>
<?php else: ?>
      <?= render_select(['name' => 'role', 'label' => 'Role', 'options' => $roleOpts, 'selected' => $old['role'], 'required' => true], $errors) ?>
<?php endif; ?>
<?php if ($ctx['require_current']): ?>
      <?= render_input(['name' => 'current_password', 'label' => 'Current password (only to set a new one)', 'type' => 'password',
          'attrs' => ['autocomplete' => 'current-password']], $errors) ?>
<?php endif; ?>
      <?= render_input(['name' => 'password', 'label' => $existing ? 'New password' : 'Password', 'type' => 'password', 'required' => !$existing,
          'hint' => $existing ? 'Leave blank to keep the current password.' : 'At least 8 characters with a letter and a number.',
          'attrs' => ['data-rule' => 'password', 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password']], $errors) ?>
      <?= render_input(['name' => 'password_confirm', 'label' => 'Confirm password', 'type' => 'password', 'required' => !$existing,
          'attrs' => ['data-match' => '#f_password', 'autocomplete' => 'new-password']], $errors) ?>
      <div class="form-actions">
        <button class="btn btn-gold" type="submit"><?= $existing ? 'Save changes' : 'Create user' ?></button>
        <a class="btn btn-ghost-dark" href="<?= $isAdmin ? 'users.php' : '../dashboard.php' ?>">Cancel</a>
      </div>
    </form>
  </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

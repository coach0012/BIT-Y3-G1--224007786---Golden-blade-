<?php
/** Client self-registration. Save as: barber-shop-booking/register.php */
$base = '';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$old = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['username'] = input_str($_POST, 'username');
    $old['email']    = mb_strtolower(input_str($_POST, 'email'));

    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please try again.';
    } else {
        [$d, $errors] = validate_user($_POST, ['existing' => null, 'forced_role' => 'client', 'allow_guest_link' => false]);
        if (!$errors) {
            try {
                createUser($d);
                flash('success', 'Account created. You can log in now.');
                redirect('login.php');
            } catch (PDOException $ex) {
                error_log('[register] ' . $ex->getMessage());
                if ($ex->getCode() === '23000') {
                    $errors['email'] = 'This email or username is already registered.';
                } else {
                    $errors['_form'] = 'We could not create your account. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'Create account';
include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap">
  <div class="auth-card">
    <h1>Create your account</h1>
    <p class="muted">Track your bookings and cancel pending ones any time. Use your real name: it appears on your bookings.</p>
    <?= render_form_error($errors) ?>
    <form method="post" action="register.php" data-validate novalidate>
      <?= csrf_field() ?>
      <?= render_input(['name' => 'username', 'label' => 'Full name (username)', 'value' => $old['username'], 'required' => true,
          'attrs' => ['data-rule' => 'username', 'minlength' => 3, 'maxlength' => 50, 'autocomplete' => 'name']], $errors) ?>
      <?= render_input(['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $old['email'], 'required' => true,
          'attrs' => ['data-rule' => 'email', 'maxlength' => 100, 'autocomplete' => 'email']], $errors) ?>
      <?= render_input(['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true,
          'hint' => 'At least 8 characters with a letter and a number.',
          'attrs' => ['data-rule' => 'password', 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password']], $errors) ?>
      <?= render_input(['name' => 'password_confirm', 'label' => 'Confirm password', 'type' => 'password', 'required' => true,
          'attrs' => ['data-match' => '#f_password', 'autocomplete' => 'new-password']], $errors) ?>
      <button class="btn btn-gold btn-block" type="submit">Create account</button>
    </form>
    <p class="auth-alt">Already registered? <a href="login.php">Log in</a></p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

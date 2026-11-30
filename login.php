<?php
/** Login. Save as: barber-shop-booking/login.php */
$base = '';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$login  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = input_str($_POST, 'login');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please try again.';
    } else {
        if ($login === '')    { $errors['login'] = 'Enter your username or email.'; }
        if ($password === '') { $errors['password'] = 'Enter your password.'; }

        if (!$errors) {
            $user = getUserAuthByLogin($login);
            // verify against a dummy hash when the user is unknown (same timing, same message)
            $hash = $user['password_hash'] ?? ('$2y$10$' . str_repeat('a', 53));
            if ($user && password_verify($password, $hash)) {
                login_user($user);
                flash('success', 'Welcome back, ' . $user['username'] . '.');
                redirect('dashboard.php');
            }
            $errors['_form'] = 'Invalid username/email or password.';
        }
    }
}

$pageTitle = 'Log in';
include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap">
  <div class="auth-card">
    <h1>Welcome back</h1>
    <p class="muted">Log in to manage your appointments.</p>
    <?= render_form_error($errors) ?>
    <form method="post" action="login.php" data-validate novalidate>
      <?= csrf_field() ?>
      <?= render_input(['name' => 'login', 'label' => 'Username or email', 'value' => $login, 'required' => true,
          'attrs' => ['autocomplete' => 'username', 'maxlength' => 100, 'autofocus' => true]], $errors) ?>
      <?= render_input(['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true,
          'attrs' => ['autocomplete' => 'current-password']], $errors) ?>
      <button class="btn btn-gold btn-block" type="submit">Log in</button>
    </form>
    <p class="auth-alt">New here? <a href="register.php">Create a client account</a></p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

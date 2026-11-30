<?php
/**
 * includes/header.php - shared layout (top). Expects: $base, $pageTitle; optional $panel (bool).
 * Save as: barber-shop-booking/includes/header.php
 */
$u      = current_user();
$script = basename($_SERVER['SCRIPT_NAME']);

function nav_link(string $href, string $label, array $activeOn, string $script, string $extra = ''): string
{
    $cls = trim('nav-link ' . $extra . (in_array($script, $activeOn, true) ? ' is-active' : ''));
    return '<a class="' . $cls . '" href="' . e($href) . '"' . (in_array($script, $activeOn, true) ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($pageTitle ?? 'Welcome') . ' | ' . APP_NAME) ?></title>
  <meta name="description" content="Book a haircut online at <?= e(APP_NAME) ?>. Choose your barber, service and time.">
  <link rel="stylesheet" href="<?= $base ?>css/style.css">
<?php if (!empty($panel)): ?>
  <link rel="stylesheet" href="<?= $base ?>css/dashboard.css">
<?php endif; ?>
</head>
<body class="<?= !empty($panel) ? 'is-panel' : 'is-public' ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="container nav-bar">
    <a class="brand" href="<?= $base ?>index.php" aria-label="<?= e(APP_NAME) ?> home">
      <span class="brand-mark" aria-hidden="true">✂</span>
      <span class="brand-text">Golden <em>Blade</em></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Toggle menu">
      <span class="nav-toggle-bar"></span><span class="nav-toggle-bar"></span><span class="nav-toggle-bar"></span>
    </button>
    <nav id="site-nav" class="site-nav" aria-label="Main navigation">
      <?= nav_link($base . 'index.php', 'Home', ['index.php'], $script) ?>
      <?= nav_link($base . 'pages/services.php', 'Services', ['services.php', 'service-form.php'], $script) ?>
      <?= nav_link($base . 'pages/barbers.php', 'Barbers', ['barbers.php', 'barber-form.php'], $script) ?>
<?php if ($u): ?>
      <?= nav_link($base . 'dashboard.php', 'Dashboard', ['dashboard.php'], $script) ?>
      <?= nav_link($base . 'pages/appointments.php', 'Appointments', ['appointments.php', 'appointment-detail.php', 'appointment-form.php'], $script) ?>
<?php if ($u['role'] === 'admin'): ?>
      <?= nav_link($base . 'pages/users.php', 'Users', ['users.php', 'user-form.php'], $script) ?>
<?php else: ?>
      <?= nav_link($base . 'pages/user-form.php', 'My profile', ['user-form.php'], $script) ?>
<?php endif; ?>
<?php endif; ?>
      <?= nav_link($base . 'book.php', 'Book now', ['book.php'], $script, 'nav-cta') ?>
<?php if ($u): ?>
      <form class="logout-form" method="post" action="<?= $base ?>logout.php">
        <?= csrf_field() ?>
        <span class="user-chip" title="Signed in as <?= e($u['role']) ?>"><?= e($u['username']) ?> <small><?= e($u['role']) ?></small></span>
        <button type="submit" class="nav-link nav-button">Log out</button>
      </form>
<?php else: ?>
      <?= nav_link($base . 'login.php', 'Log in', ['login.php'], $script) ?>
      <?= nav_link($base . 'register.php', 'Register', ['register.php'], $script) ?>
<?php endif; ?>
    </nav>
  </div>
</header>
<main id="main" class="main">
  <div class="container flash-area" aria-live="polite"><?= flash_render() ?></div>

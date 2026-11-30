<?php
/** Home page. Save as: barber-shop-booking/index.php */
$base = '';
require_once __DIR__ . '/includes/auth.php';

$services = getAllServices();
$barbers  = getAllBarbers();
$pageTitle = 'Premium haircuts, booked in a minute';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <p class="hero-kicker">Barbershop &amp; online booking</p>
      <h1>A proper cut,<br>on your schedule.</h1>
      <p class="hero-lead">Pick your barber, pick your service, and see only the times that are really free. No phone calls, no waiting in line.</p>
      <div class="hero-actions">
        <a class="btn btn-gold btn-lg" href="book.php">Book an appointment</a>
        <a class="btn btn-ghost btn-lg" href="pages/services.php">See services</a>
      </div>
      <p class="hero-hours">Open every day, <?= e(SHOP_OPEN) ?> to <?= e(SHOP_CLOSE) ?></p>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="pole"></div>
      <div class="hero-badge"><span>✂</span></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Services</h2>
      <p class="muted">Clear prices and honest durations.</p>
    </div>
    <?php if (!$services): ?>
      <p class="empty">No services are listed yet. Please check back soon.</p>
    <?php else: ?>
    <div class="card-grid">
      <?php foreach ($services as $s): ?>
        <article class="card card-service">
          <div class="card-art card-art-gold" aria-hidden="true"><?= service_icon($s['name']) ?></div>
          <div class="card-body">
            <h3><?= e($s['name']) ?></h3>
            <p class="price"><?= e(money($s['price'])) ?></p>
            <p class="muted"><?= (int) $s['duration_minutes'] ?> minutes</p>
            <a class="btn btn-outline btn-sm" href="book.php?service_id=<?= (int) $s['service_id'] ?>">Book this</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-dark">
  <div class="container">
    <div class="section-head">
      <h2>Meet the barbers</h2>
      <p class="muted">Choose who sits behind your chair.</p>
    </div>
    <?php if (!$barbers): ?>
      <p class="empty">Our barber profiles are coming soon.</p>
    <?php else: ?>
    <div class="card-grid">
      <?php foreach ($barbers as $b): ?>
        <article class="card card-barber">
          <div class="avatar" aria-hidden="true"><?= e(initials($b['full_name'])) ?></div>
          <div class="card-body">
            <h3><?= e($b['full_name']) ?></h3>
            <p class="muted"><?= e($b['specialization']) ?></p>
            <a class="btn btn-outline btn-sm" href="book.php?barber_id=<?= (int) $b['barber_id'] ?>">Book with <?= e(strtok($b['full_name'], ' ')) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><h2>How booking works</h2></div>
    <ol class="steps">
      <li><strong>Choose</strong><span>Select a barber, a service and a date.</span></li>
      <li><strong>Pick a slot</strong><span>We show only the half-hours that are free for that barber and service length.</span></li>
      <li><strong>Show up</strong><span>Your barber confirms and your chair is ready.</span></li>
    </ol>
    <div class="cta-band">
      <h2>Ready for a fresh cut?</h2>
      <a class="btn btn-gold btn-lg" href="book.php">Book now</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>

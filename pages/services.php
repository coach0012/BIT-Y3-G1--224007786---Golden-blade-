<?php
/** Service catalogue (public) with admin controls. Save as: barber-shop-booking/pages/services.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';

$user    = current_user();
$isAdmin = $user && $user['role'] === 'admin';
$services = getAllServices();                       // LEFT JOIN: zero-booking services still appear

$pageTitle = 'Services';
include __DIR__ . '/../includes/header.php';
?>
<div class="container section-pad">
  <div class="page-head">
    <div><h1>Services</h1><p class="muted">Every price includes a hot-towel finish.</p></div>
    <?php if ($isAdmin): ?><a class="btn btn-gold" href="service-form.php">Add service</a><?php endif; ?>
  </div>
<?php if (!$services): ?>
  <p class="empty">No services have been added yet.</p>
<?php else: ?>
  <div class="card-grid">
<?php foreach ($services as $s): ?>
    <article class="card card-service">
      <div class="card-art card-art-gold" aria-hidden="true"><?= service_icon($s['name']) ?></div>
      <div class="card-body">
        <h3><?= e($s['name']) ?></h3>
        <p class="price"><?= e(money($s['price'])) ?></p>
        <p class="muted"><?= (int) $s['duration_minutes'] ?> minutes</p>
<?php if ($isAdmin): ?>
        <p class="count-chip">Bookings: <strong><?= (int) $s['appointment_count'] ?></strong></p>
        <div class="card-actions">
          <a class="btn btn-outline btn-sm" href="service-form.php?id=<?= (int) $s['service_id'] ?>">Edit</a>
          <form method="post" action="service-delete.php" data-confirm data-confirm-title="Delete service"
                data-confirm-message="Delete the service &quot;<?= e($s['name']) ?>&quot;? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['service_id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
          </form>
        </div>
<?php else: ?>
        <a class="btn btn-outline btn-sm" href="../book.php?service_id=<?= (int) $s['service_id'] ?>">Book this</a>
<?php endif; ?>
      </div>
    </article>
<?php endforeach; ?>
  </div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

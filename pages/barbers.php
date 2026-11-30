<?php
/** Barber team (public) with admin controls. Save as: barber-shop-booking/pages/barbers.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';

$user    = current_user();
$isAdmin = $user && $user['role'] === 'admin';
$barbers = getAllBarbers();                         // LEFT JOIN + COUNT: a barber with 0 bookings shows 0

$pageTitle = 'Barbers';
include __DIR__ . '/../includes/header.php';
?>
<div class="container section-pad">
  <div class="page-head">
    <div><h1>Our barbers</h1><p class="muted">Each chair has its own specialty.</p></div>
    <?php if ($isAdmin): ?><a class="btn btn-gold" href="barber-form.php">Add barber</a><?php endif; ?>
  </div>
<?php if (!$barbers): ?>
  <p class="empty">No barbers have been added yet.</p>
<?php else: ?>
  <div class="card-grid">
<?php foreach ($barbers as $b): ?>
    <article class="card card-barber">
      <div class="avatar" aria-hidden="true"><?= e(initials($b['full_name'])) ?></div>
      <div class="card-body">
        <h3><?= e($b['full_name']) ?></h3>
        <p class="muted"><?= e($b['specialization']) ?></p>
<?php if ($isAdmin): ?>
        <p class="muted"><?= e($b['phone']) ?></p>
        <p class="count-chip">Bookings: <strong><?= (int) $b['appointment_count'] ?></strong></p>
        <div class="card-actions">
          <a class="btn btn-outline btn-sm" href="barber-form.php?id=<?= (int) $b['barber_id'] ?>">Edit</a>
          <form method="post" action="barber-delete.php" data-confirm data-confirm-title="Delete barber"
                data-confirm-message="Delete the barber &quot;<?= e($b['full_name']) ?>&quot;? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['barber_id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
          </form>
        </div>
<?php else: ?>
        <a class="btn btn-outline btn-sm" href="../book.php?barber_id=<?= (int) $b['barber_id'] ?>">Book with <?= e(strtok($b['full_name'], ' ')) ?></a>
<?php endif; ?>
      </div>
    </article>
<?php endforeach; ?>
  </div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

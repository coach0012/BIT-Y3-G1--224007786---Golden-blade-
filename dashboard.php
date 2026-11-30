<?php
/** Role-aware dashboard. Save as: barber-shop-booking/dashboard.php */
$base = '';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';
require_login();

$user  = current_user();
$role  = $user['role'];
$panel = true;

function render_schedule(array $rows, bool $showBarber, bool $showPhone): void
{
    if (!$rows) {
        echo '<p class="empty">Nothing scheduled for today.</p>';
        return;
    }
    echo '<div class="table-wrap"><table class="table"><thead><tr><th>Time</th><th>Client</th>';
    if ($showPhone)  { echo '<th>Phone</th>'; }
    echo '<th>Service</th>';
    if ($showBarber) { echo '<th>Barber</th>'; }
    echo '<th>Status</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td data-label="Time">' . e(fmt_time($r['appointment_time'])) . ' - ' . e(fmt_time($r['end_time'])) . '</td>';
        echo '<td data-label="Client">' . e($r['client_name']) . '</td>';
        if ($showPhone)  { echo '<td data-label="Phone">' . e($r['client_phone']) . '</td>'; }
        echo '<td data-label="Service">' . e($r['service_name']) . '</td>';
        if ($showBarber) { echo '<td data-label="Barber">' . e($r['barber_name']) . '</td>'; }
        echo '<td data-label="Status">' . status_badge($r['status']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

function stat_card(string $icon, string $label, $value, string $mod = ''): string
{
    return '<div class="stat ' . e($mod) . '"><span class="stat-icon" aria-hidden="true">' . $icon . '</span><div>'
         . '<p class="stat-label">' . e($label) . '</p><p class="stat-value">' . e($value) . '</p></div></div>';
}

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="container panel-page">
  <div class="page-head">
    <div>
      <h1>Hello, <?= e($user['username']) ?></h1>
      <p class="muted"><?= e(date('l, d F Y')) ?> &middot; signed in as <?= e($role) ?></p>
    </div>
    <a class="btn btn-gold" href="book.php">Book an appointment</a>
  </div>

<?php if ($role === 'admin'): ?>
<?php
    $totals  = getDashboardTotals();
    $byStat  = getAppointmentsByStatus();
    $revenue = getRevenueCompleted();
    $perBarber = getAllBarbers();
    $popular = getMostPopularService();
    $today   = getTodaySchedule();
    $maxBook = 1;
    foreach ($perBarber as $pb) { $maxBook = max($maxBook, (int) $pb['appointment_count']); }
    $totalAppts = max(1, (int) $totals['total_appointments']);
?>
  <div class="stat-grid">
    <?= stat_card('👥', 'Users', $totals['total_users']) ?>
    <?= stat_card('💈', 'Barbers', $totals['total_barbers']) ?>
    <?= stat_card('✂️', 'Services', $totals['total_services']) ?>
    <?= stat_card('📅', 'Appointments', $totals['total_appointments']) ?>
    <?= stat_card('💰', 'Revenue (completed)', money($revenue), 'stat-gold') ?>
    <?= stat_card('⭐', 'Most popular service', $popular ? $popular['name'] . ' (' . $popular['bookings'] . ')' : 'No bookings yet') ?>
  </div>

  <div class="panel-grid">
    <section class="panel">
      <h2>Appointments by status</h2>
      <ul class="bar-list">
        <?php foreach ($byStat as $status => $n): ?>
          <li><span class="bar-label"><?= status_badge($status) ?></span>
              <progress class="bar bar-<?= e($status) ?>" max="<?= $totalAppts ?>" value="<?= (int) $n ?>"></progress>
              <span class="bar-num"><?= (int) $n ?></span></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="panel">
      <h2>Bookings per barber</h2>
      <?php if (!$perBarber): ?><p class="empty">No barbers yet.</p><?php else: ?>
      <ul class="bar-list">
        <?php foreach ($perBarber as $pb): ?>
          <li><span class="bar-label"><?= e($pb['full_name']) ?></span>
              <progress class="bar" max="<?= $maxBook ?>" value="<?= (int) $pb['appointment_count'] ?>"></progress>
              <span class="bar-num"><?= (int) $pb['appointment_count'] ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

  <section class="panel">
    <h2>Today's schedule</h2>
    <?php render_schedule($today, true, true); ?>
  </section>

<?php elseif ($role === 'barber'): ?>
<?php
    $bid = user_barber_id($user);
    if ($bid === null):
?>
  <div class="flash flash-warning"><span>Your login is not linked to a barber profile yet. Ask an admin to create a barber whose full name is exactly "<?= e($user['username']) ?>".</span></div>
<?php else:
    $byStat  = getAppointmentsByStatus($bid);
    $revenue = getRevenueCompleted($bid);
    $today   = getTodaySchedule($bid);
?>
  <div class="stat-grid">
    <?= stat_card('⏳', 'Pending', $byStat['pending']) ?>
    <?= stat_card('✅', 'Confirmed', $byStat['confirmed']) ?>
    <?= stat_card('🏁', 'Completed', $byStat['completed']) ?>
    <?= stat_card('💰', 'Earned (completed)', money($revenue), 'stat-gold') ?>
  </div>
  <section class="panel">
    <div class="panel-head"><h2>Today's schedule</h2><a class="btn btn-outline btn-sm" href="pages/appointments.php">All my appointments</a></div>
    <?php render_schedule($today, false, true); ?>
  </section>
<?php endif; ?>

<?php else: ?>
<?php
    $byStat = getAppointmentsByStatus(null, $user['username']);
    $next   = getAllAppointments(['client_name' => $user['username'], 'when' => 'upcoming'], 'oldest', 1, 3)['rows'];
?>
  <div class="stat-grid">
    <?= stat_card('⏳', 'Pending', $byStat['pending']) ?>
    <?= stat_card('✅', 'Confirmed', $byStat['confirmed']) ?>
    <?= stat_card('🏁', 'Completed', $byStat['completed']) ?>
    <?= stat_card('🚫', 'Cancelled', $byStat['cancelled']) ?>
  </div>
  <section class="panel">
    <div class="panel-head"><h2>Your next appointments</h2><a class="btn btn-outline btn-sm" href="pages/appointments.php">View all</a></div>
    <?php if (!$next): ?>
      <p class="empty">You have no upcoming appointments. <a href="book.php">Book one now</a>.</p>
    <?php else: ?>
      <ul class="next-list">
        <?php foreach ($next as $n): ?>
          <li>
            <div class="next-date"><strong><?= e(date('d', strtotime($n['appointment_time']))) ?></strong><span><?= e(date('M', strtotime($n['appointment_time']))) ?></span></div>
            <div class="next-info"><p><strong><?= e($n['service_name']) ?></strong> with <?= e($n['barber_name']) ?></p>
              <p class="muted"><?= e(fmt_time($n['appointment_time'])) ?> - <?= e(fmt_time($n['end_time'])) ?> &middot; <?= e(money($n['price'])) ?></p></div>
            <?= status_badge($n['status']) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
/** Appointment list: admin = all, barber = own, client = own. Save as: barber-shop-booking/pages/appointments.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_login();
$panel = true;

$user = current_user();
$role = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {          // status change, then Post-Redirect-Get
    handle_status_post($user);
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect('appointments.php' . ($qs !== '' ? '?' . $qs : ''));
}

/* ---- read + whitelist the filters ---- */
$status = input_str($_GET, 'status');
if (!in_array($status, APPOINTMENT_STATUSES, true)) { $status = ''; }
$barberFilter  = ($role === 'admin') ? (input_int($_GET, 'barber_id') ?? 0) : 0;
$serviceFilter = input_int($_GET, 'service_id') ?? 0;
$date = input_str($_GET, 'date');
if ($date !== '' && rule_date($date, true) !== null) { $date = ''; }
$when = input_str($_GET, 'when');
if (!in_array($when, ['upcoming', 'history'], true)) { $when = ''; }
$search = mb_substr(input_str($_GET, 'q'), 0, 100);
$sort = input_str($_GET, 'sort');
if (!array_key_exists($sort, APPOINTMENT_SORTS)) { $sort = 'newest'; }
$page = input_int($_GET, 'page') ?? 1;

$filters = ['status' => $status, 'barber_id' => $barberFilter ?: null, 'service_id' => $serviceFilter ?: null,
            'date' => $date, 'when' => $when, 'search' => $search];
$linked = true;
if ($role === 'barber') {
    $myBarberId = user_barber_id($user);
    $linked = ($myBarberId !== null);
    $filters['barber_id'] = $myBarberId ?? -1;        // forced scope: only my own bookings
} elseif ($role === 'client') {
    $filters['client_name'] = $user['username'];      // forced scope: only my own bookings
}

$result   = getAllAppointments($filters, $sort, $page, 8);
$rows     = $result['rows'];
$barbers  = $role === 'admin' ? getAllBarbers() : [];
$services = getAllServices();
$showBarber = ($role !== 'barber');
$showClient = ($role !== 'client');

$qsBase = array_filter(['q' => $search, 'status' => $status, 'barber_id' => $barberFilter ?: '', 'service_id' => $serviceFilter ?: '',
                        'date' => $date, 'when' => $when, 'sort' => $sort !== 'newest' ? $sort : ''], 'strlen');
function page_url(array $qs, int $p): string
{
    return 'appointments.php?' . http_build_query($qs + ['page' => $p]);
}

$pageTitle = $role === 'admin' ? 'All appointments' : 'My appointments';
include __DIR__ . '/../includes/header.php';
?>
<div class="container panel-page">
  <div class="page-head">
    <div><h1><?= e($pageTitle) ?></h1><p class="muted"><?= (int) $result['total'] ?> found</p></div>
    <?php if ($role === 'admin'): ?><a class="btn btn-gold" href="appointment-form.php">New appointment</a>
    <?php elseif ($role === 'client'): ?><a class="btn btn-gold" href="../book.php">Book another</a><?php endif; ?>
  </div>

<?php if (!$linked): ?>
  <div class="flash flash-warning"><span>Your login is not linked to a barber profile. An admin must create a barber named exactly "<?= e($user['username']) ?>".</span></div>
<?php endif; ?>

  <form class="filters" method="get" action="appointments.php">
    <div class="form-group live-wrap"><label for="q">Search</label>
      <input class="control" id="q" name="q" type="search" maxlength="100" value="<?= e($search) ?>" placeholder="Name, phone, barber, service"
             autocomplete="off" data-live-search data-endpoint="../api/search-appointments.php" data-base="../"></div>
    <div class="form-group"><label for="status">Status</label>
      <select class="control" id="status" name="status"><option value="">All</option>
        <?php foreach (APPOINTMENT_STATUSES as $s): ?><option value="<?= e($s) ?>"<?= $s === $status ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?>
      </select></div>
<?php if ($role === 'admin'): ?>
    <div class="form-group"><label for="barber_id">Barber</label>
      <select class="control" id="barber_id" name="barber_id"><option value="">All</option>
        <?php foreach ($barbers as $b): ?><option value="<?= (int) $b['barber_id'] ?>"<?= (int) $b['barber_id'] === $barberFilter ? ' selected' : '' ?>><?= e($b['full_name']) ?></option><?php endforeach; ?>
      </select></div>
<?php endif; ?>
    <div class="form-group"><label for="service_id">Service</label>
      <select class="control" id="service_id" name="service_id"><option value="">All</option>
        <?php foreach ($services as $s): ?><option value="<?= (int) $s['service_id'] ?>"<?= (int) $s['service_id'] === $serviceFilter ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="form-group"><label for="date">Date</label>
      <input class="control" id="date" name="date" type="date" value="<?= e($date) ?>"></div>
    <div class="form-group"><label for="when">When</label>
      <select class="control" id="when" name="when"><option value="">All</option>
        <option value="upcoming"<?= $when === 'upcoming' ? ' selected' : '' ?>>Upcoming</option>
        <option value="history"<?= $when === 'history' ? ' selected' : '' ?>>History</option></select></div>
    <div class="form-group"><label for="sort">Sort by</label>
      <select class="control" id="sort" name="sort">
        <?php foreach (APPOINTMENT_SORT_LABELS as $k => $label): ?><option value="<?= e($k) ?>"<?= $k === $sort ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></div>
    <div class="filter-actions">
      <button class="btn btn-gold" type="submit">Apply</button>
      <a class="btn btn-ghost-dark" href="appointments.php">Reset</a>
    </div>
  </form>

<?php if (!$rows): ?>
  <p class="empty panel">No appointments match your filters.</p>
<?php else: ?>
  <div class="table-wrap panel">
    <table class="table">
      <thead><tr>
        <th>#</th><?php if ($showClient): ?><th>Client</th><?php endif; ?>
        <?php if ($showBarber): ?><th>Barber</th><?php endif; ?>
        <th>Service</th><th>When</th><th>Price</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
<?php foreach ($rows as $r):
    $fields = [
        ['Appointment', '#' . $r['appointment_id']], ['Client', $r['client_name']], ['Phone', $r['client_phone']],
        ['Barber', $r['barber_name']], ['Service', $r['service_name']], ['Date', fmt_date($r['appointment_time'])],
        ['Time', fmt_time($r['appointment_time']) . ' - ' . fmt_time($r['end_time'])],
        ['Price', money($r['price'])], ['Status', ucfirst($r['status'])],
    ]; ?>
        <tr>
          <td data-label="#"><?= (int) $r['appointment_id'] ?></td>
<?php if ($showClient): ?>
          <td data-label="Client"><?= e($r['client_name']) ?><br><small class="muted"><?= e($r['client_phone']) ?></small></td>
<?php endif; ?>
<?php if ($showBarber): ?>
          <td data-label="Barber"><?= e($r['barber_name']) ?></td>
<?php endif; ?>
          <td data-label="Service"><?= e($r['service_name']) ?></td>
          <td data-label="When"><?= e(fmt_date($r['appointment_time'])) ?><br><small class="muted"><?= e(fmt_time($r['appointment_time'])) ?> - <?= e(fmt_time($r['end_time'])) ?></small></td>
          <td data-label="Price"><?= e(money($r['price'])) ?></td>
          <td data-label="Status"><?= status_badge($r['status']) ?></td>
          <td data-label="Actions" class="actions-cell">
            <button type="button" class="btn btn-outline-dark btn-sm" data-modal-details
                    data-title="Appointment #<?= (int) $r['appointment_id'] ?>" data-href="appointment-detail.php?id=<?= (int) $r['appointment_id'] ?>"
                    data-fields="<?= e(json_encode($fields, JSON_UNESCAPED_UNICODE)) ?>">Details</button>
            <?= render_status_form($role, $r) ?>
<?php if ($role === 'admin'): ?>
            <a class="btn btn-outline-dark btn-sm" href="appointment-form.php?id=<?= (int) $r['appointment_id'] ?>">Edit</a>
            <form class="inline-form" method="post" action="appointment-delete.php" data-confirm data-confirm-title="Delete appointment"
                  data-confirm-message="Delete appointment #<?= (int) $r['appointment_id'] ?> for <?= e($r['client_name']) ?> on <?= e(fmt_date($r['appointment_time'])) ?>? This cannot be undone.">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['appointment_id'] ?>">
              <button class="btn btn-danger btn-sm" type="submit">Delete</button>
            </form>
<?php endif; ?>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <nav class="pagination" aria-label="Pagination">
<?php if ($result['page'] > 1): ?>
    <a class="btn btn-outline-dark btn-sm" href="<?= e(page_url($qsBase, $result['page'] - 1)) ?>">&laquo; Prev</a>
<?php else: ?><span class="btn btn-outline-dark btn-sm is-disabled" aria-disabled="true">&laquo; Prev</span><?php endif; ?>
    <span class="page-info">Page <?= (int) $result['page'] ?> of <?= (int) $result['pages'] ?></span>
<?php if ($result['page'] < $result['pages']): ?>
    <a class="btn btn-outline-dark btn-sm" href="<?= e(page_url($qsBase, $result['page'] + 1)) ?>">Next &raquo;</a>
<?php else: ?><span class="btn btn-outline-dark btn-sm is-disabled" aria-disabled="true">Next &raquo;</span><?php endif; ?>
  </nav>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

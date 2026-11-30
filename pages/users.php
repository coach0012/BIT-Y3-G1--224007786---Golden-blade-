<?php
/** User management list (admin). Save as: barber-shop-booking/pages/users.php */
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_role(['admin']);
$panel = true;

$me     = current_user();
$role   = input_str($_GET, 'role');
if (!in_array($role, USER_ROLES, true)) { $role = ''; }
$search = mb_substr(input_str($_GET, 'q'), 0, 100);
$page   = input_int($_GET, 'page') ?? 1;
$result = getAllUsers(['role' => $role, 'search' => $search], $page, 10);
$qs     = array_filter(['q' => $search, 'role' => $role], 'strlen');

$pageTitle = 'Users';
include __DIR__ . '/../includes/header.php';
?>
<div class="container panel-page">
  <div class="page-head">
    <div><h1>Users</h1><p class="muted"><?= (int) $result['total'] ?> found</p></div>
    <a class="btn btn-gold" href="user-form.php">Add user</a>
  </div>
  <form class="filters" method="get" action="users.php">
    <div class="form-group"><label for="q">Search</label>
      <input class="control" id="q" name="q" type="search" maxlength="100" value="<?= e($search) ?>" placeholder="Username or email"></div>
    <div class="form-group"><label for="role">Role</label>
      <select class="control" id="role" name="role"><option value="">All</option>
        <?php foreach (USER_ROLES as $r): ?><option value="<?= e($r) ?>"<?= $r === $role ? ' selected' : '' ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?>
      </select></div>
    <div class="filter-actions">
      <button class="btn btn-gold" type="submit">Apply</button>
      <a class="btn btn-ghost-dark" href="users.php">Reset</a>
    </div>
  </form>
<?php if (!$result['rows']): ?>
  <p class="empty panel">No users match your filters.</p>
<?php else: ?>
  <div class="table-wrap panel">
    <table class="table">
      <thead><tr><th>#</th><th>Username</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
<?php foreach ($result['rows'] as $u): ?>
        <tr>
          <td data-label="#"><?= (int) $u['user_id'] ?></td>
          <td data-label="Username"><?= e($u['username']) ?></td>
          <td data-label="Email"><?= e($u['email']) ?></td>
          <td data-label="Role"><span class="badge badge-role-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
          <td data-label="Joined"><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
          <td data-label="Actions" class="actions-cell">
            <a class="btn btn-outline-dark btn-sm" href="user-form.php?id=<?= (int) $u['user_id'] ?>">Edit</a>
<?php if ((int) $u['user_id'] !== (int) $me['user_id']): ?>
            <form class="inline-form" method="post" action="user-delete.php" data-confirm data-confirm-title="Delete user"
                  data-confirm-message="Delete the user &quot;<?= e($u['username']) ?>&quot;? This cannot be undone.">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['user_id'] ?>">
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
    <a class="btn btn-outline-dark btn-sm" href="users.php?<?= e(http_build_query($qs + ['page' => $result['page'] - 1])) ?>">&laquo; Prev</a>
<?php else: ?><span class="btn btn-outline-dark btn-sm is-disabled" aria-disabled="true">&laquo; Prev</span><?php endif; ?>
    <span class="page-info">Page <?= (int) $result['page'] ?> of <?= (int) $result['pages'] ?></span>
<?php if ($result['page'] < $result['pages']): ?>
    <a class="btn btn-outline-dark btn-sm" href="users.php?<?= e(http_build_query($qs + ['page' => $result['page'] + 1])) ?>">Next &raquo;</a>
<?php else: ?><span class="btn btn-outline-dark btn-sm is-disabled" aria-disabled="true">Next &raquo;</span><?php endif; ?>
  </nav>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

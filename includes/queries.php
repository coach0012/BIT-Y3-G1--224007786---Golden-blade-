<?php
/**
 * includes/queries.php - Tier 2 data access. ALL SQL lives here as functions.
 * Rules: prepared statements with named placeholders, no HTML output,
 *        table/column/ORDER BY text only ever comes from the whitelists below.
 * Save as: barber-shop-booking/includes/queries.php
 */
require_once __DIR__ . '/../config/database.php';

const APPOINTMENT_STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];
const USER_ROLES           = ['admin', 'barber', 'client'];
const SHOP_OPEN            = '09:00';
const SHOP_CLOSE           = '18:00';
const SLOT_MINUTES         = 30;
const BOOKING_WINDOW_DAYS  = 60;

/** Sorting WHITELIST: the URL value is only a KEY, never SQL text. */
const APPOINTMENT_SORTS = [
    'newest'    => 'a.appointment_time DESC, a.appointment_id DESC',
    'oldest'    => 'a.appointment_time ASC, a.appointment_id ASC',
    'client_az' => 'a.client_name ASC, a.appointment_time DESC',
    'client_za' => 'a.client_name DESC, a.appointment_time DESC',
];
const APPOINTMENT_SORT_LABELS = [
    'newest' => 'Newest first', 'oldest' => 'Oldest first',
    'client_az' => 'Client A-Z', 'client_za' => 'Client Z-A',
];

const APPT_FROM = ' FROM appointments a
    INNER JOIN barbers b  ON b.barber_id  = a.barber_id
    INNER JOIN services s ON s.service_id = a.service_id';

const APPT_SELECT = 'SELECT a.appointment_id, a.client_name, a.client_phone, a.barber_id, a.service_id,
    a.appointment_time, a.status, b.full_name AS barber_name, s.name AS service_name,
    s.price, s.duration_minutes,
    DATE_ADD(a.appointment_time, INTERVAL s.duration_minutes MINUTE) AS end_time' . APPT_FROM;

/* ------------------------------ helpers ------------------------------ */

function bind_all(PDOStatement $st, array $params): void
{
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
}

function db_select(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    bind_all($st, $params);
    $st->execute();
    return $st->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    bind_all($st, $params);
    $st->execute();
    $row = $st->fetch();
    return $row === false ? null : $row;
}

function db_value(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    bind_all($st, $params);
    $st->execute();
    return $st->fetchColumn();
}

/** Escape LIKE wildcards so user text is matched literally. */
function escape_like(string $s): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

/** Interpret rowCount() of an UPDATE: 'changed' | 'unchanged' | 'not_found'. */
function update_outcome(PDOStatement $st, string $existsSql, array $existsParams): string
{
    if ($st->rowCount() > 0) {
        return 'changed';
    }
    return (int) db_value($existsSql, $existsParams) > 0 ? 'unchanged' : 'not_found';
}

/* ---------------------------- appointments --------------------------- */

function appointment_where(array $f, array &$p): string
{
    $w = [];
    if (!empty($f['status'])) {
        $w[] = 'a.status = :status';
        $p[':status'] = $f['status'];
    }
    if (!empty($f['barber_id'])) {
        $w[] = 'a.barber_id = :barber_id';
        $p[':barber_id'] = (int) $f['barber_id'];
    }
    if (!empty($f['service_id'])) {
        $w[] = 'a.service_id = :service_id';
        $p[':service_id'] = (int) $f['service_id'];
    }
    if (!empty($f['date'])) {
        $w[] = 'a.appointment_time >= :day_start AND a.appointment_time < :day_end';
        $p[':day_start'] = $f['date'] . ' 00:00:00';
        $p[':day_end']   = date('Y-m-d', strtotime($f['date'] . ' +1 day')) . ' 00:00:00';
    }
    if (!empty($f['client_name'])) {
        $w[] = 'a.client_name = :client_name';
        $p[':client_name'] = $f['client_name'];
    }
    if (($f['when'] ?? '') === 'upcoming') {
        $w[] = "a.appointment_time >= NOW() AND a.status IN ('pending','confirmed')";
    } elseif (($f['when'] ?? '') === 'history') {
        $w[] = "(a.appointment_time < NOW() OR a.status IN ('completed','cancelled'))";
    }
    if (!empty($f['search'])) {
        $like = '%' . escape_like($f['search']) . '%';
        $w[] = '(a.client_name LIKE :s_client OR a.client_phone LIKE :s_phone
                 OR b.full_name LIKE :s_barber OR s.name LIKE :s_service)';
        $p[':s_client'] = $like;
        $p[':s_phone']  = $like;
        $p[':s_barber'] = $like;
        $p[':s_service'] = $like;
    }
    return $w ? ' WHERE ' . implode(' AND ', $w) : '';
}

function getAllAppointments(array $f = [], string $sort = 'newest', int $page = 1, int $perPage = 8): array
{
    $p = [];
    $where = appointment_where($f, $p);
    $total = (int) db_value('SELECT COUNT(*)' . APPT_FROM . $where, $p);
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    $order = APPOINTMENT_SORTS[$sort] ?? APPOINTMENT_SORTS['newest'];   // whitelist lookup

    $p[':limit']  = $perPage;
    $p[':offset'] = ($page - 1) * $perPage;
    $rows = db_select(APPT_SELECT . $where . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset', $p);

    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

function getAppointmentById(int $id): ?array
{
    return db_one(APPT_SELECT . ' WHERE a.appointment_id = :id', [':id' => $id]);
}

function getTodaySchedule(?int $barberId = null): array
{
    $p = [':d1' => date('Y-m-d') . ' 00:00:00', ':d2' => date('Y-m-d', strtotime('+1 day')) . ' 00:00:00'];
    $sql = APPT_SELECT . " WHERE a.appointment_time >= :d1 AND a.appointment_time < :d2 AND a.status <> 'cancelled'";
    if ($barberId !== null) {
        $sql .= ' AND a.barber_id = :barber_id';
        $p[':barber_id'] = $barberId;
    }
    return db_select($sql . ' ORDER BY a.appointment_time ASC', $p);
}

function createAppointment(array $d): int
{
    $st = db()->prepare('INSERT INTO appointments (client_name, client_phone, barber_id, service_id, appointment_time, status)
                         VALUES (:client_name, :client_phone, :barber_id, :service_id, :appointment_time, :status)');
    $st->execute([
        ':client_name' => $d['client_name'], ':client_phone' => $d['client_phone'],
        ':barber_id' => $d['barber_id'], ':service_id' => $d['service_id'],
        ':appointment_time' => $d['appointment_time'], ':status' => $d['status'],
    ]);
    return (int) db()->lastInsertId();
}

function updateAppointment(int $id, array $d): string
{
    $st = db()->prepare('UPDATE appointments SET client_name = :client_name, client_phone = :client_phone,
                         barber_id = :barber_id, service_id = :service_id, appointment_time = :appointment_time,
                         status = :status WHERE appointment_id = :id');
    $st->execute([
        ':client_name' => $d['client_name'], ':client_phone' => $d['client_phone'],
        ':barber_id' => $d['barber_id'], ':service_id' => $d['service_id'],
        ':appointment_time' => $d['appointment_time'], ':status' => $d['status'], ':id' => $id,
    ]);
    return update_outcome($st, 'SELECT COUNT(*) FROM appointments WHERE appointment_id = :id', [':id' => $id]);
}

function updateAppointmentStatus(int $id, string $status): string
{
    $st = db()->prepare('UPDATE appointments SET status = :status WHERE appointment_id = :id');
    $st->execute([':status' => $status, ':id' => $id]);
    return update_outcome($st, 'SELECT COUNT(*) FROM appointments WHERE appointment_id = :id', [':id' => $id]);
}

function deleteAppointment(int $id): bool
{
    $st = db()->prepare('DELETE FROM appointments WHERE appointment_id = :id');
    $st->execute([':id' => $id]);
    return $st->rowCount() > 0;
}

/* ----------------------- availability / double booking ---------------------- */

/** Start times 09:00 ... 17:30 every 30 minutes (the shop closes at 18:00). */
function all_slots(): array
{
    $slots = [];
    $t = strtotime('2000-01-01 ' . SHOP_OPEN);
    $last = strtotime('2000-01-01 ' . SHOP_CLOSE) - SLOT_MINUTES * 60;
    for (; $t <= $last; $t += SLOT_MINUTES * 60) {
        $slots[] = date('H:i', $t);
    }
    return $slots;
}

/** Does a non-cancelled booking of this barber overlap [start, end) ? */
function findOverlap(int $barberId, string $start, string $end, int $excludeId = 0): ?array
{
    return db_one("SELECT a.appointment_id FROM appointments a
                   INNER JOIN services s ON s.service_id = a.service_id
                   WHERE a.barber_id = :barber_id AND a.status <> 'cancelled'
                     AND a.appointment_id <> :exclude_id
                     AND a.appointment_time < :new_end
                     AND DATE_ADD(a.appointment_time, INTERVAL s.duration_minutes MINUTE) > :new_start
                   LIMIT 1",
        [':barber_id' => $barberId, ':exclude_id' => $excludeId, ':new_end' => $end, ':new_start' => $start]);
}

function getAvailableSlots(int $barberId, int $serviceId, string $date): array
{
    $svc = getServiceById($serviceId);
    if (!$svc) {
        return [];
    }
    $dur = (int) $svc['duration_minutes'];
    $booked = db_select("SELECT a.appointment_time AS st,
                                DATE_ADD(a.appointment_time, INTERVAL s.duration_minutes MINUTE) AS en
                         FROM appointments a INNER JOIN services s ON s.service_id = a.service_id
                         WHERE a.barber_id = :barber_id AND a.status <> 'cancelled'
                           AND a.appointment_time >= :d1 AND a.appointment_time < :d2",
        [':barber_id' => $barberId, ':d1' => $date . ' 00:00:00',
         ':d2' => date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00']);

    $closing = strtotime($date . ' ' . SHOP_CLOSE);
    $now = time();
    $free = [];
    foreach (all_slots() as $slot) {
        $s = strtotime($date . ' ' . $slot);
        $e = $s + $dur * 60;
        if ($e > $closing || $s <= $now) {
            continue;
        }
        $clash = false;
        foreach ($booked as $b) {
            if (strtotime($b['st']) < $e && strtotime($b['en']) > $s) {
                $clash = true;
                break;
            }
        }
        if (!$clash) {
            $free[] = $slot;
        }
    }
    return $free;
}

/**
 * Create (id = null) or update an appointment inside ONE transaction.
 * The barber row is locked first, so two simultaneous requests for the same
 * barber are serialised and the overlap re-check cannot be raced.
 * Returns ['result' => created|changed|unchanged|not_found|conflict, 'id' => int|null]
 */
function saveAppointmentGuarded(?int $id, array $d): array
{
    $pdo = db();
    $dur = (int) db_value('SELECT duration_minutes FROM services WHERE service_id = :id', [':id' => $d['service_id']]);
    $end = date('Y-m-d H:i:s', strtotime($d['appointment_time'] . " +{$dur} minutes"));

    $pdo->beginTransaction();
    try {
        db_one('SELECT barber_id FROM barbers WHERE barber_id = :id FOR UPDATE', [':id' => $d['barber_id']]);
        if ($d['status'] !== 'cancelled' && findOverlap($d['barber_id'], $d['appointment_time'], $end, $id ?? 0)) {
            $pdo->rollBack();
            return ['result' => 'conflict', 'id' => null];
        }
        if ($id === null) {
            $newId = createAppointment($d);
            $pdo->commit();
            return ['result' => 'created', 'id' => $newId];
        }
        $outcome = updateAppointment($id, $d);
        $pdo->commit();
        return ['result' => $outcome, 'id' => $id];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/** Re-opening a cancelled booking must not collide with another one. */
function appointmentWouldOverlap(array $appt): bool
{
    return findOverlap((int) $appt['barber_id'], $appt['appointment_time'], $appt['end_time'], (int) $appt['appointment_id']) !== null;
}

/* ------------------------------- barbers ------------------------------- */

function getAllBarbers(): array
{
    return db_select('SELECT b.barber_id, b.full_name, b.phone, b.specialization,
                             COUNT(a.appointment_id) AS appointment_count
                      FROM barbers b LEFT JOIN appointments a ON a.barber_id = b.barber_id
                      GROUP BY b.barber_id, b.full_name, b.phone, b.specialization
                      ORDER BY b.full_name ASC');
}

function getBarberById(int $id): ?array
{
    return db_one('SELECT barber_id, full_name, phone, specialization FROM barbers WHERE barber_id = :id', [':id' => $id]);
}

function getBarberByName(string $name): ?array
{
    return db_one('SELECT barber_id, full_name, phone, specialization FROM barbers WHERE full_name = :n', [':n' => $name]);
}

function barberNameExists(string $name, int $excludeId = 0): bool
{
    return (int) db_value('SELECT COUNT(*) FROM barbers WHERE full_name = :n AND barber_id <> :id',
        [':n' => $name, ':id' => $excludeId]) > 0;
}

function createBarber(array $d): int
{
    $st = db()->prepare('INSERT INTO barbers (full_name, phone, specialization) VALUES (:full_name, :phone, :specialization)');
    $st->execute([':full_name' => $d['full_name'], ':phone' => $d['phone'], ':specialization' => $d['specialization']]);
    return (int) db()->lastInsertId();
}

/** Renaming a barber also renames the linked barber login so the link users.username = full_name survives. */
function updateBarber(int $id, array $d): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $old = db_one('SELECT full_name FROM barbers WHERE barber_id = :id FOR UPDATE', [':id' => $id]);
        if (!$old) {
            $pdo->rollBack();
            return 'not_found';
        }
        $st = $pdo->prepare('UPDATE barbers SET full_name = :full_name, phone = :phone, specialization = :specialization WHERE barber_id = :id');
        $st->execute([':full_name' => $d['full_name'], ':phone' => $d['phone'], ':specialization' => $d['specialization'], ':id' => $id]);
        $changed = $st->rowCount() > 0;
        if ($old['full_name'] !== $d['full_name']) {
            $u = $pdo->prepare("UPDATE users SET username = :new WHERE username = :old AND role = 'barber'");
            $u->execute([':new' => $d['full_name'], ':old' => $old['full_name']]);
        }
        $pdo->commit();
        return $changed ? 'changed' : 'unchanged';
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $ex;
    }
}

function deleteBarber(int $id): bool
{
    $st = db()->prepare('DELETE FROM barbers WHERE barber_id = :id');
    $st->execute([':id' => $id]);
    return $st->rowCount() > 0;
}

/* ------------------------------- services ------------------------------ */

function getAllServices(): array
{
    return db_select('SELECT s.service_id, s.name, s.price, s.duration_minutes,
                             COUNT(a.appointment_id) AS appointment_count
                      FROM services s LEFT JOIN appointments a ON a.service_id = s.service_id
                      GROUP BY s.service_id, s.name, s.price, s.duration_minutes
                      ORDER BY s.price ASC, s.name ASC');
}

function getServiceById(int $id): ?array
{
    return db_one('SELECT service_id, name, price, duration_minutes FROM services WHERE service_id = :id', [':id' => $id]);
}

function serviceNameExists(string $name, int $excludeId = 0): bool
{
    return (int) db_value('SELECT COUNT(*) FROM services WHERE name = :n AND service_id <> :id',
        [':n' => $name, ':id' => $excludeId]) > 0;
}

function createService(array $d): int
{
    $st = db()->prepare('INSERT INTO services (name, price, duration_minutes) VALUES (:name, :price, :duration)');
    $st->execute([':name' => $d['name'], ':price' => $d['price'], ':duration' => (int) $d['duration_minutes']]);
    return (int) db()->lastInsertId();
}

function updateService(int $id, array $d): string
{
    $st = db()->prepare('UPDATE services SET name = :name, price = :price, duration_minutes = :duration WHERE service_id = :id');
    $st->execute([':name' => $d['name'], ':price' => $d['price'], ':duration' => (int) $d['duration_minutes'], ':id' => $id]);
    return update_outcome($st, 'SELECT COUNT(*) FROM services WHERE service_id = :id', [':id' => $id]);
}

function deleteService(int $id): bool
{
    $st = db()->prepare('DELETE FROM services WHERE service_id = :id');
    $st->execute([':id' => $id]);
    return $st->rowCount() > 0;
}

/* -------------------------------- users -------------------------------- */

function getUserAuthByLogin(string $login): ?array
{
    return db_one('SELECT user_id, username, email, password_hash, role FROM users
                   WHERE email = :email OR username = :username LIMIT 1',
        [':email' => $login, ':username' => $login]);
}

function getUserById(int $id): ?array
{
    return db_one('SELECT user_id, username, email, role, created_at FROM users WHERE user_id = :id', [':id' => $id]);
}

function getUserHashById(int $id): ?string
{
    $h = db_value('SELECT password_hash FROM users WHERE user_id = :id', [':id' => $id]);
    return $h === false ? null : $h;
}

function getAllUsers(array $f = [], int $page = 1, int $perPage = 10): array
{
    $w = [];
    $p = [];
    if (!empty($f['role'])) {
        $w[] = 'role = :role';
        $p[':role'] = $f['role'];
    }
    if (!empty($f['search'])) {
        $w[] = '(username LIKE :s_user OR email LIKE :s_mail)';
        $like = '%' . escape_like($f['search']) . '%';
        $p[':s_user'] = $like;
        $p[':s_mail'] = $like;
    }
    $where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
    $total = (int) db_value('SELECT COUNT(*) FROM users' . $where, $p);
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    $p[':limit']  = $perPage;
    $p[':offset'] = ($page - 1) * $perPage;
    $rows = db_select('SELECT user_id, username, email, role, created_at FROM users' . $where .
                      ' ORDER BY created_at DESC, user_id DESC LIMIT :limit OFFSET :offset', $p);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function emailExists(string $email, int $excludeId = 0): bool
{
    return (int) db_value('SELECT COUNT(*) FROM users WHERE email = :e AND user_id <> :id',
        [':e' => $email, ':id' => $excludeId]) > 0;
}

function usernameExists(string $username, int $excludeId = 0): bool
{
    return (int) db_value('SELECT COUNT(*) FROM users WHERE username = :u AND user_id <> :id',
        [':u' => $username, ':id' => $excludeId]) > 0;
}

/** Bookings already stored under this name (e.g. made as a guest). */
function nameHasBookings(string $name): bool
{
    return (int) db_value('SELECT COUNT(*) FROM appointments WHERE client_name = :n', [':n' => $name]) > 0;
}

function countAdmins(): int
{
    return (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'admin'");
}

function createUser(array $d): int
{
    $st = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :hash, :role)');
    $st->execute([':username' => $d['username'], ':email' => $d['email'], ':hash' => $d['password_hash'], ':role' => $d['role']]);
    return (int) db()->lastInsertId();
}

/**
 * $d: username, email, role, password_hash (null = keep current password).
 * A client's bookings follow the client when the username changes.
 */
function updateUser(int $id, array $d): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $old = db_one('SELECT username, role FROM users WHERE user_id = :id FOR UPDATE', [':id' => $id]);
        if (!$old) {
            $pdo->rollBack();
            return 'not_found';
        }
        $sql = 'UPDATE users SET username = :username, email = :email, role = :role'
             . ($d['password_hash'] !== null ? ', password_hash = :hash' : '') . ' WHERE user_id = :id';
        $st = $pdo->prepare($sql);
        $params = [':username' => $d['username'], ':email' => $d['email'], ':role' => $d['role'], ':id' => $id];
        if ($d['password_hash'] !== null) {
            $params[':hash'] = $d['password_hash'];
        }
        $st->execute($params);
        $changed = $st->rowCount() > 0;
        if ($old['role'] === 'client' && $old['username'] !== $d['username']) {
            $a = $pdo->prepare('UPDATE appointments SET client_name = :new WHERE client_name = :old');
            $a->execute([':new' => $d['username'], ':old' => $old['username']]);
            $changed = $changed || $a->rowCount() > 0;
        }
        $pdo->commit();
        return $changed ? 'changed' : 'unchanged';
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $ex;
    }
}

function deleteUser(int $id): bool
{
    $st = db()->prepare('DELETE FROM users WHERE user_id = :id');
    $st->execute([':id' => $id]);
    return $st->rowCount() > 0;
}

/* ------------------------------ dashboard ------------------------------ */

function getDashboardTotals(): array
{
    return db_one('SELECT (SELECT COUNT(*) FROM users) AS total_users,
                          (SELECT COUNT(*) FROM barbers) AS total_barbers,
                          (SELECT COUNT(*) FROM services) AS total_services,
                          (SELECT COUNT(*) FROM appointments) AS total_appointments');
}

/** GROUP BY status; missing statuses are filled with 0. */
function getAppointmentsByStatus(?int $barberId = null, ?string $clientName = null): array
{
    $w = [];
    $p = [];
    if ($barberId !== null) { $w[] = 'barber_id = :barber_id'; $p[':barber_id'] = $barberId; }
    if ($clientName !== null) { $w[] = 'client_name = :client_name'; $p[':client_name'] = $clientName; }
    $rows = db_select('SELECT status, COUNT(*) AS total FROM appointments' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' GROUP BY status', $p);
    $out = array_fill_keys(APPOINTMENT_STATUSES, 0);
    foreach ($rows as $r) {
        $out[$r['status']] = (int) $r['total'];
    }
    return $out;
}

function getRevenueCompleted(?int $barberId = null): float
{
    $sql = "SELECT COALESCE(SUM(s.price), 0) FROM appointments a
            INNER JOIN services s ON s.service_id = a.service_id WHERE a.status = 'completed'";
    $p = [];
    if ($barberId !== null) {
        $sql .= ' AND a.barber_id = :barber_id';
        $p[':barber_id'] = $barberId;
    }
    return (float) db_value($sql, $p);
}

function getMostPopularService(): ?array
{
    return db_one("SELECT s.service_id, s.name, COUNT(a.appointment_id) AS bookings
                   FROM services s INNER JOIN appointments a ON a.service_id = s.service_id
                   WHERE a.status <> 'cancelled'
                   GROUP BY s.service_id, s.name
                   ORDER BY bookings DESC, s.name ASC LIMIT 1");
}

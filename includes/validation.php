<?php
/**
 * includes/validation.php - reusable server-side rules (layer 2 of the 3-layer validation).
 * Layer 1 = HTML5 attributes, layer 3 = database constraints.
 * Every validator returns [$cleanValues, $errors] where $errors is keyed by field name.
 * Edit mode passes the current ID so uniqueness checks exclude the row being edited.
 * Save as: barber-shop-booking/includes/validation.php
 */
require_once __DIR__ . '/queries.php';

/* --------------------------- input helpers --------------------------- */

function clean(string $v): string
{
    $v = preg_replace('/\s+/u', ' ', $v);
    return trim($v ?? '');
}

function input_str(array $src, string $key): string
{
    $v = $src[$key] ?? '';
    return is_string($v) ? clean($v) : '';
}

function input_int(array $src, string $key): ?int
{
    $v = $src[$key] ?? null;
    if (!is_string($v) && !is_int($v)) {
        return null;
    }
    $r = filter_var($v, FILTER_VALIDATE_INT);
    return $r === false ? null : (int) $r;
}

/* ----------------------------- field rules ---------------------------- */

function rule_text(string $v, string $label, int $min, int $max, bool $required = true): ?string
{
    if ($v === '') {
        return $required ? "$label is required." : null;
    }
    $len = mb_strlen($v);
    return ($len < $min || $len > $max) ? "$label must be between $min and $max characters." : null;
}

function rule_person_name(string $v, string $label = 'Name'): ?string
{
    if ($m = rule_text($v, $label, 2, 100)) { return $m; }
    return preg_match("/^\p{L}[\p{L} .'\-]*$/u", $v) ? null : "$label may only contain letters, spaces, dots, apostrophes and hyphens.";
}

function rule_username(string $v): ?string
{
    if ($m = rule_text($v, 'Username', 3, 50)) { return $m; }
    return preg_match("/^[\p{L}\p{N}][\p{L}\p{N} ._'\-]*$/u", $v) ? null : 'Username may only contain letters, numbers, spaces, dots, underscores, apostrophes and hyphens.';
}

function rule_phone(string $v): ?string
{
    if ($v === '') { return 'Phone number is required.'; }
    return preg_match('/^\+?[0-9][0-9 \-]{5,17}[0-9]$/', $v) ? null : 'Enter a valid phone number (digits, spaces or hyphens, e.g. +250 788 123 456).';
}

function rule_email(string $v): ?string
{
    if ($v === '') { return 'Email is required.'; }
    if (mb_strlen($v) > 100) { return 'Email must be at most 100 characters.'; }
    return filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.';
}

function rule_password(string $v, bool $required): ?string
{
    if ($v === '') { return $required ? 'Password is required.' : null; }
    if (strlen($v) < 8)  { return 'Password must be at least 8 characters.'; }
    if (strlen($v) > 72) { return 'Password must be at most 72 characters.'; }
    return (preg_match('/[A-Za-z]/', $v) && preg_match('/[0-9]/', $v)) ? null : 'Password must contain at least one letter and one number.';
}

function rule_price(string $v): ?string
{
    if ($v === '') { return 'Price is required.'; }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v)) { return 'Price must be a number with at most 2 decimals.'; }
    return ((float) $v) > 0 ? null : 'Price must be greater than zero.';
}

function rule_duration(string $v): ?string
{
    if ($v === '') { return 'Duration is required.'; }
    if (!preg_match('/^\d{1,3}$/', $v)) { return 'Duration must be a whole number of minutes.'; }
    $n = (int) $v;
    if ($n < 5 || $n > 240) { return 'Duration must be between 5 and 240 minutes.'; }
    return $n % 5 === 0 ? null : 'Duration must be a multiple of 5 minutes.';
}

function rule_date(string $v, bool $allowPast): ?string
{
    if ($v === '') { return 'Please choose a date.'; }
    $d = DateTime::createFromFormat('Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) { return 'Enter a valid date.'; }
    if (!$allowPast) {
        if ($v < date('Y-m-d')) { return 'The date cannot be in the past.'; }
        if ($v > date('Y-m-d', strtotime('+' . BOOKING_WINDOW_DAYS . ' days'))) {
            return 'Bookings open up to ' . BOOKING_WINDOW_DAYS . ' days ahead.';
        }
    }
    return null;
}

/* ------------------------------ services ------------------------------ */

function validate_service(array $src, int $editId = 0): array
{
    $d = [
        'name'             => input_str($src, 'name'),
        'price'            => input_str($src, 'price'),
        'duration_minutes' => input_str($src, 'duration_minutes'),
    ];
    $e = [];
    if ($m = rule_text($d['name'], 'Service name', 2, 100)) { $e['name'] = $m; }
    elseif (serviceNameExists($d['name'], $editId)) { $e['name'] = 'A service with this name already exists.'; }
    if ($m = rule_price($d['price'])) { $e['price'] = $m; }
    if ($m = rule_duration($d['duration_minutes'])) { $e['duration_minutes'] = $m; }
    return [$d, $e];
}

/* ------------------------------- barbers ------------------------------ */

function validate_barber(array $src, int $editId = 0): array
{
    $d = [
        'full_name'      => input_str($src, 'full_name'),
        'phone'          => input_str($src, 'phone'),
        'specialization' => input_str($src, 'specialization'),
    ];
    $e = [];
    if ($m = rule_person_name($d['full_name'], 'Full name')) { $e['full_name'] = $m; }
    elseif (barberNameExists($d['full_name'], $editId)) { $e['full_name'] = 'A barber with this name already exists.'; }
    if ($m = rule_phone($d['phone'])) { $e['phone'] = $m; }
    if ($m = rule_text($d['specialization'], 'Specialization', 2, 100)) { $e['specialization'] = $m; }
    return [$d, $e];
}

/* -------------------------------- users ------------------------------- */

/**
 * $ctx: existing (row|null)      - null = create
 *       forced_role (string|null) - register page forces 'client'
 *       role_locked (bool)       - role cannot change (own account / profile page)
 *       username_locked (bool)   - barbers cannot rename themselves
 *       allow_guest_link (bool)  - admins may attach earlier guest bookings to an account
 *       require_current (bool)   - profile page: current password needed to set a new one
 */
function validate_user(array $src, array $ctx): array
{
    $ex   = $ctx['existing'] ?? null;
    $id   = $ex ? (int) $ex['user_id'] : 0;
    $e    = [];

    $username = !empty($ctx['username_locked']) && $ex ? $ex['username'] : input_str($src, 'username');
    $email    = mb_strtolower(input_str($src, 'email'));
    if (!empty($ctx['forced_role'])) { $role = $ctx['forced_role']; }
    elseif (!empty($ctx['role_locked']) && $ex) { $role = $ex['role']; }
    else { $role = input_str($src, 'role'); }

    $pw      = is_string($src['password'] ?? null) ? $src['password'] : '';
    $confirm = is_string($src['password_confirm'] ?? null) ? $src['password_confirm'] : '';
    $pwRequired = ($ex === null);

    if (empty($ctx['username_locked'])) {
        if ($m = rule_username($username)) { $e['username'] = $m; }
        elseif (usernameExists($username, $id)) { $e['username'] = 'This username is already taken.'; }
    }
    if ($m = rule_email($email)) { $e['email'] = $m; }
    elseif (emailExists($email, $id)) { $e['email'] = 'This email is already registered.'; }

    if (!in_array($role, USER_ROLES, true)) { $e['role'] = 'Please choose a valid role.'; }

    // relationship rules
    if (!isset($e['username']) && in_array($role, USER_ROLES, true)) {
        $renamed = ($ex === null) || $ex['username'] !== $username || $ex['role'] !== $role;
        if ($role === 'barber' && $renamed && !getBarberByName($username)) {
            $e['username'] = 'A barber login must use exactly the full name of an existing barber profile.';
        }
        if ($role === 'client' && $renamed && empty($ctx['allow_guest_link']) && nameHasBookings($username)) {
            $e['username'] = 'Bookings already exist under this name. Please add something to your username (for example a number).';
        }
    }

    if ($m = rule_password($pw, $pwRequired)) { $e['password'] = $m; }
    if ($pw !== '' && !isset($e['password']) && !hash_equals($pw, $confirm)) {
        $e['password_confirm'] = 'The two passwords do not match.';
    }
    if ($pw !== '' && !empty($ctx['require_current']) && $ex) {
        $cur = is_string($src['current_password'] ?? null) ? $src['current_password'] : '';
        $hash = getUserHashById($id);
        if ($cur === '' || !$hash || !password_verify($cur, $hash)) {
            $e['current_password'] = 'Enter your current password to set a new one.';
        }
    }

    $d = ['username' => $username, 'email' => $email, 'role' => $role,
          'password_hash' => ($pw !== '' && !isset($e['password'])) ? password_hash($pw, PASSWORD_DEFAULT) : null];
    return [$d, $e];
}

/* ----------------------------- appointments --------------------------- */

/**
 * $ctx: allow_past (bool), with_status (bool), locked_name (string|null)
 * Returns clean values incl. 'appointment_time' = 'Y-m-d H:i:s' when date+slot are valid.
 */
function validate_appointment(array $src, array $ctx = []): array
{
    $allowPast = !empty($ctx['allow_past']);
    $d = [
        'client_name'      => !empty($ctx['locked_name']) ? $ctx['locked_name'] : input_str($src, 'client_name'),
        'client_phone'     => input_str($src, 'client_phone'),
        'barber_id'        => input_int($src, 'barber_id'),
        'service_id'       => input_int($src, 'service_id'),
        'appointment_date' => input_str($src, 'appointment_date'),
        'appointment_slot' => input_str($src, 'appointment_slot'),
        'status'           => !empty($ctx['with_status']) ? input_str($src, 'status') : 'pending',
        'appointment_time' => '',
    ];
    $e = [];

    if ($m = rule_person_name($d['client_name'], 'Full name')) { $e['client_name'] = $m; }
    if ($m = rule_phone($d['client_phone'])) { $e['client_phone'] = $m; }

    $barber = $d['barber_id'] ? getBarberById($d['barber_id']) : null;
    if (!$barber) { $e['barber_id'] = 'Please choose a barber.'; }
    $service = $d['service_id'] ? getServiceById($d['service_id']) : null;
    if (!$service) { $e['service_id'] = 'Please choose a service.'; }

    if ($m = rule_date($d['appointment_date'], $allowPast)) { $e['appointment_date'] = $m; }
    if ($d['appointment_slot'] === '') { $e['appointment_slot'] = 'Please choose a time slot.'; }
    elseif (!in_array($d['appointment_slot'], all_slots(), true)) { $e['appointment_slot'] = 'Choose a time between ' . SHOP_OPEN . ' and ' . SHOP_CLOSE . ' on a 30-minute slot.'; }

    if (empty($e['appointment_date']) && empty($e['appointment_slot'])) {
        $start = strtotime($d['appointment_date'] . ' ' . $d['appointment_slot']);
        $d['appointment_time'] = date('Y-m-d H:i:s', $start);
        if ($service) {
            $end = $start + ((int) $service['duration_minutes']) * 60;
            if ($end > strtotime($d['appointment_date'] . ' ' . SHOP_CLOSE)) {
                $e['appointment_slot'] = 'This service would finish after closing time (' . SHOP_CLOSE . '). Choose an earlier slot.';
            }
        }
        if (empty($e['appointment_slot']) && !$allowPast && $start <= time()) {
            $e['appointment_slot'] = 'That time has already passed.';
        }
    }

    if (!empty($ctx['with_status']) && !in_array($d['status'], APPOINTMENT_STATUSES, true)) {
        $e['status'] = 'Please choose a valid status.';
    }
    return [$d, $e];
}
/* ------------------------- role / status rules ------------------------- */

/** Which new statuses may this role set on an appointment that is currently $current? */
function allowed_status_transitions(string $role, string $current): array
{
    if ($role === 'admin') {
        return array_values(array_diff(APPOINTMENT_STATUSES, [$current]));
    }
    if ($role === 'barber') {
        if ($current === 'pending')   { return ['confirmed', 'cancelled']; }
        if ($current === 'confirmed') { return ['completed', 'cancelled']; }
        return [];
    }
    return ($role === 'client' && $current === 'pending') ? ['cancelled'] : [];
}

function can_access_appointment(array $user, array $appt): bool
{
    if ($user['role'] === 'admin') {
        return true;
    }
    if ($user['role'] === 'barber') {
        $bid = user_barber_id($user);
        return $bid !== null && $bid === (int) $appt['barber_id'];
    }
    return strcasecmp($appt['client_name'], $user['username']) === 0;
}

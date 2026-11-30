<?php
/**
 * includes/flash.php - flash messages (stored in session, shown once) + tiny view helpers.
 * Save as: barber-shop-booking/includes/flash.php
 */

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

/** Returns and REMOVES all pending flash messages. */
function flash_pull(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

function flash_render(): string
{
    $html = '';
    foreach (flash_pull() as $m) {
        $type = in_array($m['type'], ['success', 'error', 'warning', 'info'], true) ? $m['type'] : 'info';
        $html .= '<div class="flash flash-' . $type . '" role="' . ($type === 'error' ? 'alert' : 'status') . '">'
              .  '<span>' . e($m['msg']) . '</span>'
              .  '<button type="button" class="flash-close" aria-label="Dismiss message">&times;</button></div>';
    }
    return $html;
}

/* ---------------------------- view helpers ---------------------------- */

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url)
{
    header('Location: ' . $url);
    exit;
}

function money($v): string
{
    $v = (float) $v;
    return CURRENCY . ' ' . number_format($v, floor($v) == $v ? 0 : 2);
}

function fmt_date(string $dt): string
{
    return date('D, d M Y', strtotime($dt));
}

function fmt_time(string $dt): string
{
    return date('H:i', strtotime($dt));
}

function status_badge(string $s): string
{
    return '<span class="badge badge-' . e($s) . '">' . e(ucfirst($s)) . '</span>';
}

function service_icon(string $name): string
{
    $n = strtolower($name);
    if (strpos($n, 'kid') !== false)   { return '🧒'; }
    if (strpos($n, 'shave') !== false) { return '🪒'; }
    if (strpos($n, 'beard') !== false) { return '🧔'; }
    if (strpos($n, 'wash') !== false || strpos($n, 'styl') !== false) { return '💈'; }
    return '✂️';
}

function initials(string $name): string
{
    $out = '';
    foreach (preg_split('/\s+/', trim($name)) as $part) {
        if ($part !== '') { $out .= mb_strtoupper(mb_substr($part, 0, 1)); }
        if (mb_strlen($out) >= 2) { break; }
    }
    return $out;
}

function field_error(array $errors, string $key): string
{
    return '<span class="field-error" id="err_' . e($key) . '" data-error-for="' . e($key) . '">'
         . e($errors[$key] ?? '') . '</span>';
}

function html_attrs(array $attrs): string
{
    $out = '';
    foreach ($attrs as $k => $v) {
        if ($v === true) { $out .= ' ' . e($k); }
        elseif ($v !== false && $v !== null) { $out .= ' ' . e($k) . '="' . e($v) . '"'; }
    }
    return $out;
}

/** Text-like input with label, error slot and aria wiring. $o: name,label,type,value,required,attrs,hint */
function render_input(array $o, array $errors): string
{
    $name  = $o['name'];
    $has   = !empty($errors[$name]);
    $attrs = ($o['attrs'] ?? []) + [];
    if (!empty($o['required'])) { $attrs['required'] = true; }
    $html  = '<div class="form-group' . ($has ? ' has-error' : '') . '">';
    $html .= '<label for="f_' . e($name) . '">' . e($o['label']) . (!empty($o['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';
    $html .= '<input class="control" id="f_' . e($name) . '" name="' . e($name) . '" type="' . e($o['type'] ?? 'text') . '" value="' . e($o['value'] ?? '') . '"'
          .  ' aria-describedby="err_' . e($name) . '"' . ($has ? ' aria-invalid="true"' : '') . html_attrs($attrs) . '>';
    if (!empty($o['hint'])) { $html .= '<small class="hint">' . e($o['hint']) . '</small>'; }
    $html .= field_error($errors, $name) . '</div>';
    return $html;
}

/** Select with label + error slot. $o: name,label,options(value=>text),selected,placeholder,required,attrs */
function render_select(array $o, array $errors): string
{
    $name  = $o['name'];
    $has   = !empty($errors[$name]);
    $attrs = ($o['attrs'] ?? []) + [];
    if (!empty($o['required'])) { $attrs['required'] = true; }
    $html  = '<div class="form-group' . ($has ? ' has-error' : '') . '">';
    $html .= '<label for="f_' . e($name) . '">' . e($o['label']) . (!empty($o['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';
    $html .= '<select class="control" id="f_' . e($name) . '" name="' . e($name) . '" aria-describedby="err_' . e($name) . '"' . ($has ? ' aria-invalid="true"' : '') . html_attrs($attrs) . '>';
    if (isset($o['placeholder'])) { $html .= '<option value="">' . e($o['placeholder']) . '</option>'; }
    foreach ($o['options'] as $val => $text) {
        $sel = ((string) $val === (string) ($o['selected'] ?? '')) ? ' selected' : '';
        $html .= '<option value="' . e($val) . '"' . $sel . '>' . e($text) . '</option>';
    }
    $html .= '</select>' . field_error($errors, $name) . '</div>';
    return $html;
}

/** Form-level error banner (key "_form"). */
function render_form_error(array $errors): string
{
    return empty($errors['_form']) ? '' : '<div class="flash flash-error" role="alert"><span>' . e($errors['_form']) . '</span></div>';
}

/** Friendly 404-style page for an invalid / unknown ID (sends HTTP 404, then stops). */
function not_found_page(string $what, string $backHref, string $backLabel)
{
    global $base, $pageTitle, $panel;
    http_response_code(404);
    $pageTitle = $what . ' not found';
    $panel = true;
    include __DIR__ . '/header.php';
    echo '<div class="container panel-page"><section class="panel not-found">'
       . '<p class="big-emoji" aria-hidden="true">🔎</p>'
       . '<h1>' . e($what) . ' not found</h1>'
       . '<p class="muted">The link may be wrong or the record may have been removed.</p>'
       . '<a class="btn btn-gold" href="' . e($backHref) . '">' . e($backLabel) . '</a></section></div>';
    include __DIR__ . '/footer.php';
    exit;
}

/** Button text for a status transition, depending on who clicks. */
function status_action_label(string $role, string $newStatus): string
{
    switch ($newStatus) {
        case 'confirmed': return 'Confirm';
        case 'completed': return 'Complete';
        case 'cancelled': return $role === 'barber' ? 'Reject' : 'Cancel';
        default:          return 'Reopen';
    }
}

/** Status buttons for one appointment (one POST form, several submit buttons). */
function render_status_form(string $role, array $appt): string
{
    $allowed = allowed_status_transitions($role, $appt['status']);
    if (!$allowed) { return ''; }
    $html = '<form class="inline-form" method="post">' . csrf_field()
          . '<input type="hidden" name="action" value="status"><input type="hidden" name="id" value="' . (int) $appt['appointment_id'] . '">';
    foreach ($allowed as $st) {
        $danger = ($st === 'cancelled');
        $html .= '<button type="submit" name="status" value="' . e($st) . '" class="btn btn-sm ' . ($danger ? 'btn-danger' : 'btn-gold') . '"';
        if ($danger) {
            $html .= ' data-confirm-title="' . e(status_action_label($role, $st)) . ' appointment" data-confirm-message="'
                  . e(status_action_label($role, $st) . ' the appointment for ' . $appt['client_name'] . ' on ' . fmt_date($appt['appointment_time']) . ' at ' . fmt_time($appt['appointment_time']) . '?') . '"';
        }
        $html .= '>' . e(status_action_label($role, $st)) . '</button>';
    }
    return $html . '</form>';
}

/** Shared handler for the status POST (appointments list + detail page). Returns nothing; sets a flash. */
function handle_status_post(array $user): void
{
    if (!csrf_verify()) {
        flash('error', 'Security check failed. Please try again.');
        return;
    }
    $id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    $appt   = $id ? getAppointmentById($id) : null;

    if (!$appt || !can_access_appointment($user, $appt)) {
        flash('error', 'Appointment not found.');
    } elseif (!in_array($status, allowed_status_transitions($user['role'], $appt['status']), true)) {
        flash('error', 'You cannot change this appointment to that status.');
    } elseif ($appt['status'] === 'cancelled' && appointmentWouldOverlap($appt)) {
        flash('error', 'This booking cannot be reopened because the time is no longer free for that barber.');
    } else {
        try {
            $r = updateAppointmentStatus($id, $status);
            if ($r === 'changed')      { flash('success', 'Appointment #' . $id . ' is now ' . $status . '.'); }
            elseif ($r === 'unchanged') { flash('info', 'No changes were made.'); }
            else                        { flash('error', 'Appointment not found.'); }
        } catch (PDOException $ex) {
            error_log('[status] ' . $ex->getMessage());
            flash('error', 'The status could not be changed. Please try again.');
        }
    }
}

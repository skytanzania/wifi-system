<?php
/**
 * ============================================================================
 *  SKYTANZA WIFI — ADMIN PANEL (admin.php) · v1.3 (for index.php v6.10.0)
 *  A separate administrator panel for the whole SkyTanza WiFi system.
 *
 *  • Upload admin.php into the SAME folder as index.php (v6.10.0 or newer) and open  https://your-site/admin.php
 *  • v1.3 — follows index.php v6.8.1 → v6.10.0: voucher earnings are cash in the seller's shop (counted, never withdrawable —
 *    only Sonic Pesa money is the withdrawable balance), EAP245 / EAP110-Outdoor router models, search + pagination engine,
 *    pay per WiFi name (SSID): switch in Settings, WiFi name of every voucher / payment / client shown and searchable.
 *  • v1.3.1 — FIX "nothing is saved, the page only reloads": hosts that rewrite /admin.php → /admin answered every form with
 *    "301 Moved Permanently"; the browser then repeated the request as GET and the form data was lost. Forms, links and
 *    redirects now use the exact address the browser is on (/admin or /admin.php), and the browser also posts every form to
 *    its current address, so saves reach the database on every host.
 *  • Uses the same database, config.local.php, login session and engine (payments, vouchers, RADIUS, Omada) as index.php —
 *    nothing is duplicated, so every action here behaves exactly like the same action in index.php.
 *  • Only accounts with user type "admin" can sign in. Every change is written to the activity log.
 *
 *  Manages: users (admins / sellers / customers) · sellers performance · portal clients (paying phones) · routers · Omada
 *  controllers · packages · vouchers (+ print) · live sessions · blocked devices · portal payments (orders) · transactions ·
 *  withdrawals / payouts · notifications · router models · logs · platform settings · Sonic Pesa · system tools & backup.
 *
 *  • v1.4 — for index.php v7.3.3 (SKY WIFI TANZANIA):
 *      - Routers: router TYPE (TP-Link Omada · Ruijie / Reyee · MikroTik coming soon) shown and filterable; Ruijie routers get
 *        "Ruijie Cloud sync" + Ruijie connection checks instead of the Omada setup; "Sync status" updates Omada AND Ruijie Cloud;
 *        "Add router" opens the website's type → model → router form; serial number (S/N) editable.
 *      - Ruijie Cloud page: Open API App ID + Secret, region, connection route, default captive portal login template, test,
 *        sync, every Ruijie router of the platform and the Ruijie Cloud device list (status, IP, firmware, project, clients).
 *      - Portal visitors page (side menu): unique visitors by phone MAC, today / 7 / 30 days, visits, on the portal now, visitors
 *        who paid, 14-day chart, per router, per seller, searchable list, CSV export, live refresh every 30 s.
 *      - Router models grouped by type; Sonic Pesa keys come from config.local.php (no built-in key in index.php any more).
 *  • v1.4.1 — for index.php v7.4.0: TOTAL PLATFORM EARNINGS now include the monthly VOUCHER COMMISSION that sellers pay on
 *    their voucher (cash) sales. Shown separately everywhere: dashboard hero, Platform earnings cards, split bar, 12-month chart,
 *    latest earnings feed, earnings by seller, month-by-month table and the earnings CSV. "On the way" also counts unpaid /
 *    overdue commission invoices, with locked seller accounts and a link to the website's Commissions page.
 *  • v1.5 — for index.php v7.5.0 (commission on EVERY used voucher):
 *      - New page Finance → Voucher commission: charged today / this month, balance to collect (not invoiced + unpaid invoices),
 *        overdue, locked sellers, collected; 30-day chart (new vouchers vs earlier vouchers); every charged voucher (code, seller,
 *        used, price, %, commission, status, invoice) and every invoice (monthly or "Pay now") with search, filters, CSV export.
 *      - Settings (on / off, %, grace days, minimum invoice), special rate per seller, "Charge earlier vouchers now", "Create
 *        invoices now", "Check locks + payments now"; invoices: mark paid (cash), extend +7 days, waive — same engine as index.php.
 *      - Platform earnings: voucher commission charged per period shown next to the commission paid; "On the way" also counts the
 *        commission balance not invoiced yet. Sellers list + seller page: commission balance, rate and lock status.
 *      - Works with index.php v7.3+; the voucher-commission parts appear once index.php v7.5.0 is uploaded.
 *  • v1.6 — for index.php v7.6.0: the voucher commission is counted in PLATFORM EARNINGS the moment it is charged (the voucher is
 *    used) — the same moment it is deducted from the seller's voucher sales on the website dashboard — not only when the seller pays
 *    it. Totals therefore match the "Platform earnings" row of the website's admin dashboard. Collected / still to collect are shown
 *    beside it (cards, strip, CSV); "On the way" = waiting withdrawal fees only (voucher commission is already counted).
 *  • v1.7 — for index.php v7.7 → v7.8.1 (SKY WIFI TANZANIA):
 *      - Dashboard: "Earnings & statistics — all sellers" for THIS MONTH, LAST MONTH and ALL TIME (sales, mobile money, vouchers,
 *        commission, sellers' earnings, platform earnings, payments, vouchers used / generated, sessions, devices, data, hours,
 *        vouchers compensated after router outages) + change vs last month.
 *      - Network → Router outages: every outage (offline now / compensated), downtime and minutes given back this month, filters,
 *        "Close + compensate now"; the open-outage count is shown in the side menu.
 *      - System → Privacy policy: who accepted the current version (filter), edit / restore the text, "ask everyone again".
 *        User page shows whether the seller accepted it.
 *      - Settings: anti-sharing (one phone online per voucher), QR type on printed vouchers (WiFi QR + login QR), router outage
 *        compensation (on / off, minimum minutes, maximum hours), Omada pre-authentication IP ranges + "apply to all routers now".
 *      - Printed vouchers get the same QR codes as the website (1 · WiFi scanner joins the WiFi, 2 · login QR connects
 *        automatically); pages are sent gzip-compressed. Every new part shows a notice instead of an error on an older index.php.
 *  • v1.7.1 — side menu → Website → "SMS & Email" opens the SMS / e-mail page of index.php v8.0 (NEXT SMS, SMS credits, PHPMailer).
 *  • v1.7.2 — every message (saved, errors, warnings) appears as a POP-UP, like index.php v8.1.
 *  • v1.8 — Vouchers → "Delete expired vouchers": removes every expired voucher of the whole system (or one seller), optionally
 *    also "data used up" ones and only those ended more than N days ago; vouchers whose time is over are marked expired first,
 *    vouchers with a live session are never touched, a CSV copy can be downloaded first, type DELETE to confirm, done in batches.
 *  • v1.9 — CUDY routers (index.php v8.3): Routers shows the type "Cudy" (badge, filter tab, count); a Cudy router gets
 *    "Cudy checks" (RADIUS server, RADIUS secret, portal redirect, router login page, RADIUS logins / accounting) and its
 *    "Cudy settings sheet" instead of any Omada setup; Omada sync never touches Cudy routers. Works with older index.php too
 *    (the Cudy parts simply stay hidden).
 *  • v1.10 — MANUAL ACCOUNT LOCK (index.php v8.6): Users list + user page get a Lock / Unlock button (reason shown to the seller,
 *    "also stop the hotspot" = portal suspended, RADIUS refused, users online disconnected), a "Locked" badge and a "Locked" filter.
 *    The lock stays until Unlock and is separate from Suspend (which blocks the login) and from the commission lock.
 *  • v1.11 — (index.php v8.7) lock option "Unlock automatically when the voucher commission is paid": the locked seller pays the
 *    outstanding commission with Sonic Pesa on the "Account locked" page and is reactivated automatically. The lock card shows what
 *    the seller owes; the quick lock in the list turns the option on when the seller owes commission.
 *  • v1.12 — (index.php v9.1) links to the new Access Point Map and Reports (sidebar), a "Report" button on every seller page and
 *    in every router's menu, and the router's map position.
 *  • v1.15 — follows index.php v9.7: "PDF" report buttons (seller page + router menu) download the new PDF report.
 *  • v1.14 — the full loader shows only when signing in (sign-in form + first page after it); every other page uses the thin
 *            line loader fixed at the top (index.php v9.5+).
 *  • v1.13 — the same modern page loader as the dashboard (index.php v9.4+), shown while a page opens or a form is sent.
 * ============================================================================
 */
define('SKY_ADMIN_PANEL', '1.30');   // v1.30 — COMMAND CENTER: KPI tiles with sparklines + trends, revenue chart (30 d / 90 d / 12 m), buying hours heatmap, mobile networks, top sellers & access points, month forecast, system health — all live · v1.29   // v1.29 — total completed purchases of the whole system (today / month / overall / every month) + live dashboard without refresh ·   // v1.28 — expiry SMS minutes (smart selling) · v1.27 — commission billing cycle (month end) · v1.26 — Restore access points (deleted copies + APs live in Omada); delete keeps a copy · v1.25 — Speed check on System; faster earnings / dashboard queries (index.php v9.35) · v1.24 — TV devices: open the internet for a TV now (index.php v9.27) · v1.23 — MikroTik routers are not counted as access points (index.php v9.26) · v1.22 — Admin free vouchers (index.php v9.25) · v1.21 — TV devices page + TV / Happy New Year switches in Settings (index.php v9.24) · v1.20 — Load balance page (Sonic Pesa top-up) · v1.19 — Firebase push settings (index.php v9.22) · v1.18 — withdrawal fees set by the administrator (index.php v9.21) · v1.16 — staff roles (index.php v9.15)

$__idx = __DIR__ . '/index.php';
if (!is_file($__idx) || strpos((string)file_get_contents($__idx), "defined('SKY_ADMIN_PANEL')") === false) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin panel</title>'
       . '<div style="font-family:system-ui,Arial,sans-serif;max-width:620px;margin:40px auto;padding:24px;border:1px solid #ccc;border-radius:14px;line-height:1.5">'
       . '<h2 style="margin-top:0">Admin panel needs the new index.php</h2><p>Upload <b>index.php v6.10.0</b> (or newer) into the same folder as admin.php, then reload this page.</p></div>';
    exit;
}
require $__idx;   // engine: config, database, upgrades, classes, helpers (routing of index.php is skipped)
unset($__idx);
if (!function_exists('ssidLockOn') || !function_exists('pageInit') || !class_exists('RuijieCloud') || !class_exists('PortalVisitors')) {   // v1.4: needs index.php v7.3.0+ (Ruijie, portal visitors)
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin panel</title>'
       . '<div style="font-family:system-ui,Arial,sans-serif;max-width:620px;margin:40px auto;padding:24px;border:1px solid #ccc;border-radius:14px;line-height:1.5">'
       . '<h2 style="margin-top:0">Admin panel needs the new index.php</h2><p>This admin.php (v1.4) works with <b>index.php v7.3.0</b> or newer (Ruijie access points, captive portal visitors). Upload the new index.php into the same folder, then reload this page.</p></div>';
    exit;
}

// ============================================================
// ADMIN HELPERS (prefix a_ — never clash with index.php)
// ============================================================
/**
 * v1.3.1 — the address the browser uses for this panel. Hosts that rewrite /admin.php → /admin answer a POST to "admin.php"
 * with a 301 redirect and the browser repeats it as GET (form data lost = "nothing saved"). selfPath() of the engine keeps
 * the form the browser already uses (/admin, /admin.php or the folder), so no redirect happens.
 */
function a_self(): string {
    if (function_exists('selfPath')) { $p = selfPath(); if ($p !== '') return $p; }
    $s = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'admin.php'));
    return $s !== '' ? $s : 'admin.php';
}
function a_url(array $q = []): string { $q = array_filter($q, fn($v) => $v !== null && $v !== ''); return a_self() . ($q ? '?' . http_build_query($q) : ''); }
function a_flash(string $type, string $msg): void { $_SESSION['adm_flash'][] = [$type, $msg]; }
function a_go(string $qs = '', string $type = '', string $msg = ''): void {
    if ($msg !== '') a_flash($type, $msg);
    while (ob_get_level() > 0) ob_end_clean();
    $qs = (string)$qs;
    $u = a_self() . ($qs === '' ? '' : ($qs[0] === '?' ? $qs : '?' . $qs));
    if (!headers_sent()) { header('Cache-Control: no-store'); header('Location: ' . $u, true, 303); }
    echo '<!DOCTYPE html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=' . h($u) . '"><a href="' . h($u) . '">Continue</a>';
    exit;
}
/** Return target sent by the form (only "?..." on this page is accepted). */
function a_ret(string $fallback = '?p=dashboard'): string {
    $r = (string)($_POST['ret'] ?? '');
    return preg_match('#^\?[A-Za-z0-9_\-=&%.+:@,\[\]~]*$#', $r) ? $r : $fallback;
}
function a_back(string $type = '', string $msg = '', string $fallback = '?p=dashboard'): void { a_go(a_ret($fallback), $type, $msg); }
function a_retField(): string { return '<input type="hidden" name="ret" value="' . h('?' . (string)($_SERVER['QUERY_STRING'] ?? '')) . '">'; }
function a_form(string $act, array $hidden = [], string $confirm = '', string $cls = 'd-inline'): string {
    $o = '<form method="POST" action="' . h(a_self()) . '" class="' . h($cls) . '"' . ($confirm !== '' ? ' data-confirm="' . h($confirm) . '"' : '') . '>' . csrf_field() . a_retField()
       . '<input type="hidden" name="act" value="' . h($act) . '">';
    foreach ($hidden as $k => $v) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return $o;
}
/** One-button form. */
function a_btn(string $act, array $hidden, string $label, string $cls = 'btn-outline-secondary', string $confirm = '', string $title = ''): string {
    return a_form($act, $hidden, $confirm) . '<button class="btn btn-sm ' . h($cls) . '"' . ($title !== '' ? ' title="' . h($title) . '"' : '') . '>' . $label . '</button></form>';
}
/** Read-only queries never break a page: a missing table / column shows an empty list instead of an error. */
function a_rows(string $sql, string $types = '', ...$p): array { try { return rows($sql, $types, ...$p); } catch (Throwable $e) { $GLOBALS['A_QERR'][] = $e->getMessage(); return []; } }
function a_row(string $sql, string $types = '', ...$p): ?array { try { return row($sql, $types, ...$p); } catch (Throwable $e) { $GLOBALS['A_QERR'][] = $e->getMessage(); return null; } }
function a_val(string $sql, string $types = '', ...$p) { try { return val($sql, $types, ...$p); } catch (Throwable $e) { $GLOBALS['A_QERR'][] = $e->getMessage(); return null; } }
function a_has(string $table): bool {
    static $c = [];
    if (!isset($c[$table])) { try { $c[$table] = db()->query("SHOW TABLES LIKE '" . db()->real_escape_string($table) . "'")->num_rows > 0; } catch (Throwable $e) { $c[$table] = false; } }
    return $c[$table];
}
/** v1.5 — index.php v7.5+ with schema v28: commission on every used voucher (hs_voucher_commissions). */
function a_vc(): bool {
    static $r = null;
    if ($r === null) { try { $r = class_exists('VoucherCommission') && method_exists('VoucherCommission', 'v28') && VoucherCommission::v28() && a_has('hs_voucher_commissions'); } catch (Throwable $e) { $r = false; } }
    return $r;
}
/**
 * v1.8 — expired vouchers that may be deleted: status expired (time / validity over) and, when $exhausted, data used up;
 * $days > 0 → only those that ended more than $days days ago. Vouchers with a live session are never touched.
 * Returns [WHERE sql, types, params].
 */
function a_expiredWhere(int $seller, bool $exhausted, int $days): array {
    $w = ["v.status IN ('expired'" . ($exhausted ? ",'exhausted'" : '') . ")",
          "NOT EXISTS (SELECT 1 FROM hs_sessions s WHERE s.voucher_id=v.id AND s.status='active')"];
    $ty = ''; $pa = [];
    if ($seller > 0) { $w[] = 'v.seller_id=?'; $ty .= 'i'; $pa[] = $seller; }
    if ($days > 0) { $w[] = 'COALESCE(v.expires_at, v.valid_until, v.last_seen, v.created_at) < ?'; $ty .= 's'; $pa[] = date('Y-m-d H:i:s', time() - $days * 86400); }
    return [implode(' AND ', $w), $ty, $pa];
}
/** v1.8 — mark vouchers whose time / validity is over as expired first (the same rule as the website's housekeeping). */
function a_refreshExpired(): int {
    $n = run("UPDATE hs_vouchers v SET v.status='expired' WHERE v.status='active' AND v.time_mode='continuous' AND v.expires_at IS NOT NULL AND v.expires_at < NOW()
              AND NOT EXISTS (SELECT 1 FROM hs_sessions s WHERE s.voucher_id=v.id AND s.status='active')");
    return $n + run("UPDATE hs_vouchers SET status='expired' WHERE status IN ('available','sold') AND valid_until IS NOT NULL AND valid_until < NOW()");
}
function a_pct($v): string { return rtrim(rtrim(number_format((float)$v, 2), '0'), '.'); }
function a_dt($s, string $fmt = 'd M Y H:i'): string { if ($s === null || $s === '' || $s === '0000-00-00 00:00:00') return '—'; $t = strtotime((string)$s); return $t ? date($fmt, $t) : h($s); }
function a_ago($s): string {
    if (!$s) return '—';
    $d = time() - (int)strtotime((string)$s);
    if ($d < 0) return 'in ' . fmtSecs(-$d);
    if ($d < 60) return $d . 's ago';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' h ago';
    return floor($d / 86400) . ' d ago';
}
function a_badge(?string $s): string {
    $s = (string)$s;
    $map = ['active' => 'success', 'paid' => 'success', 'completed' => 'success', 'available' => 'info', 'sold' => 'primary', 'done' => 'success', 'success' => 'success',
        'pending' => 'warning', 'processing' => 'warning', 'sent' => 'info', 'taken' => 'info', 'inactive' => 'secondary', 'closed' => 'secondary', 'expired' => 'secondary',
        'exhausted' => 'secondary', 'stale' => 'secondary', 'suspended' => 'danger', 'failed' => 'danger', 'rejected' => 'danger', 'blocked' => 'danger', 'cancelled' => 'dark',
        'refunded' => 'dark', 'admin' => 'danger', 'seller' => 'primary', 'customer' => 'info', 'accept' => 'success', 'reject' => 'danger', 'online' => 'success', 'offline' => 'secondary',
        'connected' => 'success', 'stopped' => 'danger'];
    return '<span class="badge text-bg-' . ($map[strtolower($s)] ?? 'secondary') . '">' . h($s !== '' ? $s : '—') . '</span>';
}
/** v1.4 — one stat card (same look as the dashboard cards). */
function a_card(string $k, string $v, string $s, string $ic, string $href = '', string $vid = ''): string {
    return '<div class="col-6 col-xl-3"><' . ($href ? 'a href="' . h($href) . '" class="text-decoration-none text-reset"' : 'div') . '><div class="card stat h-100"><i class="ic fa-solid fa-' . $ic . '"></i><div class="k">' . $k
        . '</div><div class="v text-body-emphasis"' . ($vid !== '' ? ' id="' . h($vid) . '"' : '') . '>' . $v . '</div><div class="s">' . $s . '</div></div></' . ($href ? 'a' : 'div') . '></div>';
}
/** v1.4 — router type (omada | ruijie | cudy | mikrotik) of a router row / model row. */
function a_rtype(array $d): string { return RouterModels::brandOf(['code' => (string)($d['mcode'] ?? ($d['code'] ?? ''))]); }
/** v1.11 — "unlock when the commission is paid" available? (index.php v8.7+, schema v35) */
function a_lockPayOn(): bool { return a_lockOn() && method_exists('AdminLock', 'v35') && AdminLock::v35(); }
/** v1.11 — outstanding voucher commission of a seller (0 when unknown). */
function a_owed(int $uid): float { try { return a_lockPayOn() ? (float)AdminLock::owed($uid)['total'] : 0.0; } catch (Throwable $e) { return 0.0; } }
/** v1.10 — manual account lock available? (index.php v8.6+, schema v34) */
function a_lockOn(): bool { return class_exists('AdminLock') && AdminLock::ready(); }
/** v1.10 — "Locked" badge of a user row (empty when not locked). */
function a_lockBadge(array $u): string {
    return (int)($u['admin_locked'] ?? 0) === 1 ? ' <span class="badge text-bg-danger" title="' . h('Locked by the administrator' . (!empty($u['admin_lock_reason']) ? ': ' . $u['admin_lock_reason'] : '')) . '"><i class="fa-solid fa-lock me-1"></i>Locked</span>' : '';
}
/** v1.9 — is this router a Cudy router? (false on an index.php older than v8.3) */
function a_isCudy(?array $d): bool { return $d !== null && method_exists('RouterModels', 'isCudy') && class_exists('CudyRouter') && RouterModels::isCudy($d); }
function a_rtypeBadge(string $t): string {
    $m = ['omada' => ['TP-Link Omada', 'primary'], 'ruijie' => ['Ruijie / Reyee', 'info'], 'cudy' => ['Cudy', 'success'], 'mikrotik' => ['MikroTik', 'secondary']][$t] ?? [$t, 'secondary'];
    return '<span class="badge text-bg-' . $m[1] . '">' . h($m[0]) . '</span>';
}
/** v1.4 — SQL: routers of one type (by model code). */
function a_rtypeSql(string $t, string $alias = 'd'): string {
    $in = "SELECT id FROM hs_router_models WHERE code LIKE '" . ($t === 'ruijie' ? 'ruijie' : ($t === 'mikrotik' ? 'mikrotik' : ($t === 'cudy' ? 'cudy' : 'x'))) . "%'";
    if ($t === 'omada') return "($alias.router_model_id IS NULL OR $alias.router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'ruijie%' OR code LIKE 'mikrotik%' OR code LIKE 'cudy%'))";
    return "$alias.router_model_id IN ($in)";
}
function a_int(string $k, int $def = 0): int { return isset($_GET[$k]) && is_numeric($_GET[$k]) ? (int)$_GET[$k] : $def; }
function a_str(string $k, int $max = 100): string { return trim(substr((string)($_GET[$k] ?? ''), 0, $max)); }
function a_in(string $k, int $max = 500): string { return trim(substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)($_POST[$k] ?? '')), 0, $max)); }
function a_like(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }
/** Pagination: returns [offset, html]. */
function a_pager(int $total, int $per = 30): array {
    $pages = max(1, (int)ceil($total / $per));
    $pg = max(1, min($pages, a_int('pg', 1)));
    $html = '';
    if ($pages > 1) {
        $q = $_GET; $mk = function (int $n, string $label, bool $on = false, bool $dis = false) use ($q): string {
            $q['pg'] = $n; return '<li class="page-item' . ($on ? ' active' : '') . ($dis ? ' disabled' : '') . '"><a class="page-link" href="' . h(a_self() . '?' . http_build_query($q)) . '">' . $label . '</a></li>';
        };
        $html = '<nav class="mt-2"><ul class="pagination pagination-sm flex-wrap mb-0">' . $mk(max(1, $pg - 1), '‹', false, $pg <= 1);
        for ($i = max(1, $pg - 3); $i <= min($pages, $pg + 3); $i++) $html .= $mk($i, (string)$i, $i === $pg);
        $html .= $mk(min($pages, $pg + 1), '›', false, $pg >= $pages) . '</ul><div class="small text-secondary mt-1">' . number_format($total) . ' records • page ' . $pg . ' / ' . $pages . '</div></nav>';
    } elseif ($total > 0) $html = '<div class="small text-secondary mt-2">' . number_format($total) . ' records</div>';
    return [($pg - 1) * $per, $html];
}
function a_csv(string $name, array $head, array $data): void {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.\-]/', '_', $name) . '"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, $head);
    foreach ($data as $r) fputcsv($f, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, array_values($r)));
    fclose($f);
    exit;
}
function a_log(string $action, string $desc): void { try { logActivity((int)($_SESSION['user_id'] ?? 0) ?: null, 'adm_' . $action, substr($desc, 0, 1000)); } catch (Throwable $e) {} }
function a_isOnline(array $d): bool {
    $ls = $d['last_seen'] ?? null; $os = $d['omada_status'] ?? null; $oa = $d['omada_status_at'] ?? null;
    return ($ls && strtotime((string)$ls) > time() - 600) || ($os === 'connected' && $oa && strtotime((string)$oa) > time() - 900);
}
function a_sellers(): array { static $s = null; return $s ?? ($s = a_rows("SELECT id, username, full_name, phone, status FROM users WHERE user_type IN ('seller','admin') ORDER BY username")); }
function a_sellerOptions(int $sel = 0, bool $any = true, string $anyLabel = 'All sellers'): string {
    $o = $any ? '<option value="0">' . h($anyLabel) . '</option>' : '';
    foreach (a_sellers() as $s) $o .= '<option value="' . (int)$s['id'] . '"' . ((int)$s['id'] === $sel ? ' selected' : '') . '>' . h($s['username'] . ' — ' . $s['full_name']) . '</option>';
    return $o;
}
/**
 * v1.1 — PLATFORM EARNINGS = what the platform itself keeps. Sonic Pesa's own fees are never counted.
 *   • Sales commission: transactions of type "commission" (platform_commission_percent of every paid sale).
 *   • Withdrawal fees: for every withdrawal that was paid or is being paid (processing / completed), the fee taken from the
 *     seller MINUS the part that goes to Sonic Pesa  →  fee − sonic_pesa_fee. Rejected withdrawals are refunded, so they earn nothing.
 *   • v1.4.1 Voucher commission: the monthly commission sellers PAY on their voucher (cash) sales — index.php v7.4
 *     VoucherCommission writes one "commission" transaction per paid invoice with ref VCHC{invoice id}. It is counted when paid.
 *   • v1.6 (index.php v7.5+): voucher commission is counted when CHARGED — every used voucher (hs_voucher_commissions, not waived),
 *     dated by the day the voucher was used — plus v7.4 invoices paid without per-voucher rows. voucher_paid = what sellers paid.
 * Keys: commission = sales commission (mobile money), voucher_com = voucher commission, all_com = both,
 *       total = sales commission + voucher commission + withdrawal fees.
 * $from / $to: 'Y-m-d H:i:s' (to is exclusive); null = no limit.
 */
function a_earn(?string $from = null, ?string $to = null): array {
    // v1.25 — cached 2 minutes; any new transaction / withdrawal / voucher commission refreshes it at once
    $stamp = (int)a_val("SELECT COALESCE(MAX(id),0) FROM transactions") . '.' . (int)a_val("SELECT COALESCE(MAX(id),0) FROM withdrawals") . '.' . (string)a_val("SELECT COALESCE(MAX(processed_at),'') FROM withdrawals");
    if (a_vc()) $stamp .= '.' . (int)a_val("SELECT COALESCE(MAX(id),0) FROM hs_voucher_commissions");
    $r = skyCache('a_earn|' . $from . '|' . $to . '|' . $stamp, 120, fn() => a_earnNow($from, $to));
    return is_array($r) ? $r : a_earnNow($from, $to);
}
function a_earnNow(?string $from = null, ?string $to = null): array {
    $f = $from ?? '1970-01-01 00:00:00'; $t = $to ?? '2999-12-31 23:59:59';
    $cr = a_row("SELECT COALESCE(SUM(CASE WHEN transaction_ref LIKE 'VCHC%' THEN 0 ELSE amount END),0) sc, COALESCE(SUM(CASE WHEN transaction_ref LIKE 'VCHC%' THEN amount ELSE 0 END),0) vc,
                        COALESCE(SUM(CASE WHEN transaction_ref LIKE 'VCHC%' THEN 1 ELSE 0 END),0) vn
                 FROM transactions WHERE type='commission' AND status='completed' AND completed_at >= ? AND completed_at < ?", 'ss', $f, $t) ?: [];
    $com = (float)($cr['sc'] ?? 0); $vcom = round((float)($cr['vc'] ?? 0), 2);   // v1.4.1: sales commission / voucher commission
    $vGross = (float)a_val("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='purchase' AND payment_method='voucher' AND status='completed' AND completed_at >= ? AND completed_at < ?", 'ss', $f, $t);
    $w = a_row("SELECT COALESCE(SUM(GREATEST(fee - COALESCE(sonic_pesa_fee,0), 0)),0) wf, COALESCE(SUM(COALESCE(sonic_pesa_fee,0)),0) sf, COUNT(*) n
                FROM withdrawals WHERE status IN ('processing','completed') AND COALESCE(processed_at, created_at) >= ? AND COALESCE(processed_at, created_at) < ?", 'ss', $f, $t) ?: [];
    $gross = (float)a_val("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='purchase' AND status='completed' AND completed_at >= ? AND completed_at < ?", 'ss', $f, $t);
    $wf = round((float)($w['wf'] ?? 0), 2);
    $vPaid = $vcom; $vMode = 'paid'; $vch = [];
    if (a_vc()) {   // v1.6 — counted when charged (voucher used), like the website dashboard (index.php v7.6)
        $vch = a_row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a FROM hs_voucher_commissions WHERE status<>'waived' AND COALESCE(used_at, accrued_at) >= ? AND COALESCE(used_at, accrued_at) < ?", 'ss', $f, $t) ?: [];
        $leg = (float)a_val("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.type='commission' AND t.status='completed' AND t.transaction_ref LIKE 'VCHC%'
                             AND t.completed_at >= ? AND t.completed_at < ?
                             AND NOT EXISTS (SELECT 1 FROM hs_voucher_commissions c WHERE c.invoice_id IS NOT NULL AND CONCAT('VCHC', c.invoice_id)=t.transaction_ref)", 'ss', $f, $t);
        $vcom = round((float)($vch['a'] ?? 0) + $leg, 2); $vMode = 'charged';
    }
    return ['commission' => round($com, 2), 'voucher_com' => $vcom, 'voucher_n' => (int)($cr['vn'] ?? 0), 'all_com' => round($com + $vcom, 2), 'voucher_gross' => round($vGross, 2),
            'voucher_paid' => $vPaid, 'voucher_mode' => $vMode,
            'voucher_charged' => round((float)($vch['a'] ?? 0), 2), 'voucher_charged_n' => (int)($vch['n'] ?? 0),
            'wd_fees' => $wf, 'sonic' => round((float)($w['sf'] ?? 0), 2), 'wd_n' => (int)($w['n'] ?? 0), 'gross' => round($gross, 2), 'total' => round($com + $vcom + $wf, 2)];
}
/** Withdrawal fees that will be earned once the waiting (pending) withdrawals are paid. */
function a_earnPending(): array {
    $r = a_row("SELECT COALESCE(SUM(GREATEST(fee - COALESCE(sonic_pesa_fee,0), 0)),0) wf, COUNT(*) n FROM withdrawals WHERE status='pending'") ?: [];
    // v1.4.1: voucher commission invoices that sellers still have to pay (unpaid + overdue)
    $v = a_has('hs_commission_invoices') ? (a_row("SELECT COALESCE(SUM(amount),0) a, COUNT(*) n, COALESCE(SUM(status='overdue'),0) o, COALESCE(SUM(CASE WHEN status='overdue' THEN amount ELSE 0 END),0) oa
                                                   FROM hs_commission_invoices WHERE status IN ('unpaid','overdue')") ?: []) : [];
    $locked = 0; try { $locked = (int)a_val("SELECT COUNT(*) FROM users WHERE billing_locked=1"); } catch (Throwable $e) {}
    $wf = round((float)($r['wf'] ?? 0), 2); $vd = round((float)($v['a'] ?? 0), 2);
    $vo = a_vc() ? (a_row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a FROM hs_voucher_commissions WHERE status='open'") ?: []) : [];   // v1.5: charged, not invoiced yet
    $voa = round((float)($vo['a'] ?? 0), 2);
    return ['wd_fees' => $wf, 'n' => (int)($r['n'] ?? 0), 'vc_due' => $vd, 'vc_n' => (int)($v['n'] ?? 0), 'vc_overdue' => (int)($v['o'] ?? 0),
            'vc_overdue_amt' => round((float)($v['oa'] ?? 0), 2), 'locked' => $locked, 'vc_open' => $voa, 'vc_open_n' => (int)($vo['n'] ?? 0),
            'vc_collect' => round($vd + $voa, 2), 'total' => a_vc() ? $wf : round($wf + $vd + $voa, 2)];   // v1.6: charged voucher commission is already in the earnings
}
/** Period filter → [from, to (exclusive), label]. */
function a_period(string $p, string $from = '', string $to = ''): array {
    $d = fn(string $rel) => date('Y-m-d', strtotime($rel)) . ' 00:00:00';
    switch ($p) {
        case 'today':      return [$d('today'), $d('tomorrow'), 'Today'];
        case 'yesterday':  return [$d('yesterday'), $d('today'), 'Yesterday'];
        case '7d':         return [$d('-6 days'), $d('tomorrow'), 'Last 7 days'];
        case '30d':        return [$d('-29 days'), $d('tomorrow'), 'Last 30 days'];
        case 'month':      return [date('Y-m-01 00:00:00'), date('Y-m-01 00:00:00', strtotime('first day of next month')), date('F Y')];
        case 'last_month': return [date('Y-m-01 00:00:00', strtotime('first day of last month')), date('Y-m-01 00:00:00'), date('F Y', strtotime('first day of last month'))];
        case 'year':       return [date('Y') . '-01-01 00:00:00', ((int)date('Y') + 1) . '-01-01 00:00:00', 'Year ' . date('Y')];
        case 'custom':
            $okF = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && strtotime($from); $okT = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) && strtotime($to);
            if ($okF || $okT) {
                $f = $okF ? $from : '1970-01-01'; $t = $okT ? $to : date('Y-m-d');
                if (strtotime($f) > strtotime($t)) [$f, $t] = [$t, $f];
                return [$f . ' 00:00:00', date('Y-m-d', strtotime($t . ' +1 day')) . ' 00:00:00', date('d M Y', strtotime($f)) . ' – ' . date('d M Y', strtotime($t))];
            }
            return [null, null, 'All time'];
        default:           return [null, null, 'All time'];
    }
}
/** Percentage change badge (this vs previous). */
function a_delta(float $now, float $prev): string {
    if ($prev <= 0) return $now > 0 ? '<span class="delta up"><i class="fa-solid fa-arrow-trend-up"></i> new</span>' : '';
    $pct = ($now - $prev) / $prev * 100;
    return '<span class="delta ' . ($pct >= 0 ? 'up' : 'down') . '"><i class="fa-solid fa-arrow-trend-' . ($pct >= 0 ? 'up' : 'down') . '"></i> ' . ($pct >= 0 ? '+' : '') . number_format($pct, abs($pct) < 10 ? 1 : 0) . '%</span>';
}
function a_opts(array $map, string $sel = '', string $any = ''): string {
    $o = $any !== '' ? '<option value="">' . h($any) . '</option>' : '';
    foreach ($map as $k => $v) $o .= '<option value="' . h($k) . '"' . ((string)$k === $sel ? ' selected' : '') . '>' . h($v) . '</option>';
    return $o;
}
function a_userLink($id, $name): string { return $id ? '<a href="' . h(a_url(['p' => 'user', 'id' => (int)$id])) . '">' . h($name ?: ('#' . $id)) . '</a>' : '—'; }
function a_mins(int $m): string {
    if ($m <= 0) return '0';
    if ($m % 1440 === 0) return ($m / 1440) . ' day' . ($m === 1440 ? '' : 's');
    if ($m % 60 === 0) return ($m / 60) . ' h';
    return $m . ' min';
}
function a_json($v): string { return h((string)json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT)); }
function a_sealedKeys(): array { return ['sonic_api_key', 'sonic_api_secret', 'omada_default_client_secret']; }
function a_isSecretKey(string $k): bool { return in_array($k, a_sealedKeys(), true) || (bool)preg_match('/(secret|password|token|api_key|private)/i', $k); }
function a_setAdminSession(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id']; $_SESSION['username'] = $u['username']; $_SESSION['user_type'] = $u['user_type'];
    $_SESSION['full_name'] = $u['full_name']; $_SESSION['logged_in'] = true; $_SESSION['login_time'] = time();
    $_SESSION['sky_welcome_loader'] = 1;   // v1.14 — the full loader greets the user on the first page after signing in
}
function a_signOut(): void {
    if (isset($_SESSION['user_id'])) { try { logActivity((int)$_SESSION['user_id'], 'logout', 'Admin panel sign-out'); } catch (Throwable $e) {} }
    foreach (['user_id', 'username', 'user_type', 'full_name', 'logged_in', 'login_time', 'adm_return'] as $k) unset($_SESSION[$k]);
    session_regenerate_id(true);
}

// ============================================================
// ADMIN SESSION
// ============================================================
if (session_status() !== PHP_SESSION_ACTIVE) { session_name('SKYWIFI'); session_start(); }
$isPostA = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$act = $isPostA ? (string)($_POST['act'] ?? '') : '';
$pg = preg_replace('/[^a-z_]/', '', (string)($_GET['p'] ?? 'dashboard')) ?: 'dashboard';
$me = null;
if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) {
    $me = a_row("SELECT * FROM users WHERE id=?", 'i', (int)$_SESSION['user_id']);
    if ($me && time() - (int)($_SESSION['login_time'] ?? 0) > SESSION_TIMEOUT && $me['user_type'] === 'admin') { a_signOut(); $me = null; a_flash('warning', 'Session expired — sign in again.'); }
}
$isAdm = $me && $me['user_type'] === 'admin' && $me['status'] === 'active';
if ($isAdm) $_SESSION['login_time'] = time();
$uidA = $isAdm ? (int)$me['id'] : 0;
// v1.16 — staff roles (index.php v9.15): super admin · admin · moderator · agent. Admins, moderators and agents see and change only
// what the super admin allowed them, and only the super admin sees the overall platform earnings and manages administrator accounts.
$aRoles = $isAdm && class_exists('Roles') && Roles::ready();
$aSuper = !$aRoles || Roles::isSuper();
$aSeeEarn = !$aRoles || Roles::seesPlatformEarnings();
/** admin.php page → permission (null = every staff member). */
function a_pagePerm(string $p): ?string {
    $m = ['dashboard' => null, 'search' => null, 'profile' => null, 'users' => 'sellers', 'user' => 'sellers', 'sellers' => 'sellers', 'clients' => 'payments', 'client' => 'payments',
          'routers' => 'routers', 'restore_aps' => 'routers', 'sessions' => 'vouchers', 'visitors' => 'reports', 'blocked' => 'vouchers', 'outages' => 'routers', 'controllers' => 'settings', 'ruijie' => 'settings',
          'models' => 'routers', 'packages' => 'vouchers', 'vouchers' => 'vouchers', 'orders' => 'payments', 'order' => 'payments', 'earnings' => 'platform_earnings',
          'transactions' => 'payments', 'withdrawals' => 'payments', 'loadbalance' => 'payments', 'tv' => 'vouchers', 'freevouchers' => 'vouchers', 'commissions' => 'commissions', 'notifications' => 'messaging', 'logs' => 'settings',
          'settings' => 'settings', 'privacy' => 'settings', 'system' => 'settings'];
    return array_key_exists($p, $m) ? $m[$p] : 'settings';
}
// ---------------- v1.29 — TOTAL PURCHASES (completed) of the whole system + LIVE DASHBOARD ----------------
/** Stamp that changes with every new / changed sale, payment, withdrawal or session — cached values are rebuilt only then. */
function a_liveStamp(): string {
    return (int)a_val("SELECT COALESCE(MAX(id),0) FROM transactions") . '.' . (string)a_val("SELECT COALESCE(MAX(completed_at),'') FROM transactions WHERE type='purchase'")
         . '.' . (int)a_val("SELECT COALESCE(MAX(id),0) FROM hs_orders") . '.' . (int)a_val("SELECT COALESCE(MAX(id),0) FROM withdrawals");
}
/** Completed purchases (all sellers) between two times: n, mobile money, vouchers, total. */
function a_purch(?string $from = null, ?string $to = null, string $stamp = ''): array {
    $calc = function () use ($from, $to): array {
        $r = a_row("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN COALESCE(payment_method,'')<>'voucher' THEN amount ELSE 0 END),0) mm,
                           COALESCE(SUM(CASE WHEN payment_method='voucher' THEN amount ELSE 0 END),0) vc, COALESCE(SUM(amount),0) tot,
                           COALESCE(SUM(CASE WHEN COALESCE(payment_method,'')<>'voucher' THEN 1 ELSE 0 END),0) mn
                    FROM transactions WHERE type='purchase' AND status='completed' AND completed_at >= ? AND completed_at < ?", 'ss',
                    $from ?? '1970-01-01 00:00:00', $to ?? '2999-12-31 23:59:59') ?: [];
        return ['n' => (int)($r['n'] ?? 0), 'mn' => (int)($r['mn'] ?? 0), 'mm' => (float)($r['mm'] ?? 0), 'vc' => (float)($r['vc'] ?? 0), 'tot' => (float)($r['tot'] ?? 0)];
    };
    if ($stamp === '' || !function_exists('skyCache')) return $calc();
    $r = skyCache('a_purch|' . $from . '|' . $to . '|' . $stamp, 300, $calc);
    return is_array($r) ? $r : $calc();
}
/** Completed purchases of every month (newest first): [Y-m => [n, mm, vc, tot, com]]. */
function a_purchMonths(): array {
    $o = [];
    foreach (a_rows("SELECT DATE_FORMAT(completed_at,'%Y-%m') m, COUNT(*) n, COALESCE(SUM(CASE WHEN COALESCE(payment_method,'')<>'voucher' THEN amount ELSE 0 END),0) mm,
                            COALESCE(SUM(CASE WHEN payment_method='voucher' THEN amount ELSE 0 END),0) vc, COALESCE(SUM(amount),0) tot
                     FROM transactions WHERE type='purchase' AND status='completed' AND completed_at IS NOT NULL GROUP BY m ORDER BY m DESC") as $r)
        if (preg_match('/^\d{4}-\d{2}$/', (string)$r['m'])) $o[(string)$r['m']] = ['n' => (int)$r['n'], 'mm' => (float)$r['mm'], 'vc' => (float)$r['vc'], 'tot' => (float)$r['tot'], 'com' => 0.0];
    foreach (a_rows("SELECT DATE_FORMAT(completed_at,'%Y-%m') m, COALESCE(SUM(amount),0) s FROM transactions WHERE type='commission' AND status='completed' AND completed_at IS NOT NULL GROUP BY m") as $r)
        if (isset($o[(string)$r['m']])) $o[(string)$r['m']]['com'] = (float)$r['s'];
    return $o;
}
/** Everything the dashboard shows that changes — formatted, keyed by the page element (data-live="…"). */
function a_dashLive(bool $seeEarn): array {
    $stamp = a_liveStamp();
    $pT = a_purch(date('Y-m-d 00:00:00'), null, $stamp); $pM = a_purch(date('Y-m-01 00:00:00'), null, $stamp);
    $pL = a_purch(date('Y-m-01 00:00:00', strtotime('first day of last month')), date('Y-m-01 00:00:00'), $stamp); $pA = a_purch(null, null, $stamp);
    $sub = fn(array $p) => number_format($p['n']) . ' purchase(s) · mobile ' . money($p['mm']) . ' · vouchers ' . money($p['vc']);
    $L = [
        'p_today' => money($pT['tot']), 'p_today_s' => $sub($pT), 'p_month' => money($pM['tot']), 'p_month_s' => $sub($pM) . ' · ' . strip_tags(a_delta($pM['tot'], $pL['tot']) ?: 'vs last month'),
        'p_last' => money($pL['tot']), 'p_last_s' => $sub($pL), 'p_all' => money($pA['tot']), 'p_all_s' => $sub($pA),
        'pm_n' => number_format($pM['n']), 'pm_mm' => money($pM['mm']), 'pm_vc' => money($pM['vc']), 'pm_tot' => '<b>' . money($pM['tot']) . '</b>',
        'pa_n' => '<b>' . number_format($pA['n']) . '</b>', 'pa_mm' => '<b>' . money($pA['mm']) . '</b>', 'pa_vc' => '<b>' . money($pA['vc']) . '</b>', 'pa_tot' => '<b>' . money($pA['tot']) . '</b>',
    ];
    $paid = (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status='paid' AND paid_at >= CURDATE() AND paid_at < CURDATE() + INTERVAL 1 DAY");
    $pend = (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status='pending' AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    $fail = (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status IN ('failed','expired') AND created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY");
    $L['paid_today'] = number_format($paid); $L['paid_today_s'] = $pend . ' waiting • ' . $fail . ' failed/expired today';
    $wdN = (int)a_val("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending','processing')");
    $L['wd_n'] = number_format($wdN); $L['wd_sum'] = money((float)a_val("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status IN ('pending','processing')"));
    $nm = "(router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))";
    $L['aps'] = (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE $nm AND last_seen > DATE_SUB(NOW(), INTERVAL 10 MINUTE)") . ' / ' . (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE $nm");
    $L['live'] = number_format((int)a_val("SELECT COUNT(*) FROM hs_sessions WHERE status='active'"));
    $L['vouchers_s'] = number_format((int)a_val("SELECT COUNT(*) FROM hs_vouchers WHERE status IN ('available','sold')")) . ' vouchers unused • ' . number_format((int)a_val("SELECT COUNT(*) FROM hs_vouchers WHERE status='active'")) . ' in use';
    $L['clients'] = number_format((int)a_val("SELECT COUNT(DISTINCT phone) FROM hs_orders WHERE status='paid' AND phone IS NOT NULL AND phone<>''"));
    $L['clients_s'] = (int)a_val("SELECT COUNT(DISTINCT phone) FROM hs_orders WHERE status='paid' AND paid_at >= CURDATE() AND paid_at < CURDATE() + INTERVAL 1 DAY") . ' paid today';
    if ($seeEarn) {
        [$a1, $a2] = a_period('today'); $et = a_earn($a1, $a2); [$a1, $a2] = a_period('month'); $em = a_earn($a1, $a2); $ea = a_earn();
        $L['pe_all'] = '<small>' . h(CURRENCY) . '</small>' . number_format($ea['total'], 0); $L['pe_today'] = money($et['total']); $L['pe_month'] = money($em['total']);
        $L['pe_today_s'] = 'from ' . money($et['gross']) . ' sales';
    }
    // latest portal payments (table body)
    $rows = '';
    foreach (a_rows("SELECT o.*, u.username FROM hs_orders o LEFT JOIN users u ON u.id=o.seller_id ORDER BY o.id DESC LIMIT 10") as $o)
        $rows .= '<tr data-id="' . (int)$o['id'] . '"><td class="ps-3"><a class="mono" href="' . h(a_url(['p' => 'order', 'id' => $o['id']])) . '">' . h($o['order_ref']) . '</a><div class="small mut">' . a_ago($o['created_at']) . '</div></td><td>' . a_userLink($o['seller_id'], $o['username']) . '</td>'
               . '<td class="mono"><a href="' . h(a_url(['p' => 'client', 'phone' => $o['phone']])) . '">' . h($o['phone']) . '</a></td><td>' . money($o['amount']) . '</td><td>' . a_badge($o['status']) . '</td></tr>';
    $L['pay_rows'] = $rows;
    $last = a_row("SELECT t.id, t.amount, t.payment_method, u.username FROM transactions t LEFT JOIN users u ON u.id=t.seller_id WHERE t.type='purchase' AND t.status='completed' ORDER BY t.id DESC LIMIT 1") ?: [];
    return ['v' => $L, 'last' => ['id' => (int)($last['id'] ?? 0), 'text' => $last ? money($last['amount']) . ' · ' . ($last['username'] ?: 'seller') . ' · ' . (($last['payment_method'] ?? '') === 'voucher' ? 'voucher' : 'mobile money') : ''], 'at' => date('H:i:s')];
}
// ---------------- v1.30 — COMMAND CENTER: charts, trends and company insights (data) ----------------
/** Tanzanian mobile network of a phone number (prefix after 0 / 255). */
function a_netOf(string $p): string {
    static $m = ['74' => 'Vodacom M-Pesa', '75' => 'Vodacom M-Pesa', '76' => 'Vodacom M-Pesa', '65' => 'Mixx by Yas', '67' => 'Mixx by Yas', '71' => 'Mixx by Yas', '77' => 'Mixx by Yas',
                 '68' => 'Airtel Money', '69' => 'Airtel Money', '78' => 'Airtel Money', '61' => 'HaloPesa', '62' => 'HaloPesa', '73' => 'TTCL T-Pesa'];
    return $m[$p] ?? 'Other';
}
/** Everything the charts need. $range: 30d | 90d | 12m. Cached until a new sale arrives (or 60 s). */
function a_charts(string $range, bool $seeEarn): array {
    $range = in_array($range, ['30d', '90d', '12m'], true) ? $range : '30d';
    $calc = function () use ($range, $seeEarn): array {
        $P = "type='purchase' AND status='completed'";
        $MM = "COALESCE(SUM(CASE WHEN COALESCE(payment_method,'')<>'voucher' THEN amount ELSE 0 END),0)"; $VC = "COALESCE(SUM(CASE WHEN payment_method='voucher' THEN amount ELSE 0 END),0)";
        // 1) revenue trend
        $labels = []; $mm = []; $vc = []; $n = [];
        if ($range === '12m') {
            $from = date('Y-m-01 00:00:00', strtotime('first day of -11 months'));
            $by = []; foreach (a_rows("SELECT DATE_FORMAT(completed_at,'%Y-%m') k, $MM mm, $VC vc, COUNT(*) n FROM transactions WHERE $P AND completed_at >= ? GROUP BY k", 's', $from) as $r) $by[$r['k']] = $r;
            for ($i = 11; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i months")); $labels[] = date('M Y', strtotime($k . '-01')); $mm[] = (float)($by[$k]['mm'] ?? 0); $vc[] = (float)($by[$k]['vc'] ?? 0); $n[] = (int)($by[$k]['n'] ?? 0); }
        } else {
            $days = $range === '90d' ? 90 : 30; $from = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
            $by = []; foreach (a_rows("SELECT DATE(completed_at) k, $MM mm, $VC vc, COUNT(*) n FROM transactions WHERE $P AND completed_at >= ? GROUP BY k", 's', $from) as $r) $by[$r['k']] = $r;
            for ($i = $days - 1; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i days")); $labels[] = date('d M', strtotime($k)); $mm[] = (float)($by[$k]['mm'] ?? 0); $vc[] = (float)($by[$k]['vc'] ?? 0); $n[] = (int)($by[$k]['n'] ?? 0); }
        }
        $tot = array_map(fn($a, $b) => $a + $b, $mm, $vc);
        $avg = []; foreach ($tot as $i => $v) { $w = array_slice($tot, max(0, $i - ($range === '12m' ? 2 : 6)), $i - max(0, $i - ($range === '12m' ? 2 : 6)) + 1); $avg[] = round(array_sum($w) / max(1, count($w)), 2); }
        // 2) when customers buy: weekday × hour, last 28 days
        $heat = array_fill(0, 7, array_fill(0, 24, 0));
        foreach (a_rows("SELECT WEEKDAY(completed_at) w, HOUR(completed_at) h, COUNT(*) n FROM transactions WHERE $P AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 28 DAY) GROUP BY w, h") as $r) $heat[(int)$r['w']][(int)$r['h']] = (int)$r['n'];
        // 3) mobile networks (paid portal payments, last 30 days)
        $net = [];
        foreach (a_rows("SELECT CASE WHEN phone LIKE '+255%' THEN SUBSTRING(phone,5,2) WHEN phone LIKE '255%' THEN SUBSTRING(phone,4,2) WHEN phone LIKE '0%' THEN SUBSTRING(phone,2,2) ELSE '' END p, COUNT(*) n, COALESCE(SUM(amount),0) a
                         FROM hs_orders WHERE status='paid' AND paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY p") as $r) {
            $k = a_netOf((string)$r['p']); $net[$k] = ['name' => $k, 'n' => ($net[$k]['n'] ?? 0) + (int)$r['n'], 'a' => ($net[$k]['a'] ?? 0) + (float)$r['a']];
        }
        usort($net, fn($x, $y) => $y['a'] <=> $x['a']);
        // 4) top sellers: this month so far vs the same days last month
        $m0 = date('Y-m-01 00:00:00'); $l0 = date('Y-m-01 00:00:00', strtotime('first day of last month')); $l1 = date('Y-m-d H:i:s', strtotime('-1 month'));
        $prev = []; foreach (a_rows("SELECT seller_id, COALESCE(SUM(amount),0) s FROM transactions WHERE $P AND completed_at >= ? AND completed_at < ? GROUP BY seller_id", 'ss', $l0, $l1) as $r) $prev[(int)$r['seller_id']] = (float)$r['s'];
        $top = [];
        foreach (a_rows("SELECT t.seller_id, u.username, u.full_name, COALESCE(SUM(t.amount),0) s, COUNT(*) n FROM transactions t LEFT JOIN users u ON u.id=t.seller_id WHERE t.type='purchase' AND t.status='completed' AND t.completed_at >= ? GROUP BY t.seller_id ORDER BY s DESC LIMIT 8", 's', $m0) as $r) {
            $pv = $prev[(int)$r['seller_id']] ?? 0.0;
            $top[] = ['id' => (int)$r['seller_id'], 'name' => (string)($r['full_name'] ?: $r['username'] ?: ('#' . $r['seller_id'])), 'user' => (string)$r['username'], 's' => (float)$r['s'], 'n' => (int)$r['n'],
                      'chg' => $pv > 0 ? round(((float)$r['s'] - $pv) / $pv * 100) : null];
        }
        // 5) top access points (last 30 days)
        $aps = [];
        foreach (a_rows("SELECT d.id, d.device_name, d.location, d.site_name, u.username, COALESCE(SUM(t.amount),0) s, COUNT(*) n FROM transactions t JOIN hs_vouchers v ON v.id=t.voucher_id JOIN hs_devices d ON d.id=v.device_id
                         LEFT JOIN users u ON u.id=d.user_id WHERE t.type='purchase' AND t.status='completed' AND t.completed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY d.id ORDER BY s DESC LIMIT 8") as $r)
            $aps[] = ['id' => (int)$r['id'], 'name' => (string)($r['device_name'] ?: ('#' . $r['id'])), 'where' => trim((string)($r['location'] ?: $r['site_name'] ?: '')), 'seller' => (string)$r['username'], 's' => (float)$r['s'], 'n' => (int)$r['n']];
        // 6) KPIs with 14-day sparklines
        $sp = []; foreach (a_rows("SELECT DATE(completed_at) k, COALESCE(SUM(amount),0) a, COUNT(*) n FROM transactions WHERE $P AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY k") as $r) $sp[$r['k']] = $r;
        $cu = []; foreach (a_rows("SELECT DATE(paid_at) k, COUNT(DISTINCT phone) c FROM hs_orders WHERE status='paid' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY k") as $r) $cu[$r['k']] = (int)$r['c'];
        $sR = []; $sN = []; $sC = []; $sA = [];
        for ($i = 13; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i days")); $a = (float)($sp[$k]['a'] ?? 0); $c = (int)($sp[$k]['n'] ?? 0); $sR[] = $a; $sN[] = $c; $sC[] = $cu[$k] ?? 0; $sA[] = $c ? round($a / $c) : 0; }
        $now = date('Y-m-d H:i:s'); $yNow = date('Y-m-d H:i:s', strtotime('-1 day'));
        $sum = fn(string $f, string $t) => a_row("SELECT COALESCE(SUM(amount),0) a, COUNT(*) n FROM transactions WHERE $P AND completed_at >= ? AND completed_at < ?", 'ss', $f, $t) ?: ['a' => 0, 'n' => 0];
        $tD = $sum(date('Y-m-d 00:00:00'), $now); $yD = $sum(date('Y-m-d 00:00:00', strtotime('-1 day')), $yNow);
        $tM = $sum($m0, $now); $lM = $sum($l0, $l1); $lFull = $sum($l0, $m0);
        $cT = (int)a_val("SELECT COUNT(DISTINCT phone) FROM hs_orders WHERE status='paid' AND paid_at >= CURDATE()");
        $cY = (int)a_val("SELECT COUNT(DISTINCT phone) FROM hs_orders WHERE status='paid' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND paid_at < ?", 's', $yNow);
        $cM = (int)a_val("SELECT COUNT(DISTINCT phone) FROM hs_orders WHERE status='paid' AND paid_at >= ?", 's', $m0);
        $newC = (int)a_val("SELECT COUNT(*) FROM (SELECT phone, MIN(paid_at) f FROM hs_orders WHERE status='paid' AND phone<>'' GROUP BY phone HAVING f >= ?) x", 's', $m0);
        $aov = (int)$tM['n'] ? (float)$tM['a'] / (int)$tM['n'] : 0; $aovL = (int)$lM['n'] ? (float)$lM['a'] / (int)$lM['n'] : 0;
        $chg = fn($a, $b) => $b > 0 ? round(($a - $b) / $b * 100, 1) : null;
        // 7) month-end forecast
        $dim = (int)date('t'); $el = max(0.05, (time() - strtotime($m0)) / 86400);
        $proj = (float)$tM['a'] / $el * $dim;
        // 8) health
        $nm = "(router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))";
        $apAll = (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE $nm AND is_active=1"); $apOn = (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE $nm AND is_active=1 AND last_seen > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
        $oPaid = (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status='paid' AND created_at >= CURDATE()"); $oFail = (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status IN ('failed','expired') AND created_at >= CURDATE()");
        $health = [
            ['k' => 'Access points online', 'v' => $apAll ? round($apOn / $apAll * 100) . '%' : '—', 's' => $apOn . ' of ' . $apAll, 'st' => !$apAll ? 'mute' : ($apOn / $apAll >= .9 ? 'good' : ($apOn / $apAll >= .7 ? 'warn' : 'bad')), 'ic' => 'wifi', 'href' => a_url(['p' => 'routers'])],
            ['k' => 'RADIUS server', 'v' => (int)getSetting('radius_server_seen', '0') > time() - 180 ? 'Online' : 'Offline', 's' => 'last heartbeat ' . ((int)getSetting('radius_server_seen', '0') ? a_ago(date('Y-m-d H:i:s', (int)getSetting('radius_server_seen', '0'))) : 'never'), 'st' => (int)getSetting('radius_server_seen', '0') > time() - 180 ? 'good' : 'bad', 'ic' => 'server', 'href' => ''],
            ['k' => 'Payment success today', 'v' => $oPaid + $oFail ? round($oPaid / ($oPaid + $oFail) * 100) . '%' : '—', 's' => $oPaid . ' paid · ' . $oFail . ' failed', 'st' => $oPaid + $oFail === 0 ? 'mute' : ($oPaid / ($oPaid + $oFail) >= .8 ? 'good' : ($oPaid / ($oPaid + $oFail) >= .6 ? 'warn' : 'bad')), 'ic' => 'mobile-retro', 'href' => a_url(['p' => 'orders'])],
            ['k' => 'Withdrawals waiting', 'v' => (string)(int)a_val("SELECT COUNT(*) FROM withdrawals WHERE status='pending'"), 's' => money((float)a_val("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='pending'")), 'st' => (int)a_val("SELECT COUNT(*) FROM withdrawals WHERE status='pending' AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)") ? 'warn' : 'good', 'ic' => 'money-bill-transfer', 'href' => a_url(['p' => 'withdrawals', 'status' => 'open'])],
            ['k' => 'Unpaid commission', 'v' => a_has('hs_commission_invoices') ? (string)(int)a_val("SELECT COUNT(*) FROM hs_commission_invoices WHERE status IN ('unpaid','overdue')") : '0', 's' => a_has('hs_commission_invoices') ? (int)a_val("SELECT COUNT(*) FROM hs_commission_invoices WHERE status='overdue'") . ' overdue · ' . (int)a_val("SELECT COUNT(*) FROM users WHERE billing_locked=1") . ' locked' : '—', 'st' => a_has('hs_commission_invoices') && (int)a_val("SELECT COUNT(*) FROM hs_commission_invoices WHERE status='overdue'") ? 'warn' : 'good', 'ic' => 'file-invoice-dollar', 'href' => a_url(['p' => 'commissions'])],
            ['k' => 'Outages open', 'v' => a_has('hs_outages') ? (string)(int)a_val("SELECT COUNT(*) FROM hs_outages WHERE status='open'") : '0', 's' => 'access points down now', 'st' => a_has('hs_outages') && (int)a_val("SELECT COUNT(*) FROM hs_outages WHERE status='open'") ? 'bad' : 'good', 'ic' => 'triangle-exclamation', 'href' => a_url(['p' => 'outages'])],
        ];
        return [
            'range' => $range, 'trend' => ['labels' => $labels, 'mm' => $mm, 'vc' => $vc, 'avg' => $avg, 'n' => $n, 'sum' => array_sum($tot), 'count' => array_sum($n)],
            'heat' => $heat, 'heat_max' => max(1, max(array_map('max', $heat))), 'net' => array_values($net), 'top' => $top, 'aps' => $aps,
            'kpi' => [
                ['k' => 'Revenue today', 'v' => money((float)$tD['a']), 'chg' => $chg((float)$tD['a'], (float)$yD['a']), 'vs' => 'vs yesterday same time', 'spark' => $sR, 'ic' => 'sack-dollar'],
                ['k' => 'Revenue this month', 'v' => money((float)$tM['a']), 'chg' => $chg((float)$tM['a'], (float)$lM['a']), 'vs' => 'vs same days last month', 'spark' => $sR, 'ic' => 'chart-line'],
                ['k' => 'Purchases today', 'v' => number_format((int)$tD['n']), 'chg' => $chg((int)$tD['n'], (int)$yD['n']), 'vs' => 'vs yesterday same time', 'spark' => $sN, 'ic' => 'cart-shopping'],
                ['k' => 'Paying customers today', 'v' => number_format($cT), 'chg' => $chg($cT, $cY), 'vs' => number_format($cM) . ' this month · ' . number_format($newC) . ' new', 'spark' => $sC, 'ic' => 'users'],
                ['k' => 'Average purchase', 'v' => money(round($aov)), 'chg' => $chg($aov, $aovL), 'vs' => 'this month vs last', 'spark' => $sA, 'ic' => 'receipt'],
                ['k' => 'Live sessions', 'v' => number_format((int)a_val("SELECT COUNT(*) FROM hs_sessions WHERE status='active'")), 'chg' => null, 'vs' => 'phones online right now', 'spark' => [], 'ic' => 'signal'],
            ],
            'forecast' => ['mtd' => (float)$tM['a'], 'proj' => round($proj), 'last' => (float)$lFull['a'], 'pct' => (float)$lFull['a'] > 0 ? round($proj / (float)$lFull['a'] * 100) : null,
                           'target' => (float)getSetting('company_target_month', '0'), 'tpct' => (float)getSetting('company_target_month', '0') > 0 ? round((float)$tM['a'] / (float)getSetting('company_target_month', '0') * 100) : null,
                           'tproj' => (float)getSetting('company_target_month', '0') > 0 ? round($proj / (float)getSetting('company_target_month', '0') * 100) : null,
                           'avg_day' => round((float)$tM['a'] / max(1, (int)date('j'))), 'best' => (function () use ($P, $m0) { $b = a_row("SELECT DATE(completed_at) d, COALESCE(SUM(amount),0) a FROM transactions WHERE $P AND completed_at >= ? GROUP BY d ORDER BY a DESC LIMIT 1", 's', $m0); return $b ? ['d' => date('D d M', strtotime($b['d'])), 'a' => (float)$b['a']] : null; })(),
                           'days_left' => $dim - (int)date('j'), 'daily_need' => (float)$lFull['a'] > (float)$tM['a'] && $dim - (int)date('j') + 1 > 0 ? round(((float)$lFull['a'] - (float)$tM['a']) / ($dim - (int)date('j') + 1)) : 0,
                           'month' => date('F Y')],
            'health' => $health, 'at' => date('H:i:s'),
        ];
    };
    $stamp = a_liveStamp();
    $r = function_exists('skyCache') ? skyCache('a_charts|' . $range . '|' . ($seeEarn ? 1 : 0) . '|' . $stamp . '|' . getSetting('company_target_month', '0') . '|' . intdiv(time(), 60), 120, $calc) : $calc();
    return is_array($r) ? $r : $calc();
}
// ---------------- v1.20 — LOAD BALANCE: the administrator pays money INTO the Sonic Pesa account (USSD push) so sellers' withdrawals can be paid ----------------
function a_lbSchema(): void {
    static $d = false; if ($d) return; $d = true;
    try { db()->query("CREATE TABLE IF NOT EXISTS hs_balance_loads (
        id INT AUTO_INCREMENT PRIMARY KEY, admin_id INT NOT NULL, amount DECIMAL(15,2) NOT NULL, phone VARCHAR(20) NOT NULL, order_ref VARCHAR(40) NOT NULL,
        gateway_ref VARCHAR(100) NULL, status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending', sp_state VARCHAR(30) NULL, sp_transid VARCHAR(100) NULL,
        note VARCHAR(500) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, paid_at DATETIME NULL, checked_at DATETIME NULL, check_count INT DEFAULT 0,
        UNIQUE KEY uq_lb_ref (order_ref), KEY idx_lb_status (status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); }
    catch (Throwable $e) { error_log('load balance schema: ' . $e->getMessage()); }
}
/** Ask Sonic Pesa about one load: paid → status paid, cancelled/failed → failed, otherwise still pending. Returns the new status. */
function a_lbCheck(array $l): string {
    if ($l['status'] !== 'pending' || (string)$l['gateway_ref'] === '' || !Payments::sonicConfigured()) return (string)$l['status'];
    [$http, $err, $d, $res] = Payments::sonicPost(sonicStatusEndpoint(), ['order_id' => (string)$l['gateway_ref']], 15);
    run("UPDATE hs_balance_loads SET checked_at=NOW(), check_count=check_count+1 WHERE id=?", 'i', (int)$l['id']);
    if ($err !== '' || $http < 200 || $http >= 300 || !$d) return 'pending';
    $paid = Payments::paidState($d); $raw = Payments::rawState($d); $tx = Payments::txIdOf($d);
    if ($paid === true) {
        $amt = $d['transaction']['amount'] ?? ($d['data']['amount'] ?? ($d['amount'] ?? null));
        $less = is_numeric($amt) && (float)$amt > 0 && (float)$amt + 0.5 < (float)$l['amount'];   // Sonic Pesa received less than requested: book what it received
        if ($less) run("UPDATE hs_balance_loads SET amount=?, note=? WHERE id=?", 'dsi', (float)$amt, 'Requested ' . (int)$l['amount'] . ' — Sonic Pesa received ' . (int)$amt, (int)$l['id']);
        run("UPDATE hs_balance_loads SET status='paid', paid_at=NOW(), sp_state=?, sp_transid=? WHERE id=? AND status='pending'", 'ssi', $raw, $tx !== '' ? $tx : null, (int)$l['id']);
        return 'paid';
    }
    if ($paid === false) { run("UPDATE hs_balance_loads SET status='failed', sp_state=? WHERE id=? AND status='pending'", 'si', $raw, (int)$l['id']); return 'failed'; }
    run("UPDATE hs_balance_loads SET sp_state=? WHERE id=?", 'si', $raw, (int)$l['id']);
    return 'pending';
}
/** admin.php action → permission (null = own account). */
function a_actPerm(string $a): ?string {
    if (in_array($a, ['me_save', 'me_password', 'login', 'restore'], true)) return null;
    $m = ['user_balance' => 'payments', 'order_op' => 'payments', 'orders_recheck_all' => 'payments', 'wd_op' => 'payments', 'wd_reconcile' => 'payments', 'lb_start' => 'payments', 'tv_add' => 'vouchers', 'tv_remove' => 'vouchers', 'tv_go' => 'vouchers', 'av_create' => 'vouchers', 'av_cancel' => 'vouchers', 'av_extend' => 'vouchers', 'lb_check' => 'payments',
          'ctrl_delete' => 'settings', 'outage_close' => 'routers', 'preauth_all' => 'routers', 'routers_sync' => 'routers'];
    if (isset($m[$a])) return $m[$a];
    foreach (['user_' => 'sellers', 'block_' => 'vouchers', 'client_' => 'vouchers', 'session_' => 'vouchers', 'package_' => 'vouchers', 'voucher_' => 'vouchers',
              'cm_' => 'commissions', 'router_' => 'routers', 'model_' => 'routers', 'notif_' => 'messaging', 'rj_cloud' => 'settings'] as $pre => $perm)
        if (strncmp($a, $pre, strlen($pre)) === 0) return $perm;
    return 'settings';   // settings_platform, setting_*, feat_save, sonic_*, sys_*, privacy_* …
}

if (($_GET['action'] ?? '') === 'logout') { a_signOut(); a_go('', 'success', 'Signed out.'); }

if ($isPostA && !csrf_check($_POST['csrf'] ?? '')) a_go(a_ret(''), 'danger', 'The form expired — please try again.');

// ---- sign in / back from "Login as" ----
if ($isPostA && $act === 'login') {
    $lu = a_in('username', 100); $lp = (string)($_POST['password'] ?? '');
    if (!rateLimitCheck(clientIp(), 'admin_login', 8, 900)) a_go('', 'danger', 'Too many attempts. Wait 15 minutes and try again.');
    $cand = a_row("SELECT * FROM users WHERE (username=? OR email=? OR phone=?) LIMIT 1", 'sss', $lu, $lu, $lu);
    if (!$cand || $cand['user_type'] !== 'admin' || $cand['status'] !== 'active' || !password_verify($lp, (string)$cand['password'])) {
        try { logActivity($cand ? (int)$cand['id'] : null, 'adm_login_failed', 'Admin panel sign-in refused for "' . substr($lu, 0, 60) . '"'); } catch (Throwable $e) {}
        a_go('', 'danger', 'Wrong username or password, or the account is not an administrator.');
    }
    a_setAdminSession($cand);
    run("UPDATE users SET last_login=NOW() WHERE id=?", 'i', (int)$cand['id']);
    if (password_needs_rehash((string)$cand['password'], PASSWORD_DEFAULT)) run("UPDATE users SET password=? WHERE id=?", 'si', password_hash($lp, PASSWORD_DEFAULT), (int)$cand['id']);
    logActivity((int)$cand['id'], 'login', 'Admin panel sign-in');
    a_go('?p=dashboard', 'success', 'Welcome, ' . h($cand['full_name']) . '.');
}
if ($isPostA && $act === 'restore') {
    $rid = (int)($_SESSION['adm_return'] ?? 0);
    $ra = $rid ? a_row("SELECT * FROM users WHERE id=? AND user_type='admin' AND status='active'", 'i', $rid) : null;
    if (!$ra) { a_signOut(); a_go('', 'warning', 'Sign in again.'); }
    $was = (string)($_SESSION['username'] ?? '');
    a_setAdminSession($ra);
    unset($_SESSION['adm_return']);
    logActivity($rid, 'adm_login_as_end', 'Back from ' . $was);
    a_go('?p=users', 'success', 'Back to your administrator account.');
}
if ($isPostA && !$isAdm) a_go('', 'warning', 'Sign in as an administrator.');

// ============================================================
// ACTIONS (POST → redirect)
// ============================================================
if ($isPostA && $isAdm) {
    $P = $_POST;
    // v1.16 — staff roles
    if ($aRoles && !$aSuper) {
        $aNeed = a_actPerm($act);
        if ($aNeed !== null && !Roles::can($aNeed)) { logActivity($uidA, 'role_denied', 'admin.php act=' . substr($act, 0, 40)); a_back('danger', 'Your role (' . Roles::label(Roles::myRole()) . ') does not have permission for this.'); }
        $aTid = (int)($P['id'] ?? 0);
        if (strncmp($act, 'user_', 5) === 0 && (($P['user_type'] ?? '') === 'admin' || ($aTid > 0 && a_val("SELECT user_type FROM users WHERE id=?", 'i', $aTid) === 'admin')))
            a_back('danger', 'Only the super admin creates or changes administrator accounts (Staff & roles on the website).');
    }
    if ($aRoles && in_array($act, ['user_save', 'user_status', 'user_delete'], true) && ($aTid = (int)($P['id'] ?? 0)) > 0) {   // always one active super admin
        $aT = a_row("SELECT user_type, staff_role FROM users WHERE id=?", 'i', $aTid);
        $aOff = $act === 'user_delete' || ($act === 'user_save' && (($P['user_type'] ?? 'admin') !== 'admin' || ($P['status'] ?? 'active') !== 'active')) || ($act === 'user_status' && ($P['status'] ?? 'active') !== 'active');
        if ($aT && $aT['user_type'] === 'admin' && $aT['staff_role'] === 'super_admin' && $aOff
            && (int)a_val("SELECT COUNT(*) FROM users WHERE user_type='admin' AND status='active' AND staff_role='super_admin' AND id<>?", 'i', $aTid) === 0)
            a_back('danger', 'There must always be at least one active super admin.');
    }
    try {
    switch ($act) {

    // ---------------- USERS ----------------
    case 'user_save':
        $id = (int)($P['id'] ?? 0);
        $f = ['username' => a_in('username', 50), 'full_name' => a_in('full_name', 100), 'email' => strtolower(a_in('email', 100)), 'phone' => normalizePhone(a_in('phone', 20))];
        $type = in_array($P['user_type'] ?? '', ['admin', 'seller', 'customer'], true) ? $P['user_type'] : 'seller';
        $status = in_array($P['status'] ?? '', ['active', 'inactive', 'suspended'], true) ? $P['status'] : 'active';
        $pw = (string)($P['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $f['username'])) a_back('danger', 'Username: 3-50 letters, digits, dot, dash or underscore.');
        if ($f['full_name'] === '') a_back('danger', 'Full name is required.');
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) a_back('danger', 'Enter a valid email address.');
        if (!preg_match('/^0\d{9}$/', $f['phone'])) a_back('danger', 'Phone must look like 0712345678.');
        if ($dup = a_row("SELECT username, email, phone FROM users WHERE (username=? OR email=? OR phone=?) AND id<>?", 'sssi', $f['username'], $f['email'], $f['phone'], $id))
            a_back('danger', 'Username, email or phone is already used by "' . h($dup['username']) . '".');
        if ($id === 0 && strlen($pw) < 6) a_back('danger', 'Password: at least 6 characters.');
        if ($id !== 0 && $pw !== '' && strlen($pw) < 6) a_back('danger', 'Password: at least 6 characters.');
        $flags = []; foreach (['email_verified', 'phone_verified', 'sms_enabled', 'email_enabled'] as $k) $flags[$k] = !empty($P[$k]) ? 1 : 0;
        if ($id) {
            $old = a_row("SELECT * FROM users WHERE id=?", 'i', $id);
            if (!$old) a_back('danger', 'User not found.');
            if ($id === $uidA && ($type !== 'admin' || $status !== 'active')) a_back('danger', 'You cannot remove your own administrator access.');
            if ($old['user_type'] === 'admin' && ($type !== 'admin' || $status !== 'active')
                && (int)val("SELECT COUNT(*) FROM users WHERE user_type='admin' AND status='active' AND id<>?", 'i', $id) === 0) a_back('danger', 'This is the last active administrator.');
            run("UPDATE users SET username=?, full_name=?, email=?, phone=?, user_type=?, status=?, email_verified=?, phone_verified=?, sms_enabled=?, email_enabled=? WHERE id=?",
                'ssssssiiiii', $f['username'], $f['full_name'], $f['email'], $f['phone'], $type, $status, $flags['email_verified'], $flags['phone_verified'], $flags['sms_enabled'], $flags['email_enabled'], $id);
            if ($pw !== '') run("UPDATE users SET password=? WHERE id=?", 'si', password_hash($pw, PASSWORD_DEFAULT), $id);
            a_log('user_edit', '#' . $id . ' ' . $f['username'] . ' (' . $type . ', ' . $status . ')' . ($pw !== '' ? ' + new password' : ''));
            a_back('success', 'User "' . h($f['username']) . '" saved.');
        }
        q("INSERT INTO users (username,email,phone,password,full_name,user_type,status,email_verified,phone_verified,sms_enabled,email_enabled,referral_code) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            'sssssssiiiis', $f['username'], $f['email'], $f['phone'], password_hash($pw, PASSWORD_DEFAULT), $f['full_name'], $type, $status,
            $flags['email_verified'], $flags['phone_verified'], $flags['sms_enabled'], $flags['email_enabled'], strtoupper(bin2hex(random_bytes(4))));
        $nid = (int)db()->insert_id;
        if ($type === 'seller') Notify::add($nid, 'Welcome', 'Step 1: Access Points → Add access point (choose TP-Link Omada or Ruijie, then the model). Step 2: Hotspot → Provision & connect / copy the Ruijie settings. Step 3: create packages and vouchers.', 'success', '?page=routers&add=1', 'wifi');
        a_log('user_create', '#' . $nid . ' ' . $f['username'] . ' (' . $type . ')');
        a_go('?p=user&id=' . $nid, 'success', 'User "' . h($f['username']) . '" created.');

    case 'user_status':
        $id = (int)($P['id'] ?? 0); $st = in_array($P['status'] ?? '', ['active', 'inactive', 'suspended'], true) ? $P['status'] : 'active';
        $u = a_row("SELECT * FROM users WHERE id=?", 'i', $id);
        if (!$u) a_back('danger', 'User not found.');
        if ($id === $uidA) a_back('danger', 'You cannot change your own status.');
        if ($u['user_type'] === 'admin' && $st !== 'active' && (int)val("SELECT COUNT(*) FROM users WHERE user_type='admin' AND status='active' AND id<>?", 'i', $id) === 0) a_back('danger', 'This is the last active administrator.');
        run("UPDATE users SET status=? WHERE id=?", 'si', $st, $id);
        a_log('user_status', $u['username'] . ' → ' . $st);
        a_back($st === 'active' ? 'success' : 'warning', 'User "' . h($u['username']) . '" is now ' . h($st) . '.');

    case 'user_lock':     // v1.10 — lock / unlock a seller account by hand
    case 'user_unlock':
        if (!a_lockOn()) a_back('warning', 'Upload index.php v8.6 (or newer) first — the account lock needs it.');
        $lkId = (int)($P['id'] ?? 0);
        $lkU = a_row("SELECT id, username, user_type FROM users WHERE id=?", 'i', $lkId);
        if (!$lkU) a_back('danger', 'User not found.');
        if ($lkU['user_type'] !== 'seller') a_back('danger', 'Only seller accounts can be locked.');
        $lkErr = $act === 'user_lock' ? (a_lockPayOn() ? AdminLock::lock($lkId, $uidA, a_in('reason', 255), !empty($P['stop_hotspot']), !empty($P['autopay'])) : AdminLock::lock($lkId, $uidA, a_in('reason', 255), !empty($P['stop_hotspot']))) : AdminLock::unlock($lkId, $uidA);
        if ($lkErr !== '') a_back('danger', h($lkErr));
        a_log($act === 'user_lock' ? 'user_lock' : 'user_unlock', $lkU['username'] . ($act === 'user_lock' ? (a_in('reason', 255) !== '' ? ' — ' . a_in('reason', 255) : '') . (!empty($P['stop_hotspot']) ? ' • hotspot stopped' : ' • hotspot kept') . (!empty($P['autopay']) ? ' • unlocks when commission is paid' : '') : ''));
        a_back($act === 'user_lock' ? 'warning' : 'success', 'Account of "' . h($lkU['username']) . '" ' . ($act === 'user_lock' ? 'locked' . (!empty($P['stop_hotspot']) ? ' — hotspot stopped, users online disconnected.' : ' — hotspot keeps working.') : 'unlocked.'));

    case 'user_password':
        $id = (int)($P['id'] ?? 0); $pw = (string)($P['password'] ?? '');
        if (strlen($pw) < 6) a_back('danger', 'Password: at least 6 characters.');
        $u = a_row("SELECT username FROM users WHERE id=?", 'i', $id);
        if (!$u) a_back('danger', 'User not found.');
        run("UPDATE users SET password=? WHERE id=?", 'si', password_hash($pw, PASSWORD_DEFAULT), $id);
        a_log('user_password', 'New password for ' . $u['username']);
        a_back('success', 'Password changed for "' . h($u['username']) . '".');

    case 'user_balance':
        $id = (int)($P['id'] ?? 0); $amt = round(abs((float)($P['amount'] ?? 0)), 2); $dir = ($P['dir'] ?? 'credit') === 'debit' ? -1 : 1; $why = a_in('reason', 250);
        $u = a_row("SELECT * FROM users WHERE id=?", 'i', $id);
        if (!$u || $amt <= 0) a_back('danger', 'Enter an amount greater than 0.');
        if ($why === '') a_back('danger', 'Write the reason for the adjustment.');
        db()->begin_transaction();
        try {
            if ($dir < 0) { if (run("UPDATE users SET balance=balance-? WHERE id=? AND balance>=?", 'did', $amt, $id, $amt) !== 1) throw new RuntimeException('Balance is lower than ' . money($amt) . '.'); }
            else run("UPDATE users SET balance=balance+? WHERE id=?", 'di', $amt, $id);
            q("INSERT INTO transactions (user_id,seller_id,transaction_ref,amount,payment_method,type,status,notes,completed_at) VALUES (?,?,?,?,'admin','adjustment','completed',?,NOW())",
                'iisds', $id, $id, 'ADJ' . date('ymdHis') . strtoupper(bin2hex(random_bytes(2))), $dir * $amt, 'Admin ' . ($dir > 0 ? 'credit' : 'debit') . ' by ' . $me['username'] . ': ' . $why);
            db()->commit();
        } catch (Throwable $e) { try { db()->rollback(); } catch (Throwable $t) {} a_back('danger', h($e->getMessage())); }
        Notify::add($id, 'Balance ' . ($dir > 0 ? 'credited' : 'debited'), money($amt) . ' — ' . $why, $dir > 0 ? 'success' : 'warning', '?page=transactions', 'wallet');
        a_log('user_balance', $u['username'] . ' ' . ($dir > 0 ? '+' : '-') . $amt . ' (' . $why . ')');
        a_back('success', 'Balance of "' . h($u['username']) . '" ' . ($dir > 0 ? 'credited' : 'debited') . ' with ' . money($amt) . '.');

    case 'user_delete':
        $id = (int)($P['id'] ?? 0);
        $u = a_row("SELECT * FROM users WHERE id=?", 'i', $id);
        if (!$u) a_back('danger', 'User not found.');
        if ($id === $uidA) a_back('danger', 'You cannot delete your own account.');
        if ($u['user_type'] === 'admin' && (int)val("SELECT COUNT(*) FROM users WHERE user_type='admin' AND status='active' AND id<>?", 'i', $id) === 0) a_back('danger', 'This is the last active administrator.');
        if (a_in('confirm_name', 60) !== $u['username']) a_back('danger', 'Type the username exactly to confirm the delete.');
        foreach (a_rows("SELECT * FROM hs_sessions WHERE seller_id=? AND status='active'", 'i', $id) as $s) { try { Radius::queueSessionDisconnect($s, 'Seller deleted'); } catch (Throwable $e) {} }
        try { run("DELETE FROM notifications WHERE user_id=?", 'i', $id); } catch (Throwable $e) {}
        run("DELETE FROM users WHERE id=?", 'i', $id);   // routers, packages, vouchers, controllers go with the user (ON DELETE CASCADE)
        a_log('user_delete', '#' . $id . ' ' . $u['username'] . ' (' . $u['user_type'] . ')');
        a_go('?p=users', 'success', 'User "' . h($u['username']) . '" and the access points, packages and vouchers they owned were deleted.');

    case 'user_login_as':
        $id = (int)($P['id'] ?? 0);
        $u = a_row("SELECT * FROM users WHERE id=?", 'i', $id);
        if (!$u || $u['user_type'] === 'admin') a_back('danger', 'Only seller / customer accounts can be opened.');
        if ($u['status'] !== 'active') a_back('danger', 'Activate the account first.');
        $back = $uidA;
        a_log('login_as', 'Opened the account of ' . $u['username']);
        a_setAdminSession($u);
        $_SESSION['adm_return'] = $back;
        while (ob_get_level() > 0) ob_end_clean();
        header('Location: index.php?page=dashboard', true, 303);
        exit;

    case 'user_notify':
        $id = (int)($P['id'] ?? 0); $tt = a_in('title', 200); $mm = a_in('message', 2000);
        $ty = in_array($P['type'] ?? '', ['info', 'success', 'warning', 'error', 'payment'], true) ? $P['type'] : 'info';
        if (!$id || $tt === '' || $mm === '') a_back('danger', 'Title and message are required.');
        Notify::add($id, $tt, $mm, $ty, null, 'bell');
        a_log('user_notify', '#' . $id . ': ' . $tt);
        a_back('success', 'Notification sent.');

    // ---------------- ROUTERS / CONTROLLERS / MODELS ----------------
    case 'router_save':
        $id = (int)($P['id'] ?? 0);
        $d = a_row("SELECT * FROM hs_devices WHERE id=?", 'i', $id);
        if (!$d) a_back('danger', 'Access point not found.');
        $name = a_in('device_name', 100); $owner = (int)($P['user_id'] ?? $d['user_id']);
        if ($name === '') a_back('danger', 'Access point name is required.');
        if (!a_row("SELECT id FROM users WHERE id=? AND user_type IN ('seller','admin')", 'i', $owner)) a_back('danger', 'Choose a valid owner.');
        run("UPDATE hs_devices SET device_name=?, location=?, ssid=?, lipa_info=?, user_id=? WHERE id=?", 'ssssii', $name, a_in('location', 255), a_in('ssid', 64), a_in('lipa_info', 255), $owner, $id);
        if (array_key_exists('omada_sn', $P))   // v1.4: serial number (Omada S/N or Ruijie Cloud SN)
            run("UPDATE hs_devices SET omada_sn=? WHERE id=?", 'si', strtoupper(substr((string)preg_replace('/[^A-Za-z0-9]/', '', (string)$P['omada_sn']), 0, 32)) ?: null, $id);
        if ($owner !== (int)$d['user_id']) {
            run("UPDATE hs_packages SET device_id=NULL WHERE device_id=? AND seller_id<>?", 'ii', $id, $owner);
            try { ProvisionLog::add($id, $owner, 'updated', 'owner', 'Moved by admin from seller #' . $d['user_id']); } catch (Throwable $e) {}
        }
        a_log('router_edit', $name . ' ' . $d['ap_mac'] . ($owner !== (int)$d['user_id'] ? ' → owner #' . $owner : ''));
        a_back('success', 'Access point saved.');

    case 'router_toggle':
        $d = a_row("SELECT * FROM hs_devices WHERE id=?", 'i', (int)($P['id'] ?? 0));
        if (!$d) a_back('danger', 'Access point not found.');
        $on = (int)$d['is_active'] ? 0 : 1;
        run("UPDATE hs_devices SET is_active=? WHERE id=?", 'ii', $on, $d['id']);
        if (!$on) foreach (a_rows("SELECT * FROM hs_sessions WHERE device_id=? AND status='active'", 'i', $d['id']) as $s) Radius::queueSessionDisconnect($s, 'Hotspot stopped');
        try { ProvisionLog::add((int)$d['id'], (int)$d['user_id'], 'updated', $on ? 'started' : 'stopped', 'admin: ' . ($on ? t('hotspot_started') : t('hotspot_stopped'))); } catch (Throwable $e) {}
        a_log('router_' . ($on ? 'start' : 'stop'), $d['device_name']);
        a_back($on ? 'success' : 'warning', h($d['device_name']) . ' — hotspot ' . ($on ? 'started' : 'stopped (live users disconnected)') . '.');

    case 'router_delete':   // v1.26 — a copy is kept: Network → Restore access points
        if (!class_exists('DeviceRestore')) a_back('danger', 'Needs index.php v9.36.');
        $dr = DeviceRestore::delete((int)($P['id'] ?? 0), (int)($_SESSION['user_id'] ?? 0));
        if ($dr['ok']) a_log('router_delete', $dr['device']['device_name'] . ' ' . $dr['device']['ap_mac'] . ' (seller #' . $dr['device']['user_id'] . ') — kept for restore');
        a_back($dr['ok'] ? 'success' : 'danger', h($dr['msg']));

    case 'ap_restore_trash':   // v1.26
    case 'ap_restore_omada':
    case 'ap_scan':
        if (!class_exists('DeviceRestore')) a_back('danger', 'Needs index.php v9.36.', '?p=restore_aps');
        if ($act === 'ap_scan') { $sc = DeviceRestore::omadaMissing(true); a_back($sc['errors'] ? 'warning' : 'success', h(count($sc['rows']) . ' access point(s) live in Omada but missing here.' . ($sc['errors'] ? ' • ' . implode(' • ', array_slice($sc['errors'], 0, 3)) : '')), '?p=restore_aps'); }
        $rr = $act === 'ap_restore_trash' ? DeviceRestore::restoreTrash((int)($P['tid'] ?? 0), (int)($_SESSION['user_id'] ?? 0))
            : DeviceRestore::restoreFromOmada((int)($P['ctrl'] ?? 0), (string)($P['site'] ?? ''), (string)($P['mac'] ?? ''), (int)($P['seller_id'] ?? 0), (int)($_SESSION['user_id'] ?? 0));
        if ($rr['ok']) { a_log('router_restore', $rr['msg']); if ($act === 'ap_restore_omada') { $c0 = json_decode(getSetting('ap_restore_scan', ''), true); if (is_array($c0)) { $c0['rows'] = array_values(array_filter((array)($c0['rows'] ?? []), fn($r) => ($r['mac'] ?? '') !== normMac((string)($P['mac'] ?? '')))); setSetting('ap_restore_scan', (string)json_encode($c0)); } } }
        a_back($rr['ok'] ? 'success' : 'danger', h($rr['msg']), '?p=restore_aps');

    case 'router_check':
    case 'router_setup':
        $d = Device::get((int)($P['id'] ?? 0));
        if (!$d) a_back('danger', 'Access point not found.');
        $owner = (int)$d['user_id'];
        if (a_isCudy($d)) {   // v1.9 — Cudy: connection checks from RADIUS + captive portal (never an Omada call; Cudy Cloud has no public API)
            $srvInfo = json_decode(getSetting('radius_server_info'), true) ?: [];
            $hc = CudyRouter::health($d, $srvInfo, (int)getSetting('radius_server_seen', '0') > time() - 180);
            $bad = array_values(array_filter($hc, fn($x) => in_array($x[1], ['fail', 'warn'], true)));
            ProvisionLog::add((int)$d['id'], $owner, 'cloud', $bad ? 'fail' : 'ok', 'admin: Cudy checks ' . ($bad ? count($bad) . ' problem(s)' : 'ok'));
            a_log('router_cudy_' . $act, $d['device_name'] . ' → ' . ($bad ? count($bad) . ' problem(s)' : 'ok'));
            a_back($bad ? 'warning' : 'success', h($d['device_name']) . ': Cudy' . ($bad ? '<br>' . h(implode(' • ', array_map(fn($x) => t($x[0]) . ': ' . $x[2], array_slice($bad, 0, 5)))) : ' • ' . h(t('hl_all_ok'))));
        }
        if (RouterModels::isRuijie($d)) {   // v1.4 — Ruijie: Ruijie Cloud sync + Ruijie connection checks (never an Omada call)
            [$rjN, $rjM] = RuijieCloud::configured() ? RuijieCloud::sync(20) : [0, t('rj_not_configured')];
            ProvisionLog::add((int)$d['id'], $owner, 'cloud', $rjM === 'ok' ? 'ok' : 'fail', 'admin: Ruijie Cloud ' . $rjM);
            $d = Device::get((int)$d['id']) ?: $d;
            $srvInfo = json_decode(getSetting('radius_server_info'), true) ?: [];
            $hc = RuijieRouter::health($d, $srvInfo, (int)getSetting('radius_server_seen', '0') > time() - 180);
            $bad = array_values(array_filter($hc, fn($x) => in_array($x[1], ['fail', 'warn'], true)));
            a_log('router_ruijie_' . $act, $d['device_name'] . ' → ' . $rjM);
            a_back($bad ? 'warning' : 'success', h($d['device_name']) . ': Ruijie Cloud ' . h($rjM) . ($bad ? '<br>' . h(implode(' • ', array_map(fn($x) => t($x[0]) . ': ' . $x[2], array_slice($bad, 0, 5)))) : ' • ' . h(t('hl_all_ok'))));
        }
        if (!$d['controller_id'] && ($dc = ensureDefaultController($owner))) run("UPDATE hs_devices SET controller_id=? WHERE id=?", 'ii', $dc, $d['id']);
        OmadaApi::$deadline = microtime(true) + workBudget(50);
        if ($act === 'router_setup') {
            $res = OmadaProvision::run((int)$d['id'], $owner, ['qty' => 0, 'pkg_id' => 0]);
            ProvisionLog::add((int)$d['id'], $owner, 'setup', (string)$res['state'], 'admin: ' . t('prov_state_' . $res['state']));
            OmadaApi::$deadline = null;
            a_log('router_setup', $d['device_name'] . ' → ' . $res['state']);
            a_back($res['ok'] ? 'success' : 'warning', h(sprintf(t('ar_setup_done'), $d['device_name'], t('prov_state_' . $res['state']))));
        }
        $chk = OmadaLink::check((int)$d['id'], $owner);
        OmadaApi::$deadline = null;
        $cn = OmadaLink::counts($chk);
        $fails = [];
        foreach ($chk as $c) if (is_array($c) && ($c['status'] ?? '') === 'fail') $fails[] = (string)($c['key'] ?? '') . ': ' . (string)($c['msg'] ?? '');
        a_back($cn['fail'] ? 'warning' : 'success', h($d['device_name']) . ': ' . ($cn['fail'] ? h(sprintf(t('hl_problems'), $cn['fail'])) . ($fails ? '<br>' . h(implode(' • ', array_slice($fails, 0, 5))) : '') : h(t('hl_all_ok'))));

    case 'routers_sync':
        setSetting('omada_last_sync', '0');
        OmadaApi::$deadline = microtime(true) + workBudget(50);
        OmadaSync::maybe();
        OmadaApi::$deadline = null;
        $rjMsg = '';
        if (RuijieCloud::configured()) { [$rjN, $rjM] = RuijieCloud::sync(25); $rjMsg = ' • Ruijie Cloud: ' . $rjN . ' access point(s) ' . $rjM; }   // v1.4
        a_log('routers_sync', 'Omada + Ruijie status sync' . $rjMsg);
        a_back('success', 'Access point status synchronised with the Omada controllers' . h($rjMsg) . '.');

    // ---------------- v1.4 RUIJIE CLOUD ----------------
    case 'rj_cloud_save':
        $rjBase = rtrim(a_in('base', 200), '/');
        if ($rjBase === 'custom') $rjBase = rtrim(a_in('base_custom', 200), '/');
        if (!RuijieCloud::baseOk($rjBase)) a_back('danger', 'Ruijie Cloud address must look like https://cloud-as.ruijienetworks.com');
        $rjLt = a_in('login_tpl', 500);
        if ($rjLt !== '' && !preg_match('#^https?://#i', $rjLt)) a_back('danger', 'The login URL template must start with http:// or https://');
        $rjOld = RuijieCloud::cfg(); $rjApp = a_in('appid', 128);
        setSetting('ruijie_base', $rjBase);
        setSetting('ruijie_appid', $rjApp);
        if (!empty($P['secret_clear'])) setSetting('ruijie_secret', '');
        elseif (($rjSec = a_in('secret', 255)) !== '') setSetting('ruijie_secret', sealSecret($rjSec));
        setSetting('ruijie_api_token', a_in('api_token', 128) ?: (string)RUIJIE_API_TOKEN);
        setSetting('ruijie_conn', in_array($P['conn'] ?? '', ['auto', 'direct', 'relay'], true) ? (string)$P['conn'] : 'auto');
        setSetting('ruijie_login_tpl', $rjLt);
        setSetting('ruijie_login_method', ($P['login_method'] ?? 'POST') === 'GET' ? 'GET' : 'POST');
        setSetting('ruijie_token_exp', '0'); setSetting('ruijie_direct_fail_at', '0');
        if ($rjOld['base'] !== $rjBase || $rjOld['appid'] !== $rjApp) setSetting('ruijie_root_group', '');
        a_log('ruijie_cloud_save', $rjBase . ' • App ID ' . $rjApp);
        if (RuijieCloud::configured()) { $rjT = RuijieCloud::test(); a_back($rjT['ok'] ? 'success' : 'warning', 'Ruijie Cloud saved.<br>' . implode('<br>', array_map('h', $rjT['lines']))); }
        a_back('success', 'Ruijie Cloud settings saved.');

    case 'rj_cloud_test':
        $rjT = RuijieCloud::test();
        a_log('ruijie_cloud_test', $rjT['ok'] ? 'ok' : implode(' ', $rjT['lines']));
        a_back($rjT['ok'] ? 'success' : 'danger', implode('<br>', array_map('h', $rjT['lines'])));

    case 'rj_cloud_sync':
        [$rjN, $rjM] = RuijieCloud::sync(40);
        a_log('ruijie_cloud_sync', $rjN . ' ' . $rjM);
        a_back($rjM === 'ok' ? 'success' : 'warning', h(sprintf(t('rj_synced'), $rjN, $rjM)));

    case 'ctrl_delete':
        $c = a_row("SELECT * FROM hs_controllers WHERE id=?", 'i', (int)($P['id'] ?? 0));
        if ($c) { run("UPDATE hs_devices SET controller_id=NULL WHERE controller_id=?", 'i', $c['id']); run("DELETE FROM hs_controllers WHERE id=?", 'i', $c['id']); a_log('ctrl_delete', $c['name'] . ' ' . $c['base_url']); }
        a_back('success', 'Controller removed (its access points stay, unlinked).');

    case 'model_save':
        $id = (int)($P['id'] ?? 0);
        $code = strtolower(preg_replace('/[^a-z0-9\-]/i', '', a_in('code', 40)));
        $brand = a_in('brand', 50); $model = a_in('model', 60);
        if ($code === '' || $brand === '' || $model === '') a_back('danger', 'Code, brand and model are required.');
        if (a_row("SELECT id FROM hs_router_models WHERE code=? AND id<>?", 'si', $code, $id)) a_back('danger', 'That code is already used.');
        $vals = [$code, $brand, $model, a_in('kind', 30) ?: 'access_point', a_in('description', 255), a_in('icon', 40) ?: 'wifi', !empty($P['is_active']) ? 1 : 0, (int)($P['sort_order'] ?? 0)];
        if ($id) run("UPDATE hs_router_models SET code=?, brand=?, model=?, kind=?, description=?, icon=?, is_active=?, sort_order=? WHERE id=?", 'ssssssiii', ...array_merge($vals, [$id]));
        else q("INSERT INTO hs_router_models (code,brand,model,kind,description,icon,is_active,sort_order) VALUES (?,?,?,?,?,?,?,?)", 'ssssssii', ...$vals);
        a_log('model_save', $brand . ' ' . $model);
        a_back('success', 'Access point model saved.');

    case 'model_delete':
        $id = (int)($P['id'] ?? 0);
        if ((int)a_val("SELECT COUNT(*) FROM hs_devices WHERE router_model_id=?", 'i', $id) > 0) a_back('danger', 'Access points still use this model — switch it off instead.');
        run("DELETE FROM hs_router_models WHERE id=?", 'i', $id);
        a_log('model_delete', '#' . $id);
        a_back('success', 'Access point model deleted.');

    // ---------------- PACKAGES ----------------
    case 'package_save':
        $id = (int)($P['id'] ?? 0); $sid = (int)($P['seller_id'] ?? 0); $did = (int)($P['device_id'] ?? 0);
        if (!a_row("SELECT id FROM users WHERE id=? AND user_type IN ('seller','admin')", 'i', $sid)) a_back('danger', 'Choose the seller who owns the package.');
        if ($did && !a_row("SELECT id FROM hs_devices WHERE id=? AND user_id=?", 'ii', $did, $sid)) a_back('danger', 'That access point does not belong to the chosen seller.');
        $name = a_in('name', 100);
        $mul = ['m' => 1, 'h' => 60, 'd' => 1440][(string)($P['unit'] ?? 'm')] ?? 1;
        $mins = (int)round((float)($P['duration'] ?? 0) * $mul);
        if ($name === '' || $mins < 1) a_back('danger', 'Name and a duration of at least 1 minute are required.');
        $mode = ($P['time_mode'] ?? '') === 'online' ? 'online' : 'continuous';
        $vals = [$sid, $did ?: null, $name, a_in('description', 255), max(0, round((float)($P['price'] ?? 0), 2)), $mins, $mode, max(0, (int)($P['data_limit_mb'] ?? 0)),
            max(0, round((float)($P['speed_down_mbps'] ?? 0), 2)), max(0, round((float)($P['speed_up_mbps'] ?? 0), 2)), max(1, (int)($P['max_devices'] ?? 1)),
            max(0, (int)($P['validity_days'] ?? 30)), !empty($P['show_on_portal']) ? 1 : 0, !empty($P['is_active']) ? 1 : 0, (int)($P['sort_order'] ?? 0)];
        if ($id) {
            if (!a_row("SELECT id FROM hs_packages WHERE id=?", 'i', $id)) a_back('danger', 'Package not found.');
            run("UPDATE hs_packages SET seller_id=?, device_id=?, name=?, description=?, price=?, duration_minutes=?, time_mode=?, data_limit_mb=?, speed_down_mbps=?, speed_up_mbps=?, max_devices=?, validity_days=?, show_on_portal=?, is_active=?, sort_order=? WHERE id=?",
                'iissdisiddiiiiii', ...array_merge($vals, [$id]));
        } else q("INSERT INTO hs_packages (seller_id,device_id,name,description,price,duration_minutes,time_mode,data_limit_mb,speed_down_mbps,speed_up_mbps,max_devices,validity_days,show_on_portal,is_active,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                'iissdisiddiiiii', ...$vals);
        a_log('package_save', $name . ' (seller #' . $sid . ')');
        a_back('success', 'Package "' . h($name) . '" saved.');

    case 'package_toggle':
        $f = ($P['field'] ?? '') === 'show_on_portal' ? 'show_on_portal' : 'is_active';
        run("UPDATE hs_packages SET `$f`=1-`$f` WHERE id=?", 'i', (int)($P['id'] ?? 0));
        a_log('package_toggle', '#' . (int)$P['id'] . ' ' . $f);
        a_back('success', 'Package updated.');

    case 'package_delete':
        $pk = a_row("SELECT name FROM hs_packages WHERE id=?", 'i', (int)($P['id'] ?? 0));
        run("DELETE FROM hs_packages WHERE id=?", 'i', (int)($P['id'] ?? 0));
        a_log('package_delete', (string)($pk['name'] ?? '#'));
        a_back('success', 'Package deleted (vouchers already made keep working).');

    // ---------------- VOUCHERS ----------------
    case 'voucher_generate':
        $pk = a_row("SELECT * FROM hs_packages WHERE id=?", 'i', (int)($P['package_id'] ?? 0));
        if (!$pk) a_back('danger', 'Choose a package.');
        $r = Vouchers::generate((int)$pk['id'], (int)$pk['seller_id'], max(1, min(500, (int)($P['qty'] ?? 10))));
        if (empty($r['success'])) a_back('danger', h($r['message'] ?? 'Could not create vouchers.'));
        a_log('voucher_generate', count($r['codes']) . ' × ' . $pk['name'] . ' • ' . $r['batch']);
        a_go('?p=vouchers&batch=' . urlencode($r['batch']), 'success', count($r['codes']) . ' vouchers created • batch ' . h($r['batch']) . ' — <a href="' . h(a_url(['p' => 'print', 'batch' => $r['batch']])) . '" target="_blank">Print</a>');

    case 'voucher_status':
    case 'voucher_bulk':
        $ids = $act === 'voucher_bulk' ? array_map('intval', (array)($P['ids'] ?? [])) : [(int)($P['id'] ?? 0)];
        $to = (string)($P['to'] ?? '');
        if (!$ids || !in_array($to, ['blocked', 'cancelled', 'unblock', 'expired', 'delete'], true)) a_back('warning', 'Choose vouchers and an action.');
        $n = 0;
        foreach ($ids as $vid) {
            $v = a_row("SELECT * FROM hs_vouchers WHERE id=?", 'i', $vid);
            if (!$v) continue;
            $live = a_rows("SELECT * FROM hs_sessions WHERE voucher_id=? AND status='active'", 'i', $vid);
            if ($to === 'unblock') run("UPDATE hs_vouchers SET status=IF(first_used_at IS NULL,'available','active') WHERE id=?", 'i', $vid);
            elseif ($to === 'delete') { foreach ($live as $s) Radius::queueSessionDisconnect($s, 'Voucher deleted'); run("DELETE FROM hs_vouchers WHERE id=?", 'i', $vid); }
            else Vouchers::setStatus($vid, $to, 'Admin ' . $to);
            if ($to !== 'unblock') foreach ($live as $s) { if (!empty($s['mac'])) { try { OmadaClientOps::apply((int)$v['seller_id'], (string)$s['mac'], 'reconnect', (int)$s['device_id']); } catch (Throwable $e) {} } }
            $n++;
        }
        a_log('voucher_' . $to, $n . ' voucher(s): ' . implode(',', array_slice($ids, 0, 30)));
        a_back('success', $n . ' voucher(s) → ' . h($to) . '.');

    case 'voucher_purge_expired':   // v1.8 — delete ALL expired vouchers (whole system or one seller)
        $pxSeller = (int)($P['seller'] ?? 0); $pxExh = !empty($P['exhausted']); $pxDays = max(0, min(3650, (int)($P['days'] ?? 0)));
        if (trim((string)($P['confirm_word'] ?? '')) !== 'DELETE') a_back('danger', 'Type DELETE in the box to confirm.', '?p=vouchers');
        a_refreshExpired();
        [$pxW, $pxT, $pxA] = a_expiredWhere($pxSeller, $pxExh, $pxDays);
        $pxDone = 0; $pxStop = microtime(true) + 50;
        if (function_exists('extendTimeLimit')) extendTimeLimit(120);
        do {
            $pxIds = array_map('intval', array_column(a_rows("SELECT v.id FROM hs_vouchers v WHERE $pxW ORDER BY v.id LIMIT 1000", $pxT, ...$pxA), 'id'));
            if (!$pxIds) break;
            $pxDone += run("DELETE FROM hs_vouchers WHERE id IN (" . implode(',', $pxIds) . ")");
        } while (microtime(true) < $pxStop);
        $pxLeft = (int)a_val("SELECT COUNT(*) FROM hs_vouchers v WHERE $pxW", $pxT, ...$pxA);
        a_log('voucher_purge_expired', $pxDone . ' expired voucher(s) deleted' . ($pxSeller ? ' • seller #' . $pxSeller : ' • all sellers') . ($pxExh ? ' • + data used up' : '') . ($pxDays ? ' • older than ' . $pxDays . ' d' : ''));
        a_back($pxLeft ? 'warning' : 'success', h(number_format($pxDone) . ' expired voucher(s) deleted.') . ($pxLeft ? ' ' . h(number_format($pxLeft) . ' left — press the button again to continue.') : '')
            . '<div class="small mt-2">' . h('Sales, earnings and commission records are kept — only the voucher codes are removed.') . '</div>', '?p=vouchers');

    case 'voucher_adjust':
        $v = a_row("SELECT * FROM hs_vouchers WHERE id=?", 'i', (int)($P['id'] ?? 0));
        if (!$v) a_back('danger', 'Voucher not found.');
        $mul = ['m' => 1, 'h' => 60, 'd' => 1440][(string)($P['unit'] ?? 'm')] ?? 1;
        $mins = (int)round((float)($P['amount'] ?? 0) * $mul) * (($P['dir'] ?? 'add') === 'remove' ? -1 : 1);
        $r = SessionOps::adjust((int)$v['id'], (int)$v['seller_id'], $mins, 'Admin: ' . a_in('reason', 200));
        a_log('voucher_adjust', $v['code'] . ' ' . ($mins > 0 ? '+' : '') . $mins . ' min');
        a_back($r['success'] ? 'success' : 'danger', h($v['code'] . ': ' . $r['message']));

    // ---------------- SESSIONS / BLOCKED DEVICES ----------------
    case 'session_disconnect':
    case 'session_block':
    case 'session_close':
        $s = a_row("SELECT * FROM hs_sessions WHERE id=?", 'i', (int)($P['id'] ?? 0));
        if (!$s) a_back('danger', 'Session not found.');
        $sell = (int)$s['seller_id'];
        if ($act === 'session_close') {
            run("UPDATE hs_sessions SET status='closed', stopped_at=NOW(), terminate_cause='Admin-Closed' WHERE id=?", 'i', $s['id']);
            a_log('session_close', (string)$s['mac']);
            a_back('success', 'Session marked closed.');
        }
        if ($act === 'session_block') {
            if (!$sell || (string)$s['mac'] === '') a_back('danger', 'This session has no seller / MAC.');
            SessionOps::blockMac($sell, (string)$s['mac'], 'Blocked by admin');
            $oN = 0; try { [$oN] = OmadaClientOps::apply($sell, (string)$s['mac'], 'block'); } catch (Throwable $e) {}
            a_log('session_block', $s['mac'] . ' (seller #' . $sell . ')');
            a_back('success', 'Device ' . h($s['mac']) . ' blocked' . ($oN ? ' (also on Omada)' : '') . '.');
        }
        Radius::queueSessionDisconnect($s, 'Admin disconnect');
        $oN = 0; if ($sell && (string)$s['mac'] !== '') { try { [$oN] = OmadaClientOps::apply($sell, (string)$s['mac'], 'reconnect', (int)$s['device_id']); } catch (Throwable $e) {} }
        a_log('session_disconnect', $s['mac'] . ' ' . $s['username']);
        a_back('info', 'Disconnect sent to the access point' . ($oN ? ' and to Omada' : '') . '.');

    case 'block_add':
        $mac = normMac(a_in('mac', 30)); $sid = (int)($P['seller_id'] ?? 0); $why = a_in('reason', 255) ?: 'Blocked by admin';
        if ($mac === '') a_back('danger', 'Enter a valid MAC address such as AA:BB:CC:DD:EE:FF.');
        $targets = $sid ? [$sid] : array_map(fn($r) => (int)$r['id'], a_rows("SELECT id FROM users WHERE user_type IN ('seller','admin')"));
        foreach ($targets as $t) { SessionOps::blockMac($t, $mac, $why); try { OmadaClientOps::apply($t, $mac, 'block'); } catch (Throwable $e) {} }
        a_log('block_add', $mac . ' → ' . ($sid ? 'seller #' . $sid : 'all sellers'));
        a_back('success', h($mac) . ' blocked for ' . count($targets) . ' seller(s).');

    case 'block_remove':
        $ids = isset($P['ids']) ? array_map('intval', (array)$P['ids']) : [(int)($P['id'] ?? 0)];
        $n = 0;
        foreach ($ids as $bid) {
            $b = a_row("SELECT * FROM hs_blocked_macs WHERE id=?", 'i', $bid);
            if (!$b) continue;
            run("DELETE FROM hs_blocked_macs WHERE id=?", 'i', $bid);
            try { OmadaClientOps::apply((int)$b['seller_id'], (string)$b['mac'], 'unblock'); } catch (Throwable $e) {}
            $n++;
        }
        a_log('block_remove', $n . ' device(s)');
        a_back('success', $n . ' device(s) unblocked.');

    case 'client_block':
    case 'client_unblock':
        $ph = a_in('phone', 20);
        $pairs = [];
        foreach (a_rows("SELECT DISTINCT seller_id, client_mac mac FROM hs_orders WHERE phone=? AND client_mac IS NOT NULL AND client_mac<>''", 's', $ph) as $r) $pairs[$r['seller_id'] . '|' . $r['mac']] = $r;
        foreach (a_rows("SELECT DISTINCT seller_id, last_mac mac FROM hs_vouchers WHERE sold_to_phone=? AND last_mac IS NOT NULL AND last_mac<>''", 's', $ph) as $r) $pairs[$r['seller_id'] . '|' . $r['mac']] = $r;
        if (!$pairs) a_back('warning', 'No device (MAC) is known for this phone yet.');
        foreach ($pairs as $r) {
            if ($act === 'client_block') { SessionOps::blockMac((int)$r['seller_id'], (string)$r['mac'], 'Client ' . $ph . ' blocked by admin'); try { OmadaClientOps::apply((int)$r['seller_id'], (string)$r['mac'], 'block'); } catch (Throwable $e) {} }
            else { run("DELETE FROM hs_blocked_macs WHERE seller_id=? AND mac=?", 'is', (int)$r['seller_id'], normMac((string)$r['mac'])); try { OmadaClientOps::apply((int)$r['seller_id'], (string)$r['mac'], 'unblock'); } catch (Throwable $e) {} }
        }
        a_log($act, $ph . ' (' . count($pairs) . ' device/seller pairs)');
        a_back('success', 'Client ' . h($ph) . ': ' . count($pairs) . ' device(s) ' . ($act === 'client_block' ? 'blocked' : 'unblocked') . '.');

    // ---------------- PAYMENTS (portal orders) — same engine as Transactions → Payments in index.php ----------------
    case 'order_op':
        $po = a_row("SELECT * FROM hs_orders WHERE id=?", 'i', (int)($P['id'] ?? 0));
        if (!$po) a_back('danger', 'Payment not found.');
        $pnote = a_in('note', 500);
        switch ((string)($P['op'] ?? '')) {
            case 'confirm':
                $r = PaymentOps::confirm((int)$po['id'], $uidA, a_in('gateway_ref', 100), $pnote);
                a_log('order_confirm', $po['order_ref'] . ' → ' . ($r['ok'] ? 'ok' : 'failed'));
                a_back($r['ok'] ? 'success' : 'danger', h($r['msg']));
            case 'set_status':
                $r = PaymentOps::setStatus((int)$po['id'], $uidA, (string)($P['to'] ?? ''), a_in('gateway_ref', 100), $pnote);
                a_log('order_status', $po['order_ref'] . ' → ' . ($P['to'] ?? ''));
                a_back($r['ok'] ? 'success' : 'danger', h($r['msg']));
            case 'recheck':
                if ((string)$po['gateway_ref'] === '' || !Payments::sonicConfigured()) a_back('warning', h(t('pay_no_gateway')));
                $st = Payments::checkGateway($po, 'recheck');
                if ($st === true) run("UPDATE hs_orders SET confirmed_by=?, confirmed_at=NOW(), reconnect_done=0 WHERE id=?", 'ii', $uidA, $po['id']);
                if ($st === false && $po['status'] !== 'pending') run("UPDATE hs_orders SET status='failed' WHERE id=? AND status IN ('expired')", 'i', $po['id']);
                $spNow = a_row("SELECT sp_status FROM hs_orders WHERE id=?", 'i', $po['id']) ?: [];
                a_log('order_recheck', $po['order_ref'] . ' → ' . var_export($st, true));
                a_back($st === true ? 'success' : ($st === false ? 'danger' : 'warning'), h(t($st === true ? 'pay_recheck_paid' : ($st === false ? 'pay_recheck_failed' : 'pay_recheck_pending'))
                    . ' • Sonic Pesa: ' . ((string)($spNow['sp_status'] ?? '') !== '' ? $spNow['sp_status'] : '?') . ($st === null && Payments::$lastError !== '' ? ' — ' . Payments::$lastError : '')));
            case 'fail':
                run("UPDATE hs_orders SET status='failed', admin_note=IF(?<>'', ?, admin_note) WHERE id=? AND status IN ('pending','expired')", 'ssi', $pnote, $pnote, $po['id']);
                a_log('order_fail', $po['order_ref']);
                a_back('warning', h(t('pay_marked_failed')));
            case 'cancel':
                run("UPDATE hs_orders SET status='cancelled', admin_note=IF(?<>'', ?, admin_note) WHERE id=? AND status IN ('pending','failed','expired')", 'ssi', $pnote, $pnote, $po['id']);
                a_log('order_cancel', $po['order_ref']);
                a_back('warning', h(t('pay_cancelled')));
            case 'reconnect':
                if ($po['status'] !== 'paid') a_back('warning', 'Payment is not confirmed yet.');
                [$rn, $rm] = PaymentOps::connectClient($po);
                a_log('order_reconnect', $po['order_ref'] . ' → ' . $rn);
                a_back($rn ? 'success' : 'info', h($rn ? sprintf(t('pay_reconnect_sent'), $rn) : t('pay_reconnect_none') . ($rm !== '' ? ' (' . $rm . ')' : '')));
            case 'note':
                run("UPDATE hs_orders SET admin_note=? WHERE id=?", 'si', $pnote !== '' ? $pnote : null, $po['id']);
                a_back('success', h(t('pay_note_saved')));
        }
        a_back();

    case 'orders_recheck_all':
        if (!Payments::sonicConfigured()) a_back('warning', h(t('pay_no_gateway')));
        OmadaApi::$deadline = microtime(true) + workBudget(60);
        $chk = 0; $paidN = 0;
        foreach (a_rows("SELECT * FROM hs_orders WHERE gateway_ref IS NOT NULL AND gateway_ref<>'' AND status IN ('pending','expired','failed') AND created_at > DATE_SUB(NOW(), INTERVAL 3 DAY) ORDER BY id DESC LIMIT 40") as $po) {
            if (microtime(true) > OmadaApi::$deadline - 3) break;
            $chk++;
            try { if (Payments::checkGateway($po, 'recheck') === true) $paidN++; } catch (Throwable $e) { error_log('admin recheck_all: ' . $e->getMessage()); }
        }
        OmadaApi::$deadline = null;
        a_log('orders_recheck_all', $chk . ' checked, ' . $paidN . ' paid');
        a_back($paidN ? 'success' : 'info', h(sprintf(t('pay_recheck_all_done'), $chk, $paidN)));

    // ---------------- WITHDRAWALS ----------------
    case 'wd_op':
        $w = a_row("SELECT w.*, u.username FROM withdrawals w LEFT JOIN users u ON u.id=w.user_id WHERE w.id=?", 'i', (int)($P['id'] ?? 0));
        if (!$w) a_back('danger', 'Withdrawal not found.');
        $note = a_in('note', 500);
        $op = (string)($P['op'] ?? '');
        if (!in_array($op, ['payout', 'complete', 'reject', 'note'], true)) a_back('warning', 'Choose what to do with the withdrawal (send, mark as paid, reject or save note).');
        if ($op === 'note') { run("UPDATE withdrawals SET admin_notes=? WHERE id=?", 'si', $note, $w['id']); a_back('success', 'Note saved.'); }
        if (!in_array($w['status'], ['pending', 'processing'], true)) a_back('warning', 'This withdrawal is already ' . h($w['status']) . '.');
        if ($op === 'payout') {
            if ($w['status'] !== 'pending') a_back('warning', 'Only pending withdrawals can be sent again.');
            $toSonic = round((float)$w['net_amount'] + (float)$w['sonic_pesa_fee'], 2);
            $po = (new SonicPesaPayout())->createPayout($toSonic, (string)$w['method'], (string)$w['account_number'], (string)$w['account_name']);
            if (!empty($po['success'])) {
                $sid = (string)($po['data']['withdrawal_id'] ?? $po['data']['id'] ?? '');
                run("UPDATE withdrawals SET status='processing', sonic_pesa_withdrawal_id=?, sonic_pesa_response=?, processed_by=? WHERE id=?", 'ssii', $sid ?: null, json_encode($po['data']), $uidA, $w['id']);
                a_log('wd_payout', 'WD' . $w['id'] . ' ' . $toSonic);
                a_back('success', 'Payout sent to Sonic Pesa (' . money($toSonic) . ').');
            }
            run("UPDATE withdrawals SET admin_notes=? WHERE id=?", 'si', 'Payout failed: ' . (string)$po['message'], $w['id']);
            a_back('danger', 'Sonic Pesa: ' . h((string)$po['message']));
        }
        if ($op === 'complete') {
            run("UPDATE withdrawals SET status='completed', processed_by=?, processed_at=NOW(), admin_notes=IF(?<>'', ?, admin_notes) WHERE id=?", 'issi', $uidA, $note, $note, $w['id']);
            try { run("UPDATE transactions SET status='completed', completed_at=NOW() WHERE transaction_ref=?", 's', 'WD' . $w['id']); } catch (Throwable $e) {}
            Notify::add((int)$w['user_id'], 'Withdrawal paid', money($w['net_amount']) . ' sent to ' . $w['account_number'] . '.', 'success', '?page=withdraw', 'money-bill-transfer');
            a_log('wd_complete', 'WD' . $w['id'] . ' ' . $w['username']);
            a_back('success', 'Withdrawal marked as paid.');
        }
        if ($op === 'reject') {
            db()->begin_transaction();
            try {
                if (run("UPDATE withdrawals SET status='rejected', processed_by=?, processed_at=NOW(), admin_notes=? WHERE id=? AND status IN ('pending','processing')", 'isi', $uidA, $note !== '' ? $note : 'Rejected by admin', $w['id']) === 1) {
                    run("UPDATE users SET balance=balance+? WHERE id=?", 'di', $w['amount'], $w['user_id']);
                    try { run("UPDATE transactions SET status='failed' WHERE transaction_ref=?", 's', 'WD' . $w['id']); } catch (Throwable $e) {}
                }
                db()->commit();
            } catch (Throwable $e) { try { db()->rollback(); } catch (Throwable $t) {} a_back('danger', h($e->getMessage())); }
            Notify::add((int)$w['user_id'], 'Withdrawal rejected', money($w['amount']) . ' returned to your balance.' . ($note !== '' ? ' ' . $note : ''), 'warning', '?page=withdraw', 'money-bill-transfer');
            a_log('wd_reject', 'WD' . $w['id'] . ' ' . $w['username'] . ' (refunded ' . $w['amount'] . ')');
            a_back('warning', 'Withdrawal rejected and ' . money($w['amount']) . ' returned to ' . h($w['username']) . '.');
        }
        a_back();

    case 'wd_reconcile':
        $n = Housekeeping::reconcilePayouts();
        a_log('wd_reconcile', $n . ' updated');
        a_back('success', 'Payout status checked with Sonic Pesa (' . (int)$n . ' updated).');

    // ---------------- LOAD BALANCE (Sonic Pesa top-up) ----------------
    // ---------------- ADMIN FREE VOUCHERS (index.php v9.25) ----------------
    case 'av_create':
        if (!class_exists('AdminVouchers')) a_back('danger', 'Admin free vouchers need index.php v9.25 or newer.', '?p=freevouchers');
        $avR = AdminVouchers::create((int)($_SESSION['user_id'] ?? 0), (int)($P['seller_id'] ?? 0), (int)($P['qty'] ?? 1), (int)($P['days'] ?? 30), (int)($P['max_devices'] ?? 1),
            (float)($P['speed_down'] ?? 0), (float)($P['speed_up'] ?? 0), (int)($P['data_gb'] ?? 0), a_in('note', 120), (int)($P['unused_days'] ?? 0));
        if (!empty($avR['codes'])) $_SESSION['av_new'] = $avR['codes'];
        a_log('av_create', $avR['message']);
        a_back($avR['success'] ? 'success' : 'danger', h($avR['message']), '?p=freevouchers');
    case 'av_cancel':
        if (!class_exists('AdminVouchers')) a_back('danger', 'Needs index.php v9.25.', '?p=freevouchers');
        $avOk = AdminVouchers::cancel((int)($P['id'] ?? 0), (int)($_SESSION['user_id'] ?? 0));
        a_back($avOk ? 'success' : 'danger', $avOk ? 'Voucher stopped — its phones are logged out.' : 'Not found.', '?p=freevouchers');
    case 'av_extend':
        if (!class_exists('AdminVouchers')) a_back('danger', 'Needs index.php v9.25.', '?p=freevouchers');
        a_back('success', h(AdminVouchers::extend((int)($P['id'] ?? 0), (int)($P['days'] ?? 7), (int)($_SESSION['user_id'] ?? 0))), '?p=freevouchers');

    // ---------------- TV DEVICES (index.php v9.24) ----------------
    case 'tv_add':
        if (!class_exists('Tv')) a_back('danger', 'TV connection needs index.php v9.24 or newer.', '?p=tv');
        $tvR = Tv::link(0, a_in('code', 20), a_in('mac', 20), a_in('name', 40), 'admin', !empty($P['move']), (int)($_SESSION['user_id'] ?? 0));
        a_log('tv_add', a_in('code', 20) . ' → ' . a_in('mac', 20));
        a_back($tvR['ok'] ? 'success' : 'danger', h($tvR['msg']) . (!empty($tvR['need_move']) ? ' Tick “Move the voucher to the TV” and save again.' : ''), '?p=tv');
    case 'tv_go':   // v1.24 — open the internet for a linked TV now (index.php v9.27)
        if (!method_exists('Tv', 'omadaLogin')) a_back('danger', 'Needs index.php v9.27 or newer.', '?p=tv');
        $tvL = a_row("SELECT l.*, v.code AS vcode FROM hs_tv_links l JOIN hs_vouchers v ON v.id=l.voucher_id WHERE l.id=? AND l.status='active'", 'i', (int)($P['id'] ?? 0));
        if (!$tvL) a_back('danger', 'Not found.', '?p=tv');
        $tvR = Tv::omadaLogin($tvL);
        a_back($tvR['ok'] ? 'success' : 'warning', h($tvR['msg']), '?p=tv');
    case 'tv_remove':
        if (!class_exists('Tv')) a_back('danger', 'TV connection needs index.php v9.24 or newer.', '?p=tv');
        $tvOk = Tv::remove((int)($P['id'] ?? 0), 0, (int)($_SESSION['user_id'] ?? 0));
        a_back($tvOk ? 'success' : 'danger', $tvOk ? 'TV removed — it is logged out and the voucher forgets it.' : 'Not found.', '?p=tv');

    case 'lb_start':
        a_lbSchema();
        if (!Payments::sonicConfigured()) a_back('danger', 'Sonic Pesa is not set up — save the API key in Settings first.', '?p=loadbalance');
        $lbPhone = normalizePhone(a_in('phone', 20)); $lbAmt = (int)($P['amount'] ?? 0);
        if (!preg_match('/^0[67]\d{8}$/', $lbPhone)) a_back('danger', 'Enter the mobile-money number that will pay (07XXXXXXXX / 06XXXXXXXX).', '?p=loadbalance');
        if ($lbAmt < 1000 || $lbAmt > 20000000) a_back('danger', 'Amount must be between 1,000 and 20,000,000.', '?p=loadbalance');
        if ((int)a_val("SELECT COUNT(*) FROM hs_balance_loads WHERE status='pending' AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)") >= 3)
            a_back('danger', 'Three loads are still waiting for the PIN — finish or wait 10 minutes.', '?p=loadbalance');
        $lbRef = 'LB' . date('ymdHis') . random_int(10, 99);
        $lbGw = Payments::collect($lbRef, (float)$lbAmt, $lbPhone, 'Sonic Pesa balance load', 0, 0);
        if (empty($lbGw['success'])) { a_log('lb_start', 'refused ' . $lbAmt . ' ' . substr((string)($lbGw['raw'] ?? ''), 0, 200)); a_back('danger', 'Sonic Pesa refused the request: ' . h(substr((string)($lbGw['raw'] ?? ''), 0, 300)), '?p=loadbalance'); }
        q("INSERT INTO hs_balance_loads (admin_id, amount, phone, order_ref, gateway_ref) VALUES (?,?,?,?,?)", 'idsss', (int)($_SESSION['user_id'] ?? 0), $lbAmt, $lbPhone, $lbRef, (string)($lbGw['gateway_ref'] ?? ''));
        a_log('lb_start', $lbRef . ' ' . $lbAmt . ' ' . $lbPhone);
        a_back('success', 'A USSD request for ' . money($lbAmt) . ' was sent to ' . h($lbPhone) . ' — enter the mobile-money PIN on that phone, then press “Check”.', '?p=loadbalance');

    case 'lb_check':
        a_lbSchema();
        $lbId = (int)($P['id'] ?? 0); $lbN = 0; $lbPaid = 0;
        foreach (a_rows("SELECT * FROM hs_balance_loads WHERE status='pending'" . ($lbId ? ' AND id=' . $lbId : '') . " ORDER BY id DESC LIMIT 10") as $l) { $lbN++; if (a_lbCheck($l) === 'paid') $lbPaid++; }
        a_log('lb_check', $lbN . ' checked, ' . $lbPaid . ' paid');
        a_back($lbPaid ? 'success' : 'info', $lbN === 0 ? 'No load is waiting.' : ($lbPaid ? $lbPaid . ' load(s) confirmed by Sonic Pesa.' : 'Still waiting for the PIN (or Sonic Pesa has not confirmed yet).'), '?p=loadbalance');

    // ---------------- NOTIFICATIONS ----------------
    case 'notif_broadcast':
        $tt = a_in('title', 200); $mm = a_in('message', 2000); $to = (string)($P['to'] ?? 'sellers');
        $ty = in_array($P['type'] ?? '', ['info', 'success', 'warning', 'error', 'payment'], true) ? $P['type'] : 'info';
        if ($tt === '' || $mm === '') a_back('danger', 'Title and message are required.');
        $sql = ['sellers' => "SELECT id FROM users WHERE user_type='seller' AND status='active'", 'all' => "SELECT id FROM users WHERE status='active'",
            'admins' => "SELECT id FROM users WHERE user_type='admin' AND status='active'", 'customers' => "SELECT id FROM users WHERE user_type='customer' AND status='active'"][$to] ?? null;
        $list = $sql ? a_rows($sql) : (($uid1 = (int)($P['user_id'] ?? 0)) ? [['id' => $uid1]] : []);
        foreach ($list as $r) Notify::add((int)$r['id'], $tt, $mm, $ty, null, 'bullhorn');
        a_log('broadcast', $tt . ' → ' . count($list));
        a_back('success', 'Notification sent to ' . count($list) . ' user(s).');

    case 'notif_delete':
        run("DELETE FROM notifications WHERE id=?", 'i', (int)($P['id'] ?? 0));
        a_back('success', 'Notification deleted.');

    case 'notif_purge':
        $n = run("DELETE FROM notifications WHERE is_read=1 AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        a_log('notif_purge', (string)$n);
        a_back('success', $n . ' old read notification(s) deleted.');

    // ---------------- SETTINGS ----------------
    case 'settings_push':   // v1.19 — Firebase push (index.php v9.22)
        if (!class_exists('Push')) a_back('danger', 'Push needs index.php v9.22 or newer.');
        Push::schema();
        if (!empty($P['fcm_clear'])) {
            foreach (['fcm_service_account', 'fcm_app_id', 'fcm_api_key', 'fcm_sender_id', 'fcm_at'] as $fk) setSetting($fk, '');
            a_back('success', 'Firebase settings removed — push is off.');
        }
        if (trim((string)($P['fcm_json'] ?? '')) !== '') { $fe = Push::saveAccount((string)$P['fcm_json']); if ($fe !== '') a_back('danger', $fe); }
        setSetting('fcm_app_id', substr(a_in('fcm_appid', 120), 0, 120));
        setSetting('fcm_api_key', substr(a_in('fcm_apikey', 120), 0, 120));
        setSetting('fcm_sender_id', preg_replace('/\D/', '', a_in('fcm_sender', 30)));
        a_log('settings_push', 'Firebase settings saved');
        if (!empty($P['fcm_test'])) {
            [$fs, , $fe] = Push::send((int)($_SESSION['user_id'] ?? 0), 0, 'Test notification', 'Push works: this pop-up came from the website.', '?page=dashboard', 'success');
            a_back($fs > 0 ? 'success' : 'danger', $fs > 0 ? 'Test sent to ' . $fs . ' phone(s).' : 'Test failed: ' . ($fe ?: '?'));
        }
        a_back('success', 'Firebase settings saved.');
    case 'company_target':   // v1.30 — monthly sales target of the whole company (command center)
        if ($aRoles && !$aSuper) a_back('danger', 'Only the super admin can set the company target.');
        setSetting('company_target_month', (string)max(0, round((float)preg_replace('/[^0-9.]/', '', (string)($P['target'] ?? '0')))));
        a_log('company_target', 'Monthly target ' . getSetting('company_target_month'));
        a_back('success', 'Company monthly target saved.');
    case 'settings_platform':
        $cp = (float)($P['platform_commission_percent'] ?? 0);
        if ($cp < 0 || $cp > 100) a_back('danger', 'Commission must be between 0 and 100.');
        setSetting('platform_commission_percent', (string)$cp);
        setSetting('min_withdrawal', (string)max(0, (int)($P['min_withdrawal'] ?? 5000)));
        foreach (['wd_platform_fee_pct', 'wd_sonic_fee_pct'] as $k)   // v1.18 — withdrawal fees chosen by the administrator
            if (isset($P[$k]) && trim((string)$P[$k]) !== '') setSetting($k, (string)max(0, min(50, round((float)$P[$k], 2))));
        setSetting('voucher_length', (string)max(6, min(12, (int)($P['voucher_length'] ?? 8))));
        if (isset($P['expiry_remind_min'])) setSetting('expiry_remind_min', (string)max(5, min(60, (int)$P['expiry_remind_min'])));   // v1.28 smart selling
        setSetting('sales_contact_phone', normalizePhone(a_in('sales_contact_phone', 20)));
        setSetting('allow_registration', !empty($P['allow_registration']) ? '1' : '0');
        setSetting('ssid_lock_enabled', !empty($P['ssid_lock_enabled']) ? '1' : '0');   // v1.3: pay per WiFi name (SSID)
        if (class_exists('Tv')) {   // v1.21 — TV connection + Happy New Year pop-up (index.php v9.24)
            $tvWas = Tv::on();
            setSetting('tv_enabled', !empty($P['tv_enabled']) ? '1' : '0');
            if ($tvWas !== Tv::on()) Tv::mikrotikRefresh();
            setSetting('ny_popup_on', !empty($P['ny_popup_on']) ? '1' : '0');
            setSetting('ny_popup_year', (string)max(2027, min(2100, (int)($P['ny_popup_year'] ?? 2027))));
            setSetting('ny_popup_msg', substr(trim(strip_tags((string)($P['ny_popup_msg'] ?? ''))), 0, 300));
        }
        if (($sn = a_in('site_name', 100)) !== '') setSetting('site_name', $sn);
        $note = '';
        $raw = a_in('omada_portal_auth_url', 255);
        $norm = $raw === '' ? '' : normalizeBrowserAuthUrl($raw);
        if ($raw !== '' && $norm === '') a_back('danger', 'Omada browserauth URL is not valid — e.g. https://omada.skytanzania.co.tz/portal/radius/browserauth');
        setSetting('omada_portal_auth_url', $norm);
        if (($wn = browserAuthUrlWarning(omadaPortalAuthUrl())) !== '') $note .= '<br><span class="text-danger">browserauth: ' . h($wn) . '</span>';
        if (getSetting('sonic_collect_endpoint') !== '') setSetting('sonic_collect_endpoint', '');
        if (!empty($P['sonic_keys_remove'])) { setSetting('sonic_api_key', ''); setSetting('sonic_api_secret', ''); }
        else foreach (['sonic_api_key' => 'sonic_api_key_in', 'sonic_api_secret' => 'sonic_api_secret_in'] as $k => $in) {
            $v = trim((string)($P[$in] ?? ''));
            if ($v === '') continue;
            if (preg_match('/[^\x21-\x7E]/', $v) || strlen($v) > 200) a_back('danger', 'Sonic Pesa key: invalid characters — copy it again from your Sonic Pesa dashboard.');
            setSetting($k, sealSecret($v));
        }
        if (!empty($P['sonic_test'])) { $tst = Payments::testConnection(); $note .= '<br>Sonic Pesa: ' . h($tst['msg']); }
        a_log('settings_platform', 'commission ' . $cp . '%, min wd ' . getSetting('min_withdrawal'));
        a_back('success', 'Settings saved.' . $note);

    case 'sonic_test':
        $tst = Payments::testConnection();
        a_back($tst['ok'] ? 'success' : 'danger', 'Sonic Pesa: ' . h($tst['msg']));

    case 'sonic_push_test':
        $tp = Payments::testPush(a_in('phone', 20), max(100, (int)($P['amount'] ?? 1000)));
        a_log('sonic_push_test', substr((string)$tp['msg'], 0, 250));
        a_back($tp['ok'] ? 'success' : 'danger', 'Sonic Pesa: ' . h($tp['msg']));

    case 'setting_save':
        $k = preg_replace('/[^A-Za-z0-9_.\-]/', '', a_in('key', 100));
        if ($k === '') a_back('danger', 'Setting name is required.');
        $v = (string)($P['value'] ?? '');
        if (a_isSecretKey($k) && $v === '' && empty($P['clear'])) a_back('info', 'Nothing changed (empty secret keeps the saved value).');
        setSetting($k, in_array($k, a_sealedKeys(), true) && $v !== '' ? sealSecret(trim($v)) : $v);
        if (($g = a_in('group', 50)) !== '') { try { run("UPDATE settings SET setting_group=? WHERE setting_key=?", 'ss', $g, $k); } catch (Throwable $e) {} }
        a_log('setting_save', $k . (a_isSecretKey($k) ? ' (secret)' : ' = ' . substr($v, 0, 120)));
        a_back('success', 'Setting "' . h($k) . '" saved.');

    case 'setting_delete':
        $k = a_in('key', 100);
        if (in_array($k, ['schema_version', 'site_name'], true)) a_back('danger', 'This setting cannot be deleted.');
        run("DELETE FROM settings WHERE setting_key=?", 's', $k);
        a_log('setting_delete', $k);
        a_back('success', 'Setting "' . h($k) . '" deleted.');

    // ---------------- SYSTEM ----------------
    case 'sys_hk':
        $r = Housekeeping::run(true);
        setSetting('hk_last_run', (string)time());
        a_log('sys_hk', json_encode($r));
        a_back('success', 'Housekeeping done: ' . h(json_encode($r)));

    case 'sys_poll':
        OmadaApi::$deadline = microtime(true) + workBudget(60);
        $n = Payments::pollPending(30, true);
        OmadaApi::$deadline = null;
        a_log('sys_poll', $n . ' confirmed');
        a_back('success', 'Unconfirmed payments checked with Sonic Pesa — ' . (int)$n . ' newly paid.');

    case 'sys_nudge':
        PaymentOps::nudgeLate(20);
        a_log('sys_nudge', 'reconnect paid customers');
        a_back('success', 'Paid customers that were not connected yet were sent to the access points again.');

    case 'sys_cleanup':
        $days = max(7, min(3650, (int)($P['days'] ?? 90)));
        $done = [];
        $del = function (string $label, string $sql) use (&$done, $days) { try { $done[] = $label . ': ' . run($sql, 'i', $days); } catch (Throwable $e) { $done[] = $label . ': –'; } };
        if (!empty($P['c_radius'])) $del('RADIUS log', "DELETE FROM hs_radius_log WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        if (!empty($P['c_activity'])) $del('Activity log', "DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        if (!empty($P['c_events'])) $del('Payment events', "DELETE FROM hs_payment_events WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        if (!empty($P['c_sessions'])) $del('Closed sessions', "DELETE FROM hs_sessions WHERE status<>'active' AND COALESCE(stopped_at, updated_at, started_at) < DATE_SUB(NOW(), INTERVAL ? DAY)");
        if (!empty($P['c_queue'])) { $del('Disconnect queue', "DELETE FROM hs_dae_queue WHERE status IN ('done','failed') AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
                                     $del('Omada jobs', "DELETE FROM hs_omada_jobs WHERE status IN ('done','expired') AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)"); }
        if (!empty($P['c_notif'])) $del('Read notifications', "DELETE FROM notifications WHERE is_read=1 AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        if (!empty($P['c_rate'])) $del('Rate limits', "DELETE FROM rate_limits WHERE window_start < DATE_SUB(NOW(), INTERVAL ? DAY)");
        if (!empty($P['c_visits'])) $del('Portal visitor days', "DELETE FROM hs_portal_visit_days WHERE day < DATE_SUB(CURDATE(), INTERVAL ? DAY)");   // v1.4 (unique visitors stay)
        a_log('sys_cleanup', 'older than ' . $days . ' days • ' . implode(', ', $done));
        a_back('success', 'Cleanup (older than ' . $days . ' days) — ' . h(implode(' • ', $done ?: ['nothing selected'])));

    case 'sys_optimize':
        $n = 0;
        foreach (a_rows("SELECT TABLE_NAME t FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()") as $t) { try { db()->query('OPTIMIZE TABLE `' . str_replace('`', '', $t['t']) . '`')->fetch_all(); $n++; } catch (Throwable $e) {} }
        a_log('sys_optimize', $n . ' tables');
        a_back('success', $n . ' tables optimised.');

    case 'sys_errors_clear':
        setSetting('server_errors', '[]');
        a_back('success', 'Error list cleared.');

    case 'sys_backup':
        @set_time_limit(0);
        a_log('sys_backup', 'Database backup downloaded');
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="skytanza_wifi_' . date('Ymd_His') . '.sql"');
        $db = db();
        echo "-- SkyTanza WiFi database backup " . date('Y-m-d H:i:s') . " (v" . APP_VERSION . ")\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
        foreach ($db->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetch_all() as $tr) {
            $t = str_replace('`', '', (string)$tr[0]);
            $cr = $db->query("SHOW CREATE TABLE `$t`")->fetch_row();
            echo "DROP TABLE IF EXISTS `$t`;\n" . $cr[1] . ";\n\n";
            $res = $db->query("SELECT * FROM `$t`", MYSQLI_USE_RESULT);
            $buf = []; $cols = null;
            while ($r = $res->fetch_assoc()) {
                if ($cols === null) $cols = '`' . implode('`,`', array_map(fn($c) => str_replace('`', '', $c), array_keys($r))) . '`';
                $buf[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : "'" . $db->real_escape_string((string)$v) . "'", array_values($r))) . ')';
                if (count($buf) >= 200) { echo "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $buf) . ";\n"; $buf = []; flush(); }
            }
            if ($buf) echo "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $buf) . ";\n";
            $res->free();
            echo "\n";
        }
        echo "SET FOREIGN_KEY_CHECKS=1;\n";
        exit;

    // ---------------- MY ACCOUNT ----------------
    case 'me_save':
        $fn = a_in('full_name', 100); $em = strtolower(a_in('email', 100)); $ph = normalizePhone(a_in('phone', 20));
        if ($fn === '' || !filter_var($em, FILTER_VALIDATE_EMAIL) || !preg_match('/^0\d{9}$/', $ph)) a_back('danger', 'Enter your name, a valid email and a phone like 0712345678.');
        if (a_row("SELECT id FROM users WHERE (email=? OR phone=?) AND id<>?", 'ssi', $em, $ph, $uidA)) a_back('danger', 'Email or phone is already used by another account.');
        run("UPDATE users SET full_name=?, email=?, phone=? WHERE id=?", 'sssi', $fn, $em, $ph, $uidA);
        $_SESSION['full_name'] = $fn;
        a_log('me_save', 'Profile updated');
        a_back('success', 'Profile saved.');

    case 'me_password':
        $cur = (string)($P['current'] ?? ''); $n1 = (string)($P['new'] ?? ''); $n2 = (string)($P['confirm'] ?? '');
        if (!password_verify($cur, (string)$me['password'])) a_back('danger', 'Current password is wrong.');
        if (strlen($n1) < 8) a_back('danger', 'New password: at least 8 characters.');
        if ($n1 !== $n2) a_back('danger', 'The two new passwords are different.');
        run("UPDATE users SET password=? WHERE id=?", 'si', password_hash($n1, PASSWORD_DEFAULT), $uidA);
        a_log('me_password', 'Password changed');
        a_back('success', 'Password changed.');

    // ---------------- v1.5 VOUCHER COMMISSION (same engine as index.php → Commissions) ----------------
    case 'cm_settings':
    case 'cm_seller_percent':
    case 'cm_backfill':
    case 'cm_generate':
    case 'cm_enforce':
    case 'cm_paid':
    case 'cm_waive':
    case 'cm_extend':
        if (!a_vc()) a_back('danger', 'Upload index.php v7.5.0 first (commission on every used voucher).', '?p=commissions');
        if ($act === 'cm_settings') {
            $pct = (float)($P['percent'] ?? 10);
            if ($pct < 0 || $pct > 100) a_back('danger', 'Commission must be between 0 and 100 %.', '?p=commissions');
            if (!empty($P['enabled']) && getSetting('voucher_commission_enabled', '1') !== '1') setSetting('vc_enabled_since', date('Y-m-d H:i:s'));
            setSetting('voucher_commission_enabled', !empty($P['enabled']) ? '1' : '0');
            setSetting('voucher_commission_percent', (string)$pct);
            setSetting('commission_grace_days', (string)max(0, min(28, (int)($P['grace'] ?? 3))));
            setSetting('commission_min_invoice', (string)max(0, (int)($P['min'] ?? 500)));
            if (isset($P['cycle'])) setSetting('commission_cycle', $P['cycle'] === 'grace' ? 'grace' : 'month_end');   // v1.27
            if (isset($P['warn_days'])) setSetting('commission_warn_days', (string)max(1, min(10, (int)$P['warn_days'])));
            a_log('cm_settings', 'Voucher commission ' . (!empty($P['enabled']) ? 'on' : 'off') . ' • ' . $pct . '% • grace ' . (int)($P['grace'] ?? 3) . ' d • min ' . (int)($P['min'] ?? 500));
            VoucherCommission::enforce();
            a_back('success', 'Commission settings saved.', '?p=commissions');
        }
        if ($act === 'cm_seller_percent') {
            $sid = (int)($P['seller'] ?? 0); $v = trim((string)($P['percent'] ?? ''));
            if (!a_val("SELECT 1 FROM users WHERE id=? AND user_type='seller'", 'i', $sid)) a_back('danger', 'Seller not found.', '?p=commissions');
            if ($v !== '' && ((float)$v < 0 || (float)$v > 100)) a_back('danger', 'Commission must be between 0 and 100 %.', '?p=commissions');
            run("UPDATE users SET voucher_commission_percent=? WHERE id=?", 'si', $v === '' ? null : (string)(float)$v, $sid);
            a_log('cm_seller_rate', '#' . $sid . ' → ' . ($v === '' ? 'default' : $v . '%'));
            a_back('success', 'Seller commission rate saved (applies to vouchers used from now on).', '?p=commissions');
        }
        if ($act === 'cm_backfill') {
            if (!VoucherCommission::enabled()) a_back('danger', 'Commission on vouchers is switched off.', '?p=commissions');
            $b = VoucherCommission::backfill(true);
            a_log('cm_backfill', $b['vouchers'] . ' voucher(s), ' . $b['sellers'] . ' seller(s), ' . money($b['amount']));
            a_back('success', h($b['vouchers'] . ' voucher(s) of ' . $b['sellers'] . ' seller(s) charged: ' . money($b['amount']) . ' commission. Sellers notified.'), '?p=commissions');
        }
        if ($act === 'cm_generate') {
            $n = VoucherCommission::generate(); setSetting('commission_month', date('Y-m')); $e = VoucherCommission::enforce();
            a_log('cm_generate', $n . ' invoice(s)');
            a_back('success', h($n . ' invoice(s) created • ' . $e['locked'] . ' seller(s) locked • ' . $e['unlocked'] . ' unlocked.'), '?p=commissions');
        }
        if ($act === 'cm_enforce') {
            $e = VoucherCommission::enforce(); VoucherCommission::pollPayments(10); VoucherCommission::sweep(true);
            a_back('success', h($e['locked'] . ' seller(s) locked • ' . $e['unlocked'] . ' unlocked • ' . $e['reminded'] . ' reminder(s).'), '?p=commissions');
        }
        $inv = a_row("SELECT * FROM hs_commission_invoices WHERE id=?", 'i', (int)($P['id'] ?? 0));
        if (!$inv || !in_array($inv['status'], ['unpaid', 'overdue'], true)) a_back('danger', 'Invoice not found or already closed.', '?p=commissions');
        if ($act === 'cm_paid') {
            $ok = VoucherCommission::adminPaid((int)$inv['id'], $uidA, substr('admin.php: ' . a_in('note', 200), 0, 300));
            a_log('cm_paid', 'Invoice #' . $inv['id'] . ' ' . money($inv['amount']) . ' marked paid');
            a_back($ok ? 'success' : 'danger', $ok ? 'Invoice marked paid — the seller is unlocked if nothing else is overdue.' : 'Could not mark the invoice paid.', '?p=commissions');
        }
        if ($act === 'cm_waive') {
            run("UPDATE hs_commission_invoices SET status='waived', admin_note=? WHERE id=?", 'si', 'Waived by admin ' . date('d M Y'), (int)$inv['id']);
            run("UPDATE hs_voucher_commissions SET status='waived' WHERE invoice_id=?", 'i', (int)$inv['id']);
            a_log('cm_waive', 'Invoice #' . $inv['id'] . ' seller #' . $inv['seller_id'] . ' ' . money($inv['amount']));
            VoucherCommission::enforce();
            a_back('success', 'Invoice waived.', '?p=commissions');
        }
        $due = date('Y-m-d 23:59:59', max(time(), strtotime((string)$inv['due_at'])) + 7 * 86400);   // cm_extend
        run("UPDATE hs_commission_invoices SET due_at=?, status='unpaid', reminded_at=NULL, admin_note=? WHERE id=?", 'ssi', $due, 'Due date extended to ' . date('d M Y', strtotime($due)), (int)$inv['id']);
        Notify::add((int)$inv['seller_id'], t('cm_extended_title'), sprintf(t('cm_extended_msg'), $inv['period_label'], date('d M Y', strtotime($due))), 'info', '?page=commission', 'calendar-plus');
        a_log('cm_extend', 'Invoice #' . $inv['id'] . ' → ' . $due);
        VoucherCommission::enforce();
        a_back('success', 'Due date extended by 7 days.', '?p=commissions');

    // ---------------- v1.7 — index.php v7.7 → v7.8.1 features ----------------
    case 'feat_save':
        $paIn = []; $paBad = [];
        foreach (preg_split('/[\s,;]+/', a_in('preauth_ips', 500)) as $pp) {
            $pp = trim($pp);
            if ($pp === '') continue;
            [$pip, $pm] = array_pad(explode('/', $pp, 2), 2, '32');
            if (filter_var(trim($pip), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && (int)$pm >= 1 && (int)$pm <= 32) $paIn[] = trim($pip) . '/' . (int)$pm; else $paBad[] = $pp;
        }
        if ($paBad) a_back('danger', 'Not a valid IPv4 range: ' . h(implode(', ', $paBad)), '?p=settings#features');
        setSetting('antishare_enabled', !empty($P['antishare']) ? '1' : '0');
        setSetting('voucher_qr_mode', in_array((string)($P['qr_mode'] ?? ''), ['both', 'wifi', 'auto'], true) ? (string)$P['qr_mode'] : 'both');
        setSetting('outage_comp_enabled', !empty($P['outage']) ? '1' : '0');
        setSetting('outage_min_minutes', (string)max(1, min(120, (int)($P['outage_min'] ?? 5))));
        setSetting('outage_max_hours', (string)max(1, min(720, (int)($P['outage_max'] ?? 72))));
        setSetting('omada_preauth_ips', $paIn ? implode(',', array_unique($paIn)) : (defined('OMADA_PREAUTH_IPS') ? OMADA_PREAUTH_IPS : ''));
        a_log('feat_save', 'antishare=' . getSetting('antishare_enabled', '1') . ' qr=' . getSetting('voucher_qr_mode', 'both') . ' outage=' . getSetting('outage_comp_enabled', '1')
            . ' min=' . getSetting('outage_min_minutes', '5') . ' max_h=' . getSetting('outage_max_hours', '72') . ' preauth=' . getSetting('omada_preauth_ips'));
        a_back('success', 'Saved: anti-sharing, voucher QR, outage compensation and pre-auth IP ranges.', '?p=settings#features');

    case 'preauth_all':
        if (!method_exists('OmadaProvision', 'applyFixedPreAuthAll')) a_back('danger', 'Upload index.php v7.7 or newer first.', '?p=settings#features');
        OmadaApi::$deadline = microtime(true) + workBudget(150);
        [$paOk, $paFail, $paLines] = OmadaProvision::applyFixedPreAuthAll();
        setSetting('preauth_all_last', date('Y-m-d H:i') . ' • ' . $paOk . ' OK • ' . $paFail . ' failed');
        a_log('preauth_all', $paOk . ' ok / ' . $paFail . ' failed');
        a_back($paFail ? 'warning' : 'success', h($paOk . ' Omada site(s) OK, ' . $paFail . ' failed.') . ($paLines ? '<br>' . implode('<br>', array_map('h', array_slice($paLines, 0, 60))) : ''), '?p=settings#features');

    case 'outage_close':
        if (!class_exists('Outage') || !Outage::ready()) a_back('danger', 'Upload index.php v7.7 or newer first.', '?p=outages');
        $ou = a_row("SELECT * FROM hs_outages WHERE id=? AND status='open'", 'i', (int)($P['id'] ?? 0));
        if (!$ou) a_back('danger', 'Outage not found or already closed.', '?p=outages');
        $ouR = Outage::close($ou, time(), 'admin');
        a_log('outage_close', 'Outage #' . $ou['id'] . ' access point #' . $ou['device_id'] . ' → ' . $ouR['n'] . ' voucher(s), ' . $ouR['min'] . ' min');
        a_back('success', h('Outage closed: ' . $ouR['n'] . ' voucher(s) got ' . $ouR['min'] . ' minute(s) back.'), '?p=outages');

    case 'privacy_save':
        if (!class_exists('Privacy')) a_back('danger', 'Upload index.php v7.8 or newer first.', '?p=privacy');
        $pvTxt = !empty($P['reset']) ? '' : trim(str_replace("\r\n", "\n", (string)($P['text'] ?? '')));
        if (strlen($pvTxt) > 60000) $pvTxt = function_exists('mb_strcut') ? mb_strcut($pvTxt, 0, 60000, 'UTF-8') : substr($pvTxt, 0, 60000);
        if ($pvTxt === trim(Privacy::defaultText())) $pvTxt = '';
        setSetting('privacy_policy_text', $pvTxt);
        if (!empty($P['reaccept']) || !empty($P['reset'])) setSetting('privacy_policy_updated', date('Y-m-d H:i'));
        a_log('privacy_save', !empty($P['reset']) ? 'reset to default' : strlen($pvTxt) . ' chars' . (!empty($P['reaccept']) ? ' • sellers asked to accept again' : ''));
        a_back('success', 'Privacy Policy saved' . (!empty($P['reaccept']) || !empty($P['reset']) ? ' — every seller is asked to read and accept it again.' : '.'), '?p=privacy');

    case 'privacy_reask':
        if (!class_exists('Privacy')) a_back('danger', 'Upload index.php v7.8 or newer first.', '?p=privacy');
        setSetting('privacy_policy_updated', date('Y-m-d H:i'));
        a_log('privacy_reask', 'new version ' . Privacy::version());
        a_back('success', 'New Privacy Policy version — every seller sees "Read & accept" on the website until they agree.', '?p=privacy');

    default:
        a_back('warning', 'Unknown action.');
    }
    } catch (Throwable $e) {
        try { db()->rollback(); } catch (Throwable $t) {}
        error_log('admin.php ' . $act . ': ' . $e->getMessage() . ' @' . $e->getLine());
        a_back('danger', 'Error: ' . h($e->getMessage()));
    }
}

// ---- CSV exports (GET, admin only) ----
if ($isAdm && isset($_GET['export'])) {
    $ex = (string)$_GET['export'];
    if ($aRoles && !$aSuper) {   // v1.16 — CSV exports follow the same permissions as their pages
        $exNeed = ['users' => 'sellers', 'clients' => 'payments', 'transactions' => 'payments', 'orders' => 'payments', 'vouchers' => 'vouchers', 'vcommission' => 'commissions',
                   'cinvoices' => 'commissions', 'earnings' => 'platform_earnings', 'visitors' => 'reports', 'withdrawals' => 'payments', 'purchases_monthly' => 'payments'][$ex] ?? 'settings';
        if (!Roles::can($exNeed)) a_go(a_ret(''), 'danger', 'Your role (' . Roles::label(Roles::myRole()) . ') does not have permission for this export.');
    }
    if ($ex === 'purchases_monthly') {   // v1.30 — company report: completed purchases of every month
        $pmx = []; foreach (a_purchMonths() as $m => $x) $pmx[] = [$m, $x['n'], round($x['mm'], 2), round($x['vc'], 2), round($x['tot'], 2), $aSeeEarn ? round($x['com'], 2) : '', $aSeeEarn ? round(max(0, $x['tot'] - $x['com']), 2) : ''];
        a_csv('purchases_monthly_' . date('Ymd') . '.csv', ['Month', 'Purchases', 'Mobile money', 'Vouchers', 'Total purchases', 'Platform commission', 'Sellers share'], $pmx);
    }
    if ($ex === 'users') a_csv('users_' . date('Ymd') . '.csv', ['ID', 'Username', 'Full name', 'Email', 'Phone', 'Type', 'Status', 'Balance', 'Last login', 'Created'],
        a_rows("SELECT id, username, full_name, email, phone, user_type, status, balance, last_login, created_at FROM users ORDER BY id"));
    if ($ex === 'clients') a_csv('clients_' . date('Ymd') . '.csv', ['Phone', 'Orders', 'Paid orders', 'Total paid', 'First', 'Last'],
        a_rows("SELECT phone, COUNT(*), SUM(status='paid'), COALESCE(SUM(IF(status='paid',amount,0)),0), MIN(created_at), MAX(created_at) FROM hs_orders WHERE phone IS NOT NULL AND phone<>'' GROUP BY phone ORDER BY MAX(created_at) DESC"));
    if ($ex === 'transactions') a_csv('transactions_' . date('Ymd') . '.csv', ['ID', 'Ref', 'Seller', 'Type', 'Method', 'Amount', 'Status', 'Phone', 'Notes', 'Created', 'Completed'],
        a_rows("SELECT t.id, t.transaction_ref, u.username, t.type, t.payment_method, t.amount, t.status, t.payment_phone, t.notes, t.created_at, t.completed_at FROM transactions t LEFT JOIN users u ON u.id=t.seller_id ORDER BY t.id DESC LIMIT 50000"));
    if ($ex === 'orders') a_csv('payments_' . date('Ymd') . '.csv', ['ID', 'Ref', 'Seller', 'Package', 'Phone', 'Amount', 'Status', 'Sonic status', 'Gateway ref', 'MAC', 'Created', 'Paid'],
        a_rows("SELECT o.id, o.order_ref, u.username, o.pkg_name, o.phone, o.amount, o.status, o.sp_status, o.gateway_ref, o.client_mac, o.created_at, o.paid_at FROM hs_orders o LEFT JOIN users u ON u.id=o.seller_id ORDER BY o.id DESC LIMIT 50000"));
    if ($ex === 'vouchers') {
        $w = []; $ty = ''; $pa = [];
        if (($b = a_str('batch', 30)) !== '') { $w[] = 'v.batch=?'; $ty .= 's'; $pa[] = $b; }
        if (($s = a_int('seller')) > 0) { $w[] = 'v.seller_id=?'; $ty .= 'i'; $pa[] = $s; }
        if (($st = a_str('status', 20)) !== '') {   // v1.8 — e.g. a copy of the expired vouchers before deleting them
            $sts = array_values(array_intersect(explode(',', $st), ['available', 'sold', 'active', 'expired', 'exhausted', 'blocked', 'cancelled']));
            if ($sts) { $w[] = 'v.status IN (' . implode(',', array_fill(0, count($sts), '?')) . ')'; $ty .= str_repeat('s', count($sts)); array_push($pa, ...$sts); }
        }
        a_csv('vouchers_' . date('Ymd') . '.csv', ['ID', 'Code', 'Seller', 'Package', 'Batch', 'Price', 'Minutes', 'Status', 'Source', 'Phone', 'First used', 'Expires', 'Created', 'WiFi name'],
            a_rows("SELECT v.id, v.code, u.username, p.name, v.batch, v.price, v.duration_minutes, v.status, v.source, v.sold_to_phone, v.first_used_at, v.expires_at, v.created_at, v.ssid_lock
                    FROM hs_vouchers v LEFT JOIN users u ON u.id=v.seller_id LEFT JOIN hs_packages p ON p.id=v.package_id" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY v.id DESC LIMIT 50000", $ty, ...$pa));
    }
    if ($ex === 'vcommission' && a_vc()) {   // v1.5 — every charged voucher
        $w = []; $ty = ''; $pa = [];
        if (($s1 = a_int('seller')) > 0) { $w[] = 'c.seller_id=?'; $ty .= 'i'; $pa[] = $s1; }
        if (in_array($st1 = a_str('status', 10), ['open', 'invoiced', 'paid', 'waived'], true)) { $w[] = 'c.status=?'; $ty .= 's'; $pa[] = $st1; }
        a_csv('voucher_commission_' . date('Ymd') . '.csv', ['ID', 'Voucher', 'Seller', 'Used', 'Charged', 'Price', 'Percent', 'Commission', 'Source', 'Status', 'Invoice', 'Invoice label'],
            a_rows("SELECT c.id, c.code, u.username, c.used_at, c.accrued_at, c.sale_amount, c.percent, c.amount, c.source, c.status, c.invoice_id, i.period_label
                    FROM hs_voucher_commissions c LEFT JOIN users u ON u.id=c.seller_id LEFT JOIN hs_commission_invoices i ON i.id=c.invoice_id" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY c.id DESC LIMIT 100000", $ty, ...$pa));
    }
    if ($ex === 'cinvoices' && a_has('hs_commission_invoices')) a_csv('commission_invoices_' . date('Ymd') . '.csv', ['ID', 'Seller', 'Label', 'Kind', 'Vouchers', 'Sales', 'Percent', 'Amount', 'Status', 'Due', 'Paid at', 'Paid via', 'Created', 'Note'],
        a_rows("SELECT i.id, u.username, i.period_label, " . (a_vc() ? 'i.kind, i.vouchers_n' : "'monthly', 0") . ", i.sales_amount, i.percent, i.amount, i.status, i.due_at, i.paid_at, i.paid_via, i.created_at, i.admin_note
                FROM hs_commission_invoices i LEFT JOIN users u ON u.id=i.seller_id ORDER BY i.id DESC"));
    if ($ex === 'earnings') {
        $out = [];
        for ($i = 23; $i >= 0; $i--) {
            $f = date('Y-m-01 00:00:00', strtotime("first day of -$i month")); $t = date('Y-m-01 00:00:00', strtotime('+1 month', strtotime($f)));
            $e = a_earn($f, $t);
            $out[] = [date('Y-m', strtotime($f)), $e['gross'], $e['voucher_gross'], $e['commission'], $e['voucher_com'], $e['wd_fees'], $e['total'], $e['sonic'], $e['voucher_paid']];
        }
        $e = a_earn(); $out[] = ['ALL TIME', $e['gross'], $e['voucher_gross'], $e['commission'], $e['voucher_com'], $e['wd_fees'], $e['total'], $e['sonic'], $e['voucher_paid']];
        a_csv('platform_earnings_' . date('Ymd') . '.csv', ['Month', 'Gross sales', 'of which voucher sales', 'Sales commission', a_vc() ? 'Voucher commission (charged)' : 'Voucher commission (paid)', 'Withdrawal fees (platform)', 'Platform earnings', 'Sonic Pesa fees (NOT counted)', 'Voucher commission collected'], $out);
    }
    if ($ex === 'visitors') a_csv('portal_visitors_' . date('Ymd') . '.csv', ['MAC', 'Access point', 'Seller', 'WiFi name', 'Access point type', 'IP', 'Visits', 'First visit', 'Last visit', 'Paid orders'],   // v1.4
        a_rows("SELECT v.mac, d.device_name, u.username, v.ssid, v.vendor, v.ip, v.visits, v.first_seen, v.last_seen, (SELECT COUNT(*) FROM hs_orders o WHERE o.client_mac=v.mac AND o.status='paid')
                FROM hs_portal_visitors v LEFT JOIN hs_devices d ON d.id=v.device_id LEFT JOIN users u ON u.id=v.seller_id ORDER BY v.last_seen DESC LIMIT 100000"));
    if ($ex === 'withdrawals') a_csv('withdrawals_' . date('Ymd') . '.csv', ['ID', 'Seller', 'Amount', 'Fee', 'Net', 'Method', 'Account', 'Name', 'Status', 'Sonic ID', 'Notes', 'Created', 'Processed'],
        a_rows("SELECT w.id, u.username, w.amount, w.fee, w.net_amount, w.method, w.account_number, w.account_name, w.status, w.sonic_pesa_withdrawal_id, w.admin_notes, w.created_at, w.processed_at FROM withdrawals w LEFT JOIN users u ON u.id=w.user_id ORDER BY w.id DESC"));
}

// ---- v1.30: command center charts (every 60 s, and when the range changes) ----
if ($isAdm && ($_GET['json'] ?? '') === 'charts') {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    if (function_exists('session_write_close')) session_write_close();
    try { echo json_encode(['ok' => true] + a_charts((string)($_GET['range'] ?? '30d'), $aSeeEarn), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    catch (Throwable $e) { error_log('admin charts: ' . $e->getMessage()); echo json_encode(['ok' => false, 'error' => 'charts']); }
    exit;
}
// ---- v1.29: live dashboard (every 10 s while the page is open — no refresh needed) ----
if ($isAdm && ($_GET['json'] ?? '') === 'dash') {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    if (function_exists('session_write_close')) session_write_close();
    try { echo json_encode(['ok' => true] + a_dashLive($aSeeEarn), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    catch (Throwable $e) { error_log('admin live: ' . $e->getMessage()); echo json_encode(['ok' => false]); }
    exit;
}
// ---- v1.4: live captive portal visitor counter (Portal visitors page, every 30 s) ----
if ($isAdm && ($_GET['json'] ?? '') === 'visitors') {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode(['ok' => true, 'stats' => PortalVisitors::stats(), 'at' => date('H:i:s')]);
    exit;
}

// ============================================================
// PAGES
// ============================================================
$A_LOGO = '<svg viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12 18.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3z"/><path class="wv w1" d="M7.4 14.5a6.5 6.5 0 0 1 9.2 0L15 16.1a4.2 4.2 0 0 0-6 0z"/><path class="wv w2" d="M4.2 11.3a11 11 0 0 1 15.6 0l-1.6 1.6a8.7 8.7 0 0 0-12.4 0z"/><path class="wv w3" d="M1 8.1a15.6 15.6 0 0 1 22 0l-1.6 1.6a13.3 13.3 0 0 0-18.8 0z"/></svg>';
function a_head(): string {
    return '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
         . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap">'
         . '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">'
         . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">'
         . '<script>try{const t=localStorage.getItem(\'sky_adm_theme\');if(t)document.documentElement.setAttribute(\'data-bs-theme\',t);if(localStorage.getItem(\'sky_adm_mini\')===\'1\')document.documentElement.classList.add(\'mini\')}catch(e){}</script>';
}
/** v1.1 design system — tokens, light + dark themes, Bootstrap re-skin. */
function a_cssBase(): string {
    return <<<'CSS'
:root,[data-bs-theme=dark]{--bg:#070b14;--side:#0a0f1c;--card:#0e1526;--card-2:#131c31;--line:rgba(148,163,184,.10);--line-2:rgba(148,163,184,.18);--txt:#e6ebf5;--txt-2:#c1cbdd;--mut:#8796b0;--emph:#fff;
 --pri:#6d8cff;--pri-rgb:109,140,255;--pri-2:#9b6bff;--glow:rgba(109,140,255,.4);
 --ok:#34d399;--ok-rgb:52,211,153;--warn:#fbbf24;--warn-rgb:251,191,36;--bad:#fb7185;--bad-rgb:251,113,133;--info:#38bdf8;--info-rgb:56,189,248;--vio:#a78bfa;--vio-rgb:167,139,250;--neu:#94a3b8;--neu-rgb:148,163,184;
 --sh:0 1px 0 rgba(255,255,255,.035) inset,0 12px 32px -22px rgba(0,0,0,.95);--sh-lg:0 30px 80px -28px rgba(0,0,0,.9);
 --bs-body-bg:var(--bg);--bs-body-color:var(--txt);--bs-emphasis-color:var(--emph);--bs-heading-color:var(--emph);--bs-secondary-color:var(--mut);--bs-border-color:var(--line-2);--bs-border-color-translucent:var(--line-2);
 --bs-secondary-bg:var(--card-2);--bs-tertiary-bg:var(--card-2);--bs-link-color:#8ea6ff;--bs-link-color-rgb:142,166,255;--bs-link-hover-color:#b9c7ff;--bs-link-hover-color-rgb:185,199,255;--bs-code-color:#f0abfc;color-scheme:dark}
[data-bs-theme=light]{--bg:#f3f5fa;--side:#ffffff;--card:#ffffff;--card-2:#f6f8fc;--line:#e8ecf4;--line-2:#dbe1ec;--txt:#0f172a;--txt-2:#334155;--mut:#64748b;--emph:#0b1220;
 --pri:#4f6bff;--pri-rgb:79,107,255;--pri-2:#8b5cf6;--glow:rgba(79,107,255,.3);
 --ok:#059669;--ok-rgb:5,150,105;--warn:#c2410c;--warn-rgb:217,119,6;--bad:#e11d48;--bad-rgb:225,29,72;--info:#0369a1;--info-rgb:2,132,199;--vio:#7c3aed;--vio-rgb:124,58,237;--neu:#475569;--neu-rgb:100,116,139;
 --sh:0 1px 2px rgba(15,23,42,.04),0 10px 30px -20px rgba(15,23,42,.25);--sh-lg:0 30px 80px -30px rgba(15,23,42,.35);
 --bs-body-bg:var(--bg);--bs-body-color:var(--txt);--bs-emphasis-color:var(--emph);--bs-heading-color:var(--emph);--bs-secondary-color:var(--mut);--bs-border-color:var(--line-2);--bs-border-color-translucent:var(--line-2);
 --bs-secondary-bg:var(--card-2);--bs-tertiary-bg:var(--card-2);--bs-link-color:#3f5bf0;--bs-link-color-rgb:63,91,240;--bs-link-hover-color:#2b44c9;--bs-link-hover-color-rgb:43,68,201;--bs-code-color:#a21caf;color-scheme:light}
body{background:var(--bg);color:var(--txt);font-family:Inter,system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;font-size:14px;line-height:1.5;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;font-feature-settings:'cv11','ss01','ss03'}
a{text-decoration:none}a:hover{text-decoration:underline;text-underline-offset:3px}
h1,h2,h3,h4,h5,h6,.h4,.h5,.h6{letter-spacing:-.015em}
.mono{font-family:'JetBrains Mono',ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.82em;letter-spacing:-.01em}
.mut,.text-secondary{color:var(--mut)!important}.text-body-emphasis{color:var(--emph)!important}
.table td,.stat .v,.num,.big{font-variant-numeric:tabular-nums}
::selection{background:rgba(var(--pri-rgb),.32)}
*{scrollbar-width:thin;scrollbar-color:var(--line-2) transparent}
::-webkit-scrollbar{width:10px;height:10px}::-webkit-scrollbar-thumb{background:var(--line-2);border-radius:10px;border:3px solid transparent;background-clip:content-box}
/* logo */
.logo{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,var(--pri),var(--pri-2));display:inline-grid;place-items:center;flex:none;color:#fff;box-shadow:0 10px 24px -10px var(--glow),inset 0 1px 0 rgba(255,255,255,.25)}
.logo svg{width:22px;height:22px;overflow:visible}.logo .wv{opacity:.35;animation:lgWave 2.4s ease-in-out infinite}.logo .w2{animation-delay:.3s}.logo .w3{animation-delay:.6s}
@keyframes lgWave{0%,100%{opacity:.35}40%,60%{opacity:1}}
/* buttons */
.btn{--bs-btn-font-weight:600;border-radius:10px;letter-spacing:-.005em;transition:filter .15s,background-color .15s,border-color .15s,color .15s,box-shadow .15s}
.btn-sm{--bs-btn-padding-y:.32rem;--bs-btn-padding-x:.7rem;--bs-btn-font-size:.8rem;border-radius:8px}
.btn-xs{padding:.18rem .5rem;font-size:.74rem;border-radius:7px}
.btn-primary{--bs-btn-color:#fff;--bs-btn-hover-color:#fff;--bs-btn-active-color:#fff;--bs-btn-disabled-color:#fff;background:linear-gradient(135deg,var(--pri),var(--pri-2))!important;border:0;box-shadow:0 8px 20px -10px var(--glow),inset 0 1px 0 rgba(255,255,255,.18)}
.btn-primary:hover{filter:brightness(1.08)}
.btn-outline-secondary{--bs-btn-color:var(--txt-2);--bs-btn-border-color:var(--line-2);--bs-btn-hover-bg:var(--card-2);--bs-btn-hover-color:var(--emph);--bs-btn-hover-border-color:var(--line-2);--bs-btn-active-bg:var(--card-2);--bs-btn-active-color:var(--emph);--bs-btn-active-border-color:var(--line-2);background:var(--card)}
.btn-outline-primary{--bs-btn-color:var(--pri);--bs-btn-border-color:rgba(var(--pri-rgb),.45);--bs-btn-hover-bg:rgba(var(--pri-rgb),.12);--bs-btn-hover-color:var(--pri);--bs-btn-hover-border-color:var(--pri);--bs-btn-active-bg:rgba(var(--pri-rgb),.18);--bs-btn-active-color:var(--pri)}
.btn-outline-success{--bs-btn-color:var(--ok);--bs-btn-border-color:rgba(var(--ok-rgb),.45);--bs-btn-hover-bg:rgba(var(--ok-rgb),.12);--bs-btn-hover-color:var(--ok);--bs-btn-hover-border-color:var(--ok)}
.btn-outline-danger{--bs-btn-color:var(--bad);--bs-btn-border-color:rgba(var(--bad-rgb),.45);--bs-btn-hover-bg:rgba(var(--bad-rgb),.12);--bs-btn-hover-color:var(--bad);--bs-btn-hover-border-color:var(--bad)}
.btn-outline-warning{--bs-btn-color:var(--warn);--bs-btn-border-color:rgba(var(--warn-rgb),.45);--bs-btn-hover-bg:rgba(var(--warn-rgb),.12);--bs-btn-hover-color:var(--warn);--bs-btn-hover-border-color:var(--warn)}
.btn-outline-info{--bs-btn-color:var(--info);--bs-btn-border-color:rgba(var(--info-rgb),.45);--bs-btn-hover-bg:rgba(var(--info-rgb),.12);--bs-btn-hover-color:var(--info);--bs-btn-hover-border-color:var(--info)}
.btn-danger{background:var(--bad);border-color:var(--bad)}.btn-success{background:var(--ok);border-color:var(--ok)}
/* forms */
.form-control,.form-select{background-color:var(--card-2);border-color:var(--line-2);border-radius:10px;color:var(--txt);transition:border-color .15s,box-shadow .15s}
.form-control-sm,.form-select-sm{border-radius:8px}
.form-control:focus,.form-select:focus{border-color:rgba(var(--pri-rgb),.65);box-shadow:0 0 0 4px rgba(var(--pri-rgb),.16);background-color:var(--card-2);color:var(--txt)}
.form-control::placeholder{color:var(--mut);opacity:.8}
.form-label{font-weight:600;color:var(--txt-2);margin-bottom:.3rem}
.form-check-input{background-color:var(--card-2);border-color:var(--line-2)}.form-check-input:checked{background-color:var(--pri);border-color:var(--pri)}
.form-check-input:focus{box-shadow:0 0 0 4px rgba(var(--pri-rgb),.16);border-color:var(--pri)}
.input-group-text{background:var(--card-2);border-color:var(--line-2);color:var(--mut)}
/* badges — soft pills */
.badge{font-weight:600;font-size:.7rem;padding:.36em .64em;border-radius:999px;letter-spacing:.01em;vertical-align:middle}
.badge.text-bg-success{background:rgba(var(--ok-rgb),.14)!important;color:var(--ok)!important;box-shadow:inset 0 0 0 1px rgba(var(--ok-rgb),.28)}
.badge.text-bg-primary{background:rgba(var(--pri-rgb),.15)!important;color:var(--pri)!important;box-shadow:inset 0 0 0 1px rgba(var(--pri-rgb),.3)}
.badge.text-bg-info{background:rgba(var(--info-rgb),.14)!important;color:var(--info)!important;box-shadow:inset 0 0 0 1px rgba(var(--info-rgb),.28)}
.badge.text-bg-warning{background:rgba(var(--warn-rgb),.15)!important;color:var(--warn)!important;box-shadow:inset 0 0 0 1px rgba(var(--warn-rgb),.3)}
.badge.text-bg-danger{background:rgba(var(--bad-rgb),.14)!important;color:var(--bad)!important;box-shadow:inset 0 0 0 1px rgba(var(--bad-rgb),.3)}
.badge.text-bg-secondary,.badge.text-bg-light{background:rgba(var(--neu-rgb),.14)!important;color:var(--neu)!important;box-shadow:inset 0 0 0 1px rgba(var(--neu-rgb),.24)}
.badge.text-bg-dark{background:rgba(var(--neu-rgb),.22)!important;color:var(--txt-2)!important;box-shadow:inset 0 0 0 1px rgba(var(--neu-rgb),.3)}
.badge.rounded-pill{min-width:22px}
/* alerts */
.alert{border-radius:12px;border:1px solid var(--line-2);border-left-width:4px;color:var(--txt);background:var(--card)}
.alert-success{background:rgba(var(--ok-rgb),.09);border-color:rgba(var(--ok-rgb),.32);border-left-color:var(--ok)}
.alert-danger{background:rgba(var(--bad-rgb),.09);border-color:rgba(var(--bad-rgb),.32);border-left-color:var(--bad)}
.alert-warning{background:rgba(var(--warn-rgb),.09);border-color:rgba(var(--warn-rgb),.32);border-left-color:var(--warn)}
.alert-info{background:rgba(var(--info-rgb),.09);border-color:rgba(var(--info-rgb),.32);border-left-color:var(--info)}
.alert-secondary{background:var(--card-2);border-left-color:var(--neu)}
.alert .alert-link,.alert a{color:var(--bs-link-color)}
.alert-dismissible .btn-close{padding:.85rem 1rem}
CSS;
}
function a_cssMain(): string {
    return <<<'CSS'
/* layout — sidebar v1.2 */
[data-bs-theme=dark]{--side:#090e1a;--side-2:#0c1324}[data-bs-theme=light]{--side:#ffffff;--side-2:#f7f8fc}
.side{position:fixed;inset:0 auto 0 0;width:272px;z-index:1040;display:flex;flex-direction:column;border-right:1px solid var(--line);
 background:radial-gradient(420px 260px at -10% -6%,rgba(var(--pri-rgb),.16),transparent 62%),linear-gradient(180deg,var(--side) 0%,var(--side-2) 100%);transition:width .2s ease,transform .22s ease}
.side-head{display:flex;align-items:center;gap:8px;padding:16px 14px 12px 18px;border-bottom:1px solid var(--line)}
.side-brand{display:flex;align-items:center;gap:12px;color:inherit;min-width:0;flex:1}.side-brand:hover{text-decoration:none}
.side-brand .bt{min-width:0}.side-brand b{display:block;font-size:.98rem;letter-spacing:-.02em;color:var(--emph);line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.side-brand small{display:flex;align-items:center;gap:6px;color:var(--mut);font-size:.72rem;margin-top:2px;white-space:nowrap}
.env{font-size:.6rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:.12rem .42rem;border-radius:6px;color:var(--pri);background:rgba(var(--pri-rgb),.14);box-shadow:inset 0 0 0 1px rgba(var(--pri-rgb),.28)}
.side-tg{width:28px;height:28px;place-items:center;border-radius:8px;border:1px solid var(--line-2);background:transparent;color:var(--mut);font-size:.7rem;flex:none;transition:background .15s,color .15s,transform .2s}
.side-tg:hover{background:var(--card-2);color:var(--emph)}
.side-nav{flex:1;overflow-y:auto;overflow-x:hidden;padding:6px 12px 22px;scrollbar-width:none;-webkit-mask-image:linear-gradient(180deg,#000 calc(100% - 26px),transparent);mask-image:linear-gradient(180deg,#000 calc(100% - 26px),transparent)}.side-nav::-webkit-scrollbar{display:none}
.side .grp{display:flex;align-items:center;gap:10px;font-size:.62rem;letter-spacing:.12em;text-transform:uppercase;color:var(--mut);font-weight:700;margin:18px 8px 7px;white-space:nowrap}
.side .grp::after{content:'';flex:1;height:1px;background:linear-gradient(90deg,var(--line-2),transparent)}
.side a.nl{position:relative;display:flex;align-items:center;gap:11px;padding:5px 8px;margin:2px 0;border-radius:11px;color:var(--txt-2);font-weight:500;font-size:.865rem;white-space:nowrap;transition:background .15s,color .15s}
.side a.nl .ni{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex:none;background:rgba(var(--neu-rgb),.08);box-shadow:inset 0 0 0 1px rgba(var(--neu-rgb),.10);transition:background .15s,box-shadow .15s}
.side a.nl .ni i{font-size:.8rem;color:var(--mut);transition:color .15s}
.side a.nl .nt{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis}
.side a.nl:hover{background:rgba(var(--pri-rgb),.07);color:var(--emph);text-decoration:none}
.side a.nl:hover .ni{background:rgba(var(--pri-rgb),.14);box-shadow:inset 0 0 0 1px rgba(var(--pri-rgb),.25)}.side a.nl:hover .ni i{color:var(--pri)}
.side a.nl.on{background:linear-gradient(90deg,rgba(var(--pri-rgb),.16),rgba(var(--pri-rgb),.05));color:var(--emph);font-weight:650;box-shadow:inset 0 0 0 1px rgba(var(--pri-rgb),.16)}
.side a.nl.on .ni{background:linear-gradient(135deg,var(--pri),var(--pri-2));box-shadow:0 6px 16px -6px var(--glow)}.side a.nl.on .ni i{color:#fff}
.side a.nl.on::before{content:'';position:absolute;left:-12px;top:9px;bottom:9px;width:3px;border-radius:0 4px 4px 0;background:linear-gradient(var(--pri),var(--pri-2))}
.side a.nl .badge{margin-left:auto;font-size:.66rem;min-width:22px;padding:.3em .55em}
.side a.nl.ext{font-size:.82rem;color:var(--mut)}.side a.nl.ext .ni{background:transparent;box-shadow:none}
.side a.nl.ext::after{content:'\f08e';font-family:'Font Awesome 6 Free';font-weight:900;font-size:.58rem;margin-left:auto;color:var(--mut);opacity:0;transition:opacity .15s}.side a.nl.ext:hover::after{opacity:.8}
.side-status{margin:0 12px 10px;padding:11px 12px;border-radius:14px;background:color-mix(in srgb,var(--card) 82%,transparent);border:1px solid var(--line)}
.side-status .sh{display:flex;align-items:center;gap:8px;font-size:.72rem;font-weight:650;color:var(--txt-2);margin-bottom:8px;white-space:nowrap}
.pulse{width:8px;height:8px;border-radius:50%;background:var(--ok);box-shadow:0 0 0 0 rgba(var(--ok-rgb),.6);animation:pulse 2s infinite;flex:none}
.pulse.off{background:var(--neu);animation:none}
@keyframes pulse{0%{box-shadow:0 0 0 0 rgba(var(--ok-rgb),.55)}70%{box-shadow:0 0 0 7px rgba(var(--ok-rgb),0)}100%{box-shadow:0 0 0 0 rgba(var(--ok-rgb),0)}}
.side-status .sg{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
.side-status .sg a{display:block;text-align:center;padding:6px 4px;border-radius:9px;background:var(--card-2);color:inherit}.side-status .sg a:hover{text-decoration:none;background:rgba(var(--pri-rgb),.1)}
.side-status .sg b{display:block;font-size:.92rem;color:var(--emph);font-variant-numeric:tabular-nums;line-height:1.2}.side-status .sg small{font-size:.62rem;color:var(--mut);text-transform:uppercase;letter-spacing:.06em}
.side-user{border-top:1px solid var(--line);padding:12px 14px;display:flex;align-items:center;gap:10px}
.side-user .avw{position:relative;flex:none}.side-user .avw::after{content:'';position:absolute;right:-2px;bottom:-2px;width:11px;height:11px;border-radius:50%;background:var(--ok);border:2px solid var(--side-2)}
.side-user .nm{font-weight:650;color:var(--emph);font-size:.86rem;line-height:1.2}.side-user .rl{font-size:.71rem;color:var(--mut)}
.side-user .icon-btn{width:32px;height:32px}
@media(max-height:780px),(max-width:991.98px){.side-status{display:none}}
/* collapsed (icons only) — desktop */
@media(min-width:992px){
 html.mini .side{width:80px}html.mini .main{margin-left:80px}
 html.mini .side-head{flex-direction:column;padding:16px 0 12px;gap:10px}html.mini .side-brand{flex:none}html.mini .side-brand .bt{display:none}
 html.mini .side-tg i{transform:rotate(180deg)}
 html.mini .side .grp{justify-content:center;margin:14px 0 6px;font-size:0}html.mini .side .grp::after{flex:0 0 26px}
 html.mini .side a.nl{justify-content:center;padding:6px 0}html.mini .side a.nl .nt,html.mini .side a.nl.ext::after{display:none}
 html.mini .side a.nl .badge{position:absolute;top:0;right:6px;min-width:17px;padding:.22em .4em;font-size:.58rem}
 html.mini .side a.nl.on::before{left:-12px}
 html.mini .side-status{display:none}html.mini .side-user{flex-direction:column;padding:12px 0;gap:8px}html.mini .side-user .min-w-0{display:none}
}
.av{width:36px;height:36px;border-radius:10px;display:inline-grid;place-items:center;font-weight:700;color:#fff;background:linear-gradient(135deg,var(--pri),var(--pri-2));flex:none;font-size:.9rem}
.av.sm{width:28px;height:28px;border-radius:8px;font-size:.74rem}
.icon-btn{width:34px;height:34px;display:inline-grid;place-items:center;border-radius:9px;border:1px solid var(--line-2);background:var(--card);color:var(--txt-2);transition:background .15s,color .15s}
.icon-btn:hover{background:var(--card-2);color:var(--emph);text-decoration:none}
.main{margin-left:272px;min-height:100vh;display:flex;flex-direction:column;transition:margin-left .2s ease}
.top{position:sticky;top:0;z-index:1030;background:color-mix(in srgb,var(--bg) 80%,transparent);-webkit-backdrop-filter:saturate(1.4) blur(14px);backdrop-filter:saturate(1.4) blur(14px);border-bottom:1px solid var(--line);padding:10px 28px;display:flex;align-items:center;gap:12px;min-height:66px}
.crumb{font-size:.74rem;color:var(--mut);font-weight:500;line-height:1.2}.crumb i{font-size:.55rem;margin:0 5px;opacity:.7}
.top h1{font-size:1.1rem;font-weight:700;letter-spacing:-.02em;margin:0;color:var(--emph);line-height:1.3}
.tsearch{position:relative}.tsearch>i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--mut);font-size:.8rem;pointer-events:none}
.tsearch input{padding-left:34px;padding-right:38px;width:320px;height:36px;border-radius:10px;background:var(--card)}
.tsearch kbd{position:absolute;right:8px;top:50%;transform:translateY(-50%);font:600 .68rem Inter,system-ui,sans-serif;color:var(--mut);background:var(--card-2);border:1px solid var(--line-2);border-radius:6px;padding:2px 6px;box-shadow:none}
.content{padding:26px 28px 10px;flex:1;width:100%;max-width:1640px;animation:fadeIn .25s ease}
.foot{padding:16px 28px 26px;color:var(--mut);font-size:.76rem;display:flex;flex-wrap:wrap;gap:6px 16px;align-items:center}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
/* cards */
.card{--bs-card-bg:var(--card);--bs-card-border-color:var(--line);--bs-card-cap-bg:transparent;background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:var(--sh)}
.card-header{background:transparent;border-bottom:1px solid var(--line);font-weight:650;padding:14px 18px;color:var(--emph);font-size:.92rem;letter-spacing:-.01em}
.card-header:first-child{border-radius:16px 16px 0 0}
.card-header>i.fa-solid:first-child,.card-header>span>i.fa-solid:first-child{color:var(--pri);width:18px;text-align:center}
.card-body{padding:18px}.card-footer{background:transparent;border-top:1px solid var(--line)}
.card.border-danger-subtle{border-color:rgba(var(--bad-rgb),.35)!important}
a>.card,a .card.stat{transition:transform .18s ease,border-color .18s,box-shadow .18s}
a:hover>.card,a:hover .card.stat{transform:translateY(-2px);border-color:rgba(var(--pri-rgb),.38);box-shadow:var(--sh),0 18px 40px -26px var(--glow)}
/* KPI cards */
.stat{padding:18px 18px 16px}
.stat .k{font-size:.7rem;color:var(--mut);text-transform:uppercase;letter-spacing:.075em;font-weight:650;margin-top:2px}
.stat .v{font-size:1.62rem;font-weight:750;line-height:1.15;margin-top:8px;letter-spacing:-.03em;color:var(--emph)}
.stat .s{font-size:.78rem;color:var(--mut);margin-top:5px}
.stat i.ic{--ic:var(--pri);--ic-rgb:var(--pri-rgb);float:right;font-size:1rem;width:42px;height:42px;border-radius:12px;display:grid;place-items:center;color:var(--ic);background:rgba(var(--ic-rgb),.13);box-shadow:inset 0 0 0 1px rgba(var(--ic-rgb),.22);margin:-2px 0 0 10px}
.row>:nth-child(6n+2) .stat i.ic{--ic:var(--ok);--ic-rgb:var(--ok-rgb)}.row>:nth-child(6n+3) .stat i.ic{--ic:var(--info);--ic-rgb:var(--info-rgb)}
.row>:nth-child(6n+4) .stat i.ic{--ic:var(--warn);--ic-rgb:var(--warn-rgb)}.row>:nth-child(6n+5) .stat i.ic{--ic:var(--vio);--ic-rgb:var(--vio-rgb)}.row>:nth-child(6n+6) .stat i.ic{--ic:var(--bad);--ic-rgb:var(--bad-rgb)}
/* tables */
.table{--bs-table-bg:transparent;--bs-table-color:var(--txt);--bs-table-hover-bg:rgba(var(--pri-rgb),.05);--bs-table-hover-color:var(--txt);--bs-table-border-color:var(--line);--bs-table-striped-bg:rgba(var(--neu-rgb),.04);margin-bottom:0}
.table>thead>tr>th{font-size:.67rem;text-transform:uppercase;letter-spacing:.075em;color:var(--mut);font-weight:650;white-space:nowrap;background:var(--card-2);border-bottom:1px solid var(--line);padding-top:.68rem;padding-bottom:.68rem}
.table>tbody>tr>td{padding-top:.72rem;padding-bottom:.72rem;vertical-align:middle}
.table-sm>tbody>tr>td{padding-top:.52rem;padding-bottom:.52rem}
.table>tbody>tr:last-child>td{border-bottom:0}
.table td a:not(.btn){font-weight:550}
.card>.table-responsive:first-child>.table>thead>tr>th:first-child{border-top-left-radius:15px}.card>.table-responsive:first-child>.table>thead>tr>th:last-child{border-top-right-radius:15px}
.ps-3{padding-left:1.1rem!important}.pe-3{padding-right:1.1rem!important}
/* tabs, pagination, dropdown, modal, lists */
.nav-tabs{border-bottom:1px solid var(--line);gap:2px;flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none}
.nav-tabs .nav-link{border:0;border-bottom:2px solid transparent;color:var(--mut);font-weight:600;font-size:.84rem;padding:.65rem .9rem;border-radius:0;background:transparent;white-space:nowrap}
.nav-tabs .nav-link:hover{color:var(--emph);border-bottom-color:var(--line-2)}
.nav-tabs .nav-link.active{color:var(--emph);background:transparent;border-bottom-color:var(--pri)}
.nav-tabs .nav-link .badge{margin-left:4px}
.nav-pills .nav-link{border-radius:9px;color:var(--txt-2);font-weight:600;font-size:.84rem}.nav-pills .nav-link.active{background:rgba(var(--pri-rgb),.15);color:var(--pri)}
.pagination{--bs-pagination-bg:var(--card);--bs-pagination-border-color:var(--line-2);--bs-pagination-color:var(--txt-2);--bs-pagination-hover-bg:var(--card-2);--bs-pagination-hover-color:var(--emph);--bs-pagination-hover-border-color:var(--line-2);--bs-pagination-active-bg:var(--pri);--bs-pagination-active-border-color:var(--pri);--bs-pagination-disabled-bg:var(--card);--bs-pagination-disabled-border-color:var(--line);--bs-pagination-focus-box-shadow:0 0 0 4px rgba(var(--pri-rgb),.16);gap:4px}
.pagination .page-link{border-radius:8px!important;min-width:32px;text-align:center;font-weight:600}
.dropdown-menu{--bs-dropdown-bg:var(--card);--bs-dropdown-border-color:var(--line-2);--bs-dropdown-link-hover-bg:var(--card-2);--bs-dropdown-link-color:var(--txt);--bs-dropdown-link-hover-color:var(--emph);--bs-dropdown-link-active-bg:rgba(var(--pri-rgb),.15);--bs-dropdown-link-active-color:var(--pri);--bs-dropdown-divider-bg:var(--line);border-radius:12px;box-shadow:var(--sh-lg);padding:6px}
.dropdown-menu form{display:block}.dropdown-item{border-radius:8px;font-size:.85rem;padding:.42rem .7rem}.dropdown-item i{width:18px;color:var(--mut)}
.modal{-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px)}.modal-backdrop.show{opacity:.55}
.modal-content{--bs-modal-bg:var(--card);background:var(--card);border:1px solid var(--line-2);border-radius:18px;box-shadow:var(--sh-lg)}
.modal-header,.modal-footer{border-color:var(--line)}.modal-header{padding:16px 20px}.modal-body{padding:18px 20px}.modal-footer{padding:12px 20px}
.modal-title{font-weight:700;font-size:1.02rem;letter-spacing:-.015em}
.list-group{--bs-list-group-bg:transparent;--bs-list-group-border-color:var(--line);--bs-list-group-action-hover-bg:rgba(var(--pri-rgb),.05);--bs-list-group-action-active-bg:rgba(var(--pri-rgb),.08);--bs-list-group-color:var(--txt);--bs-list-group-action-color:var(--txt);--bs-list-group-action-hover-color:var(--emph)}
.list-group-item{padding:.75rem 1.1rem}
.progress{--bs-progress-bg:var(--card-2);border-radius:99px}
.btn-close{filter:var(--bs-btn-close-white-filter,none)}[data-bs-theme=dark] .btn-close{filter:invert(1) grayscale(100%) brightness(200%)}
pre.kit,pre.raw{background:var(--card-2);border:1px solid var(--line);border-radius:12px;padding:12px;white-space:pre-wrap;word-break:break-word;font-size:.78rem;max-height:340px;overflow:auto;color:var(--txt-2)}
.filters .form-control,.filters .form-select{max-width:220px}
hr{border-color:var(--line);opacity:1}
/* earnings hero, chips, charts */
.hero{position:relative;overflow:hidden;border-radius:20px;padding:24px 26px;border:1px solid rgba(var(--pri-rgb),.3);color:var(--txt);
 background:radial-gradient(620px 260px at 0% 0%,rgba(var(--pri-rgb),.24),transparent 62%),radial-gradient(520px 280px at 100% 100%,rgba(var(--vio-rgb),.2),transparent 60%),var(--card);box-shadow:var(--sh),0 24px 60px -36px var(--glow)}
.hero::after{content:'';position:absolute;inset:0;background-image:radial-gradient(rgba(var(--neu-rgb),.13) 1px,transparent 1px);background-size:18px 18px;-webkit-mask-image:linear-gradient(90deg,transparent 30%,#000);mask-image:linear-gradient(90deg,transparent 30%,#000);pointer-events:none;opacity:.6}
.hero>*{position:relative;z-index:1}
.hero .lbl{font-size:.72rem;text-transform:uppercase;letter-spacing:.09em;color:var(--txt-2);font-weight:700;display:flex;align-items:center;gap:8px}
.hero .big{font-size:2.5rem;font-weight:800;letter-spacing:-.04em;line-height:1.08;color:var(--emph);margin:8px 0 6px}
.hero .big small{font-size:.42em;font-weight:700;color:var(--mut);letter-spacing:0;margin-right:6px;vertical-align:.55em}
.hero .note{font-size:.8rem;color:var(--mut);max-width:520px}
.kpi{background:color-mix(in srgb,var(--card) 70%,transparent);border:1px solid var(--line);border-radius:14px;padding:12px 14px;height:100%}
.kpi .k{font-size:.68rem;text-transform:uppercase;letter-spacing:.07em;color:var(--mut);font-weight:650}.kpi .v{font-size:1.18rem;font-weight:750;letter-spacing:-.025em;color:var(--emph);margin-top:4px;font-variant-numeric:tabular-nums}
.kpi .s{font-size:.74rem;color:var(--mut);margin-top:2px}
.split{height:10px;border-radius:99px;background:var(--card-2);overflow:hidden;display:flex;box-shadow:inset 0 0 0 1px var(--line)}.split span{display:block;height:100%}
.chip{display:inline-flex;align-items:center;gap:6px;padding:.28rem .62rem;border-radius:999px;background:var(--card-2);border:1px solid var(--line);font-size:.75rem;color:var(--txt-2);font-weight:500;white-space:nowrap}
.dot{width:9px;height:9px;border-radius:3px;display:inline-block;flex:none}.dot.c1{background:var(--pri)}.dot.c2{background:var(--ok)}.dot.c3{background:var(--vio)}.dot.cx{background:repeating-linear-gradient(45deg,var(--neu) 0 2px,transparent 2px 4px);box-shadow:inset 0 0 0 1px var(--neu)}
.delta{display:inline-flex;align-items:center;gap:4px;font-size:.72rem;font-weight:700;padding:.15rem .5rem;border-radius:999px}
.delta.up{color:var(--ok);background:rgba(var(--ok-rgb),.13)}.delta.down{color:var(--bad);background:rgba(var(--bad-rgb),.13)}
.excl{color:var(--mut);text-decoration:line-through;text-decoration-color:rgba(var(--neu-rgb),.6)}
.ch .b1{fill:var(--pri)}.ch .b2{fill:var(--ok)}.ch .b3{fill:var(--vio)}.ch .gl{stroke:currentColor;stroke-opacity:.08}.ch .tx{fill:currentColor;fill-opacity:.55;font-size:11px;font-family:Inter,system-ui,sans-serif}
.ch g.bar:hover rect.hit{fill:rgba(var(--pri-rgb),.07)}
.welcome h2{font-size:1.35rem;font-weight:750;letter-spacing:-.025em;margin:0;color:var(--emph)}
.min-w-0{min-width:0}.card-header.d-flex{flex-wrap:wrap;row-gap:6px}.feed{max-height:318px;overflow-y:auto}.empty{padding:28px;text-align:center;color:var(--mut)}.empty i{font-size:1.6rem;opacity:.5;display:block;margin-bottom:8px}
@media(max-width:991.98px){.side{transform:translateX(-100%);width:280px}.side.open{transform:none;box-shadow:0 0 0 100vmax rgba(2,6,23,.55)}
 .main{margin-left:0}.content{padding:16px 14px 8px}.top{padding:10px 14px;min-height:58px}.foot{padding:12px 14px 20px}
 .filters .form-control,.filters .form-select{max-width:none;flex:1 1 140px}.hero{padding:20px}.hero .big{font-size:2rem}}
@media(max-width:575.98px){.stat .v{font-size:1.3rem}.stat{padding:14px}.stat i.ic{width:36px;height:36px}.top h1{font-size:1rem}}
@media(prefers-reduced-motion:reduce){.content{animation:none}.logo .wv{animation:none;opacity:1}.pulse{animation:none}.side,.main{transition:none}}
CSS;
}
$loginPage = !$isAdm;
if ($loginPage) {
    $flash = $_SESSION['adm_flash'] ?? []; unset($_SESSION['adm_flash']);
    $asUser = !empty($_SESSION['adm_return']) && $me;
    header('Content-Type: text/html; charset=utf-8'); header('X-Frame-Options: DENY'); header('Cache-Control: no-store');
    ?><!DOCTYPE html><html lang="en" data-bs-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin sign-in · <?= h(SITE_NAME) ?></title><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#070b14">
<?= a_head() ?>
<style><?= a_cssBase() ?>
body{min-height:100vh;display:grid;place-items:center;padding:20px 16px;background:radial-gradient(900px 520px at 10% -10%,rgba(var(--pri-rgb),.22),transparent 60%),radial-gradient(800px 480px at 110% 110%,rgba(var(--vio-rgb),.2),transparent 60%),var(--bg)}
body::before{content:'';position:fixed;inset:0;background-image:linear-gradient(rgba(var(--neu-rgb),.07) 1px,transparent 1px),linear-gradient(90deg,rgba(var(--neu-rgb),.07) 1px,transparent 1px);background-size:44px 44px;-webkit-mask-image:radial-gradient(ellipse at center,#000 10%,transparent 70%);mask-image:radial-gradient(ellipse at center,#000 10%,transparent 70%);pointer-events:none}
.box{position:relative;width:100%;max-width:410px;background:color-mix(in srgb,var(--card) 90%,transparent);border:1px solid var(--line-2);border-radius:22px;padding:34px 30px 28px;box-shadow:var(--sh-lg);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px)}
.box .logo{width:54px;height:54px;border-radius:16px}.box .logo svg{width:30px;height:30px}
.box h1{font-size:1.35rem;font-weight:750;letter-spacing:-.025em;margin:16px 0 4px;color:var(--emph)}
.ig{position:relative}.ig>i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--mut);font-size:.85rem;pointer-events:none}.ig .form-control{padding-left:38px;height:44px}
.secure{display:flex;align-items:center;justify-content:center;gap:6px;font-size:.74rem;color:var(--mut);margin-top:18px}</style></head><body>
<?= function_exists('skyLoaderHtml') ? skyLoaderHtml(SITE_NAME . ' Admin', 'full') : '' /* v1.14 — the full loader when signing in */ ?>
<div class="box">
  <div class="text-center"><span class="logo"><?= $A_LOGO ?></span><h1>Admin sign-in</h1><div class="small mut mb-4"><?= h(SITE_NAME) ?> · control centre</div></div>
  <?php foreach ($flash as [$ft, $fm]): ?><div class="alert alert-<?= h($ft) ?> small py-2"><?= $fm ?></div><?php endforeach; ?>
  <?php if ($asUser): ?>
    <div class="alert alert-info small">You are using the account <b><?= h($me['username']) ?></b> (opened from the admin panel).</div>
    <form method="POST"><?= csrf_field() ?><input type="hidden" name="act" value="restore"><button class="btn btn-primary w-100"><i class="fa-solid fa-arrow-rotate-left me-1"></i>Back to my administrator account</button></form>
    <a class="btn btn-outline-secondary w-100 mt-2" href="index.php?page=dashboard">Stay in <?= h($me['username']) ?>'s dashboard</a>
  <?php else: ?>
    <?php if ($me && !$isAdm): ?><div class="alert alert-warning small py-2">You are signed in as <b><?= h($me['username']) ?></b>, which is not an administrator account. Sign in with an administrator account below.</div><?php endif; ?>
    <form method="POST" autocomplete="on"><?= csrf_field() ?><input type="hidden" name="act" value="login">
      <label class="form-label small">Username, email or phone</label><div class="ig mb-3"><i class="fa-solid fa-user"></i><input name="username" class="form-control" required autofocus autocomplete="username" placeholder="admin"></div>
      <label class="form-label small">Password</label><div class="ig mb-4"><i class="fa-solid fa-lock"></i><input name="password" id="lpw" type="password" class="form-control" required autocomplete="current-password" placeholder="••••••••" style="padding-right:44px">
        <button type="button" class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-1 mut" onclick="const p=document.getElementById('lpw');p.type=p.type==='password'?'text':'password'" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
      <button class="btn btn-primary w-100 py-2"><i class="fa-solid fa-right-to-bracket me-2"></i>Sign in</button>
    </form>
    <div class="secure"><i class="fa-solid fa-shield-halved"></i>Administrators only · every action is logged</div>
    <div class="small mt-2 text-center"><a href="index.php" class="mut">← Back to the website</a></div>
  <?php endif; ?>
</div></body></html><?php
    exit;
}

// ---------------- printable vouchers (no layout) ----------------
if ($pg === 'print') {
    $batch = a_str('batch', 30); $ids = array_filter(array_map('intval', explode(',', a_str('ids', 2000))));
    if ($batch !== '') $vs = a_rows("SELECT v.*, p.name pname, u.username, u.phone uphone, d.ssid FROM hs_vouchers v LEFT JOIN hs_packages p ON p.id=v.package_id LEFT JOIN users u ON u.id=v.seller_id LEFT JOIN hs_devices d ON d.id=v.device_id WHERE v.batch=? ORDER BY v.id LIMIT 1000", 's', $batch);
    elseif ($ids) $vs = a_rows("SELECT v.*, p.name pname, u.username, u.phone uphone, d.ssid FROM hs_vouchers v LEFT JOIN hs_packages p ON p.id=v.package_id LEFT JOIN users u ON u.id=v.seller_id LEFT JOIN hs_devices d ON d.id=v.device_id WHERE v.id IN (" . implode(',', $ids) . ") ORDER BY v.id");
    else $vs = [];
    // v1.7 — QR codes like the website (index.php v7.8.1): 1) WiFi QR (phone's WiFi scanner joins the WiFi) 2) login QR (connects automatically)
    $qrMode = a_str('qr', 6);
    if (!in_array($qrMode, ['both', 'wifi', 'auto', 'none'], true)) $qrMode = (string)getSetting('voucher_qr_mode', 'both');
    if (!function_exists('wifiQrText') && in_array($qrMode, ['both', 'wifi'], true)) $qrMode = 'auto';
    $qrSsidDef = [];
    header('Content-Type: text/html; charset=utf-8');
    ?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Vouchers <?= h($batch) ?></title>
<style>body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:16px;color:#0f172a;background:#fff}.bar{display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap}
.bar button{background:linear-gradient(135deg,#5b8cff,#8b5cf6);color:#fff;border:0;border-radius:10px;padding:10px 16px;font-weight:700;cursor:pointer}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px}.v{border:1.5px dashed #94a3b8;border-radius:12px;padding:10px 12px;break-inside:avoid;page-break-inside:avoid}
.v .t{display:flex;justify-content:space-between;font-size:11px;color:#475569}.v .c{font:800 22px/1.2 ui-monospace,Menlo,Consolas,monospace;letter-spacing:2px;text-align:center;margin:8px 0;color:#1e3a8a}
.v .m{font-size:11px;color:#334155;text-align:center}
.v .q{display:flex;justify-content:center;gap:10px;margin-top:8px}.v .q div{text-align:center;font-size:9px;color:#475569;font-weight:700}.v .q canvas,.v .q img{width:74px!important;height:74px!important;display:block;margin:0 auto 2px}
.bar a.on{background:#5b8cff;color:#fff;border-radius:8px;padding:4px 8px;text-decoration:none}.bar a.qm{padding:4px 8px;border:1px solid #cbd5e1;border-radius:8px;text-decoration:none}
@media print{.bar{display:none}body{margin:6mm}.grid{grid-template-columns:repeat(4,1fr)}}</style></head><body>
<div class="bar"><button onclick="print()">🖨 Print</button><span><?= count($vs) ?> voucher(s) <?= $batch !== '' ? '• batch ' . h($batch) : '' ?></span><a href="<?= h(a_url(['p' => 'vouchers', 'batch' => $batch])) ?>">← Back</a>
  <span style="margin-left:auto">QR:</span><?php foreach (['both' => 'WiFi + login', 'wifi' => 'WiFi', 'auto' => 'Login', 'none' => 'None'] as $qk => $ql): ?><a class="qm<?= $qrMode === $qk ? ' on' : '' ?>" href="<?= h(a_url(['p' => 'print', 'batch' => $batch, 'ids' => a_str('ids', 2000), 'qr' => $qk])) ?>"><?= h($ql) ?></a><?php endforeach; ?></div>
<div class="grid"><?php foreach ($vs as $v): ?><div class="v"><div class="t"><b><?= h(trim((string)($v['ssid_lock'] ?? '')) ?: ($v['ssid'] ?: SITE_NAME)) ?></b><span><?= money($v['price']) ?></span></div>
<div class="c"><?= h($v['code']) ?></div><div class="m"><?= h($v['pname'] ?: 'WiFi') ?> • <?= h(a_mins((int)$v['duration_minutes'])) ?><?= (int)$v['data_limit_mb'] ? ' • ' . (int)$v['data_limit_mb'] . ' MB' : '' ?><br><?= h($v['uphone'] ?: '') ?></div>
<?php if ($qrMode !== 'none'):
    $sid = (int)$v['seller_id'];
    if (!isset($qrSsidDef[$sid])) $qrSsidDef[$sid] = (string)a_val("SELECT ssid FROM hs_devices WHERE user_id=? AND ssid IS NOT NULL AND ssid<>'' ORDER BY id LIMIT 1", 'i', $sid);
    $qSsid = trim((string)($v['ssid_lock'] ?? '')) ?: (trim((string)$v['ssid']) ?: ($qrSsidDef[$sid] ?: SITE_NAME)); ?>
<div class="q"><?php if ($qrMode !== 'auto'): ?><div data-qr="<?= h(wifiQrText($qSsid)) ?>"><?= $qrMode === 'both' ? '1 · ' : '' ?>Scan WiFi</div><?php endif; ?>
<?php if ($qrMode !== 'wifi'): ?><div data-qr="<?= h(voucherQrUrl((string)$v['code'])) ?>"><?= $qrMode === 'both' ? '2 · Ingia' : 'Scan QR uunganishwe' ?></div><?php endif; ?></div>
<?php endif; ?></div><?php endforeach; ?></div>
<?php if ($qrMode !== 'none' && $vs): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>(function(){if(!window.QRCode)return;document.querySelectorAll('[data-qr]').forEach(el=>{const b=document.createElement('div');el.insertBefore(b,el.firstChild);
  try{new QRCode(b,{text:el.dataset.qr,width:148,height:148,colorDark:'#0b1324',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M})}catch(e){}})})();</script><?php endif; ?>
<?php if (!$vs): ?><p>No vouchers found.</p><?php endif; ?></body></html><?php
    if (function_exists('skyFlushOutput')) skyFlushOutput();   // v1.7 — gzip (index.php v7.8)
    exit;
}

// ---------------- layout ----------------
$navCnt = [
    'wd' => (int)a_val("SELECT COUNT(*) FROM withdrawals WHERE status IN ('pending','processing')"),
    'orders' => (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status='pending' AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)"),
    'live' => (int)a_val("SELECT COUNT(*) FROM hs_sessions WHERE status='active'"),
    'cm_over' => a_has('hs_commission_invoices') ? (int)a_val("SELECT COUNT(*) FROM hs_commission_invoices WHERE status='overdue'") : 0,   // v1.5
    'r_on' => (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE (router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%')) AND (last_seen > DATE_SUB(NOW(), INTERVAL 10 MINUTE) OR (omada_status='connected' AND omada_status_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)))"),
    'r_all' => (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE (router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))"),
    'paid_today' => (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status='paid' AND paid_at >= CURDATE()"),
    'out_open' => a_has('hs_outages') ? (int)a_val("SELECT COUNT(*) FROM hs_outages WHERE status='open'") : 0,   // v1.7
];
$NAV = [
    'Overview' => [['dashboard', 'gauge-high', 'Dashboard'], ['search', 'magnifying-glass', 'Search']],
    'People' => [['users', 'users', 'All users'], ['sellers', 'store', 'Sellers'], ['clients', 'mobile-screen', 'Clients']],
    'Network' => [['routers', 'wifi', 'Access points'], ['sessions', 'signal', 'Live sessions', $navCnt['live'], 'success'], ['visitors', 'users-viewfinder', 'Portal visitors'], ['blocked', 'ban', 'Blocked devices'], ['outages', 'plug-circle-exclamation', 'Access point outages', $navCnt['out_open'], 'danger'],
        ['restore_aps', 'rotate-left', 'Restore access points'], ['controllers', 'cloud', 'Omada controllers'], ['ruijie', 'satellite-dish', 'Ruijie Cloud'], ['models', 'tower-broadcast', 'Access point models']],   // v1.4 · v1.26 restore
    'Sales' => [['packages', 'box', 'Packages'], ['vouchers', 'ticket', 'Vouchers'], ['orders', 'mobile-retro', 'Portal payments', $navCnt['orders'], 'warning'], ['tv', 'tv', 'TV devices'], ['freevouchers', 'ticket-simple', 'Admin free vouchers']],
    'Finance' => [['earnings', 'sack-dollar', 'Platform earnings'], ['transactions', 'receipt', 'Transactions'], ['withdrawals', 'money-bill-transfer', 'Withdrawals', $navCnt['wd'], 'danger'], ['loadbalance', 'wallet', 'Load balance'], ['commissions', 'ticket', 'Voucher commission', $navCnt['cm_over'], 'danger']],   // v1.5
    'Communication' => [['notifications', 'bullhorn', 'Notifications']],
    'System' => [['logs', 'list-check', 'Logs'], ['settings', 'sliders', 'Settings'], ['privacy', 'user-shield', 'Privacy policy'], ['system', 'server', 'System & backup'], ['profile', 'user-shield', 'My account']],
];
if ($aRoles && !$aSuper) {   // v1.16 — menu items of the permissions of this staff member only
    foreach ($NAV as $gName => $gItems) { $NAV[$gName] = array_values(array_filter($gItems, fn($n) => Roles::can((string)(a_pagePerm($n[0]) ?? 'x')) || a_pagePerm($n[0]) === null)); if (!$NAV[$gName]) unset($NAV[$gName]); }
}
$titles = []; foreach ($NAV as $g) foreach ($g as $n) $titles[$n[0]] = $n[2];
$titles += ['user' => 'User', 'client' => 'Client', 'order' => 'Payment'];
if ($aRoles && !$aSuper && ($aPp = a_pagePerm($pg)) !== null && !Roles::can($aPp)) { a_flash('danger', 'Your role (' . Roles::label(Roles::myRole()) . ') does not have access to that page.'); $pg = 'dashboard'; }   // v1.16
$navActive = ['user' => 'users', 'client' => 'clients', 'order' => 'orders'][$pg] ?? $pg;
if (!isset($titles[$pg])) { $pg = 'dashboard'; $navActive = 'dashboard'; }
$navGroup = 'Overview'; foreach ($NAV as $gName => $gItems) foreach ($gItems as $gi) if ($gi[0] === $navActive) $navGroup = $gName;
$flash = $_SESSION['adm_flash'] ?? []; unset($_SESSION['adm_flash']);
header('Content-Type: text/html; charset=utf-8'); header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
?><!DOCTYPE html><html lang="en" data-bs-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($titles[$pg]) ?> · Admin · <?= h(SITE_NAME) ?></title><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#070b14">
<?= a_head() ?>
<style><?= a_cssBase() ?><?= a_cssMain() ?></style></head><body>
<?php // v1.14 — full loader on the first page after signing in, the thin top line on every other page (index.php v9.5+)
if (function_exists('skyLoaderHtml')) { echo skyLoaderHtml(SITE_NAME . ' Admin', !empty($_SESSION['sky_welcome_loader']) ? 'welcome' : 'line'); }
unset($_SESSION['sky_welcome_loader']); ?>
<aside class="side" id="side" aria-label="Main menu">
  <div class="side-head">
    <a href="<?= h(a_url()) ?>" class="side-brand" title="<?= h(SITE_NAME) ?>"><span class="logo"><?= $A_LOGO ?></span><span class="bt"><b><?= h(SITE_NAME) ?></b><small><span class="env">Admin</span>Control centre</small></span></a>
    <button type="button" class="side-tg d-none d-lg-grid" onclick="toggleMini()" title="Collapse / expand menu" aria-label="Collapse menu"><i class="fa-solid fa-angles-left"></i></button>
  </div>
  <nav class="side-nav">
  <?php foreach ($NAV as $gname => $items): ?><div class="grp"><?= h($gname) ?></div>
    <?php foreach ($items as $n): ?><a class="nl<?= $navActive === $n[0] ? ' on' : '' ?>" href="<?= h(a_url(['p' => $n[0]])) ?>" title="<?= h($n[2]) ?>"<?= $navActive === $n[0] ? ' aria-current="page"' : '' ?>><span class="ni"><i class="fa-solid fa-<?= h($n[1]) ?>"></i></span><span class="nt"><?= h($n[2]) ?></span><?= !empty($n[3]) ? '<span class="badge rounded-pill text-bg-' . h($n[4]) . '">' . (int)$n[3] . '</span>' : '' ?></a><?php endforeach; ?>
  <?php endforeach; ?>
  <div class="grp">Website</div>
  <a class="nl ext" href="index.php?page=dashboard" title="Seller website"><span class="ni"><i class="fa-solid fa-globe"></i></span><span class="nt">Seller website</span></a>
  <a class="nl ext" href="index.php?page=radius" title="RADIUS setup"><span class="ni"><i class="fa-solid fa-network-wired"></i></span><span class="nt">RADIUS setup</span></a>
  <a class="nl ext" href="index.php?page=messaging" title="SMS &amp; Email"><span class="ni"><i class="fa-solid fa-envelope-open-text"></i></span><span class="nt">SMS &amp; Email</span></a>
  <a class="nl ext" href="index.php?page=omada_manager" title="Omada Manager"><span class="ni"><i class="fa-solid fa-sitemap"></i></span><span class="nt">Omada Manager</span></a>
  <a class="nl ext" href="index.php?page=map" title="Access Point Map"><span class="ni"><i class="fa-solid fa-map-location-dot"></i></span><span class="nt">Access Point Map</span></a>
  <a class="nl ext" href="index.php?page=reports" title="Reports"><span class="ni"><i class="fa-solid fa-chart-column"></i></span><span class="nt">Reports</span></a>
  <a class="nl ext" href="index.php?page=routers&amp;add=1" title="Add access point"><span class="ni"><i class="fa-solid fa-plus"></i></span><span class="nt">Add access point</span></a>
  </nav>
  <div class="side-status">
    <div class="sh"><span class="pulse<?= $navCnt['r_on'] ? '' : ' off' ?>"></span><?= $navCnt['r_on'] ? 'Network live' : 'No access point online' ?><span class="ms-auto mut fw-normal"><?= date('H:i') ?></span></div>
    <div class="sg">
      <a href="<?= h(a_url(['p' => 'sessions'])) ?>" title="Live sessions"><b><?= number_format($navCnt['live']) ?></b><small>Online</small></a>
      <a href="<?= h(a_url(['p' => 'routers'])) ?>" title="Access points online / total"><b><?= $navCnt['r_on'] ?>/<?= $navCnt['r_all'] ?></b><small>Access points</small></a>
      <a href="<?= h(a_url(['p' => 'orders', 'status' => 'paid'])) ?>" title="Portal payments paid today"><b><?= number_format($navCnt['paid_today']) ?></b><small>Paid today</small></a>
    </div>
  </div>
  <div class="side-user"><span class="avw"><span class="av"><?= h(strtoupper(mb_substr($me['full_name'] ?: $me['username'], 0, 1))) ?></span></span>
    <div class="flex-grow-1 min-w-0"><div class="nm text-truncate"><?= h($me['full_name'] ?: $me['username']) ?></div><div class="rl text-truncate">Administrator · @<?= h($me['username']) ?></div></div>
    <a class="icon-btn" href="<?= h(a_url(['p' => 'profile'])) ?>" title="My account" aria-label="My account"><i class="fa-solid fa-gear"></i></a>
    <a class="icon-btn" href="<?= h(a_url(['action' => 'logout'])) ?>" title="Sign out" aria-label="Sign out"><i class="fa-solid fa-right-from-bracket"></i></a></div>
</aside>
<div class="main">
<header class="top">
  <button class="icon-btn d-lg-none" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
  <div class="min-w-0"><div class="crumb d-none d-sm-block">Admin<i class="fa-solid fa-chevron-right"></i><?= h($navGroup) ?></div><h1 class="text-truncate"><?= h($titles[$pg]) ?></h1></div>
  <form class="tsearch ms-auto d-none d-md-block" method="GET" role="search"><input type="hidden" name="p" value="search"><i class="fa-solid fa-magnifying-glass"></i>
    <input id="gsearch" name="q" class="form-control form-control-sm" placeholder="Search users, phones, vouchers, payments…" value="<?= h($pg === 'search' ? a_str('q') : '') ?>"><kbd>/</kbd></form>
  <a class="icon-btn ms-auto ms-md-0 d-md-none" href="<?= h(a_url(['p' => 'search'])) ?>" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></a>
  <button class="icon-btn" onclick="toggleTheme()" title="Light / dark theme" aria-label="Toggle theme"><i class="fa-solid fa-circle-half-stroke"></i></button>
  <div class="dropdown"><button class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 ps-1" data-bs-toggle="dropdown" aria-label="Account"><span class="av sm"><?= h(strtoupper(mb_substr($me['full_name'] ?: $me['username'], 0, 1))) ?></span><span class="d-none d-sm-inline"><?= h($me['username']) ?></span><i class="fa-solid fa-chevron-down small mut"></i></button>
    <ul class="dropdown-menu dropdown-menu-end"><li class="px-2 py-1 small mut"><?= h($me['email']) ?></li><li><hr class="dropdown-divider"></li>
      <li><a class="dropdown-item" href="<?= h(a_url(['p' => 'profile'])) ?>"><i class="fa-solid fa-user-shield"></i>My account</a></li><?php if ($aSeeEarn): ?><li><a class="dropdown-item" href="<?= h(a_url(['p' => 'earnings'])) ?>"><i class="fa-solid fa-sack-dollar"></i>Platform earnings</a></li><?php endif; ?><li><a class="dropdown-item" href="index.php?page=dashboard"><i class="fa-solid fa-globe"></i>Seller website</a></li><li><hr class="dropdown-divider"></li>
      <li><a class="dropdown-item text-danger" href="<?= h(a_url(['action' => 'logout'])) ?>"><i class="fa-solid fa-right-from-bracket text-danger"></i>Sign out</a></li></ul></div>
</header>
<div class="content">
<?php // v1.7.2 — every admin message as a POP-UP (same as index.php v8.1) ?>
<style>
.skypop-ov{position:fixed;inset:0;z-index:2000;background:rgba(2,6,23,.62);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:16px;opacity:0;transition:opacity .18s ease}
.skypop-ov.on{opacity:1}
.skypop{width:100%;max-width:400px;background:var(--surface,#0c1320);color:var(--text,#c4cfe0);border:1px solid var(--line-2,#25324d);border-radius:22px;padding:26px 22px 20px;text-align:center;
  box-shadow:0 30px 80px -20px rgba(0,0,0,.7);transform:translateY(14px) scale(.96);transition:transform .22s cubic-bezier(.2,.8,.2,1);position:relative;overflow:hidden}
.skypop-ov.on .skypop{transform:none}
.skypop .pi{width:68px;height:68px;border-radius:50%;margin:0 auto 14px;display:grid;place-items:center;font-size:30px;color:#fff;animation:skypopIn .45s cubic-bezier(.2,1.4,.4,1)}
.skypop.t-success .pi{background:linear-gradient(135deg,#16a34a,#22c55e);box-shadow:0 12px 30px -10px rgba(34,197,94,.8)}
.skypop.t-danger .pi{background:linear-gradient(135deg,#dc2626,#f43f5e);box-shadow:0 12px 30px -10px rgba(244,63,94,.8)}
.skypop.t-warning .pi{background:linear-gradient(135deg,#d97706,#f59e0b);box-shadow:0 12px 30px -10px rgba(245,158,11,.8)}
.skypop.t-info .pi{background:linear-gradient(135deg,#2563eb,#7c3aed);box-shadow:0 12px 30px -10px rgba(91,140,255,.8)}
.skypop h5{margin:0 0 6px;font-weight:800;color:var(--heading,#f4f7fc);font-size:1.15rem}
.skypop .pm{font-size:.95rem;line-height:1.5;word-break:break-word;max-height:46vh;overflow:auto;text-align:center}
.skypop .pm a:not(.btn){font-weight:700}
.skypop .pb{display:flex;gap:8px;justify-content:center;margin-top:18px;flex-wrap:wrap}
.skypop .pb .btn{min-width:120px;border-radius:12px;font-weight:700;padding:.55rem 1.1rem}
.skypop .pbar{position:absolute;left:0;bottom:0;height:3px;background:#22c55e;width:100%;transform-origin:left;animation:skypopBar linear forwards}
.skypop .pn{position:absolute;top:10px;right:14px;font-size:.72rem;color:var(--muted,#7d8ba3)}
@keyframes skypopIn{0%{transform:scale(.3);opacity:0}100%{transform:scale(1);opacity:1}}
@keyframes skypopBar{to{transform:scaleX(0)}}
</style>
<script>
/* v8.1 — skyPopup({type:'success|danger|warning|info', title, html|text, btn:{text, href}, ok}) — messages are shown one after another */
(function(){
  const Q=[];let busy=false;
  const IC={success:'fa-circle-check',danger:'fa-circle-xmark',warning:'fa-triangle-exclamation',info:'fa-circle-info'};
  const TI={success:"Done",danger:"Something went wrong",warning:"Attention",info:"Information"};
  const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  function next(){
    if(busy||!Q.length)return;busy=true;
    const o=Q.shift(),t=IC[o.type]?o.type:(o.type==='error'?'danger':'info');
    const ov=document.createElement('div');ov.className='skypop-ov';ov.setAttribute('role','dialog');ov.setAttribute('aria-modal','true');
    const auto=t==='success'&&!o.btn&&o.auto!==false?6000:0;
    ov.innerHTML='<div class="skypop t-'+t+'">'+(Q.length?'<span class="pn">+'+Q.length+'</span>':'')+'<div class="pi"><i class="fa-solid '+IC[t]+'"></i></div><h5>'+esc(o.title||TI[t])+'</h5>'
      +'<div class="pm">'+(o.html!==undefined?o.html:esc(o.text||''))+'</div><div class="pb">'
      +(o.btn?'<a class="btn btn-primary" href="'+esc(o.btn.href||'#')+'">'+esc(o.btn.text)+'</a><button type="button" class="btn btn-outline-secondary" data-ok>'+esc(o.ok||"Close")+'</button>'
             :'<button type="button" class="btn btn-'+(t==='danger'?'danger':(t==='warning'?'warning':'primary'))+'" data-ok>'+esc(o.ok||'OK')+'</button>')
      +'</div>'+(auto?'<div class="pbar" style="animation-duration:'+auto+'ms"></div>':'')+'</div>';
    document.body.appendChild(ov);requestAnimationFrame(()=>ov.classList.add('on'));
    let tm=0;const close=()=>{if(!ov.parentNode)return;clearTimeout(tm);document.removeEventListener('keydown',key);ov.classList.remove('on');setTimeout(()=>{ov.remove();busy=false;next()},180)};
    const key=e=>{if(e.key==='Escape'||e.key==='Enter'){e.preventDefault();close()}};
    ov.addEventListener('click',e=>{if(e.target===ov||e.target.closest('[data-ok]'))close()});
    const bl=ov.querySelector('.pb a');if(bl)bl.addEventListener('click',()=>{if((bl.getAttribute('href')||'').charAt(0)==='#')close()});
    document.addEventListener('keydown',key);if(auto)tm=setTimeout(close,auto);
    const b=ov.querySelector('[data-ok]');if(b)setTimeout(()=>{try{b.focus()}catch(e){}},50);
  }
  window.skyPopup=function(o){if(typeof o==='string')o={type:'info',text:o};Q.push(o||{});if(document.body)next();else document.addEventListener('DOMContentLoaded',next)};
  document.addEventListener('DOMContentLoaded',function(){
    const f=document.getElementById('skyFlash');
    if(f){try{JSON.parse(f.textContent).forEach(x=>window.skyPopup({type:x.t,html:x.m}))}catch(e){}}
    document.querySelectorAll('.pop-msg').forEach(el=>{const t=el.classList.contains('alert-danger')?'danger':el.classList.contains('alert-warning')?'warning':el.classList.contains('alert-success')?'success':'info';
      window.skyPopup({type:t,html:el.innerHTML});el.remove()});
  });
})();
</script>
<?php if ($flash): ?><script type="application/json" id="skyFlash"><?= json_encode(array_map(fn($f) => ['t' => (string)$f[0], 'm' => (string)$f[1]], $flash), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<noscript><?php foreach ($flash as [$ft, $fm]): ?><div class="alert alert-<?= h($ft) ?> small py-2"><?= $fm ?></div><?php endforeach; ?></noscript><?php endif; ?>
<?php
// ============================================================
switch ($pg) {

// ------------------------------------------------------------ DASHBOARD
case 'dashboard':
    $LV = a_dashLive($aSeeEarn); $lv = fn(string $k, string $tag = 'span') => '<' . $tag . ' data-live="' . $k . '">' . ($LV['v'][$k] ?? '') . '</' . $tag . '>';   // v1.29
    $E = Earnings::summary(0);
    $st = [
        'sellers' => (int)a_val("SELECT COUNT(*) FROM users WHERE user_type='seller'"), 'sellers_act' => (int)a_val("SELECT COUNT(*) FROM users WHERE user_type='seller' AND status='active'"),
        'new_week' => (int)a_val("SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)"),
        'clients' => (int)a_val("SELECT COUNT(DISTINCT phone) FROM hs_orders WHERE status='paid' AND phone IS NOT NULL AND phone<>''"),
        'clients_today' => (int)a_val("SELECT COUNT(DISTINCT phone) FROM hs_orders WHERE status='paid' AND (paid_at >= CURDATE() AND paid_at < CURDATE() + INTERVAL 1 DAY)"),
        'routers' => (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE (router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))"),
        'online' => (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE (router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%')) AND (last_seen > DATE_SUB(NOW(), INTERVAL 10 MINUTE) OR (omada_status='connected' AND omada_status_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)))"),
        'stopped' => (int)a_val("SELECT COUNT(*) FROM hs_devices WHERE is_active=0 AND (router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))"),
        'paid_today' => (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status='paid' AND (paid_at >= CURDATE() AND paid_at < CURDATE() + INTERVAL 1 DAY)"),
        'pending' => (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status='pending' AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)"),
        'failed_today' => (int)a_val("SELECT COUNT(*) FROM hs_orders WHERE status IN ('failed','expired') AND (created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY)"),
        'wd_n' => $navCnt['wd'], 'wd_sum' => (float)a_val("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status IN ('pending','processing')"),
        'vav' => (int)a_val("SELECT COUNT(*) FROM hs_vouchers WHERE status IN ('available','sold')"), 'vact' => (int)a_val("SELECT COUNT(*) FROM hs_vouchers WHERE status='active'"),
    ];
    $days = []; for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['mm' => 0.0, 'vc' => 0.0];
    foreach (a_rows("SELECT DATE(completed_at) d, COALESCE(SUM(CASE WHEN payment_method<>'voucher' THEN amount END),0) mm, COALESCE(SUM(CASE WHEN payment_method='voucher' THEN amount END),0) vc
                     FROM transactions WHERE type='purchase' AND status='completed' AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(completed_at)") as $r)
        if (isset($days[$r['d']])) $days[$r['d']] = ['mm' => (float)$r['mm'], 'vc' => (float)$r['vc']];
    $mx = max(1, max(array_map(fn($d) => $d['mm'] + $d['vc'], $days)));
    $PE = a_earn(); [$pa1, $pa2] = a_period('today'); $PEt = a_earn($pa1, $pa2); [$pa1, $pa2] = a_period('month'); $PEm = a_earn($pa1, $pa2);
    [$pa1, $pa2] = a_period('last_month'); $PElm = a_earn($pa1, $pa2); $PEp = a_earnPending();
    $hr = (int)date('G'); $greet = $hr < 12 ? 'Good morning' : ($hr < 17 ? 'Good afternoon' : 'Good evening');
    $card = fn($k, $v, $s, $ic, $href = '') => '<div class="col-6 col-xl-3"><' . ($href ? 'a href="' . h($href) . '" class="text-decoration-none text-reset"' : 'div') . '><div class="card stat h-100"><i class="ic fa-solid fa-' . $ic . '"></i><div class="k">' . $k . '</div><div class="v text-body-emphasis">' . $v . '</div><div class="s">' . $s . '</div></div></' . ($href ? 'a' : 'div') . '></div>';
    $comShare = $PE['total'] > 0 ? round($PE['commission'] / $PE['total'] * 100, 1) : 0;
    $vcShare = $PE['total'] > 0 ? round($PE['voucher_com'] / $PE['total'] * 100, 1) : 0; $wdShare = $PE['total'] > 0 ? max(0, round(100 - $comShare - $vcShare, 1)) : 0;   // v1.4.1
    ?>
    <div class="welcome d-flex flex-wrap align-items-end gap-3 mb-3">
      <div><h2><?= h($greet) ?>, <?= h(explode(' ', trim($me['full_name'] ?: $me['username']))[0]) ?></h2><div class="mut small"><?= date('l, d F Y') ?> · here is what is happening across <?= h(SITE_NAME) ?></div></div>
      <div class="ms-auto d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['p' => 'orders'])) ?>"><i class="fa-solid fa-mobile-retro me-1"></i>Payments</a><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['p' => 'withdrawals', 'status' => 'open'])) ?>"><i class="fa-solid fa-money-bill-transfer me-1"></i>Withdrawals</a><?php if ($aSeeEarn): ?><a class="btn btn-sm btn-primary" href="<?= h(a_url(['p' => 'earnings'])) ?>"><i class="fa-solid fa-sack-dollar me-1"></i>Earnings report</a><?php endif; ?></div>
    </div>
    <?php if ($aSeeEarn): /* v1.16 — overall platform earnings: super admin only */ ?>
    <a href="<?= h(a_url(['p' => 'earnings'])) ?>" class="d-block text-reset text-decoration-none mb-3"><div class="hero">
      <div class="row g-4 align-items-center">
        <div class="col-lg-5">
          <div class="lbl"><i class="fa-solid fa-sack-dollar" style="color:var(--pri)"></i>Total platform earnings · all time</div>
          <div class="big" data-live="pe_all"><small><?= h(CURRENCY) ?></small><?= number_format($PE['total'], 0) ?></div>
          <div class="note">Sales commission + voucher commission + withdrawal fees kept by the platform. Sonic Pesa withdrawal fees (<?= h(money($PE['sonic'])) ?>) are <b>not</b> included.</div>
        </div>
        <div class="col-lg-7"><div class="row g-2">
          <div class="col-4"><div class="kpi"><div class="k">Today</div><div class="v" data-live="pe_today"><?= h(money($PEt['total'])) ?></div><div class="s" data-live="pe_today_s">from <?= h(money($PEt['gross'])) ?> sales</div></div></div>
          <div class="col-4"><div class="kpi"><div class="k">This month</div><div class="v" data-live="pe_month"><?= h(money($PEm['total'])) ?></div><div class="s"><?= a_delta($PEm['total'], $PElm['total']) ?: 'vs last month' ?></div></div></div>
          <div class="col-4"><div class="kpi"><div class="k">On the way</div><div class="v"><?= h(money($PEp['total'])) ?></div><div class="s"><?= (int)$PEp['n'] ?> withdrawal(s)<?= a_vc() ? ' · to collect from sellers ' . h(money($PEp['vc_collect'])) : ' · voucher commission ' . h(money($PEp['vc_due'] + $PEp['vc_open'])) ?></div></div></div>
          <div class="col-12 mt-2"><div class="split"><span style="width:<?= $comShare ?>%;background:var(--pri)"></span><span style="width:<?= $vcShare ?>%;background:var(--vio)"></span><span style="width:<?= $wdShare ?>%;background:var(--ok)"></span></div>
            <div class="d-flex flex-wrap gap-3 mt-2 small"><span class="d-inline-flex align-items-center gap-2"><span class="dot c1"></span>Sales commission <b class="text-body-emphasis"><?= h(money($PE['commission'])) ?></b></span><span class="d-inline-flex align-items-center gap-2"><span class="dot c3"></span>Voucher commission <b class="text-body-emphasis"><?= h(money($PE['voucher_com'])) ?></b></span><span class="d-inline-flex align-items-center gap-2"><span class="dot c2"></span>Withdrawal fees <b class="text-body-emphasis"><?= h(money($PE['wd_fees'])) ?></b></span><span class="d-inline-flex align-items-center gap-2 excl"><span class="dot cx"></span>Sonic Pesa <?= h(money($PE['sonic'])) ?></span></div></div>
        </div></div>
      </div>
    </div></a>
    <?php endif; ?>
    <?php // v1.30 — COMMAND CENTER: KPI tiles with sparklines and trends, revenue chart, buying hours, mobile networks, leaderboards, month forecast, system health (live)
    $CC = a_charts('30d', $aSeeEarn); ?>
    <style>
      .cc{--s1:#338ced;--s3:#00a888;--ink2:#9c9c9c;--ccsurf:var(--card)}
      [data-bs-theme=light] .cc{--s1:#257de0;--s3:#00b894;--ink2:#666}
      .cc .tile{position:relative;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:14px 16px 10px;height:100%;overflow:hidden;transition:border-color .2s,transform .2s}
      .cc .tile:hover{border-color:rgba(var(--pri-rgb),.35);transform:translateY(-1px)}
      .cc .tile .k{font-size:.68rem;text-transform:uppercase;letter-spacing:.08em;color:var(--mut);font-weight:700;display:flex;align-items:center;gap:7px}
      .cc .tile .k i{width:24px;height:24px;border-radius:8px;display:inline-grid;place-items:center;background:rgba(var(--pri-rgb),.13);color:var(--pri);font-size:.72rem}
      .cc .tile .v{font-size:1.45rem;font-weight:800;letter-spacing:-.03em;color:var(--emph);margin:8px 0 2px;font-variant-numeric:tabular-nums}
      .cc .tile .s{font-size:.72rem;color:var(--mut);display:flex;align-items:center;gap:6px;flex-wrap:wrap}
      .cc .spark{display:block;width:100%;height:34px;margin-top:6px}
      .cc .panel{background:var(--card);border:1px solid var(--line);border-radius:18px;height:100%;display:flex;flex-direction:column}
      .cc .panel>.hd{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:14px 18px 6px}
      .cc .panel>.hd .t{font-weight:750;color:var(--emph);font-size:.95rem}.cc .panel>.hd .st{font-size:.74rem;color:var(--mut)}
      .cc .panel>.bd{padding:6px 18px 16px;flex:1}
      .cc .seg{display:inline-flex;background:var(--card-2);border:1px solid var(--line);border-radius:10px;padding:2px}
      .cc .seg button{border:0;background:transparent;color:var(--mut);font-size:.74rem;font-weight:700;padding:.28rem .7rem;border-radius:8px}
      .cc .seg button.on{background:var(--card);color:var(--emph);box-shadow:0 1px 3px rgba(0,0,0,.25)}
      .cc .lg{display:flex;gap:14px;font-size:.75rem;color:var(--txt-2);align-items:center;flex-wrap:wrap}
      .cc .lg span{display:inline-flex;align-items:center;gap:6px}.cc .lg i{width:10px;height:10px;border-radius:3px;display:inline-block}
      .cc .lg i.l{height:2px;width:16px;border-radius:2px;background:repeating-linear-gradient(90deg,var(--ink2) 0 4px,transparent 4px 7px)}
      .cc .heat{display:grid;grid-template-columns:34px repeat(24,1fr);gap:2px;font-size:.62rem;color:var(--mut)}
      .cc .heat .c{aspect-ratio:1/1;border-radius:4px;background:var(--card-2);position:relative}
      .cc .heat .c:hover{outline:2px solid var(--emph);outline-offset:-1px;z-index:2}
      .cc .heat .r{display:flex;align-items:center}
      .cc .bar{height:8px;border-radius:99px;background:var(--card-2);overflow:hidden}.cc .bar>span{display:block;height:100%;border-radius:99px;background:var(--s1)}
      .cc .lb{display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid var(--line)}.cc .lb:last-child{border-bottom:0}
      .cc .rank{width:26px;height:26px;border-radius:8px;display:grid;place-items:center;font-weight:800;font-size:.75rem;background:var(--card-2);color:var(--txt-2);flex:none}
      .cc .rank.g1{background:linear-gradient(135deg,#f7c948,#e0a106);color:#1b1200}.cc .rank.g2{background:linear-gradient(135deg,#d7dde6,#9aa5b5);color:#111}.cc .rank.g3{background:linear-gradient(135deg,#e7a46b,#b06a2c);color:#160b00}
      .cc .chg{font-size:.7rem;font-weight:750;padding:.1rem .45rem;border-radius:999px;white-space:nowrap}
      .cc .chg.up{color:var(--ok);background:rgba(var(--ok-rgb),.13)}.cc .chg.down{color:var(--bad);background:rgba(var(--bad-rgb),.13)}.cc .chg.flat{color:var(--mut);background:var(--card-2)}
      .cc .hl{display:flex;gap:12px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:12px 14px;height:100%;text-decoration:none;color:inherit}
      .cc .hl .ic{width:36px;height:36px;border-radius:11px;display:grid;place-items:center;flex:none}
      .cc .hl.good .ic{background:rgba(var(--ok-rgb),.14);color:var(--ok)}.cc .hl.warn .ic{background:rgba(var(--warn-rgb,245,158,11),.15);color:var(--warn)}.cc .hl.bad .ic{background:rgba(var(--bad-rgb),.14);color:var(--bad)}.cc .hl.mute .ic{background:var(--card-2);color:var(--mut)}
      .cc .hl .v{font-weight:800;color:var(--emph);font-size:1.05rem;line-height:1.1}.cc .hl .k{font-size:.7rem;color:var(--mut);text-transform:uppercase;letter-spacing:.06em;font-weight:700}
      .cc .hl .s{font-size:.72rem;color:var(--mut)}.cc .hl .badge-st{margin-left:auto;font-size:.66rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em}
      .cc .ring{--p:0;width:118px;height:118px;border-radius:50%;background:conic-gradient(var(--s1) calc(var(--p)*1%),var(--card-2) 0);display:grid;place-items:center;flex:none}
      .cc .ring>div{width:92px;height:92px;border-radius:50%;background:var(--card);display:grid;place-items:center;text-align:center}
      .cc .ring b{font-size:1.25rem;color:var(--emph);display:block;line-height:1}.cc .ring small{font-size:.62rem;color:var(--mut);text-transform:uppercase;letter-spacing:.06em}
      .cc .chart-wrap{position:relative;height:300px}
      .cc .empty{color:var(--mut);font-size:.85rem;padding:18px 0;text-align:center}
      @media (max-width:575px){.cc .chart-wrap{height:240px}.cc .tile .v{font-size:1.2rem}}
      @media print{.sidebar,.topbar,header,nav,.cc form,.cc .seg,.btn{display:none!important}.cc .panel,.cc .tile{break-inside:avoid}}
    </style>
    <div class="cc mb-3" id="cc">
      <div class="d-flex align-items-center flex-wrap gap-2 mb-2"><h5 class="mb-0 fw-bold" style="color:var(--emph)"><i class="fa-solid fa-gauge-high me-2" style="color:var(--pri)"></i>Command center</h5>
        <span class="small mut ms-1"><span class="live-dot"></span> Live — updates by itself · <span id="ccAt"><?= h($CC['at']) ?></span></span>
        <div class="ms-auto d-flex gap-2 flex-wrap align-items-center">
          <?php if ($aSuper): ?><form method="POST" action="<?= h(a_self()) ?>" class="d-flex gap-1 align-items-center"><?= csrf_field() ?><input type="hidden" name="act" value="company_target"><input type="hidden" name="ret" value="?p=dashboard">
            <input name="target" class="form-control form-control-sm" style="width:150px" inputmode="numeric" placeholder="Monthly target" value="<?= (float)getSetting('company_target_month', '0') > 0 ? h(number_format((float)getSetting('company_target_month', '0'), 0, '.', '')) : '' ?>" title="Company sales target per month (<?= h(CURRENCY) ?>)">
            <button class="btn btn-sm btn-outline-secondary" title="Save the monthly target"><i class="fa-solid fa-bullseye"></i></button></form><?php endif; ?>
          <a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'purchases_monthly'])) ?>"><i class="fa-solid fa-file-csv me-1"></i>Monthly report</a>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button></div></div>
      <div class="row g-2 mb-3" id="ccKpi"></div>
      <div class="row g-3 mb-3">
        <div class="col-xl-8"><div class="panel">
          <div class="hd"><span class="t"><i class="fa-solid fa-chart-column me-2" style="color:var(--s1)"></i>Revenue trend</span><span class="st" id="ccTrendSum"></span>
            <div class="ms-auto d-flex align-items-center gap-3 flex-wrap"><div class="lg"><span><i style="background:var(--s1)"></i>Mobile money</span><span><i style="background:var(--s3)"></i>Vouchers (cash in shop)</span><span><i class="l"></i><span id="ccAvgLbl">7-day average</span></span></div>
              <div class="seg" id="ccRange"><button data-r="30d" class="on">30 days</button><button data-r="90d">90 days</button><button data-r="12m">12 months</button></div></div></div>
          <div class="bd"><div class="chart-wrap"><canvas id="ccTrend" aria-label="Revenue per period: mobile money and vouchers" role="img"></canvas></div>
            <div class="small mut mt-1">Table view: <a href="#purchases">every month in numbers</a></div></div></div></div>
        <div class="col-xl-4"><div class="panel">
          <div class="hd"><span class="t"><i class="fa-solid fa-bullseye me-2" style="color:var(--s1)"></i>Month forecast</span><span class="st" id="ccFcMonth"></span></div>
          <div class="bd" id="ccFc"></div></div></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-xl-7"><div class="panel">
          <div class="hd"><span class="t"><i class="fa-solid fa-clock me-2" style="color:var(--s1)"></i>When customers buy</span><span class="st">purchases per weekday and hour · last 28 days</span>
            <span class="ms-auto st d-flex align-items-center gap-2">fewer <span style="display:inline-flex;gap:2px"><i style="width:12px;height:12px;border-radius:3px;background:color-mix(in srgb,var(--s1) 18%,var(--card-2))"></i><i style="width:12px;height:12px;border-radius:3px;background:color-mix(in srgb,var(--s1) 50%,var(--card-2))"></i><i style="width:12px;height:12px;border-radius:3px;background:var(--s1)"></i></span> more</span></div>
          <div class="bd"><div style="overflow-x:auto;-webkit-overflow-scrolling:touch"><div class="heat" id="ccHeat" style="min-width:560px"></div></div><div class="small mut mt-2" id="ccHeatTip">Busiest hours help you plan offers, staff and maintenance windows.</div></div></div></div>
        <div class="col-xl-5"><div class="panel">
          <div class="hd"><span class="t"><i class="fa-solid fa-sim-card me-2" style="color:var(--s1)"></i>Mobile networks</span><span class="st">paid portal payments · last 30 days</span></div>
          <div class="bd" id="ccNet"></div></div></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-xl-6"><div class="panel">
          <div class="hd"><span class="t"><i class="fa-solid fa-trophy me-2" style="color:#e0a106"></i>Top sellers this month</span><span class="st">vs the same days last month</span><a class="ms-auto small" href="<?= h(a_url(['p' => 'sellers'])) ?>">All sellers →</a></div>
          <div class="bd" id="ccTop"></div></div></div>
        <div class="col-xl-6"><div class="panel">
          <div class="hd"><span class="t"><i class="fa-solid fa-tower-broadcast me-2" style="color:var(--s1)"></i>Top access points</span><span class="st">sales · last 30 days</span><a class="ms-auto small" href="<?= h(a_url(['p' => 'routers'])) ?>">All access points →</a></div>
          <div class="bd" id="ccAps"></div></div></div>
      </div>
      <div class="d-flex align-items-center mb-2"><span class="fw-bold" style="color:var(--emph)"><i class="fa-solid fa-heart-pulse me-2" style="color:var(--ok)"></i>System health</span></div>
      <div class="row g-2" id="ccHealth"></div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
    <script>window.Chart||document.write('<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"><\/script>')</script>
    <script>(function(){ // v1.30 — command center (Chart.js), refreshed every 30 s and when the range changes
      var D=<?= json_encode($CC, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>, URL=<?= json_encode(a_url(['p' => 'dashboard', 'json' => 'charts'])) ?>, CUR=<?= json_encode(CURRENCY) ?>, range='30d', chart=null;
      var $=function(id){return document.getElementById(id)};
      function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
      function css(n){return getComputedStyle($('cc')).getPropertyValue(n).trim()}
      function money(v){return CUR+' '+Math.round(v).toLocaleString('en-US')}
      function short(v){v=+v||0;return v>=1e6?(v/1e6).toFixed(v>=1e7?0:1)+'M':v>=1e3?(v/1e3).toFixed(v>=1e4?0:1)+'k':String(Math.round(v))}
      function chg(c){if(c===null||c===undefined)return '';var cl=c>0?'up':(c<0?'down':'flat'),ic=c>0?'▲':(c<0?'▼':'■');return '<span class="chg '+cl+'">'+ic+' '+(c>0?'+':'')+c+'%</span>'}
      function spark(a){if(!a||a.length<2)return '';var w=200,h=34,mx=Math.max.apply(null,a)||1,st=w/(a.length-1),p=a.map(function(v,i){return [i*st,h-3-(v/mx)*(h-8)]});
        var l=p.map(function(q){return q[0].toFixed(1)+','+q[1].toFixed(1)}).join(' ');
        return '<svg class="spark" viewBox="0 0 '+w+' '+h+'" preserveAspectRatio="none" aria-hidden="true"><polygon points="0,'+h+' '+l+' '+w+','+h+'" fill="var(--s1)" opacity=".14"/><polyline points="'+l+'" fill="none" stroke="var(--s1)" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"/></svg>'}
      function kpis(){$('ccKpi').innerHTML=D.kpi.map(function(k){return '<div class="col-6 col-lg-4 col-xxl-2"><div class="tile"><div class="k"><i class="fa-solid fa-'+esc(k.ic)+'"></i>'+esc(k.k)+'</div><div class="v">'+esc(k.v)+'</div><div class="s">'+chg(k.chg)+'<span>'+esc(k.vs)+'</span></div>'+spark(k.spark)+'</div></div>'}).join('')}
      function fc(){var f=D.forecast,tg=f.target>0,pv=tg?f.tpct:f.pct,p=Math.min(100,pv||0);$('ccFcMonth').textContent=f.month;
        $('ccFc').innerHTML='<div class="d-flex align-items-center gap-3 mb-3"><div class="ring" style="--p:'+p+'"><div><div><b>'+(pv===null?'—':pv+'%')+'</b><small>'+(tg?'of target':'of last month')+'</small></div></div></div>'
          +'<div><div class="small mut">Expected by month end</div><div style="font-size:1.5rem;font-weight:800;color:var(--emph);letter-spacing:-.03em">'+money(f.proj)+'</div><div class="small mut">so far '+money(f.mtd)+' · last month '+money(f.last)+'</div></div></div>'
          +(tg?'<div class="small mb-2" style="color:var(--txt-2)"><i class="fa-solid fa-bullseye me-1" style="color:var(--s1)"></i>Target '+money(f.target)+' · on course for <b style="color:var(--emph)">'+f.tproj+'%</b> of it</div>':'')
          +'<div class="row g-2 mb-2"><div class="col-6"><div class="kpi"><div class="k">Daily average</div><div class="v">'+money(f.avg_day)+'</div></div></div><div class="col-6"><div class="kpi"><div class="k">Best day</div><div class="v">'+(f.best?money(f.best.a):'—')+'</div><div class="s">'+(f.best?esc(f.best.d):'')+'</div></div></div></div>'
          +'<div class="small" style="color:var(--txt-2)">'+(f.daily_need>0?'<i class="fa-solid fa-flag-checkered me-1" style="color:var(--s1)"></i>To beat last month: about <b style="color:var(--emph)">'+money(f.daily_need)+'</b> a day for the '+(f.days_left+1)+' day(s) left.':'<i class="fa-solid fa-circle-check me-1" style="color:var(--ok)"></i><b style="color:var(--emph)">Already above last month</b> — '+f.days_left+' day(s) to go.')+'</div>'}
      function heat(){var h=D.heat,mx=D.heat_max||1,d=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],o='<div></div>',best=[0,0,0];
        for(var x=0;x<24;x++)o+='<div class="text-center">'+(x%3===0?x:'')+'</div>';
        for(var r=0;r<7;r++){o+='<div class="r">'+d[r]+'</div>';for(var c=0;c<24;c++){var n=h[r][c],pc=n?Math.round(18+82*n/mx):0;if(n>best[0])best=[n,r,c];
          o+='<div class="c" style="'+(n?'background:color-mix(in srgb,var(--s1) '+pc+'%,var(--card-2))':'')+'" title="'+d[r]+' '+String(c).padStart(2,'0')+':00 – '+String(c+1).padStart(2,'0')+':00: '+n+' purchase(s)"></div>'}}
        $('ccHeat').innerHTML=o;if(best[0])$('ccHeatTip').innerHTML='<i class="fa-solid fa-fire me-1" style="color:#f47230"></i>Busiest: <b style="color:var(--emph)">'+d[best[1]]+' '+String(best[2]).padStart(2,'0')+':00–'+String(best[2]+1).padStart(2,'0')+':00</b> ('+best[0]+' purchases). Quiet hours are the best time for happy-hour offers and maintenance.'}
      function net(){var n=D.net,t=n.reduce(function(s,x){return s+x.a},0)||1;if(!n.length){$('ccNet').innerHTML='<div class="empty">No paid portal payments in the last 30 days.</div>';return}
        $('ccNet').innerHTML=n.map(function(x){var p=Math.round(x.a/t*100);return '<div class="mb-3"><div class="d-flex justify-content-between small mb-1"><span style="color:var(--emph);font-weight:650">'+esc(x.name)+'</span><span class="mut">'+money(x.a)+' · '+x.n+' payment(s) · <b style="color:var(--emph)">'+p+'%</b></span></div><div class="bar"><span style="width:'+p+'%"></span></div></div>'}).join('')}
      function lb(list,id,sub){var mx=list.length?list[0].s:1;if(!list.length){$(id).innerHTML='<div class="empty">No sales yet in this period.</div>';return}
        $(id).innerHTML=list.map(function(x,i){return '<div class="lb"><span class="rank '+(i<3?'g'+(i+1):'')+'">'+(i+1)+'</span><div class="flex-grow-1 min-w-0"><div class="d-flex justify-content-between gap-2"><span class="text-truncate" style="color:var(--emph);font-weight:650">'+esc(x.name)+'</span><b style="color:var(--emph);white-space:nowrap">'+money(x.s)+'</b></div>'
          +'<div class="d-flex justify-content-between gap-2 small mut"><span class="text-truncate">'+sub(x)+'</span>'+(x.chg!==undefined?chg(x.chg):'')+'</div><div class="bar mt-1"><span style="width:'+Math.max(3,Math.round(x.s/mx*100))+'%"></span></div></div></div>'}).join('')}
      function health(){$('ccHealth').innerHTML=D.health.map(function(x){var lbl={good:'OK',warn:'Check',bad:'Action',mute:'—'}[x.st]||'',tag=x.href?'a href="'+esc(x.href)+'"':'div';
        return '<div class="col-6 col-lg-4 col-xxl-2"><'+tag+' class="hl '+esc(x.st)+'"><span class="ic"><i class="fa-solid fa-'+esc(x.ic)+'"></i></span><div class="min-w-0"><div class="k">'+esc(x.k)+'</div><div class="v">'+esc(x.v)+'</div><div class="s text-truncate">'+esc(x.s)+'</div></div></'+(x.href?'a':'div')+'></div>'}).join('')}
      function trend(){if(typeof Chart==='undefined')return;var t=D.trend,s1=css('--s1'),s3=css('--s3'),ink=css('--ink2'),grid=getComputedStyle(document.documentElement).getPropertyValue('--line').trim()||'rgba(148,163,184,.15)',surf=getComputedStyle(document.documentElement).getPropertyValue('--card').trim()||'#0e1526';
        $('ccTrendSum').textContent=money(t.sum)+' · '+t.count.toLocaleString('en-US')+' purchase(s)';$('ccAvgLbl').textContent=D.range==='12m'?'3-month average':'7-day average';
        var ds=[{type:'bar',label:'Mobile money',data:t.mm,backgroundColor:s1,stack:'s',borderRadius:{topLeft:0,topRight:0,bottomLeft:4,bottomRight:4},borderSkipped:false,maxBarThickness:28,order:2},
                {type:'bar',label:'Vouchers',data:t.vc,backgroundColor:s3,stack:'s',borderColor:surf,borderWidth:{top:0,bottom:2,left:0,right:0},borderRadius:{topLeft:4,topRight:4,bottomLeft:0,bottomRight:0},borderSkipped:false,maxBarThickness:28,order:2},
                {type:'line',label:D.range==='12m'?'3-month average':'7-day average',data:t.avg,borderColor:ink,borderWidth:2,borderDash:[5,4],pointRadius:0,pointHoverRadius:4,tension:.35,order:1}];
        var opt={responsive:true,maintainAspectRatio:false,animation:{duration:500},interaction:{mode:'index',intersect:false},
          plugins:{legend:{display:false},tooltip:{backgroundColor:surf,titleColor:css('--ink2'),bodyColor:getComputedStyle(document.documentElement).getPropertyValue('--txt').trim(),borderColor:grid,borderWidth:1,padding:10,boxPadding:4,
            callbacks:{label:function(c){return ' '+c.dataset.label+': '+money(c.parsed.y)},footer:function(it){var s=0;it.forEach(function(c){if(c.dataset.type==='bar')s+=c.parsed.y});return 'Total: '+money(s)+' · '+t.n[it[0].dataIndex]+' purchase(s)'}}}},
          scales:{x:{stacked:true,grid:{display:false},ticks:{color:ink,maxRotation:0,autoSkipPadding:14,font:{size:11}},border:{display:false}},
                  y:{stacked:true,beginAtZero:true,grid:{color:grid,drawTicks:false},border:{display:false},ticks:{color:ink,padding:8,font:{size:11},callback:function(v){return short(v)}}}}};
        if(chart){chart.data.labels=t.labels;chart.data.datasets=ds;chart.options=opt;chart.update();return}
        chart=new Chart($('ccTrend'),{data:{labels:t.labels,datasets:ds},options:opt})}
      function all(){kpis();fc();heat();net();lb(D.top,'ccTop',function(x){return x.n+' purchase(s)'+(x.user?' · @'+esc(x.user):'')});
        lb(D.aps,'ccAps',function(x){return esc(x.where||'—')+(x.seller?' · '+esc(x.seller):'')+' · '+x.n+' sale(s)'});health();trend();$('ccAt').textContent=D.at}
      function load(r){fetch(URL+'&range='+encodeURIComponent(r||range),{credentials:'same-origin',cache:'no-store'}).then(function(x){return x.json()}).then(function(j){if(j&&j.ok){D=j;all()}}).catch(function(){})}
      document.querySelectorAll('#ccRange button').forEach(function(b){b.addEventListener('click',function(){document.querySelectorAll('#ccRange button').forEach(function(x){x.classList.toggle('on',x===b)});range=b.dataset.r;load(range)})});
      new MutationObserver(function(){if(chart){chart.destroy();chart=null}trend()}).observe(document.documentElement,{attributes:true,attributeFilter:['data-bs-theme']});
      all();if(typeof Chart==='undefined')window.addEventListener('load',trend);
      setInterval(function(){if(!document.hidden)load(range)},30000);document.addEventListener('visibilitychange',function(){if(!document.hidden)load(range)});
    })();</script>
    <?php // v1.29 — TOTAL PURCHASES (completed) of the whole system: today / this month / last month / overall + every month (updates live)
    $PM = a_purchMonths(); $pmNow = date('Y-m'); $pmAll = a_str('pmall', 1) === '1'; $pmKeys = array_keys($PM); $pmCount = count($pmKeys);
    if (!isset($PM[$pmNow])) { $PM = [$pmNow => ['n' => 0, 'mm' => 0.0, 'vc' => 0.0, 'tot' => 0.0, 'com' => 0.0]] + $PM; $pmKeys = array_keys($PM); }
    $pmShow = $pmAll ? $pmKeys : array_slice($pmKeys, 0, 24);
    $pmTot = ['n' => 0, 'mm' => 0.0, 'vc' => 0.0, 'tot' => 0.0, 'com' => 0.0]; foreach ($PM as $x) foreach ($pmTot as $k => $v) $pmTot[$k] += $x[$k];
    $pmAvg = $pmCount ? $pmTot['tot'] / $pmCount : 0.0; ?>
    <div class="card mb-3" id="purchases"><div class="card-header d-flex align-items-center flex-wrap gap-2"><span><i class="fa-solid fa-cart-shopping me-2" style="color:var(--pri)"></i>Total purchases (completed) — whole system</span>
      <span class="ms-auto small fw-normal mut"><span class="live-dot"></span> Live · updated <span data-live-at><?= h($LV['at']) ?></span></span></div>
      <div class="card-body pb-2"><div class="row g-2">
        <?php foreach ([['Today', 'p_today'], ['This month', 'p_month'], ['Last month', 'p_last'], ['Overall (all time)', 'p_all']] as [$pl, $pk]): ?>
        <div class="col-6 col-xl-3"><div class="kpi h-100"><div class="k"><?= h($pl) ?></div><div class="v text-body-emphasis" data-live="<?= $pk ?>"><?= $LV['v'][$pk] ?></div><div class="s small mut" data-live="<?= $pk ?>_s"><?= h($LV['v'][$pk . '_s']) ?></div></div></div>
        <?php endforeach; ?>
      </div></div>
      <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle"><thead><tr><th class="ps-3">Month</th><th class="text-end">Purchases</th><th class="text-end">Mobile money</th><th class="text-end">Vouchers (cash in shop)</th><th class="text-end">Total purchases</th><?php if ($aSeeEarn): ?><th class="text-end">Platform commission</th><th class="text-end pe-3">Sellers' share</th><?php endif; ?></tr></thead><tbody>
        <tr class="table-active"><td class="ps-3"><b>OVERALL</b> <span class="mut small">(<?= max(1, $pmCount) ?> month(s) · average <?= money($pmAvg) ?> / month)</span></td>
          <td class="text-end" data-live="pa_n"><b><?= number_format($pmTot['n']) ?></b></td><td class="text-end" data-live="pa_mm"><b><?= money($pmTot['mm']) ?></b></td><td class="text-end" data-live="pa_vc"><b><?= money($pmTot['vc']) ?></b></td><td class="text-end" data-live="pa_tot"><b><?= money($pmTot['tot']) ?></b></td>
          <?php if ($aSeeEarn): ?><td class="text-end"><b><?= money($pmTot['com']) ?></b></td><td class="text-end pe-3"><b><?= money(max(0, $pmTot['tot'] - $pmTot['com'])) ?></b></td><?php endif; ?></tr>
        <?php foreach ($pmShow as $i => $m): $x = $PM[$m]; $nx = $pmShow[$i + 1] ?? null; $cur = $m === $pmNow; ?>
        <tr><td class="ps-3"><?= h(date('F Y', strtotime($m . '-01'))) ?><?= $cur ? ' <span class="badge text-bg-primary">so far</span>' : '' ?></td>
          <td class="text-end"<?= $cur ? ' data-live="pm_n"' : '' ?>><?= number_format($x['n']) ?></td><td class="text-end"<?= $cur ? ' data-live="pm_mm"' : '' ?>><?= money($x['mm']) ?></td><td class="text-end"<?= $cur ? ' data-live="pm_vc"' : '' ?>><?= money($x['vc']) ?></td>
          <td class="text-end"><span<?= $cur ? ' data-live="pm_tot"' : '' ?>><b><?= money($x['tot']) ?></b></span><?php if ($nx !== null && !$cur): ?><div class="small"><?= a_delta($x['tot'], $PM[$nx]['tot']) ?></div><?php endif; ?></td>
          <?php if ($aSeeEarn): ?><td class="text-end"><?= money($x['com']) ?></td><td class="text-end pe-3"><?= money(max(0, $x['tot'] - $x['com'])) ?></td><?php endif; ?></tr>
        <?php endforeach; ?></tbody></table></div>
      <?php if ($pmCount > 24): ?><div class="card-footer small"><a href="<?= h(a_url(['p' => 'dashboard', 'pmall' => $pmAll ? 0 : 1])) ?>#purchases"><?= $pmAll ? 'Show only the latest 24 months' : 'Show all ' . $pmCount . ' months' ?></a></div><?php endif; ?>
    </div>
    <div class="row g-3 mb-3">
      <?= $card('Sales today (net)', money($E['today']), 'Mobile ' . money($E['mobile_today']) . ' • Vouchers ' . money($E['vouchers_today']) . ' (cash in shop)', 'coins', a_url(['p' => 'transactions'])) ?>
      <?php $tmA = Earnings::periods((int)$me['id'])['this']; $tmPl = $aSeeEarn ? Earnings::platform() : ['month' => 0]; ?>
      <?= $card('This month (earnings)', money((float)$tmA['gross'] + (float)$tmPl['month']), 'Mobile ' . money((float)$tmA['mobile']) . ' • Vouchers ' . money((float)$tmA['vouchers']) . ' • Platform ' . money((float)$tmPl['month']) . ' (commission + withdrawal fees) • no fees deducted', 'chart-line', a_url(['p' => 'transactions'])) ?>
      <?= $card('Portal payments today', $lv('paid_today'), $lv('paid_today_s'), 'mobile-retro', a_url(['p' => 'orders'])) ?>
      <?= $card('Withdrawals to handle', $lv('wd_n'), $lv('wd_sum') . ' • withdrawable (Sonic Pesa) ' . money($E['balance']), 'money-bill-transfer', a_url(['p' => 'withdrawals', 'status' => 'open'])) ?>
      <?php $abR = a_rows("SELECT user_type, COALESCE(SUM(balance),0) b, SUM(balance>0) n FROM users GROUP BY user_type"); $abT = 0.0; $abN = 0; $abP = []; foreach ($abR as $r) { $abT += (float)$r['b']; $abN += (int)$r['n']; $abP[] = ucfirst((string)$r['user_type']) . 's ' . money((float)$r['b']); } ?>
      <?= $card('All users\' available balances', money($abT), implode(' • ', $abP) . ' • ' . number_format($abN) . ' user(s) with a balance', 'wallet', a_url(['p' => 'sellers', 'sort' => 'balance'])) ?>
      <?= $card('Sellers', number_format($st['sellers']), $st['sellers_act'] . ' active • ' . $st['new_week'] . ' new users this week', 'store', a_url(['p' => 'sellers'])) ?>
      <?= $card('Clients (paying phones)', $lv('clients'), $lv('clients_s'), 'mobile-screen', a_url(['p' => 'clients'])) ?>
      <?= $card('Access points online', $st['online'] . ' / ' . $st['routers'], $st['stopped'] . ' hotspot(s) stopped', 'wifi', a_url(['p' => 'routers'])) ?>
      <?= $card('Live sessions', $lv('live'), $lv('vouchers_s'), 'signal', a_url(['p' => 'sessions'])) ?>
    </div>
    <?php // v1.7 — whole platform: this month / last month / all time (index.php v7.7 Earnings::periods)
    if (method_exists('Earnings', 'periods')):
        $AP = Earnings::periods(0);
        $APp = $aSeeEarn && method_exists('Earnings', 'platformPeriod') ? ['this' => Earnings::platformPeriod(date('Y-m-01 00:00:00'), null),
            'last' => Earnings::platformPeriod(date('Y-m-01 00:00:00', strtotime('first day of last month')), date('Y-m-01 00:00:00')), 'all' => Earnings::platformPeriod(null, null)] : null;
        $APc = ['this' => 'This month · ' . $AP['this_label'], 'last' => 'Last month · ' . $AP['last_label'], 'all' => 'All time']; ?>
    <div class="card mb-3"><div class="card-header d-flex align-items-center flex-wrap gap-2"><span><i class="fa-solid fa-chart-line me-2"></i>Earnings &amp; statistics — all sellers</span>
      <?php if ($AP['change'] !== null): ?><span class="ms-auto badge text-bg-<?= $AP['change'] >= 0 ? 'success' : 'danger' ?>"><?= ($AP['change'] >= 0 ? '+' : '') . h((string)$AP['change']) ?>% vs last month</span><?php endif; ?></div>
      <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th class="ps-3">Statistic</th><?php foreach ($APc as $l): ?><th class="text-end"><?= h($l) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ([['Sales (mobile money + vouchers)', fn($v, $k) => money($v['gross'])], ['Mobile money', fn($v, $k) => money($v['mobile'])], ['Vouchers used (cash in shop)', fn($v, $k) => money($v['vouchers'])],
                      ['Platform commission', fn($v, $k) => $GLOBALS['aSeeEarn'] ? money($v['commission']) : '—'], ['Sellers earned (after commission)', fn($v, $k) => '<b>' . money($v['net']) . '</b>'],
                      ['Platform earnings (commission + withdrawal fees)', fn($v, $k) => $APp ? '<b>' . money($APp[$k]['total']) . '</b>' : '—'],
                      ['Mobile money payments', fn($v, $k) => number_format($v['payments'])], ['Vouchers used', fn($v, $k) => number_format($v['vouchers_used'])], ['Vouchers generated', fn($v, $k) => number_format($v['vouchers_made'])],
                      ['WiFi sessions', fn($v, $k) => number_format($v['sessions'])], ['Customer devices', fn($v, $k) => number_format($v['customers'])], ['Data used', fn($v, $k) => h(fmtBytes($v['bytes']))],
                      ['Online hours', fn($v, $k) => number_format($v['hours'], 1)], ['Vouchers compensated (access point outages)', fn($v, $k) => number_format($v['comp_vouchers']) . ($v['comp_minutes'] ? ' <span class="mut small">(' . number_format($v['comp_minutes']) . ' min)</span>' : '')]] as [$rl, $rf]): ?>
        <tr><td class="ps-3 small"><?= h($rl) ?></td><?php foreach (array_keys($APc) as $k): ?><td class="text-end"><?= $rf($AP[$k], $k) ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?></tbody></table></div></div>
    <?php endif; ?>
    <?php if ($aSeeEarn): /* v1.16 — platform revenue cards: super admin only */ ?>
    <?php // v1.13 — platform revenue from EVERY source: mobile-money commission, voucher commission (earned + collected by how it was paid), withdrawal fees, SMS profit
    $rvP = ['Today' => [date('Y-m-d 00:00:00'), null], 'This month' => [date('Y-m-01 00:00:00'), null],
            'Last month' => [date('Y-m-01 00:00:00', strtotime('first day of last month')), date('Y-m-01 00:00:00')], 'All time' => [null, null]];
    $rvRng = function (string $col, ?string $f, ?string $t): array { $w = ''; $ty = ''; $a = []; if ($f !== null) { $w .= " AND $col >= ?"; $ty .= 's'; $a[] = $f; } if ($t !== null) { $w .= " AND $col < ?"; $ty .= 's'; $a[] = $t; } return [$w, $ty, $a]; };
    $rvS = function (string $sql, string $col, ?string $f, ?string $t, string $pre = '') use ($rvRng): float { [$w, $ty, $a] = $rvRng($col, $f, $t); return (float)a_val($sql . $w . $pre, $ty, ...$a); };
    $rvVc = a_vc(); $rv = [];
    foreach ($rvP as $lab => [$f, $t]) {
        $mm  = $rvS("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='commission' AND status='completed' AND transaction_ref NOT LIKE 'VCH%'", 'completed_at', $f, $t);
        $vcE = $rvVc ? $rvS("SELECT COALESCE(SUM(amount),0) FROM hs_voucher_commissions WHERE status<>'waived'", 'COALESCE(used_at, accrued_at)', $f, $t) : 0.0;
        $pv  = fn(string $cond) => $rvVc ? $rvS("SELECT COALESCE(SUM(amount),0) FROM hs_commission_invoices WHERE status='paid' AND $cond", 'paid_at', $f, $t) : 0.0;
        $vcM = $pv("COALESCE(paid_via,'sonicpesa') IN ('sonicpesa','mobile','mobile_money')"); $vcB = $pv("paid_via='balance'");
        $vcA = $pv("COALESCE(paid_via,'sonicpesa') NOT IN ('sonicpesa','mobile','mobile_money','balance')");
        $wd  = $rvS("SELECT COALESCE(SUM(GREATEST(fee - COALESCE(sonic_pesa_fee,0), 0)),0) FROM withdrawals WHERE status IN ('processing','completed')", 'COALESCE(processed_at, created_at)', $f, $t);
        $sm  = class_exists('Sms') && method_exists('Sms', 'profit') ? (float)Sms::profit($f, $t)['profit'] : 0.0;
        $vcC = $vcM + $vcB + $vcA;
        $rv[$lab] = ['mm' => $mm, 'vcE' => $vcE, 'vcM' => $vcM, 'vcB' => $vcB, 'vcA' => $vcA, 'vcC' => $vcC, 'wd' => $wd, 'sm' => $sm,
                     'earned' => $mm + $vcE + $wd + $sm, 'cash' => $mm + $vcC + $wd + $sm];
    }
    $rvDue = $rvVc ? (float)a_val("SELECT COALESCE(SUM(amount),0) FROM hs_voucher_commissions WHERE status IN ('open','invoiced')") : 0.0;
    $rvRows = [['Mobile-money commission (on every payment)', 'mm', false], ['Voucher commission earned (every used voucher)', 'vcE', false],
               ['&nbsp;&nbsp;↳ paid by mobile money (Sonic Pesa)', 'vcM', true], ['&nbsp;&nbsp;↳ paid from the seller\'s available balance', 'vcB', true], ['&nbsp;&nbsp;↳ marked paid by admin / other', 'vcA', true],
               ['Voucher commission collected (total paid)', 'vcC', false], ['Withdrawal fees (after gateway fee)', 'wd', false], ['SMS credits profit', 'sm', false]]; ?>
    <div class="card mb-3"><div class="card-header d-flex align-items-center flex-wrap gap-2"><span><i class="fa-solid fa-sack-dollar me-2"></i>Platform revenue — all sources</span>
      <span class="ms-auto small fw-normal mut">Voucher commission still to collect: <b><?= money($rvDue) ?></b> (not invoiced / unpaid)</span></div>
      <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th class="ps-3">Revenue</th><?php foreach (array_keys($rvP) as $l): ?><th class="text-end"><?= h($l) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($rvRows as [$rl, $rk, $sub]): ?><tr<?= $sub ? ' class="mut"' : '' ?>><td class="ps-3 small"><?= $rl ?></td><?php foreach ($rv as $v): ?><td class="text-end"><?= money($v[$rk]) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
      <tr class="table-active"><td class="ps-3"><b>Total revenue earned</b> <span class="mut small">(mobile + voucher commission earned + fees + SMS)</span></td><?php foreach ($rv as $v): ?><td class="text-end"><b><?= money($v['earned']) ?></b></td><?php endforeach; ?></tr>
      <tr><td class="ps-3"><b>Total collected in cash</b> <span class="mut small">(voucher commission counted when paid)</span></td><?php foreach ($rv as $v): ?><td class="text-end"><b><?= money($v['cash']) ?></b></td><?php endforeach; ?></tr>
      </tbody></table></div></div>
    <?php // v1.14 — platform revenue: OVERALL + EVERY MONTH (one grouped query per source, no per-month loops)
    $rvG = function (string $sql, string $col): array { $o = []; foreach (a_rows(str_replace('{M}', "DATE_FORMAT($col,'%Y-%m')", $sql)) as $r) { if ($r['m'] !== null) $o[(string)$r['m']] = (float)$r['s']; } return $o; };
    $mMm  = $rvG("SELECT {M} m, COALESCE(SUM(amount),0) s FROM transactions WHERE type='commission' AND status='completed' AND transaction_ref NOT LIKE 'VCH%' GROUP BY m", 'completed_at');
    $mVcE = $rvVc ? $rvG("SELECT {M} m, COALESCE(SUM(amount),0) s FROM hs_voucher_commissions WHERE status<>'waived' GROUP BY m", 'COALESCE(used_at, accrued_at)') : [];
    $mVcM = $rvVc ? $rvG("SELECT {M} m, COALESCE(SUM(amount),0) s FROM hs_commission_invoices WHERE status='paid' AND COALESCE(paid_via,'sonicpesa') IN ('sonicpesa','mobile','mobile_money') GROUP BY m", 'paid_at') : [];
    $mVcB = $rvVc ? $rvG("SELECT {M} m, COALESCE(SUM(amount),0) s FROM hs_commission_invoices WHERE status='paid' AND paid_via='balance' GROUP BY m", 'paid_at') : [];
    $mVcA = $rvVc ? $rvG("SELECT {M} m, COALESCE(SUM(amount),0) s FROM hs_commission_invoices WHERE status='paid' AND COALESCE(paid_via,'sonicpesa') NOT IN ('sonicpesa','mobile','mobile_money','balance') GROUP BY m", 'paid_at') : [];
    $mWd  = $rvG("SELECT {M} m, COALESCE(SUM(GREATEST(fee - COALESCE(sonic_pesa_fee,0), 0)),0) s FROM withdrawals WHERE status IN ('processing','completed') GROUP BY m", 'COALESCE(processed_at, created_at)');
    $mSm  = (class_exists('Sms') && method_exists('Sms', 'ready') && Sms::ready())
        ? $rvG("SELECT {M} m, COALESCE(SUM(amount),0) - COALESCE(SUM(sms*unit_cost),0) s FROM hs_sms_purchases WHERE status='paid' GROUP BY m", 'paid_at') : [];
    $mAll = array_filter(array_merge(array_keys($mMm), array_keys($mVcE), array_keys($mVcM), array_keys($mVcB), array_keys($mVcA), array_keys($mWd), array_keys($mSm)), fn($k) => preg_match('/^\d{4}-\d{2}$/', $k) && $k >= '2020-01');
    $mFirst = $mAll ? min($mAll) : date('Y-m'); $mNow = date('Y-m'); $mList = [];
    for ($c = strtotime($mFirst . '-01'); date('Y-m', $c) <= $mNow; $c = strtotime('+1 month', $c)) $mList[] = date('Y-m', $c);
    $mList = array_reverse($mList); $mCount = count($mList); $mShowAll = a_str('rvall', 1) === '1'; if (!$mShowAll && $mCount > 24) $mList = array_slice($mList, 0, 24);
    $mRow = function (string $m) use ($mMm, $mVcE, $mVcM, $mVcB, $mVcA, $mWd, $mSm): array {
        $o = ['mm' => $mMm[$m] ?? 0.0, 'vcE' => $mVcE[$m] ?? 0.0, 'vcM' => $mVcM[$m] ?? 0.0, 'vcB' => $mVcB[$m] ?? 0.0, 'vcA' => $mVcA[$m] ?? 0.0, 'wd' => $mWd[$m] ?? 0.0, 'sm' => $mSm[$m] ?? 0.0];
        $o['vcC'] = $o['vcM'] + $o['vcB'] + $o['vcA']; $o['earned'] = $o['mm'] + $o['vcE'] + $o['wd'] + $o['sm']; $o['cash'] = $o['mm'] + $o['vcC'] + $o['wd'] + $o['sm']; return $o; };
    $mOv = $rv['All time']; $mAvg = $mCount > 0 ? $mOv['earned'] / $mCount : 0.0;
    $mCells = function (array $v, bool $b = false): string { $f = fn($x) => $b ? '<b>' . money($x) . '</b>' : money($x);
        $col = '<div class="small mut">' . ($v['vcM'] > 0 ? 'mobile ' . money($v['vcM']) : '') . ($v['vcB'] > 0 ? ($v['vcM'] > 0 ? ' · ' : '') . 'balance ' . money($v['vcB']) : '') . ($v['vcA'] > 0 ? ' · other ' . money($v['vcA']) : '') . '</div>';
        return '<td class="text-end">' . $f($v['mm']) . '</td><td class="text-end">' . $f($v['vcE']) . '</td><td class="text-end">' . $f($v['vcC']) . ($v['vcC'] > 0 ? $col : '') . '</td><td class="text-end">' . $f($v['wd']) . '</td><td class="text-end">' . $f($v['sm']) . '</td>'; }; ?>
    <div class="card mb-3"><div class="card-header d-flex align-items-center flex-wrap gap-2"><span><i class="fa-solid fa-calendar-days me-2"></i>Platform revenue — overall and every month</span>
      <span class="ms-auto small fw-normal mut"><?= $mCount ?> month(s) since <?= h(date('F Y', strtotime($mFirst . '-01'))) ?> · average <b><?= money($mAvg) ?></b> / month</span></div>
      <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle"><thead><tr><th class="ps-3">Month</th><th class="text-end">Mobile-money commission</th><th class="text-end">Voucher commission earned</th><th class="text-end">Voucher commission collected</th><th class="text-end">Withdrawal fees</th><th class="text-end">SMS profit</th><th class="text-end">Total earned</th><th class="text-end pe-3">Collected in cash</th></tr></thead><tbody>
      <tr class="table-active"><td class="ps-3"><b>OVERALL</b> <span class="mut small">(all <?= $mCount ?> months)</span></td><?= $mCells($mOv, true) ?><td class="text-end"><b><?= money($mOv['earned']) ?></b></td><td class="text-end pe-3"><b><?= money($mOv['cash']) ?></b></td></tr>
      <?php foreach ($mList as $i => $m): $v = $mRow($m); $pv = isset($mList[$i + 1]) ? $mRow($mList[$i + 1]) : null; ?>
        <tr><td class="ps-3"><?= h(date('F Y', strtotime($m . '-01'))) ?><?= $m === $mNow ? ' <span class="badge text-bg-primary">so far</span>' : '' ?></td><?= $mCells($v) ?>
          <td class="text-end"><b><?= money($v['earned']) ?></b><?php if ($pv !== null && $m !== $mNow): ?><div class="small"><?= a_delta($v['earned'], $pv['earned']) ?></div><?php endif; ?></td><td class="text-end pe-3"><b><?= money($v['cash']) ?></b></td></tr>
      <?php endforeach; ?></tbody></table></div>
      <?php if ($mCount > 24): ?><div class="card-footer small"><?php if ($mShowAll): ?><a href="<?= h(a_url(['p' => 'dashboard'])) ?>">Show only the latest 24 months</a><?php else: ?><a href="<?= h(a_url(['p' => 'dashboard', 'rvall' => 1])) ?>">Show all <?= $mCount ?> months</a> <span class="mut">(older months hidden — the OVERALL row still includes them)</span><?php endif; ?></div><?php endif; ?></div>
    <?php endif; ?>
    <div class="row g-3">
      <div class="col-12"><?= securityPanel(securityIssues()) ?></div>
      <div class="col-xl-7"><div class="card"><div class="card-header d-flex"><span><i class="fa-solid fa-mobile-retro me-2"></i>Latest portal payments</span><a class="ms-auto small" href="<?= h(a_url(['p' => 'orders'])) ?>">All →</a></div><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Payment</th><th>Seller</th><th>Phone</th><th>Amount</th><th>Status</th></tr></thead><tbody>
        </tbody><tbody data-live="pay_rows"><?= $LV['v']['pay_rows'] ?></tbody><tbody class="d-none"><?php foreach ([] as $o): ?>
        <tr><td class="ps-3"><a class="mono" href="<?= h(a_url(['p' => 'order', 'id' => $o['id']])) ?>"><?= h($o['order_ref']) ?></a><div class="small mut"><?= a_ago($o['created_at']) ?></div></td><td><?= a_userLink($o['seller_id'], $o['username']) ?></td>
          <td class="mono"><a href="<?= h(a_url(['p' => 'client', 'phone' => $o['phone']])) ?>"><?= h($o['phone']) ?></a></td><td><?= money($o['amount']) ?></td><td><?= a_badge($o['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
      <div class="col-xl-5"><div class="card"><div class="card-header d-flex"><span><i class="fa-solid fa-clock-rotate-left me-2"></i>Recent activity</span><a class="ms-auto small" href="<?= h(a_url(['p' => 'logs'])) ?>">All →</a></div><div class="table-responsive"><table class="table table-sm"><tbody>
        <?php foreach (a_rows("SELECT a.*, u.username FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 10") as $a): ?>
        <tr><td class="ps-3 small"><b><?= h($a['username'] ?: 'system') ?></b> <span class="badge text-bg-secondary"><?= h($a['action']) ?></span><div class="mut text-truncate" style="max-width:360px"><?= h($a['description']) ?></div></td><td class="small mut text-end pe-3 text-nowrap"><?= a_ago($a['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
      <div class="col-12"><div class="card"><div class="card-header d-flex"><span><i class="fa-solid fa-user-plus me-2"></i>Newest accounts</span><a class="ms-auto small" href="<?= h(a_url(['p' => 'users'])) ?>">All →</a></div><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">User</th><th>Phone</th><th>Type</th><th>Status</th><th>Joined</th></tr></thead><tbody>
        <?php foreach (a_rows("SELECT * FROM users ORDER BY id DESC LIMIT 6") as $u): ?><tr><td class="ps-3"><?= a_userLink($u['id'], $u['username']) ?> <span class="mut small"><?= h($u['full_name']) ?></span></td><td class="mono"><?= h($u['phone']) ?></td><td><?= a_badge($u['user_type']) ?></td><td><?= a_badge($u['status']) ?></td><td class="small mut"><?= a_dt($u['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
    </div>
    <style>.live-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 0 rgba(34,197,94,.6);animation:lvP 1.8s infinite;margin-right:4px;vertical-align:middle}
      @keyframes lvP{70%{box-shadow:0 0 0 8px rgba(34,197,94,0)}100%{box-shadow:0 0 0 0 rgba(34,197,94,0)}}.lv-flash{animation:lvF 1.4s ease}@keyframes lvF{0%{background:rgba(34,197,94,.28)}100%{background:transparent}}
      .lv-toast{position:fixed;right:16px;bottom:16px;z-index:2000;background:#16a34a;color:#fff;padding:10px 14px;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.25);font-weight:600;opacity:0;transform:translateY(10px);transition:.3s}.lv-toast.show{opacity:1;transform:none}</style>
    <script>(function(){ // v1.29 — LIVE DASHBOARD: new figures every 10 s without reloading the page (paused while the tab is hidden)
      var last=<?= (int)$LV['last']['id'] ?>,busy=false,url=<?= json_encode(a_url(['p' => 'dashboard', 'json' => 'dash'])) ?>;
      function toast(t){var d=document.createElement('div');d.className='lv-toast';d.textContent='💰 New purchase: '+t;document.body.appendChild(d);setTimeout(function(){d.classList.add('show')},30);setTimeout(function(){d.classList.remove('show');setTimeout(function(){d.remove()},400)},6000)}
      function tick(){if(busy||document.hidden)return;busy=true;
        fetch(url,{credentials:'same-origin',cache:'no-store'}).then(function(r){return r.json()}).then(function(j){busy=false;if(!j||!j.ok)return;
          Object.keys(j.v||{}).forEach(function(k){document.querySelectorAll('[data-live="'+k+'"]').forEach(function(el){if(el.innerHTML!==j.v[k]){el.innerHTML=j.v[k];if(k!=='pay_rows'){el.classList.remove('lv-flash');void el.offsetWidth;el.classList.add('lv-flash')}}})});
          document.querySelectorAll('[data-live-at]').forEach(function(el){el.textContent=j.at});
          if(j.last&&j.last.id>last){if(last>0&&j.last.text)toast(j.last.text);last=j.last.id}
        }).catch(function(){busy=false})}
      setInterval(tick,10000);document.addEventListener('visibilitychange',function(){if(!document.hidden)tick()});
    })();</script>
    <?php break;

// ------------------------------------------------------------ PLATFORM EARNINGS (v1.1)
case 'earnings':
    $per = a_str('period', 12); if ($per === '') $per = 'month';
    $pf = a_str('from', 10); $pt = a_str('to', 10);
    [$fFrom, $fTo, $pLabel] = a_period($per, $pf, $pt);
    $all = a_earn(); $sel = a_earn($fFrom, $fTo); $pend = a_earnPending();
    [$x1, $x2] = a_period('today'); $eT = a_earn($x1, $x2); [$x1, $x2] = a_period('yesterday'); $eY = a_earn($x1, $x2);
    [$x1, $x2] = a_period('month'); $eM = a_earn($x1, $x2); [$x1, $x2] = a_period('last_month'); $eLM = a_earn($x1, $x2);
    [$x1, $x2] = a_period('year'); $eYr = a_earn($x1, $x2);
    $months = [];
    for ($i = 11; $i >= 0; $i--) {
        $mf = date('Y-m-01 00:00:00', strtotime("first day of -$i month")); $mt = date('Y-m-01 00:00:00', strtotime('+1 month', strtotime($mf)));
        $months[] = ['m' => $mf, 'e' => a_earn($mf, $mt)];
    }
    $mxE = max(1, max(array_map(fn($r) => $r['e']['total'], $months)));
    $comPct = (float)getSetting('platform_commission_percent', '0');
    $vcOn = getSetting('voucher_commission_enabled', '0') === '1'; $vcPct = (float)getSetting('voucher_commission_percent', '0');   // v1.4.1
    $fmtP = fn($v) => rtrim(rtrim(number_format((float)$v, 2), '0'), '.');
    $rF = $fFrom ?? '1970-01-01 00:00:00'; $rT = $fTo ?? '2999-12-31 23:59:59';
    // v1.6 — voucher commission per seller: charged (index.php v7.5+) or paid (older)
    $vcSub = a_vc()
        ? "((SELECT COALESCE(SUM(c.amount),0) FROM hs_voucher_commissions c WHERE c.seller_id=u.id AND c.status<>'waived' AND COALESCE(c.used_at,c.accrued_at)>=? AND COALESCE(c.used_at,c.accrued_at)<?)
            + (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.seller_id=u.id AND t.type='commission' AND t.status='completed' AND t.transaction_ref LIKE 'VCHC%' AND t.completed_at>=? AND t.completed_at<?
               AND NOT EXISTS (SELECT 1 FROM hs_voucher_commissions c2 WHERE c2.invoice_id IS NOT NULL AND CONCAT('VCHC', c2.invoice_id)=t.transaction_ref)))"
        : "(SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.seller_id=u.id AND t.type='commission' AND t.status='completed' AND t.transaction_ref LIKE 'VCHC%' AND t.completed_at>=? AND t.completed_at<?)";
    $vcPar = a_vc() ? [$rF, $rT, $rF, $rT] : [$rF, $rT];
    $bySeller = a_rows("SELECT u.id, u.username, u.full_name, u.status,
          (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.seller_id=u.id AND t.type='purchase' AND t.status='completed' AND t.completed_at>=? AND t.completed_at<?) gross,
          (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.seller_id=u.id AND t.type='commission' AND t.status='completed' AND t.transaction_ref NOT LIKE 'VCHC%' AND t.completed_at>=? AND t.completed_at<?) com,
          " . $vcSub . " vcom,
          (SELECT COALESCE(SUM(GREATEST(w.fee-COALESCE(w.sonic_pesa_fee,0),0)),0) FROM withdrawals w WHERE w.user_id=u.id AND w.status IN ('processing','completed') AND COALESCE(w.processed_at,w.created_at)>=? AND COALESCE(w.processed_at,w.created_at)<?) wdf,
          (SELECT COALESCE(SUM(COALESCE(w.sonic_pesa_fee,0)),0) FROM withdrawals w WHERE w.user_id=u.id AND w.status IN ('processing','completed') AND COALESCE(w.processed_at,w.created_at)>=? AND COALESCE(w.processed_at,w.created_at)<?) sf
        FROM users u WHERE u.user_type IN ('seller','admin')
        HAVING gross>0 OR com>0 OR vcom>0 OR wdf>0 ORDER BY (com+vcom+wdf) DESC, gross DESC LIMIT 100", 'ssss' . str_repeat('s', count($vcPar)) . 'ssss', $rF, $rT, $rF, $rT, ...array_merge($vcPar, [$rF, $rT, $rF, $rT]));
    $feed = a_rows("SELECT * FROM (
          (SELECT IF(t.transaction_ref LIKE 'VCHC%', 'vcommission', 'commission') k, t.amount amt, NULL sf, t.transaction_ref ref, t.seller_id uid, t.completed_at at FROM transactions t WHERE t.type='commission' AND t.status='completed'" . (a_vc() ? " AND t.transaction_ref NOT LIKE 'VCHC%'" : '') . " ORDER BY t.id DESC LIMIT 20)
          UNION ALL" . (a_vc() ? "
          (SELECT 'vcommission' k, c.amount amt, NULL sf, c.code ref, c.seller_id uid, c.accrued_at at FROM hs_voucher_commissions c WHERE c.status<>'waived' ORDER BY c.id DESC LIMIT 20)
          UNION ALL" : '') . "
          (SELECT 'withdrawal' k, GREATEST(w.fee-COALESCE(w.sonic_pesa_fee,0),0) amt, w.sonic_pesa_fee sf, CONCAT('WD', w.id) ref, w.user_id uid, COALESCE(w.processed_at,w.created_at) at FROM withdrawals w WHERE w.status IN ('processing','completed') ORDER BY w.id DESC LIMIT 20)
        ) x ORDER BY at DESC LIMIT 14");
    $uName = []; foreach (a_sellers() as $sl) $uName[(int)$sl['id']] = $sl['username'];
    $comShare = $all['total'] > 0 ? round($all['commission'] / $all['total'] * 100, 1) : 0;
    $vcShare = $all['total'] > 0 ? round($all['voucher_com'] / $all['total'] * 100, 1) : 0; $wdShare = $all['total'] > 0 ? max(0, round(100 - $comShare - $vcShare, 1)) : 0;   // v1.4.1
    $periods = ['today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'month' => 'This month', 'last_month' => 'Last month', 'year' => 'This year', 'all' => 'All time', 'custom' => 'Custom dates'];
    ?>
    <div class="hero mb-3">
      <div class="row g-4 align-items-center">
        <div class="col-lg-5">
          <div class="lbl"><i class="fa-solid fa-sack-dollar" style="color:var(--pri)"></i>Total platform earnings · all time</div>
          <div class="big"><small><?= h(CURRENCY) ?></small><?= number_format($all['total'], 0) ?></div>
          <div class="note mb-3">What the platform keeps: <b>sales commission</b>, the <b>voucher commission</b> <?= a_vc() ? '(counted when each voucher is used — deducted from the seller\'s voucher sales at the same moment)' : 'paid by sellers' ?>, plus the <b>platform part of withdrawal fees</b>. The fee Sonic Pesa charges on withdrawals is paid to Sonic Pesa and is <b>never counted</b> here.</div>
          <div class="d-flex flex-wrap gap-2"><span class="chip"><i class="fa-solid fa-percent"></i>Commission <?= h(rtrim(rtrim(number_format($comPct, 2), '0'), '.')) ?>% of Sonic Pesa sales</span><span class="chip"><i class="fa-solid fa-ticket"></i><?= $vcOn ? 'Voucher commission ' . h($fmtP($vcPct)) . '% · billed monthly' : 'Voucher commission: off' ?></span><span class="chip"><i class="fa-solid fa-money-bill-transfer"></i>Withdrawal fee <?= h((string)WITHDRAWAL_FEE_PERCENT) ?>%</span><span class="chip excl"><i class="fa-solid fa-ban"></i>Sonic Pesa <?= h((string)SONIC_PESA_FEE_PERCENT) ?>% not counted</span></div>
        </div>
        <div class="col-lg-7"><div class="row g-2">
          <div class="col-6 col-md-3"><div class="kpi"><div class="k">Today</div><div class="v"><?= h(money($eT['total'])) ?></div><div class="s"><?= a_delta($eT['total'], $eY['total']) ?: 'vs yesterday' ?></div></div></div>
          <div class="col-6 col-md-3"><div class="kpi"><div class="k">This month</div><div class="v"><?= h(money($eM['total'])) ?></div><div class="s"><?= a_delta($eM['total'], $eLM['total']) ?: 'vs last month' ?></div></div></div>
          <div class="col-6 col-md-3"><div class="kpi"><div class="k">This year</div><div class="v"><?= h(money($eYr['total'])) ?></div><div class="s"><?= date('Y') ?> so far</div></div></div>
          <div class="col-6 col-md-3"><div class="kpi"><div class="k">On the way</div><div class="v"><?= h(money($pend['total'])) ?></div><div class="s"><?= (int)$pend['n'] ?> withdrawal(s)<?= a_vc() ? ' · to collect from sellers ' . h(money($pend['vc_collect'])) : ' · voucher commission ' . h(money($pend['vc_due'] + $pend['vc_open'])) ?></div></div></div>
          <div class="col-12 mt-2"><div class="split"><span style="width:<?= $comShare ?>%;background:var(--pri)"></span><span style="width:<?= $vcShare ?>%;background:var(--vio)"></span><span style="width:<?= $wdShare ?>%;background:var(--ok)"></span></div>
            <div class="d-flex flex-wrap gap-3 mt-2 small"><span class="d-inline-flex align-items-center gap-2"><span class="dot c1"></span>Sales commission <b class="text-body-emphasis"><?= h(money($all['commission'])) ?></b> <span class="mut">(<?= $comShare ?>%)</span></span>
              <span class="d-inline-flex align-items-center gap-2"><span class="dot c3"></span>Voucher commission <b class="text-body-emphasis"><?= h(money($all['voucher_com'])) ?></b> <span class="mut">(<?= $vcShare ?>%)</span></span>
              <span class="d-inline-flex align-items-center gap-2"><span class="dot c2"></span>Withdrawal fees <b class="text-body-emphasis"><?= h(money($all['wd_fees'])) ?></b> <span class="mut">(<?= $wdShare ?>%)</span></span>
              <span class="d-inline-flex align-items-center gap-2 mut">Gross sales <b class="text-body-emphasis"><?= h(money($all['gross'])) ?></b></span></div></div>
        </div></div>
      </div>
    </div>

    <div class="card mb-3"><div class="card-body py-3">
      <form class="filters d-flex flex-wrap gap-2 align-items-center" method="GET"><input type="hidden" name="p" value="earnings">
        <span class="small fw-semibold me-1"><i class="fa-solid fa-calendar-days me-1" style="color:var(--pri)"></i>Period</span>
        <select name="period" class="form-select form-select-sm" onchange="document.getElementById('cust').classList.toggle('d-none',this.value!=='custom');if(this.value!=='custom')this.form.submit()"><?php foreach ($periods as $k => $v): ?><option value="<?= h($k) ?>"<?= $per === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
        <span id="cust" class="d-flex gap-2 <?= $per === 'custom' ? '' : 'd-none' ?>"><input type="date" name="from" class="form-control form-control-sm" value="<?= h($pf) ?>"><input type="date" name="to" class="form-control form-control-sm" value="<?= h($pt) ?>"><button class="btn btn-sm btn-primary">Apply</button></span>
        <a class="btn btn-sm btn-outline-secondary ms-auto" href="<?= h(a_url(['export' => 'earnings'])) ?>"><i class="fa-solid fa-file-csv me-1"></i>Export 24 months</a>
      </form>
    </div></div>

    <div class="row g-3 mb-3">
      <div class="col-6 col-lg-4 col-xl"><div class="card stat h-100"><i class="ic fa-solid fa-sack-dollar"></i><div class="k">Platform earnings</div><div class="v"><?= h(money($sel['total'])) ?></div><div class="s"><?= h($pLabel) ?></div></div></div>
      <div class="col-6 col-lg-4 col-xl"><div class="card stat h-100"><i class="ic fa-solid fa-percent"></i><div class="k">Sales commission</div><div class="v"><?= h(money($sel['commission'])) ?></div><div class="s">from <?= h(money(max(0, $sel['gross'] - $sel['voucher_gross']))) ?> mobile money sales</div></div></div>
      <div class="col-6 col-lg-4 col-xl"><div class="card stat h-100"><i class="ic fa-solid fa-ticket" style="--ic:var(--vio);--ic-rgb:var(--vio-rgb)"></i><div class="k">Voucher commission</div><div class="v"><?= h(money($sel['voucher_com'])) ?></div><div class="s"><?= $sel['voucher_mode'] === 'charged' ? 'charged on ' . (int)$sel['voucher_charged_n'] . ' voucher(s) · collected ' . h(money($sel['voucher_paid'])) . ' · voucher sales ' . h(money($sel['voucher_gross'])) : (int)$sel['voucher_n'] . ' invoice(s) paid · voucher sales ' . h(money($sel['voucher_gross'])) ?></div></div></div>
      <div class="col-6 col-lg-4 col-xl"><div class="card stat h-100"><i class="ic fa-solid fa-money-bill-transfer"></i><div class="k">Withdrawal fees (platform)</div><div class="v"><?= h(money($sel['wd_fees'])) ?></div><div class="s"><?= (int)$sel['wd_n'] ?> paid / processing withdrawal(s)</div></div></div>
      <div class="col-6 col-lg-4 col-xl"><div class="card stat h-100"><i class="ic fa-solid fa-ban" style="--ic:var(--neu);--ic-rgb:var(--neu-rgb)"></i><div class="k">Sonic Pesa fees · excluded</div><div class="v excl"><?= h(money($sel['sonic'])) ?></div><div class="s">paid to Sonic Pesa — not platform income</div></div></div>
    </div>
    <?php if ($pend['vc_n'] > 0 || $pend['locked'] > 0 || $pend['vc_open'] > 0): ?>
    <div class="card mb-3"><div class="card-body py-3 d-flex flex-wrap align-items-center gap-3">
      <span class="av sm" style="background:rgba(var(--vio-rgb),.15);color:var(--vio)"><i class="fa-solid fa-file-invoice-dollar"></i></span>
      <div class="flex-grow-1 min-w-0"><div class="fw-semibold">Voucher commission still to be collected from sellers: <?= h(money($pend['vc_due'] + $pend['vc_open'])) ?></div>
        <div class="small mut"><?= a_vc() ? h(money($pend['vc_open'])) . ' charged on ' . (int)$pend['vc_open_n'] . ' voucher(s), not invoiced yet · ' : '' ?><?= (int)$pend['vc_n'] ?> open invoice(s) <?= h(money($pend['vc_due'])) ?><?= $pend['vc_overdue'] ? ' · <b style="color:var(--bad)">' . (int)$pend['vc_overdue'] . ' overdue (' . h(money($pend['vc_overdue_amt'])) . ')</b>' : '' ?> · <?= (int)$pend['locked'] ?> seller account(s) locked · <?= a_vc() ? 'already counted in the earnings above' : 'counted in earnings once paid' ?></div></div>
      <a class="btn btn-sm btn-outline-primary" href="<?= h(a_vc() ? a_url(['p' => 'commissions']) : 'index.php?page=commissions') ?>"><i class="fa-solid fa-ticket me-1"></i>Manage commissions</a>
    </div></div>
    <?php endif; ?>

    <div class="row g-3">
      <div class="col-xl-8"><div class="card h-100"><div class="card-header d-flex align-items-center"><i class="fa-solid fa-chart-column me-2"></i>Platform earnings — last 12 months
        <span class="ms-auto small fw-normal d-flex gap-3"><span class="d-inline-flex align-items-center gap-2"><span class="dot c1"></span>Sales commission</span><span class="d-inline-flex align-items-center gap-2"><span class="dot c3"></span>Voucher commission</span><span class="d-inline-flex align-items-center gap-2"><span class="dot c2"></span>Withdrawal fees</span></span></div><div class="card-body">
        <svg class="ch" viewBox="0 0 720 250" width="100%" role="img" aria-label="Platform earnings per month"><?php
          $bw = 720 / 12; $i = 0;
          foreach ([0.25, 0.5, 0.75, 1] as $gl) echo '<line class="gl" x1="0" x2="720" y1="' . (210 - 180 * $gl) . '" y2="' . (210 - 180 * $gl) . '" stroke-dasharray="3 4"/>';
          foreach ($months as $r) {
              $e = $r['e']; $x = $i * $bw + 12; $w = $bw - 24; $hc = 180 * $e['commission'] / $mxE; $hv = 180 * $e['voucher_com'] / $mxE; $hw = 180 * $e['wd_fees'] / $mxE;
              echo '<g class="bar"><title>' . h(date('F Y', strtotime($r['m']))) . ': ' . h(money($e['total'])) . ' (sales commission ' . h(money($e['commission'])) . ', voucher commission ' . h(money($e['voucher_com'])) . ', withdrawal fees ' . h(money($e['wd_fees'])) . ')</title>'
                 . '<rect class="hit" x="' . ($i * $bw + 3) . '" y="0" width="' . ($bw - 6) . '" height="210" rx="6" fill="transparent"/>'
                 . '<rect class="b1" x="' . $x . '" y="' . (210 - $hc) . '" width="' . $w . '" height="' . max(0, $hc) . '" rx="4"/>'
                 . '<rect class="b3" x="' . $x . '" y="' . (210 - $hc - $hv) . '" width="' . $w . '" height="' . max(0, $hv) . '" rx="4"/>'
                 . '<rect class="b2" x="' . $x . '" y="' . (210 - $hc - $hv - $hw) . '" width="' . $w . '" height="' . max(0, $hw) . '" rx="4"/>'
                 . ($e['total'] > 0 ? '<text class="tx" x="' . ($x + $w / 2) . '" y="' . max(12, 204 - $hc - $hv - $hw) . '" text-anchor="middle" style="font-size:10px;fill-opacity:.75">' . h(number_format($e['total'] >= 1000000 ? $e['total'] / 1000000 : ($e['total'] >= 1000 ? $e['total'] / 1000 : $e['total']), $e['total'] >= 1000000 ? 1 : 0) . ($e['total'] >= 1000000 ? 'M' : ($e['total'] >= 1000 ? 'k' : ''))) . '</text>' : '')
                 . '</g><text class="tx" x="' . ($x + $w / 2) . '" y="230" text-anchor="middle">' . date('M', strtotime($r['m'])) . '</text>';
              $i++;
          }
          echo '<text class="tx" x="2" y="22">' . h(money($mxE)) . '</text>';
        ?></svg></div></div></div>
      <div class="col-xl-4"><div class="card h-100"><div class="card-header d-flex"><span><i class="fa-solid fa-bolt me-2"></i>Latest earnings</span></div>
        <div class="list-group list-group-flush feed">
        <?php foreach ($feed as $r): $isV = $r['k'] === 'vcommission'; $isC = $r['k'] === 'commission' || $isV; ?>
          <div class="list-group-item d-flex align-items-center gap-3"><span class="av sm" style="background:<?= $isV ? 'rgba(var(--vio-rgb),.15);color:var(--vio)' : ($isC ? 'rgba(var(--pri-rgb),.15);color:var(--pri)' : 'rgba(var(--ok-rgb),.15);color:var(--ok)') ?>"><i class="fa-solid fa-<?= $isV ? 'ticket' : ($isC ? 'percent' : 'money-bill-transfer') ?>"></i></span>
            <div class="flex-grow-1 min-w-0"><div class="fw-semibold text-truncate"><?= $isV ? 'Voucher commission' : ($isC ? 'Sales commission' : 'Withdrawal fee') ?> <span class="mut fw-normal small">· <?= h($uName[(int)$r['uid']] ?? ('#' . (int)$r['uid'])) ?></span></div>
              <div class="small mut text-truncate"><span class="mono"><?= h($r['ref']) ?></span> · <?= a_ago($r['at']) ?><?= !$isC && (float)$r['sf'] > 0 ? ' · Sonic Pesa ' . h(money($r['sf'])) . ' excluded' : '' ?></div></div>
            <b class="text-nowrap" style="color:var(--ok)">+<?= h(money($r['amt'])) ?></b></div>
        <?php endforeach; if (!$feed): ?><div class="empty"><i class="fa-solid fa-sack-dollar"></i>No earnings recorded yet.</div><?php endif; ?>
        </div></div></div>

      <div class="col-xl-7"><div class="card"><div class="card-header d-flex align-items-center"><span><i class="fa-solid fa-store me-2"></i>Earnings by seller · <?= h($pLabel) ?></span><span class="ms-auto small mut fw-normal"><?= count($bySeller) ?> seller(s)</span></div>
        <div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Seller</th><th class="text-end">Gross sales</th><th class="text-end">Commission</th><th class="text-end">Voucher comm.</th><th class="text-end">Withdrawal fees</th><th class="text-end pe-3">Platform earned</th></tr></thead><tbody>
        <?php $sumT = max(0.01, array_sum(array_map(fn($r) => (float)$r['com'] + (float)$r['vcom'] + (float)$r['wdf'], $bySeller)));
          foreach ($bySeller as $r): $tot = (float)$r['com'] + (float)$r['vcom'] + (float)$r['wdf']; ?>
          <tr><td class="ps-3"><div class="d-flex align-items-center gap-2"><span class="av sm"><?= h(strtoupper(mb_substr($r['full_name'] ?: $r['username'], 0, 1))) ?></span><div class="min-w-0"><?= a_userLink($r['id'], $r['username']) ?><div class="small mut text-truncate"><?= h($r['full_name']) ?></div></div></div></td>
            <td class="text-end"><?= h(money($r['gross'])) ?></td><td class="text-end"><?= h(money($r['com'])) ?></td><td class="text-end"><?= h(money($r['vcom'])) ?></td><td class="text-end"><?= h(money($r['wdf'])) ?><?= (float)$r['sf'] > 0 ? '<div class="small excl">Sonic ' . h(money($r['sf'])) . '</div>' : '' ?></td>
            <td class="text-end pe-3"><b class="text-body-emphasis"><?= h(money($tot)) ?></b><div class="progress mt-1 ms-auto" style="height:4px;width:90px"><div class="progress-bar" style="width:<?= round($tot / $sumT * 100, 1) ?>%;background:linear-gradient(90deg,var(--pri),var(--pri-2))"></div></div></td></tr>
        <?php endforeach; if (!$bySeller): ?><tr><td colspan="6" class="empty"><i class="fa-solid fa-store"></i>No earnings in this period.</td></tr><?php endif; ?>
        </tbody></table></div></div></div>

      <div class="col-xl-5"><div class="card"><div class="card-header d-flex align-items-center"><span><i class="fa-solid fa-calendar me-2"></i>Month by month</span><a class="ms-auto small" href="<?= h(a_url(['export' => 'earnings'])) ?>">CSV →</a></div>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th class="ps-3">Month</th><th class="text-end">Commission</th><th class="text-end">Voucher</th><th class="text-end">W/d fees</th><th class="text-end pe-3">Earned</th></tr></thead><tbody>
        <?php foreach (array_reverse($months) as $r): $e = $r['e']; ?>
          <tr><td class="ps-3 fw-semibold"><?= date('M Y', strtotime($r['m'])) ?></td><td class="text-end"><?= h(money($e['commission'])) ?></td><td class="text-end"><?= h(money($e['voucher_com'])) ?></td><td class="text-end"><?= h(money($e['wd_fees'])) ?></td><td class="text-end pe-3"><b class="text-body-emphasis"><?= h(money($e['total'])) ?></b></td></tr>
        <?php endforeach; ?>
          <tr><td class="ps-3 fw-bold">All time</td><td class="text-end fw-semibold"><?= h(money($all['commission'])) ?></td><td class="text-end fw-semibold"><?= h(money($all['voucher_com'])) ?></td><td class="text-end fw-semibold"><?= h(money($all['wd_fees'])) ?></td><td class="text-end pe-3 fw-bold" style="color:var(--ok)"><?= h(money($all['total'])) ?></td></tr>
        </tbody></table></div></div></div>
    </div>
    <?php break;

// ------------------------------------------------------------ SEARCH
case 'search':
    $q = a_str('q', 80); $L = a_like($q);
    ?><form class="d-flex gap-2 mb-3" method="GET"><input type="hidden" name="p" value="search"><input name="q" class="form-control" value="<?= h($q) ?>" placeholder="Username, name, phone, email, voucher code, payment ref, MAC, access point…" autofocus><button class="btn btn-primary">Search</button></form><?php
    if (mb_strlen($q) < 2) { echo '<div class="mut">Type at least 2 characters.</div>'; break; }
    $macQ = normMac($q);
    $sec = [
        'Users' => a_rows("SELECT id, username, full_name, phone, email, user_type, status FROM users WHERE username LIKE ? OR full_name LIKE ? OR phone LIKE ? OR email LIKE ? ORDER BY id DESC LIMIT 25", 'ssss', $L, $L, $L, $L),
        'Clients' => a_rows("SELECT phone, COUNT(*) n, MAX(created_at) last_at FROM hs_orders WHERE phone LIKE ? GROUP BY phone ORDER BY last_at DESC LIMIT 25", 's', $L),
        'Vouchers' => a_rows("SELECT v.id, v.code, v.status, v.batch, v.sold_to_phone, u.username FROM hs_vouchers v LEFT JOIN users u ON u.id=v.seller_id WHERE v.code LIKE ? OR v.sold_to_phone LIKE ? OR v.batch LIKE ? OR v.last_mac LIKE ? ORDER BY v.id DESC LIMIT 25", 'ssss', $L, $L, $L, $macQ !== '' ? $macQ : $L),
        'Payments' => a_rows("SELECT o.id, o.order_ref, o.phone, o.amount, o.status, o.created_at, u.username FROM hs_orders o LEFT JOIN users u ON u.id=o.seller_id WHERE o.order_ref LIKE ? OR o.phone LIKE ? OR o.gateway_ref LIKE ? OR o.sp_transid LIKE ? OR o.client_mac LIKE ? ORDER BY o.id DESC LIMIT 25", 'sssss', $L, $L, $L, $L, $macQ !== '' ? $macQ : $L),
        'Access points' => a_rows("SELECT d.id, d.device_name, d.ap_mac, d.ssid, d.nas_id, u.username FROM hs_devices d LEFT JOIN users u ON u.id=d.user_id WHERE d.device_name LIKE ? OR d.ap_mac LIKE ? OR d.ssid LIKE ? OR d.nas_id LIKE ? OR d.omada_nas_id LIKE ? OR d.location LIKE ? LIMIT 25", 'ssssss', $L, $macQ !== '' ? $macQ : $L, $L, $L, $L, $L),
        'Sessions' => a_rows("SELECT s.id, s.username, s.mac, s.ip, s.status, s.started_at, u.username seller FROM hs_sessions s LEFT JOIN users u ON u.id=s.seller_id WHERE s.mac LIKE ? OR s.ip LIKE ? OR s.username LIKE ? ORDER BY s.id DESC LIMIT 25", 'sss', $macQ !== '' ? $macQ : $L, $L, $L),
    ];
    $any = false;
    foreach ($sec as $name => $list) { if (!$list) continue; $any = true; ?>
      <div class="card mb-3"><div class="card-header"><?= h($name) ?> <span class="badge text-bg-secondary"><?= count($list) ?></span></div><div class="list-group list-group-flush">
      <?php foreach ($list as $r):
        if ($name === 'Users') { $href = a_url(['p' => 'user', 'id' => $r['id']]); $txt = '<b>' . h($r['username']) . '</b> ' . h($r['full_name']) . ' <span class="mono mut">' . h($r['phone']) . ' • ' . h($r['email']) . '</span> ' . a_badge($r['user_type']) . ' ' . a_badge($r['status']); }
        elseif ($name === 'Clients') { $href = a_url(['p' => 'client', 'phone' => $r['phone']]); $txt = '<b class="mono">' . h($r['phone']) . '</b> <span class="mut">' . (int)$r['n'] . ' payment(s) • last ' . a_ago($r['last_at']) . '</span>'; }
        elseif ($name === 'Vouchers') { $href = a_url(['p' => 'vouchers', 'q' => $r['code']]); $txt = '<b class="mono">' . h($r['code']) . '</b> ' . a_badge($r['status']) . ' <span class="mut">' . h($r['username']) . ' • batch ' . h($r['batch']) . ($r['sold_to_phone'] ? ' • ' . h($r['sold_to_phone']) : '') . '</span>'; }
        elseif ($name === 'Payments') { $href = a_url(['p' => 'order', 'id' => $r['id']]); $txt = '<b class="mono">' . h($r['order_ref']) . '</b> ' . a_badge($r['status']) . ' ' . money($r['amount']) . ' <span class="mut">' . h($r['phone']) . ' • ' . h($r['username']) . ' • ' . a_dt($r['created_at']) . '</span>'; }
        elseif ($name === 'Access points') { $href = a_url(['p' => 'routers', 'q' => $r['ap_mac']]); $txt = '<b>' . h($r['device_name']) . '</b> <span class="mono mut">' . h($r['ap_mac']) . '</span> <span class="mut">' . h($r['ssid']) . ' • ' . h($r['username']) . '</span>'; }
        else { $href = a_url(['p' => 'sessions', 'state' => 'all', 'q' => $r['mac']]); $txt = '<span class="mono">' . h($r['mac']) . '</span> ' . a_badge($r['status']) . ' <span class="mut">' . h($r['username']) . ' • ' . h($r['ip']) . ' • ' . h($r['seller']) . ' • ' . a_dt($r['started_at']) . '</span>'; } ?>
        <a class="list-group-item list-group-item-action bg-transparent" href="<?= h($href) ?>"><?= $txt ?></a>
      <?php endforeach; ?></div></div>
    <?php }
    if (!$any) echo '<div class="alert alert-secondary">Nothing found for “' . h($q) . '”.</div>';
    break;

// ------------------------------------------------------------ USERS
case 'users':
    $q = a_str('q'); $ty = a_str('type', 10); $ss = a_str('status', 10);
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = '(u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; $tp .= 'ssss'; array_push($pa, a_like($q), a_like($q), a_like($q), a_like($q)); }
    if (in_array($ty, ['admin', 'seller', 'customer'], true)) { $w[] = 'u.user_type=?'; $tp .= 's'; $pa[] = $ty; }
    if (in_array($ss, ['active', 'inactive', 'suspended'], true)) { $w[] = 'u.status=?'; $tp .= 's'; $pa[] = $ss; }
    if ($ss === 'locked' && a_lockOn()) $w[] = 'u.admin_locked=1';   // v1.10
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM users u WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 30);
    $list = a_rows("SELECT u.*, (SELECT COUNT(*) FROM hs_devices d WHERE d.user_id=u.id AND (d.router_model_id IS NULL OR d.router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))) devs FROM users u WHERE $wh ORDER BY u.id DESC LIMIT $off, 30", $tp, ...$pa);
    $cnt = []; foreach (a_rows("SELECT user_type, COUNT(*) n FROM users GROUP BY user_type") as $r) $cnt[$r['user_type']] = (int)$r['n'];
    ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
      <form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="users">
        <input name="q" class="form-control form-control-sm" placeholder="Name, username, phone, email" value="<?= h($q) ?>">
        <select name="type" class="form-select form-select-sm"><?= a_opts(['admin' => 'Admins (' . ($cnt['admin'] ?? 0) . ')', 'seller' => 'Sellers (' . ($cnt['seller'] ?? 0) . ')', 'customer' => 'Customers (' . ($cnt['customer'] ?? 0) . ')'], $ty, 'All types') ?></select>
        <select name="status" class="form-select form-select-sm"><?= a_opts(['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'] + (a_lockOn() ? ['locked' => 'Locked by admin (' . (int)a_val("SELECT COUNT(*) FROM users WHERE admin_locked=1") . ')'] : []), $ss, 'Any status') ?></select>
        <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
      <div class="ms-auto d-flex gap-2"><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'users'])) ?>"><i class="fa-solid fa-file-csv me-1"></i>CSV</a>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" data-title="Add user" data-fill='{"id":0,"user_type":"seller","status":"active","sms_enabled":1,"email_enabled":1}'><i class="fa-solid fa-user-plus me-1"></i>Add user</button></div>
    </div>
    <div class="small mut mb-2"><i class="fa-solid fa-wallet me-1"></i>Sum of all available balances (all users): <b><?= money((float)a_val("SELECT COALESCE(SUM(balance),0) FROM users")) ?></b></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">User</th><th>Contact</th><th>Type</th><th>Status</th><th>Balance</th><th>Access points</th><th>Last login</th><th>Joined</th><th class="text-end pe-3">Actions</th></tr></thead><tbody>
    <?php foreach ($list as $u): $self = (int)$u['id'] === $uidA; ?>
      <tr><td class="ps-3"><?= a_userLink($u['id'], $u['username']) ?><div class="small mut"><?= h($u['full_name']) ?></div></td>
        <td class="small"><span class="mono"><?= h($u['phone']) ?></span><div class="mut"><?= h($u['email']) ?></div></td>
        <td><?= a_badge($u['user_type']) ?></td><td><?= a_badge($u['status']) ?><?= a_lockBadge($u) ?></td><td><?= money($u['balance']) ?></td><td><?= (int)$u['devs'] ?></td>
        <td class="small mut"><?= a_ago($u['last_login']) ?></td><td class="small mut"><?= a_dt($u['created_at'], 'd M Y') ?></td>
        <td class="text-end pe-3 text-nowrap">
          <a class="btn btn-sm btn-outline-primary" href="<?= h(a_url(['p' => 'user', 'id' => $u['id']])) ?>" title="Open"><i class="fa-solid fa-eye"></i></a>
          <button class="btn btn-sm btn-outline-secondary" title="Edit" data-bs-toggle="modal" data-bs-target="#userModal" data-title="Edit <?= h($u['username']) ?>" data-fill="<?= a_json(['id' => (int)$u['id'], 'username' => $u['username'], 'full_name' => $u['full_name'], 'email' => $u['email'], 'phone' => $u['phone'], 'user_type' => $u['user_type'], 'status' => $u['status'], 'email_verified' => (int)$u['email_verified'], 'phone_verified' => (int)$u['phone_verified'], 'sms_enabled' => (int)$u['sms_enabled'], 'email_enabled' => (int)$u['email_enabled']]) ?>"><i class="fa-solid fa-pen"></i></button>
          <?php if (!$self): ?>
            <?= a_btn('user_status', ['id' => $u['id'], 'status' => $u['status'] === 'active' ? 'suspended' : 'active'], $u['status'] === 'active' ? '<i class="fa-solid fa-user-lock"></i>' : '<i class="fa-solid fa-user-check"></i>', $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success', $u['status'] === 'active' ? 'Suspend ' . $u['username'] . '? They will not be able to sign in.' : '', $u['status'] === 'active' ? 'Suspend' : 'Activate') ?>
            <?php if ($u['user_type'] === 'seller' && a_lockOn()): /* v1.10 — quick lock (hotspot stopped) / unlock; reason on the user page */ ?><?= (int)($u['admin_locked'] ?? 0) === 1
                ? a_btn('user_unlock', ['id' => $u['id']], '<i class="fa-solid fa-lock-open"></i>', 'btn-success', 'Unlock the account of ' . $u['username'] . '?', 'Unlock account')
                : (function () use ($u) { $ow = a_owed((int)$u['id']); return a_btn('user_lock', ['id' => $u['id'], 'stop_hotspot' => 1, 'autopay' => $ow > 0 ? 1 : 0], '<i class="fa-solid fa-lock"></i>', 'btn-outline-warning', 'Lock the account of ' . $u['username'] . '? Their dashboard AND WiFi hotspot stop' . ($ow > 0 ? ' until the commission of ' . money($ow) . ' is paid (Sonic Pesa) or you unlock it.' : ' until you unlock it (add a reason on the user page).'), 'Lock account'); })() ?><?php endif; ?>
            <?php if ($u['user_type'] !== 'admin' && $u['status'] === 'active'): ?><?= a_btn('user_login_as', ['id' => $u['id']], '<i class="fa-solid fa-right-to-bracket"></i>', 'btn-outline-warning', 'Open the website as ' . $u['username'] . '? Come back here to return to your admin account.', 'Login as') ?><?php endif; ?>
          <?php endif; ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="9" class="p-4 text-center mut">No users found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ USER (detail)
case 'user':
    $u = a_row("SELECT * FROM users WHERE id=?", 'i', a_int('id'));
    if (!$u) { echo '<div class="alert alert-warning">User not found.</div>'; break; }
    $id = (int)$u['id']; $self = $id === $uidA;
    $E = Earnings::summary($id);
    $c = fn($sql) => (int)a_val($sql, 'i', $id);
    $nums = ['routers' => $c("SELECT COUNT(*) FROM hs_devices WHERE user_id=? AND (router_model_id IS NULL OR router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))"), 'pk' => $c("SELECT COUNT(*) FROM hs_packages WHERE seller_id=?"),
        'vav' => $c("SELECT COUNT(*) FROM hs_vouchers WHERE seller_id=? AND status IN ('available','sold')"), 'live' => $c("SELECT COUNT(*) FROM hs_sessions WHERE seller_id=? AND status='active'"),
        'orders' => $c("SELECT COUNT(*) FROM hs_orders WHERE seller_id=? AND status='paid'")];
    $fill = ['id' => $id, 'username' => $u['username'], 'full_name' => $u['full_name'], 'email' => $u['email'], 'phone' => $u['phone'], 'user_type' => $u['user_type'], 'status' => $u['status'],
        'email_verified' => (int)$u['email_verified'], 'phone_verified' => (int)$u['phone_verified'], 'sms_enabled' => (int)$u['sms_enabled'], 'email_enabled' => (int)$u['email_enabled']];
    ?>
    <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
      <span class="logo" style="width:54px;height:54px;font-size:1.3rem;color:#fff;font-weight:800"><?= h(strtoupper(mb_substr($u['full_name'] ?: $u['username'], 0, 1))) ?></span>
      <div><div class="h5 mb-0 text-body-emphasis"><?= h($u['full_name']) ?> <?= a_badge($u['user_type']) ?> <?= a_badge($u['status']) ?><?= a_lockBadge($u) ?></div>
        <div class="small mut">@<?= h($u['username']) ?> • <span class="mono"><?= h($u['phone']) ?></span> • <?= h($u['email']) ?> • joined <?= a_dt($u['created_at'], 'd M Y') ?> • last login <?= a_ago($u['last_login']) ?> • ref <?= h($u['referral_code']) ?><?php if (array_key_exists('privacy_accepted_at', $u) && $u['user_type'] === 'seller'): ?> • privacy policy <?= $u['privacy_accepted_at'] ? '<span class="text-success">accepted ' . a_dt($u['privacy_accepted_at'], 'd M Y') . '</span>' . (class_exists('Privacy') && (string)$u['privacy_version'] !== Privacy::version() ? ' <span class="text-warning">(older version)</span>' : '') : '<span class="text-warning">not accepted</span>' ?><?php endif; ?></div></div>
      <div class="ms-auto d-flex flex-wrap gap-2">
        <?php if (class_exists('Report') && $u['user_type'] !== 'client'): /* v1.12 */ ?><a class="btn btn-sm btn-outline-primary" href="index.php?page=reports&amp;type=seller&amp;id=<?= (int)$id ?>&amp;period=month"><i class="fa-solid fa-chart-column me-1"></i>Report</a><?php if (class_exists('ReportPdf')): /* v1.15 */ ?> <a class="btn btn-sm btn-outline-danger" href="index.php?export=report_pdf&amp;type=seller&amp;id=<?= (int)$id ?>&amp;period=month"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a><?php endif; ?><?php endif; ?>
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#userModal" data-title="Edit <?= h($u['username']) ?>" data-fill="<?= a_json($fill) ?>"><i class="fa-solid fa-pen me-1"></i>Edit</button>
        <?php if (!$self): ?>
          <?= a_btn('user_status', ['id' => $id, 'status' => $u['status'] === 'active' ? 'suspended' : 'active'], $u['status'] === 'active' ? '<i class="fa-solid fa-user-lock me-1"></i>Suspend' : '<i class="fa-solid fa-user-check me-1"></i>Activate', $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success', $u['status'] === 'active' ? 'Suspend this account?' : '') ?>
          <?php if ($u['user_type'] !== 'admin' && $u['status'] === 'active'): ?><?= a_btn('user_login_as', ['id' => $id], '<i class="fa-solid fa-right-to-bracket me-1"></i>Login as', 'btn-outline-warning', 'Open the website as ' . $u['username'] . '?') ?><?php endif; ?>
        <?php endif; ?>
      </div></div></div>
    <div class="row g-3 mb-3">
      <?php foreach ([['Withdrawable (Sonic Pesa)', money($u['balance']), 'wallet'], ['Earned (net)', money($E['total']), 'coins'], ['Voucher cash (in shop)', money($E['vouchers']), 'store'], ['This month', money($E['month']), 'chart-line'], ['Withdrawn', money($E['withdrawn']), 'money-bill-transfer'],
                      ['Access points', $nums['routers'], 'wifi'], ['Packages', $nums['pk'], 'box'], ['Unused vouchers', $nums['vav'], 'ticket'], ['Live sessions', $nums['live'], 'signal']] as [$k, $v, $ic]): ?>
        <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-<?= $ic ?>"></i><div class="k"><?= h($k) ?></div><div class="v text-body-emphasis"><?= is_int($v) ? number_format($v) : $v ?></div></div></div>
      <?php endforeach; ?>
    </div>
    <?php if ($u['user_type'] === 'seller' && a_lockOn()): $isLk = (int)($u['admin_locked'] ?? 0) === 1;   // v1.10 — manual account lock ?>
    <div class="card mb-3<?= $isLk ? ' border-danger' : '' ?>" id="lock"><div class="card-header d-flex align-items-center flex-wrap gap-2"><span><i class="fa-solid fa-lock me-2"></i>Account lock</span>
      <?= $isLk ? '<span class="badge text-bg-danger"><i class="fa-solid fa-lock me-1"></i>Locked since ' . h(a_dt($u['admin_locked_at'], 'd M Y H:i')) . '</span>' . ((int)$u['admin_lock_hotspot'] ? ' <span class="badge text-bg-warning">hotspot stopped</span>' : ' <span class="badge text-bg-info">hotspot running</span>') : '<span class="badge text-bg-success">not locked</span>' ?></div>
      <div class="card-body">
      <?php if ($isLk): ?>
        <?php if (a_lockPayOn()): $owL = a_owed($id); ?><div class="mb-2"><span class="mut">Outstanding voucher commission:</span> <b class="<?= $owL > 0 ? 'text-danger' : 'text-success' ?>"><?= h(money($owL)) ?></b>
          <?= (int)($u['admin_lock_autopay'] ?? 0) ? '<span class="badge text-bg-info ms-1">unlocks automatically when paid (Sonic Pesa)</span>' : '<span class="badge text-bg-secondary ms-1">manual unlock only</span>' ?></div><?php endif; ?>
        <div class="mb-2"><span class="mut">Reason shown to the seller:</span> <b><?= h((string)($u['admin_lock_reason'] ?: '—')) ?></b><?php if (!empty($u['admin_locked_by'])): ?> <span class="small mut">• by <?= h((string)a_val("SELECT username FROM users WHERE id=?", 'i', (int)$u['admin_locked_by'])) ?></span><?php endif; ?></div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <?= a_btn('user_unlock', ['id' => $id], '<i class="fa-solid fa-lock-open me-1"></i>Unlock account', 'btn-success', 'Unlock the account of ' . $u['username'] . '? Dashboard and hotspot work again.') ?>
          <?= a_form('user_lock', ['id' => $id], 'Save the new lock settings?', 'd-flex flex-wrap gap-2 align-items-center') ?><input name="reason" class="form-control form-control-sm" style="max-width:260px" maxlength="255" value="<?= h((string)($u['admin_lock_reason'] ?? '')) ?>" placeholder="Reason">
            <div class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="stop_hotspot" value="1" id="lkh2" <?= (int)$u['admin_lock_hotspot'] ? 'checked' : '' ?>><label class="form-check-label" for="lkh2">Stop hotspot</label></div>
            <?php if (a_lockPayOn()): ?><div class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="autopay" value="1" id="lkp2" <?= (int)($u['admin_lock_autopay'] ?? 0) ? 'checked' : '' ?>><label class="form-check-label" for="lkp2">Unlock when paid</label></div><?php endif; ?>
            <button class="btn btn-sm btn-outline-danger">Update lock</button></form>
        </div>
      <?php else: ?>
        <p class="small mut mb-2">The seller can still sign in but only sees an "Account locked" page (with your reason), Messages, Notifications and Commission. Unlike Suspend, the seller sees why and can message you. It stays until you unlock it.</p>
        <?= a_form('user_lock', ['id' => $id], 'Lock the account of ' . $u['username'] . ' now?', 'row g-2 align-items-end') ?>
          <div class="col-md-6"><label class="form-label small mb-1">Reason (shown to the seller)</label><input name="reason" class="form-control form-control-sm" maxlength="255" placeholder="e.g. Unpaid invoice, contract review…"></div>
          <div class="col-md-4"><div class="form-check small"><input class="form-check-input" type="checkbox" name="stop_hotspot" value="1" id="lkh1" checked><label class="form-check-label" for="lkh1">Also stop the hotspot (portal + RADIUS, disconnect <?= (int)$nums['live'] ?> online)</label></div>
            <?php if (a_lockPayOn()): $owU = a_owed($id); ?><div class="form-check small"><input class="form-check-input" type="checkbox" name="autopay" value="1" id="lkp1" <?= $owU > 0 ? 'checked' : '' ?>><label class="form-check-label" for="lkp1">Unlock automatically when the voucher commission is paid<?= $owU > 0 ? ' (owes ' . h(money($owU)) . ')' : ' (owes nothing now)' ?></label></div><?php endif; ?></div>
          <div class="col-md-2"><button class="btn btn-sm btn-danger w-100"><i class="fa-solid fa-lock me-1"></i>Lock</button></div>
        </form>
      <?php endif; ?>
      </div></div>
    <?php endif; ?>
    <?php if ($u['user_type'] === 'seller' && a_vc()):   // v1.5 — voucher commission of this seller
        $uB = VoucherCommission::balance($id); $uPct = VoucherCommission::percent($id);
        $uCh = a_row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a FROM hs_voucher_commissions WHERE seller_id=? AND status<>'waived'", 'i', $id) ?: ['n' => 0, 'a' => 0];
        $uPaid = (float)a_val("SELECT COALESCE(SUM(amount),0) FROM hs_commission_invoices WHERE seller_id=? AND status='paid'", 'i', $id);
        $uDue = a_val("SELECT MIN(due_at) FROM hs_commission_invoices WHERE seller_id=? AND status IN ('unpaid','overdue')", 'i', $id); ?>
    <div class="card mb-3<?= (int)$u['billing_locked'] ? ' border-danger' : '' ?>"><div class="card-header d-flex align-items-center flex-wrap gap-2"><span><i class="fa-solid fa-ticket me-2"></i>Voucher commission</span>
      <?= (int)$u['billing_locked'] ? '<span class="badge text-bg-danger"><i class="fa-solid fa-lock me-1"></i>Account locked · unpaid commission</span>' : '<span class="badge text-bg-success">active</span>' ?>
      <a class="ms-auto small" href="<?= h(a_url(['p' => 'commissions', 'view' => 'vouchers', 'seller' => $id])) ?>">Vouchers charged →</a><a class="small" href="<?= h(a_url(['p' => 'commissions', 'view' => 'invoices', 'seller' => $id, 'status' => 'all'])) ?>">Invoices →</a></div>
      <div class="card-body"><div class="row g-3 align-items-end">
        <div class="col-6 col-lg-2"><div class="small mut">Rate</div><div class="fw-bold fs-5"><?= h(a_pct($uPct)) ?>%</div><div class="small mut"><?= $u['voucher_commission_percent'] !== null ? 'special rate' : 'default rate' ?></div></div>
        <div class="col-6 col-lg-2"><div class="small mut">Not invoiced</div><div class="fw-bold fs-5"><?= h(money($uB['open_amt'])) ?></div><div class="small mut"><?= (int)$uB['open_n'] ?> voucher(s)</div></div>
        <div class="col-6 col-lg-2"><div class="small mut">Invoiced, unpaid</div><div class="fw-bold fs-5"><?= h(money($uB['inv_amt'])) ?></div><div class="small mut"><?= $uDue ? 'due ' . a_dt($uDue, 'd M Y') : (int)$uB['inv_n'] . ' invoice(s)' ?></div></div>
        <div class="col-6 col-lg-2"><div class="small mut">Total to pay</div><div class="fw-bold fs-5 text-body-emphasis"><?= h(money($uB['total'])) ?></div><div class="small mut">paid all time <?= h(money($uPaid)) ?></div></div>
        <div class="col-12 col-lg-4"><?= a_form('cm_seller_percent', ['seller' => $id], '', 'd-flex gap-2 align-items-end') ?><div class="flex-grow-1"><label class="form-label small mb-1">Special rate % (empty = default)</label><input name="percent" type="number" step="0.1" min="0" max="100" class="form-control form-control-sm" value="<?= h($u['voucher_commission_percent'] !== null ? a_pct($u['voucher_commission_percent']) : '') ?>" placeholder="default"></div><button class="btn btn-sm btn-outline-primary">Save</button></form>
          <div class="small mut mt-1"><?= number_format((int)$uCh['n']) ?> voucher(s) charged · <?= h(money($uCh['a'])) ?> all time</div></div>
      </div></div></div>
    <?php endif; ?>
    <div class="row g-3 mb-3">
      <div class="col-lg-4"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-scale-balanced me-2"></i>Adjust balance</div><div class="card-body">
        <?= a_form('user_balance', ['id' => $id], 'Change this balance?', '') ?>
          <div class="btn-group w-100 mb-2" role="group"><input type="radio" class="btn-check" name="dir" value="credit" id="dc" checked><label class="btn btn-sm btn-outline-success" for="dc">+ Credit</label><input type="radio" class="btn-check" name="dir" value="debit" id="dd"><label class="btn btn-sm btn-outline-danger" for="dd">− Debit</label></div>
          <input name="amount" type="number" step="0.01" min="1" class="form-control form-control-sm mb-2" placeholder="Amount (<?= h(CURRENCY) ?>)" required>
          <input name="reason" class="form-control form-control-sm mb-2" placeholder="Reason (shown to the user)" required maxlength="250">
          <button class="btn btn-sm btn-primary w-100">Apply</button></form></div></div></div>
      <div class="col-lg-4"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-key me-2"></i>Set a new password</div><div class="card-body">
        <?= a_form('user_password', ['id' => $id], 'Replace the password of ' . $u['username'] . '?', '') ?>
          <div class="input-group input-group-sm mb-2"><input name="password" id="npw" type="text" minlength="6" class="form-control mono" required placeholder="New password"><button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('npw').value=genPw()">Generate</button></div>
          <div class="small mut mb-2">Give the new password to the user — they can change it under Profile.</div>
          <button class="btn btn-sm btn-primary w-100">Save password</button></form></div></div></div>
      <div class="col-lg-4"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-bell me-2"></i>Send a notification</div><div class="card-body">
        <?= a_form('user_notify', ['id' => $id], '', '') ?>
          <input name="title" class="form-control form-control-sm mb-2" placeholder="Title" required maxlength="200">
          <textarea name="message" class="form-control form-control-sm mb-2" rows="2" placeholder="Message" required maxlength="2000"></textarea>
          <select name="type" class="form-select form-select-sm mb-2"><?= a_opts(['info' => 'Info', 'success' => 'Success', 'warning' => 'Warning', 'error' => 'Error', 'payment' => 'Payment']) ?></select>
          <button class="btn btn-sm btn-primary w-100">Send</button></form></div></div></div>
    </div>
    <?php
    $tabs = [
        'routers' => ['Access points', a_rows("SELECT * FROM hs_devices WHERE user_id=? ORDER BY id DESC LIMIT 50", 'i', $id)],
        'packages' => ['Packages', a_rows("SELECT * FROM hs_packages WHERE seller_id=? ORDER BY sort_order, id LIMIT 50", 'i', $id)],
        'orders' => ['Portal payments', a_rows("SELECT * FROM hs_orders WHERE seller_id=? ORDER BY id DESC LIMIT 50", 'i', $id)],
        'vouchers' => ['Vouchers', a_rows("SELECT v.*, p.name pname FROM hs_vouchers v LEFT JOIN hs_packages p ON p.id=v.package_id WHERE v.seller_id=? ORDER BY v.id DESC LIMIT 50", 'i', $id)],
        'wd' => ['Withdrawals', a_rows("SELECT * FROM withdrawals WHERE user_id=? ORDER BY id DESC LIMIT 50", 'i', $id)],
        'tx' => ['Transactions', a_rows("SELECT * FROM transactions WHERE seller_id=? OR user_id=? ORDER BY id DESC LIMIT 50", 'ii', $id, $id)],
        'act' => ['Activity', a_rows("SELECT * FROM activity_logs WHERE user_id=? ORDER BY id DESC LIMIT 50", 'i', $id)],
    ];
    ?>
    <ul class="nav nav-tabs mb-0" role="tablist"><?php $first = true; foreach ($tabs as $k => [$label, $list]): ?><li class="nav-item"><button class="nav-link<?= $first ? ' active' : '' ?>" data-bs-toggle="tab" data-bs-target="#t-<?= $k ?>" type="button"><?= h($label) ?> <span class="badge text-bg-secondary"><?= count($list) ?></span></button></li><?php $first = false; endforeach; ?></ul>
    <div class="tab-content card border-top-0 rounded-top-0 mb-3">
      <div class="tab-pane fade show active table-responsive" id="t-routers"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Access point</th><th>MAC</th><th>SSID</th><th>Status</th><th>Last seen</th></tr></thead><tbody>
        <?php foreach ($tabs['routers'][1] as $d): ?><tr><td class="ps-3"><?= h($d['device_name']) ?><div class="small mut"><?= h($d['location']) ?></div></td><td class="mono"><?= h($d['ap_mac']) ?></td><td><?= h($d['ssid']) ?></td><td><?= a_badge(a_isOnline($d) ? 'online' : 'offline') ?> <?= (int)$d['is_active'] ? '' : a_badge('stopped') ?></td><td class="small mut"><?= a_ago($d['last_seen']) ?></td></tr><?php endforeach; ?>
        </tbody></table><div class="p-2"><a class="small" href="<?= h(a_url(['p' => 'routers', 'seller' => $id])) ?>">Manage access points →</a></div></div>
      <div class="tab-pane fade table-responsive" id="t-packages"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Package</th><th>Price</th><th>Time</th><th>Speed</th><th>Portal</th><th>Active</th></tr></thead><tbody>
        <?php foreach ($tabs['packages'][1] as $p): ?><tr><td class="ps-3"><?= h($p['name']) ?></td><td><?= money($p['price']) ?></td><td><?= h(a_mins((int)$p['duration_minutes'])) ?> <span class="mut small"><?= h($p['time_mode']) ?></span></td><td class="small"><?= (float)$p['speed_down_mbps'] ?>/<?= (float)$p['speed_up_mbps'] ?> Mbps</td><td><?= (int)$p['show_on_portal'] ? '✓' : '—' ?></td><td><?= (int)$p['is_active'] ? '✓' : '—' ?></td></tr><?php endforeach; ?>
        </tbody></table><div class="p-2"><a class="small" href="<?= h(a_url(['p' => 'packages', 'seller' => $id])) ?>">Manage packages →</a></div></div>
      <div class="tab-pane fade table-responsive" id="t-orders"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Payment</th><th>Phone</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($tabs['orders'][1] as $o): ?><tr><td class="ps-3"><a class="mono" href="<?= h(a_url(['p' => 'order', 'id' => $o['id']])) ?>"><?= h($o['order_ref']) ?></a></td><td class="mono"><?= h($o['phone']) ?></td><td><?= money($o['amount']) ?></td><td><?= a_badge($o['status']) ?></td><td class="small mut"><?= a_dt($o['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table><div class="p-2"><a class="small" href="<?= h(a_url(['p' => 'orders', 'seller' => $id])) ?>">All payments →</a></div></div>
      <div class="tab-pane fade table-responsive" id="t-vouchers"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Code</th><th>Package</th><th>Status</th><th>Source</th><th>Created</th></tr></thead><tbody>
        <?php foreach ($tabs['vouchers'][1] as $v): ?><tr><td class="ps-3 mono"><?= h($v['code']) ?></td><td><?= h($v['pname']) ?></td><td><?= a_badge($v['status']) ?></td><td class="small"><?= h($v['source']) ?></td><td class="small mut"><?= a_dt($v['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table><div class="p-2"><a class="small" href="<?= h(a_url(['p' => 'vouchers', 'seller' => $id])) ?>">All vouchers →</a></div></div>
      <div class="tab-pane fade table-responsive" id="t-wd"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">#</th><th>Amount</th><th>Net</th><th>To</th><th>Status</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($tabs['wd'][1] as $w): ?><tr><td class="ps-3">WD<?= (int)$w['id'] ?></td><td><?= money($w['amount']) ?></td><td><?= money($w['net_amount']) ?></td><td class="small"><?= h($w['method']) ?> <span class="mono"><?= h($w['account_number']) ?></span></td><td><?= a_badge($w['status']) ?></td><td class="small mut"><?= a_dt($w['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
      <div class="tab-pane fade table-responsive" id="t-tx"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Ref</th><th>Type</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($tabs['tx'][1] as $t): ?><tr><td class="ps-3 mono small"><?= h($t['transaction_ref']) ?><div class="mut text-truncate" style="max-width:260px"><?= h($t['notes']) ?></div></td><td><?= h($t['type']) ?></td><td class="small"><?= h($t['payment_method']) ?></td><td><?= money($t['amount']) ?></td><td><?= a_badge($t['status']) ?></td><td class="small mut"><?= a_dt($t['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
      <div class="tab-pane fade table-responsive" id="t-act"><table class="table table-sm"><tbody>
        <?php foreach ($tabs['act'][1] as $a): ?><tr><td class="ps-3 small"><span class="badge text-bg-secondary"><?= h($a['action']) ?></span> <?= h($a['description']) ?></td><td class="small mut mono"><?= h($a['ip_address']) ?></td><td class="small mut text-nowrap pe-3"><?= a_dt($a['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <?php if (!$self): ?>
    <div class="card border-danger-subtle"><div class="card-header text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Delete account</div><div class="card-body">
      <p class="small mb-2">Deletes <b><?= h($u['username']) ?></b> together with their access points, packages, vouchers and Omada controllers. Payments, transactions and withdrawals stay in the records. This cannot be undone — download a backup first (System &amp; backup).</p>
      <?= a_form('user_delete', ['id' => $id], 'Delete ' . $u['username'] . ' permanently?', 'd-flex flex-wrap gap-2') ?><input name="confirm_name" class="form-control form-control-sm" style="max-width:240px" placeholder="Type <?= h($u['username']) ?> to confirm" required><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash me-1"></i>Delete permanently</button></form>
    </div></div>
    <?php endif; ?>
    <?php break;

// ------------------------------------------------------------ SELLERS
case 'sellers':
    $q = a_str('q'); $sort = a_str('sort', 10) ?: 'total';
    $order = ['total' => 'total_sales DESC', 'month' => 'month_sales DESC', 'balance' => 'u.balance DESC', 'new' => 'u.id DESC', 'routers' => 'routers DESC', 'live' => 'live DESC'][$sort] ?? 'total_sales DESC';
    $w = "u.user_type='seller'"; $tp = ''; $pa = [];
    if ($q !== '') { $w .= ' AND (u.username LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ?)'; $tp = 'sss'; $pa = [a_like($q), a_like($q), a_like($q)]; }
    $total = (int)a_val("SELECT COUNT(*) FROM users u WHERE $w", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 30);
    $list = a_rows("SELECT u.*,
        (SELECT COUNT(*) FROM hs_devices d WHERE d.user_id=u.id AND (d.router_model_id IS NULL OR d.router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%'))) routers,
        (SELECT COUNT(*) FROM hs_devices d WHERE d.user_id=u.id AND (d.router_model_id IS NULL OR d.router_model_id NOT IN (SELECT id FROM hs_router_models WHERE code LIKE 'mikrotik%')) AND (d.last_seen > DATE_SUB(NOW(), INTERVAL 10 MINUTE) OR (d.omada_status='connected' AND d.omada_status_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)))) online,
        (SELECT COUNT(*) FROM hs_packages p WHERE p.seller_id=u.id AND p.is_active=1) pkgs,
        (SELECT COUNT(*) FROM hs_vouchers v WHERE v.seller_id=u.id AND v.status IN ('available','sold')) vav,
        (SELECT COUNT(*) FROM hs_sessions s WHERE s.seller_id=u.id AND s.status='active') live,
        (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.seller_id=u.id AND t.type='purchase' AND t.status='completed' AND t.completed_at >= DATE_FORMAT(NOW(),'%Y-%m-01')) month_sales,
        (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.seller_id=u.id AND t.type='purchase' AND t.status='completed') total_sales,
        (SELECT COUNT(*) FROM hs_orders o WHERE o.seller_id=u.id AND o.status='pending' AND o.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)) pend,
        " . (a_vc() ? "(SELECT COALESCE(SUM(c.amount),0) FROM hs_voucher_commissions c WHERE c.seller_id=u.id AND c.status='open') + (SELECT COALESCE(SUM(i.amount),0) FROM hs_commission_invoices i WHERE i.seller_id=u.id AND i.status IN ('unpaid','overdue'))" : '0') . " cm_due
        FROM users u WHERE $w ORDER BY $order LIMIT $off, 30", $tp, ...$pa);   // v1.5: cm_due = voucher commission to pay
    ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
      <form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="sellers">
        <input name="q" class="form-control form-control-sm" placeholder="Seller name / phone" value="<?= h($q) ?>">
        <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()"><?= a_opts(['total' => 'Sort: all-time sales', 'month' => 'Sort: sales this month', 'balance' => 'Sort: withdrawable balance', 'routers' => 'Sort: access points', 'live' => 'Sort: live users', 'new' => 'Sort: newest'], $sort) ?></select>
        <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
      <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#userModal" data-title="Add seller" data-fill='{"id":0,"user_type":"seller","status":"active","sms_enabled":1,"email_enabled":1}'><i class="fa-solid fa-user-plus me-1"></i>Add seller</button>
    </div>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Seller</th><th>Status</th><th>Access points</th><th>Packages</th><th>Unused vouchers</th><th>Live</th><th>Sales (month)</th><th>Sales (all)</th><th title="Sonic Pesa earnings that can be withdrawn — voucher cash is kept in the shop">Withdrawable</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $u): ?><tr>
      <td class="ps-3"><?= a_userLink($u['id'], $u['username']) ?><div class="small mut"><?= h($u['full_name']) ?> • <span class="mono"><?= h($u['phone']) ?></span></div></td>
      <td><?= a_badge($u['status']) ?><?= (int)$u['pend'] ? ' <span class="badge text-bg-warning" title="Payments waiting">' . (int)$u['pend'] . ' waiting</span>' : '' ?><?= (int)($u['billing_locked'] ?? 0) ? ' <span class="badge text-bg-danger" title="Locked: unpaid voucher commission"><i class="fa-solid fa-lock"></i></span>' : '' ?></td>
      <td><a href="<?= h(a_url(['p' => 'routers', 'seller' => $u['id']])) ?>"><?= (int)$u['online'] ?>/<?= (int)$u['routers'] ?></a></td><td><?= (int)$u['pkgs'] ?></td><td><?= number_format((int)$u['vav']) ?></td><td><?= (int)$u['live'] ?></td>
      <td><?= money($u['month_sales']) ?></td><td><b><?= money($u['total_sales']) ?></b></td><td><?= money($u['balance']) ?><?= (float)($u['cm_due'] ?? 0) > 0 ? '<div class="small"><a href="' . h(a_url(['p' => 'commissions', 'view' => 'sellers', 'seller' => $u['id']])) . '" style="color:var(--vio)">commission ' . h(money($u['cm_due'])) . '</a></div>' : '' ?></td>
      <td class="pe-3 text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= h(a_url(['p' => 'user', 'id' => $u['id']])) ?>"><i class="fa-solid fa-eye"></i></a>
        <?php if ($u['status'] === 'active'): ?><?= a_btn('user_login_as', ['id' => $u['id']], '<i class="fa-solid fa-right-to-bracket"></i>', 'btn-outline-warning', 'Open the website as ' . $u['username'] . '?', 'Login as') ?><?php endif; ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="10" class="p-4 text-center mut">No sellers yet.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ CLIENTS (people who pay on the captive portal)
case 'clients':
    $q = a_str('q', 30); $sl = a_int('seller');
    $w = "o.phone IS NOT NULL AND o.phone<>''"; $tp = ''; $pa = [];
    if ($q !== '') { $w .= ' AND (o.phone LIKE ? OR o.client_mac LIKE ?)'; $tp .= 'ss'; $pa[] = a_like($q); $pa[] = normMac($q) !== '' ? normMac($q) : a_like($q); }
    if ($sl) { $w .= ' AND o.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    $total = (int)a_val("SELECT COUNT(DISTINCT o.phone) FROM hs_orders o WHERE $w", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 30);
    $list = a_rows("SELECT o.phone, COUNT(*) orders, SUM(o.status='paid') paid_n, COALESCE(SUM(IF(o.status='paid',o.amount,0)),0) spent, MIN(o.created_at) first_at, MAX(o.created_at) last_at,
                    COUNT(DISTINCT o.seller_id) sellers_n, SUBSTRING_INDEX(GROUP_CONCAT(o.client_mac ORDER BY o.id DESC SEPARATOR ','),',',1) last_mac
                    FROM hs_orders o WHERE $w GROUP BY o.phone ORDER BY last_at DESC LIMIT $off, 30", $tp, ...$pa);
    $tot = a_row("SELECT COUNT(DISTINCT phone) n, COALESCE(SUM(IF(status='paid',amount,0)),0) s FROM hs_orders WHERE phone IS NOT NULL AND phone<>''") ?: ['n' => 0, 's' => 0];
    ?>
    <div class="row g-3 mb-3">
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-mobile-screen"></i><div class="k">Clients</div><div class="v"><?= number_format((int)$tot['n']) ?></div><div class="s">phones that used the portal</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-coins"></i><div class="k">Paid by clients</div><div class="v"><?= money($tot['s']) ?></div><div class="s">mobile money, all time</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-user"></i><div class="k">Customer accounts</div><div class="v"><a class="text-reset" href="<?= h(a_url(['p' => 'users', 'type' => 'customer'])) ?>"><?= number_format((int)a_val("SELECT COUNT(*) FROM users WHERE user_type='customer'")) ?></a></div><div class="s">registered with a login</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-ban"></i><div class="k">Blocked devices</div><div class="v"><a class="text-reset" href="<?= h(a_url(['p' => 'blocked'])) ?>"><?= number_format((int)a_val("SELECT COUNT(*) FROM hs_blocked_macs")) ?></a></div><div class="s">across all sellers</div></div></div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
      <form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="clients">
        <input name="q" class="form-control form-control-sm" placeholder="Phone or MAC" value="<?= h($q) ?>">
        <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select><button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
      <a class="btn btn-sm btn-outline-secondary ms-auto" href="<?= h(a_url(['export' => 'clients'])) ?>"><i class="fa-solid fa-file-csv me-1"></i>CSV</a>
    </div>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Phone</th><th>Payments</th><th>Paid</th><th>Total paid</th><th>Sellers</th><th>Last device</th><th>Last WiFi</th><th>First seen</th><th>Last payment</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $c):
        $blk = $c['last_mac'] ? (int)a_val("SELECT COUNT(*) FROM hs_blocked_macs WHERE mac=?", 's', normMac((string)$c['last_mac'])) : 0;
        $lwifi = $c['last_mac'] ? (string)a_val("SELECT ssid FROM hs_portal_ssid WHERE client_mac=?", 's', normMac((string)$c['last_mac'])) : '';
        if ($lwifi === '') $lwifi = (string)a_val("SELECT ssid FROM hs_orders WHERE phone=? AND ssid IS NOT NULL AND ssid<>'' ORDER BY id DESC LIMIT 1", 's', $c['phone']); ?>
      <tr><td class="ps-3 mono"><a href="<?= h(a_url(['p' => 'client', 'phone' => $c['phone']])) ?>"><?= h($c['phone']) ?></a></td><td><?= (int)$c['orders'] ?></td><td><?= (int)$c['paid_n'] ?></td><td><b><?= money($c['spent']) ?></b></td><td><?= (int)$c['sellers_n'] ?></td>
        <td class="mono small"><?= h($c['last_mac'] ?: '—') ?><?= $blk ? ' ' . a_badge('blocked') : '' ?></td><td class="small"><?= $lwifi !== '' ? '📶 ' . h($lwifi) : '—' ?></td><td class="small mut"><?= a_dt($c['first_at'], 'd M Y') ?></td><td class="small mut"><?= a_ago($c['last_at']) ?></td>
        <td class="pe-3"><a class="btn btn-sm btn-outline-primary" href="<?= h(a_url(['p' => 'client', 'phone' => $c['phone']])) ?>"><i class="fa-solid fa-eye"></i></a></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="10" class="p-4 text-center mut">No clients yet — they appear here after paying on the captive portal.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

case 'client':
    $ph = a_str('phone', 20);
    $orders = a_rows("SELECT o.*, u.username, v.code FROM hs_orders o LEFT JOIN users u ON u.id=o.seller_id LEFT JOIN hs_vouchers v ON v.id=o.voucher_id WHERE o.phone=? ORDER BY o.id DESC LIMIT 200", 's', $ph);
    $vouchers = a_rows("SELECT v.*, u.username, p.name pname FROM hs_vouchers v LEFT JOIN users u ON u.id=v.seller_id LEFT JOIN hs_packages p ON p.id=v.package_id WHERE v.sold_to_phone=? ORDER BY v.id DESC LIMIT 100", 's', $ph);
    $macs = [];
    foreach ($orders as $o) if (($m = normMac((string)$o['client_mac'])) !== '') $macs[$m] = true;
    foreach ($vouchers as $v) if (($m = normMac((string)$v['last_mac'])) !== '') $macs[$m] = true;
    $macs = array_keys($macs);
    $sessions = $macs ? a_rows("SELECT s.*, u.username seller, d.device_name FROM hs_sessions s LEFT JOIN users u ON u.id=s.seller_id LEFT JOIN hs_devices d ON d.id=s.device_id WHERE s.mac IN (" . implode(',', array_fill(0, count($macs), '?')) . ") ORDER BY s.id DESC LIMIT 50", str_repeat('s', count($macs)), ...$macs) : [];
    $blocked = $macs ? a_rows("SELECT b.*, u.username FROM hs_blocked_macs b LEFT JOIN users u ON u.id=b.seller_id WHERE b.mac IN (" . implode(',', array_fill(0, count($macs), '?')) . ")", str_repeat('s', count($macs)), ...$macs) : [];
    if (!$orders && !$vouchers) { echo '<div class="alert alert-warning">No payments or vouchers for ' . h($ph) . '.</div>'; break; }
    $spent = array_sum(array_map(fn($o) => $o['status'] === 'paid' ? (float)$o['amount'] : 0, $orders));
    ?>
    <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
      <span class="logo" style="width:54px;height:54px"><i class="fa-solid fa-mobile-screen text-white fs-4"></i></span>
      <div><div class="h5 mb-0 mono text-body-emphasis"><?= h($ph) ?></div><div class="small mut"><?= count($orders) ?> payment(s) • <?= money($spent) ?> paid • devices: <span class="mono"><?= h(implode(', ', $macs) ?: '—') ?></span></div></div>
      <div class="ms-auto d-flex gap-2"><?php if ($macs): ?>
        <?= a_btn('client_block', ['phone' => $ph], '<i class="fa-solid fa-ban me-1"></i>Block all devices', 'btn-outline-danger', 'Block every device of ' . $ph . ' at the sellers they used?') ?>
        <?php if ($blocked): ?><?= a_btn('client_unblock', ['phone' => $ph], '<i class="fa-solid fa-unlock me-1"></i>Unblock', 'btn-outline-success') ?><?php endif; ?>
      <?php endif; ?></div></div></div>
    <?php if ($blocked): ?><div class="alert alert-danger small">Blocked: <?php foreach ($blocked as $b) echo '<span class="mono">' . h($b['mac']) . '</span> at ' . h($b['username']) . ' (' . h($b['reason']) . ') '; ?></div><?php endif; ?>
    <div class="card mb-3"><div class="card-header">Payments</div><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Payment</th><th>Seller</th><th>Package</th><th>Amount</th><th>Status</th><th>Voucher</th><th>Device</th><th>WiFi</th><th>Date</th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?><tr><td class="ps-3"><a class="mono" href="<?= h(a_url(['p' => 'order', 'id' => $o['id']])) ?>"><?= h($o['order_ref']) ?></a></td><td><?= a_userLink($o['seller_id'], $o['username']) ?></td><td><?= h($o['pkg_name']) ?></td><td><?= money($o['amount']) ?></td><td><?= a_badge($o['status']) ?></td><td class="mono"><?= h($o['code'] ?: '—') ?></td><td class="mono small"><?= h($o['client_mac']) ?></td><td class="small"><?= h(($o['ssid'] ?? '') ?: '—') ?></td><td class="small mut"><?= a_dt($o['created_at']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <div class="card mb-3"><div class="card-header">Vouchers</div><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Code</th><th>Seller</th><th>Package</th><th>Status</th><th>Time left</th><th>WiFi name</th><th>First used</th></tr></thead><tbody>
      <?php foreach ($vouchers as $v): ?><tr><td class="ps-3 mono"><a href="<?= h(a_url(['p' => 'vouchers', 'q' => $v['code']])) ?>"><?= h($v['code']) ?></a></td><td><?= h($v['username']) ?></td><td><?= h($v['pname']) ?></td><td><?= a_badge($v['status']) ?></td><td><?= in_array($v['status'], ['active', 'available', 'sold'], true) ? h(fmtSecs(Vouchers::remainingSeconds($v))) : '—' ?></td><td class="small"><?= h(($v['ssid_lock'] ?? '') ?: '—') ?></td><td class="small mut"><?= a_dt($v['first_used_at']) ?></td></tr><?php endforeach; if (!$vouchers): ?><tr><td colspan="7" class="ps-3 mut">—</td></tr><?php endif; ?>
    </tbody></table></div></div>
    <div class="card"><div class="card-header">WiFi sessions</div><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Device</th><th>Access point</th><th>Seller</th><th>Status</th><th>Started</th><th>Time</th><th>Data</th></tr></thead><tbody>
      <?php foreach ($sessions as $s): ?><tr><td class="ps-3 mono small"><?= h($s['mac']) ?><div class="mut"><?= h($s['ip']) ?></div></td><td><?= h($s['device_name']) ?></td><td><?= h($s['seller']) ?></td><td><?= a_badge($s['status']) ?></td><td class="small mut"><?= a_dt($s['started_at']) ?></td><td><?= h(fmtSecs((int)$s['session_time'])) ?></td><td><?= h(fmtBytes((int)$s['bytes_in'] + (int)$s['bytes_out'])) ?></td></tr><?php endforeach; if (!$sessions): ?><tr><td colspan="7" class="ps-3 mut">—</td></tr><?php endif; ?>
    </tbody></table></div></div>
    <?php break;

// ------------------------------------------------------------ ROUTERS
case 'routers':
    $q = a_str('q'); $sl = a_int('seller'); $state = a_str('state', 10);
    $rt = a_str('type', 10); if (!isset(RouterModels::BRANDS[$rt])) $rt = '';   // v1.4: router type filter
    $onl = "(d.last_seen > DATE_SUB(NOW(), INTERVAL 10 MINUTE) OR (d.omada_status='connected' AND d.omada_status_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)))";
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = '(d.device_name LIKE ? OR d.ap_mac LIKE ? OR d.ssid LIKE ? OR d.location LIKE ? OR d.nas_id LIKE ? OR d.omada_nas_id LIKE ?)'; $tp .= 'ssssss'; $m = normMac($q); array_push($pa, a_like($q), $m !== '' ? $m : a_like($q), a_like($q), a_like($q), a_like($q), a_like($q)); }
    if ($sl) { $w[] = 'd.user_id=?'; $tp .= 'i'; $pa[] = $sl; }
    if ($state === 'online') $w[] = $onl; elseif ($state === 'offline') $w[] = "NOT $onl"; elseif ($state === 'stopped') $w[] = 'd.is_active=0';
    if ($rt !== '') $w[] = a_rtypeSql($rt);
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM hs_devices d WHERE $wh", $tp, ...$pa);
    $rtCnt = []; foreach (array_keys(RouterModels::BRANDS) as $t) $rtCnt[$t] = (int)a_val("SELECT COUNT(*) FROM hs_devices d WHERE " . a_rtypeSql($t));
    [$off, $pager] = a_pager($total, 30);
    $list = a_rows("SELECT d.*, u.username, m.brand mbrand, m.model mmodel, m.code mcode, c.name ctrl_name, (SELECT COUNT(*) FROM hs_sessions s WHERE s.device_id=d.id AND s.status='active') live
                    FROM hs_devices d LEFT JOIN users u ON u.id=d.user_id LEFT JOIN hs_router_models m ON m.id=d.router_model_id LEFT JOIN hs_controllers c ON c.id=d.controller_id
                    WHERE $wh ORDER BY d.id DESC LIMIT $off, 30", $tp, ...$pa);
    ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
      <form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="routers">
        <input name="q" class="form-control form-control-sm" placeholder="Name, MAC, SSID, NAS ID" value="<?= h($q) ?>">
        <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select>
        <select name="state" class="form-select form-select-sm"><?= a_opts(['online' => 'Online', 'offline' => 'Offline', 'stopped' => 'Hotspot stopped'], $state, 'Any state') ?></select>
        <select name="type" class="form-select form-select-sm"><?= a_opts(array_map(fn($b) => $b['name'], RouterModels::BRANDS), $rt, 'Any type') ?></select>
        <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
      <div class="ms-auto d-flex flex-wrap gap-2"><a class="btn btn-sm btn-primary" href="index.php?page=routers&amp;add=1"><i class="fa-solid fa-plus me-1"></i>Add access point</a>
        <?= a_btn('routers_sync', [], '<i class="fa-solid fa-rotate me-1"></i>Sync status (Omada + Ruijie)', 'btn-outline-primary') ?>
        <a class="btn btn-sm btn-outline-secondary" href="index.php?page=all_routers"><i class="fa-solid fa-up-right-from-square me-1"></i>Setup on website</a></div>
    </div>
    <ul class="nav nav-pills mb-3 flex-wrap"><li class="nav-item"><a class="nav-link<?= $rt === '' ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'routers', 'q' => $q, 'seller' => $sl ?: null, 'state' => $state])) ?>">All types <span class="badge text-bg-secondary"><?= array_sum($rtCnt) ?></span></a></li>
      <?php foreach (RouterModels::BRANDS as $tk => $tb): ?><li class="nav-item"><a class="nav-link<?= $rt === $tk ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'routers', 'type' => $tk, 'q' => $q, 'seller' => $sl ?: null, 'state' => $state])) ?>"><i class="fa-solid fa-<?= h($tb['icon']) ?> me-1"></i><?= h($tb['name']) ?> <span class="badge text-bg-secondary"><?= $rtCnt[$tk] ?></span><?= $tk === 'mikrotik' ? ' <span class="badge text-bg-warning">soon</span>' : '' ?></a></li><?php endforeach; ?></ul>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Access point</th><th>Owner</th><th>SSID / place</th><th>Status</th><th>Users</th><th>Last seen</th><th>RADIUS NAS</th><th class="text-end pe-3">Actions</th></tr></thead><tbody>
    <?php foreach ($list as $d): $on = a_isOnline($d); $dt = a_rtype($d); $isRj = $dt === 'ruijie'; $isCd = $dt === 'cudy'; ?>
      <tr><td class="ps-3"><b><?= h($d['device_name']) ?></b> <?= a_rtypeBadge($dt) ?><div class="small mut"><span class="mono"><?= h($d['ap_mac']) ?></span> • <?= h(trim(($d['mbrand'] ?? '') . ' ' . ($d['mmodel'] ?? $d['model']))) ?><?= $isRj && (string)$d['model'] !== '' && $d['model'] !== ($d['mmodel'] ?? '') ? ' (' . h($d['model']) . ')' : '' ?><?= $d['omada_sn'] ? ' • S/N <span class="mono">' . h($d['omada_sn']) . '</span>' : '' ?></div></td>
        <td><?= a_userLink($d['user_id'], $d['username']) ?></td><td class="small"><?= h($d['ssid'] ?: '—') ?><?php $xs = array_values(array_filter(json_decode((string)($d['extra_ssids'] ?? ''), true) ?: [], fn($x) => is_array($x) && trim((string)($x['name'] ?? '')) !== '')); if ($xs): ?><div class="text-info" title="Extra WiFi names (each one is paid separately when Pay per WiFi name is on)">+ <?= h(implode(', ', array_map(fn($x) => (string)$x['name'], $xs))) ?></div><?php endif; ?><div class="mut"><?= h($d['location']) ?></div></td>
        <td><?= a_badge($on ? 'online' : 'offline') ?> <?= (int)$d['is_active'] ? '' : a_badge('stopped') ?><div class="small mut"><?= $isCd ? 'Cudy • RADIUS: ' . h($d['radius_last_auth'] ? 'last login ' . date('d M H:i', strtotime((string)$d['radius_last_auth'])) : 'no login yet') . ($d['omada_sn'] ? ' • S/N ' . h($d['omada_sn']) : '') : ($isRj ? 'Ruijie Cloud: ' . h($d['omada_status'] ? Device::omadaBadge($d['omada_status'])[0] : (RuijieCloud::configured() ? 'waiting for sync' : 'not connected')) . ($d['omada_ip'] ? ' • ' . h($d['omada_ip']) : '') : h($d['omada_status'] ?: '') . ($d['ctrl_name'] ? ' • ' . h($d['ctrl_name']) : '')) ?></div></td>
        <td><?= (int)$d['live'] ?><?= (int)($d['omada_clients'] ?? 0) ? '<span class="small mut"> / ' . (int)$d['omada_clients'] . ' on AP</span>' : '' ?></td>
        <td class="small mut"><?= a_ago($d['last_seen'] ?: $d['omada_online_at']) ?></td><td class="small mono"><?= h($d['omada_nas_id'] ?: $d['nas_id']) ?><div class="mut"><?= h($d['radius_src_ip']) ?></div></td>
        <td class="text-end pe-3 text-nowrap">
          <button class="btn btn-sm btn-outline-secondary" title="Edit" data-bs-toggle="modal" data-bs-target="#routerModal" data-fill="<?= a_json(['id' => (int)$d['id'], 'device_name' => $d['device_name'], 'location' => $d['location'], 'ssid' => $d['ssid'], 'lipa_info' => $d['lipa_info'], 'user_id' => (int)$d['user_id'], 'omada_sn' => (string)$d['omada_sn']]) ?>"><i class="fa-solid fa-pen"></i></button>
          <?= a_btn('router_toggle', ['id' => $d['id']], (int)$d['is_active'] ? '<i class="fa-solid fa-stop"></i>' : '<i class="fa-solid fa-play"></i>', (int)$d['is_active'] ? 'btn-outline-warning' : 'btn-outline-success', (int)$d['is_active'] ? 'Stop this hotspot? Live users are disconnected.' : '', (int)$d['is_active'] ? 'Stop hotspot' : 'Start hotspot') ?>
          <div class="dropdown d-inline"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis"></i></button><ul class="dropdown-menu dropdown-menu-end">
            <li><?= a_form('router_check', ['id' => $d['id']], '', '') ?><button class="dropdown-item"><i class="fa-solid fa-stethoscope me-2"></i>Health check</button></form></li>
            <?php if ($isCd): ?><li><a class="dropdown-item" href="<?= h(class_exists('CudyRouter') ? CudyRouter::cloudUrl() : 'https://cloud.cudy.com') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-cloud me-2"></i>Open Cudy Cloud</a></li>
            <?php elseif ($isRj): ?><li><?= a_form('router_setup', ['id' => $d['id']], '', '') ?><button class="dropdown-item"><i class="fa-solid fa-satellite-dish me-2"></i>Ruijie Cloud sync</button></form></li>
            <?php else: ?><li><?= a_form('router_setup', ['id' => $d['id']], 'Run Omada setup (RADIUS profile, portal, SSID) for this access point now?', '') ?><button class="dropdown-item"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Omada setup / repair</button></form></li><?php endif; ?>
            <li><a class="dropdown-item" href="index.php?page=hotspot&amp;id=<?= (int)$d['id'] ?>"><i class="fa-solid fa-<?= $isRj || $isCd ? 'sliders' : 'plug' ?> me-2"></i><?= $isCd ? 'Cudy settings sheet' : ($isRj ? 'Ruijie settings sheet' : 'Hotspot page') ?></a></li>
            <?php if (class_exists('Report')): /* v1.12 */ ?><li><a class="dropdown-item" href="index.php?page=reports&amp;type=router&amp;id=<?= (int)$d['id'] ?>&amp;period=30d"><i class="fa-solid fa-chart-column me-2"></i>Access point report</a></li>
              <?php if (class_exists('ReportPdf')): /* v1.15 */ ?><li><a class="dropdown-item" href="index.php?export=report_pdf&amp;type=router&amp;id=<?= (int)$d['id'] ?>&amp;period=30d"><i class="fa-solid fa-file-pdf me-2"></i>Access point report (PDF)</a></li><?php endif; ?>
            <li><a class="dropdown-item" href="index.php?page=map&amp;pick=<?= (int)$d['id'] ?>"><i class="fa-solid fa-map-location-dot me-2"></i><?= isset($d['latitude']) && $d['latitude'] !== null ? 'Show on map' : 'Place on map' ?></a></li><?php endif; ?>
            <li><a class="dropdown-item" href="<?= h(a_url(['p' => 'sessions', 'device' => $d['id']])) ?>"><i class="fa-solid fa-signal me-2"></i>Live sessions</a></li>
            <li><a class="dropdown-item" href="<?= h(a_url(['p' => 'logs', 'tab' => 'radius', 'q' => $d['ap_mac']])) ?>"><i class="fa-solid fa-list me-2"></i>RADIUS log</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><?= a_form('router_delete', ['id' => $d['id']], 'Delete access point ' . $d['device_name'] . '? Its RADIUS passwords stop working.', '') ?><button class="dropdown-item text-danger"><i class="fa-solid fa-trash me-2"></i>Delete</button></form></li>
          </ul></div></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="8" class="p-4 text-center mut">No access points found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <div class="modal fade" id="routerModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><?= a_form('router_save', ['id' => 0], '', '') ?>
      <div class="modal-header"><h5 class="modal-title">Edit access point</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-2">
        <div class="col-12"><label class="form-label small">Name</label><input name="device_name" class="form-control" required maxlength="100"></div>
        <div class="col-6"><label class="form-label small">SSID</label><input name="ssid" class="form-control" maxlength="64"></div>
        <div class="col-6"><label class="form-label small">Location</label><input name="location" class="form-control" maxlength="255"></div>
        <div class="col-12"><label class="form-label small">Serial number (S/N — Omada S/N or Ruijie Cloud SN)</label><input name="omada_sn" class="form-control mono" maxlength="32"></div>
        <div class="col-12"><label class="form-label small">Lipa info (shown on the portal)</label><input name="lipa_info" class="form-control" maxlength="255"></div>
        <div class="col-12"><label class="form-label small">Owner (seller)</label><select name="user_id" class="form-select"><?= a_sellerOptions(0, false) ?></select><div class="form-text">Moving an access point to another seller unlinks it from the old seller's packages.</div></div>
      </div><div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div></div>
    <?php break;

// ------------------------------------------------------------ CONTROLLERS
case 'controllers':
    $list = a_rows("SELECT c.*, u.username, (SELECT COUNT(*) FROM hs_devices d WHERE d.controller_id=c.id) devs FROM hs_controllers c LEFT JOIN users u ON u.id=c.user_id ORDER BY c.id DESC LIMIT 300");
    ?>
    <div class="d-flex mb-3"><div class="small mut">Controllers the sellers connected (Omada Open API). Keys and adoption are managed on the website.</div><a class="btn btn-sm btn-outline-secondary ms-auto" href="index.php?page=controller"><i class="fa-solid fa-up-right-from-square me-1"></i>Controller page</a></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Controller</th><th>Owner</th><th>Address</th><th>API keys</th><th>Access points</th><th>Last OK</th><th>Last error</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $c): ?><tr><td class="ps-3"><b><?= h($c['name']) ?></b><div class="small mut"><?= h($c['ctype']) ?> <?= h($c['controller_ver']) ?> <?= isset($c['conn_mode']) ? '• ' . h($c['conn_mode']) . ($c['last_via'] ? '/' . h($c['last_via']) : '') : '' ?></div></td>
      <td><?= a_userLink($c['user_id'], $c['username']) ?></td><td class="small mono"><?= h($c['base_url']) ?><div class="mut"><?= h($c['inform_url']) ?></div></td>
      <td><?= ($c['client_id'] ?? '') !== '' ? a_badge('active') : '<span class="badge text-bg-secondary">none</span>' ?></td><td><?= (int)$c['devs'] ?></td>
      <td class="small mut"><?= a_ago($c['last_ok']) ?></td><td class="small text-danger" style="max-width:260px"><?= h($c['last_error']) ?></td>
      <td class="pe-3"><?= a_btn('ctrl_delete', ['id' => $c['id']], '<i class="fa-solid fa-trash"></i>', 'btn-outline-danger', 'Remove controller ' . $c['name'] . '? Access points stay but are unlinked.') ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="8" class="p-4 text-center mut">No controllers.</td></tr><?php endif; ?></tbody></table></div></div>
    <?php break;

// ------------------------------------------------------------ ROUTER MODELS
case 'models':
    $list = a_rows("SELECT m.*, (SELECT COUNT(*) FROM hs_devices d WHERE d.router_model_id=m.id) devs FROM hs_router_models m ORDER BY m.sort_order, m.id");
    $mt = a_str('type', 10); if (!isset(RouterModels::BRANDS[$mt])) $mt = '';   // v1.4: models grouped by router type
    $mtCnt = []; foreach ($list as $m) { $k = RouterModels::brandOf($m); $mtCnt[$k] = ($mtCnt[$k] ?? 0) + 1; }
    if ($mt !== '') $list = array_values(array_filter($list, fn($m) => RouterModels::brandOf($m) === $mt));
    ?>
    <ul class="nav nav-pills mb-3 flex-wrap"><li class="nav-item"><a class="nav-link<?= $mt === '' ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'models'])) ?>">All types</a></li>
      <?php foreach (RouterModels::BRANDS as $tk => $tb): ?><li class="nav-item"><a class="nav-link<?= $mt === $tk ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'models', 'type' => $tk])) ?>"><i class="fa-solid fa-<?= h($tb['icon']) ?> me-1"></i><?= h($tb['name']) ?> <span class="badge text-bg-secondary"><?= (int)($mtCnt[$tk] ?? 0) ?></span></a></li><?php endforeach; ?></ul>
    <div class="d-flex mb-3"><div class="small mut">Sellers choose the access point TYPE first, then one of its active models (Access Points → Add access point). The type comes from the code: <span class="mono">omada-…</span>, <span class="mono">ruijie-…</span>, <span class="mono">mikrotik-…</span> (MikroTik is coming soon — keep its models inactive).</div>
      <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#modelModal" data-fill='{"id":0,"is_active":1,"kind":"access_point","icon":"wifi"}'><i class="fa-solid fa-plus me-1"></i>Add model</button></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Model</th><th>Type</th><th>Code</th><th>Kind</th><th>Access points</th><th>Active</th><th>Order</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $m): ?><tr><td class="ps-3"><i class="fa-solid fa-<?= h($m['icon']) ?> me-2 text-primary"></i><b><?= h($m['brand'] . ' ' . $m['model']) ?></b><div class="small mut"><?= h($m['description']) ?></div></td><td><?= a_rtypeBadge(RouterModels::brandOf($m)) ?></td><td class="mono small"><?= h($m['code']) ?></td><td><?= h($m['kind']) ?></td><td><?= (int)$m['devs'] ?></td><td><?= (int)$m['is_active'] ? a_badge('active') : a_badge('inactive') ?></td><td><?= (int)$m['sort_order'] ?></td>
      <td class="pe-3 text-nowrap"><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modelModal" data-fill="<?= a_json(['id' => (int)$m['id'], 'code' => $m['code'], 'brand' => $m['brand'], 'model' => $m['model'], 'kind' => $m['kind'], 'description' => $m['description'], 'icon' => $m['icon'], 'is_active' => (int)$m['is_active'], 'sort_order' => (int)$m['sort_order']]) ?>"><i class="fa-solid fa-pen"></i></button>
        <?= a_btn('model_delete', ['id' => $m['id']], '<i class="fa-solid fa-trash"></i>', 'btn-outline-danger', 'Delete this model?') ?></td></tr><?php endforeach; ?></tbody></table></div></div>
    <div class="modal fade" id="modelModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><?= a_form('model_save', ['id' => 0], '', '') ?>
      <div class="modal-header"><h5 class="modal-title">Access point model</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-2">
        <div class="col-6"><label class="form-label small">Brand</label><input name="brand" class="form-control" required></div><div class="col-6"><label class="form-label small">Model</label><input name="model" class="form-control" required></div>
        <div class="col-6"><label class="form-label small">Code (unique)</label><input name="code" class="form-control mono" required placeholder="omada-eap225 / ruijie-eg105g"></div><div class="col-6"><label class="form-label small">Kind</label><input name="kind" class="form-control"></div>
        <div class="col-12"><label class="form-label small">Description</label><input name="description" class="form-control"></div>
        <div class="col-6"><label class="form-label small">Icon (Font Awesome)</label><input name="icon" class="form-control"></div><div class="col-3"><label class="form-label small">Order</label><input name="sort_order" type="number" class="form-control"></div>
        <div class="col-3 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="mact"><label class="form-check-label small" for="mact">Active</label></div></div>
      </div><div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div></div>
    <?php break;

// ------------------------------------------------------------ v1.4 RUIJIE CLOUD
case 'ruijie':
    $rc = RuijieCloud::cfg(); $rcOk = RuijieCloud::configured();
    $rjCloud = a_rows("SELECT * FROM hs_ruijie_devices ORDER BY online DESC, group_name, name LIMIT 3000");
    $rjRouters = a_rows("SELECT d.*, u.username, m.model mmodel FROM hs_devices d LEFT JOIN users u ON u.id=d.user_id LEFT JOIN hs_router_models m ON m.id=d.router_model_id WHERE " . a_rtypeSql('ruijie') . " ORDER BY d.id DESC");
    $rjBySn = []; $rjByMac = [];
    foreach ($rjRouters as $rr) { $sn = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', (string)$rr['omada_sn'])); if ($sn !== '') $rjBySn[$sn] = $rr; $rjByMac[(string)$rr['ap_mac']] = $rr; }
    $q = a_str('q', 60);
    $rjList = $q !== '' ? array_values(array_filter($rjCloud, fn($x) => stripos(implode(' ', [$x['sn'], $x['mac'], $x['name'], $x['model'], $x['group_name'], $x['ip'], $x['wan_ip']]), $q) !== false)) : $rjCloud;
    $rjTotal = count($rjList); [$off, $pager] = a_pager($rjTotal, 30); $rjList = array_slice($rjList, $off, 30);
    $rjOn = count(array_filter($rjCloud, fn($x) => (int)$x['online'] === 1));
    $isCustom = !isset(RuijieCloud::REGIONS[$rc['base']]);
    $tokExp = (int)getSetting('ruijie_token_exp', '0');
    ?>
    <div class="row g-3 mb-3">
      <?= a_card('Ruijie Cloud', $rcOk ? 'Connected' : 'Not set', $rcOk ? h((string)parse_url($rc['base'], PHP_URL_HOST)) : 'add App ID + Secret below', 'satellite-dish') ?>
      <?= a_card('Cloud devices', number_format(count($rjCloud)), $rjOn . ' online', 'tower-cell') ?>
      <?= a_card('Ruijie access points', number_format(count($rjRouters)), count(array_filter($rjRouters, fn($d) => a_isOnline($d))) . ' online', 'wifi', a_url(['p' => 'routers', 'type' => 'ruijie'])) ?>
      <?= a_card('Last sync', getSetting('ruijie_synced_at') !== '' ? h(a_ago(getSetting('ruijie_synced_at'))) : '—', 'last OK ' . (getSetting('ruijie_last_ok') !== '' ? h(a_ago(getSetting('ruijie_last_ok'))) : '—'), 'clock-rotate-left') ?>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-xl-7"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-key me-2"></i>Ruijie Cloud Open API</div><div class="card-body">
        <p class="small mut">Ruijie Cloud → account → Open API / Developer → application (App ID + Secret). No Open API menu? Ask Ruijie for API access (service_rj@ruijienetworks.com). Sellers never enter Ruijie keys.</p>
        <?= a_form('rj_cloud_save', [], '', 'row g-2') ?>
          <div class="col-md-7"><label class="form-label small">Region</label><select name="base" class="form-select form-select-sm" onchange="document.getElementById('rjCustom').classList.toggle('d-none',this.value!=='custom')">
            <?php foreach (RuijieCloud::REGIONS as $ru => $rl): ?><option value="<?= h($ru) ?>" <?= $rc['base'] === $ru ? 'selected' : '' ?>><?= h($rl) ?></option><?php endforeach; ?>
            <option value="custom" <?= $isCustom ? 'selected' : '' ?>>Other address</option></select></div>
          <div class="col-md-5<?= $isCustom ? '' : ' d-none' ?>" id="rjCustom"><label class="form-label small">URL</label><input name="base_custom" class="form-control form-control-sm mono" value="<?= $isCustom ? h($rc['base']) : '' ?>" placeholder="https://cloud-xx.ruijienetworks.com"></div>
          <div class="col-md-6"><label class="form-label small">App ID</label><input name="appid" class="form-control form-control-sm mono" value="<?= h($rc['appid']) ?>" autocomplete="off"></div>
          <div class="col-md-6"><label class="form-label small">App Secret</label><input name="secret" type="password" class="form-control form-control-sm mono" autocomplete="new-password" placeholder="<?= $rc['secret'] !== '' ? 'saved — leave empty to keep' : '' ?>">
            <?php if ($rc['secret'] !== ''): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="secret_clear" value="1" id="rjClr"><label class="form-check-label small text-danger" for="rjClr">Remove the saved secret</label></div><?php endif; ?></div>
          <div class="col-md-6"><label class="form-label small">API token (fixed "token" of the access_token call)</label><input name="api_token" class="form-control form-control-sm mono" value="<?= h($rc['token']) ?>"></div>
          <div class="col-md-6"><label class="form-label small">Connection route</label><select name="conn" class="form-select form-select-sm"><?= a_opts(['auto' => 'Automatic (direct, RADIUS box relay if the hosting blocks it)', 'direct' => 'Direct from the website', 'relay' => 'Via the RADIUS server relay'], $rc['conn']) ?></select>
            <div class="form-text">RADIUS relay: <?= OmadaRelay::alive() ? '<span class="text-success">online</span>' : '<span class="mut">offline</span>' ?></div></div>
          <div class="col-12"><hr class="my-1"></div>
          <div class="col-md-9"><label class="form-label small">Default captive portal login URL for every Ruijie access point (empty = automatic)</label><input name="login_tpl" class="form-control form-control-sm mono" maxlength="500" value="<?= h(getSetting('ruijie_login_tpl')) ?>" placeholder="http://{gw_address}:{gw_port}/login"></div>
          <div class="col-md-3"><label class="form-label small">Method</label><select name="login_method" class="form-select form-select-sm"><?= a_opts(['POST' => 'POST', 'GET' => 'GET'], getSetting('ruijie_login_method', 'POST')) ?></select></div>
          <div class="col-12 form-text mt-0">Placeholders: {gw_address} {gw_port} {nasip} {ip} {mac} {ssid} {url} or any parameter the gateway sends. Each access point can override it on its Hotspot page.</div>
          <div class="col-12"><button class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk me-1"></i>Save (and test)</button></div>
        </form>
        <div class="d-flex flex-wrap gap-2 mt-3">
          <?= $rcOk ? a_btn('rj_cloud_test', [], '<i class="fa-solid fa-stethoscope me-1"></i>Test the connection', 'btn-outline-info') : '' ?>
          <?= $rcOk ? a_btn('rj_cloud_sync', [], '<i class="fa-solid fa-arrows-rotate me-1"></i>Sync now', 'btn-outline-primary') : '' ?>
        </div>
        <div class="small mt-3"><?php if ($tokExp > time()): ?><div class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Access token valid until <?= date('H:i', $tokExp) ?></div><?php endif; ?>
          <?php if (getSetting('ruijie_last_error') !== ''): ?><div class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>Last error: <?= h(getSetting('ruijie_last_error')) ?></div><?php endif; ?></div>
      </div></div></div>
      <div class="col-xl-5"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-route me-2"></i>How Ruijie works here</div><div class="card-body small">
        <ol class="ps-3 mb-3">
          <li class="mb-1">Seller: Access Points → Add access point → <b>Ruijie / Reyee</b> → model → MAC, S/N, WiFi name.</li>
          <li class="mb-1">Hotspot page: copy RADIUS server IP, ports 1812 / 1813, the <b>Shared Key</b> and the <b>Auth Server URL</b> (<span class="mono">index.php?rj=KEY</span>) into Ruijie Cloud → Captive Portal → External (WISPr, Auth Type RADIUS, PAP).</li>
          <li class="mb-1">Phone joins the WiFi → portal → pays (Sonic Pesa) or uses a voucher → gateway asks the RADIUS server → online.</li>
          <li>Accounting, kick and block work like Omada (Disconnect on port 3799).</li></ol>
        <div class="alert alert-secondary small mb-0">Reyee access points cannot run an external RADIUS portal alone — add the Reyee <b>EG gateway</b> (ReyeeOS 2.283+) with the APs behind it.</div>
        <div class="mt-3">RADIUS server IP: <span class="mono"><?= h(getSetting('radius_server_ip') ?: 'not set') ?></span> • RADIUS box: <?= (int)getSetting('radius_server_seen', '0') > time() - 180 ? a_badge('online') : a_badge('offline') ?></div>
      </div></div></div>
    </div>
    <div class="card mb-3"><div class="card-header"><i class="fa-solid fa-tower-cell me-2"></i>Ruijie access points on the platform (<?= count($rjRouters) ?>)</div><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Access point</th><th>Owner</th><th>Ruijie Cloud</th><th>Last RADIUS login</th><th>Portal reached</th><th class="pe-3 text-end"></th></tr></thead><tbody>
      <?php foreach ($rjRouters as $d): [$bl] = Device::omadaBadge($d['omada_status']); ?>
        <tr><td class="ps-3"><b><?= h($d['device_name']) ?></b> <?= a_badge(a_isOnline($d) ? 'online' : 'offline') ?><?= (int)$d['is_active'] ? '' : ' ' . a_badge('stopped') ?><div class="small mut"><?= h($d['model'] ?: $d['mmodel']) ?> • <span class="mono"><?= h($d['ap_mac']) ?></span><?= $d['omada_sn'] ? ' • S/N <span class="mono">' . h($d['omada_sn']) . '</span>' : '' ?> • <?= h($d['ssid'] ?: '—') ?></div></td>
          <td><?= a_userLink($d['user_id'], $d['username']) ?></td>
          <td class="small"><?= $d['omada_status'] ? h($bl) : '<span class="mut">' . ($rcOk ? 'waiting for sync' : 'not connected') . '</span>' ?><?= $d['omada_ip'] ? '<div class="mut mono">' . h($d['omada_ip']) . ' • FW ' . h($d['omada_fw']) . '</div>' : '' ?></td>
          <td class="small mut"><?= a_ago($d['radius_last_auth']) ?></td><td class="small mut"><?= a_ago($d['portal_seen_at']) ?></td>
          <td class="pe-3 text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="index.php?page=hotspot&amp;id=<?= (int)$d['id'] ?>" title="Settings sheet"><i class="fa-solid fa-sliders"></i></a> <?= a_btn('router_check', ['id' => $d['id']], '<i class="fa-solid fa-stethoscope"></i>', 'btn-outline-info', '', 'Health check') ?></td></tr>
      <?php endforeach; if (!$rjRouters): ?><tr><td colspan="6" class="p-4 text-center mut">No Ruijie access points yet — <a href="index.php?page=routers&amp;add=1&amp;brand=ruijie">add one</a>.</td></tr><?php endif; ?>
    </tbody></table></div></div>
    <div class="card"><div class="card-header d-flex flex-wrap gap-2 align-items-center"><span><i class="fa-solid fa-satellite-dish me-2"></i>Devices in Ruijie Cloud (<?= number_format(count($rjCloud)) ?>)</span>
      <form class="ms-auto" method="GET"><input type="hidden" name="p" value="ruijie"><input name="q" class="form-control form-control-sm" placeholder="SN, MAC, name, project, IP" value="<?= h($q) ?>"></form></div>
      <div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Device</th><th>Status</th><th>IP / firmware</th><th>Project</th><th class="pe-3">Access point on this system</th></tr></thead><tbody>
      <?php foreach ($rjList as $x): $lk = $rjBySn[(string)$x['sn']] ?? ($x['mac'] ? ($rjByMac[(string)$x['mac']] ?? null) : null); ?>
        <tr><td class="ps-3"><b><?= h($x['name'] ?: $x['sn']) ?></b><div class="small mut"><?= h($x['model']) ?><?= $x['dclass'] ? ' • ' . h($x['dclass']) : '' ?> • S/N <span class="mono"><?= h($x['sn']) ?></span><?= $x['mac'] ? ' • <span class="mono">' . h($x['mac']) . '</span>' : '' ?></div></td>
          <td><?= a_badge((int)$x['online'] ? 'online' : 'offline') ?><?= !(int)$x['online'] && $x['offline_at'] ? '<div class="small mut">since ' . h(a_dt($x['offline_at'], 'd M H:i')) . '</div>' : '' ?></td>
          <td class="small mono"><?= h($x['ip'] ?: '—') ?><?= $x['wan_ip'] ? ' / ' . h($x['wan_ip']) : '' ?><div class="mut">FW <?= h($x['fw'] ?: '—') ?></div></td>
          <td class="small"><?= h($x['group_name'] ?: $x['group_id']) ?> • <?= (int)$x['clients'] ?> <i class="fa-solid fa-users"></i></td>
          <td class="pe-3 small"><?php if ($lk): ?><a href="index.php?page=hotspot&amp;id=<?= (int)$lk['id'] ?>"><?= h($lk['device_name']) ?></a> • <?= h($lk['username']) ?>
            <?php else: ?><a class="btn btn-sm btn-outline-success" href="index.php?<?= h(http_build_query(['page' => 'routers', 'add' => 1, 'model' => RouterModels::RUIJIE_ANY, 'prefill_name' => $x['name'] ?: $x['model'], 'prefill_mac' => $x['mac'] ? dashMac((string)$x['mac']) : '', 'prefill_sn' => $x['sn'], 'prefill_model' => $x['model']])) ?>"><i class="fa-solid fa-plus me-1"></i>Add as access point</a><?php endif; ?></td></tr>
      <?php endforeach; if (!$rjList): ?><tr><td colspan="5" class="p-4 text-center mut"><?= $rcOk ? 'No devices (press Sync now).' : 'Connect Ruijie Cloud above to see its devices.' ?></td></tr><?php endif; ?>
      </tbody></table></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ v1.4 PORTAL VISITORS
case 'visitors':
    $per = in_array(a_str('period', 6), ['today', '7d', '30d', 'all'], true) ? a_str('period', 6) : '30d';
    $perL = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'all' => 'All time'];
    $pv = PortalVisitors::stats(); $chart = PortalVisitors::chart(14); $since = PortalVisitors::since($per);
    $byDev = PortalVisitors::grouped('device', $per); $bySel = PortalVisitors::grouped('seller', $per);
    $devRows = []; if ($byDev) foreach (a_rows("SELECT d.id, d.device_name, d.ap_mac, d.model, d.user_id, u.username, m.code mcode FROM hs_devices d LEFT JOIN users u ON u.id=d.user_id LEFT JOIN hs_router_models m ON m.id=d.router_model_id WHERE d.id IN (" . implode(',', array_map('intval', array_keys($byDev))) . ")") as $r) $devRows[(int)$r['id']] = $r;
    $selRows = []; if ($bySel) foreach (a_rows("SELECT id, username, full_name FROM users WHERE id IN (" . implode(',', array_map('intval', array_keys($bySel))) . ")") as $r) $selRows[(int)$r['id']] = $r;
    $q = a_str('q', 60); $sl = a_int('seller'); $dv = a_int('device');
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($since !== '') { $w[] = 'v.last_seen >= ?'; $tp .= 's'; $pa[] = $since . ' 00:00:00'; }
    if ($q !== '') { $w[] = '(v.mac LIKE ? OR d.device_name LIKE ? OR u.username LIKE ? OR v.ssid LIKE ? OR v.ip LIKE ?)'; $tp .= 'sssss'; $mq = strtoupper(str_replace('-', ':', $q)); array_push($pa, a_like($mq), a_like($q), a_like($q), a_like($q), a_like($q)); }
    if ($sl) { $w[] = 'v.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    if ($dv) { $w[] = 'v.device_id=?'; $tp .= 'i'; $pa[] = $dv; }
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM hs_portal_visitors v LEFT JOIN hs_devices d ON d.id=v.device_id LEFT JOIN users u ON u.id=v.seller_id WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 30);
    $list = a_rows("SELECT v.*, d.device_name, u.username, (SELECT COUNT(*) FROM hs_orders o WHERE o.client_mac=v.mac AND o.status='paid') paid_orders
                    FROM hs_portal_visitors v LEFT JOIN hs_devices d ON d.id=v.device_id LEFT JOIN users u ON u.id=v.seller_id WHERE $wh ORDER BY v.last_seen DESC LIMIT $off, 30", $tp, ...$pa);
    $mx = max(1, max($chart));
    ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3"><div class="small mut" style="max-width:820px">Every phone that opens the captive portal (Omada or Ruijie) is counted once by its MAC address. Visits = portal openings (a reopen within 60 s is the same visit). Phones with a private (random) WiFi address count once per WiFi network. <span class="badge text-bg-info">live • 30 s</span></div>
      <a class="btn btn-sm btn-outline-secondary ms-auto" href="<?= h(a_url(['export' => 'visitors'])) ?>"><i class="fa-solid fa-file-csv me-1"></i>CSV</a></div>
    <div class="row g-3 mb-3">
      <?= a_card('Unique visitors', number_format($pv['unique']), number_format($pv['returning']) . ' returning', 'fingerprint', '', 'pv_unique') ?>
      <?= a_card('Today', number_format($pv['today']), number_format($pv['new_today']) . ' new today', 'calendar-day', '', 'pv_today') ?>
      <?= a_card('Last 7 days', number_format($pv['d7']), 'last 30 days: ' . number_format($pv['d30']), 'calendar-week', '', 'pv_d7') ?>
      <?= a_card('On the portal now', number_format($pv['now']), 'last 10 minutes', 'signal', '', 'pv_now') ?>
      <?= a_card('Total visits', number_format($pv['visits']), 'portal openings', 'eye', '', 'pv_visits') ?>
      <?= a_card('Visitors who paid', number_format($pv['paid']), 'conversion ' . h((string)$pv['conv']) . '%', 'money-bill', a_url(['p' => 'clients']), 'pv_paid') ?>
      <?= a_card('Last 30 days', number_format($pv['d30']), 'unique phones', 'calendar', '', 'pv_d30') ?>
      <?= a_card('New today', number_format($pv['new_today']), 'first visit today', 'user-plus', '', 'pv_new_today') ?>
    </div>
    <div class="card mb-3"><div class="card-header"><i class="fa-solid fa-chart-column me-2"></i>Unique visitors per day — last 14 days</div><div class="card-body">
      <svg class="ch" viewBox="0 0 700 190" width="100%" role="img" aria-label="Unique visitors per day"><?php $bw = 700 / count($chart); $i = 0;
        foreach ($chart as $dd => $n): $bh = (int)round($n / $mx * 140); $x = $i * $bw + $bw * .15; ?>
          <g><title><?= h(date('D d M', strtotime($dd)) . ': ' . $n) ?></title><rect x="<?= round($x, 1) ?>" y="<?= 160 - $bh ?>" width="<?= round($bw * .7, 1) ?>" height="<?= max(1, $bh) ?>" rx="4" fill="var(--pri)" opacity="<?= $n ? '.9' : '.25' ?>"></rect>
          <text x="<?= round($x + $bw * .35, 1) ?>" y="<?= 153 - $bh ?>" text-anchor="middle" font-size="11" fill="currentColor" opacity=".85"><?= $n ?: '' ?></text>
          <text x="<?= round($x + $bw * .35, 1) ?>" y="180" text-anchor="middle" font-size="10" fill="currentColor" opacity=".6"><?= date('d/m', strtotime($dd)) ?></text></g>
        <?php $i++; endforeach; ?></svg></div></div>
    <ul class="nav nav-pills mb-3 flex-wrap"><?php foreach ($perL as $k => $l): ?><li class="nav-item"><a class="nav-link<?= $per === $k ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'visitors', 'period' => $k, 'q' => $q, 'seller' => $sl ?: null, 'device' => $dv ?: null])) ?>"><?= h($l) ?></a></li><?php endforeach; ?></ul>
    <div class="row g-3 mb-3">
      <div class="col-xl-7"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-wifi me-2"></i>Per access point — <?= h($perL[$per]) ?></div><div class="table-responsive" style="max-height:440px"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Access point</th><th>Owner</th><th>Unique</th><th class="pe-3">Visits</th></tr></thead><tbody>
        <?php foreach ($byDev as $id => $r): $d = $devRows[$id] ?? null; ?><tr><td class="ps-3"><?php if ($d): ?><a href="<?= h(a_url(['p' => 'visitors', 'period' => $per, 'device' => $id])) ?>"><b><?= h($d['device_name']) ?></b></a> <?= a_rtypeBadge(a_rtype($d)) ?><div class="small mut mono"><?= h($d['ap_mac']) ?></div><?php else: ?><span class="mut">unknown access point</span><?php endif; ?></td>
          <td class="small"><?= $d ? a_userLink($d['user_id'], $d['username']) : '—' ?></td><td><b><?= number_format($r['u']) ?></b></td><td class="pe-3"><?= number_format($r['v']) ?></td></tr><?php endforeach; ?>
        <?php if (!$byDev): ?><tr><td colspan="4" class="p-4 text-center mut">No visitors in this period.</td></tr><?php endif; ?></tbody></table></div></div></div>
      <div class="col-xl-5"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-store me-2"></i>Per seller — <?= h($perL[$per]) ?></div><div class="table-responsive" style="max-height:440px"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Seller</th><th>Unique</th><th class="pe-3">Visits</th></tr></thead><tbody>
        <?php foreach ($bySel as $id => $r): $u = $selRows[$id] ?? null; ?><tr><td class="ps-3"><?= $u ? '<a href="' . h(a_url(['p' => 'visitors', 'period' => $per, 'seller' => $id])) . '"><b>' . h($u['username']) . '</b></a><div class="small mut">' . h($u['full_name']) . '</div>' : '<span class="mut">—</span>' ?></td><td><b><?= number_format($r['u']) ?></b></td><td class="pe-3"><?= number_format($r['v']) ?></td></tr><?php endforeach; ?>
        <?php if (!$bySel): ?><tr><td colspan="3" class="p-4 text-center mut">No visitors in this period.</td></tr><?php endif; ?></tbody></table></div></div></div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
      <form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="visitors"><input type="hidden" name="period" value="<?= h($per) ?>">
        <input name="q" class="form-control form-control-sm" placeholder="MAC, access point, seller, WiFi name, IP" value="<?= h($q) ?>">
        <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select>
        <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
      <?php if ($dv): ?><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['p' => 'visitors', 'period' => $per])) ?>"><i class="fa-solid fa-xmark me-1"></i>All access points</a><?php endif; ?></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Phone (MAC)</th><th>Access point</th><th>WiFi name</th><th>First visit</th><th>Last visit</th><th>Visits</th><th class="pe-3">Paid orders</th></tr></thead><tbody>
      <?php foreach ($list as $r): ?><tr><td class="ps-3 mono"><?= h($r['mac']) ?><div class="small mut"><?= h(strtoupper((string)$r['vendor'])) ?><?= $r['ip'] ? ' • ' . h($r['ip']) : '' ?></div></td>
        <td class="small"><?= $r['device_name'] ? h($r['device_name']) : '—' ?><div><?= a_userLink($r['seller_id'], $r['username']) ?></div></td><td class="small"><?= h($r['ssid'] ?: '—') ?></td>
        <td class="small mut text-nowrap"><?= a_dt($r['first_seen']) ?></td><td class="small text-nowrap"><?= a_dt($r['last_seen']) ?><div class="mut"><?= a_ago($r['last_seen']) ?></div></td>
        <td><b><?= number_format((int)$r['visits']) ?></b></td><td class="pe-3"><?= (int)$r['paid_orders'] ? a_badge('paid') . ' ' . (int)$r['paid_orders'] : '<span class="mut">0</span>' ?></td></tr><?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="7" class="p-4 text-center mut">No captive portal visitors found.</td></tr><?php endif; ?></tbody></table></div></div><?= $pager ?>
    <script>(function(){let busy=false;const ks=['unique','today','d7','d30','now','visits','paid','new_today'];
      function pv(){if(document.hidden||busy)return;busy=true;fetch(<?= json_encode(a_url(['json' => 'visitors'])) ?>,{credentials:'same-origin',cache:'no-store'}).then(r=>r.json()).then(d=>{if(!d||!d.ok)return;
        ks.forEach(k=>{const el=document.getElementById('pv_'+k);if(el&&d.stats[k]!==undefined)el.textContent=Number(d.stats[k]).toLocaleString()})}).catch(()=>{}).finally(()=>{busy=false})}
      setInterval(pv,30000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)pv()});})();</script>
    <?php break;

// ------------------------------------------------------------ VOUCHER COMMISSION (v1.5 — index.php v7.5: commission on every used voucher)
case 'commissions':
    if (!a_vc()) {
        echo '<div class="alert alert-warning"><i class="fa-solid fa-circle-info me-2"></i>Upload <b>index.php v7.5.0</b> (commission on every used voucher) into the same folder, then open any page once — the database upgrade (schema v28) runs automatically.'
           . (a_has('hs_commission_invoices') ? ' Meanwhile the monthly invoices are on the website: <a href="index.php?page=commissions">Commissions</a>.' : '') . '</div>';
        break;
    }
    $vt = VoucherCommission::totals();
    $cTd = a_row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a FROM hs_voucher_commissions WHERE status<>'waived' AND accrued_at >= CURDATE()") ?: ['n' => 0, 'a' => 0];
    $cMo = a_row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a, COALESCE(SUM(sale_amount),0) s FROM hs_voucher_commissions WHERE status<>'waived' AND accrued_at >= DATE_FORMAT(NOW(),'%Y-%m-01')") ?: ['n' => 0, 'a' => 0, 's' => 0];
    $cAll = a_row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a FROM hs_voucher_commissions WHERE status<>'waived'") ?: ['n' => 0, 'a' => 0];
    $cOp = a_row("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a FROM hs_voucher_commissions WHERE status='open'") ?: ['n' => 0, 'a' => 0];
    $cUnch = VoucherCommission::unchargedCount();
    $cEn = getSetting('voucher_commission_enabled', '1') === '1';
    $cDays = []; for ($i = 29; $i >= 0; $i--) $cDays[date('Y-m-d', strtotime("-$i day"))] = ['l' => 0.0, 'b' => 0.0, 'n' => 0];
    foreach (a_rows("SELECT DATE(accrued_at) d, source, COUNT(*) n, COALESCE(SUM(amount),0) a FROM hs_voucher_commissions WHERE status<>'waived' AND accrued_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) GROUP BY DATE(accrued_at), source") as $r)
        if (isset($cDays[$r['d']])) { $cDays[$r['d']][$r['source'] === 'backfill' ? 'b' : 'l'] += (float)$r['a']; $cDays[$r['d']]['n'] += (int)$r['n']; }
    $cMx = max(1, max(array_map(fn($d) => $d['l'] + $d['b'], $cDays)));
    $cView = in_array(a_str('view', 10), ['vouchers', 'invoices', 'sellers'], true) ? a_str('view', 10) : 'sellers';
    $cSel = a_int('seller'); $cQ = a_str('q', 40);
    $cStatus = a_str('status', 10);
    ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3"><div class="small mut" style="max-width:860px">Commission is taken on <b>every voucher the moment it is used</b> (cash vouchers; vouchers bought with mobile money already paid their commission through Sonic Pesa). Sellers get a daily summary, pay their balance any day (Pay now) or on the 1st it becomes the monthly invoice. Not paid within the grace days → account locked automatically (portal + RADIUS stopped). Counted in Platform earnings when paid.</div>
      <span class="ms-auto d-flex gap-2"><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'vcommission', 'seller' => $cSel ?: null])) ?>"><i class="fa-solid fa-file-csv me-1"></i>Vouchers CSV</a><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'cinvoices'])) ?>"><i class="fa-solid fa-file-csv me-1"></i>Invoices CSV</a></span></div>
    <?php if (!$cEn): ?><div class="alert alert-warning"><i class="fa-solid fa-power-off me-2"></i>Commission on vouchers is switched <b>off</b> — no voucher is charged until it is switched on below.</div><?php endif; ?>
    <div class="row g-3 mb-3">
      <?= a_card('Charged today', $aSeeEarn ? h(money($cTd['a'])) : '—', number_format((int)$cTd['n']) . ' voucher(s)', 'bolt') ?>
      <?= a_card('Charged this month', $aSeeEarn ? h(money($cMo['a'])) : '—', number_format((int)$cMo['n']) . ' voucher(s) · sales ' . h(money($cMo['s'])), 'calendar') ?>
      <?= a_card('To collect', h(money((float)$cOp['a'] + $vt['unpaid'])), h(money($cOp['a'])) . ' not invoiced · ' . h(money($vt['unpaid'])) . ' invoiced', 'hand-holding-dollar', a_url(['p' => 'commissions', 'view' => 'sellers'])) ?>
      <?= a_card('Overdue', h(money($vt['overdue'])), (int)$vt['locked'] . ' seller account(s) locked', 'lock', a_url(['p' => 'commissions', 'view' => 'invoices', 'status' => 'overdue'])) ?>
      <?= a_card('Collected this month', $aSeeEarn ? h(money($vt['paid_month'])) : '—', $aSeeEarn ? 'all time ' . h(money($vt['paid_all'])) : 'super admin only', 'sack-dollar', a_url(['p' => 'earnings'])) ?>
      <?= a_card('Vouchers charged', number_format((int)$cAll['n']), 'commission ' . h(money($cAll['a'])) . ' all time', 'ticket', a_url(['p' => 'commissions', 'view' => 'vouchers'])) ?>
      <?= a_card('Open invoices', number_format((int)$vt['open_n']), 'unpaid + overdue', 'file-invoice-dollar', a_url(['p' => 'commissions', 'view' => 'invoices', 'status' => 'open'])) ?>
      <?= a_card('Not charged yet', number_format($cUnch), 'used vouchers without commission', 'clock-rotate-left') ?>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-xl-7"><div class="card h-100"><div class="card-header d-flex align-items-center"><i class="fa-solid fa-chart-column me-2"></i>Commission charged per day — last 30 days
        <span class="ms-auto small fw-normal d-flex gap-3"><span class="d-inline-flex align-items-center gap-2"><span class="dot c1"></span>Vouchers used</span><span class="d-inline-flex align-items-center gap-2"><span class="dot c3"></span>Earlier vouchers</span></span></div><div class="card-body">
        <svg class="ch" viewBox="0 0 720 230" width="100%" role="img" aria-label="Commission charged per day"><?php
          $bw = 720 / 30; $i = 0;
          foreach ([0.5, 1] as $gl) echo '<line class="gl" x1="0" x2="720" y1="' . (190 - 160 * $gl) . '" y2="' . (190 - 160 * $gl) . '" stroke-dasharray="3 4"/>';
          foreach ($cDays as $dd => $d) {
              $x = $i * $bw + 3; $w = $bw - 6; $hl = 160 * $d['l'] / $cMx; $hb = 160 * $d['b'] / $cMx;
              echo '<g class="bar"><title>' . h(date('D d M', strtotime($dd))) . ': ' . h(money($d['l'] + $d['b'])) . ' on ' . (int)$d['n'] . ' voucher(s)' . ($d['b'] > 0 ? ' (earlier vouchers ' . h(money($d['b'])) . ')' : '') . '</title>'
                 . '<rect class="b1" x="' . round($x, 1) . '" y="' . round(190 - $hl, 1) . '" width="' . round($w, 1) . '" height="' . round(max(0, $hl), 1) . '" rx="3"/>'
                 . '<rect class="b3" x="' . round($x, 1) . '" y="' . round(190 - $hl - $hb, 1) . '" width="' . round($w, 1) . '" height="' . round(max(0, $hb), 1) . '" rx="3"/></g>';
              if ($i % 5 === 4 || $i === 29) echo '<text class="tx" x="' . round($x + $w / 2, 1) . '" y="210" text-anchor="middle">' . date('d/m', strtotime($dd)) . '</text>';
              $i++;
          }
          echo '<text class="tx" x="2" y="22">' . h(money($cMx)) . '</text>';
        ?></svg></div></div></div>
      <div class="col-xl-5"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-sliders me-2"></i>Commission settings</div><div class="card-body">
        <?= a_form('cm_settings', [], '', 'row g-2') ?>
          <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="enabled" value="1" id="cmEn" <?= $cEn ? 'checked' : '' ?>><label class="form-check-label" for="cmEn">Take commission on every used voucher</label></div></div>
          <div class="col-4"><label class="form-label small">Commission %</label><input name="percent" type="number" step="0.1" min="0" max="100" class="form-control form-control-sm" value="<?= h(getSetting('voucher_commission_percent', '10')) ?>"></div>
          <?php if (method_exists('VoucherCommission', 'monthEndMode')): $meOn = VoucherCommission::monthEndMode(); ?>
          <div class="col-12"><label class="form-label small">Billing cycle</label><select name="cycle" class="form-select form-select-sm">
            <option value="month_end" <?= $meOn ? 'selected' : '' ?>>Month end — popup from <?= VoucherCommission::warnDays() ?> days before the last day, unpaid locked at the end of the last day</option>
            <option value="grace" <?= $meOn ? '' : 'selected' ?>>Invoice on the 1st + days to pay (old)</option></select></div>
          <div class="col-4"><label class="form-label small">Reminder days before the last day</label><input name="warn_days" type="number" min="1" max="10" class="form-control form-control-sm" value="<?= VoucherCommission::warnDays() ?>"></div>
          <?php endif; ?>
          <div class="col-4"><label class="form-label small">Days to pay after the 1st (old cycle)</label><input name="grace" type="number" min="0" max="28" class="form-control form-control-sm" value="<?= VoucherCommission::graceDays() ?>"></div>
          <div class="col-4"><label class="form-label small">Minimum invoice (<?= h(CURRENCY) ?>)</label><input name="min" type="number" min="0" class="form-control form-control-sm" value="<?= (int)VoucherCommission::minInvoice() ?>"></div>
          <div class="col-12 small mut">Charged per voucher when it is used, at the seller's rate of that moment. 0 days = 1 hour to pay. Below the minimum the month-end balance is carried to next month.</div>
          <div class="col-12"><button class="btn btn-sm btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button></div></form>
        <hr class="my-3">
        <?= a_form('cm_seller_percent', [], '', 'row g-2 align-items-end') ?>
          <div class="col-7"><label class="form-label small">Special rate for one seller</label><select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($cSel, false) ?></select></div>
          <div class="col-3"><label class="form-label small">%</label><input name="percent" type="number" step="0.1" min="0" max="100" class="form-control form-control-sm" placeholder="default"></div>
          <div class="col-2"><button class="btn btn-sm btn-outline-primary w-100" title="Save rate"><i class="fa-solid fa-check"></i></button></div>
          <div class="col-12 small mut">Empty = the default rate. Applies to vouchers used from now on.</div></form>
        <div class="d-flex flex-wrap gap-2 mt-3">
          <?= a_btn('cm_backfill', [], '<i class="fa-solid fa-clock-rotate-left me-1"></i>Charge earlier vouchers now' . ($cUnch ? ' (' . $cUnch . ')' : ''), $cUnch ? 'btn-outline-warning' : 'btn-outline-secondary', 'Take commission on every used voucher that has not been charged yet, and notify the sellers?') ?>
          <?= a_btn('cm_generate', [], '<i class="fa-solid fa-file-circle-plus me-1"></i>Create invoices now', 'btn-outline-warning', 'Create the invoices for the months that have ended (unpaid balance charged before the 1st)?') ?>
          <?= a_btn('cm_enforce', [], '<i class="fa-solid fa-rotate me-1"></i>Check locks + payments', 'btn-outline-secondary') ?>
        </div>
      </div></div></div>
    </div>
    <ul class="nav nav-pills mb-3 flex-wrap"><?php foreach (['sellers' => 'By seller', 'vouchers' => 'Vouchers charged', 'invoices' => 'Invoices'] as $k => $l): ?><li class="nav-item"><a class="nav-link<?= $cView === $k ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'commissions', 'view' => $k, 'seller' => $cSel ?: null])) ?>"><?= h($l) ?></a></li><?php endforeach; ?></ul>
    <?php
    if ($cView === 'sellers'):
        $w = "u.user_type='seller'"; $tp = ''; $pa = [];
        if ($cQ !== '') { $w .= ' AND (u.username LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ?)'; $tp = 'sss'; $pa = [a_like($cQ), a_like($cQ), a_like($cQ)]; }
        if ($cSel) { $w .= ' AND u.id=?'; $tp .= 'i'; $pa[] = $cSel; }
        $total = (int)a_val("SELECT COUNT(*) FROM users u WHERE $w", $tp, ...$pa);
        [$off, $pager] = a_pager($total, 30);
        $list = a_rows("SELECT u.id, u.username, u.full_name, u.phone, u.status, u.billing_locked, u.voucher_commission_percent,
              (SELECT COUNT(*) FROM hs_voucher_commissions c WHERE c.seller_id=u.id AND c.status<>'waived') n_all,
              (SELECT COALESCE(SUM(c.amount),0) FROM hs_voucher_commissions c WHERE c.seller_id=u.id AND c.status<>'waived' AND c.accrued_at >= DATE_FORMAT(NOW(),'%Y-%m-01')) month_amt,
              (SELECT COUNT(*) FROM hs_voucher_commissions c WHERE c.seller_id=u.id AND c.status='open') open_n,
              (SELECT COALESCE(SUM(c.amount),0) FROM hs_voucher_commissions c WHERE c.seller_id=u.id AND c.status='open') open_amt,
              (SELECT COALESCE(SUM(i.amount),0) FROM hs_commission_invoices i WHERE i.seller_id=u.id AND i.status IN ('unpaid','overdue')) inv_amt,
              (SELECT COALESCE(SUM(i.amount),0) FROM hs_commission_invoices i WHERE i.seller_id=u.id AND i.status='overdue') over_amt,
              (SELECT MIN(i.due_at) FROM hs_commission_invoices i WHERE i.seller_id=u.id AND i.status IN ('unpaid','overdue')) next_due,
              (SELECT COALESCE(SUM(i.amount),0) FROM hs_commission_invoices i WHERE i.seller_id=u.id AND i.status='paid') paid_amt
            FROM users u WHERE $w ORDER BY u.billing_locked DESC, (SELECT COALESCE(SUM(c.amount),0) FROM hs_voucher_commissions c WHERE c.seller_id=u.id AND c.status='open') + (SELECT COALESCE(SUM(i.amount),0) FROM hs_commission_invoices i WHERE i.seller_id=u.id AND i.status IN ('unpaid','overdue')) DESC, u.username LIMIT $off, 30", $tp, ...$pa);
        $gPct = (float)getSetting('voucher_commission_percent', '10');
    ?>
    <form class="filters d-flex flex-wrap gap-2 mb-2" method="GET"><input type="hidden" name="p" value="commissions"><input type="hidden" name="view" value="sellers">
      <input name="q" class="form-control form-control-sm" placeholder="Seller name / phone" value="<?= h($cQ) ?>"><button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Seller</th><th>Rate</th><th>Vouchers charged</th><th>This month</th><th>Not invoiced</th><th>Invoiced, unpaid</th><th>Total to pay</th><th>Next due</th><th>Paid</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $r): $tot = (float)$r['open_amt'] + (float)$r['inv_amt']; ?><tr>
      <td class="ps-3"><?= a_userLink($r['id'], $r['username']) ?><?= (int)$r['billing_locked'] ? ' <span class="badge text-bg-danger"><i class="fa-solid fa-lock me-1"></i>locked</span>' : '' ?><div class="small mut"><?= h($r['full_name']) ?> • <span class="mono"><?= h($r['phone']) ?></span></div></td>
      <td><?= h(a_pct($r['voucher_commission_percent'] !== null ? $r['voucher_commission_percent'] : $gPct)) ?>%<?= $r['voucher_commission_percent'] !== null ? ' <span class="badge text-bg-info">special</span>' : '' ?></td>
      <td><a href="<?= h(a_url(['p' => 'commissions', 'view' => 'vouchers', 'seller' => $r['id']])) ?>"><?= number_format((int)$r['n_all']) ?></a></td><td><?= h(money($r['month_amt'])) ?></td>
      <td><?= h(money($r['open_amt'])) ?> <span class="small mut">(<?= (int)$r['open_n'] ?>)</span></td>
      <td><?= h(money($r['inv_amt'])) ?><?= (float)$r['over_amt'] > 0 ? '<div class="small" style="color:var(--bad)">overdue ' . h(money($r['over_amt'])) . '</div>' : '' ?></td>
      <td><b class="text-body-emphasis"><?= h(money($tot)) ?></b></td><td class="small text-nowrap"><?= $r['next_due'] ? a_dt($r['next_due'], 'd M Y') . '<div class="mut">' . a_ago($r['next_due']) . '</div>' : '<span class="mut">' . ((float)$r['open_amt'] > 0 ? a_dt(VoucherCommission::monthDue(), 'd M Y') : '—') . '</span>' ?></td>
      <td style="color:var(--ok)"><?= h(money($r['paid_amt'])) ?></td>
      <td class="pe-3 text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= h(a_url(['p' => 'commissions', 'view' => 'invoices', 'seller' => $r['id'], 'status' => 'all'])) ?>" title="Invoices"><i class="fa-solid fa-file-invoice-dollar"></i></a></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="10" class="p-4 text-center mut">No sellers found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php
    elseif ($cView === 'vouchers'):
        $w = ['1=1']; $tp = ''; $pa = [];
        if ($cSel) { $w[] = 'c.seller_id=?'; $tp .= 'i'; $pa[] = $cSel; }
        if (in_array($cStatus, ['open', 'invoiced', 'paid', 'waived'], true)) { $w[] = 'c.status=?'; $tp .= 's'; $pa[] = $cStatus; }
        if (in_array($src = a_str('source', 10), ['live', 'backfill'], true)) { $w[] = 'c.source=?'; $tp .= 's'; $pa[] = $src; }
        if ($cQ !== '') { $w[] = 'c.code LIKE ?'; $tp .= 's'; $pa[] = a_like(strtoupper($cQ)); }
        $wh = implode(' AND ', $w);
        $sum = a_row("SELECT COUNT(*) n, COALESCE(SUM(c.sale_amount),0) s, COALESCE(SUM(c.amount),0) a FROM hs_voucher_commissions c WHERE $wh", $tp, ...$pa) ?: ['n' => 0, 's' => 0, 'a' => 0];
        [$off, $pager] = a_pager((int)$sum['n'], 40);
        $list = a_rows("SELECT c.*, u.username, i.period_label, i.status inv_status FROM hs_voucher_commissions c LEFT JOIN users u ON u.id=c.seller_id LEFT JOIN hs_commission_invoices i ON i.id=c.invoice_id WHERE $wh ORDER BY c.id DESC LIMIT $off, 40", $tp, ...$pa);
        $vb = ['open' => 'info', 'invoiced' => 'warning', 'paid' => 'success', 'waived' => 'secondary'];
    ?>
    <form class="filters d-flex flex-wrap gap-2 mb-2 align-items-center" method="GET"><input type="hidden" name="p" value="commissions"><input type="hidden" name="view" value="vouchers">
      <input name="q" class="form-control form-control-sm mono" placeholder="Voucher code" value="<?= h($cQ) ?>">
      <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($cSel) ?></select>
      <select name="status" class="form-select form-select-sm"><?= a_opts(['open' => 'Not invoiced', 'invoiced' => 'Invoiced', 'paid' => 'Paid', 'waived' => 'Waived'], $cStatus, 'All statuses') ?></select>
      <select name="source" class="form-select form-select-sm"><?= a_opts(['live' => 'Used after the upgrade', 'backfill' => 'Earlier vouchers'], a_str('source', 10), 'All vouchers') ?></select>
      <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button>
      <span class="small mut ms-auto"><?= number_format((int)$sum['n']) ?> voucher(s) · sales <?= h(money($sum['s'])) ?> · commission <b class="text-body-emphasis"><?= h(money($sum['a'])) ?></b></span></form>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Voucher</th><th>Seller</th><th>Used</th><th>Charged</th><th>Price</th><th>Rate</th><th>Commission</th><th>Status</th><th class="pe-3">Invoice</th></tr></thead><tbody>
    <?php foreach ($list as $r): ?><tr>
      <td class="ps-3"><a class="mono fw-semibold" href="<?= h(a_url(['p' => 'vouchers', 'q' => $r['code']])) ?>"><?= h((string)$r['code']) ?></a><?= $r['source'] === 'backfill' ? ' <span class="badge text-bg-secondary">earlier</span>' : '' ?></td>
      <td class="small"><?= a_userLink($r['seller_id'], $r['username']) ?></td><td class="small text-nowrap"><?= a_dt($r['used_at']) ?></td><td class="small mut text-nowrap"><?= a_dt($r['accrued_at']) ?></td>
      <td><?= h(money($r['sale_amount'])) ?></td><td><?= h(a_pct($r['percent'])) ?>%</td><td><b class="text-body-emphasis"><?= h(number_format((float)$r['amount'], (float)$r['amount'] == floor((float)$r['amount']) ? 0 : 2)) ?></b></td>
      <td><span class="badge text-bg-<?= $vb[$r['status']] ?? 'secondary' ?>"><?= h(['open' => 'not invoiced', 'invoiced' => 'invoiced', 'paid' => 'paid', 'waived' => 'waived'][$r['status']] ?? $r['status']) ?></span></td>
      <td class="pe-3 small"><?= $r['invoice_id'] ? '<a href="' . h(a_url(['p' => 'commissions', 'view' => 'invoices', 'seller' => $r['seller_id'], 'status' => 'all'])) . '">#' . (int)$r['invoice_id'] . '</a> ' . h((string)$r['period_label']) : '<span class="mut">—</span>' ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="9" class="p-4 text-center mut">No charged vouchers found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php
    else:
        $st = in_array($cStatus, ['unpaid', 'overdue', 'paid', 'waived', 'all'], true) ? $cStatus : 'open';
        $w = [$st === 'open' ? "i.status IN ('unpaid','overdue')" : ($st === 'all' ? '1=1' : 'i.status=?')]; $tp = in_array($st, ['open', 'all'], true) ? '' : 's'; $pa = $tp ? [$st] : [];
        if ($cSel) { $w[] = 'i.seller_id=?'; $tp .= 'i'; $pa[] = $cSel; }
        if (in_array($kd = a_str('kind', 10), ['monthly', 'ondemand'], true)) { $w[] = 'i.kind=?'; $tp .= 's'; $pa[] = $kd; }
        $wh = implode(' AND ', $w);
        $sum = a_row("SELECT COUNT(*) n, COALESCE(SUM(i.amount),0) a FROM hs_commission_invoices i WHERE $wh", $tp, ...$pa) ?: ['n' => 0, 'a' => 0];
        [$off, $pager] = a_pager((int)$sum['n'], 30);
        $list = a_rows("SELECT i.*, u.username, u.full_name, u.phone, u.billing_locked, (SELECT COUNT(*) FROM hs_commission_payments p WHERE p.invoice_id=i.id) tries,
                          (SELECT p.status FROM hs_commission_payments p WHERE p.invoice_id=i.id ORDER BY p.id DESC LIMIT 1) last_try
                        FROM hs_commission_invoices i JOIN users u ON u.id=i.seller_id WHERE $wh ORDER BY FIELD(i.status,'overdue','unpaid','paid','waived'), i.due_at DESC, i.id DESC LIMIT $off, 30", $tp, ...$pa);
        $ib = ['unpaid' => 'warning', 'overdue' => 'danger', 'paid' => 'success', 'waived' => 'secondary'];
    ?>
    <form class="filters d-flex flex-wrap gap-2 mb-2 align-items-center" method="GET"><input type="hidden" name="p" value="commissions"><input type="hidden" name="view" value="invoices">
      <select name="status" class="form-select form-select-sm"><?= a_opts(['open' => 'Unpaid + overdue', 'unpaid' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'waived' => 'Waived', 'all' => 'All invoices'], $st) ?></select>
      <select name="kind" class="form-select form-select-sm"><?= a_opts(['monthly' => 'Monthly invoices', 'ondemand' => 'Pay now (any day)'], a_str('kind', 10), 'All kinds') ?></select>
      <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($cSel) ?></select>
      <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button>
      <span class="small mut ms-auto"><?= number_format((int)$sum['n']) ?> invoice(s) · <b class="text-body-emphasis"><?= h(money($sum['a'])) ?></b></span></form>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Seller</th><th>Invoice</th><th>Vouchers / sales</th><th>Amount</th><th>Due</th><th>Status</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $r): $open = in_array($r['status'], ['unpaid', 'overdue'], true); ?><tr>
      <td class="ps-3"><?= a_userLink($r['seller_id'], $r['username']) ?><?= (int)$r['billing_locked'] ? ' <span class="badge text-bg-danger"><i class="fa-solid fa-lock"></i></span>' : '' ?><div class="small mut mono"><?= h($r['phone']) ?></div></td>
      <td>#<?= (int)$r['id'] ?> <b><?= h($r['period_label']) ?></b><div class="small mut"><?= ($r['kind'] ?? 'monthly') === 'ondemand' ? 'Pay now (any day)' : 'Monthly' ?> · created <?= a_dt($r['created_at'], 'd M Y') ?></div></td>
      <td class="small"><?= (int)($r['vouchers_n'] ?? 0) ? number_format((int)$r['vouchers_n']) . ' voucher(s) · ' : '' ?><?= h(money($r['sales_amount'])) ?> × <?= h(a_pct($r['percent'])) ?>%</td>
      <td><b class="text-body-emphasis"><?= h(money($r['amount'])) ?></b></td>
      <td class="small text-nowrap"><?= a_dt($r['due_at']) ?><?= $open ? '<div class="' . ($r['status'] === 'overdue' ? '' : 'mut') . '"' . ($r['status'] === 'overdue' ? ' style="color:var(--bad)"' : '') . '>' . a_ago($r['due_at']) . '</div>' : '' ?></td>
      <td><span class="badge text-bg-<?= $ib[$r['status']] ?? 'secondary' ?>"><?= h($r['status']) ?></span><?= $r['paid_at'] ? '<div class="small mut">' . a_dt($r['paid_at'], 'd M H:i') . ' · ' . h((string)$r['paid_via']) . '</div>' : '' ?><?= (int)$r['tries'] ? '<div class="small mut">' . (int)$r['tries'] . ' payment try(s), last ' . h((string)$r['last_try']) . '</div>' : '' ?><?= $r['admin_note'] ? '<div class="small mut">' . h($r['admin_note']) . '</div>' : '' ?></td>
      <td class="pe-3 text-nowrap"><?php if ($open): ?>
        <?= a_btn('cm_paid', ['id' => $r['id']], '<i class="fa-solid fa-check"></i>', 'btn-success', 'Mark invoice #' . $r['id'] . ' (' . money($r['amount']) . ') as paid in cash / another way? The seller is unlocked.', 'Mark paid (cash)') ?>
        <?= a_btn('cm_extend', ['id' => $r['id']], '+7d', 'btn-outline-info', '', 'Extend the due date by 7 days') ?>
        <?= a_btn('cm_waive', ['id' => $r['id']], '<i class="fa-solid fa-hand-holding-heart"></i>', 'btn-outline-secondary', 'Waive (cancel) invoice #' . $r['id'] . '? Its vouchers are not charged.', 'Waive') ?>
      <?php endif; ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="7" class="p-4 text-center mut">No invoices found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php endif; ?>
    <?php break;

// ------------------------------------------------------------ PACKAGES
case 'packages':
    $q = a_str('q'); $sl = a_int('seller'); $act1 = a_str('active', 3);
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = 'p.name LIKE ?'; $tp .= 's'; $pa[] = a_like($q); }
    if ($sl) { $w[] = 'p.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    if ($act1 === '1' || $act1 === '0') { $w[] = 'p.is_active=?'; $tp .= 'i'; $pa[] = (int)$act1; }
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM hs_packages p WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 40);
    $list = a_rows("SELECT p.*, u.username, d.device_name, (SELECT COUNT(*) FROM hs_vouchers v WHERE v.package_id=p.id AND v.status IN ('available','sold')) vav,
                    (SELECT COUNT(*) FROM hs_orders o WHERE o.package_id=p.id AND o.status='paid') sold
                    FROM hs_packages p LEFT JOIN users u ON u.id=p.seller_id LEFT JOIN hs_devices d ON d.id=p.device_id WHERE $wh ORDER BY p.seller_id, p.sort_order, p.id LIMIT $off, 40", $tp, ...$pa);
    $devs = a_rows("SELECT id, user_id, device_name, ap_mac FROM hs_devices ORDER BY device_name");
    ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
      <form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="packages">
        <input name="q" class="form-control form-control-sm" placeholder="Package name" value="<?= h($q) ?>">
        <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select>
        <select name="active" class="form-select form-select-sm"><?= a_opts(['1' => 'Active', '0' => 'Switched off'], $act1, 'Active + off') ?></select>
        <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
      <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#pkgModal" data-fill="<?= a_json(['id' => 0, 'seller_id' => $sl ?: '', 'unit' => 'h', 'duration' => 1, 'time_mode' => 'continuous', 'speed_down_mbps' => 5, 'speed_up_mbps' => 2, 'max_devices' => 1, 'validity_days' => 30, 'show_on_portal' => 1, 'is_active' => 1, 'sort_order' => 0, 'data_limit_mb' => 0]) ?>"><i class="fa-solid fa-plus me-1"></i>Add package</button>
    </div>
    <div class="card"><div class="table-responsive"><table class="table table-hover"><thead><tr><th class="ps-3">Package</th><th>Seller</th><th>Price</th><th>Time</th><th>Data</th><th>Speed ↓/↑</th><th>Devices</th><th>Valid</th><th>Unused</th><th>Sold online</th><th>Portal</th><th>Active</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $p):
        $mins = (int)$p['duration_minutes']; $unit = $mins % 1440 === 0 ? 'd' : ($mins % 60 === 0 ? 'h' : 'm'); $dur = $unit === 'd' ? $mins / 1440 : ($unit === 'h' ? $mins / 60 : $mins); ?>
      <tr><td class="ps-3"><b><?= h($p['name']) ?></b><div class="small mut"><?= h($p['description']) ?><?= $p['device_name'] ? ' • ' . h($p['device_name']) : ' • all access points' ?></div></td>
        <td><?= a_userLink($p['seller_id'], $p['username']) ?></td><td><b><?= money($p['price']) ?></b></td><td><?= h(a_mins($mins)) ?><div class="small mut"><?= h($p['time_mode']) ?></div></td>
        <td><?= (int)$p['data_limit_mb'] ? (int)$p['data_limit_mb'] . ' MB' : '∞' ?></td><td class="small"><?= (float)$p['speed_down_mbps'] ?>/<?= (float)$p['speed_up_mbps'] ?></td><td><?= (int)$p['max_devices'] ?></td><td><?= (int)$p['validity_days'] ?> d</td>
        <td><a href="<?= h(a_url(['p' => 'vouchers', 'pkg' => $p['id']])) ?>"><?= (int)$p['vav'] ?></a></td><td><?= (int)$p['sold'] ?></td>
        <td><?= a_btn('package_toggle', ['id' => $p['id'], 'field' => 'show_on_portal'], (int)$p['show_on_portal'] ? '<i class="fa-solid fa-eye"></i>' : '<i class="fa-solid fa-eye-slash"></i>', (int)$p['show_on_portal'] ? 'btn-outline-success btn-xs' : 'btn-outline-secondary btn-xs', '', 'Show on captive portal') ?></td>
        <td><?= a_btn('package_toggle', ['id' => $p['id'], 'field' => 'is_active'], (int)$p['is_active'] ? 'On' : 'Off', (int)$p['is_active'] ? 'btn-outline-success btn-xs' : 'btn-outline-secondary btn-xs') ?></td>
        <td class="pe-3 text-nowrap"><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#pkgModal" data-fill="<?= a_json(['id' => (int)$p['id'], 'seller_id' => (int)$p['seller_id'], 'device_id' => (int)$p['device_id'], 'name' => $p['name'], 'description' => $p['description'], 'price' => (float)$p['price'], 'duration' => $dur, 'unit' => $unit, 'time_mode' => $p['time_mode'], 'data_limit_mb' => (int)$p['data_limit_mb'], 'speed_down_mbps' => (float)$p['speed_down_mbps'], 'speed_up_mbps' => (float)$p['speed_up_mbps'], 'max_devices' => (int)$p['max_devices'], 'validity_days' => (int)$p['validity_days'], 'show_on_portal' => (int)$p['show_on_portal'], 'is_active' => (int)$p['is_active'], 'sort_order' => (int)$p['sort_order']]) ?>"><i class="fa-solid fa-pen"></i></button>
          <?= a_btn('package_delete', ['id' => $p['id']], '<i class="fa-solid fa-trash"></i>', 'btn-outline-danger', 'Delete package ' . $p['name'] . '? Vouchers already made keep working.') ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="13" class="p-4 text-center mut">No packages found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <div class="modal fade" id="pkgModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><?= a_form('package_save', ['id' => 0], '', '') ?>
      <div class="modal-header"><h5 class="modal-title">Package</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-2">
        <div class="col-md-6"><label class="form-label small">Seller *</label><select name="seller_id" class="form-select" required onchange="pkgDevs(this.form)"><option value="">— choose —</option><?= a_sellerOptions(0, false) ?></select></div>
        <div class="col-md-6"><label class="form-label small">Access point</label><select name="device_id" class="form-select"><option value="0">All the seller's access points</option><?php foreach ($devs as $d): ?><option value="<?= (int)$d['id'] ?>" data-seller="<?= (int)$d['user_id'] ?>"><?= h($d['device_name'] . ' — ' . $d['ap_mac']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-8"><label class="form-label small">Name *</label><input name="name" class="form-control" required maxlength="100" placeholder="1 hour"></div>
        <div class="col-md-4"><label class="form-label small">Price (<?= h(CURRENCY) ?>)</label><input name="price" type="number" step="1" min="0" class="form-control" required></div>
        <div class="col-12"><label class="form-label small">Description</label><input name="description" class="form-control" maxlength="255"></div>
        <div class="col-6 col-md-3"><label class="form-label small">Duration *</label><input name="duration" type="number" step="0.01" min="0.01" class="form-control" required></div>
        <div class="col-6 col-md-3"><label class="form-label small">Unit</label><select name="unit" class="form-select"><?= a_opts(['m' => 'Minutes', 'h' => 'Hours', 'd' => 'Days']) ?></select></div>
        <div class="col-md-6"><label class="form-label small">Time counts</label><select name="time_mode" class="form-select"><?= a_opts(['continuous' => 'Continuous (clock runs from first login)', 'online' => 'Only while online']) ?></select></div>
        <div class="col-6 col-md-3"><label class="form-label small">Data limit (MB, 0 = ∞)</label><input name="data_limit_mb" type="number" min="0" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small">Download Mbps</label><input name="speed_down_mbps" type="number" step="0.1" min="0" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small">Upload Mbps</label><input name="speed_up_mbps" type="number" step="0.1" min="0" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small">Devices per voucher</label><input name="max_devices" type="number" min="1" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small">Voucher valid (days)</label><input name="validity_days" type="number" min="0" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small">Order</label><input name="sort_order" type="number" class="form-control"></div>
        <div class="col-md-6 d-flex align-items-end gap-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="show_on_portal" value="1" id="psp"><label class="form-check-label small" for="psp">Show on captive portal</label></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="pia"><label class="form-check-label small" for="pia">Active</label></div></div>
      </div><div class="modal-footer"><button class="btn btn-primary">Save package</button></div></form></div></div></div>
    <?php break;

// ------------------------------------------------------------ VOUCHERS
case 'vouchers':
    $q = a_str('q', 40); $sl = a_int('seller'); $vs = a_str('status', 12); $src = a_str('source', 10); $batch = a_str('batch', 30); $pkg = a_int('pkg');
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = '(v.code LIKE ? OR v.sold_to_phone LIKE ? OR v.last_mac LIKE ? OR v.ssid_lock LIKE ?)'; $tp .= 'ssss'; $m = normMac($q); array_push($pa, a_like(strtoupper($q)), a_like($q), $m !== '' ? $m : a_like($q), a_like($q)); }
    if ($sl) { $w[] = 'v.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    if ($pkg) { $w[] = 'v.package_id=?'; $tp .= 'i'; $pa[] = $pkg; }
    if (in_array($vs, ['available', 'sold', 'active', 'expired', 'exhausted', 'blocked', 'cancelled'], true)) { $w[] = 'v.status=?'; $tp .= 's'; $pa[] = $vs; }
    if (in_array($src, ['batch', 'online', 'manual', 'omada'], true)) { $w[] = 'v.source=?'; $tp .= 's'; $pa[] = $src; }
    if ($batch !== '') { $w[] = 'v.batch=?'; $tp .= 's'; $pa[] = $batch; }
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM hs_vouchers v WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 50);
    $list = a_rows("SELECT v.*, u.username, p.name pname FROM hs_vouchers v LEFT JOIN users u ON u.id=v.seller_id LEFT JOIN hs_packages p ON p.id=v.package_id WHERE $wh ORDER BY v.id DESC LIMIT $off, 50", $tp, ...$pa);
    $byS = []; foreach (a_rows("SELECT status, COUNT(*) n FROM hs_vouchers GROUP BY status") as $r) $byS[$r['status']] = (int)$r['n'];
    $pkgs = a_rows("SELECT p.id, p.name, p.price, u.username FROM hs_packages p LEFT JOIN users u ON u.id=p.seller_id WHERE p.is_active=1 ORDER BY u.username, p.sort_order, p.id");
    // v1.8 — how many expired vouchers could be deleted (all sellers / the seller in the filter)
    [$pxW0, $pxT0, $pxA0] = a_expiredWhere($sl, false, 0); $pxN = (int)a_val("SELECT COUNT(*) FROM hs_vouchers v WHERE $pxW0", $pxT0, ...$pxA0);
    [$pxW1, $pxT1, $pxA1] = a_expiredWhere($sl, true, 0); $pxN2 = (int)a_val("SELECT COUNT(*) FROM hs_vouchers v WHERE $pxW1", $pxT1, ...$pxA1);
    $pxDue = (int)a_val("SELECT COUNT(*) FROM hs_vouchers WHERE (status='active' AND time_mode='continuous' AND expires_at IS NOT NULL AND expires_at < NOW()) OR (status IN ('available','sold') AND valid_until IS NOT NULL AND valid_until < NOW())" . ($sl ? ' AND seller_id=' . (int)$sl : ''));
    ?>
    <div class="d-flex flex-wrap gap-2 mb-3"><?php foreach (['available' => 'info', 'sold' => 'primary', 'active' => 'success', 'expired' => 'secondary', 'exhausted' => 'secondary', 'blocked' => 'danger', 'cancelled' => 'dark'] as $k => $c): ?>
      <a class="btn btn-sm btn-outline-<?= $c ?><?= $vs === $k ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'vouchers', 'status' => $vs === $k ? '' : $k, 'seller' => $sl ?: ''])) ?>"><?= ucfirst($k) ?> <span class="badge text-bg-<?= $c ?>"><?= number_format($byS[$k] ?? 0) ?></span></a><?php endforeach; ?></div>
    <div class="card mb-3 border-danger-subtle" id="purgeExpired"><div class="card-body py-3">
      <div class="d-flex flex-wrap align-items-center gap-3">
        <div class="me-auto"><div class="fw-semibold text-body-emphasis"><i class="fa-solid fa-broom me-2 text-danger"></i>Delete expired vouchers<?= $sl ? ' — this seller' : ' — whole system' ?></div>
          <div class="small mut"><?= number_format($pxN) ?> expired<?= $pxN2 > $pxN ? ' • ' . number_format($pxN2 - $pxN) . ' data used up' : '' ?><?= $pxDue ? ' • ' . number_format($pxDue) . ' more whose time / validity is over (marked expired first)' : '' ?> • vouchers in use are never deleted • sales, earnings and commission records stay.</div></div>
        <a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'vouchers', 'status' => 'expired,exhausted', 'seller' => $sl ?: ''])) ?>"><i class="fa-solid fa-file-csv me-1"></i>Copy (CSV) first</a>
        <button class="btn btn-sm btn-danger" type="button" data-bs-toggle="collapse" data-bs-target="#purgeBox" <?= $pxN2 + $pxDue ? '' : 'disabled' ?>><i class="fa-solid fa-trash-can me-1"></i>Delete expired…</button>
      </div>
      <div class="collapse" id="purgeBox"><?= a_form('voucher_purge_expired', [], 'Delete the expired vouchers now? This cannot be undone.', 'row g-2 align-items-end mt-2') ?>
        <div class="col-md-3"><label class="form-label small">Sellers</label><select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl, true, 'All sellers (whole system)') ?></select></div>
        <div class="col-md-3"><label class="form-label small">Only ended more than … days ago</label><input type="number" name="days" min="0" max="3650" value="0" class="form-control form-control-sm"><div class="form-text mt-0">0 = all expired</div></div>
        <div class="col-md-3"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="exhausted" value="1" id="pxExh" checked><label class="form-check-label small" for="pxExh">Also "data used up" (exhausted)</label></div></div>
        <div class="col-md-3"><label class="form-label small">Type <b>DELETE</b> to confirm</label><div class="d-flex gap-2"><input name="confirm_word" class="form-control form-control-sm mono" autocomplete="off" required pattern="DELETE" placeholder="DELETE"><button class="btn btn-sm btn-danger text-nowrap"><i class="fa-solid fa-trash-can me-1"></i>Delete</button></div></div>
      </form></div>
    </div></div>
    <div class="row g-3 mb-3">
      <div class="col-xl-8"><form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="vouchers"><input type="hidden" name="status" value="<?= h($vs) ?>">
        <input name="q" class="form-control form-control-sm" placeholder="Code, phone, MAC or WiFi name" value="<?= h($q) ?>">
        <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select>
        <select name="source" class="form-select form-select-sm"><?= a_opts(['batch' => 'Printed batch', 'online' => 'Bought online', 'manual' => 'Manual', 'omada' => 'Omada'], $src, 'Any source') ?></select>
        <input name="batch" class="form-control form-control-sm mono" placeholder="Batch" value="<?= h($batch) ?>">
        <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button>
        <a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'vouchers', 'batch' => $batch, 'seller' => $sl ?: ''])) ?>"><i class="fa-solid fa-file-csv"></i></a>
        <?php if ($batch !== ''): ?><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= h(a_url(['p' => 'print', 'batch' => $batch])) ?>"><i class="fa-solid fa-print me-1"></i>Print batch</a><?php endif; ?></form></div>
      <div class="col-xl-4"><?= a_form('voucher_generate', [], '', 'd-flex gap-2') ?><select name="package_id" class="form-select form-select-sm" required><option value="">Create vouchers for package…</option><?php foreach ($pkgs as $p): ?><option value="<?= (int)$p['id'] ?>"<?= $pkg === (int)$p['id'] ? ' selected' : '' ?>><?= h($p['username'] . ' • ' . $p['name'] . ' • ' . money($p['price'])) ?></option><?php endforeach; ?></select>
        <input name="qty" type="number" min="1" max="500" value="10" class="form-control form-control-sm" style="width:80px"><button class="btn btn-sm btn-primary text-nowrap"><i class="fa-solid fa-plus"></i> Create</button></form></div>
    </div>
    <?= a_form('voucher_bulk', [], 'Apply this action to the selected vouchers?', 'd-flex flex-wrap gap-2 align-items-center mb-2') ?><input type="hidden" name="dummy" value="1" id="bulkForm-marker">
      <span class="small mut">Selected:</span><select name="to" class="form-select form-select-sm" style="width:auto"><?= a_opts(['blocked' => 'Block', 'unblock' => 'Unblock', 'cancelled' => 'Cancel', 'expired' => 'Mark expired', 'delete' => 'Delete']) ?></select>
      <button class="btn btn-sm btn-outline-primary" id="bulkBtn">Apply</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" onclick="printSel()"><i class="fa-solid fa-print me-1"></i>Print selected</button>
      <div id="bulkIds"></div></form>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.vsel').forEach(c=>c.checked=this.checked)"></th><th>Code</th><th>Seller</th><th>Package</th><th>Price</th><th>Time</th><th>Status</th><th>Source / phone</th><th>Used</th><th>Device</th><th class="text-end pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $v): $rem = in_array($v['status'], ['available', 'sold', 'active'], true) ? Vouchers::remainingSeconds($v) : 0; ?>
      <tr><td class="ps-3"><input type="checkbox" class="form-check-input vsel" value="<?= (int)$v['id'] ?>"></td>
        <td class="mono fw-bold"><?= h($v['code']) ?><div class="small mut fw-normal"><?= h($v['batch']) ?></div><?php if (trim((string)($v['ssid_lock'] ?? '')) !== ''): ?><div class="small fw-normal text-info" title="Works only on this WiFi name">📶 <?= h($v['ssid_lock']) ?></div><?php endif; ?></td><td><?= a_userLink($v['seller_id'], $v['username']) ?></td><td class="small"><?= h($v['pname'] ?: '—') ?></td><td><?= money($v['price']) ?></td>
        <td class="small"><?= h(a_mins((int)$v['duration_minutes'])) ?><?= $v['status'] === 'active' ? '<div class="text-success">' . h(fmtSecs($rem)) . ' left</div>' : '' ?></td>
        <td><?= a_badge($v['status']) ?></td><td class="small"><?= h($v['source']) ?><?= $v['sold_to_phone'] ? '<div><a class="mono" href="' . h(a_url(['p' => 'client', 'phone' => $v['sold_to_phone']])) . '">' . h($v['sold_to_phone']) . '</a></div>' : '' ?></td>
        <td class="small mut"><?= a_dt($v['first_used_at']) ?><?= $v['expires_at'] ? '<div>ends ' . a_dt($v['expires_at']) . '</div>' : '' ?></td><td class="small mono"><?= h($v['last_mac'] ?: '—') ?></td>
        <td class="text-end pe-3"><div class="dropdown"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis"></i></button><ul class="dropdown-menu dropdown-menu-end">
          <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#adjModal" data-fill="<?= a_json(['id' => (int)$v['id'], 'code' => $v['code']]) ?>"><i class="fa-solid fa-clock me-2"></i>Add / remove time</button></li>
          <?php if (in_array($v['status'], ['blocked', 'cancelled'], true)): ?><li><?= a_form('voucher_status', ['id' => $v['id'], 'to' => 'unblock'], '', '') ?><button class="dropdown-item"><i class="fa-solid fa-unlock me-2"></i>Unblock</button></form></li>
          <?php else: ?><li><?= a_form('voucher_status', ['id' => $v['id'], 'to' => 'blocked'], 'Block ' . $v['code'] . '? Users on it are disconnected.', '') ?><button class="dropdown-item"><i class="fa-solid fa-ban me-2"></i>Block</button></form></li>
            <li><?= a_form('voucher_status', ['id' => $v['id'], 'to' => 'cancelled'], 'Cancel ' . $v['code'] . '?', '') ?><button class="dropdown-item"><i class="fa-solid fa-xmark me-2"></i>Cancel</button></form></li><?php endif; ?>
          <li><a class="dropdown-item" target="_blank" href="<?= h(a_url(['p' => 'print', 'ids' => $v['id']])) ?>"><i class="fa-solid fa-print me-2"></i>Print</a></li>
          <li><hr class="dropdown-divider"></li><li><?= a_form('voucher_status', ['id' => $v['id'], 'to' => 'delete'], 'Delete voucher ' . $v['code'] . ' permanently?', '') ?><button class="dropdown-item text-danger"><i class="fa-solid fa-trash me-2"></i>Delete</button></form></li>
        </ul></div></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="11" class="p-4 text-center mut">No vouchers found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <div class="modal fade" id="adjModal" tabindex="-1"><div class="modal-dialog modal-sm"><div class="modal-content"><?= a_form('voucher_adjust', ['id' => 0], '', '') ?>
      <div class="modal-header"><h5 class="modal-title">Change time <span class="mono" data-show="code"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><div class="btn-group w-100 mb-2"><input type="radio" class="btn-check" name="dir" value="add" id="adA" checked><label class="btn btn-sm btn-outline-success" for="adA">+ Add</label><input type="radio" class="btn-check" name="dir" value="remove" id="adR"><label class="btn btn-sm btn-outline-danger" for="adR">− Remove</label></div>
        <div class="d-flex gap-2 mb-2"><input name="amount" type="number" min="1" step="1" class="form-control form-control-sm" required value="30"><select name="unit" class="form-select form-select-sm"><?= a_opts(['m' => 'Minutes', 'h' => 'Hours', 'd' => 'Days']) ?></select></div>
        <input name="reason" class="form-control form-control-sm" placeholder="Reason"></div><div class="modal-footer"><button class="btn btn-primary btn-sm">Apply</button></div></form></div></div></div>
    <?php break;

// ------------------------------------------------------------ SESSIONS
case 'sessions':
    $state = a_str('state', 10) ?: 'active'; $q = a_str('q', 40); $sl = a_int('seller'); $dv = a_int('device');
    $w = [$state === 'active' ? "s.status='active'" : ($state === 'history' ? "s.status<>'active'" : '1=1')]; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = '(s.mac LIKE ? OR s.ip LIKE ? OR s.username LIKE ?)'; $tp .= 'sss'; $m = normMac($q); array_push($pa, $m !== '' ? $m : a_like($q), a_like($q), a_like(strtoupper($q))); }
    if ($sl) { $w[] = 's.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    if ($dv) { $w[] = 's.device_id=?'; $tp .= 'i'; $pa[] = $dv; }
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM hs_sessions s WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 50);
    $list = a_rows("SELECT s.*, u.username seller, d.device_name, v.code, v.time_mode, v.duration_minutes, v.first_used_at, v.expires_at, v.seconds_used, v.data_limit_mb, v.data_used_bytes, v.id vid
                    FROM hs_sessions s LEFT JOIN users u ON u.id=s.seller_id LEFT JOIN hs_devices d ON d.id=s.device_id LEFT JOIN hs_vouchers v ON v.id=s.voucher_id
                    WHERE $wh ORDER BY s.id DESC LIMIT $off, 50", $tp, ...$pa);
    ?>
    <ul class="nav nav-pills mb-3"><?php foreach (['active' => 'Live now', 'history' => 'History', 'all' => 'All'] as $k => $l): ?><li class="nav-item"><a class="nav-link<?= $state === $k ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'sessions', 'state' => $k, 'seller' => $sl ?: '', 'q' => $q])) ?>"><?= h($l) ?></a></li><?php endforeach; ?></ul>
    <form class="filters d-flex flex-wrap gap-2 mb-3" method="GET"><input type="hidden" name="p" value="sessions"><input type="hidden" name="state" value="<?= h($state) ?>">
      <input name="q" class="form-control form-control-sm" placeholder="MAC, IP or voucher code" value="<?= h($q) ?>"><select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select>
      <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Voucher / user</th><th>Seller</th><th>Access point</th><th>Device</th><th>Started</th><th>Online</th><th>Data</th><th><?= $state === 'active' ? 'Left' : 'Ended' ?></th><th class="text-end pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $s): $isA = $s['status'] === 'active'; ?>
      <tr><td class="ps-3 mono"><?= h($s['code'] ?: $s['username']) ?> <?= $isA ? '' : a_badge($s['status']) ?></td><td><?= a_userLink($s['seller_id'], $s['seller']) ?></td><td class="small"><?= h($s['device_name'] ?: $s['nas_id']) ?></td>
        <td class="small mono"><?= h($s['mac']) ?><div class="mut"><?= h($s['ip']) ?></div></td><td class="small mut"><?= a_dt($s['started_at']) ?></td>
        <td><?= h(fmtSecs($isA ? max((int)$s['session_time'], time() - (int)strtotime((string)$s['started_at'])) : (int)$s['session_time'])) ?></td><td class="small"><?= h(fmtBytes((int)$s['bytes_in'] + (int)$s['bytes_out'])) ?></td>
        <td class="small"><?= $isA ? ($s['vid'] ? h(fmtSecs(Vouchers::remainingSeconds($s))) : '—') : a_dt($s['stopped_at']) . '<div class="mut">' . h($s['terminate_cause']) . '</div>' ?></td>
        <td class="text-end pe-3 text-nowrap"><?php if ($isA): ?>
          <?= a_btn('session_disconnect', ['id' => $s['id']], '<i class="fa-solid fa-plug-circle-xmark"></i>', 'btn-outline-warning', 'Disconnect this device?', 'Disconnect') ?>
          <?= a_btn('session_block', ['id' => $s['id']], '<i class="fa-solid fa-ban"></i>', 'btn-outline-danger', 'Block device ' . $s['mac'] . ' at this seller?', 'Block device') ?>
          <?= a_btn('session_close', ['id' => $s['id']], '<i class="fa-solid fa-broom"></i>', 'btn-outline-secondary', 'Mark this session closed (use for ghost sessions the access point never ended)?', 'Mark closed') ?>
        <?php endif; ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="9" class="p-4 text-center mut">No sessions.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ BLOCKED DEVICES
case 'blocked':
    $q = a_str('q', 30); $sl = a_int('seller');
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = '(b.mac LIKE ? OR b.reason LIKE ?)'; $tp .= 'ss'; $m = normMac($q); array_push($pa, $m !== '' ? $m : a_like($q), a_like($q)); }
    if ($sl) { $w[] = 'b.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM hs_blocked_macs b WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 50);
    $list = a_rows("SELECT b.*, u.username FROM hs_blocked_macs b LEFT JOIN users u ON u.id=b.seller_id WHERE $wh ORDER BY b.id DESC LIMIT $off, 50", $tp, ...$pa);
    ?>
    <div class="row g-3 mb-3"><div class="col-lg-7"><form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="blocked"><input name="q" class="form-control form-control-sm" placeholder="MAC or reason" value="<?= h($q) ?>"><select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select><button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form></div>
      <div class="col-lg-5"><?= a_form('block_add', [], '', 'd-flex gap-2') ?><input name="mac" class="form-control form-control-sm mono" placeholder="AA:BB:CC:DD:EE:FF" required><select name="seller_id" class="form-select form-select-sm"><?= a_sellerOptions(0, true, 'All sellers') ?></select><input name="reason" class="form-control form-control-sm" placeholder="Reason"><button class="btn btn-sm btn-danger text-nowrap"><i class="fa-solid fa-ban"></i> Block</button></form></div></div>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Device (MAC)</th><th>Seller</th><th>Reason</th><th>Since</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $b): ?><tr><td class="ps-3 mono"><a href="<?= h(a_url(['p' => 'search', 'q' => $b['mac']])) ?>"><?= h($b['mac']) ?></a></td><td><?= a_userLink($b['seller_id'], $b['username']) ?></td><td class="small"><?= h($b['reason']) ?></td><td class="small mut"><?= a_dt($b['created_at']) ?></td>
      <td class="pe-3"><?= a_btn('block_remove', ['id' => $b['id']], '<i class="fa-solid fa-unlock me-1"></i>Unblock', 'btn-outline-success') ?></td></tr><?php endforeach; if (!$list): ?><tr><td colspan="5" class="p-4 text-center mut">No blocked devices.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ PORTAL PAYMENTS (orders)
case 'orders':
    $os = a_str('status', 12); $q = a_str('q', 60); $sl = a_int('seller'); $from = a_str('from', 10); $to = a_str('to', 10);
    $w = ['1=1']; $tp = ''; $pa = [];
    if (in_array($os, ['pending', 'paid', 'failed', 'expired', 'cancelled'], true)) { $w[] = 'o.status=?'; $tp .= 's'; $pa[] = $os; }
    if ($q !== '') { $w[] = '(o.order_ref LIKE ? OR o.phone LIKE ? OR o.gateway_ref LIKE ? OR o.sp_transid LIKE ? OR o.client_mac LIKE ?)'; $tp .= 'sssss'; $m = normMac($q); array_push($pa, a_like($q), a_like($q), a_like($q), a_like($q), $m !== '' ? $m : a_like($q)); }
    if ($sl) { $w[] = 'o.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $w[] = 'o.created_at >= ?'; $tp .= 's'; $pa[] = $from . ' 00:00:00'; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $w[] = 'o.created_at <= ?'; $tp .= 's'; $pa[] = $to . ' 23:59:59'; }
    $wh = implode(' AND ', $w);
    $sum = a_row("SELECT COUNT(*) n, COALESCE(SUM(IF(o.status='paid',o.amount,0)),0) paid, SUM(o.status='paid') pn, SUM(o.status='pending') pend, SUM(o.status IN ('failed','expired','cancelled')) bad FROM hs_orders o WHERE $wh", $tp, ...$pa) ?: [];
    [$off, $pager] = a_pager((int)($sum['n'] ?? 0), 40);
    $list = a_rows("SELECT o.*, u.username, v.code FROM hs_orders o LEFT JOIN users u ON u.id=o.seller_id LEFT JOIN hs_vouchers v ON v.id=o.voucher_id WHERE $wh ORDER BY o.id DESC LIMIT $off, 40", $tp, ...$pa);
    ?>
    <div class="row g-3 mb-3">
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Paid (filter)</div><div class="v text-success"><?= money($sum['paid'] ?? 0) ?></div><div class="s"><?= (int)($sum['pn'] ?? 0) ?> payments</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Waiting</div><div class="v text-warning"><?= (int)($sum['pend'] ?? 0) ?></div><div class="s">customer has not confirmed yet</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Failed / expired / cancelled</div><div class="v text-danger"><?= (int)($sum['bad'] ?? 0) ?></div><div class="s">check with “Ask Sonic Pesa”</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Sonic Pesa</div><div class="v"><?= Payments::sonicConfigured() ? '<span class="text-success">Connected</span>' : '<span class="text-danger">No key</span>' ?></div><div class="s"><?= a_btn('orders_recheck_all', [], '<i class="fa-solid fa-rotate me-1"></i>Ask Sonic Pesa about unconfirmed', 'btn-outline-primary btn-xs') ?></div></div></div>
    </div>
    <form class="filters d-flex flex-wrap gap-2 mb-3" method="GET"><input type="hidden" name="p" value="orders">
      <input name="q" class="form-control form-control-sm" placeholder="Ref, phone, Sonic order/txn id, MAC" value="<?= h($q) ?>">
      <select name="status" class="form-select form-select-sm"><?= a_opts(['pending' => 'Waiting', 'paid' => 'Paid', 'failed' => 'Failed', 'expired' => 'Expired', 'cancelled' => 'Cancelled'], $os, 'Any status') ?></select>
      <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select>
      <input type="date" name="from" class="form-control form-control-sm" value="<?= h($from) ?>"><input type="date" name="to" class="form-control form-control-sm" value="<?= h($to) ?>">
      <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'orders'])) ?>"><i class="fa-solid fa-file-csv"></i></a></form>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Payment</th><th>Seller</th><th>Package</th><th>Phone</th><th>Amount</th><th>Status</th><th>Voucher</th><th>Device</th><th class="text-end pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $o): ?>
      <tr><td class="ps-3"><a class="mono" href="<?= h(a_url(['p' => 'order', 'id' => $o['id']])) ?>"><?= h($o['order_ref']) ?></a><div class="small mut"><?= a_dt($o['created_at']) ?></div></td>
        <td><?= a_userLink($o['seller_id'], $o['username']) ?></td><td class="small"><?= h($o['pkg_name'] ?: '—') ?></td><td class="mono"><a href="<?= h(a_url(['p' => 'client', 'phone' => $o['phone']])) ?>"><?= h($o['phone']) ?></a></td><td><b><?= money($o['amount']) ?></b></td>
        <td><?= a_badge($o['status']) ?><?= ($o['sp_status'] ?? '') !== '' ? '<div class="small mut">SP: ' . h($o['sp_status']) . '</div>' : '' ?><?= ($o['fulfill_error'] ?? '') !== '' ? '<div class="small text-danger">' . h(mb_substr((string)$o['fulfill_error'], 0, 60)) . '</div>' : '' ?></td>
        <td class="mono"><?= h($o['code'] ?: '—') ?></td><td class="small mono"><?= h($o['client_mac']) ?><div class="mut"><?= h($o['ssid'] ?? '') ?></div></td>
        <td class="text-end pe-3"><div class="dropdown"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Manage</button><ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="<?= h(a_url(['p' => 'order', 'id' => $o['id']])) ?>"><i class="fa-solid fa-eye me-2"></i>Details &amp; log</a></li>
          <?php if ($o['status'] !== 'paid'): ?>
            <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#payModal" data-fill="<?= a_json(['id' => (int)$o['id'], 'ref' => $o['order_ref'], 'gateway_ref' => $o['gateway_ref'] ?? '']) ?>"><i class="fa-solid fa-circle-check me-2 text-success"></i>Confirm paid (issue voucher)</button></li>
            <?php if (($o['gateway_ref'] ?? '') !== ''): ?><li><?= a_form('order_op', ['id' => $o['id'], 'op' => 'recheck'], '', '') ?><button class="dropdown-item"><i class="fa-solid fa-rotate me-2"></i>Ask Sonic Pesa</button></form></li><?php endif; ?>
            <?php if (in_array($o['status'], ['pending', 'expired'], true)): ?><li><?= a_form('order_op', ['id' => $o['id'], 'op' => 'fail'], 'Mark as failed?', '') ?><button class="dropdown-item"><i class="fa-solid fa-xmark me-2"></i>Mark failed</button></form></li><?php endif; ?>
            <?php if ($o['status'] !== 'cancelled'): ?><li><?= a_form('order_op', ['id' => $o['id'], 'op' => 'cancel'], 'Cancel this payment?', '') ?><button class="dropdown-item"><i class="fa-solid fa-ban me-2"></i>Cancel</button></form></li><?php endif; ?>
          <?php else: ?>
            <li><?= a_form('order_op', ['id' => $o['id'], 'op' => 'reconnect'], '', '') ?><button class="dropdown-item"><i class="fa-solid fa-wifi me-2"></i>Reconnect customer</button></form></li>
          <?php endif; ?>
        </ul></div></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="9" class="p-4 text-center mut">No payments found.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

case 'order':
    $o = a_row("SELECT o.*, u.username, v.code, v.status vstatus FROM hs_orders o LEFT JOIN users u ON u.id=o.seller_id LEFT JOIN hs_vouchers v ON v.id=o.voucher_id WHERE o.id=?", 'i', a_int('id'));
    if (!$o) { echo '<div class="alert alert-warning">Payment not found.</div>'; break; }
    $ev = Payments::events((int)$o['id'], 60);
    $show = ['order_ref' => 'Reference', 'status' => 'Status', 'amount' => 'Amount', 'phone' => 'Phone', 'pkg_name' => 'Package', 'pkg_minutes' => 'Minutes', 'client_mac' => 'Device MAC', 'client_ip' => 'Device IP', 'ssid' => 'SSID',
        'gateway_ref' => 'Sonic Pesa order id', 'sp_transid' => 'Transaction id', 'sp_status' => 'Sonic Pesa status', 'sp_channel' => 'Channel', 'sp_event' => 'Last callback', 'sp_webhook_count' => 'Callbacks', 'sp_check_count' => 'Status checks',
        'sp_checked_at' => 'Last check', 'webhook_at' => 'Callback at', 'created_at' => 'Created', 'paid_at' => 'Paid at', 'confirmed_by' => 'Confirmed by (user id)', 'confirmed_at' => 'Confirmed at', 'reconnect_done' => 'Reconnect done', 'fulfill_error' => 'Voucher error', 'fulfill_attempts' => 'Voucher attempts', 'admin_note' => 'Note'];
    ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3"><h2 class="h5 mb-0 mono"><?= h($o['order_ref']) ?></h2><?= a_badge($o['status']) ?><span class="mut">• <?= a_userLink($o['seller_id'], $o['username']) ?> • <?= money($o['amount']) ?></span>
      <div class="ms-auto d-flex flex-wrap gap-2">
        <?php if ($o['status'] !== 'paid'): ?><button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#payModal" data-fill="<?= a_json(['id' => (int)$o['id'], 'ref' => $o['order_ref'], 'gateway_ref' => $o['gateway_ref'] ?? '']) ?>"><i class="fa-solid fa-circle-check me-1"></i>Confirm paid</button>
          <?php if (($o['gateway_ref'] ?? '') !== ''): ?><?= a_btn('order_op', ['id' => $o['id'], 'op' => 'recheck'], '<i class="fa-solid fa-rotate me-1"></i>Ask Sonic Pesa', 'btn-outline-primary') ?><?php endif; ?>
        <?php else: ?><?= a_btn('order_op', ['id' => $o['id'], 'op' => 'reconnect'], '<i class="fa-solid fa-wifi me-1"></i>Reconnect customer', 'btn-outline-primary') ?><?php endif; ?>
      </div></div>
    <div class="row g-3">
      <div class="col-lg-5"><div class="card mb-3"><div class="card-header">Details</div><div class="table-responsive"><table class="table table-sm"><tbody>
        <?php foreach ($show as $k => $l): if (!array_key_exists($k, $o)) continue; ?><tr><td class="ps-3 mut small"><?= h($l) ?></td><td class="pe-3 small<?= in_array($k, ['gateway_ref', 'sp_transid', 'client_mac', 'order_ref'], true) ? ' mono' : '' ?>"><?= $k === 'status' ? a_badge($o[$k]) : ($k === 'amount' ? money($o[$k]) : h((string)($o[$k] ?? '') !== '' ? $o[$k] : '—')) ?></td></tr><?php endforeach; ?>
        <tr><td class="ps-3 mut small">Voucher</td><td class="pe-3 mono small"><?= $o['code'] ? h($o['code']) . ' ' . a_badge($o['vstatus']) : '—' ?></td></tr>
      </tbody></table></div></div>
      <div class="card"><div class="card-header">Change status / note</div><div class="card-body">
        <?= a_form('order_op', ['id' => $o['id'], 'op' => 'set_status'], 'Change the status of this payment?', 'd-flex flex-wrap gap-2 mb-2') ?><select name="to" class="form-select form-select-sm" style="max-width:180px"><?= a_opts(['paid' => 'Paid (issue voucher)', 'pending' => 'Waiting', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'expired' => 'Expired'], (string)$o['status']) ?></select>
          <input name="note" class="form-control form-control-sm" style="max-width:240px" placeholder="Note (optional)"><button class="btn btn-sm btn-outline-primary">Set</button></form>
        <?= a_form('order_op', ['id' => $o['id'], 'op' => 'note'], '', 'd-flex gap-2') ?><input name="note" class="form-control form-control-sm" value="<?= h($o['admin_note'] ?? '') ?>" placeholder="Admin note"><button class="btn btn-sm btn-outline-secondary">Save note</button></form>
      </div></div></div>
      <div class="col-lg-7"><div class="card mb-3"><div class="card-header">Payment log (push, status checks, callbacks, voucher)</div><div class="table-responsive"><table class="table table-sm"><thead><tr><th class="ps-3">When</th><th>Source</th><th>HTTP</th><th>State</th><th>Message</th></tr></thead><tbody>
        <?php foreach ($ev as $e): ?><tr><td class="ps-3 small mut text-nowrap"><?= a_dt($e['created_at'], 'd M H:i:s') ?></td><td class="small"><?= h($e['source']) ?></td><td class="small"><?= (int)$e['http_code'] ?: '' ?></td><td><?= a_badge($e['state']) ?></td>
          <td class="small"><?= h($e['message']) ?><?php if (($e['body'] ?? '') !== ''): ?><details><summary class="mut">body</summary><pre class="raw"><?= h($e['body']) ?></pre></details><?php endif; ?></td></tr><?php endforeach;
        if (!$ev): ?><tr><td colspan="5" class="ps-3 mut">No log entries.</td></tr><?php endif; ?></tbody></table></div></div>
        <div class="card"><div class="card-header">Last Sonic Pesa answer</div><div class="card-body"><pre class="raw mb-0"><?= h(($o['gateway_response'] ?? '') !== '' ? $o['gateway_response'] : '—') ?></pre></div></div></div>
    </div>
    <?php break;

// ------------------------------------------------------------ TRANSACTIONS
case 'transactions':
    $ty = a_str('type', 12); $ts = a_str('status', 12); $sl = a_int('seller'); $q = a_str('q', 60); $from = a_str('from', 10); $to = a_str('to', 10); $mt = a_str('method', 20);
    $w = ['1=1']; $tp = ''; $pa = [];
    if (in_array($ty, ['purchase', 'deposit', 'withdrawal', 'commission', 'refund', 'adjustment'], true)) { $w[] = 't.type=?'; $tp .= 's'; $pa[] = $ty; }
    if (in_array($ts, ['pending', 'completed', 'failed', 'cancelled', 'refunded'], true)) { $w[] = 't.status=?'; $tp .= 's'; $pa[] = $ts; }
    if ($mt !== '') { $w[] = 't.payment_method=?'; $tp .= 's'; $pa[] = $mt; }
    if ($sl) { $w[] = '(t.seller_id=? OR t.user_id=?)'; $tp .= 'ii'; $pa[] = $sl; $pa[] = $sl; }
    if ($q !== '') { $w[] = '(t.transaction_ref LIKE ? OR t.payment_phone LIKE ? OR t.notes LIKE ?)'; $tp .= 'sss'; array_push($pa, a_like($q), a_like($q), a_like($q)); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $w[] = 't.created_at >= ?'; $tp .= 's'; $pa[] = $from . ' 00:00:00'; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $w[] = 't.created_at <= ?'; $tp .= 's'; $pa[] = $to . ' 23:59:59'; }
    $wh = implode(' AND ', $w);
    $byType = a_rows("SELECT t.type, COUNT(*) n, COALESCE(SUM(t.amount),0) s FROM transactions t WHERE $wh AND t.status='completed' GROUP BY t.type", $tp, ...$pa);
    $total = (int)a_val("SELECT COUNT(*) FROM transactions t WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 50);
    $list = a_rows("SELECT t.*, u.username FROM transactions t LEFT JOIN users u ON u.id=COALESCE(t.seller_id, t.user_id) WHERE $wh ORDER BY t.id DESC LIMIT $off, 50", $tp, ...$pa);
    $methods = array_column(a_rows("SELECT DISTINCT payment_method m FROM transactions ORDER BY m"), 'm', 'm');
    ?>
    <div class="d-flex flex-wrap gap-2 mb-3"><?php foreach ($byType as $b): ?><div class="card stat py-2 px-3"><div class="k"><?= h($b['type']) ?> (completed)</div><div class="fw-bold"><?= money($b['s']) ?> <span class="small mut fw-normal"><?= (int)$b['n'] ?></span></div></div><?php endforeach; ?></div>
    <form class="filters d-flex flex-wrap gap-2 mb-3" method="GET"><input type="hidden" name="p" value="transactions">
      <input name="q" class="form-control form-control-sm" placeholder="Ref, phone, note" value="<?= h($q) ?>">
      <select name="type" class="form-select form-select-sm"><?= a_opts(['purchase' => 'Purchase', 'commission' => 'Commission', 'withdrawal' => 'Withdrawal', 'adjustment' => 'Adjustment', 'refund' => 'Refund', 'deposit' => 'Deposit'], $ty, 'Any type') ?></select>
      <select name="status" class="form-select form-select-sm"><?= a_opts(['completed' => 'Completed', 'pending' => 'Pending', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'], $ts, 'Any status') ?></select>
      <select name="method" class="form-select form-select-sm"><?= a_opts($methods, $mt, 'Any method') ?></select>
      <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select>
      <input type="date" name="from" class="form-control form-control-sm" value="<?= h($from) ?>"><input type="date" name="to" class="form-control form-control-sm" value="<?= h($to) ?>">
      <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'transactions'])) ?>"><i class="fa-solid fa-file-csv"></i></a></form>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Reference</th><th>Seller</th><th>Type</th><th>Method</th><th>Amount</th><th>Status</th><th>Phone</th><th>Note</th><th class="pe-3">Date</th></tr></thead><tbody>
    <?php foreach ($list as $t): ?><tr><td class="ps-3 mono small"><?= h($t['transaction_ref']) ?></td><td><?= a_userLink($t['seller_id'] ?: $t['user_id'], $t['username']) ?></td><td><?= h($t['type']) ?></td><td class="small"><?= h($t['payment_method']) ?></td>
      <td class="<?= (float)$t['amount'] < 0 ? 'text-danger' : '' ?>"><b><?= money($t['amount']) ?></b></td><td><?= a_badge($t['status']) ?></td><td class="mono small"><?= h($t['payment_phone']) ?></td><td class="small mut text-truncate" style="max-width:260px" title="<?= h($t['notes']) ?>"><?= h($t['notes']) ?></td><td class="small mut pe-3 text-nowrap"><?= a_dt($t['created_at']) ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="9" class="p-4 text-center mut">No transactions.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ WITHDRAWALS
case 'restore_aps':   // v1.26 — access points deleted by mistake (index.php v9.36)
    if (!class_exists('DeviceRestore')) { echo '<div class="alert alert-warning">Restoring access points needs index.php v9.36 or newer.</div>'; break; }
    $raTrash = DeviceRestore::trash();
    $raScan = json_decode(getSetting('ap_restore_scan', ''), true);
    $raScan = is_array($raScan) ? $raScan : ['at' => 0, 'rows' => [], 'errors' => []];
    $raSellers = a_rows("SELECT id, username, full_name FROM users WHERE user_type<>'admin' AND status<>'deleted' ORDER BY username LIMIT 3000");
    ?>
    <div class="alert alert-info small"><i class="fa-solid fa-shield-halved me-1"></i>Sellers cannot delete access points (index.php v9.36). When an administrator deletes one, a full copy is kept here.
      <b>Restore</b> brings it back with the same number, hotspot key and RADIUS passwords, so Omada keeps working and its vouchers, sessions, payments and earnings are linked again.</div>
    <div class="card mb-3"><div class="card-header d-flex align-items-center"><i class="fa-solid fa-trash-arrow-up me-2"></i>Deleted access points <span class="badge text-bg-secondary ms-2"><?= count($raTrash) ?></span></div>
      <?php if ($raTrash): ?><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Access point</th><th>MAC</th><th>Seller</th><th>Deleted</th><th></th></tr></thead><tbody>
      <?php foreach ($raTrash as $t): ?><tr>
        <td><b><?= h($t['device_name']) ?></b><div class="small mut">#<?= (int)$t['device_id'] ?></div></td>
        <td class="mono small"><?= h($t['ap_mac']) ?></td>
        <td><?= h($t['username'] ?? ('#' . $t['user_id'])) ?></td>
        <td class="small"><?= h(a_dt($t['deleted_at'])) ?><div class="mut">by <?= h($t['deleted_by_name'] ?? '—') ?></div></td>
        <td class="text-end"><?php if ($t['mac_now_id']): ?><span class="badge text-bg-warning">MAC used by #<?= (int)$t['mac_now_id'] ?></span>
          <?php else: ?><?= a_form('ap_restore_trash', ['tid' => (int)$t['id']], 'Restore ' . $t['device_name'] . '?') ?><button class="btn btn-sm btn-success"><i class="fa-solid fa-rotate-left me-1"></i>Restore</button></form><?php endif; ?></td>
      </tr><?php endforeach; ?></tbody></table></div>
      <?php else: ?><div class="card-body small mut">Nothing deleted since index.php v9.36. For access points deleted earlier, use the Omada scan below.</div><?php endif; ?>
    </div>
    <div class="card"><div class="card-header d-flex align-items-center flex-wrap gap-2"><i class="fa-solid fa-cloud me-2"></i>Live in Omada, missing in the system
        <span class="small mut"><?= $raScan['at'] ? 'scanned ' . h(a_dt(date('Y-m-d H:i:s', (int)$raScan['at']))) : 'not scanned yet' ?></span>
        <span class="ms-auto"><?= a_form('ap_scan', [], '', 'd-inline') ?><button class="btn btn-sm btn-primary" onclick="this.disabled=true;this.innerHTML='<span class=\'spinner-border spinner-border-sm me-1\'></span>Scanning Omada…';this.form.submit()"><i class="fa-solid fa-magnifying-glass me-1"></i>Scan Omada now</button></form></span></div>
      <div class="card-body small mut pb-0">Every Omada controller with Open API keys is checked: each site, each access point. An access point that is in Omada but not here can be re-created for its seller —
        the seller is guessed from its customers' old sessions (then its old vouchers, sessions and payments come back too). Omada then gets new RADIUS passwords automatically.</div>
      <?php foreach ((array)$raScan['errors'] as $er): ?><div class="alert alert-warning small m-3 mb-0"><?= h($er) ?></div><?php endforeach; ?>
      <?php if ($raScan['rows']): ?><div class="table-responsive mt-2"><table class="table table-sm align-middle mb-0"><thead><tr><th>Omada access point</th><th>Site</th><th>Status</th><th>Seller</th><th></th></tr></thead><tbody>
      <?php foreach ($raScan['rows'] as $r): ?><tr>
        <td><b><?= h($r['name'] ?: 'AP') ?></b><div class="small mono mut"><?= h($r['mac']) ?> • <?= h($r['model']) ?></div></td>
        <td class="small"><?= h($r['site_name']) ?><div class="mut"><?= h($r['ctrl_name']) ?></div></td>
        <td class="small"><span class="badge text-bg-<?= $r['status'] === 'connected' ? 'success' : 'secondary' ?>"><?= h($r['status'] ?: '—') ?></span><?= $r['clients'] ? ' <span class="mut">' . (int)$r['clients'] . ' clients</span>' : '' ?></td>
        <td colspan="2"><?= a_form('ap_restore_omada', ['ctrl' => (int)$r['ctrl'], 'site' => $r['site'], 'mac' => $r['mac']], 'Restore ' . ($r['name'] ?: $r['mac']) . ' for the chosen seller?', 'd-flex gap-2 align-items-center') ?>
          <select name="seller_id" class="form-select form-select-sm" style="max-width:240px" required><option value="">— choose seller —</option>
            <?php foreach ($raSellers as $sl): ?><option value="<?= (int)$sl['id'] ?>" <?= (int)$r['seller'] === (int)$sl['id'] ? 'selected' : '' ?>><?= h($sl['username'] . ($sl['full_name'] ? ' — ' . $sl['full_name'] : '')) ?></option><?php endforeach; ?></select>
          <button class="btn btn-sm btn-success text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i>Restore</button></form>
          <?php if ($r['why'] !== ''): ?><div class="small mut mt-1">Seller from: <?= h($r['why']) ?><?= $r['old_id'] ? ' • old #' . (int)$r['old_id'] : '' ?></div><?php endif; ?></td>
      </tr><?php endforeach; ?></tbody></table></div>
      <?php elseif ($raScan['at']): ?><div class="card-body small text-success"><i class="fa-solid fa-circle-check me-1"></i>Every access point in Omada is in the system.</div><?php endif; ?>
    </div>
    <?php break;

case 'freevouchers':   // v1.22 — administrator free vouchers (index.php v9.25)
    if (!class_exists('AdminVouchers')) { echo '<div class="alert alert-warning">Admin free vouchers need index.php v9.25 or newer.</div>'; break; }
    $avSel = (int)($_GET['seller'] ?? 0);
    $avQ = a_str('q', 60);
    $avRows = AdminVouchers::rows($avSel, $avQ);
    $avNew = $_SESSION['av_new'] ?? []; unset($_SESSION['av_new']);
    $avSellers = AdminVouchers::sellers();
    ?>
    <?php if ($avNew): ?><div class="alert alert-success"><b>New free vouchers — copy them now:</b>
      <div class="d-flex flex-wrap gap-2 mt-2"><?php foreach ($avNew as $c): ?><span class="badge text-bg-light mono fs-6 px-3 py-2"><?= h($c) ?></span><?php endforeach; ?></div></div><?php endif; ?>
    <div class="row g-3">
      <div class="col-lg-5"><div class="card"><div class="card-header"><i class="fa-solid fa-ticket-simple me-2"></i>Make free vouchers</div><div class="card-body">
        <div class="small mut mb-3">Up to 3 months, only on the chosen seller's access points. Hidden from that seller (vouchers, sessions, live counts, reports), price 0 — never in the seller's earnings or commission. The time runs from the first use.</div>
        <?= a_form('av_create', [], '', 'row g-2') ?>
          <div class="col-12"><label class="form-label small">Seller</label><select name="seller_id" class="form-select form-select-sm" required><option value="">— choose —</option>
            <?php foreach ($avSellers as $sl): ?><option value="<?= (int)$sl['id'] ?>" <?= $avSel === (int)$sl['id'] ? 'selected' : '' ?>><?= h($sl['username'] . ($sl['full_name'] ? ' — ' . $sl['full_name'] : '')) ?></option><?php endforeach; ?></select></div>
          <div class="col-4"><label class="form-label small">Days (1–90)</label><input name="days" type="number" min="1" max="90" value="30" class="form-control form-control-sm" required></div>
          <div class="col-4"><label class="form-label small">How many</label><input name="qty" type="number" min="1" max="50" value="1" class="form-control form-control-sm"></div>
          <div class="col-4"><label class="form-label small">Devices each</label><input name="max_devices" type="number" min="1" max="10" value="1" class="form-control form-control-sm"></div>
          <div class="col-4"><label class="form-label small">Down Mbps (0 = normal)</label><input name="speed_down" type="number" min="0" max="1000" step="0.5" value="0" class="form-control form-control-sm"></div>
          <div class="col-4"><label class="form-label small">Up Mbps (0 = normal)</label><input name="speed_up" type="number" min="0" max="1000" step="0.5" value="0" class="form-control form-control-sm"></div>
          <div class="col-4"><label class="form-label small">Data GB (0 = no limit)</label><input name="data_gb" type="number" min="0" max="10000" value="0" class="form-control form-control-sm"></div>
          <div class="col-8"><label class="form-label small">Note</label><input name="note" maxlength="120" class="form-control form-control-sm" placeholder="Seller's office PC"></div>
          <div class="col-4"><label class="form-label small">Unused expires (days)</label><input name="unused_days" type="number" min="1" max="90" value="90" class="form-control form-control-sm"></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Make vouchers</button></div>
        </form></div></div></div>
      <div class="col-lg-7"><div class="card"><div class="card-header d-flex flex-wrap gap-2 align-items-center"><span>Free vouchers (<?= count($avRows) ?>)</span>
        <form method="GET" class="ms-auto d-flex gap-1"><input type="hidden" name="p" value="freevouchers">
          <select name="seller" class="form-select form-select-sm" onchange="this.form.submit()"><option value="0">All sellers</option><?php foreach ($avSellers as $sl): ?><option value="<?= (int)$sl['id'] ?>" <?= $avSel === (int)$sl['id'] ? 'selected' : '' ?>><?= h($sl['username']) ?></option><?php endforeach; ?></select>
          <input name="q" value="<?= h($avQ) ?>" class="form-control form-control-sm" placeholder="Code / note" style="max-width:140px"></form></div>
        <div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><th class="ps-3">Code</th><th>Seller</th><th>Time</th><th>State</th><th></th></tr></thead><tbody>
        <?php foreach ($avRows as $r): $rem = in_array($r['status'], ['sold', 'active'], true) ? Vouchers::remainingSeconds($r) : 0; ?>
          <tr><td class="ps-3 mono"><b><?= h($r['code']) ?></b><?= $r['admin_note'] ? '<div class="small mut" style="font-family:inherit">' . h($r['admin_note']) . '</div>' : '' ?></td>
            <td class="small"><?= h($r['seller']) ?></td>
            <td class="small"><?= round((int)$r['duration_minutes'] / 1440) ?> days<?= (float)$r['speed_down_mbps'] > 0 ? ' • ' . (float)$r['speed_down_mbps'] . '/' . (float)$r['speed_up_mbps'] . ' Mbps' : '' ?><?= (int)$r['data_limit_mb'] > 0 ? ' • ' . round((int)$r['data_limit_mb'] / 1024) . ' GB' : '' ?>
              <div class="mut"><?= $r['first_used_at'] ? 'left: ' . h(fmtSecs($rem)) : 'not used yet' ?></div></td>
            <td><?= (int)$r['online'] > 0 ? '<span class="badge text-bg-success">online</span> ' : '' ?><?= a_badge((string)$r['status']) ?></td>
            <td class="text-end pe-3 text-nowrap"><?= a_btn('av_extend', ['id' => (int)$r['id'], 'days' => 7], '+7d', 'btn-outline-primary') ?>
              <?= in_array($r['status'], ['sold', 'active', 'available'], true) ? a_btn('av_cancel', ['id' => (int)$r['id']], '<i class="fa-solid fa-ban"></i>', 'btn-outline-danger', 'Stop this voucher? Its phones are logged out.') : '' ?></td></tr>
        <?php endforeach; if (!$avRows): ?><tr><td colspan="5" class="p-4 text-center mut">No free voucher yet.</td></tr><?php endif; ?>
        </tbody></table></div></div></div>
    </div>
    <?php
    break;

case 'tv':   // v1.21 — TV devices (index.php v9.24)
    if (!class_exists('Tv')) { echo '<div class="alert alert-warning">TV connection needs index.php v9.24 or newer.</div>'; break; }
    $tvRows = Tv::rows(0, 500);
    ?>
    <?php if (!Tv::on()): ?><div class="alert alert-warning small">TV connection is switched off — turn it on in <a href="<?= h(a_url(['p' => 'settings'])) ?>">Settings</a>.</div><?php endif; ?>
    <div class="row g-3">
      <div class="col-lg-5"><div class="card"><div class="card-header"><i class="fa-solid fa-tv me-2"></i>Link a TV to a voucher</div><div class="card-body">
        <?= a_form('tv_add', [], '', 'row g-2') ?>
          <div class="col-12"><label class="form-label small">TV MAC address</label><input name="mac" class="form-control mono" placeholder="AA:BB:CC:DD:EE:FF" required maxlength="17"></div>
          <div class="col-7"><label class="form-label small">Voucher code</label><input name="code" class="form-control mono" required maxlength="20"></div>
          <div class="col-5"><label class="form-label small">Name</label><input name="name" class="form-control" maxlength="40" placeholder="Bar TV"></div>
          <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="move" value="1" id="tvMv"><label class="form-check-label small" for="tvMv">Move the voucher to the TV (log out its other device)</label></div></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Link TV</button></div>
        </form></div></div></div>
      <div class="col-lg-7"><div class="card"><div class="card-header"><i class="fa-solid fa-circle-info me-2"></i>TV login on the access points</div><div class="card-body small">
        <?php foreach (Tv::help() as [$hT, $hX]): ?><div class="mb-2"><b><?= h($hT) ?>:</b> <?= h($hX) ?></div><?php endforeach; ?>
      </div></div></div>
      <div class="col-12"><div class="card"><div class="card-header">TV devices (<?= count($tvRows) ?>)</div>
        <div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><th class="ps-3">TV</th><th>Voucher</th><th>Seller</th><th>State</th><th>Last login</th><th></th></tr></thead><tbody>
        <?php foreach ($tvRows as $r): ?>
          <tr><td class="ps-3"><b><?= h($r['name'] ?: 'TV') ?></b><div class="mono small mut"><?= h(dashMac((string)$r['mac'])) ?></div></td>
            <td class="mono"><?= h($r['code']) ?><div class="small mut" style="font-family:inherit"><?= h((string)($r['package_name'] ?? '')) ?> • <?= h($r['source']) ?></div></td>
            <td class="small"><?= h((string)($r['seller'] ?? '')) ?></td>
            <td><?= (int)$r['online'] > 0 ? '<span class="badge text-bg-success">online</span>' : '<span class="badge text-bg-secondary">offline</span>' ?> <?= a_badge((string)$r['v_status']) ?></td>
            <td class="small mut text-nowrap"><?= $r['last_login_at'] ? a_dt($r['last_login_at']) . ' (' . (int)$r['logins'] . '×)' : '—' ?></td>
            <td class="text-end pe-3 text-nowrap"><?= (int)$r['online'] === 0 && method_exists('Tv', 'omadaLogin') ? a_btn('tv_go', ['id' => (int)$r['id']], '<i class="fa-solid fa-wifi"></i>', 'btn-outline-success') : '' ?> <?= a_btn('tv_remove', ['id' => (int)$r['id']], '<i class="fa-solid fa-trash"></i>', 'btn-outline-danger', 'Remove this TV? It is logged out.') ?></td></tr>
        <?php endforeach; if (!$tvRows): ?><tr><td colspan="6" class="p-4 text-center mut">No TV linked yet.</td></tr><?php endif; ?>
        </tbody></table></div></div></div>
    </div>
    <?php
    break;

case 'loadbalance':
    a_lbSchema();
    foreach (a_rows("SELECT * FROM hs_balance_loads WHERE status='pending' AND created_at > DATE_SUB(NOW(), INTERVAL 2 DAY) ORDER BY id DESC LIMIT 5") as $lbp) a_lbCheck($lbp);   // pending loads are confirmed whenever this page opens
    $lbTot = a_row("SELECT COALESCE(SUM(CASE WHEN status='paid' THEN amount END),0) paid, COALESCE(SUM(CASE WHEN status='paid' AND (paid_at >= CURDATE() AND paid_at < CURDATE() + INTERVAL 1 DAY) THEN amount END),0) today,
                           COALESCE(SUM(CASE WHEN status='pending' THEN amount END),0) waiting FROM hs_balance_loads") ?: ['paid' => 0, 'today' => 0, 'waiting' => 0];
    // what the payouts to sellers take out of Sonic Pesa: the net paid to the seller + Sonic Pesa's own fee (= the amount sent to Sonic Pesa)
    $lbOut = a_row("SELECT COALESCE(SUM(CASE WHEN status IN ('processing','completed') THEN net_amount+sonic_pesa_fee END),0) sent,
                           COALESCE(SUM(CASE WHEN status IN ('pending','processing') THEN net_amount+sonic_pesa_fee END),0) open_amt,
                           COALESCE(SUM(CASE WHEN status='pending' THEN 1 END),0) n_pending
                    FROM withdrawals") ?: ['sent' => 0, 'open_amt' => 0, 'n_pending' => 0];
    $lbList = a_rows("SELECT l.*, u.username FROM hs_balance_loads l LEFT JOIN users u ON u.id=l.admin_id ORDER BY l.id DESC LIMIT 30");
    $lbMe = a_row("SELECT phone FROM users WHERE id=?", 'i', (int)($_SESSION['user_id'] ?? 0));
    $lbSuggest = max(0, (int)ceil((float)$lbOut['open_amt'] / 1000) * 1000);
    ?>
    <div class="row g-3 mb-3">
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Loaded by you (all time)</div><div class="v text-success"><?= money($lbTot['paid']) ?></div><div class="s">today <?= money($lbTot['today']) ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Waiting for the PIN</div><div class="v text-warning"><?= money($lbTot['waiting']) ?></div><div class="s">not confirmed yet</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Sellers waiting to be paid</div><div class="v text-danger"><?= money($lbOut['open_amt']) ?></div><div class="s"><?= (int)$lbOut['n_pending'] ?> new request(s) • pending + processing</div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><div class="k">Paid out to sellers so far</div><div class="v"><?= money($lbOut['sent']) ?></div><div class="s">sent to Sonic Pesa (processing + completed)</div></div></div>
    </div>
    <div class="row g-3">
      <div class="col-lg-5"><div class="card"><div class="card-header"><i class="fa-solid fa-wallet me-2"></i>Load the Sonic Pesa account</div><div class="card-body">
        <div class="small mut mb-3">Withdrawals of sellers are paid <b>from your Sonic Pesa account</b>. When it runs low, pay money into it here: Sonic Pesa sends a USSD request to the mobile-money number below — enter your PIN and the amount is added to the Sonic Pesa balance (the same way a customer pays). Check the real balance in your Sonic Pesa dashboard.</div>
        <?php if (!Payments::sonicConfigured()): ?><div class="alert alert-danger small">Sonic Pesa is not set up — <a href="<?= h(a_url(['p' => 'settings'])) ?>">save the API key in Settings</a>.</div><?php endif; ?>
        <?= a_form('lb_start', [], 'Send a USSD payment request for this amount now?', 'row g-2') ?>
          <div class="col-12"><label class="form-label small">Amount to load (<?= h(CURRENCY) ?>)</label><input name="amount" type="number" min="1000" max="20000000" step="1000" class="form-control" value="<?= $lbSuggest >= 1000 ? $lbSuggest : '' ?>" placeholder="e.g. 500000" required>
            <?php if ($lbSuggest >= 1000): ?><div class="form-text">Suggested: what the sellers are waiting for (<?= money($lbOut['open_amt']) ?>).</div><?php endif; ?></div>
          <div class="col-12"><label class="form-label small">Pay from this mobile-money number</label><input name="phone" class="form-control mono" value="<?= h($lbMe['phone'] ?? '') ?>" placeholder="07XXXXXXXX" required></div>
          <div class="col-12"><button class="btn btn-primary"<?= Payments::sonicConfigured() ? '' : ' disabled' ?>><i class="fa-solid fa-mobile-screen-button me-1"></i>Send USSD request</button></div>
        </form>
      </div></div></div>
      <div class="col-lg-7"><div class="card"><div class="card-header d-flex align-items-center"><span><i class="fa-solid fa-clock-rotate-left me-2"></i>Loads</span>
        <span class="ms-auto"><?= a_btn('lb_check', [], '<i class="fa-solid fa-rotate me-1"></i>Check', 'btn-outline-primary') ?></span></div>
        <div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><th class="ps-3">Ref</th><th>Amount</th><th>Paid from</th><th>Status</th><th>When</th></tr></thead><tbody>
        <?php foreach ($lbList as $l): ?>
          <tr><td class="ps-3 mono small"><?= h($l['order_ref']) ?><?= $l['sp_transid'] ? '<div class="mut">' . h($l['sp_transid']) . '</div>' : '' ?></td><td><b><?= money($l['amount']) ?></b><?= $l['note'] ? '<div class="small text-danger">' . h($l['note']) . '</div>' : '' ?></td>
            <td class="small mono"><?= h($l['phone']) ?><div class="mut" style="font-family:inherit"><?= h($l['username'] ?? '') ?></div></td>
            <td><?= a_badge($l['status']) ?><?php if ($l['status'] === 'pending'): ?><div class="mt-1"><?= a_btn('lb_check', ['id' => (int)$l['id']], 'Check', 'btn-outline-secondary py-0') ?></div><?php endif; ?></td>
            <td class="small mut text-nowrap"><?= a_dt($l['created_at']) ?><?= $l['paid_at'] ? '<div>paid ' . a_dt($l['paid_at']) . '</div>' : '' ?></td></tr>
        <?php endforeach; if (!$lbList): ?><tr><td colspan="5" class="p-4 text-center mut">No load yet.</td></tr><?php endif; ?>
        </tbody></table></div></div></div>
    </div>
    <?php
    break;

case 'withdrawals':
    $ws = a_str('status', 12); $sl = a_int('seller');
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($ws === 'open') $w[] = "w.status IN ('pending','processing')"; elseif (in_array($ws, ['pending', 'processing', 'completed', 'rejected'], true)) { $w[] = 'w.status=?'; $tp .= 's'; $pa[] = $ws; }
    if ($sl) { $w[] = 'w.user_id=?'; $tp .= 'i'; $pa[] = $sl; }
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM withdrawals w WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 40);
    $list = a_rows("SELECT w.*, u.username, u.full_name FROM withdrawals w LEFT JOIN users u ON u.id=w.user_id WHERE $wh ORDER BY w.id DESC LIMIT $off, 40", $tp, ...$pa);
    $agg = []; foreach (a_rows("SELECT status, COUNT(*) n, COALESCE(SUM(amount),0) s FROM withdrawals GROUP BY status") as $r) $agg[$r['status']] = $r;
    ?>
    <div class="row g-3 mb-3"><?php foreach (['pending' => 'warning', 'processing' => 'info', 'completed' => 'success', 'rejected' => 'danger'] as $k => $c): ?>
      <div class="col-6 col-lg-3"><a class="text-reset text-decoration-none" href="<?= h(a_url(['p' => 'withdrawals', 'status' => $k])) ?>"><div class="card stat"><div class="k"><?= ucfirst($k) ?></div><div class="v text-<?= $c ?>"><?= money($agg[$k]['s'] ?? 0) ?></div><div class="s"><?= (int)($agg[$k]['n'] ?? 0) ?> request(s)</div></div></a></div><?php endforeach; ?></div>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
      <form class="filters d-flex flex-wrap gap-2" method="GET"><input type="hidden" name="p" value="withdrawals"><select name="status" class="form-select form-select-sm"><?= a_opts(['open' => 'Needs action (pending + processing)', 'pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed', 'rejected' => 'Rejected'], $ws, 'All') ?></select>
        <select name="seller" class="form-select form-select-sm"><?= a_sellerOptions($sl) ?></select><button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form>
      <div class="ms-auto d-flex gap-2"><?= a_btn('wd_reconcile', [], '<i class="fa-solid fa-rotate me-1"></i>Check payouts with Sonic Pesa', 'btn-outline-primary') ?><a class="btn btn-sm btn-outline-secondary" href="<?= h(a_url(['export' => 'withdrawals'])) ?>"><i class="fa-solid fa-file-csv"></i></a></div></div>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">#</th><th>Seller</th><th>Amount</th><th>Fees</th><th>Net to send</th><th>To</th><th>Status</th><th>Sonic Pesa</th><th>Date</th><th class="text-end pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $w): $open = in_array($w['status'], ['pending', 'processing'], true); ?>
      <tr><td class="ps-3 mono">WD<?= (int)$w['id'] ?></td><td><?= a_userLink($w['user_id'], $w['username']) ?><div class="small mut"><?= h($w['full_name']) ?></div></td><td><b><?= money($w['amount']) ?></b></td><td class="small"><?= money($w['fee']) ?></td><td><?= money($w['net_amount']) ?></td>
        <td class="small"><?= h($w['method']) ?><div class="mono"><?= h($w['account_number']) ?></div><div class="mut"><?= h($w['account_name']) ?></div></td><td><?= a_badge($w['status']) ?></td>
        <td class="small mono"><?= h($w['sonic_pesa_withdrawal_id'] ?: '—') ?><?= $w['admin_notes'] ? '<div class="mut text-wrap" style="max-width:220px;font-family:inherit">' . h($w['admin_notes']) . '</div>' : '' ?></td>
        <td class="small mut text-nowrap"><?= a_dt($w['created_at']) ?><?= $w['processed_at'] ? '<div>done ' . a_dt($w['processed_at']) . '</div>' : '' ?></td>
        <td class="text-end pe-3 text-nowrap"><?php if ($open): ?><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#wdModal" data-fill="<?= a_json(['id' => (int)$w['id'], 'ref' => 'WD' . $w['id'] . ' • ' . $w['username'] . ' • ' . money($w['amount']), 'op' => $w['status'] === 'pending' ? 'payout' : 'complete']) ?>">Handle</button><?php endif; ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="10" class="p-4 text-center mut">No withdrawals.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <div class="modal fade" id="wdModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><?= a_form('wd_op', ['id' => 0], 'Apply this to the withdrawal?', '') ?>
      <div class="modal-header"><h5 class="modal-title">Withdrawal <span data-show="ref" class="mono small"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="form-check mb-2"><input class="form-check-input" type="radio" name="op" value="payout" id="wo1" required><label class="form-check-label" for="wo1"><b>Send with Sonic Pesa</b> <span class="small mut">(pending only — pays the net amount automatically)</span></label></div>
        <div class="form-check mb-2"><input class="form-check-input" type="radio" name="op" value="complete" id="wo2"><label class="form-check-label" for="wo2"><b>Mark as paid</b> <span class="small mut">(you paid it by hand)</span></label></div>
        <div class="form-check mb-2"><input class="form-check-input" type="radio" name="op" value="reject" id="wo3"><label class="form-check-label" for="wo3"><b class="text-danger">Reject &amp; refund</b> <span class="small mut">(amount returns to the seller's balance — never for a payout Sonic Pesa already sent)</span></label></div>
        <div class="form-check mb-3"><input class="form-check-input" type="radio" name="op" value="note" id="wo4"><label class="form-check-label" for="wo4">Only save the note</label></div>
        <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="Note (shown to the seller when rejected)"></textarea>
      </div><div class="modal-footer"><button class="btn btn-primary">Apply</button></div></form></div></div></div>
    <?php break;

// ------------------------------------------------------------ NOTIFICATIONS
case 'notifications':
    $total = (int)a_val("SELECT COUNT(*) FROM notifications");
    [$off, $pager] = a_pager($total, 50);
    $list = a_rows("SELECT n.*, u.username FROM notifications n LEFT JOIN users u ON u.id=n.user_id ORDER BY n.id DESC LIMIT $off, 50");
    ?>
    <div class="row g-3">
      <div class="col-lg-5"><div class="card"><div class="card-header"><i class="fa-solid fa-bullhorn me-2"></i>Send a notification</div><div class="card-body">
        <?= a_form('notif_broadcast', [], 'Send this notification?', '') ?>
          <label class="form-label small">To</label><select name="to" class="form-select form-select-sm mb-2" onchange="document.getElementById('nUser').classList.toggle('d-none',this.value!=='user')"><?= a_opts(['sellers' => 'All active sellers', 'all' => 'Everybody (all active users)', 'admins' => 'Administrators', 'customers' => 'Customer accounts', 'user' => 'One user…']) ?></select>
          <select name="user_id" id="nUser" class="form-select form-select-sm mb-2 d-none"><?php foreach (a_rows("SELECT id, username, full_name FROM users ORDER BY username") as $u): ?><option value="<?= (int)$u['id'] ?>"><?= h($u['username'] . ' — ' . $u['full_name']) ?></option><?php endforeach; ?></select>
          <label class="form-label small">Type</label><select name="type" class="form-select form-select-sm mb-2"><?= a_opts(['info' => 'Info', 'success' => 'Success', 'warning' => 'Warning', 'error' => 'Error', 'payment' => 'Payment']) ?></select>
          <label class="form-label small">Title</label><input name="title" class="form-control form-control-sm mb-2" maxlength="200" required>
          <label class="form-label small">Message</label><textarea name="message" class="form-control form-control-sm mb-2" rows="4" maxlength="2000" required></textarea>
          <button class="btn btn-primary btn-sm"><i class="fa-solid fa-paper-plane me-1"></i>Send</button></form>
        <div class="small mut mt-2">Users see it under the bell on the website.</div></div></div></div>
      <div class="col-lg-7"><div class="card"><div class="card-header d-flex"><span>Sent notifications</span><span class="ms-auto"><?= a_btn('notif_purge', [], 'Delete read ones older than 30 days', 'btn-outline-secondary btn-xs', 'Delete old read notifications?') ?></span></div><div class="table-responsive"><table class="table table-sm table-hover"><tbody>
        <?php foreach ($list as $n): ?><tr><td class="ps-3"><b><?= h($n['title']) ?></b> <?= a_badge($n['type']) ?><div class="small mut"><?= h(mb_substr((string)$n['message'], 0, 160)) ?></div></td><td class="small"><?= a_userLink($n['user_id'], $n['username']) ?><div class="mut"><?= (int)$n['is_read'] ? 'read' : 'unread' ?></div></td><td class="small mut text-nowrap"><?= a_dt($n['created_at']) ?></td>
          <td class="pe-3"><?= a_btn('notif_delete', ['id' => $n['id']], '<i class="fa-solid fa-trash"></i>', 'btn-outline-danger btn-xs') ?></td></tr><?php endforeach; ?></tbody></table></div></div><?= $pager ?></div>
    </div>
    <?php break;

// ------------------------------------------------------------ LOGS
case 'logs':
    $tab = a_str('tab', 12) ?: 'activity'; $q = a_str('q', 60); $L = a_like($q);
    $tabs = ['activity' => 'Activity', 'admin' => 'Admin actions', 'radius' => 'RADIUS', 'payments' => 'Payment events', 'dae' => 'Disconnect queue', 'provision' => 'Access point setup', 'jobs' => 'Omada relay jobs', 'errors' => 'Server errors'];
    ?>
    <ul class="nav nav-pills mb-3 flex-wrap"><?php foreach ($tabs as $k => $l): ?><li class="nav-item"><a class="nav-link<?= $tab === $k ? ' active' : '' ?>" href="<?= h(a_url(['p' => 'logs', 'tab' => $k])) ?>"><?= h($l) ?></a></li><?php endforeach; ?></ul>
    <?php if ($tab !== 'errors'): ?><form class="filters d-flex gap-2 mb-3" method="GET"><input type="hidden" name="p" value="logs"><input type="hidden" name="tab" value="<?= h($tab) ?>"><input name="q" class="form-control form-control-sm" placeholder="Search" value="<?= h($q) ?>"><button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-filter"></i></button></form><?php endif; ?>
    <div class="card"><div class="table-responsive">
    <?php
    if ($tab === 'activity' || $tab === 'admin') {
        $wh = $tab === 'admin' ? "a.action LIKE 'adm\\_%'" : '1=1'; $tp = ''; $pa = [];
        if ($q !== '') { $wh .= ' AND (a.action LIKE ? OR a.description LIKE ? OR u.username LIKE ? OR a.ip_address LIKE ?)'; $tp = 'ssss'; $pa = [$L, $L, $L, $L]; }
        [$off, $pager] = a_pager((int)a_val("SELECT COUNT(*) FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE $wh", $tp, ...$pa), 50);
        echo '<table class="table table-sm table-hover"><thead><tr><th class="ps-3">When</th><th>User</th><th>Action</th><th>Details</th><th class="pe-3">IP</th></tr></thead><tbody>';
        foreach (a_rows("SELECT a.*, u.username FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE $wh ORDER BY a.id DESC LIMIT $off, 50", $tp, ...$pa) as $a)
            echo '<tr><td class="ps-3 small mut text-nowrap">' . a_dt($a['created_at'], 'd M H:i:s') . '</td><td>' . a_userLink($a['user_id'], $a['username']) . '</td><td><span class="badge text-bg-secondary">' . h($a['action']) . '</span></td><td class="small">' . h($a['description']) . '</td><td class="small mono pe-3">' . h($a['ip_address']) . '</td></tr>';
    } elseif ($tab === 'radius') {
        $wh = '1=1'; $tp = ''; $pa = [];
        if ($q !== '') { $m = normMac($q); $wh = '(r.username LIKE ? OR r.mac LIKE ? OR r.ap_mac LIKE ? OR r.nas_id LIKE ? OR r.message LIKE ? OR r.result LIKE ? OR r.src_ip LIKE ?)'; $tp = 'sssssss'; $pa = [$L, $m !== '' ? $m : $L, $m !== '' ? $m : $L, $L, $L, $L, $L]; }
        [$off, $pager] = a_pager((int)a_val("SELECT COUNT(*) FROM hs_radius_log r WHERE $wh", $tp, ...$pa), 50);
        echo '<table class="table table-sm table-hover"><thead><tr><th class="ps-3">When</th><th>Kind</th><th>Result</th><th>User</th><th>Device</th><th>AP / NAS</th><th class="pe-3">Message</th></tr></thead><tbody>';
        foreach (a_rows("SELECT r.* FROM hs_radius_log r WHERE $wh ORDER BY r.id DESC LIMIT $off, 50", $tp, ...$pa) as $r)
            echo '<tr><td class="ps-3 small mut text-nowrap">' . a_dt($r['created_at'], 'd M H:i:s') . '</td><td class="small">' . h($r['kind']) . '</td><td>' . a_badge($r['result']) . '</td><td class="mono small">' . h($r['username']) . '</td><td class="mono small">' . h($r['mac']) . '</td><td class="mono small">' . h($r['ap_mac']) . '<div class="mut">' . h($r['nas_id']) . ' ' . h($r['src_ip'] ?? '') . '</div></td><td class="small pe-3">' . h($r['message']) . '</td></tr>';
    } elseif ($tab === 'payments') {
        $wh = '1=1'; $tp = ''; $pa = [];
        if ($q !== '') { $wh = '(e.order_ref LIKE ? OR e.gateway_ref LIKE ? OR e.message LIKE ? OR e.source LIKE ? OR e.state LIKE ?)'; $tp = 'sssss'; $pa = [$L, $L, $L, $L, $L]; }
        [$off, $pager] = a_pager((int)a_val("SELECT COUNT(*) FROM hs_payment_events e WHERE $wh", $tp, ...$pa), 50);
        echo '<table class="table table-sm table-hover"><thead><tr><th class="ps-3">When</th><th>Payment</th><th>Source</th><th>HTTP</th><th>State</th><th class="pe-3">Message</th></tr></thead><tbody>';
        foreach (a_rows("SELECT e.* FROM hs_payment_events e WHERE $wh ORDER BY e.id DESC LIMIT $off, 50", $tp, ...$pa) as $e)
            echo '<tr><td class="ps-3 small mut text-nowrap">' . a_dt($e['created_at'], 'd M H:i:s') . '</td><td class="mono small">' . ($e['order_id'] ? '<a href="' . h(a_url(['p' => 'order', 'id' => $e['order_id']])) . '">' . h($e['order_ref']) . '</a>' : h($e['order_ref'])) . '</td><td class="small">' . h($e['source']) . '</td><td class="small">' . ((int)$e['http_code'] ?: '') . '</td><td>' . a_badge($e['state']) . '</td><td class="small pe-3">' . h($e['message']) . '</td></tr>';
    } elseif ($tab === 'dae') {
        $wh = '1=1'; $tp = ''; $pa = [];
        if ($q !== '') { $wh = '(d.username LIKE ? OR d.mac LIKE ? OR d.reason LIKE ? OR d.status LIKE ?)'; $tp = 'ssss'; $pa = [$L, normMac($q) ?: $L, $L, $L]; }
        [$off, $pager] = a_pager((int)a_val("SELECT COUNT(*) FROM hs_dae_queue d WHERE $wh", $tp, ...$pa), 50);
        echo '<table class="table table-sm table-hover"><thead><tr><th class="ps-3">When</th><th>User</th><th>Device</th><th>NAS</th><th>Reason</th><th>Status</th><th>Tries</th><th class="pe-3">Result</th></tr></thead><tbody>';
        foreach (a_rows("SELECT d.* FROM hs_dae_queue d WHERE $wh ORDER BY d.id DESC LIMIT $off, 50", $tp, ...$pa) as $d)
            echo '<tr><td class="ps-3 small mut text-nowrap">' . a_dt($d['created_at'], 'd M H:i:s') . '</td><td class="mono small">' . h($d['username']) . '</td><td class="mono small">' . h($d['mac']) . '<div class="mut">' . h($d['framed_ip']) . '</div></td><td class="mono small">' . h($d['nas_ip']) . '</td><td class="small">' . h($d['reason']) . '</td><td>' . a_badge($d['status']) . '</td><td>' . (int)$d['attempts'] . '</td><td class="small pe-3">' . h($d['last_result']) . '</td></tr>';
    } elseif ($tab === 'provision') {
        $wh = '1=1'; $tp = ''; $pa = [];
        if ($q !== '') { $wh = '(p.action LIKE ? OR p.phase LIKE ? OR p.message LIKE ? OR d.device_name LIKE ?)'; $tp = 'ssss'; $pa = [$L, $L, $L, $L]; }
        [$off, $pager] = a_pager((int)a_val("SELECT COUNT(*) FROM hs_provision_runs p LEFT JOIN hs_devices d ON d.id=p.device_id WHERE $wh", $tp, ...$pa), 50);
        echo '<table class="table table-sm table-hover"><thead><tr><th class="ps-3">When</th><th>Access point</th><th>Seller</th><th>Action</th><th>Phase</th><th class="pe-3">Message</th></tr></thead><tbody>';
        foreach (a_rows("SELECT p.*, d.device_name, u.username FROM hs_provision_runs p LEFT JOIN hs_devices d ON d.id=p.device_id LEFT JOIN users u ON u.id=p.user_id WHERE $wh ORDER BY p.id DESC LIMIT $off, 50", $tp, ...$pa) as $r)
            echo '<tr><td class="ps-3 small mut text-nowrap">' . a_dt($r['created_at'], 'd M H:i:s') . '</td><td>' . h($r['device_name']) . '</td><td>' . a_userLink($r['user_id'], $r['username']) . '</td><td class="small">' . h($r['action']) . '</td><td>' . a_badge($r['phase']) . '</td><td class="small pe-3">' . h($r['message']) . '</td></tr>';
    } elseif ($tab === 'jobs') {
        $wh = '1=1'; $tp = ''; $pa = [];
        if ($q !== '') { $wh = '(j.url LIKE ? OR j.status LIKE ? OR j.res_error LIKE ?)'; $tp = 'sss'; $pa = [$L, $L, $L]; }
        [$off, $pager] = a_pager((int)a_val("SELECT COUNT(*) FROM hs_omada_jobs j WHERE $wh", $tp, ...$pa), 50);
        echo '<table class="table table-sm table-hover"><thead><tr><th class="ps-3">When</th><th>Method</th><th>URL</th><th>Status</th><th>HTTP</th><th>ms</th><th class="pe-3">Error</th></tr></thead><tbody>';
        foreach (a_rows("SELECT j.id, j.created_at, j.method, j.url, j.status, j.res_code, j.res_ms, j.res_error FROM hs_omada_jobs j WHERE $wh ORDER BY j.id DESC LIMIT $off, 50", $tp, ...$pa) as $j)
            echo '<tr><td class="ps-3 small mut text-nowrap">' . a_dt($j['created_at'], 'd M H:i:s') . '</td><td class="small">' . h($j['method']) . '</td><td class="mono small text-truncate" style="max-width:380px">' . h($j['url']) . '</td><td>' . a_badge($j['status']) . '</td><td>' . h($j['res_code']) . '</td><td>' . h($j['res_ms']) . '</td><td class="small text-danger pe-3">' . h($j['res_error']) . '</td></tr>';
    } else {
        $errs = json_decode(getSetting('server_errors', '[]'), true) ?: [];
        $pager = '<div class="p-2">' . a_btn('sys_errors_clear', [], 'Clear list', 'btn-outline-secondary btn-xs', 'Clear the error list?') . '</div>';
        echo '<table class="table table-sm table-hover"><thead><tr><th class="ps-3">When</th><th>Ref</th><th>Error</th><th class="pe-3">Where / URL</th></tr></thead><tbody>';
        foreach ($errs as $e) echo '<tr><td class="ps-3 small mut text-nowrap">' . h($e['at'] ?? '') . '</td><td class="mono small">' . h($e['ref'] ?? '') . '</td><td class="small text-danger">' . h($e['msg'] ?? '') . '</td><td class="small mono pe-3">' . h($e['where'] ?? '') . '<div class="mut">' . h($e['url'] ?? '') . '</div></td></tr>';
        if (!$errs) echo '<tr><td colspan="4" class="p-4 text-center mut">No server errors recorded.</td></tr>';
    }
    echo '</tbody></table>';
    ?></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ SETTINGS
// ------------------------------------------------------------ ROUTER OUTAGES (v1.7 — index.php v7.7 outage compensation)
case 'outages':
    if (!class_exists('Outage') || !Outage::ready() || !a_has('hs_outages')) { echo '<div class="alert alert-warning">Access point outage compensation needs <b>index.php v7.7</b> or newer (database schema v29). Upload it and open the website once.</div>'; break; }
    $q = a_str('q', 60); $sl = a_int('seller'); $os = a_str('status', 12);
    $w = ['1=1']; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = '(d.device_name LIKE ? OR d.ap_mac LIKE ? OR u.username LIKE ?)'; $tp .= 'sss'; array_push($pa, a_like($q), a_like($q), a_like($q)); }
    if ($sl) { $w[] = 'o.seller_id=?'; $tp .= 'i'; $pa[] = $sl; }
    if (in_array($os, ['open', 'compensated', 'none'], true)) { $w[] = 'o.status=?'; $tp .= 's'; $pa[] = $os; }
    $wh = implode(' AND ', $w);
    $from = " FROM hs_outages o LEFT JOIN hs_devices d ON d.id=o.device_id LEFT JOIN users u ON u.id=o.seller_id WHERE $wh";
    $total = (int)a_val("SELECT COUNT(*)$from", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 50);
    $list = a_rows("SELECT o.*, d.device_name, d.ap_mac, u.username$from ORDER BY o.id DESC LIMIT $off, 50", $tp, ...$pa);
    $mS = date('Y-m-01 00:00:00');
    $ost = a_row("SELECT SUM(status='open') open_n, SUM(started_at >= ?) month_n, COALESCE(SUM(CASE WHEN started_at >= ? THEN compensated END),0) month_v,
                    COALESCE(SUM(CASE WHEN started_at >= ? THEN minutes END),0) month_m, COALESCE(SUM(CASE WHEN started_at >= ? THEN duration_sec END),0) month_s,
                    COALESCE(SUM(compensated),0) all_v, COALESCE(SUM(minutes),0) all_m FROM hs_outages", 'ssss', $mS, $mS, $mS, $mS) ?: [];
    ?>
    <div class="row g-3 mb-3">
      <?php foreach ([['Offline now', (int)($ost['open_n'] ?? 0), 'plug-circle-xmark'], ['Outages this month', (int)($ost['month_n'] ?? 0), 'calendar-day'],
                      ['Downtime this month', fmtSecs((int)($ost['month_s'] ?? 0)), 'clock'], ['Vouchers compensated (month)', (int)($ost['month_v'] ?? 0) . ' • ' . number_format((int)($ost['month_m'] ?? 0)) . ' min', 'clock-rotate-left']] as [$k, $v, $ic]): ?>
        <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-<?= $ic ?>"></i><div class="k"><?= h($k) ?></div><div class="v text-body-emphasis"><?= is_int($v) ? number_format($v) : h($v) ?></div></div></div>
      <?php endforeach; ?>
    </div>
    <div class="alert alert-info small"><i class="fa-solid fa-circle-info me-1"></i>When an access point goes offline while customers are online, the time that runs while it is offline is given back automatically to every customer with a time-based voucher as soon as the access point comes back
      (minimum <?= (int)ceil(Outage::minSeconds() / 60) ?> min, maximum <?= (int)(Outage::maxSeconds() / 3600) ?> h — <a href="<?= h(a_url(['p' => 'settings'])) ?>#features">settings</a>). Compensation is <b><?= Outage::enabled() ? 'ON' : 'OFF' ?></b>.
      All time: <?= number_format((int)($ost['all_v'] ?? 0)) ?> voucher(s), <?= number_format((int)($ost['all_m'] ?? 0)) ?> minute(s) given back. "Close + compensate now" ends an outage at once (access point known to be back).</div>
    <form class="filters d-flex flex-wrap gap-2 mb-3" method="GET"><input type="hidden" name="p" value="outages"><input name="q" class="form-control form-control-sm" style="max-width:240px" placeholder="Access Point, MAC or seller" value="<?= h($q) ?>">
      <select name="seller" class="form-select form-select-sm" style="max-width:220px"><?= a_sellerOptions($sl) ?></select>
      <select name="status" class="form-select form-select-sm" style="max-width:200px"><option value="">All statuses</option><?php foreach (['open' => 'Offline now', 'compensated' => 'Compensated', 'none' => 'No compensation needed'] as $k => $l): ?><option value="<?= $k ?>" <?= $os === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
      <button class="btn btn-sm btn-primary">Filter</button></form>
    <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Access point</th><th>Seller</th><th>Offline at</th><th>Back at</th><th>Duration</th><th class="text-end">Users</th><th class="text-end">Given back</th><th>Status</th><th class="pe-3"></th></tr></thead><tbody>
    <?php foreach ($list as $o): $open = in_array($o['status'], ['open', 'closing'], true); ?>
      <tr><td class="ps-3"><a href="index.php?page=hotspot&amp;id=<?= (int)$o['device_id'] ?>#outages" target="_blank"><?= h($o['device_name'] ?: '#' . $o['device_id']) ?></a><div class="small mut mono"><?= h((string)$o['ap_mac']) ?></div></td>
        <td><?= a_userLink($o['seller_id'], $o['username']) ?></td><td class="small"><?= a_dt($o['started_at']) ?></td>
        <td class="small"><?= $o['ended_at'] ? a_dt($o['ended_at']) . '<div class="mut">' . h((string)$o['ended_by']) . '</div>' : '<span class="badge text-bg-danger">still offline</span>' ?></td>
        <td class="small"><?= h(fmtSecs($open ? max(0, time() - strtotime($o['started_at'])) : (int)$o['duration_sec'])) ?></td>
        <td class="text-end"><?= (int)$o['users'] ?></td>
        <td class="text-end small"><?= (int)$o['compensated'] ?> voucher(s)<?= (int)$o['minutes'] ? '<div class="mut">' . number_format((int)$o['minutes']) . ' min' . ((int)$o['reactivated'] ? ' • ' . (int)$o['reactivated'] . ' re-activated' : '') . '</div>' : '' ?></td>
        <td><span class="badge text-bg-<?= $open ? 'danger' : ($o['status'] === 'compensated' ? 'success' : 'secondary') ?>"><?= h(['open' => 'Offline', 'closing' => 'Compensating…', 'compensated' => 'Compensated', 'none' => 'No compensation'][$o['status']] ?? $o['status']) ?></span></td>
        <td class="pe-3 text-nowrap"><?= $o['status'] === 'open' ? a_btn('outage_close', ['id' => $o['id']], '<i class="fa-solid fa-clock-rotate-left me-1"></i>Close + compensate now', 'btn-outline-success', 'Close this outage now and give the customers their lost time back?') : '' ?></td></tr>
    <?php endforeach; if (!$list): ?><tr><td colspan="9" class="p-4 text-center mut">No access point outage recorded.</td></tr><?php endif; ?>
    </tbody></table></div></div><?= $pager ?>
    <?php break;

// ------------------------------------------------------------ PRIVACY POLICY (v1.7 — index.php v7.8)
case 'privacy':
    if (!class_exists('Privacy') || !Privacy::ready()) { echo '<div class="alert alert-warning">The Privacy Policy needs <b>index.php v7.8</b> or newer (database schema v30). Upload it and open the website once.</div>'; break; }
    $pf = a_str('f', 12); $q = a_str('q', 60); $ver = Privacy::version();
    $w = ["u.user_type='seller'"]; $tp = ''; $pa = [];
    if ($q !== '') { $w[] = '(u.username LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)'; $tp .= 'ssss'; array_push($pa, a_like($q), a_like($q), a_like($q), a_like($q)); }
    if ($pf === 'ok') { $w[] = 'u.privacy_accepted_at IS NOT NULL AND u.privacy_version=?'; $tp .= 's'; $pa[] = $ver; }
    if ($pf === 'no') { $w[] = '(u.privacy_accepted_at IS NULL OR u.privacy_version IS NULL OR u.privacy_version<>?)'; $tp .= 's'; $pa[] = $ver; }
    $wh = implode(' AND ', $w);
    $total = (int)a_val("SELECT COUNT(*) FROM users u WHERE $wh", $tp, ...$pa);
    [$off, $pager] = a_pager($total, 50);
    $list = a_rows("SELECT u.id, u.username, u.full_name, u.phone, u.status, u.created_at, u.privacy_accepted_at, u.privacy_version FROM users u WHERE $wh ORDER BY u.id DESC LIMIT $off, 50", $tp, ...$pa);
    $pst = a_row("SELECT COUNT(*) n, SUM(privacy_accepted_at IS NOT NULL AND privacy_version=?) ok FROM users WHERE user_type='seller'", 's', $ver) ?: ['n' => 0, 'ok' => 0];
    ?>
    <div class="row g-3 mb-3">
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-user-check"></i><div class="k">Accepted current version</div><div class="v text-body-emphasis"><?= (int)$pst['ok'] ?> / <?= (int)$pst['n'] ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-user-clock"></i><div class="k">Not yet accepted</div><div class="v text-body-emphasis"><?= max(0, (int)$pst['n'] - (int)$pst['ok']) ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-code-branch"></i><div class="k">Current version</div><div class="v text-body-emphasis small"><?= h($ver) ?></div></div></div>
      <div class="col-6 col-lg-3"><div class="card stat"><i class="ic fa-solid fa-globe"></i><div class="k">Public page</div><div class="v"><a href="index.php?page=privacy" target="_blank">Open ↗</a></div></div></div>
    </div>
    <div class="row g-3">
      <div class="col-xl-7">
        <form class="filters d-flex flex-wrap gap-2 mb-3" method="GET"><input type="hidden" name="p" value="privacy"><input name="q" class="form-control form-control-sm" style="max-width:240px" placeholder="Seller, phone, e-mail" value="<?= h($q) ?>">
          <select name="f" class="form-select form-select-sm" style="max-width:220px"><option value="">All sellers</option><option value="ok" <?= $pf === 'ok' ? 'selected' : '' ?>>Accepted current version</option><option value="no" <?= $pf === 'no' ? 'selected' : '' ?>>Not accepted yet</option></select>
          <button class="btn btn-sm btn-primary">Filter</button>
          <?= a_btn('privacy_reask', [], '<i class="fa-solid fa-rotate me-1"></i>Ask everyone to accept again', 'btn-outline-warning', 'Publish a new version? Every seller must read and accept the Privacy Policy again.') ?></form>
        <div class="card"><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Seller</th><th>Phone</th><th>Joined</th><th>Accepted</th><th class="pe-3">Version</th></tr></thead><tbody>
        <?php foreach ($list as $u): $okv = $u['privacy_accepted_at'] && (string)$u['privacy_version'] === $ver; ?>
          <tr><td class="ps-3"><?= a_userLink($u['id'], $u['username']) ?><div class="small mut"><?= h($u['full_name']) ?></div></td><td class="mono small"><?= h($u['phone']) ?></td><td class="small"><?= a_dt($u['created_at'], 'd M Y') ?></td>
            <td class="small"><?= $u['privacy_accepted_at'] ? a_dt($u['privacy_accepted_at']) : '<span class="mut">never</span>' ?></td>
            <td class="pe-3"><span class="badge text-bg-<?= $okv ? 'success' : 'warning' ?>"><?= $okv ? 'current' : h($u['privacy_version'] ?: 'not accepted') ?></span></td></tr>
        <?php endforeach; if (!$list): ?><tr><td colspan="5" class="p-4 text-center mut">No sellers.</td></tr><?php endif; ?>
        </tbody></table></div></div><?= $pager ?>
      </div>
      <div class="col-xl-5"><div class="card"><div class="card-header"><i class="fa-solid fa-pen-to-square me-2"></i>Edit the Privacy Policy</div><div class="card-body">
        <p class="small mut">Plain text: a line starting with "## " is a heading, "- " a bullet point, an empty line a new paragraph. {company}, {site} and {url} are filled in automatically (no phone number is shown).</p>
        <?= a_form('privacy_save', [], '', '') ?>
          <textarea name="text" class="form-control mono small mb-2" rows="22" maxlength="60000"><?= h(Privacy::text()) ?></textarea>
          <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="reaccept" value="1" id="pvRe"><label class="form-check-label small" for="pvRe">Important change — ask every seller to read and accept it again</label></div>
          <div class="d-flex gap-2 flex-wrap"><button class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk me-1"></i>Save</button>
            <button class="btn btn-outline-secondary btn-sm" name="reset" value="1" onclick="return confirm('Replace the text with the default Privacy Policy?')"><i class="fa-solid fa-rotate-left me-1"></i>Restore default</button></div>
        </form></div></div></div>
    </div>
    <?php break;

case 'settings':
    $spFromCfg = (string)SONIC_PESA_API_KEY !== ''; $spSaved = openSecret(getSetting('sonic_api_key')) !== '';
    $spSrc = $spFromCfg ? 'config.local.php' . ((string)SONIC_PESA_API_SECRET !== '' ? ' (key + secret)' : ' (key only — add SONIC_PESA_API_SECRET)') : ($spSaved ? 'saved here (sealed)' : 'NOT SET — add SONIC_PESA_API_KEY + SONIC_PESA_API_SECRET to config.local.php');   // v1.4: no built-in key
    $q = a_str('q', 60);
    $all = a_rows("SELECT * FROM settings" . ($q !== '' ? " WHERE setting_key LIKE ? OR setting_group LIKE ?" : '') . " ORDER BY setting_group, setting_key", $q !== '' ? 'ss' : '', ...($q !== '' ? [a_like($q), a_like($q)] : []));
    ?>
    <div class="row g-3">
      <?php if (class_exists('Push')): $fc = Push::config(); ?>
      <div class="col-12" id="push"><div class="card mb-3"><div class="card-header"><i class="fa-solid fa-bell me-2"></i>Push notifications (Firebase) <?= Push::clientReady() ? '<span class="badge text-bg-success">on</span>' : '<span class="badge text-bg-secondary">off</span>' ?></div><div class="card-body">
        <div class="small text-secondary mb-2">Pop-ups reach the phones at once, also when the app is closed. Firebase console → Project settings → Service accounts → Generate new private key (paste the JSON); Project settings → General → your Android app (package <span class="mono">tz.co.skytanzania.wifi</span>) gives the App ID, the Web API key and the Sender ID. The app reads the public values from this website — nothing is kept on GitHub.</div>
        <?php if ($fc['enabled']): ?><div class="small text-success mb-2">Project <b><?= h($fc['project_id']) ?></b> • phones registered: <?= (int)Push::deviceCount() ?><?= Push::clientReady() ? '' : ' • <span class="text-danger">App ID, API key and Sender ID are still missing</span>' ?></div><?php endif; ?>
        <?= a_form('settings_push', [], '', 'row g-2') ?>
          <div class="col-12"><label class="form-label small">Service-account JSON (private key)</label><textarea name="fcm_json" rows="3" class="form-control form-control-sm mono" autocomplete="off" spellcheck="false" placeholder="<?= $fc['enabled'] ? 'saved — leave empty to keep' : '{ &quot;type&quot;: &quot;service_account&quot;, … }' ?>"></textarea></div>
          <div class="col-md-5"><label class="form-label small">App ID (1:123…:android:abc…)</label><input name="fcm_appid" class="form-control form-control-sm mono" value="<?= h($fc['app_id']) ?>"></div>
          <div class="col-md-4"><label class="form-label small">API key (AIza…)</label><input name="fcm_apikey" class="form-control form-control-sm mono" value="<?= h($fc['api_key']) ?>"></div>
          <div class="col-md-3"><label class="form-label small">Sender ID (project number)</label><input name="fcm_sender" class="form-control form-control-sm mono" value="<?= h($fc['sender_id']) ?>"></div>
          <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="fcm_test" value="1" id="fcmT"><label class="form-check-label small" for="fcmT">Send a test pop-up to my phone now</label></div>
            <?php if ($fc['enabled']): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="fcm_clear" value="1" id="fcmC"><label class="form-check-label small" for="fcmC">Remove the Firebase settings</label></div><?php endif; ?></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Save push settings</button></div>
        </form></div></div></div>
      <?php endif; ?>
      <div class="col-xl-7"><div class="card mb-3"><div class="card-header"><i class="fa-solid fa-sliders me-2"></i>Platform settings</div><div class="card-body">
        <?= a_form('settings_platform', [], '', 'row g-3') ?>
          <div class="col-md-6"><label class="form-label small">Site name</label><input name="site_name" class="form-control form-control-sm" value="<?= h(getSetting('site_name', SITE_NAME)) ?>"></div>
          <div class="col-md-6"><label class="form-label small">“Want this system?” contact phone</label><input name="sales_contact_phone" class="form-control form-control-sm mono" value="<?= h(salesContactPhone()) ?>"></div>
          <div class="col-md-4"><label class="form-label small">Commission % on Sonic Pesa sales</label><input name="platform_commission_percent" type="number" step="0.1" min="0" max="100" class="form-control form-control-sm" value="<?= h(getSetting('platform_commission_percent', '0')) ?>"></div>
          <div class="col-md-4"><label class="form-label small">Platform withdrawal fee %</label><input name="wd_platform_fee_pct" type="number" step="0.1" min="0" max="50" class="form-control form-control-sm" value="<?= h(rtrim(rtrim(number_format(wdPlatformFeePct(), 2, '.', ''), '0'), '.')) ?>"><div class="form-text">0 = sellers pay only the Sonic Pesa fee.</div></div>   <!-- v1.18 -->
          <div class="col-md-4"><label class="form-label small">Sonic Pesa payout fee %</label><input name="wd_sonic_fee_pct" type="number" step="0.1" min="0" max="50" class="form-control form-control-sm" value="<?= h(rtrim(rtrim(number_format(wdSonicFeePct(), 2, '.', ''), '0'), '.')) ?>"><div class="form-text">Total fee for sellers: <?= h(rtrim(rtrim(number_format(withdrawalFeePercent(), 2), '0'), '.')) ?>%</div></div>
          <div class="col-md-4"><label class="form-label small">Minimum withdrawal (<?= h(CURRENCY) ?>)</label><input name="min_withdrawal" type="number" min="0" class="form-control form-control-sm" value="<?= h(getSetting('min_withdrawal', '5000')) ?>"></div>
          <div class="col-md-4"><label class="form-label small">Voucher code length</label><input name="voucher_length" type="number" min="6" max="12" class="form-control form-control-sm" value="<?= h(getSetting('voucher_length', '8')) ?>"></div>
          <div class="col-md-4"><label class="form-label small">Expiry SMS — minutes before a voucher ends</label><input name="expiry_remind_min" type="number" min="5" max="60" class="form-control form-control-sm" value="<?= h(getSetting('expiry_remind_min', '15')) ?>"><div class="form-text">For sellers who switched on “Expiry reminder + 1-tap renew” (SMS page).</div></div>
          <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="allow_registration" value="1" id="areg" <?= getSetting('allow_registration', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="areg">Allow new sellers to register on the website</label></div></div>
          <?php if (class_exists('Tv')): ?>
          <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="tv_enabled" value="1" id="atv" <?= Tv::on() ? 'checked' : '' ?>><label class="form-check-label small" for="atv"><i class="fa-solid fa-tv me-1"></i>TV connection — smart TVs and devices without a browser log in by their MAC address (<a href="<?= h(a_url(['p' => 'tv'])) ?>">TV devices</a>)</label></div></div>
          <div class="col-12"><div class="p-2 rounded-3" style="border:1px dashed rgba(250,204,21,.6);background:rgba(250,204,21,.06)">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="ny_popup_on" value="1" id="anyp" <?= NewYear::on() ? 'checked' : '' ?>><label class="form-check-label small fw-semibold" for="anyp">🎆 Happy New Year pop-up on the captive portal</label></div>
            <div class="row g-2 mt-1"><div class="col-3"><label class="form-label small">Year</label><input name="ny_popup_year" type="number" min="2027" max="2100" class="form-control form-control-sm" value="<?= (int)NewYear::year() ?>"></div>
              <div class="col-9"><label class="form-label small">Message (empty = default Swahili greeting)</label><input name="ny_popup_msg" maxlength="300" class="form-control form-control-sm" value="<?= h(NewYear::message()) ?>"></div></div>
          </div></div>
          <?php endif; ?>
          <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="ssid_lock_enabled" value="1" id="assid" <?= ssidLockOn() ? 'checked' : '' ?>><label class="form-check-label small" for="assid">Pay per WiFi name (SSID)</label></div>
            <div class="form-text">A customer who paid (or used a voucher) on one WiFi name must pay again when switching to another WiFi name of the same seller.</div></div>
          <div class="col-12"><label class="form-label small">Omada browserauth URL (captive portal login, HTTPS)</label><input name="omada_portal_auth_url" class="form-control form-control-sm mono" value="<?= h(getSetting('omada_portal_auth_url')) ?>" placeholder="<?= h((string)OMADA_PORTAL_AUTH_URL) ?>">
            <div class="form-text">In use now: <span class="mono"><?= h(omadaPortalAuthUrl() ?: '—') ?></span></div></div>
          <div class="col-12"><div class="p-3 rounded-3" style="border:1px dashed var(--line)">
            <div class="small fw-semibold mb-2"><i class="fa-solid fa-mobile-screen me-1 text-primary"></i>Sonic Pesa <?= Payments::sonicConfigured() ? a_badge('connected') : '<span class="badge text-bg-danger">not set</span>' ?> <span class="mut fw-normal">key from: <?= h($spSrc) ?></span></div>
            <div class="row g-2"><div class="col-md-6"><input name="sonic_api_key_in" type="password" class="form-control form-control-sm mono" autocomplete="new-password" placeholder="<?= $spSaved ? 'API key saved — leave empty to keep' : 'API key sk_live_…' ?>"></div>
              <div class="col-md-6"><input name="sonic_api_secret_in" type="password" class="form-control form-control-sm mono" autocomplete="new-password" placeholder="API secret (optional)"></div>
              <div class="col-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="sonic_test" value="1" id="spt"><label class="form-check-label small" for="spt">Test the key after saving</label></div></div>
              <?php if ($spSaved): ?><div class="col-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="sonic_keys_remove" value="1" id="spr"><label class="form-check-label small text-danger" for="spr">Remove the saved keys</label></div></div><?php endif; ?>
              <?php if ($spFromCfg): ?><div class="col-12 form-text mt-0 text-info"><i class="fa-solid fa-lock me-1"></i>The keys in config.local.php are used and override anything saved here — they are never shown and never stored in index.php.</div><?php endif; ?>
              <div class="col-12 form-text mt-0">Addresses (same as MIKEKA APP): <span class="mono"><?= h(SONIC_PESA_MIKEKA_URL . sonicCollectEndpoint()) ?></span> • callback <span class="mono"><?= h(preg_replace('/secret=[^&]+/', 'secret=…', sonicCallbackUrl())) ?></span></div></div></div></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Save settings</button> <a class="btn btn-sm btn-outline-secondary" href="index.php?page=radius"><i class="fa-solid fa-network-wired me-1"></i>RADIUS &amp; Omada settings</a></div>
        </form></div></div></div>
      <div class="col-xl-5"><div class="card mb-3"><div class="card-header"><i class="fa-solid fa-vial me-2"></i>Sonic Pesa tests</div><div class="card-body">
        <?= a_btn('sonic_test', [], '<i class="fa-solid fa-plug me-1"></i>Test the API key', 'btn-outline-primary') ?>
        <hr><?= a_form('sonic_push_test', [], 'Send a real USSD payment request to this phone?', 'row g-2') ?><div class="col-12 small fw-semibold">Send a test USSD push (real request)</div>
          <div class="col-7"><input name="phone" class="form-control form-control-sm mono" placeholder="07XXXXXXXX" required></div><div class="col-5"><input name="amount" type="number" min="100" value="1000" class="form-control form-control-sm"></div>
          <div class="col-12"><button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-paper-plane me-1"></i>Send test push</button></div></form>
        <?php if (($le = getSetting('sp_last_push_error')) !== ''): ?><div class="alert alert-danger small mt-3 mb-0" style="word-break:break-word"><b>Last USSD push error:</b> <?= h($le) ?></div><?php endif; ?>
      </div></div></div>
      <?php // v1.7 — index.php v7.7 → v7.8.1 settings ?>
      <div class="col-12" id="features"><div class="card mb-3"><div class="card-header"><i class="fa-solid fa-shield-halved me-2"></i>Anti-sharing · voucher QR · access point outages · pre-auth IP ranges</div><div class="card-body">
        <?php if (!function_exists('antiShareOn') || !class_exists('Outage')): ?><div class="alert alert-warning small">These settings need <b>index.php v7.8.1</b> or newer.</div><?php endif; ?>
        <?= a_form('feat_save', [], '', 'row g-3') ?>
          <div class="col-lg-6"><div class="p-3 rounded-3 h-100" style="border:1px dashed var(--line)">
            <div class="small fw-semibold mb-2"><i class="fa-solid fa-user-lock me-1 text-primary"></i>Anti-sharing</div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="antishare" value="1" id="fAs" <?= getSetting('antishare_enabled', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="fAs">Block voucher sharing — one phone online per voucher</label></div>
            <div class="form-text">A voucher online on one phone cannot be used by another phone at the same time (QR scan, typed code, shared screen); mobile-money vouchers are registered to the phone that paid; the voucher QR page hides the code while it is online.</div>
            <label class="form-label small mt-2">QR on printed vouchers</label>
            <select name="qr_mode" class="form-select form-select-sm"><?php foreach (['both' => 'Both: 1) WiFi QR (joins the WiFi) + 2) login QR', 'wifi' => 'WiFi QR only (phone\'s WiFi scanner)', 'auto' => 'Login QR only (connects automatically)'] as $k => $l): ?><option value="<?= $k ?>" <?= getSetting('voucher_qr_mode', 'both') === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
          </div></div>
          <div class="col-lg-6"><div class="p-3 rounded-3 h-100" style="border:1px dashed var(--line)">
            <div class="small fw-semibold mb-2"><i class="fa-solid fa-clock-rotate-left me-1 text-primary"></i>Access point offline → time compensation <a class="ms-1 small" href="<?= h(a_url(['p' => 'outages'])) ?>">outages →</a></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="outage" value="1" id="fOu" <?= getSetting('outage_comp_enabled', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="fOu">Give customers their lost time back automatically</label></div>
            <div class="row g-2 mt-1"><div class="col-6"><label class="form-label small">Minimum outage (min)</label><input type="number" name="outage_min" min="1" max="120" class="form-control form-control-sm" value="<?= (int)getSetting('outage_min_minutes', '5') ?>"></div>
              <div class="col-6"><label class="form-label small">Maximum compensation (h)</label><input type="number" name="outage_max" min="1" max="720" class="form-control form-control-sm" value="<?= (int)getSetting('outage_max_hours', '72') ?>"></div></div>
          </div></div>
          <div class="col-12"><div class="p-3 rounded-3" style="border:1px dashed var(--line)">
            <div class="small fw-semibold mb-2"><i class="fa-solid fa-route me-1 text-primary"></i>Omada Access Control — pre-authentication IP ranges on every access point</div>
            <input name="preauth_ips" class="form-control form-control-sm mono" maxlength="500" value="<?= h((string)getSetting('omada_preauth_ips', defined('OMADA_PREAUTH_IPS') ? OMADA_PREAUTH_IPS : '')) ?>" placeholder="65.109.35.14/32, 169.58.93.38/32">
            <div class="form-text">Added automatically to every access point when it is added / set up in Omada. Last "apply to all": <?= h((string)getSetting('preauth_all_last', '') ?: 'never') ?></div>
          </div></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
        <div class="mt-2"><?= a_btn('preauth_all', [], '<i class="fa-solid fa-wand-magic-sparkles me-1"></i>Apply the IP ranges to all access points now', 'btn-outline-primary', 'Add the pre-auth IP ranges to the Access Control of every Omada site now? This can take a while.') ?></div>
      </div></div></div>
      <div class="col-12"><div class="card"><div class="card-header d-flex flex-wrap gap-2 align-items-center"><span><i class="fa-solid fa-database me-2"></i>All settings (advanced)</span>
        <form class="ms-auto d-flex gap-2" method="GET"><input type="hidden" name="p" value="settings"><input name="q" class="form-control form-control-sm" placeholder="Filter" value="<?= h($q) ?>"></form>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#setModal" data-fill='{"key":"","value":"","group":"general"}'><i class="fa-solid fa-plus"></i></button></div>
        <div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Key</th><th>Group</th><th>Value</th><th>Updated</th><th class="pe-3"></th></tr></thead><tbody>
        <?php foreach ($all as $s): $sec = a_isSecretKey($s['setting_key']); $v = (string)$s['setting_value']; ?>
          <tr><td class="ps-3 mono small"><?= h($s['setting_key']) ?></td><td class="small mut"><?= h($s['setting_group']) ?></td>
            <td class="small mono text-truncate" style="max-width:420px"><?= $sec ? ($v !== '' ? '<span class="mut">•••••• (hidden)</span>' : '<span class="mut">empty</span>') : h(mb_strlen($v) > 160 ? mb_substr($v, 0, 160) . '…' : $v) ?></td>
            <td class="small mut text-nowrap"><?= a_dt($s['updated_at']) ?></td>
            <td class="pe-3 text-nowrap"><button class="btn btn-xs btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#setModal" data-fill="<?= a_json(['key' => $s['setting_key'], 'value' => $sec ? '' : $v, 'group' => $s['setting_group']]) ?>"><i class="fa-solid fa-pen"></i></button>
              <?= a_btn('setting_delete', ['key' => $s['setting_key']], '<i class="fa-solid fa-trash"></i>', 'btn-outline-danger btn-xs', 'Delete setting ' . $s['setting_key'] . '? The system uses its default value afterwards.') ?></td></tr>
        <?php endforeach; ?></tbody></table></div></div></div>
    </div>
    <div class="modal fade" id="setModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><?= a_form('setting_save', [], 'Save this setting? A wrong value can break the system.', '') ?>
      <div class="modal-header"><h5 class="modal-title">Setting</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><div class="row g-2"><div class="col-8"><label class="form-label small">Key</label><input name="key" class="form-control mono" required></div><div class="col-4"><label class="form-label small">Group</label><input name="group" class="form-control"></div>
        <div class="col-12"><label class="form-label small">Value</label><textarea name="value" class="form-control mono" rows="6"></textarea><div class="form-text">Secret values are never shown; leave empty to keep the saved one. Sonic Pesa / Omada secrets are sealed automatically.</div></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="clear" value="1" id="sclr"><label class="form-check-label small" for="sclr">Save an empty value</label></div></div></div></div>
      <div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div></div>
    <?php break;

// ------------------------------------------------------------ SYSTEM
case 'system':
    $dbv = (string)a_val("SELECT VERSION()");
    $tables = a_rows("SELECT TABLE_NAME t, TABLE_ROWS r, ROUND((DATA_LENGTH+INDEX_LENGTH)/1048576,2) mb FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY (DATA_LENGTH+INDEX_LENGTH) DESC");
    $hk = (int)getSetting('hk_last_run', '0'); $rs = (int)getSetting('radius_server_seen', '0'); $rl = (int)getSetting('omada_relay_seen', '0');
    $cronUrl = machineUrl() . (strpos(machineUrl(), '?') === false ? '?' : '&') . 'cron=run&secret=' . urlencode((string)CRON_SECRET);
    $info = ['App version' => APP_VERSION, 'Admin panel' => 'v' . SKY_ADMIN_PANEL, 'Database schema' => getSetting('schema_version', '?'), 'PHP' => PHP_VERSION, 'Database' => $dbv,
        'Server time' => date('Y-m-d H:i:s') . ' (' . date_default_timezone_get() . ')', 'Website URL' => appUrl(), 'Last housekeeping' => $hk ? date('Y-m-d H:i:s', $hk) . ' (' . a_ago(date('Y-m-d H:i:s', $hk)) . ')' : 'never',
        'RADIUS server last seen' => $rs ? a_ago(date('Y-m-d H:i:s', $rs)) . ' • ' . getSetting('radius_server_info') : 'never', 'Omada relay last seen' => $rl ? a_ago(date('Y-m-d H:i:s', $rl)) : 'never',
        'Sonic Pesa' => Payments::sonicConfigured() ? 'connected (' . ((string)SONIC_PESA_API_KEY !== '' ? 'config.local.php' : 'saved in settings') . ')' : 'not set',
        'Ruijie Cloud' => RuijieCloud::configured() ? 'connected • last sync ' . (getSetting('ruijie_synced_at') !== '' ? a_ago(getSetting('ruijie_synced_at')) : 'never') : 'not set',   // v1.4
        'Access point types' => implode(' • ', array_map(fn($t) => RouterModels::BRANDS[$t]['name'] . ' ' . (int)a_val("SELECT COUNT(*) FROM hs_devices d WHERE " . a_rtypeSql($t)), array_keys(RouterModels::BRANDS))),
        'Portal visitors' => number_format((int)a_val("SELECT COUNT(*) FROM hs_portal_visitors")) . ' unique (by MAC)',
        'Database size' => number_format(array_sum(array_map(fn($t) => (float)$t['mb'], $tables)), 2) . ' MB'];
    ?>
    <div class="row g-3">
      <div class="col-xl-6"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-circle-info me-2"></i>System</div><div class="table-responsive"><table class="table table-sm"><tbody>
        <?php foreach ($info as $k => $v): ?><tr><td class="ps-3 mut small"><?= h($k) ?></td><td class="pe-3 small"><?= h($v) ?></td></tr><?php endforeach; ?>
        <tr><td class="ps-3 mut small">Cron URL (cPanel)</td><td class="pe-3"><div class="input-group input-group-sm"><input id="cronU" type="password" class="form-control mono" value="<?= h($cronUrl) ?>" readonly><button class="btn btn-outline-secondary" type="button" onclick="tg('cronU')"><i class="fa-solid fa-eye"></i></button><button class="btn btn-outline-secondary" type="button" onclick="cp('cronU',this)"><i class="fa-regular fa-copy"></i></button></div><div class="small mut">cPanel → Cron Jobs (every 5 min): <span class="mono">curl -s "…URL…" &gt;/dev/null</span></div></td></tr>
      </tbody></table></div></div></div>
      <div class="col-xl-6"><div class="card h-100"><div class="card-header"><i class="fa-solid fa-screwdriver-wrench me-2"></i>Maintenance</div><div class="card-body d-flex flex-wrap gap-2 align-content-start">
        <?= a_btn('sys_hk', [], '<i class="fa-solid fa-broom me-1"></i>Run housekeeping', 'btn-outline-primary') ?>
        <?= a_btn('sys_poll', [], '<i class="fa-solid fa-rotate me-1"></i>Check unconfirmed payments', 'btn-outline-primary') ?>
        <?= a_btn('sys_nudge', [], '<i class="fa-solid fa-wifi me-1"></i>Reconnect paid customers', 'btn-outline-primary') ?>
        <?= a_btn('routers_sync', [], '<i class="fa-solid fa-tower-broadcast me-1"></i>Sync access points (Omada + Ruijie Cloud)', 'btn-outline-primary') ?>
        <?= a_btn('wd_reconcile', [], '<i class="fa-solid fa-money-bill-transfer me-1"></i>Check payouts', 'btn-outline-primary') ?>
        <?= a_btn('sys_optimize', [], '<i class="fa-solid fa-gauge-high me-1"></i>Optimise tables', 'btn-outline-secondary', 'Optimise every table now? It can take a minute on big tables.') ?>
        <div class="w-100"></div>
        <?= a_form('sys_backup', [], '', 'd-inline') ?><button class="btn btn-sm btn-success"><i class="fa-solid fa-download me-1"></i>Download database backup (.sql)</button></form>
        <div class="w-100 small mut">Restore a backup with cPanel → phpMyAdmin → Import.</div>
        <hr class="w-100 my-2">
        <?= a_form('sys_cleanup', [], 'Delete the selected old records permanently?', 'w-100') ?><div class="small fw-semibold mb-2">Clean old records</div>
          <div class="d-flex flex-wrap gap-3 small mb-2"><?php foreach (['c_radius' => 'RADIUS log', 'c_activity' => 'Activity log', 'c_events' => 'Payment events', 'c_sessions' => 'Closed sessions', 'c_queue' => 'Disconnect queue + Omada jobs', 'c_notif' => 'Read notifications', 'c_rate' => 'Rate limits', 'c_visits' => 'Portal visitor days'] as $k => $l): ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1" id="<?= $k ?>" <?= in_array($k, ['c_radius', 'c_queue', 'c_rate'], true) ? 'checked' : '' ?>><label class="form-check-label" for="<?= $k ?>"><?= h($l) ?></label></div><?php endforeach; ?></div>
          <div class="d-flex gap-2 align-items-center"><span class="small">older than</span><input name="days" type="number" min="7" value="90" class="form-control form-control-sm" style="width:90px"><span class="small">days</span><button class="btn btn-sm btn-outline-danger">Clean</button></div></form>
      </div></div></div>
      <div class="col-12"><div class="card"><div class="card-header"><i class="fa-solid fa-gauge-high me-2"></i>Speed check</div><ul class="list-group list-group-flush">   <!-- v1.25 -->
        <?php foreach (systemSpeedCheck() as [$k, $st, $msg]): $ic = $st === 'ok' ? 'circle-check text-success' : ($st === 'warn' ? 'triangle-exclamation text-warning' : 'circle-info text-info'); ?>
        <li class="list-group-item d-flex gap-2 small"><i class="fa-solid fa-<?= $ic ?> mt-1"></i><div><b><?= h($k) ?></b><div class="mut"><?= h($msg) ?></div></div></li>
        <?php endforeach; ?>
      </ul></div></div>
      <div class="col-12"><?= securityPanel(securityIssues()) ?></div>
      <div class="col-12"><div class="card"><div class="card-header"><i class="fa-solid fa-table me-2"></i>Database tables</div><div class="table-responsive"><table class="table table-sm table-hover"><thead><tr><th class="ps-3">Table</th><th>Rows (approx.)</th><th class="pe-3">Size</th></tr></thead><tbody>
        <?php foreach ($tables as $t): ?><tr><td class="ps-3 mono small"><?= h($t['t']) ?></td><td><?= number_format((int)$t['r']) ?></td><td class="pe-3"><?= h($t['mb']) ?> MB</td></tr><?php endforeach; ?></tbody></table></div></div></div>
    </div>
    <?php break;

// ------------------------------------------------------------ MY ACCOUNT
case 'profile':
    ?>
    <div class="row g-3">
      <div class="col-lg-6"><div class="card"><div class="card-header"><i class="fa-solid fa-id-card me-2"></i>My details</div><div class="card-body">
        <?= a_form('me_save', [], '', 'row g-2') ?>
          <div class="col-12"><label class="form-label small">Username</label><input class="form-control" value="<?= h($me['username']) ?>" disabled></div>
          <div class="col-12"><label class="form-label small">Full name</label><input name="full_name" class="form-control" value="<?= h($me['full_name']) ?>" required></div>
          <div class="col-md-6"><label class="form-label small">Email</label><input name="email" type="email" class="form-control" value="<?= h($me['email']) ?>" required></div>
          <div class="col-md-6"><label class="form-label small">Phone</label><input name="phone" class="form-control mono" value="<?= h($me['phone']) ?>" required></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Save</button></div></form></div></div></div>
      <div class="col-lg-6"><div class="card"><div class="card-header"><i class="fa-solid fa-key me-2"></i>Change password</div><div class="card-body">
        <?= a_form('me_password', [], '', 'row g-2') ?>
          <div class="col-12"><label class="form-label small">Current password</label><input name="current" type="password" class="form-control" required autocomplete="current-password"></div>
          <div class="col-md-6"><label class="form-label small">New password (min. 8)</label><input name="new" type="password" minlength="8" class="form-control" required autocomplete="new-password"></div>
          <div class="col-md-6"><label class="form-label small">Repeat new password</label><input name="confirm" type="password" minlength="8" class="form-control" required autocomplete="new-password"></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Change password</button></div></form></div></div></div>
      <div class="col-12"><div class="card"><div class="card-header">My recent admin actions</div><div class="table-responsive"><table class="table table-sm"><tbody>
        <?php foreach (a_rows("SELECT * FROM activity_logs WHERE user_id=? ORDER BY id DESC LIMIT 20", 'i', $uidA) as $a): ?><tr><td class="ps-3 small"><span class="badge text-bg-secondary"><?= h($a['action']) ?></span> <?= h($a['description']) ?></td><td class="small mut mono"><?= h($a['ip_address']) ?></td><td class="small mut pe-3 text-nowrap"><?= a_dt($a['created_at']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div></div></div>
    </div>
    <?php break;
}
// Read-only queries that failed (missing table / column after a partial upgrade) are listed here instead of breaking the page.
if (!empty($GLOBALS['A_QERR'])): ?>
<div class="alert alert-warning small mt-3"><b><i class="fa-solid fa-triangle-exclamation me-1"></i>Some data on this page could not be loaded:</b>
  <ul class="mb-0 mt-1"><?php foreach (array_slice(array_unique($GLOBALS['A_QERR']), 0, 8) as $qe): ?><li class="mono"><?= h($qe) ?></li><?php endforeach; ?></ul>
  <div class="mt-1">Open <a href="index.php">index.php</a> once (it upgrades the database automatically), then reload this page.</div></div>
<?php endif;
// ============================================================
// SHARED MODALS + SCRIPTS
// ============================================================
?>
<div class="modal fade" id="userModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><?= a_form('user_save', ['id' => 0], '', '') ?>
  <div class="modal-header"><h5 class="modal-title" data-title>User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-2">
    <div class="col-md-6"><label class="form-label small">Full name *</label><input name="full_name" class="form-control" required maxlength="100"></div>
    <div class="col-md-6"><label class="form-label small">Username *</label><input name="username" class="form-control" required maxlength="50" pattern="[A-Za-z0-9_.\-]{3,50}"></div>
    <div class="col-md-6"><label class="form-label small">Email *</label><input name="email" type="email" class="form-control" required maxlength="100"></div>
    <div class="col-md-6"><label class="form-label small">Phone *</label><input name="phone" class="form-control mono" required placeholder="0712345678"></div>
    <div class="col-md-4"><label class="form-label small">Type</label><select name="user_type" class="form-select"><?= a_opts(['seller' => 'Seller', 'customer' => 'Customer', 'admin' => 'Administrator']) ?></select></div>
    <div class="col-md-4"><label class="form-label small">Status</label><select name="status" class="form-select"><?= a_opts(['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended']) ?></select></div>
    <div class="col-md-4"><label class="form-label small">Password <span class="mut">(empty = keep)</span></label><div class="input-group"><input name="password" id="umPw" type="text" minlength="6" class="form-control mono" autocomplete="new-password"><button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('umPw').value=genPw()" title="Generate"><i class="fa-solid fa-dice"></i></button></div></div>
    <div class="col-12 d-flex flex-wrap gap-3 small"><?php foreach (['email_verified' => 'Email verified', 'phone_verified' => 'Phone verified', 'sms_enabled' => 'SMS on', 'email_enabled' => 'Emails on'] as $k => $l): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1" id="um_<?= $k ?>"><label class="form-check-label" for="um_<?= $k ?>"><?= h($l) ?></label></div><?php endforeach; ?></div>
  </div><div class="modal-footer"><button class="btn btn-primary">Save user</button></div></form></div></div></div>
<div class="modal fade" id="payModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><?= a_form('order_op', ['id' => 0, 'op' => 'confirm'], 'Confirm this payment? A voucher is issued, the seller is credited and the customer is connected.', '') ?>
  <div class="modal-header"><h5 class="modal-title">Confirm payment <span class="mono small" data-show="ref"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><p class="small">Use this only when the money really arrived (check the Sonic Pesa dashboard or the M-Pesa / Mixx / Airtel SMS).</p>
    <label class="form-label small">Sonic Pesa order / transaction id (optional)</label><input name="gateway_ref" class="form-control form-control-sm mono mb-2">
    <label class="form-label small">Note</label><input name="note" class="form-control form-control-sm" placeholder="e.g. confirmed on Sonic Pesa dashboard"></div>
  <div class="modal-footer"><button class="btn btn-success"><i class="fa-solid fa-circle-check me-1"></i>Confirm paid</button></div></form></div></div></div>
</div><!-- /content -->
<footer class="foot"><span><i class="fa-solid fa-wifi me-1"></i><?= h(SITE_NAME) ?> v<?= h(APP_VERSION) ?></span><span>Admin panel v<?= h(SKY_ADMIN_PANEL) ?></span><span class="ms-auto"><?= date('D d M Y, H:i') ?> · Africa/Dar es Salaam</span></footer>
</div><!-- /main -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleMini(){const r=document.documentElement;r.classList.toggle('mini');try{localStorage.setItem('sky_adm_mini',r.classList.contains('mini')?'1':'0')}catch(e){}}
function toggleTheme(){const r=document.documentElement,n=r.getAttribute('data-bs-theme')==='light'?'dark':'light';r.setAttribute('data-bs-theme',n);try{localStorage.setItem('sky_adm_theme',n)}catch(e){}}
function genPw(){const c='ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';let s='';const a=new Uint32Array(10);crypto.getRandomValues(a);a.forEach(x=>s+=c[x%c.length]);return s}
function cpText(v,btn){const done=()=>{if(!btn)return;const o=btn.innerHTML;btn.innerHTML='<i class="fa-solid fa-check"></i>';setTimeout(()=>btn.innerHTML=o,1200)};
  if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(v).then(done).catch(()=>{})}else{const t=document.createElement('textarea');t.value=v;document.body.appendChild(t);t.select();try{document.execCommand('copy');done()}catch(e){}t.remove()}}
function cp(id,btn){const el=document.getElementById(id);if(el)cpText(el.tagName==='INPUT'||el.tagName==='TEXTAREA'?el.value:el.textContent,btn)}
function tg(id){const el=document.getElementById(id);if(el)el.type=el.type==='password'?'text':'password'}
function pkgDevs(f){const s=f.querySelector('[name=seller_id]').value,d=f.querySelector('[name=device_id]');if(!d)return;
  [...d.options].forEach(o=>{if(!o.dataset.seller)return;const show=o.dataset.seller===s;o.hidden=!show;o.disabled=!show});if(d.selectedOptions[0]&&d.selectedOptions[0].disabled)d.value='0'}
function selIds(){return [...document.querySelectorAll('.vsel:checked')].map(c=>c.value)}
function printSel(){const ids=selIds();if(!ids.length){alert('Select vouchers first.');return}window.open(<?= json_encode(a_self()) ?>+'?p=print&ids='+ids.join(','),'_blank')}
document.addEventListener('submit',e=>{const f=e.target;
  // v1.3.1: POST to the exact address this page was loaded from (no /admin.php → /admin redirect that would drop the form data)
  if(f&&f.method&&f.method.toLowerCase()==='post'){try{f.setAttribute('action',location.pathname)}catch(x){}}
  if(f.querySelector('#bulkForm-marker')){const box=f.querySelector('#bulkIds');box.innerHTML='';const ids=selIds();if(!ids.length){e.preventDefault();alert('Select vouchers first.');return}
    ids.forEach(v=>{const i=document.createElement('input');i.type='hidden';i.name='ids[]';i.value=v;box.appendChild(i)})}
  if(f.dataset.confirm&&!confirm(f.dataset.confirm)){e.preventDefault();return}
  const b=f.querySelector('button:not([type=button])');if(b){setTimeout(()=>{b.disabled=true},0)}},true);
document.addEventListener('show.bs.modal',e=>{const b=e.relatedTarget,m=e.target;if(!b||b.dataset.fill===undefined)return;const f=m.querySelector('form');if(!f)return;f.reset();
  let d={};try{d=JSON.parse(b.dataset.fill||'{}')}catch(x){}
  Object.entries(d).forEach(([k,v])=>{f.querySelectorAll('[name="'+k+'"]').forEach(el=>{if(el.type==='checkbox')el.checked=!!Number(v)||v===true;else if(el.type==='radio')el.checked=String(el.value)===String(v);else el.value=(v===null||v===undefined)?'':v})});
  m.querySelectorAll('[data-show]').forEach(el=>el.textContent=d[el.dataset.show]||'');
  const t=m.querySelector('[data-title]');if(t&&b.dataset.title)t.textContent=b.dataset.title;
  if(f.querySelector('[name=device_id]'))pkgDevs(f);
  f.querySelectorAll('button').forEach(x=>x.disabled=false)});
window.addEventListener('pageshow',()=>document.querySelectorAll('form button').forEach(b=>b.disabled=false));
(()=>{const a=document.querySelector('.side a.nl.on'),n=document.querySelector('.side-nav');if(a&&n){const r=a.offsetTop-n.clientHeight/2+a.offsetHeight/2;if(a.offsetTop+a.offsetHeight>n.clientHeight-30)n.scrollTop=Math.max(0,r)}})();
document.querySelectorAll('.modal').forEach(m=>{if(m.parentElement!==document.body)document.body.appendChild(m)});
document.addEventListener('keydown',e=>{if(e.key==='/'&&!/^(INPUT|TEXTAREA|SELECT)$/.test((e.target.tagName||''))&&!e.target.isContentEditable){const g=document.getElementById('gsearch');if(g&&g.offsetParent){e.preventDefault();g.focus();g.select()}}});
// phone: tapping outside the open menu closes it
document.addEventListener('click',e=>{const sd=document.getElementById('side');if(sd&&sd.classList.contains('open')&&!sd.contains(e.target)&&!e.target.closest('[aria-label=Menu]'))sd.classList.remove('open')});
</script>
</body></html>
<?php if (function_exists('skyFlushOutput')) skyFlushOutput();   // v1.7 — page sent gzip-compressed (index.php v7.8)

<?php
declare(strict_types=1);

/**
 * پنل مدیریت قابچی — /admin/
 * احراز هویت با نشست + CSRF؛ فقط برای ادمین‌ها.
 */

function q_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function q_admin_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('qabchi_admin');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/admin',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function q_admin_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function q_admin_check_csrf(): void
{
    $t = (string)($_POST['csrf'] ?? '');
    if ($t === '' || empty($_SESSION['csrf']) || !hash_equals((string)$_SESSION['csrf'], $t)) {
        http_response_code(403);
        echo q_admin_page('خطا', '<div class="card err">نشست منقضی شده است. صفحه را دوباره باز کنید.</div>', false);
        exit;
    }
}

function q_admin_id(): ?int
{
    return isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
}

function q_admin_current(): ?array
{
    $id = q_admin_id();
    if (!$id) {
        return null;
    }
    $stmt = q_db()->prepare('SELECT * FROM admins WHERE id = ?');
    $stmt->execute([$id]);
    $a = $stmt->fetch();
    return $a ?: null;
}

function q_admin_url(string $route, array $q = []): string
{
    $q = array_merge(['r' => $route], $q);
    return '/admin/?' . http_build_query($q);
}

function q_flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = ['m' => $msg, 't' => $type];
}

function q_flash_take(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function q_redirect(string $url): void
{
    header('Location: ' . $url, true, 302);
    exit;
}

function q_admin_fa_num($s): string
{
    return strtr((string)$s, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

function q_admin_ago(?string $utc): string
{
    if (!$utc) {
        return '-';
    }
    $t = strtotime($utc . ' UTC');
    if (!$t) {
        return '-';
    }
    $d = time() - $t;
    if ($d < 0) {
        $d = 0;
    }
    if ($d < 60) {
        return 'لحظه‌ای پیش';
    }
    if ($d < 3600) {
        return q_admin_fa_num(intdiv($d, 60)) . ' دقیقه پیش';
    }
    if ($d < 86400) {
        return q_admin_fa_num(intdiv($d, 3600)) . ' ساعت پیش';
    }
    if ($d < 30 * 86400) {
        return q_admin_fa_num(intdiv($d, 86400)) . ' روز پیش';
    }
    return q_admin_fa_num(mb_substr((string)$utc, 0, 10));
}

function q_admin_jalali(int $gy, int $gm, int $gd): array
{
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

function q_admin_icon(string $name, int $size = 20): string
{
    static $paths = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'sparkles' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
        'tools' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-2.4 2.5-2.5z"/>',
        'tag' => '<path d="M20.6 13.4L11 3.8H4v7l9.6 9.6a2 2 0 0 0 2.8 0l4.2-4.2a2 2 0 0 0 0-2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15 8a5 5 0 0 1 0 8"/><path d="M18 5a9 9 0 0 1 0 14"/>',
        'sms' => '<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/>',
        'flag' => '<path d="M4 21V4"/><path d="M4 4h12l-2 4 2 4H4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1.08 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'eye' => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/>',
        'box' => '<path d="M21 16V8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 7L12 12l8.7-5"/><path d="M12 22V12"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'layers' => '<path d="M12 2l10 5-10 5L2 7z"/><path d="M2 12l10 5 10-5"/><path d="M2 17l10 5 10-5"/>',
        'alert' => '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'key' => '<path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 1 1-7.8 7.8 5.5 5.5 0 0 1 7.8-7.8zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.7 4H7.3a2 2 0 0 0-1.8 1.1z"/>',
    ];
    $d = $paths[$name] ?? '';
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function q_admin_page(string $title, string $content, bool $nav = true): string
{
    $admin = q_admin_current();
    $flash = q_flash_take();
    $flashHtml = '';
    foreach ($flash as $f) {
        $flashHtml .= '<div class="flash ' . q_h($f['t']) . '">' . q_admin_icon($f['t'] === 'err' ? 'alert' : 'check', 18) . '<span>' . q_h($f['m']) . '</span></div>';
    }
    $site = q_h(q_setting('app_name', 'قابچی'));

    $css = <<<'CSS'
*{box-sizing:border-box}
:root{--bg:#f5f6fa;--card:#fff;--line:#eceff5;--text:#1f2637;--muted:#8a93a6;--blue:#3a6df0;--blue-soft:#eaf0ff;--green:#17a06a;--green-soft:#e6f7ef;--red:#d9534f;--red-soft:#fdecec;--amber:#c98a12;--amber-soft:#fff5df;--purple:#8b5cf6;--purple-soft:#f1ebff;--cyan:#0ea5b7;--cyan-soft:#e3f7fa;--orange:#ef7d2d;--orange-soft:#fff0e4}
html,body{margin:0;padding:0}
body{font-family:Vazirmatn,"IRANSans",Tahoma,"Segoe UI",sans-serif;background:var(--bg);color:var(--text);direction:rtl;font-size:14px;line-height:1.7;-webkit-font-smoothing:antialiased}
a{color:var(--blue);text-decoration:none}
a:hover{color:#2855d1}
.ic{vertical-align:middle;flex:none}
.navtoggle{display:none}
.app{display:flex;min-height:100vh}
/* ---------- سایدبار ---------- */
.sidebar{width:248px;flex:none;background:#fff;border-left:1px solid var(--line);display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto;padding:18px 14px;z-index:40}
.brand{display:flex;align-items:center;gap:10px;padding:4px 8px 16px;margin-bottom:6px;border-bottom:1px solid var(--line)}
.brand .logo{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#5b8cff,#3a6df0);color:#fff;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 14px rgba(58,109,240,.28)}
.brand .t{font-weight:800;font-size:16px;line-height:1.3}
.brand .s{font-size:11px;color:var(--muted)}
.menu-g{font-size:11px;color:var(--muted);margin:14px 10px 6px;font-weight:600}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;color:#4a5468;font-size:13.5px;font-weight:500;margin-bottom:2px;transition:background .15s,color .15s}
.nav-item:hover{background:#f3f5fa;color:var(--text)}
.nav-item.active{background:var(--blue-soft);color:var(--blue);font-weight:700}
.nav-item.active .ic{color:var(--blue)}
.nav-item.logout{color:#c04545}
.nav-item.logout:hover{background:var(--red-soft)}
.side-foot{margin-top:auto;padding-top:10px;border-top:1px solid var(--line)}
.overlay{display:none}
.navtoggle:checked ~ .app .sidebar{display:none}
/* ---------- بدنه ---------- */
.main{flex:1;min-width:0;display:flex;flex-direction:column}
.topbar{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.92);backdrop-filter:blur(8px);border-bottom:1px solid var(--line);display:flex;align-items:center;gap:12px;padding:10px 22px}
.topbar .title{font-size:17px;font-weight:800;margin:0;flex:1}
.topbar .menu-btn{display:flex;width:40px;height:40px;border-radius:12px;border:1px solid var(--line);background:#fff;align-items:center;justify-content:center;cursor:pointer;color:#3b4459}
.topbar .globe{width:40px;height:40px;border-radius:12px;border:1px solid var(--line);background:#fff;display:flex;align-items:center;justify-content:center;color:#3b4459}
.topbar .who{display:flex;align-items:center;gap:8px;font-size:12.5px;color:#5a6478;background:#f5f7fb;border:1px solid var(--line);padding:6px 12px;border-radius:999px}
.content{width:100%;max-width:1120px;margin:0 auto;padding:20px 22px 40px}
/* ---------- کارت‌ها ---------- */
.card{--pad:18px;background:var(--card);border:1px solid var(--line);border-radius:18px;padding:var(--pad);margin-bottom:16px;box-shadow:0 4px 18px rgba(24,39,75,.04)}
.card h2{margin:0 0 14px;font-size:15.5px;font-weight:800;display:flex;align-items:center;gap:8px}
.card h2 .ic{color:var(--blue)}
.card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:calc(var(--pad) * -1) calc(var(--pad) * -1) 14px;padding:14px var(--pad);border-bottom:1px solid #f1f3f8}
.card>h2{margin:calc(var(--pad) * -1) calc(var(--pad) * -1) 14px;padding:14px var(--pad);border-bottom:1px solid #f1f3f8}
.card-head h2{margin:0}
.card-head .ic{color:var(--blue)}
.muted{color:var(--muted);font-size:12px}
.pill-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);background:#fff;color:#4a5468;border-radius:12px;padding:7px 14px;font-size:12.5px;font-weight:600;cursor:pointer;font-family:inherit}
.pill-btn:hover{background:#f6f8fc;color:var(--text)}
/* ---------- گرید و آمار ---------- */
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:16px}
.grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.stat{position:relative;background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px 16px 14px;overflow:hidden;box-shadow:0 4px 18px rgba(24,39,75,.04)}
.stat::before{content:"";position:absolute;inset-inline-start:0;top:14px;bottom:14px;width:4px;border-radius:0 4px 4px 0;background:var(--ac,#3a6df0)}
.stat .stat-top{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.stat .tile{width:42px;height:42px;border-radius:13px;display:flex;align-items:center;justify-content:center;background:var(--acs,#eaf0ff);color:var(--ac,#3a6df0);flex:none}
.stat .l{color:#7b8499;font-size:12.5px;line-height:1.5}
.status-pills{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin:4px 0 8px}
.stat .n{font-size:30px;font-weight:800;line-height:1.3;letter-spacing:-.5px}
.stat .sub{color:#98a1b3;font-size:11.5px;margin-top:2px}
.stat.blue{--ac:#3a6df0;--acs:#eaf0ff}
.stat.green{--ac:#17a06a;--acs:#e6f7ef}
.stat.purple{--ac:#8b5cf6;--acs:#f1ebff}
.stat.cyan{--ac:#0ea5b7;--acs:#e3f7fa}
.stat.red{--ac:#d9534f;--acs:#fdecec}
.stat.orange{--ac:#ef7d2d;--acs:#fff0e4}
/* ---------- دکمه‌های دسترسی سریع ---------- */
.quick{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:16px}
.quick a{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px 16px;color:var(--text);font-weight:700;font-size:13.5px;box-shadow:0 4px 14px rgba(24,39,75,.04);transition:box-shadow .15s,transform .15s}
.quick a:hover{box-shadow:0 8px 22px rgba(24,39,75,.08);transform:translateY(-1px);color:var(--text)}
.quick a .ic{color:var(--blue)}
.quick a span{flex:1}
/* ---------- نمودار ---------- */
.chart{display:grid;grid-template-columns:repeat(14,minmax(0,1fr));gap:6px;align-items:end;height:190px;padding:6px 2px 0}
.chart .col{display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;gap:6px;min-width:0}
.chart .bar{width:62%;max-width:24px;border-radius:8px;background:linear-gradient(180deg,#7aa4ff,#3a6df0);min-height:4px;display:block}
.chart .bar.zero{background:#3a6df0;min-height:4px;height:4px!important}
.chart .lbl{font-size:9.5px;color:#9aa3b5;white-space:nowrap;padding-top:4px}
.legend{display:flex;align-items:center;gap:6px;font-size:12px;color:#5a6478;margin-top:10px;justify-content:flex-start}
.legend i{width:9px;height:9px;border-radius:3px;background:#3a6df0;display:inline-block}
/* ---------- فهرست‌ها ---------- */
.list-row{display:flex;align-items:center;gap:10px;padding:11px 2px;border-bottom:1px solid #f1f3f8}
.list-row:last-child{border-bottom:0}
.list-row .who{flex:1;min-width:0;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.list-row .who small{display:block;color:var(--muted);font-size:11px}
.list-row .meta{color:var(--muted);font-size:11.5px;white-space:nowrap}
.list-row .ip{direction:ltr;font-family:monospace;font-size:12px;color:#3c465b}
.empty{padding:38px 10px;text-align:center;color:#9aa3b5;font-size:12.5px}
/* ---------- جدول‌ها ---------- */
.table-wrap{overflow-x:auto;margin:0 -4px}
table{width:100%;border-collapse:collapse;font-size:12.8px}
th,td{padding:10px 8px;border-bottom:1px solid #f1f3f8;text-align:right;vertical-align:middle}
th{color:#8a93a6;font-weight:600;font-size:11.5px;white-space:nowrap}
tbody tr:hover{background:#fafbfe}
tr:last-child td{border-bottom:0}
/* ---------- فرم‌ها ---------- */
input,select,textarea{background:#fff;border:1px solid #dfe3ec;color:var(--text);border-radius:11px;padding:9px 11px;font-family:inherit;font-size:13px;width:100%;transition:border-color .15s,box-shadow .15s}
input:focus,select:focus,textarea:focus{outline:0;border-color:#9fb6f7;box-shadow:0 0 0 3px rgba(58,109,240,.12)}
input[type=checkbox]{width:auto;accent-color:var(--blue);vertical-align:middle}
textarea{min-height:80px}
label{display:block;margin:12px 0 5px;color:#5a6478;font-size:12px;font-weight:600}
label input[type=checkbox]{margin-inline-end:6px}
button,.btn{background:var(--blue);color:#fff;border:0;border-radius:11px;padding:9px 16px;cursor:pointer;font-family:inherit;font-size:13px;font-weight:600;display:inline-flex;align-items:center;gap:6px;line-height:1.5}
button:hover,.btn:hover{background:#2c5de0;color:#fff}
button.ghost,.btn.ghost{background:#f2f4f9;color:#4a5468}
button.ghost:hover,.btn.ghost:hover{background:#e8ecf4;color:var(--text)}
button.danger,.btn.danger{background:var(--red-soft);color:#c04545}
button.danger:hover,.btn.danger:hover{background:#f9dcdc;color:#a53333}
button.small,.btn.small{padding:5px 10px;font-size:11.5px;border-radius:9px}
.row{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
.row>div{flex:1;min-width:170px}
hr{border:0;border-top:1px solid var(--line);margin:14px 0}
details summary{cursor:pointer;color:var(--blue);font-size:13px}
code{background:#f2f5fb;padding:1px 6px;border-radius:6px;direction:ltr;display:inline-block;font-size:12px}
.mono{direction:ltr;text-align:left;font-family:monospace;font-size:12px;white-space:pre-wrap;word-break:break-word;background:#f7f9fc;border-radius:10px;padding:10px}
/* ---------- نشان‌ها و پیام‌ها ---------- */
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:999px;font-size:11.5px;font-weight:600;background:#f0f2f7;color:#5a6478;white-space:nowrap}
.badge.on{background:var(--green-soft);color:var(--green)}
.badge.off{background:var(--red-soft);color:#c04545}
.badge.warn{background:var(--amber-soft);color:#a8740a}
.flash{display:flex;align-items:center;gap:8px;padding:11px 14px;border-radius:13px;margin-bottom:14px;font-size:13px;font-weight:600}
.flash.ok{background:var(--green-soft);color:#12805a;border:1px solid #c9eedb}
.flash.err{background:var(--red-soft);color:#b53d3d;border:1px solid #f6cfcf}
.err{color:#c04545}
.pager{display:flex;gap:8px;margin-top:12px;align-items:center;flex-wrap:wrap;font-size:12.5px}
.pager a,.pager b{padding:4px 10px;border-radius:9px}
.pager b{background:var(--blue);color:#fff}
.pager a{background:#f2f4f9}
.filters{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.filters a{padding:6px 12px;border-radius:999px;background:#f2f4f9;color:#5a6478;font-size:12px;font-weight:600}
.filters a:hover{background:#e8ecf4;color:var(--text)}
.plan-box{border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:14px;background:#fcfdff}
/* ---------- ورود ---------- */
body.auth{background:linear-gradient(160deg,#eef3ff 0%,#f7f8fc 55%,#fff 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 16px}
.auth-wrap{width:100%;max-width:420px}
.auth-brand{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:16px;font-weight:800;font-size:17px}
.auth-brand .logo{width:42px;height:42px;border-radius:13px;background:linear-gradient(135deg,#5b8cff,#3a6df0);color:#fff;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 14px rgba(58,109,240,.28)}
.login{margin:0}
.login .card{padding:22px}
.login h2{font-size:17px;margin-bottom:6px}
.login button[type=submit]{width:100%;justify-content:center;margin-top:4px}
/* ---------- موبایل ---------- */
@media (max-width:960px){
  .sidebar{position:fixed;top:0;right:0;bottom:0;transform:translateX(105%);transition:transform .22s ease;box-shadow:-8px 0 30px rgba(24,39,75,.12)}
  .navtoggle:checked ~ .app .sidebar{display:flex;transform:none}
  .navtoggle:checked ~ .app .overlay{display:block;position:fixed;inset:0;background:rgba(20,28,45,.35);z-index:35}
  .content{padding:16px 14px 32px}
  .topbar{padding:8px 14px}
  .grid-2{grid-template-columns:1fr}
  .grid-3{grid-template-columns:1fr}
  .chip-hide{display:none}
}
@media (max-width:520px){
  .grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .stat{padding:12px 12px 10px;border-radius:16px}
  .stat .n{font-size:24px}
  .stat .tile{width:36px;height:36px;border-radius:11px;margin-bottom:8px}
  .quick{gap:10px}
  .quick a{padding:12px;font-size:12.5px;border-radius:14px}
  .chart .col:nth-child(even) .lbl{display:none}
  .card{--pad:14px;padding:var(--pad);border-radius:16px}
}
CSS;

    if (!$nav) {
        $html = '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . q_h($title) . ' — پنل ' . $site . '</title><style>' . $css . '</style></head><body class="auth">'
            . '<div class="auth-wrap"><div class="auth-brand"><span class="logo">' . q_admin_icon('grid', 22) . '</span><span>' . $site . ' — پنل مدیریت</span></div>'
            . $flashHtml . $content . '</div></body></html>';
        return $html;
    }

    $r = (string)($_GET['r'] ?? 'dashboard');
    $cur = explode('.', $r)[0];
    if ($cur === 'tool') {
        $cur = 'tools';
    }
    if ($cur === 'job') {
        $cur = 'jobs';
    }
    if ($cur === 'user') {
        $cur = 'users';
    }
    $groups = [
        'عمومی' => [
            'dashboard' => ['داشبورد', 'grid'],
            'users' => ['کاربران', 'users'],
            'jobs' => ['کارهای هوش مصنوعی', 'activity'],
        ],
        'محتوا و سرویس' => [
            'tools' => ['ابزارهای هوش مصنوعی', 'sparkles'],
            'plans' => ['پلن‌ها', 'tag'],
            'announcements' => ['اعلان‌ها', 'megaphone'],
            'sms' => ['پیامک‌ها', 'sms'],
        ],
        'سیستم' => [
            'flags' => ['پرچم‌های قابلیت', 'flag'],
            'settings' => ['تنظیمات', 'settings'],
        ],
    ];
    $side = '';
    foreach ($groups as $gLabel => $items) {
        $side .= '<div class="menu-g">' . q_h($gLabel) . '</div>';
        foreach ($items as $k => $it) {
            $side .= '<a class="nav-item' . ($cur === $k ? ' active' : '') . '" href="' . q_admin_url($k) . '">' . q_admin_icon($it[1], 19) . '<span>' . q_h($it[0]) . '</span></a>';
        }
    }
    $sideFoot = '<div class="side-foot">'
        . '<a class="nav-item' . ($cur === 'account' ? ' active' : '') . '" href="' . q_admin_url('account') . '">' . q_admin_icon('shield', 19) . '<span>حساب مدیر</span></a>'
        . '<a class="nav-item logout" href="' . q_admin_url('logout') . '">' . q_admin_icon('logout', 19) . '<span>خروج</span></a>'
        . '</div>';

    return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . q_h($title) . ' — پنل ' . $site . '</title><style>' . $css . '</style></head><body>'
        . '<input type="checkbox" id="navtoggle" class="navtoggle">'
        . '<div class="app">'
        . '<label for="navtoggle" class="overlay" aria-label="بستن منو"></label>'
        . '<aside class="sidebar">'
        . '<div class="brand"><span class="logo">' . q_admin_icon('grid', 21) . '</span><div><div class="t">' . $site . '</div><div class="s">پنل مدیریت · نسخه ' . q_h(QABCHI_VERSION) . '</div></div></div>'
        . $side . $sideFoot
        . '</aside>'
        . '<div class="main">'
        . '<header class="topbar">'
        . '<label for="navtoggle" class="menu-btn" aria-label="منو">' . q_admin_icon('menu', 20) . '</label>'
        . '<h1 class="title">' . q_h($title) . '</h1>'
        . '<span class="who chip-hide">' . q_admin_icon('user', 15) . q_h($admin['username'] ?? '') . '</span>'
        . '<a class="globe" href="/" target="_blank" title="صفحهٔ اصلی">' . q_admin_icon('globe', 19) . '</a>'
        . '</header>'
        . '<main class="content">' . $flashHtml . $content . '</main>'
        . '</div></div></body></html>';
}

function q_admin_dispatch(string $sub): void
{
    q_admin_session();
    $route = (string)($_GET['r'] ?? 'dashboard');
    if ($route === '') {
        $route = 'dashboard';
    }

    // نصب اولیه: اگر هیچ ادمینی نیست
    $hasAdmin = (int)q_db()->query('SELECT COUNT(*) AS c FROM admins')->fetch()['c'] > 0;
    if (!$hasAdmin) {
        q_admin_setup();
        return;
    }

    if ($route === 'login') {
        q_admin_login();
        return;
    }
    if ($route === 'logout') {
        $_SESSION = [];
        session_destroy();
        q_redirect(q_admin_url('login'));
    }
    if (!q_admin_current()) {
        q_redirect(q_admin_url('login'));
    }

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST') {
        q_admin_check_csrf();
    }

    $page = explode('.', $route)[0];
    switch ($page) {
        case 'dashboard':
            q_admin_dashboard();
            break;
        case 'users':
            $method === 'POST' ? q_admin_users_post() : q_admin_users();
            break;
        case 'user':
            q_admin_user((int)($_GET['id'] ?? 0));
            break;
        case 'plans':
            $method === 'POST' ? q_admin_plans_post() : q_admin_plans();
            break;
        case 'tools':
            $method === 'POST' ? q_admin_tools_post() : q_admin_tools();
            break;
        case 'tool':
            q_admin_tool_edit((string)($_GET['slug'] ?? ''));
            break;
        case 'flags':
            $method === 'POST' ? q_admin_flags_post() : q_admin_flags();
            break;
        case 'settings':
            $method === 'POST' ? q_admin_settings_post() : q_admin_settings();
            break;
        case 'sms':
            $method === 'POST' ? q_admin_sms_post() : q_admin_sms();
            break;
        case 'jobs':
            $method === 'POST' ? q_admin_jobs_post() : q_admin_jobs();
            break;
        case 'job':
            q_admin_job((int)($_GET['id'] ?? 0));
            break;
        case 'announcements':
            $method === 'POST' ? q_admin_announcements_post() : q_admin_announcements();
            break;
        case 'account':
            $method === 'POST' ? q_admin_account_post() : q_admin_account();
            break;
        default:
            http_response_code(404);
            echo q_admin_page('یافت نشد', '<div class="card">صفحه پیدا نشد.</div>');
    }
}

function q_admin_setup(): void
{
    if (!empty($_POST['do_setup'])) {
        q_admin_check_csrf();
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        $p2 = (string)($_POST['password2'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_\.]{3,32}$/', $u)) {
            q_flash('نام کاربری باید ۳ تا ۳۲ کاراکتر لاتین باشد.', 'err');
        } elseif (strlen($p) < 8) {
            q_flash('رمز عبور باید حداقل ۸ کاراکتر باشد.', 'err');
        } elseif ($p !== $p2) {
            q_flash('تکرار رمز عبور مطابقت ندارد.', 'err');
        } else {
            q_db()->prepare('INSERT INTO admins (username, password_hash, created_at) VALUES (?, ?, ?)')
                ->execute([$u, password_hash($p, PASSWORD_DEFAULT), q_now()]);
            $_SESSION['admin_id'] = (int)q_db()->lastInsertId();
            q_flash('حساب مدیر ساخته شد.');
            q_redirect(q_admin_url('dashboard'));
        }
        q_redirect(q_admin_url('dashboard'));
    }
    $csrf = q_admin_csrf();
    $html = '<div class="login"><div class="card"><h2>' . q_admin_icon('shield', 19) . ' ساخت حساب مدیر</h2>'
        . '<p class="muted">این صفحه فقط یک‌بار نمایش داده می‌شود. نام کاربری و رمز عبور ادمین را تعیین کنید.</p>'
        . '<form method="post" action="/admin/?r=setup">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="do_setup" value="1">'
        . '<label>نام کاربری</label><input name="username" autocomplete="username" required>'
        . '<label>رمز عبور (حداقل ۸ کاراکتر)</label><input type="password" name="password" autocomplete="new-password" required>'
        . '<label>تکرار رمز عبور</label><input type="password" name="password2" autocomplete="new-password" required>'
        . '<div style="margin-top:14px"><button type="submit">ساخت حساب</button></div></form></div></div>';
    echo q_admin_page('نصب اولیه', $html, false);
}

function q_admin_login(): void
{
    if (q_admin_current()) {
        q_redirect(q_admin_url('dashboard'));
    }
    if (!empty($_POST['do_login'])) {
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        $key = 'adminlogin:' . q_client_ip();
        if (!q_rate_limit($key, 10, 900)) {
            q_flash('تلاش‌های ناموفق زیاد بود؛ چند دقیقه بعد دوباره تلاش کنید.', 'err');
        } else {
            $stmt = q_db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
            $stmt->execute([$u]);
            $admin = $stmt->fetch();
            if ($admin && password_verify($p, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id'];
                unset($_SESSION['csrf']);
                q_db()->prepare('UPDATE admins SET last_login_at = ? WHERE id = ?')->execute([q_now(), (int)$admin['id']]);
                q_redirect(q_admin_url('dashboard'));
            }
            q_flash('نام کاربری یا رمز عبور درست نیست.', 'err');
        }
        q_redirect(q_admin_url('login'));
    }
    $csrf = q_admin_csrf();
    $html = '<div class="login"><div class="card"><h2>' . q_admin_icon('key', 19) . ' ورود مدیر</h2>'
        . '<form method="post" action="/admin/?r=login">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="do_login" value="1">'
        . '<label>نام کاربری</label><input name="username" autocomplete="username" required>'
        . '<label>رمز عبور</label><input type="password" name="password" autocomplete="current-password" required>'
        . '<div style="margin-top:14px"><button type="submit">ورود</button></div></form></div></div>';
    echo q_admin_page('ورود', $html, false);
}

/* ------------------------------ داشبورد ------------------------------ */

function q_admin_dashboard(): void
{
    $db = q_db();
    $users = (int)$db->query('SELECT COUNT(*) c FROM users')->fetch()['c'];
    $usersToday = (int)$db->query("SELECT COUNT(*) c FROM users WHERE created_at >= '" . gmdate('Y-m-d 00:00:00') . "'")->fetch()['c'];
    $jobs = (int)$db->query('SELECT COUNT(*) c FROM ai_jobs')->fetch()['c'];
    $jobsToday = (int)$db->query("SELECT COUNT(*) c FROM ai_jobs WHERE created_at >= '" . gmdate('Y-m-d 00:00:00') . "'")->fetch()['c'];
    $queued = (int)$db->query("SELECT COUNT(*) c FROM ai_jobs WHERE status IN ('queued','processing')")->fetch()['c'];
    $failed = (int)$db->query("SELECT COUNT(*) c FROM ai_jobs WHERE status = 'failed'")->fetch()['c'];
    $smsToday = (int)$db->query("SELECT COUNT(*) c FROM sms_log WHERE created_at >= '" . gmdate('Y-m-d 00:00:00') . "'")->fetch()['c'];
    $toolsTotal = (int)$db->query('SELECT COUNT(*) c FROM ai_tools')->fetch()['c'];
    $activeTools = (int)$db->query('SELECT COUNT(*) c FROM ai_tools WHERE enabled = 1')->fetch()['c'];

    $aiReady = q_setting('ai_enabled', '0') === '1' && q_setting('ai_api_key', '') !== '' && (q_flags()['ai'] ?? false);
    $smsLive = q_setting('sms_mode', 'log') === 'live';
    $creditsOn = q_setting('credits_enabled', '0') === '1';

    $fa = static fn($n): string => q_admin_fa_num($n);
    $stat = static function (string $cls, string $icon, string $label, string $num, string $sub): string {
        return '<div class="stat ' . $cls . '"><div class="stat-top"><span class="tile">' . q_admin_icon($icon, 20) . '</span><span class="l">' . q_h($label) . '</span></div>'
            . '<div class="n">' . q_h($num) . '</div><div class="sub">' . $sub . '</div></div>';
    };

    /* دسترسی سریع */
    $html = '<div class="quick">'
        . '<a href="' . q_admin_url('tools') . '">' . q_admin_icon('sparkles', 19) . '<span>مدیریت ابزارهای هوش مصنوعی</span></a>'
        . '<a href="' . q_admin_url('jobs', ['st' => 'queued']) . '">' . q_admin_icon('activity', 19) . '<span>کارهای در انتظار (' . $fa($queued) . ')</span></a>'
        . '<a href="' . q_admin_url('announcements') . '">' . q_admin_icon('megaphone', 19) . '<span>مدیریت اعلان‌ها</span></a>'
        . '<a href="' . q_admin_url('settings') . '">' . q_admin_icon('settings', 19) . '<span>تنظیمات سرویس‌ها</span></a>'
        . '</div>';

    /* کارت‌های آماری */
    $html .= '<div class="grid">'
        . $stat('green', 'users', 'کاربران', $fa($users), 'امروز: ' . $fa($usersToday) . ' نفر')
        . $stat('blue', 'eye', 'کارهای هوش مصنوعی', $fa($jobs), 'امروز: ' . $fa($jobsToday) . ' · ناموفق: ' . $fa($failed))
        . $stat('cyan', 'clock', 'در صف / در حال اجرا', $fa($queued), 'پیامک امروز: ' . $fa($smsToday))
        . $stat('purple', 'box', 'ابزارهای فعال', $fa($activeTools), 'از ' . $fa($toolsTotal) . ' ابزار ثبت‌شده')
        . '</div>';

    /* نمودار ۱۴ روز گذشته */
    $monthNames = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    $since = gmdate('Y-m-d 00:00:00', time() - 13 * 86400);
    $stmt = $db->prepare('SELECT DATE(created_at) d, COUNT(*) c FROM ai_jobs WHERE created_at >= ? GROUP BY DATE(created_at)');
    $stmt->execute([$since]);
    $byDay = [];
    foreach ($stmt as $row) {
        $byDay[(string)$row['d']] = (int)$row['c'];
    }
    $days = [];
    $maxDay = 0;
    for ($i = 13; $i >= 0; $i--) {
        $ts = time() - $i * 86400;
        $key = gmdate('Y-m-d', $ts);
        [$jy, $jm, $jd] = q_admin_jalali((int)gmdate('Y', $ts), (int)gmdate('n', $ts), (int)gmdate('j', $ts));
        $cnt = $byDay[$key] ?? 0;
        if ($cnt > $maxDay) {
            $maxDay = $cnt;
        }
        $days[] = ['label' => $fa($jd) . ' ' . $monthNames[$jm - 1], 'count' => $cnt];
    }
    $bars = '';
    foreach ($days as $d) {
        if ($d['count'] > 0) {
            $h = $maxDay > 0 ? (int)round(150 * $d['count'] / $maxDay) : 0;
            if ($h < 8) {
                $h = 8;
            }
            $bars .= '<div class="col" title="' . q_h($d['label'] . ': ' . $fa($d['count'])) . '"><span class="bar" style="height:' . $h . 'px"></span><span class="lbl">' . q_h($d['label']) . '</span></div>';
        } else {
            $bars .= '<div class="col" title="' . q_h($d['label'] . ': ' . $fa(0)) . '"><span class="bar zero"></span><span class="lbl">' . q_h($d['label']) . '</span></div>';
        }
    }
    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('chart', 19) . ' کارهای ۱۴ روز گذشته</h2>'
        . '<a class="pill-btn" href="' . q_admin_url('jobs') . '">آمار کامل</a></div>'
        . '<div class="chart">' . $bars . '</div>'
        . '<div class="legend"><i></i> کار هوش مصنوعی در روز</div></div>';

    /* آخرین اعلان‌ها و آخرین ورودها */
    $annRows = $db->query('SELECT title, is_active, created_at FROM announcements ORDER BY id DESC LIMIT 5')->fetchAll();
    $annHtml = '';
    if (!$annRows) {
        $annHtml = '<div class="empty">اعلانی ثبت نشده است.</div>';
    } else {
        foreach ($annRows as $a) {
            $annHtml .= '<div class="list-row"><div class="who">' . q_h($a['title']) . '<small>' . q_h(q_admin_ago($a['created_at'])) . '</small></div>'
                . ((int)$a['is_active'] === 1 ? '<span class="badge on">فعال</span>' : '<span class="badge off">غیرفعال</span>') . '</div>';
        }
    }

    $loginRows = $db->query('SELECT s.ip, s.created_at, u.phone FROM sessions s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.id DESC LIMIT 6')->fetchAll();
    $loginHtml = '';
    if (!$loginRows) {
        $loginHtml = '<div class="empty">ورودی ثبت نشده است.</div>';
    } else {
        foreach ($loginRows as $l) {
            $loginHtml .= '<div class="list-row"><span class="badge on">موفق</span>'
                . '<span class="ip" style="flex:1" title="' . q_h($l['phone'] ?? '') . '">' . q_h($l['ip'] ?: '-') . '</span>'
                . '<span class="meta">' . q_h(q_admin_ago($l['created_at'])) . '</span></div>';
        }
    }

    $html .= '<div class="grid-2">'
        . '<div class="card"><div class="card-head"><h2>' . q_admin_icon('megaphone', 19) . ' آخرین اعلان‌ها</h2>'
        . '<a class="pill-btn" href="' . q_admin_url('announcements') . '">همه</a></div>' . $annHtml . '</div>'
        . '<div class="card"><div class="card-head"><h2>' . q_admin_icon('shield', 19) . ' آخرین ورودها</h2>'
        . '<a class="pill-btn" href="' . q_admin_url('account') . '">امنیت</a></div>' . $loginHtml . '</div>'
        . '</div>';

    /* وضعیت سرویس‌ها */
    $keySet = q_setting('ai_api_key', '') !== '' ? 'تنظیم شده' : 'تنظیم نشده';
    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('layers', 19) . ' وضعیت سرویس‌ها</h2></div>'
        . '<div class="status-pills">'
        . ($aiReady ? '<span class="badge on">هوش مصنوعی فعال</span>' : '<span class="badge off">هوش مصنوعی غیرفعال</span>')
        . ($smsLive ? '<span class="badge on">پیامک واقعی</span>' : '<span class="badge warn">پیامک آزمایشی</span>')
        . ($creditsOn ? '<span class="badge on">کردیت فعال</span>' : '<span class="badge off">کردیت غیرفعال</span>')
        . '</div>'
        . '<div class="muted" style="text-align:center;margin:12px 0">کلید API هوش مصنوعی: ' . q_h($keySet) . ' · کلید پیامک: ' . q_h(q_setting('sms_api_key', '') !== '' ? 'تنظیم شده' : 'تنظیم نشده')
        . ' · ابزارهای فعال: ' . $fa($activeTools) . ' از ' . $fa($toolsTotal) . '</div>'
        . '<div style="text-align:center"><a class="pill-btn" href="' . q_admin_url('settings') . '">مشاهده جزئیات</a></div></div>';

    /* آخرین کارهای هوش مصنوعی */
    $stmt = $db->query('SELECT j.id, j.tool, j.status, j.created_at, j.error, u.phone FROM ai_jobs j LEFT JOIN users u ON u.id = j.user_id ORDER BY j.id DESC LIMIT 10');
    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('activity', 19) . ' آخرین کارهای هوش مصنوعی</h2>'
        . '<a class="pill-btn" href="' . q_admin_url('jobs') . '">همه</a></div><div class="table-wrap"><table><tr><th>#</th><th>ابزار</th><th>کاربر</th><th>وضعیت</th><th>زمان</th><th></th></tr>';
    foreach ($stmt as $j) {
        $st = $j['status'] === 'done' ? 'on' : ($j['status'] === 'failed' ? 'off' : 'warn');
        $html .= '<tr><td>' . q_admin_fa_num((int)$j['id']) . '</td><td>' . q_h($j['tool']) . '</td><td dir="ltr">' . q_h($j['phone'] ?? '-') . '</td>'
            . '<td><span class="badge ' . $st . '">' . q_h($j['status']) . '</span></td><td>' . q_h(q_admin_ago($j['created_at'])) . '</td>'
            . '<td><a href="' . q_admin_url('job', ['id' => (int)$j['id']]) . '">جزئیات</a></td></tr>';
    }
    $html .= '</table></div></div>';
    echo q_admin_page('داشبورد', $html);
}

/* ------------------------------ کاربران ------------------------------ */

function q_admin_users(): void
{
    $db = q_db();
    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['p'] ?? 1));
    $per = 30;
    $where = '';
    $args = [];
    if ($q !== '') {
        $where = 'WHERE phone LIKE ? OR name LIKE ?';
        $args = ['%' . $q . '%', '%' . $q . '%'];
    }
    $c = $db->prepare("SELECT COUNT(*) c FROM users $where");
    $c->execute($args);
    $total = (int)$c->fetch()['c'];
    $stmt = $db->prepare("SELECT * FROM users $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
    $stmt->execute($args);

    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('users', 19) . ' کاربران <span class="muted">(' . q_admin_fa_num($total) . ')</span></h2></div>'
        . '<form class="row" method="get" action="/admin/">'
        . '<input type="hidden" name="r" value="users"><div><input name="q" value="' . q_h($q) . '" placeholder="جستجوی شماره یا نام"></div>'
        . '<div style="flex:0"><button type="submit">جستجو</button></div></form>'
        . '<div class="table-wrap" style="margin-top:10px"><table>'
        . '<tr><th>#</th><th>موبایل</th><th>نام</th><th>پلن</th><th>کردیت</th><th>سهمیه روزانه</th><th>وضعیت</th><th>عضویت</th></tr>';
    foreach ($stmt as $u) {
        $html .= '<tr><td>' . q_admin_fa_num((int)$u['id']) . '</td><td dir="ltr"><a href="' . q_admin_url('user', ['id' => (int)$u['id']]) . '">' . q_h($u['phone']) . '</a></td>'
            . '<td>' . q_h($u['name'] ?? '') . '</td><td>' . q_h($u['plan_slug']) . '</td><td>' . q_admin_fa_num((int)$u['credits']) . '</td>'
            . '<td>' . q_h($u['ai_daily_limit'] ?? 'پلن') . '</td>'
            . '<td>' . (!empty($u['is_blocked']) ? '<span class="badge off">مسدود</span>' : '<span class="badge on">فعال</span>') . '</td>'
            . '<td>' . q_h(mb_substr((string)$u['created_at'], 0, 10)) . '</td></tr>';
    }
    if (!$stmt->rowCount()) {
        $html .= '<tr><td colspan="8"><div class="empty">کاربری پیدا نشد.</div></td></tr>';
    }
    $html .= '</table></div>';
    if ($total > $per) {
        $pages = (int)ceil($total / $per);
        $html .= '<div class="pager">';
        for ($i = 1; $i <= $pages; $i++) {
            $url = q_admin_url('users', ['q' => $q, 'p' => $i]);
            $html .= $i === $page ? '<b>' . q_admin_fa_num($i) . '</b>' : '<a href="' . q_h($url) . '">' . q_admin_fa_num($i) . '</a>';
        }
        $html .= '</div>';
    }
    $html .= '</div>';
    echo q_admin_page('کاربران', $html);
}

function q_admin_users_post(): void
{
    $db = q_db();
    $act = (string)($_POST['act'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u) {
        q_flash('کاربر پیدا نشد.', 'err');
        q_redirect(q_admin_url('users'));
    }
    if ($act === 'block') {
        $db->prepare('UPDATE users SET is_blocked = 1 WHERE id = ?')->execute([$id]);
        $db->prepare('UPDATE sessions SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL')->execute([q_now(), $id]);
        q_flash('کاربر مسدود شد.');
    } elseif ($act === 'unblock') {
        $db->prepare('UPDATE users SET is_blocked = 0 WHERE id = ?')->execute([$id]);
        q_flash('کاربر از مسدودی خارج شد.');
    } elseif ($act === 'credits') {
        $delta = (int)($_POST['delta'] ?? 0);
        $reason = q_str((string)($_POST['reason'] ?? 'تغییر دستی توسط مدیر'), 150);
        if ($delta !== 0) {
            $db->prepare('UPDATE users SET credits = GREATEST(0, credits + ?) WHERE id = ?')->execute([$delta, $id]);
            $db->prepare('INSERT INTO credit_ledger (user_id, delta, reason, admin_id, created_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $delta, $reason, q_admin_id(), q_now()]);
            q_flash('کردیت کاربر به‌روز شد.');
        }
    } elseif ($act === 'plan') {
        $plan = q_str((string)($_POST['plan_slug'] ?? 'free'), 32);
        $days = max(0, min(3650, (int)($_POST['days'] ?? 0)));
        $exp = $days > 0 ? gmdate('Y-m-d H:i:s', time() + $days * 86400) : null;
        $db->prepare('UPDATE users SET plan_slug = ?, plan_expires_at = ? WHERE id = ?')->execute([$plan, $exp, $id]);
        q_flash('پلن کاربر تغییر کرد.');
    } elseif ($act === 'limit') {
        $lim = trim((string)($_POST['ai_daily_limit'] ?? ''));
        $db->prepare('UPDATE users SET ai_daily_limit = ? WHERE id = ?')->execute([$lim === '' ? null : (int)$lim, $id]);
        q_flash('سهمیهٔ روزانه به‌روز شد.');
    }
    q_redirect(q_admin_url('user', ['id' => $id]));
}

function q_admin_user(int $id): void
{
    $db = q_db();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u) {
        q_flash('کاربر پیدا نشد.', 'err');
        q_redirect(q_admin_url('users'));
    }
    $csrf = q_admin_csrf();
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('user', 19) . ' کاربر <span dir="ltr">' . q_h($u['phone']) . '</span> <span class="muted">#' . q_admin_fa_num($id) . '</span></h2>'
        . '<a class="pill-btn" href="' . q_admin_url('users') . '">بازگشت</a></div>'
        . '<p class="muted">نام: ' . q_h($u['name'] ?? '-') . ' · عضویت: ' . q_h($u['created_at']) . ' · آخرین بازدید: ' . q_h($u['last_seen_at'] ?? '-') . '</p></div>'
        . '<div class="grid">'
        . '<div class="card"><h2>' . q_admin_icon('shield', 18) . ' وضعیت حساب</h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '">'
        . (!empty($u['is_blocked'])
            ? '<input type="hidden" name="act" value="unblock"><button type="submit">رفع مسدودی</button>'
            : '<input type="hidden" name="act" value="block"><button class="danger" type="submit">مسدود کردن</button>')
        . '</form></div>'
        . '<div class="card"><h2>' . q_admin_icon('tag', 18) . ' کردیت <span class="muted">(فعلی: ' . q_admin_fa_num((int)$u['credits']) . ')</span></h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="act" value="credits">'
        . '<div class="row"><div><label>تغییر (+ یا -)</label><input type="number" name="delta" value="0"></div>'
        . '<div><label>دلیل</label><input name="reason" value="تغییر دستی توسط مدیر"></div><div style="flex:0"><button type="submit">اعمال</button></div></div></form></div>'
        . '<div class="card"><h2>' . q_admin_icon('sparkles', 18) . ' پلن</h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="act" value="plan">'
        . '<div class="row"><div><label>پلن</label><select name="plan_slug">';
    foreach ($db->query('SELECT slug, title FROM plans ORDER BY sort') as $p) {
        $html .= '<option value="' . q_h($p['slug']) . '"' . ($p['slug'] === $u['plan_slug'] ? ' selected' : '') . '>' . q_h($p['title']) . ' (' . q_h($p['slug']) . ')</option>';
    }
    $html .= '</select></div><div><label>مدت (روز، ۰ = بدون انقضا)</label><input type="number" name="days" value="0" min="0"></div>'
        . '<div style="flex:0"><button type="submit">ذخیره</button></div></div></form></div>'
        . '<div class="card"><h2>' . q_admin_icon('clock', 18) . ' سهمیهٔ روزانهٔ اختصاصی</h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="act" value="limit">'
        . '<label>خالی = طبق پلن</label><div class="row"><div><input type="number" name="ai_daily_limit" min="0" value="' . q_h($u['ai_daily_limit'] ?? '') . '"></div>'
        . '<div style="flex:0"><button type="submit">ذخیره</button></div></div></form></div>'
        . '</div>';

    $stmt = $db->prepare('SELECT * FROM ai_jobs WHERE user_id = ? ORDER BY id DESC LIMIT 20');
    $stmt->execute([$id]);
    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('activity', 19) . ' آخرین کارها</h2></div><div class="table-wrap"><table><tr><th>#</th><th>ابزار</th><th>وضعیت</th><th>هزینه</th><th>زمان</th></tr>';
    foreach ($stmt as $j) {
        $st = $j['status'] === 'done' ? 'on' : ($j['status'] === 'failed' ? 'off' : 'warn');
        $html .= '<tr><td><a href="' . q_admin_url('job', ['id' => (int)$j['id']]) . '">' . q_admin_fa_num((int)$j['id']) . '</a></td><td>' . q_h($j['tool']) . '</td><td><span class="badge ' . $st . '">' . q_h($j['status']) . '</span></td><td>' . q_admin_fa_num((int)$j['credits_charged']) . '</td><td>' . q_h($j['created_at']) . '</td></tr>';
    }
    if (!$stmt->rowCount()) {
        $html .= '<tr><td colspan="5"><div class="empty">کاری ثبت نشده است.</div></td></tr>';
    }
    $html .= '</table></div></div>';

    $stmt = $db->prepare('SELECT * FROM credit_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 20');
    $stmt->execute([$id]);
    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('layers', 19) . ' گردش کردیت</h2></div><div class="table-wrap"><table><tr><th>تغییر</th><th>دلیل</th><th>زمان</th></tr>';
    foreach ($stmt as $l) {
        $html .= '<tr><td dir="ltr">' . q_admin_fa_num((int)$l['delta']) . '</td><td>' . q_h($l['reason'] ?? '') . '</td><td>' . q_h($l['created_at']) . '</td></tr>';
    }
    if (!$stmt->rowCount()) {
        $html .= '<tr><td colspan="3"><div class="empty">گردشی ثبت نشده است.</div></td></tr>';
    }
    $html .= '</table></div></div>';
    echo q_admin_page('کاربر', $html);
}

/* ------------------------------ پلن‌ها ------------------------------ */

function q_admin_plans(): void
{
    $csrf = q_admin_csrf();
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('tag', 19) . ' پلن‌ها</h2></div><p class="muted">فقط دو پلن رایگان و پرو وجود دارد. تا زمان عرضه همه‌چیز رایگان است.</p></div>';
    foreach (q_db()->query('SELECT * FROM plans ORDER BY sort') as $p) {
        $feat = implode("\n", json_decode((string)$p['features_json'], true) ?: []);
        $html .= '<div class="card"><form method="post" action="/admin/?r=plans">'
            . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="slug" value="' . q_h($p['slug']) . '">'
            . '<div class="card-head"><h2>' . q_admin_icon('tag', 18) . ' ' . q_h($p['title']) . ' <span class="muted">(' . q_h($p['slug']) . ')</span></h2></div>'
            . '<div class="row"><div><label>عنوان</label><input name="title" value="' . q_h($p['title']) . '"></div>'
            . '<div><label>قیمت (تومان)</label><input type="number" name="price_toman" value="' . (int)$p['price_toman'] . '"></div>'
            . '<div><label>مدت (روز)</label><input type="number" name="days" value="' . (int)$p['days'] . '"></div>'
            . '<div><label>کردیت</label><input type="number" name="credits" value="' . (int)$p['credits'] . '"></div>'
            . '<div><label>سهمیه روزانه AI</label><input type="number" name="daily_ai_limit" value="' . (int)$p['daily_ai_limit'] . '"></div>'
            . '<div><label>ترتیب</label><input type="number" name="sort" value="' . (int)$p['sort'] . '"></div></div>'
            . '<label>ویژگی‌ها (هر خط یک مورد)</label><textarea name="features">' . q_h($feat) . '</textarea>'
            . '<label><input type="checkbox" name="is_active" value="1" style="width:auto"' . ((int)$p['is_active'] === 1 ? ' checked' : '') . '> فعال</label>'
            . '<div style="margin-top:12px"><button type="submit">ذخیره</button></div></form></div>';
    }
    echo q_admin_page('پلن‌ها', $html);
}

function q_admin_plans_post(): void
{
    $slug = q_str((string)($_POST['slug'] ?? ''), 32);
    $stmt = q_db()->prepare('SELECT * FROM plans WHERE slug = ?');
    $stmt->execute([$slug]);
    if (!$stmt->fetch()) {
        q_flash('پلن پیدا نشد.', 'err');
        q_redirect(q_admin_url('plans'));
    }
    $features = array_values(array_filter(array_map('trim', explode("\n", (string)($_POST['features'] ?? '')))));
    q_db()->prepare('UPDATE plans SET title = ?, price_toman = ?, days = ?, credits = ?, daily_ai_limit = ?, features_json = ?, is_active = ?, sort = ?, updated_at = ? WHERE slug = ?')
        ->execute([
            q_str((string)($_POST['title'] ?? $slug), 80),
            max(0, (int)($_POST['price_toman'] ?? 0)),
            max(0, (int)($_POST['days'] ?? 0)),
            max(0, (int)($_POST['credits'] ?? 0)),
            max(0, (int)($_POST['daily_ai_limit'] ?? 5)),
            json_encode($features, JSON_UNESCAPED_UNICODE),
            !empty($_POST['is_active']) ? 1 : 0,
            (int)($_POST['sort'] ?? 0),
            q_now(), $slug,
        ]);
    q_flash('پلن ذخیره شد.');
    q_redirect(q_admin_url('plans'));
}

/* ------------------------------ ابزارهای AI ------------------------------ */

function q_admin_tools(): void
{
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('sparkles', 19) . ' ابزارهای هوش مصنوعی</h2></div>'
        . '<p class="muted">برای فعال شدن هر ابزار کلید اصلی «ai» و «ai_enabled» باید فعال باشد و کلید API تنظیم شده باشد.</p>'
        . '<div class="table-wrap"><table>'
        . '<tr><th>ابزار</th><th>نوع</th><th>فعال</th><th>هزینه کردیت</th><th>روزانه</th><th>مدل</th><th></th></tr>';
    foreach (q_db()->query('SELECT * FROM ai_tools ORDER BY sort, slug') as $t) {
        $html .= '<tr><td><b>' . q_h($t['title_fa']) . '</b><div class="muted">' . q_h($t['slug']) . ' — ' . q_h($t['description_fa'] ?? '') . '</div></td>'
            . '<td>' . q_h($t['kind']) . '</td>'
            . '<td>' . ((int)$t['enabled'] === 1 ? '<span class="badge on">بله</span>' : '<span class="badge off">خیر</span>') . '</td>'
            . '<td>' . q_admin_fa_num((int)$t['credit_cost']) . '</td><td>' . q_h($t['daily_limit'] ?? '-') . '</td><td dir="ltr">' . q_h($t['model'] ?? '-') . '</td>'
            . '<td><a class="btn small ghost" href="' . q_admin_url('tool', ['slug' => $t['slug']]) . '">ویرایش</a></td></tr>';
    }
    $html .= '</table></div></div>';
    echo q_admin_page('ابزارهای هوش مصنوعی', $html);
}

function q_admin_tools_post(): void
{
    q_redirect(q_admin_url('tools'));
}

function q_admin_tool_edit(string $slug): void
{
    $tool = q_job_tool($slug);
    if (!$tool) {
        q_flash('ابزار پیدا نشد.', 'err');
        q_redirect(q_admin_url('tools'));
    }
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        q_admin_check_csrf();
        q_db()->prepare('UPDATE ai_tools SET title_fa = ?, description_fa = ?, enabled = ?, credit_cost = ?, daily_limit = ?, model = ?, endpoint_path = ?, prompt_prefix = ?, sort = ?, updated_at = ? WHERE slug = ?')
            ->execute([
                q_str((string)($_POST['title_fa'] ?? $tool['title_fa']), 120),
                q_str((string)($_POST['description_fa'] ?? ''), 255),
                !empty($_POST['enabled']) ? 1 : 0,
                max(0, (int)($_POST['credit_cost'] ?? 0)),
                trim((string)($_POST['daily_limit'] ?? '')) === '' ? null : max(0, (int)$_POST['daily_limit']),
                q_str(trim((string)($_POST['model'] ?? '')), 120) ?: null,
                q_str(trim((string)($_POST['endpoint_path'] ?? '')), 190) ?: null,
                trim((string)($_POST['prompt_prefix'] ?? '')) ?: null,
                (int)($_POST['sort'] ?? 0),
                q_now(), $slug,
            ]);
        q_flash('ابزار ذخیره شد.');
        q_redirect(q_admin_url('tools'));
    }
    $csrf = q_admin_csrf();
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('sparkles', 19) . ' ویرایش ابزار: ' . q_h($tool['title_fa']) . ' <span class="muted">(' . q_h($slug) . ')</span></h2>'
        . '<a class="pill-btn" href="' . q_admin_url('tools') . '">بازگشت</a></div>'
        . '<form method="post" action="/admin/?r=tool&slug=' . q_h($slug) . '">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '">'
        . '<div class="row"><div><label>عنوان</label><input name="title_fa" value="' . q_h($tool['title_fa']) . '"></div>'
        . '<div><label>نوع</label><input value="' . q_h($tool['kind']) . '" disabled></div>'
        . '<div><label>هزینه کردیت</label><input type="number" name="credit_cost" value="' . (int)$tool['credit_cost'] . '"></div>'
        . '<div><label>سهمیه روزانه (خالی = نامحدود)</label><input type="number" name="daily_limit" value="' . q_h($tool['daily_limit'] ?? '') . '"></div>'
        . '<div><label>ترتیب</label><input type="number" name="sort" value="' . (int)$tool['sort'] . '"></div></div>'
        . '<label>توضیح</label><input name="description_fa" value="' . q_h($tool['description_fa'] ?? '') . '">'
        . '<label>مدل (خالی = مقدار پیش‌فرض تنظیمات)</label><input dir="ltr" name="model" value="' . q_h($tool['model'] ?? '') . '">'
        . '<label>مسیر سرویس (endpoint_path) برای image_edit / audio_edit / video_gen</label><input dir="ltr" name="endpoint_path" value="' . q_h($tool['endpoint_path'] ?? '') . '" placeholder="/images/edits">'
        . '<label>دستور پیش‌فرض (prompt_prefix)</label><textarea name="prompt_prefix">' . q_h($tool['prompt_prefix'] ?? '') . '</textarea>'
        . '<label><input type="checkbox" name="enabled" value="1" style="width:auto"' . ((int)$tool['enabled'] === 1 ? ' checked' : '') . '> فعال</label>'
        . '<div style="margin-top:14px"><button type="submit">ذخیره</button> <a class="btn ghost" href="' . q_admin_url('tools') . '">بازگشت</a></div></form></div>';
    echo q_admin_page('ویرایش ابزار', $html);
}

/* ------------------------------ پرچم‌ها ------------------------------ */

function q_admin_flags(): void
{
    $csrf = q_admin_csrf();
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('flag', 19) . ' پرچم‌های قابلیت</h2></div>'
        . '<p class="muted">این پرچم‌ها به اپ گفته می‌شوند کدام بخش‌ها فعال‌اند. تا زمان تست همه خاموش بمانند.</p>'
        . '<form method="post" action="/admin/?r=flags"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><div class="table-wrap"><table><tr><th>نام</th><th>توضیح</th><th>فعال</th></tr>';
    foreach (q_db()->query('SELECT * FROM feature_flags ORDER BY name') as $f) {
        $html .= '<tr><td dir="ltr"><code>' . q_h($f['name']) . '</code></td><td>' . q_h($f['description_fa'] ?? '') . '</td>'
            . '<td><input type="checkbox" name="flags[' . q_h($f['name']) . ']" value="1" style="width:auto"' . ((int)$f['enabled'] === 1 ? ' checked' : '') . '></td></tr>';
    }
    $html .= '</table></div><div style="margin-top:14px"><button type="submit">ذخیره</button></div></form></div>';
    echo q_admin_page('پرچم‌های قابلیت', $html);
}

function q_admin_flags_post(): void
{
    $posted = is_array($_POST['flags'] ?? null) ? $_POST['flags'] : [];
    $db = q_db();
    foreach ($db->query('SELECT name FROM feature_flags') as $f) {
        $v = !empty($posted[$f['name']]) ? 1 : 0;
        $db->prepare('UPDATE feature_flags SET enabled = ?, updated_at = ? WHERE name = ?')->execute([$v, q_now(), $f['name']]);
    }
    q_flash('پرچم‌ها ذخیره شد.');
    q_redirect(q_admin_url('flags'));
}

/* ------------------------------ تنظیمات ------------------------------ */

function q_admin_settings(): void
{
    $csrf = q_admin_csrf();
    $s = q_settings();
    $val = static fn(string $k, string $d = ''): string => (string)($s[$k] ?? $d);
    $secretState = static fn(string $k): string => $val($k) !== '' ? '<span class="badge on">تنظیم شده</span>' : '<span class="badge off">تنظیم نشده</span>';
    $check = static fn(string $k): string => $val($k, '0') === '1' ? ' checked' : '';

    $html = '<form method="post" action="/admin/?r=settings"><input type="hidden" name="csrf" value="' . q_h($csrf) . '">';

    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('settings', 19) . ' عمومی</h2></div><div class="row">'
        . '<div><label>نام اپ</label><input name="s[app_name]" value="' . q_h($val('app_name', 'قابچی')) . '"></div>'
        . '<div><label>حداقل نسخه اپ</label><input type="number" name="s[app_min_version]" value="' . q_h($val('app_min_version', '1')) . '"></div>'
        . '<div><label>آخرین نسخه اپ (versionCode)</label><input type="number" name="s[app_latest_version]" value="' . q_h($val('app_latest_version', '0')) . '"></div>'
        . '<div><label>لینک دانلود اپ</label><input dir="ltr" name="s[app_download_url]" value="' . q_h($val('app_download_url')) . '"></div>'
        . '<div><label>تلفن پشتیبانی</label><input dir="ltr" name="s[support_phone]" value="' . q_h($val('support_phone')) . '"></div>'
        . '</div><label><input type="checkbox" name="s[maintenance]" value="1" style="width:auto"' . $check('maintenance') . '> حالت تعمیر (همه APIها بسته می‌شود)</label>'
        . '<label><input type="checkbox" name="s[signup_enabled]" value="1" style="width:auto"' . ($val('signup_enabled', '1') === '1' ? ' checked' : '') . '> ثبت‌نام کاربر جدید</label>'
        . '<label><input type="checkbox" name="s[credits_enabled]" value="1" style="width:auto"' . $check('credits_enabled') . '> کسر کردیت (تا زمان عرضه خاموش بماند)</label>'
        . '</div>';

    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('sparkles', 19) . ' هوش مصنوعی (آبان AI / OpenAI-compatible)</h2></div>'
        . '<label><input type="checkbox" name="s[ai_enabled]" value="1" style="width:auto"' . $check('ai_enabled') . '> ai_enabled — کلید اصلی API هوش مصنوعی</label>'
        . '<div class="row"><div><label>آدرس پایه API</label><input dir="ltr" name="s[ai_base_url]" value="' . q_h($val('ai_base_url', 'https://api.aban.ai/v1')) . '"></div>'
        . '<div><label>کلید API ' . $secretState('ai_api_key') . '</label><input type="password" dir="ltr" name="s_ai_api_key" placeholder="خالی = بدون تغییر" autocomplete="off"></div></div>'
        . '<div class="row"><div><label>مدل چت/متن</label><input dir="ltr" name="s[ai_chat_model]" value="' . q_h($val('ai_chat_model')) . '"></div>'
        . '<div><label>مدل ترجمه (خالی = مدل چت)</label><input dir="ltr" name="s[ai_translate_model]" value="' . q_h($val('ai_translate_model')) . '"></div>'
        . '<div><label>مدل گفتار به متن (STT)</label><input dir="ltr" name="s[ai_stt_model]" value="' . q_h($val('ai_stt_model')) . '"></div></div>'
        . '<div class="row"><div><label>مدل تصویر</label><input dir="ltr" name="s[ai_image_model]" value="' . q_h($val('ai_image_model')) . '"></div>'
        . '<div><label>مدل گفتار (TTS)</label><input dir="ltr" name="s[ai_tts_model]" value="' . q_h($val('ai_tts_model')) . '"></div>'
        . '<div><label>مدل ویدیو</label><input dir="ltr" name="s[ai_video_model]" value="' . q_h($val('ai_video_model')) . '"></div>'
        . '<div><label>مهلت پاسخ (ثانیه)</label><input type="number" name="s[ai_timeout]" value="' . q_h($val('ai_timeout', '120')) . '"></div></div>'
        . '<div class="row"><div><label>سهمیه روزانه رایگان</label><input type="number" name="s[free_daily_ai_limit]" value="' . q_h($val('free_daily_ai_limit', '5')) . '"></div>'
        . '<div><label>سهمیه روزانه پرو</label><input type="number" name="s[pro_daily_ai_limit]" value="' . q_h($val('pro_daily_ai_limit', '50')) . '"></div>'
        . '<div><label>حداکثر حجم آپلود (مگابایت)</label><input type="number" name="s[max_upload_mb]" value="' . q_h($val('max_upload_mb', '60')) . '"></div></div>'
        . '<p class="muted">مسیرهای سازگار OpenAI: <code>/chat/completions</code> · <code>/audio/transcriptions</code> · <code>/images/generations</code> · <code>/audio/speech</code></p></div>';

    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('sms', 19) . ' پیامک (ippanel.com)</h2></div>'
        . '<div class="row"><div><label>حالت ارسال</label><select name="s[sms_mode]"><option value="log"' . ($val('sms_mode', 'log') !== 'live' ? ' selected' : '') . '>آزمایشی (بدون ارسال واقعی)</option><option value="live"' . ($val('sms_mode') === 'live' ? ' selected' : '') . '>واقعی (live)</option></select></div>'
        . '<div><label>آدرس پایه</label><input dir="ltr" name="s[sms_base_url]" value="' . q_h($val('sms_base_url', 'https://edge.ippanel.com/v1')) . '"></div>'
        . '<div><label>کلید API ' . $secretState('sms_api_key') . '</label><input type="password" dir="ltr" name="s_sms_api_key" placeholder="خالی = بدون تغییر" autocomplete="off"></div></div>'
        . '<div class="row"><div><label>شماره فرستنده (webservice)</label><input dir="ltr" name="s[sms_webservice_from]" value="' . q_h($val('sms_webservice_from')) . '" placeholder="+983000505"></div>'
        . '<div><label>شماره فرستنده (قدیمی)</label><input dir="ltr" name="s[sms_sender]" value="' . q_h($val('sms_sender')) . '"></div>'
        . '<div><label>نوع هدر احراز</label><select name="s[sms_auth_scheme]"><option value="raw"' . ($val('sms_auth_scheme', 'raw') !== 'bearer' ? ' selected' : '') . '>Authorization: TOKEN</option><option value="bearer"' . ($val('sms_auth_scheme') === 'bearer' ? ' selected' : '') . '>Authorization: Bearer TOKEN</option></select></div></div>'
        . '<div class="row"><div><label>ارسال با الگو (pattern)</label><select name="s[sms_pattern_enabled]"><option value="0"' . ($val('sms_pattern_enabled', '0') !== '1' ? ' selected' : '') . '>خیر (webservice)</option><option value="1"' . ($val('sms_pattern_enabled') === '1' ? ' selected' : '') . '>بله (pattern)</option></select></div>'
        . '<div><label>کد الگو</label><input dir="ltr" name="s[sms_pattern_code]" value="' . q_h($val('sms_pattern_code')) . '"></div>'
        . '<div><label>نام پارامتر در الگو</label><input dir="ltr" name="s[sms_pattern_param]" value="' . q_h($val('sms_pattern_param', 'code')) . '"></div></div>'
        . '<label>متن پیامک کد ورود</label><textarea name="s[sms_otp_text]">' . q_h($val('sms_otp_text', 'کد ورود شما به قابچی: {code}')) . '</textarea>'
        . '<div class="row"><div><label>طول کد</label><input type="number" name="s[otp_length]" min="4" max="8" value="' . q_h($val('otp_length', '5')) . '"></div>'
        . '<div><label>اعتبار کد (ثانیه)</label><input type="number" name="s[otp_ttl_seconds]" value="' . q_h($val('otp_ttl_seconds', '120')) . '"></div></div>'
        . '<label><input type="checkbox" name="s[otp_test_code_visible]" value="1" style="width:auto"' . ($val('otp_test_code_visible', '1') === '1' ? ' checked' : '') . '> در حالت آزمایشی کد تست در پاسخ API برگردد (فقط برای تست)</label></div>';

    $html .= '<div style="margin-bottom:20px"><button type="submit">ذخیرهٔ تنظیمات</button></div></form>';
    echo q_admin_page('تنظیمات', $html);
}

function q_admin_settings_post(): void
{
    $posted = is_array($_POST['s'] ?? null) ? $_POST['s'] : [];
    $boolKeys = ['maintenance', 'signup_enabled', 'credits_enabled', 'ai_enabled', 'otp_test_code_visible'];
    $allowed = [
        'app_name', 'app_min_version', 'app_latest_version', 'app_download_url', 'support_phone', 'maintenance', 'signup_enabled', 'credits_enabled',
        'ai_enabled', 'ai_base_url', 'ai_chat_model', 'ai_translate_model', 'ai_stt_model', 'ai_image_model', 'ai_tts_model', 'ai_video_model',
        'ai_timeout', 'free_daily_ai_limit', 'pro_daily_ai_limit', 'max_upload_mb',
        'sms_mode', 'sms_base_url', 'sms_webservice_from', 'sms_sender', 'sms_auth_scheme', 'sms_pattern_enabled', 'sms_pattern_code',
        'sms_pattern_param', 'sms_otp_text', 'otp_length', 'otp_ttl_seconds', 'otp_test_code_visible', 'app_download_url',
    ];
    foreach ($allowed as $k) {
        if (in_array($k, $boolKeys, true)) {
            q_set_setting($k, !empty($posted[$k]) ? '1' : '0');
        } elseif (array_key_exists($k, $posted)) {
            $v = trim((string)$posted[$k]);
            if (in_array($k, ['sms_mode'], true) && !in_array($v, ['log', 'test', 'live'], true)) {
                $v = 'log';
            }
            if (in_array($k, ['sms_auth_scheme'], true) && !in_array($v, ['raw', 'bearer'], true)) {
                $v = 'raw';
            }
            q_set_setting($k, mb_substr($v, 0, 4000));
        }
    }
    // پنهان‌ها: فقط اگر مقدار جدید وارد شده باشد
    foreach (['ai_api_key' => 's_ai_api_key', 'sms_api_key' => 's_sms_api_key'] as $settingKey => $field) {
        $new = trim((string)($_POST[$field] ?? ''));
        if ($new !== '') {
            q_set_setting($settingKey, q_encrypt($new));
        }
    }
    q_flash('تنظیمات ذخیره شد.');
    q_redirect(q_admin_url('settings'));
}

/* ------------------------------ پیامک‌ها ------------------------------ */

function q_admin_sms(): void
{
    $csrf = q_admin_csrf();
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('sms', 19) . ' ارسال آزمایشی پیامک</h2>'
        . (q_setting('sms_mode', 'log') === 'live' ? '<span class="badge on">ارسال واقعی</span>' : '<span class="badge warn">آزمایشی</span>') . '</div>'
        . '<form method="post" action="/admin/?r=sms" class="row">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="test">'
        . '<div><label>شماره موبایل</label><input dir="ltr" name="phone" placeholder="09123456789"></div>'
        . '<div><label>متن</label><input name="message" value="پیام آزمایشی قابچی"></div>'
        . '<div style="flex:0"><button type="submit">ارسال</button></div></form>'
        . '<p class="muted" style="margin:10px 0 0">حالت فعلی: ' . (q_setting('sms_mode', 'log') === 'live' ? 'ارسال واقعی' : 'آزمایشی (فقط ثبت در لاگ)') . '</p></div>';

    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('inbox', 19) . ' آخرین پیامک‌ها</h2></div><div class="table-wrap"><table><tr><th>#</th><th>شماره</th><th>کاربرد</th><th>وضعیت</th><th>متن</th><th>زمان</th></tr>';
    $rows = q_db()->query('SELECT * FROM sms_log ORDER BY id DESC LIMIT 60');
    foreach ($rows as $r) {
        $st = $r['status'] === 'sent' ? 'on' : ($r['status'] === 'test' ? 'warn' : 'off');
        $html .= '<tr><td>' . q_admin_fa_num((int)$r['id']) . '</td><td dir="ltr">' . q_h($r['phone']) . '</td><td>' . q_h($r['purpose']) . '</td>'
            . '<td><span class="badge ' . $st . '">' . q_h($r['status']) . '</span></td>'
            . '<td>' . q_h(mb_substr((string)$r['message'], 0, 100)) . '</td><td>' . q_h($r['created_at']) . '</td></tr>';
    }
    if (!$rows->rowCount()) {
        $html .= '<tr><td colspan="6"><div class="empty">پیامکی ثبت نشده است.</div></td></tr>';
    }
    $html .= '</table></div></div>';
    echo q_admin_page('پیامک‌ها', $html);
}

function q_admin_sms_post(): void
{
    $phone = q_normalize_phone((string)($_POST['phone'] ?? ''));
    if (!$phone) {
        q_flash('شماره معتبر نیست.', 'err');
        q_redirect(q_admin_url('sms'));
    }
    $msg = q_str((string)($_POST['message'] ?? ''), 300);
    $res = q_sms_send($phone, $msg, 'admin_test');
    q_flash($res['ok'] ? ('نتیجه: ' . $res['message']) : ('خطا: ' . $res['message']), $res['ok'] ? 'ok' : 'err');
    q_redirect(q_admin_url('sms'));
}

/* ------------------------------ کارها ------------------------------ */

function q_admin_jobs(): void
{
    $csrf = q_admin_csrf();
    $filter = (string)($_GET['st'] ?? '');
    $where = '';
    $args = [];
    if (in_array($filter, ['queued', 'processing', 'done', 'failed'], true)) {
        $where = 'WHERE j.status = ?';
        $args = [$filter];
    }
    $tabs = ['' => 'همه', 'queued' => 'در صف', 'processing' => 'در حال اجرا', 'done' => 'موفق', 'failed' => 'ناموفق'];
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('activity', 19) . ' کارهای هوش مصنوعی</h2>'
        . '<form method="post" action="/admin/?r=jobs"><input type="hidden" name="csrf" value="' . q_h($csrf) . '">'
        . '<input type="hidden" name="act" value="work"><button class="small" type="submit">پردازش کارهای در صف</button></form></div>'
        . '<div class="filters">';
    foreach ($tabs as $k => $lbl) {
        $html .= '<a href="' . q_admin_url('jobs', $k === '' ? [] : ['st' => $k]) . '"' . ($filter === $k ? ' style="background:var(--blue);color:#fff"' : '') . '>' . q_h($lbl) . '</a>';
    }
    $html .= '</div><div class="table-wrap"><table><tr><th>#</th><th>ابزار</th><th>کاربر</th><th>وضعیت</th><th>زمان اجرا</th><th>خطا</th><th>زمان</th></tr>';
    $stmt = q_db()->prepare("SELECT j.*, u.phone FROM ai_jobs j LEFT JOIN users u ON u.id = j.user_id $where ORDER BY j.id DESC LIMIT 80");
    $stmt->execute($args);
    foreach ($stmt as $j) {
        $st = $j['status'] === 'done' ? 'on' : ($j['status'] === 'failed' ? 'off' : 'warn');
        $html .= '<tr><td><a href="' . q_admin_url('job', ['id' => (int)$j['id']]) . '">' . q_admin_fa_num((int)$j['id']) . '</a></td>'
            . '<td>' . q_h($j['tool']) . '</td><td dir="ltr">' . q_h($j['phone'] ?? '-') . '</td>'
            . '<td><span class="badge ' . $st . '">' . q_h($j['status']) . '</span></td>'
            . '<td>' . ($j['latency_ms'] !== null ? ((int)$j['latency_ms'] . ' ms') : '-') . '</td>'
            . '<td>' . q_h(mb_substr((string)($j['error'] ?? ''), 0, 80)) . '</td><td>' . q_h($j['created_at']) . '</td></tr>';
    }
    if (!$stmt->rowCount()) {
        $html .= '<tr><td colspan="7"><div class="empty">کاری ثبت نشده است.</div></td></tr>';
    }
    $html .= '</table></div></div>';
    echo q_admin_page('کارهای هوش مصنوعی', $html);
}

function q_admin_jobs_post(): void
{
    if (($_POST['act'] ?? '') === 'retry') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = q_db()->prepare('SELECT * FROM ai_jobs WHERE id = ?');
        $stmt->execute([$id]);
        $j = $stmt->fetch();
        if ($j) {
            q_db()->prepare('UPDATE ai_jobs SET status = ?, error = NULL, attempts = 0, finished_at = NULL WHERE id = ?')->execute(['queued', $id]);
            q_flash('کار #' . $id . ' دوباره در صف قرار گرفت.');
        }
        q_redirect(q_admin_url('job', ['id' => $id]));
    }
    if (($_POST['act'] ?? '') === 'work') {
        $n = q_jobs_work(2);
        q_flash('پردازش انجام شد: ' . $n . ' کار.');
    }
    q_redirect(q_admin_url('jobs'));
}

function q_admin_job(int $id): void
{
    $stmt = q_db()->prepare('SELECT j.*, u.phone FROM ai_jobs j LEFT JOIN users u ON u.id = j.user_id WHERE j.id = ?');
    $stmt->execute([$id]);
    $j = $stmt->fetch();
    if (!$j) {
        q_flash('کار پیدا نشد.', 'err');
        q_redirect(q_admin_url('jobs'));
    }
    $csrf = q_admin_csrf();
    $st = $j['status'] === 'done' ? 'on' : ($j['status'] === 'failed' ? 'off' : 'warn');
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('activity', 19) . ' کار #' . q_admin_fa_num($id) . ' — ' . q_h($j['tool']) . '</h2>'
        . '<a class="pill-btn" href="' . q_admin_url('jobs') . '">بازگشت</a></div>'
        . '<div class="table-wrap"><table><tr><td>کاربر</td><td dir="ltr">' . q_h($j['phone'] ?? '-') . '</td></tr>'
        . '<tr><td>وضعیت</td><td><span class="badge ' . $st . '">' . q_h($j['status']) . '</span></td></tr>'
        . '<tr><td>مدل</td><td dir="ltr">' . q_h($j['model'] ?? '-') . '</td></tr>'
        . '<tr><td>پارامترها</td><td class="mono">' . q_h($j['params_json'] ?? '-') . '</td></tr>'
        . '<tr><td>درخواست</td><td>' . q_h($j['prompt'] ?? '-') . '</td></tr>'
        . '<tr><td>خطا</td><td class="err">' . q_h($j['error'] ?? '-') . '</td></tr>'
        . '<tr><td>زمان اجرا</td><td>' . q_h($j['latency_ms'] ?? '-') . ' ms · تلاش ' . q_admin_fa_num((int)$j['attempts']) . '</td></tr>'
        . '<tr><td>ایجاد / پایان</td><td>' . q_h($j['created_at']) . ' / ' . q_h($j['finished_at'] ?? '-') . '</td></tr></table></div>'
        . '<details style="margin-top:10px"><summary>نتیجه خام</summary><div class="mono">' . q_h((string)($j['result_json'] ?? '')) . '</div></details>'
        . '<hr><form method="post" action="/admin/?r=jobs" style="display:inline"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="retry"><input type="hidden" name="id" value="' . $id . '"><button type="submit">اجرای دوباره</button></form> '
        . '<form method="post" action="/admin/?r=jobs" style="display:inline"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="work"><button class="ghost" type="submit">پردازش صف</button></form> '
        . '<a class="btn ghost" href="' . q_admin_url('jobs') . '">بازگشت</a></div>';
    echo q_admin_page('کار #' . $id, $html);
}

/* ------------------------------ اعلان‌ها ------------------------------ */

function q_admin_announcements(): void
{
    $csrf = q_admin_csrf();
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('megaphone', 19) . ' اعلان جدید</h2></div><form method="post" action="/admin/?r=announcements">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="add">'
        . '<label>عنوان</label><input name="title" required><label>متن</label><textarea name="body" required></textarea>'
        . '<div style="margin-top:12px"><button type="submit">افزودن</button></div></form></div>';
    $html .= '<div class="card"><div class="card-head"><h2>' . q_admin_icon('megaphone', 19) . ' اعلان‌ها</h2></div><div class="table-wrap"><table><tr><th>#</th><th>عنوان</th><th>متن</th><th>فعال</th><th>زمان</th><th></th></tr>';
    $rows = q_db()->query('SELECT * FROM announcements ORDER BY id DESC LIMIT 50');
    foreach ($rows as $a) {
        $html .= '<tr><td>' . q_admin_fa_num((int)$a['id']) . '</td><td>' . q_h($a['title']) . '</td><td>' . q_h(mb_substr((string)$a['body'], 0, 120)) . '</td>'
            . '<td>' . ((int)$a['is_active'] === 1 ? '<span class="badge on">بله</span>' : '<span class="badge off">خیر</span>') . '</td><td>' . q_h($a['created_at']) . '</td>'
            . '<td><form method="post" action="/admin/?r=announcements" style="display:inline"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="' . (int)$a['id'] . '"><button class="small ghost" type="submit">تغییر</button></form> '
            . '<form method="post" action="/admin/?r=announcements" style="display:inline"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="' . (int)$a['id'] . '"><button class="small danger" type="submit">حذف</button></form></td></tr>';
    }
    if (!$rows->rowCount()) {
        $html .= '<tr><td colspan="6"><div class="empty">اعلانی ثبت نشده است.</div></td></tr>';
    }
    $html .= '</table></div></div>';
    echo q_admin_page('اعلان‌ها', $html);
}

function q_admin_announcements_post(): void
{
    $act = (string)($_POST['act'] ?? '');
    $db = q_db();
    if ($act === 'add') {
        $title = q_str((string)($_POST['title'] ?? ''), 190);
        $body = trim((string)($_POST['body'] ?? ''));
        if ($title !== '' && $body !== '') {
            $db->prepare('INSERT INTO announcements (title, body, is_active, created_at) VALUES (?, ?, 1, ?)')->execute([$title, $body, q_now()]);
            q_flash('اعلان افزوده شد.');
        }
    } elseif ($act === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('UPDATE announcements SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    } elseif ($act === 'del') {
        $db->prepare('DELETE FROM announcements WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        q_flash('حذف شد.');
    }
    q_redirect(q_admin_url('announcements'));
}

/* ------------------------------ حساب مدیر ------------------------------ */

function q_admin_account(): void
{
    $csrf = q_admin_csrf();
    $html = '<div class="card"><div class="card-head"><h2>' . q_admin_icon('shield', 19) . ' تغییر رمز عبور</h2></div><form method="post" action="/admin/?r=account">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '">'
        . '<label>رمز فعلی</label><input type="password" name="current" required autocomplete="current-password">'
        . '<label>رمز جدید (حداقل ۸ کاراکتر)</label><input type="password" name="new" required autocomplete="new-password">'
        . '<label>تکرار رمز جدید</label><input type="password" name="new2" required autocomplete="new-password">'
        . '<div style="margin-top:14px"><button type="submit">تغییر رمز</button></div></form></div>';
    echo q_admin_page('حساب مدیر', $html);
}

function q_admin_account_post(): void
{
    $admin = q_admin_current();
    $cur = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    $new2 = (string)($_POST['new2'] ?? '');
    if (!$admin || !password_verify($cur, $admin['password_hash'])) {
        q_flash('رمز فعلی درست نیست.', 'err');
    } elseif (strlen($new) < 8) {
        q_flash('رمز جدید باید حداقل ۸ کاراکتر باشد.', 'err');
    } elseif ($new !== $new2) {
        q_flash('تکرار رمز جدید مطابقت ندارد.', 'err');
    } else {
        q_db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$admin['id']]);
        q_flash('رمز عبور تغییر کرد.');
    }
    q_redirect(q_admin_url('account'));
}

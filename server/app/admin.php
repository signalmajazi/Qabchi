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

function q_admin_page(string $title, string $content, bool $nav = true): string
{
    $admin = q_admin_current();
    $flash = q_flash_take();
    $flashHtml = '';
    foreach ($flash as $f) {
        $flashHtml .= '<div class="flash ' . q_h($f['t']) . '">' . q_h($f['m']) . '</div>';
    }
    $navHtml = '';
    if ($nav && $admin) {
        $r = (string)($_GET['r'] ?? 'dashboard');
        $items = [
            'dashboard' => 'داشبورد',
            'users' => 'کاربران',
            'jobs' => 'کارهای هوش مصنوعی',
            'tools' => 'ابزارهای هوش مصنوعی',
            'flags' => 'پرچم‌های قابلیت',
            'settings' => 'تنظیمات',
            'sms' => 'پیامک‌ها',
            'plans' => 'پلن‌ها',
            'announcements' => 'اعلان‌ها',
            'account' => 'حساب مدیر',
        ];
        $cur = explode('.', $r)[0];
        if ($cur === 'tool') {
            $cur = 'tools';
        }
        if ($cur === 'job') {
            $cur = 'jobs';
        }
        $navHtml .= '<nav class="nav">';
        foreach ($items as $k => $label) {
            $navHtml .= '<a class="' . ($cur === $k ? 'active' : '') . '" href="' . q_admin_url($k) . '">' . q_h($label) . '</a>';
        }
        $navHtml .= '<a class="logout" href="' . q_admin_url('logout') . '">خروج</a></nav>';
    }
    $css = <<<'CSS'
*{box-sizing:border-box}
body{margin:0;font-family:Tahoma,Vazirmatn,"Segoe UI",sans-serif;background:#0f1220;color:#e8eaf6;direction:rtl;font-size:14px}
a{color:#7db4ff;text-decoration:none}
.top{background:linear-gradient(135deg,#1b2340,#2a1b4a);padding:12px 20px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #2b3357}
.top h1{margin:0;font-size:18px;letter-spacing:.3px}
.top .ver{color:#8f98c4;font-size:12px}
.wrap{max-width:1180px;margin:0 auto;padding:18px}
.nav{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 16px;background:#161b33;border:1px solid #283056;border-radius:12px;padding:8px}
.nav a{padding:8px 12px;border-radius:8px;color:#c8cff0;font-size:13px}
.nav a.active{background:#3b4fd8;color:#fff}
.nav a.logout{margin-inline-start:auto;color:#ff9ea8}
.card{background:#161b33;border:1px solid #283056;border-radius:12px;padding:16px;margin-bottom:14px}
.card h2{margin:0 0 12px;font-size:16px;color:#fff}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
.stat{background:#1d2444;border:1px solid #2f3966;border-radius:12px;padding:14px}
.stat .n{font-size:22px;font-weight:bold;color:#fff}
.stat .l{color:#9aa5d6;font-size:12px;margin-top:4px}
table{width:100%;border-collapse:collapse}
th,td{padding:8px 6px;border-bottom:1px solid #283056;text-align:right;vertical-align:top}
th{color:#9aa5d6;font-weight:normal;font-size:12px}
input,select,textarea{background:#0f1429;border:1px solid #35406f;color:#e8eaf6;border-radius:8px;padding:8px 10px;font-family:inherit;font-size:13px;width:100%}
textarea{min-height:70px}
label{display:block;margin:10px 0 4px;color:#9aa5d6;font-size:12px}
button,.btn{background:#3b4fd8;color:#fff;border:0;border-radius:8px;padding:8px 14px;cursor:pointer;font-family:inherit;font-size:13px;display:inline-block}
button.ghost,.btn.ghost{background:#2a3358;color:#c8cff0}
button.danger,.btn.danger{background:#7a2740}
button.small,.btn.small{padding:4px 9px;font-size:12px}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.row>div{flex:1;min-width:160px}
.flash{padding:10px 14px;border-radius:10px;margin-bottom:12px}
.flash.ok{background:#173c2a;border:1px solid #246a45}
.flash.err{background:#431a26;border:1px solid #8a2d48}
.err{color:#ff9ea8}
.muted{color:#8f98c4;font-size:12px}
.badge{display:inline-block;padding:2px 8px;border-radius:20px;font-size:11px;background:#2a3358}
.badge.on{background:#1e5b3a}
.badge.off{background:#4a2333}
.badge.warn{background:#5b4a1e}
.mono{direction:ltr;text-align:left;font-family:monospace;font-size:12px;white-space:pre-wrap;word-break:break-word}
.login{max-width:400px;margin:60px auto}
.pager{display:flex;gap:8px;margin-top:12px;align-items:center}
hr{border:0;border-top:1px solid #283056;margin:14px 0}
details summary{cursor:pointer;color:#7db4ff}
code{background:#0f1429;padding:1px 5px;border-radius:4px;direction:ltr;display:inline-block}
CSS;
    $site = q_h(q_setting('app_name', 'قابچی'));
    return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . q_h($title) . ' — پنل ' . $site . '</title><style>' . $css . '</style></head><body>'
        . '<div class="top"><h1>' . $site . ' — پنل مدیریت</h1><span class="ver">نسخه ' . q_h(QABCHI_VERSION) . ' · ' . q_h($admin['username'] ?? '') . '</span></div>'
        . '<div class="wrap">' . $navHtml . $flashHtml . $content . '</div></body></html>';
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
    $html = '<div class="login"><div class="card"><h2>ساخت حساب مدیر</h2>'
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
    $html = '<div class="login"><div class="card"><h2>ورود مدیر</h2>'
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

    $aiReady = q_setting('ai_enabled', '0') === '1' && q_setting('ai_api_key', '') !== '' && (q_flags()['ai'] ?? false);
    $smsLive = q_setting('sms_mode', 'log') === 'live';
    $activeTools = (int)$db->query('SELECT COUNT(*) c FROM ai_tools WHERE enabled = 1')->fetch()['c'];

    $html = '<div class="grid">'
        . '<div class="stat"><div class="n">' . $users . '</div><div class="l">کل کاربران (' . $usersToday . ' امروز)</div></div>'
        . '<div class="stat"><div class="n">' . $jobs . '</div><div class="l">کل کارهای AI (' . $jobsToday . ' امروز)</div></div>'
        . '<div class="stat"><div class="n">' . $queued . '</div><div class="l">در صف / در حال اجرا</div></div>'
        . '<div class="stat"><div class="n">' . $failed . '</div><div class="l">ناموفق</div></div>'
        . '<div class="stat"><div class="n">' . $smsToday . '</div><div class="l">پیامک امروز</div></div>'
        . '</div>';

    $html .= '<div class="card"><h2>وضعیت سرویس‌ها</h2><table>'
        . '<tr><td>هوش مصنوعی</td><td>' . ($aiReady ? '<span class="badge on">فعال</span>' : '<span class="badge off">غیرفعال</span>') . '</td>'
        . '<td>کلید API: ' . (q_setting('ai_api_key', '') !== '' ? 'تنظیم شده' : 'تنظیم نشده') . ' · ابزارهای فعال: ' . $activeTools . '</td></tr>'
        . '<tr><td>پیامک (ippanel)</td><td>' . ($smsLive ? '<span class="badge on">ارسال واقعی</span>' : '<span class="badge warn">حالت آزمایشی</span>') . '</td>'
        . '<td>کلید: ' . (q_setting('sms_api_key', '') !== '' ? 'تنظیم شده' : 'تنظیم نشده') . '</td></tr>'
        . '<tr><td>کردیت</td><td>' . (q_setting('credits_enabled', '0') === '1' ? '<span class="badge on">فعال</span>' : '<span class="badge off">غیرفعال</span>') . '</td><td>تا زمان عرضه غیرفعال بماند</td></tr>'
        . '</table></div>';

    $stmt = $db->query('SELECT j.id, j.tool, j.status, j.created_at, j.error, u.phone FROM ai_jobs j LEFT JOIN users u ON u.id = j.user_id ORDER BY j.id DESC LIMIT 10');
    $html .= '<div class="card"><h2>آخرین کارهای هوش مصنوعی</h2><table><tr><th>#</th><th>ابزار</th><th>کاربر</th><th>وضعیت</th><th>زمان</th><th></th></tr>';
    foreach ($stmt as $j) {
        $html .= '<tr><td>' . (int)$j['id'] . '</td><td>' . q_h($j['tool']) . '</td><td>' . q_h($j['phone'] ?? '-') . '</td><td>' . q_h($j['status']) . '</td><td>' . q_h($j['created_at']) . '</td>'
            . '<td><a href="' . q_admin_url('job', ['id' => (int)$j['id']]) . '">جزئیات</a></td></tr>';
    }
    $html .= '</table></div>';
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

    $html = '<div class="card"><h2>کاربران (' . $total . ')</h2><form class="row" method="get" action="/admin/">'
        . '<input type="hidden" name="r" value="users"><div><input name="q" value="' . q_h($q) . '" placeholder="جستجوی شماره یا نام"></div>'
        . '<div style="flex:0"><button type="submit">جستجو</button></div></form><hr><table>'
        . '<tr><th>#</th><th>موبایل</th><th>نام</th><th>پلن</th><th>کردیت</th><th>سهمیه روزانه</th><th>وضعیت</th><th>عضویت</th></tr>';
    foreach ($stmt as $u) {
        $html .= '<tr><td>' . (int)$u['id'] . '</td><td><a href="' . q_admin_url('user', ['id' => (int)$u['id']]) . '">' . q_h($u['phone']) . '</a></td>'
            . '<td>' . q_h($u['name'] ?? '') . '</td><td>' . q_h($u['plan_slug']) . '</td><td>' . (int)$u['credits'] . '</td>'
            . '<td>' . q_h($u['ai_daily_limit'] ?? 'پلن') . '</td>'
            . '<td>' . (!empty($u['is_blocked']) ? '<span class="badge off">مسدود</span>' : '<span class="badge on">فعال</span>') . '</td>'
            . '<td>' . q_h(mb_substr((string)$u['created_at'], 0, 10)) . '</td></tr>';
    }
    $html .= '</table>';
    if ($total > $per) {
        $pages = (int)ceil($total / $per);
        $html .= '<div class="pager">';
        for ($i = 1; $i <= $pages; $i++) {
            $url = q_admin_url('users', ['q' => $q, 'p' => $i]);
            $html .= $i === $page ? '<b>' . $i . '</b>' : '<a href="' . q_h($url) . '">' . $i . '</a>';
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
    $html = '<div class="card"><h2>کاربر ' . q_h($u['phone']) . ' <span class="muted">#' . $id . '</span></h2>'
        . '<p class="muted">نام: ' . q_h($u['name'] ?? '-') . ' · عضویت: ' . q_h($u['created_at']) . ' · آخرین بازدید: ' . q_h($u['last_seen_at'] ?? '-') . '</p>'
        . '<div class="grid">'
        . '<div class="card"><h2>وضعیت حساب</h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '">'
        . (!empty($u['is_blocked'])
            ? '<input type="hidden" name="act" value="unblock"><button type="submit">رفع مسدودی</button>'
            : '<input type="hidden" name="act" value="block"><button class="danger" type="submit">مسدود کردن</button>')
        . '</form></div>'
        . '<div class="card"><h2>کردیت (فعلی: ' . (int)$u['credits'] . ')</h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="act" value="credits">'
        . '<div class="row"><div><label>تغییر (+ یا -)</label><input type="number" name="delta" value="0"></div>'
        . '<div><label>دلیل</label><input name="reason" value="تغییر دستی توسط مدیر"></div><div style="flex:0"><button type="submit">اعمال</button></div></div></form></div>'
        . '<div class="card"><h2>پلن</h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="act" value="plan">'
        . '<div class="row"><div><label>پلن</label><select name="plan_slug">';
    foreach ($db->query('SELECT slug, title FROM plans ORDER BY sort') as $p) {
        $html .= '<option value="' . q_h($p['slug']) . '"' . ($p['slug'] === $u['plan_slug'] ? ' selected' : '') . '>' . q_h($p['title']) . ' (' . q_h($p['slug']) . ')</option>';
    }
    $html .= '</select></div><div><label>مدت (روز، ۰ = بدون انقضا)</label><input type="number" name="days" value="0" min="0"></div>'
        . '<div style="flex:0"><button type="submit">ذخیره</button></div></div></form></div>'
        . '<div class="card"><h2>سهمیهٔ روزانهٔ اختصاصی</h2><form method="post" action="/admin/?r=users">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="act" value="limit">'
        . '<label>خالی = طبق پلن</label><div class="row"><div><input type="number" name="ai_daily_limit" min="0" value="' . q_h($u['ai_daily_limit'] ?? '') . '"></div>'
        . '<div style="flex:0"><button type="submit">ذخیره</button></div></div></form></div>'
        . '</div></div>';

    $stmt = $db->prepare('SELECT * FROM ai_jobs WHERE user_id = ? ORDER BY id DESC LIMIT 20');
    $stmt->execute([$id]);
    $html .= '<div class="card"><h2>آخرین کارها</h2><table><tr><th>#</th><th>ابزار</th><th>وضعیت</th><th>هزینه</th><th>زمان</th></tr>';
    foreach ($stmt as $j) {
        $html .= '<tr><td><a href="' . q_admin_url('job', ['id' => (int)$j['id']]) . '">' . (int)$j['id'] . '</a></td><td>' . q_h($j['tool']) . '</td><td>' . q_h($j['status']) . '</td><td>' . (int)$j['credits_charged'] . '</td><td>' . q_h($j['created_at']) . '</td></tr>';
    }
    $html .= '</table></div>';

    $stmt = $db->prepare('SELECT * FROM credit_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 20');
    $stmt->execute([$id]);
    $html .= '<div class="card"><h2>گردش کردیت</h2><table><tr><th>تغییر</th><th>دلیل</th><th>زمان</th></tr>';
    foreach ($stmt as $l) {
        $html .= '<tr><td>' . (int)$l['delta'] . '</td><td>' . q_h($l['reason'] ?? '') . '</td><td>' . q_h($l['created_at']) . '</td></tr>';
    }
    $html .= '</table></div>';
    echo q_admin_page('کاربر', $html);
}

/* ------------------------------ پلن‌ها ------------------------------ */

function q_admin_plans(): void
{
    $csrf = q_admin_csrf();
    $html = '<div class="card"><h2>پلن‌ها</h2><p class="muted">فقط دو پلن رایگان و پرو وجود دارد. تا زمان عرضه همه‌چیز رایگان است.</p>';
    foreach (q_db()->query('SELECT * FROM plans ORDER BY sort') as $p) {
        $feat = implode("\n", json_decode((string)$p['features_json'], true) ?: []);
        $html .= '<form method="post" action="/admin/?r=plans" style="border:1px solid #283056;border-radius:10px;padding:12px;margin-bottom:12px">'
            . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="slug" value="' . q_h($p['slug']) . '">'
            . '<h2>' . q_h($p['title']) . ' <span class="muted">(' . q_h($p['slug']) . ')</span></h2>'
            . '<div class="row"><div><label>عنوان</label><input name="title" value="' . q_h($p['title']) . '"></div>'
            . '<div><label>قیمت (تومان)</label><input type="number" name="price_toman" value="' . (int)$p['price_toman'] . '"></div>'
            . '<div><label>مدت (روز)</label><input type="number" name="days" value="' . (int)$p['days'] . '"></div>'
            . '<div><label>کردیت</label><input type="number" name="credits" value="' . (int)$p['credits'] . '"></div>'
            . '<div><label>سهمیه روزانه AI</label><input type="number" name="daily_ai_limit" value="' . (int)$p['daily_ai_limit'] . '"></div>'
            . '<div><label>ترتیب</label><input type="number" name="sort" value="' . (int)$p['sort'] . '"></div></div>'
            . '<label>ویژگی‌ها (هر خط یک مورد)</label><textarea name="features">' . q_h($feat) . '</textarea>'
            . '<label><input type="checkbox" name="is_active" value="1" style="width:auto"' . ((int)$p['is_active'] === 1 ? ' checked' : '') . '> فعال</label>'
            . '<div style="margin-top:10px"><button type="submit">ذخیره</button></div></form>';
    }
    $html .= '</div>';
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
    $csrf = q_admin_csrf();
    $html = '<div class="card"><h2>ابزارهای هوش مصنوعی</h2><p class="muted">برای فعال شدن هر ابزار کلید اصلی «ai» و «ai_enabled» باید فعال باشد و کلید API تنظیم شده باشد.</p><table>'
        . '<tr><th>ابزار</th><th>نوع</th><th>فعال</th><th>هزینه کردیت</th><th>روزانه</th><th>مدل</th><th></th></tr>';
    foreach (q_db()->query('SELECT * FROM ai_tools ORDER BY sort, slug') as $t) {
        $html .= '<tr><td><b>' . q_h($t['title_fa']) . '</b><div class="muted">' . q_h($t['slug']) . ' — ' . q_h($t['description_fa'] ?? '') . '</div></td>'
            . '<td>' . q_h($t['kind']) . '</td>'
            . '<td>' . ((int)$t['enabled'] === 1 ? '<span class="badge on">بله</span>' : '<span class="badge off">خیر</span>') . '</td>'
            . '<td>' . (int)$t['credit_cost'] . '</td><td>' . q_h($t['daily_limit'] ?? '-') . '</td><td>' . q_h($t['model'] ?? '-') . '</td>'
            . '<td><a class="btn small ghost" href="' . q_admin_url('tool', ['slug' => $t['slug']]) . '">ویرایش</a></td></tr>';
    }
    foreach (q_db()->query('SELECT * FROM ai_jobs ORDER BY id DESC LIMIT 0') as $_) {
    }
    $html .= '</table></div>';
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
    $html = '<div class="card"><h2>ویرایش ابزار: ' . q_h($tool['title_fa']) . ' <span class="muted">(' . q_h($slug) . ')</span></h2>'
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
        . '<div style="margin-top:12px"><button type="submit">ذخیره</button> <a class="btn ghost" href="' . q_admin_url('tools') . '">بازگشت</a></div></form></div>';
    echo q_admin_page('ویرایش ابزار', $html);
}

/* ------------------------------ پرچم‌ها ------------------------------ */

function q_admin_flags(): void
{
    $csrf = q_admin_csrf();
    $html = '<div class="card"><h2>پرچم‌های قابلیت</h2><p class="muted">این پرچم‌ها به اپ گفته می‌شوند کدام بخش‌ها فعال‌اند. تا زمان تست همه خاموش بمانند.</p>'
        . '<form method="post" action="/admin/?r=flags"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><table><tr><th>نام</th><th>توضیح</th><th>فعال</th></tr>';
    foreach (q_db()->query('SELECT * FROM feature_flags ORDER BY name') as $f) {
        $html .= '<tr><td dir="ltr"><code>' . q_h($f['name']) . '</code></td><td>' . q_h($f['description_fa'] ?? '') . '</td>'
            . '<td><input type="checkbox" name="flags[' . q_h($f['name']) . ']" value="1" style="width:auto"' . ((int)$f['enabled'] === 1 ? ' checked' : '') . '></td></tr>';
    }
    $html .= '</table><div style="margin-top:12px"><button type="submit">ذخیره</button></div></form></div>';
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

    $html .= '<div class="card"><h2>عمومی</h2><div class="row">'
        . '<div><label>نام اپ</label><input name="s[app_name]" value="' . q_h($val('app_name', 'قابچی')) . '"></div>'
        . '<div><label>حداقل نسخه اپ</label><input type="number" name="s[app_min_version]" value="' . q_h($val('app_min_version', '1')) . '"></div>'
        . '<div><label>آخرین نسخه اپ (versionCode)</label><input type="number" name="s[app_latest_version]" value="' . q_h($val('app_latest_version', '0')) . '"></div>'
        . '<div><label>لینک دانلود اپ</label><input dir="ltr" name="s[app_download_url]" value="' . q_h($val('app_download_url')) . '"></div>'
        . '<div><label>تلفن پشتیبانی</label><input dir="ltr" name="s[support_phone]" value="' . q_h($val('support_phone')) . '"></div>'
        . '</div><label><input type="checkbox" name="s[maintenance]" value="1" style="width:auto"' . $check('maintenance') . '> حالت تعمیر (همه APIها بسته می‌شود)</label>'
        . '<label><input type="checkbox" name="s[signup_enabled]" value="1" style="width:auto"' . ($val('signup_enabled', '1') === '1' ? ' checked' : '') . '> ثبت‌نام کاربر جدید</label>'
        . '<label><input type="checkbox" name="s[credits_enabled]" value="1" style="width:auto"' . $check('credits_enabled') . '> کسر کردیت (تا زمان عرضه خاموش بماند)</label>'
        . '</div>';

    $html .= '<div class="card"><h2>هوش مصنوعی (آبان AI / OpenAI-compatible)</h2>'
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

    $html .= '<div class="card"><h2>پیامک (ippanel.com)</h2>'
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
    $html = '<div class="card"><h2>ارسال آزمایشی پیامک</h2><form method="post" action="/admin/?r=sms" class="row">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="test">'
        . '<div><label>شماره موبایل</label><input dir="ltr" name="phone" placeholder="09123456789"></div>'
        . '<div><label>متن</label><input name="message" value="پیام آزمایشی قابچی"></div>'
        . '<div style="flex:0"><button type="submit">ارسال</button></div></form>'
        . '<p class="muted">حالت فعلی: ' . (q_setting('sms_mode', 'log') === 'live' ? 'ارسال واقعی' : 'آزمایشی (فقط ثبت در لاگ)') . '</p></div>';

    $html .= '<div class="card"><h2>آخرین پیامک‌ها</h2><table><tr><th>#</th><th>شماره</th><th>کاربرد</th><th>وضعیت</th><th>متن</th><th>زمان</th></tr>';
    foreach (q_db()->query('SELECT * FROM sms_log ORDER BY id DESC LIMIT 60') as $r) {
        $st = $r['status'] === 'sent' ? 'on' : ($r['status'] === 'test' ? 'warn' : 'off');
        $html .= '<tr><td>' . (int)$r['id'] . '</td><td>' . q_h($r['phone']) . '</td><td>' . q_h($r['purpose']) . '</td>'
            . '<td><span class="badge ' . $st . '">' . q_h($r['status']) . '</span></td>'
            . '<td>' . q_h(mb_substr((string)$r['message'], 0, 100)) . '</td><td>' . q_h($r['created_at']) . '</td></tr>';
    }
    $html .= '</table></div>';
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
    $html = '<div class="card"><h2>کارهای هوش مصنوعی</h2>'
        . '<form method="post" action="/admin/?r=jobs" style="margin-bottom:10px"><input type="hidden" name="csrf" value="' . q_h($csrf) . '">'
        . '<input type="hidden" name="act" value="work"><button type="submit">پردازش کارهای در صف (حداکثر ۲ کار)</button></form>'
        . '<div class="pager"><a href="' . q_admin_url('jobs') . '">همه</a>'
        . ' <a href="' . q_admin_url('jobs', ['st' => 'queued']) . '">در صف</a>'
        . ' <a href="' . q_admin_url('jobs', ['st' => 'processing']) . '">در حال اجرا</a>'
        . ' <a href="' . q_admin_url('jobs', ['st' => 'done']) . '">موفق</a>'
        . ' <a href="' . q_admin_url('jobs', ['st' => 'failed']) . '">ناموفق</a></div>'
        . '<table><tr><th>#</th><th>ابزار</th><th>کاربر</th><th>وضعیت</th><th>زمان اجرا</th><th>خطا</th><th>زمان</th></tr>';
    $stmt = q_db()->prepare("SELECT j.*, u.phone FROM ai_jobs j LEFT JOIN users u ON u.id = j.user_id $where ORDER BY j.id DESC LIMIT 80");
    $stmt->execute($args);
    foreach ($stmt as $j) {
        $st = $j['status'] === 'done' ? 'on' : ($j['status'] === 'failed' ? 'off' : 'warn');
        $html .= '<tr><td><a href="' . q_admin_url('job', ['id' => (int)$j['id']]) . '">' . (int)$j['id'] . '</a></td>'
            . '<td>' . q_h($j['tool']) . '</td><td>' . q_h($j['phone'] ?? '-') . '</td>'
            . '<td><span class="badge ' . $st . '">' . q_h($j['status']) . '</span></td>'
            . '<td>' . ($j['latency_ms'] !== null ? ((int)$j['latency_ms'] . ' ms') : '-') . '</td>'
            . '<td>' . q_h(mb_substr((string)($j['error'] ?? ''), 0, 80)) . '</td><td>' . q_h($j['created_at']) . '</td></tr>';
    }
    $html .= '</table></div>';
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
    $html = '<div class="card"><h2>کار #' . $id . ' — ' . q_h($j['tool']) . '</h2>'
        . '<table><tr><td>کاربر</td><td>' . q_h($j['phone'] ?? '-') . '</td></tr>'
        . '<tr><td>وضعیت</td><td>' . q_h($j['status']) . '</td></tr>'
        . '<tr><td>مدل</td><td>' . q_h($j['model'] ?? '-') . '</td></tr>'
        . '<tr><td>پارامترها</td><td class="mono">' . q_h($j['params_json'] ?? '-') . '</td></tr>'
        . '<tr><td>درخواست</td><td>' . q_h($j['prompt'] ?? '-') . '</td></tr>'
        . '<tr><td>خطا</td><td class="err">' . q_h($j['error'] ?? '-') . '</td></tr>'
        . '<tr><td>زمان اجرا</td><td>' . q_h($j['latency_ms'] ?? '-') . ' ms · تلاش ' . (int)$j['attempts'] . '</td></tr>'
        . '<tr><td>ایجاد / پایان</td><td>' . q_h($j['created_at']) . ' / ' . q_h($j['finished_at'] ?? '-') . '</td></tr></table>'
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
    $html = '<div class="card"><h2>اعلان جدید</h2><form method="post" action="/admin/?r=announcements">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="add">'
        . '<label>عنوان</label><input name="title" required><label>متن</label><textarea name="body" required></textarea>'
        . '<div style="margin-top:10px"><button type="submit">افزودن</button></div></form></div>';
    $html .= '<div class="card"><h2>اعلان‌ها</h2><table><tr><th>#</th><th>عنوان</th><th>متن</th><th>فعال</th><th>زمان</th><th></th></tr>';
    foreach (q_db()->query('SELECT * FROM announcements ORDER BY id DESC LIMIT 50') as $a) {
        $html .= '<tr><td>' . (int)$a['id'] . '</td><td>' . q_h($a['title']) . '</td><td>' . q_h(mb_substr((string)$a['body'], 0, 120)) . '</td>'
            . '<td>' . ((int)$a['is_active'] === 1 ? '<span class="badge on">بله</span>' : '<span class="badge off">خیر</span>') . '</td><td>' . q_h($a['created_at']) . '</td>'
            . '<td><form method="post" action="/admin/?r=announcements" style="display:inline"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="' . (int)$a['id'] . '"><button class="small ghost" type="submit">تغییر</button></form> '
            . '<form method="post" action="/admin/?r=announcements" style="display:inline"><input type="hidden" name="csrf" value="' . q_h($csrf) . '"><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="' . (int)$a['id'] . '"><button class="small danger" type="submit">حذف</button></form></td></tr>';
    }
    $html .= '</table></div>';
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
    $html = '<div class="card"><h2>تغییر رمز عبور</h2><form method="post" action="/admin/?r=account">'
        . '<input type="hidden" name="csrf" value="' . q_h($csrf) . '">'
        . '<label>رمز فعلی</label><input type="password" name="current" required autocomplete="current-password">'
        . '<label>رمز جدید (حداقل ۸ کاراکتر)</label><input type="password" name="new" required autocomplete="new-password">'
        . '<label>تکرار رمز جدید</label><input type="password" name="new2" required autocomplete="new-password">'
        . '<div style="margin-top:12px"><button type="submit">تغییر رمز</button></div></form></div>';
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

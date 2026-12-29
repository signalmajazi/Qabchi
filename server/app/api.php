<?php
declare(strict_types=1);

/**
 * API موبایل قابچی — /api/v1/*
 * همهٔ پاسخ‌ها JSON هستند: {"ok": true, "data": ...} یا {"ok": false, "error": "...", "message": "..."}
 */

const Q_TOOL_FLAGS = [
    'subtitle' => 'subtitle', 'translate' => 'translate', 'chat' => 'ai',
    'background_remove' => 'background_remove', 'image_edit' => 'image_edit', 'upscale' => 'upscale',
    'noise_remove' => 'audio_ai', 'vocal_split' => 'audio_ai', 'tts' => 'tts',
    'image_gen' => 'image_gen', 'video_gen' => 'video_gen',
];

function q_tool_available(array $tool, array $flags): bool
{
    if ((int)$tool['enabled'] !== 1) {
        return false;
    }
    if (empty($flags['ai']) || q_setting('ai_enabled', '0') !== '1') {
        return false;
    }
    $flagName = Q_TOOL_FLAGS[$tool['slug']] ?? null;
    if ($flagName !== null && empty($flags[$flagName])) {
        return false;
    }
    return q_ai_key() !== '';
}

function q_api_config(): array
{
    $flags = q_flags();
    $tools = [];
    foreach (q_db()->query('SELECT slug, title_fa, description_fa, kind, credit_cost, daily_limit, enabled FROM ai_tools ORDER BY sort ASC, slug ASC') as $t) {
        if (!q_tool_available($t, $flags)) {
            continue;
        }
        $tools[] = [
            'slug' => $t['slug'],
            'title' => $t['title_fa'],
            'description' => $t['description_fa'],
            'kind' => $t['kind'],
            'credit_cost' => (int)$t['credit_cost'],
            'daily_limit' => $t['daily_limit'] !== null ? (int)$t['daily_limit'] : null,
        ];
    }
    $plans = [];
    foreach (q_db()->query('SELECT slug, title, price_toman, days, credits, daily_ai_limit, features_json FROM plans WHERE is_active = 1 ORDER BY sort ASC') as $p) {
        $plans[] = [
            'slug' => $p['slug'],
            'title' => $p['title'],
            'price_toman' => (int)$p['price_toman'],
            'days' => (int)$p['days'],
            'credits' => (int)$p['credits'],
            'daily_ai_limit' => (int)$p['daily_ai_limit'],
            'features' => json_decode((string)$p['features_json'], true) ?: [],
        ];
    }
    $ann = [];
    $stmt = q_db()->query("SELECT id, title, body FROM announcements WHERE is_active = 1 AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at >= NOW()) ORDER BY id DESC LIMIT 5");
    foreach ($stmt as $a) {
        $ann[] = ['id' => (int)$a['id'], 'title' => $a['title'], 'body' => $a['body']];
    }
    $aiReady = !empty($flags['ai']) && q_setting('ai_enabled', '0') === '1' && q_ai_key() !== '';
    return [
        'app_name' => q_setting('app_name', 'قابچی'),
        'min_version' => (int)q_setting('app_min_version', '1'),
        'latest_version' => (int)q_setting('app_latest_version', '0'),
        'maintenance' => q_setting('maintenance', '0') === '1',
        'signup_enabled' => q_setting('signup_enabled', '1') === '1',
        'ai_enabled' => $aiReady,
        'credits_enabled' => q_setting('credits_enabled', '0') === '1',
        'daily_ai_limit_free' => (int)q_setting('free_daily_ai_limit', '5'),
        'flags' => $flags,
        'tools' => $tools,
        'plans' => $plans,
        'announcements' => $ann,
        'download_url' => q_setting('app_download_url', ''),
        'support_phone' => q_setting('support_phone', ''),
        'test_code_visible' => (q_setting('sms_mode', 'log') !== 'live') && q_setting('otp_test_code_visible', '1') === '1',
        'server_time' => gmdate('c'),
    ];
}

/** پاسخ را همین حالا می‌فرستد و سپس کار سنگین را بعد از بستن اتصال اجرا می‌کند (PHP-FPM) */
function q_respond_then(array $payload, callable $after): void
{
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Connection: close');
    $out = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    header('Content-Length: ' . strlen((string)$out));
    echo $out;
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
        ignore_user_abort(true);
        @set_time_limit(240);
        try {
            $after();
        } catch (Throwable $e) {
            @file_put_contents(QABCHI_STORAGE . '/logs/after.log', gmdate('c') . ' ' . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
    exit;
}

function q_api_dispatch(string $method, string $path): void
{
    $path = '/' . trim($path, '/');
    $method = strtoupper($method);

    try {
        if ($method === 'GET' && ($path === '/health' || $path === '/')) {
            q_json(['ok' => true, 'data' => ['name' => 'qabchi', 'version' => QABCHI_VERSION, 'time' => gmdate('c')]]);
        }
        if ($method === 'GET' && $path === '/config') {
            q_json(['ok' => true, 'data' => q_api_config()]);
        }
        if ($method === 'GET' && $path === '/plans') {
            q_json(['ok' => true, 'data' => q_api_config()['plans']]);
        }
        if ($method === 'POST' && $path === '/auth/request') {
            q_api_auth_request();
        }
        if ($method === 'POST' && $path === '/auth/verify') {
            q_api_auth_verify();
        }
        if ($method === 'POST' && $path === '/events') {
            q_api_event();
            return;
        }

        // مسیرهای نیازمند ورود
        if ($method === 'POST' && $path === '/auth/logout') {
            $user = q_require_user();
            q_db()->prepare('UPDATE sessions SET revoked_at = ? WHERE id = ?')->execute([q_now(), $user['sid']]);
            q_json(['ok' => true, 'data' => ['logged_out' => true]]);
        }
        if ($method === 'GET' && $path === '/me') {
            $user = q_require_user();
            q_json(['ok' => true, 'data' => ['user' => q_user_public($user), 'config' => q_api_config()]]);
        }
        if ($method === 'POST' && $path === '/me/profile') {
            $user = q_require_user();
            $name = q_str(q_input('name', ''), 120);
            q_db()->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name !== '' ? $name : null, (int)$user['id']]);
            $stmt = q_db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([(int)$user['id']]);
            q_json(['ok' => true, 'data' => ['user' => q_user_public($stmt->fetch())]]);
        }
        if ($method === 'GET' && $path === '/tools') {
            q_json(['ok' => true, 'data' => q_api_config()['tools']]);
        }
        if ($method === 'GET' && $path === '/ai/jobs') {
            $user = q_require_user();
            $stmt = q_db()->prepare('SELECT id, tool, status, result_json, error, credits_charged, created_at, finished_at FROM ai_jobs WHERE user_id = ? ORDER BY id DESC LIMIT 30');
            $stmt->execute([(int)$user['id']]);
            $jobs = [];
            foreach ($stmt as $j) {
                $jobs[] = q_job_public($j);
            }
            q_json(['ok' => true, 'data' => ['jobs' => $jobs]]);
        }
        if ($method === 'GET' && preg_match('#^/ai/jobs/(\d+)$#', $path, $m)) {
            $user = q_require_user();
            q_json(['ok' => true, 'data' => ['job' => q_job_find((int)$m[1], (int)$user['id'])]]);
        }
        if ($method === 'GET' && preg_match('#^/ai/jobs/(\d+)/file$#', $path, $m)) {
            $user = q_require_user();
            q_api_job_file((int)$m[1], (int)$user['id']);
        }
        if ($method === 'POST' && $path === '/ai/jobs') {
            q_api_job_create();
        }
        if ($method === 'POST' && $path === '/ai/jobs/retry') {
            // برای اپ لازم نیست؛ ادمین از پنل مدیریت دوباره اجرا می‌کند
            q_fail('این مسیر در دسترس نیست.', 404, 'not_found');
        }

        q_fail('مسیر یافت نشد.', 404, 'not_found');
    } catch (Throwable $e) {
        @file_put_contents(QABCHI_STORAGE . '/logs/api-error.log', gmdate('c') . ' ' . $e->getMessage() . " @ " . $e->getFile() . ':' . $e->getLine() . "\n", FILE_APPEND);
        q_fail('خطای داخلی سرور. کمی بعد دوباره تلاش کنید.', 500, 'server_error');
    }
}

function q_api_event(): void
{
    $name = q_str(q_input('name', ''), 60);
    if ($name === '' || !preg_match('/^[a-z0-9_\.]+$/i', $name)) {
        q_json(['ok' => true, 'data' => ['ignored' => true]]);
    }
    $meta = q_input('meta', '');
    $metaStr = is_array($meta) ? json_encode($meta, JSON_UNESCAPED_UNICODE) : (string)$meta;
    $userId = null;
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+([A-Za-z0-9_\-\.]{32,})$/', trim($hdr), $m)) {
        $u = q_user_from_token($m[1]);
        $userId = $u ? (int)$u['id'] : null;
    }
    q_db()->prepare('INSERT INTO app_events (user_id, name, meta, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $name, mb_substr($metaStr, 0, 500), q_now()]);
    q_json(['ok' => true, 'data' => ['recorded' => true]]);
}

function q_api_auth_request(): void
{
    if (q_setting('maintenance', '0') === '1') {
        q_fail('سامانه موقتاً در حال به‌روزرسانی است.', 503, 'maintenance');
    }
    $phone = q_normalize_phone((string)q_input('phone', ''));
    if (!$phone) {
        q_fail('شمارهٔ موبایل معتبر نیست (مثال: ۰۹۱۲۳۴۵۶۷۸۹).', 422, 'invalid_phone');
    }
    $ip = q_client_ip();
    if (!q_rate_limit('otp:ip:' . $ip, 20, 3600)) {
        q_fail('تعداد درخواست‌ها از این شبکه زیاد است؛ کمی بعد تلاش کنید.', 429, 'rate_limited');
    }
    if (!q_rate_limit('otp:phone:' . $phone, 2, 60) || !q_rate_limit('otp:phone:day:' . $phone, 10, 86400)) {
        q_fail('کد قبلی به‌تازگی ارسال شده است؛ کمی صبر کنید.', 429, 'cooldown');
    }
    $exists = q_db()->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
    $exists->execute([$phone]);
    if (!$exists->fetch() && q_setting('signup_enabled', '1') !== '1') {
        q_fail('ثبت‌نام فعلاً غیرفعال است.', 403, 'signup_disabled');
    }

    $len = max(4, min(8, (int)q_setting('otp_length', '5')));
    $code = '';
    for ($i = 0; $i < $len; $i++) {
        $code .= (string)random_int(0, 9);
    }
    $ttl = max(60, min(600, (int)q_setting('otp_ttl_seconds', '120')));
    $codeHash = hash_hmac('sha256', $code, (string)q_config()['key']);
    $db = q_db();
    $db->prepare('UPDATE otp_codes SET used_at = ? WHERE phone = ? AND used_at IS NULL')->execute([q_now(), $phone]);
    $db->prepare('INSERT INTO otp_codes (phone, code_hash, attempts, ip, expires_at, created_at) VALUES (?, ?, 0, ?, ?, ?)')
        ->execute([$phone, $codeHash, $ip, gmdate('Y-m-d H:i:s', time() + $ttl), q_now()]);

    $template = q_setting('sms_otp_text', 'کد ورود شما به قابچی: {code}');
    $message = str_replace('{code}', $code, $template);
    $sms = q_sms_send($phone, $message, 'otp', ['code' => $code]);
    if (!$sms['ok']) {
        q_fail($sms['message'], 502, 'sms_failed');
    }
    $data = ['sent' => true, 'expires_in' => $ttl, 'length' => $len];
    $visible = q_setting('sms_mode', 'log') !== 'live' && q_setting('otp_test_code_visible', '1') === '1';
    if ($visible) {
        $data['test_code'] = $code;
    }
    q_json(['ok' => true, 'data' => $data]);
}

function q_api_auth_verify(): void
{
    $phone = q_normalize_phone((string)q_input('phone', ''));
    $code = preg_replace('/\D/', '', strtr((string)q_input('code', ''), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']));
    if (!$phone || $code === '') {
        q_fail('شماره یا کد وارد نشده است.', 422, 'invalid_input');
    }
    if (!q_rate_limit('otpverify:phone:' . $phone, 12, 900) || !q_rate_limit('otpverify:ip:' . q_client_ip(), 40, 900)) {
        q_fail('تلاش‌های ناموفق زیاد بوده؛ چند دقیقه صبر کنید.', 429, 'rate_limited');
    }
    $db = q_db();
    $stmt = $db->prepare('SELECT * FROM otp_codes WHERE phone = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
    $stmt->execute([$phone]);
    $otp = $stmt->fetch();
    if (!$otp) {
        q_fail('کدی ارسال نشده است؛ دوباره درخواست کد کنید.', 422, 'no_code');
    }
    if (strtotime($otp['expires_at'] . ' UTC') < time()) {
        q_fail('کد منقضی شده است؛ کد جدید بگیرید.', 422, 'expired');
    }
    if ((int)$otp['attempts'] >= 5) {
        q_fail('تعداد تلاش‌ها بیش از حد مجاز است؛ کد جدید بگیرید.', 422, 'too_many_attempts');
    }
    $expected = hash_hmac('sha256', $code, (string)q_config()['key']);
    if (!hash_equals($otp['code_hash'], $expected)) {
        $db->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([(int)$otp['id']]);
        q_fail('کد واردشده درست نیست.', 422, 'wrong_code');
    }
    $db->prepare('UPDATE otp_codes SET used_at = ? WHERE id = ?')->execute([q_now(), (int)$otp['id']]);

    $stmt = $db->prepare('SELECT * FROM users WHERE phone = ? LIMIT 1');
    $stmt->execute([$phone]);
    $user = $stmt->fetch();
    if (!$user) {
        if (q_setting('signup_enabled', '1') !== '1') {
            q_fail('ثبت‌نام فعلاً غیرفعال است.', 403, 'signup_disabled');
        }
        $db->prepare('INSERT INTO users (phone, plan_slug, credits, created_at) VALUES (?, ?, 0, ?)')->execute([$phone, 'free', q_now()]);
        $stmt->execute([$phone]);
        $user = $stmt->fetch();
    }
    if (!empty($user['is_blocked'])) {
        q_fail('حساب کاربری شما مسدود شده است. با پشتیبانی تماس بگیرید.', 403, 'blocked');
    }

    $token = q_random_hex(32);
    $days = 180;
    $db->prepare('INSERT INTO sessions (user_id, token_hash, device_id, device_name, ip, created_at, last_used_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            (int)$user['id'], hash('sha256', $token),
            q_str((string)q_input('device_id', ''), 128) ?: null,
            q_str((string)q_input('device_name', ''), 128) ?: null,
            q_client_ip(), q_now(), q_now(), gmdate('Y-m-d H:i:s', time() + $days * 86400),
        ]);
    $db->prepare('UPDATE users SET last_seen_at = ? WHERE id = ?')->execute([q_now(), (int)$user['id']]);

    q_json(['ok' => true, 'data' => ['token' => $token, 'user' => q_user_public($user), 'config' => q_api_config()]]);
}

function q_job_public(array $j): array
{
    $out = [
        'id' => (int)$j['id'],
        'tool' => $j['tool'],
        'status' => $j['status'],
        'credits_charged' => (int)$j['credits_charged'],
        'error' => $j['error'] !== null ? $j['error'] : null,
        'created_at' => $j['created_at'],
        'finished_at' => $j['finished_at'] ?? null,
    ];
    $result = $j['result_json'] ? json_decode((string)$j['result_json'], true) : null;
    if (is_array($result)) {
        $out['result'] = $result;
        if (!empty($result['file'])) {
            $out['file_url'] = '/api/v1/ai/jobs/' . (int)$j['id'] . '/file';
        }
    }
    return $out;
}

function q_job_find(int $jobId, int $userId): array
{
    $stmt = q_db()->prepare('SELECT * FROM ai_jobs WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$jobId, $userId]);
    $job = $stmt->fetch();
    if (!$job) {
        q_fail('کار موردنظر پیدا نشد.', 404, 'not_found');
    }
    return q_job_public($job);
}

function q_api_job_create(): void
{
    $user = q_require_user();
    $flags = q_flags();
    if (q_setting('maintenance', '0') === '1') {
        q_fail('سامانه موقتاً در حال به‌روزرسانی است.', 503, 'maintenance');
    }
    $slug = q_str((string)q_input('tool', ''), 40);
    $tool = q_job_tool($slug);
    if (!$tool || !q_tool_available($tool, $flags)) {
        q_fail('این ابزار هم‌اکنون فعال نیست.', 403, 'tool_disabled');
    }
    $userId = (int)$user['id'];
    $dailyLimit = q_plan_daily_limit($user);
    $toolDaily = $tool['daily_limit'] !== null ? (int)$tool['daily_limit'] : null;
    $usedToday = q_today_jobs_count($userId);
    if ($dailyLimit > 0 && $usedToday >= $dailyLimit) {
        q_fail('سهمیهٔ روزانهٔ شما پر شده است. فردا دوباره امتحان کنید.', 429, 'daily_limit');
    }
    if ($toolDaily !== null && $toolDaily > 0) {
        $stmt = q_db()->prepare("SELECT COUNT(*) AS c FROM ai_jobs WHERE user_id = ? AND tool = ? AND created_at >= ? AND status <> 'failed'");
        $stmt->execute([$userId, $slug, gmdate('Y-m-d 00:00:00')]);
        if ((int)$stmt->fetch()['c'] >= $toolDaily) {
            q_fail('سهمیهٔ روزانهٔ این ابزار برای شما پر شده است.', 429, 'tool_daily_limit');
        }
    }

    $prompt = mb_substr(trim((string)q_input('prompt', '')), 0, 4000);
    $kind = (string)$tool['kind'];
    if (in_array($kind, ['text', 'image_gen', 'tts', 'video_gen'], true) && $prompt === '') {
        q_fail('توضیح یا متن درخواست را وارد کنید.', 422, 'prompt_required');
    }

    $params = [];
    foreach (['language', 'translate_to', 'size', 'voice', 'target_lang', 'duration'] as $k) {
        $v = q_input($k, null);
        if (is_string($v) && $v !== '') {
            $params[$k] = q_str($v, 40);
        }
    }
    $rawParams = q_input('params', null);
    if (is_array($rawParams)) {
        foreach ($rawParams as $k => $v) {
            if (is_string($k) && is_string($v) && in_array($k, ['language', 'translate_to', 'size', 'voice', 'target_lang'], true)) {
                $params[$k] = q_str($v, 40);
            }
        }
    }

    // آپلود فایل (multipart)
    $upload = null;
    $ext = null;
    $needsFile = in_array($kind, ['stt', 'image_edit', 'audio_edit'], true) || ($kind === 'video_gen' && isset($_FILES['file']));
    $allowed = [
        'stt' => ['mp3', 'wav', 'm4a', 'ogg', 'aac', 'flac', 'mp4', 'mov', 'webm', 'mkv', '3gp'],
        'image_edit' => ['png', 'jpg', 'jpeg', 'webp'],
        'audio_edit' => ['mp3', 'wav', 'm4a', 'ogg', 'aac', 'flac'],
        'video_gen' => ['png', 'jpg', 'jpeg', 'webp'],
    ];
    if (isset($_FILES['file']) && is_array($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            q_fail('آپلود فایل ناموفق بود. دوباره تلاش کنید.', 422, 'upload_failed');
        }
        $maxMb = max(5, min(300, (int)q_setting('max_upload_mb', '100')));
        if ($f['size'] > $maxMb * 1024 * 1024) {
            q_fail('حجم فایل بیشتر از حد مجاز (' . $maxMb . ' مگابایت) است.', 413, 'too_large');
        }
        $origExt = strtolower((string)pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        $list = $allowed[$kind] ?? [];
        if (!in_array($origExt, $list, true)) {
            q_fail('فرمت فایل برای این ابزار پشتیبانی نمی‌شود.', 415, 'bad_type');
        }
        $upload = $f;
        $ext = $origExt;
    } elseif ($needsFile) {
        q_fail('فایل ورودی ارسال نشده است.', 422, 'file_required');
    }

    // کردیت
    $creditsEnabled = q_setting('credits_enabled', '0') === '1';
    $cost = $creditsEnabled ? (int)$tool['credit_cost'] : 0;
    $db = q_db();
    if ($cost > 0) {
        $upd = $db->prepare('UPDATE users SET credits = credits - ? WHERE id = ? AND credits >= ?');
        $upd->execute([$cost, $userId, $cost]);
        if ($upd->rowCount() !== 1) {
            q_fail('کردیت کافی ندارید.', 402, 'insufficient_credits');
        }
        $db->prepare('INSERT INTO credit_ledger (user_id, delta, reason, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$userId, -$cost, 'ابزار ' . $tool['title_fa'], q_now()]);
    }

    $model = trim((string)($tool['model'] ?? ''));
    $db->prepare('INSERT INTO ai_jobs (user_id, tool, status, model, prompt, params_json, credits_charged, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$userId, $slug, 'queued', $model !== '' ? $model : null, $prompt, $params ? json_encode($params, JSON_UNESCAPED_UNICODE) : null, $cost, q_now()]);
    $jobId = (int)$db->lastInsertId();

    if ($upload) {
        q_ensure_dirs();
        $dest = q_storage_path('uploads') . '/job_' . $jobId . '.' . $ext;
        if (!move_uploaded_file($upload['tmp_name'], $dest)) {
            $db->prepare("UPDATE ai_jobs SET status = 'failed', error = 'ذخیرهٔ فایل آپلودی ناموفق بود.', finished_at = ? WHERE id = ?")->execute([q_now(), $jobId]);
            if ($cost > 0) {
                $db->prepare('UPDATE users SET credits = credits + ? WHERE id = ?')->execute([$cost, $userId]);
            }
            q_fail('ذخیرهٔ فایل ناموفق بود.', 500, 'upload_save_failed');
        }
        @chmod($dest, 0640);
        $db->prepare('UPDATE ai_jobs SET input_file = ? WHERE id = ?')->execute(['job_' . $jobId . '.' . $ext, $jobId]);
    }
    $db->prepare('INSERT INTO usage_log (user_id, tool, day, created_at) VALUES (?, ?, ?, ?)')->execute([$userId, $slug, gmdate('Y-m-d'), q_now()]);

    $payload = ['ok' => true, 'data' => ['job' => ['id' => $jobId, 'tool' => $slug, 'status' => 'queued']]];
    // پاسخ فوری؛ پردازش بلافاصله بعد از بستن اتصال (و در صورت شکست، cron آن را برمی‌دارد)
    q_respond_then($payload, function () use ($jobId) {
        $db = q_db();
        $claim = $db->prepare("UPDATE ai_jobs SET status = 'processing', attempts = attempts + 1 WHERE id = ? AND status = 'queued'");
        $claim->execute([$jobId]);
        if ($claim->rowCount() === 1) {
            q_job_process($jobId);
        }
    });
}

function q_api_job_file(int $jobId, int $userId): void
{
    $kind = ($_GET['kind'] ?? 'output') === 'input' ? 'input' : 'output';
    $stmt = q_db()->prepare('SELECT * FROM ai_jobs WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$jobId, $userId]);
    $job = $stmt->fetch();
    if (!$job || $job['status'] !== 'done') {
        q_fail('فایل آماده نیست.', 404, 'not_found');
    }
    $name = $kind === 'input' ? (string)$job['input_file'] : (string)$job['output_file'];
    if ($name === '') {
        q_fail('فایلی برای این کار وجود ندارد.', 404, 'no_file');
    }
    $sub = $kind === 'input' ? 'uploads' : 'outputs';
    $path = QABCHI_STORAGE . '/' . $sub . '/' . basename($name);
    if (!is_file($path)) {
        q_fail('فایل پیدا نشد.', 404, 'missing_file');
    }
    $mime = mime_content_type($path) ?: 'application/octet-stream';
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="qabchi-' . $jobId . '.' . $ext . '"');
    header('Cache-Control: private, max-age=3600');
    readfile($path);
    exit;
}

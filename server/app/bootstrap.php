<?php
declare(strict_types=1);

/**
 * قابچی — هستهٔ مشترک پنل مدیریت و API موبایل
 * PHP 8.1+, بدون هیچ کتابخانهٔ بیرونی (composer لازم نیست).
 */

define('QABCHI_ROOT', dirname(__DIR__));
define('QABCHI_APP', QABCHI_ROOT . '/app');
define('QABCHI_STORAGE', QABCHI_ROOT . '/storage');
define('QABCHI_VERSION', '1.0.0');

function q_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = QABCHI_ROOT . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'not_configured'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $cfg = require $file;
    }
    return $cfg;
}

function q_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = q_config()['db'];
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $c['host'], $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function q_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function q_json($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function q_fail(string $message, int $code = 400, string $errorCode = 'error'): void
{
    q_json(['ok' => false, 'error' => $errorCode, 'message' => $message], $code);
}

function q_body(): array
{
    static $body = null;
    if ($body !== null) {
        return $body;
    }
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string)$raw, true);
        $body = is_array($decoded) ? $decoded : [];
    } else {
        $body = $_POST;
    }
    return $body;
}

function q_input(string $key, $default = null)
{
    $b = q_body();
    if (array_key_exists($key, $b)) {
        return $b[$key];
    }
    return $_GET[$key] ?? $default;
}

function q_str($v, int $max = 255): string
{
    return mb_substr(trim((string)$v), 0, $max);
}

function q_settings(): array
{
    static $s = null;
    if ($s === null) {
        $s = [];
        foreach (q_db()->query('SELECT `key`, value FROM settings') as $row) {
            $s[$row['key']] = $row['value'];
        }
    }
    return $s;
}

function q_setting(string $key, ?string $default = ''): string
{
    $s = q_settings();
    return (string)($s[$key] ?? $default ?? '');
}

function q_set_setting(string $key, string $value): void
{
    $stmt = q_db()->prepare('INSERT INTO settings (`key`, value, updated_at) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at)');
    $stmt->execute([$key, $value, q_now()]);
}

function q_flags(): array
{
    $out = [];
    foreach (q_db()->query('SELECT name, enabled FROM feature_flags') as $r) {
        $out[$r['name']] = (bool)$r['enabled'];
    }
    return $out;
}

/* ------------------------------ رمزنگاری رازها ------------------------------ */

function q_encrypt(string $plain): string
{
    if ($plain === '') {
        return '';
    }
    $key = base64_decode((string)(q_config()['key'] ?? ''));
    if (strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('app key invalid');
    }
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $cipher = sodium_crypto_secretbox($plain, $nonce, $key);
    return 'enc1:' . base64_encode($nonce . $cipher);
}

function q_decrypt(string $stored): string
{
    if ($stored === '') {
        return '';
    }
    if (!str_starts_with($stored, 'enc1:')) {
        return $stored; // مقدار قدیمی/بدون رمز
    }
    $key = base64_decode((string)(q_config()['key'] ?? ''));
    $raw = base64_decode(substr($stored, 5));
    if (strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES || $raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return '';
    }
    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);
    return $plain === false ? '' : $plain;
}

/* ------------------------------ محدودگر نرخ ساده ------------------------------ */

/** @return bool true اگر اجازه دارد؛ در غیر این صورت false */
function q_rate_limit(string $key, int $max, int $windowSeconds): bool
{
    $db = q_db();
    $now = q_now();
    $stmt = $db->prepare('SELECT hits, window_started_at FROM rate_limits WHERE k = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    if (!$row) {
        $db->prepare('INSERT INTO rate_limits (k, hits, window_started_at) VALUES (?, 1, ?)')->execute([$key, $now]);
        return true;
    }
    if (strtotime($row['window_started_at'] . ' UTC') + $windowSeconds < time()) {
        $db->prepare('UPDATE rate_limits SET hits = 1, window_started_at = ? WHERE k = ?')->execute([$now, $key]);
        return true;
    }
    if ((int)$row['hits'] >= $max) {
        return false;
    }
    $db->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE k = ?')->execute([$key]);
    return true;
}

function q_client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
}

/* ------------------------------ کاربر و نشست موبایل ------------------------------ */

function q_user_from_token(?string $token): ?array
{
    if (!$token || strlen($token) < 32) {
        return null;
    }
    $hash = hash('sha256', $token);
    $stmt = q_db()->prepare('SELECT s.id AS sid, s.expires_at, s.revoked_at, u.* FROM sessions s
        JOIN users u ON u.id = s.user_id WHERE s.token_hash = ? LIMIT 1');
    $stmt->execute([$hash]);
    $row = $stmt->fetch();
    if (!$row || $row['revoked_at'] !== null) {
        return null;
    }
    if (strtotime($row['expires_at'] . ' UTC') < time()) {
        return null;
    }
    if (!empty($row['is_blocked'])) {
        return null;
    }
    // به‌روزرسانی آخرین استفاده حداکثر هر ۵ دقیقه
    if (!$row['last_used_at'] || strtotime($row['last_used_at'] . ' UTC') < time() - 300) {
        q_db()->prepare('UPDATE sessions SET last_used_at = ? WHERE id = ?')->execute([q_now(), $row['sid']]);
        q_db()->prepare('UPDATE users SET last_seen_at = ? WHERE id = ?')->execute([q_now(), $row['id']]);
    }
    return $row;
}

function q_require_user(): array
{
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($hdr === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower($k) === 'authorization') {
                $hdr = $v;
                break;
            }
        }
    }
    $token = '';
    if (preg_match('/^Bearer\s+([A-Za-z0-9_\-\.]{32,})$/', trim($hdr), $m)) {
        $token = $m[1];
    }
    $user = q_user_from_token($token);
    if (!$user) {
        q_fail('ابتدا وارد حساب کاربری شوید.', 401, 'unauthorized');
    }
    return $user;
}

function q_normalize_phone(string $input): ?string
{
    $p = strtr($input, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
    $p = preg_replace('/[^0-9+]/', '', $p);
    if (str_starts_with($p, '+98')) {
        $p = '0' . substr($p, 3);
    } elseif (str_starts_with($p, '0098')) {
        $p = '0' . substr($p, 4);
    } elseif (str_starts_with($p, '98') && strlen($p) === 12) {
        $p = '0' . substr($p, 2);
    } elseif (str_starts_with($p, '9') && strlen($p) === 10) {
        $p = '0' . $p;
    }
    if (!preg_match('/^09[0-9]{9}$/', $p)) {
        return null;
    }
    return $p;
}

function q_phone_e164(string $local): string
{
    return '+98' . substr($local, 1);
}

function q_plan_daily_limit(array $user): int
{
    $slug = $user['plan_slug'] ?? 'free';
    $stmt = q_db()->prepare('SELECT daily_ai_limit FROM plans WHERE slug = ?');
    $stmt->execute([$slug]);
    $plan = $stmt->fetch();
    if ($user['ai_daily_limit'] !== null && $user['ai_daily_limit'] !== '') {
        return (int)$user['ai_daily_limit'];
    }
    if ($plan) {
        return (int)$plan['daily_ai_limit'];
    }
    return (int)q_setting('free_daily_ai_limit', '5');
}

function q_today_jobs_count(int $userId): int
{
    $stmt = q_db()->prepare('SELECT COUNT(*) AS c FROM ai_jobs WHERE user_id = ? AND created_at >= ?');
    $dayStart = gmdate('Y-m-d 00:00:00');
    $stmt->execute([$userId, $dayStart]);
    return (int)($stmt->fetch()['c'] ?? 0);
}

function q_user_public(array $u): array
{
    $stmt = q_db()->prepare('SELECT * FROM plans WHERE slug = ?');
    $stmt->execute([$u['plan_slug'] ?? 'free']);
    $plan = $stmt->fetch() ?: null;
    return [
        'id' => (int)$u['id'],
        'phone' => $u['phone'],
        'name' => $u['name'],
        'plan' => $u['plan_slug'],
        'plan_title' => $plan['title'] ?? ($u['plan_slug'] ?? 'رایگان'),
        'plan_expires_at' => $u['plan_expires_at'],
        'credits' => (int)$u['credits'],
        'daily_limit' => q_plan_daily_limit($u),
        'used_today' => q_today_jobs_count((int)$u['id']),
        'created_at' => $u['created_at'],
    ];
}

function q_storage_path(string $sub = ''): string
{
    $base = QABCHI_STORAGE . ($sub !== '' ? '/' . trim($sub, '/') : '');
    if (!is_dir($base)) {
        @mkdir($base, 0770, true);
    }
    return $base;
}

function q_random_hex(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

function q_ensure_dirs(): void
{
    foreach (['uploads', 'outputs', 'tmp', 'logs'] as $d) {
        q_storage_path($d);
    }
}

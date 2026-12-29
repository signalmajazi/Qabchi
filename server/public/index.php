<?php
declare(strict_types=1);

/**
 * قابچی — تنها نقطهٔ ورود وب
 *   /api/v1/*  → API موبایل (JSON)
 *   /admin/*   → پنل مدیریت
 *   /          → صفحهٔ سلامت
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/sms.php';
require __DIR__ . '/../app/ai.php';
require __DIR__ . '/../app/api.php';

$uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($uri, PHP_URL_PATH);
$path = is_string($path) ? $path : '/';
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// مسیر API موبایل
if ($path === '/api/v1' || str_starts_with($path, '/api/v1/')) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    $sub = substr($path, strlen('/api/v1'));
    if ($sub === '' || $sub === false) {
        $sub = '/';
    }
    q_api_dispatch($method, $sub);
    exit;
}

// پنل مدیریت
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require __DIR__ . '/../app/admin.php';
    q_admin_dispatch($path);
    exit;
}

// صفحهٔ ریشه
if ($path === '/' || $path === '/index.php') {
    header('Content-Type: text/html; charset=utf-8');
    $name = htmlspecialchars(q_setting('app_name', 'قابچی'), ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . $name . '</title><style>body{font-family:Tahoma,sans-serif;background:#0f1220;color:#e8eaf6;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}'
        . '.b{text-align:center}.b a{display:inline-block;margin-top:12px;background:#3b4fd8;color:#fff;padding:10px 18px;border-radius:10px;text-decoration:none}</style></head>'
        . '<body><div class="b"><h1>' . $name . '</h1><p>سرور قابچی فعال است.</p><a href="/admin/">ورود به پنل مدیریت</a></div></body></html>';
    exit;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Not Found';

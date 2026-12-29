<?php
declare(strict_types=1);

/**
 * قابچی — ورکر خط فرمان
 * کارهای هوش مصنوعیِ در صف‌مانده را پردازش می‌کند.
 *
 * اجرا:  php bin/worker.php [تعداد]
 * کرون (هر دقیقه):
 *   * * * * * www-data php /var/www/qabchi/bin/worker.php 3 >/dev/null 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/sms.php';
require __DIR__ . '/../app/ai.php';

$limit = isset($argv[1]) ? max(1, min(20, (int)$argv[1])) : 3;

try {
    q_ensure_dirs();
    $done = q_jobs_work($limit);
    echo gmdate('c') . ' worker: processed=' . $done . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    @file_put_contents(QABCHI_STORAGE . '/logs/worker-error.log', gmdate('c') . ' ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    fwrite(STDERR, gmdate('c') . ' worker error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

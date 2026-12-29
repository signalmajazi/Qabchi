<?php
declare(strict_types=1);

/**
 * قابچی — نمونهٔ فایل تنظیمات
 * این فایل را روی سرور به config.php کپی کنید (خارج از webroot، کنار پوشهٔ app/).
 * مقدار key را با این دستور بسازید:  php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
 */

return [
    // اتصال پایگاه داده (MariaDB)
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'qabchi',
        'user' => 'qabchi_app',
        'pass' => 'CHANGE_ME_DB_PASSWORD',
    ],

    // کلید رمزنگاری اسرار پنل (کلید API هوش مصنوعی و پیامک به‌صورت رمزنگاری‌شده ذخیره می‌شوند)
    // باید base64 از یک رشتهٔ ۳۲ بایتی باشد. بعد از راه‌اندازی تغییرش ندهید وگرنه اسرار قبلی باز نمی‌شوند.
    'key' => 'CHANGE_ME_BASE64_32_BYTES',

    // اختیاری — آدرس عمومی سرور (برای ساخت لینک‌ها)
    'base_url' => 'https://qabchi.signalmajazi.ir',
];

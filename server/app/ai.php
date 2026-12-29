<?php
declare(strict_types=1);

/**
 * کلاینت هوش مصنوعی — API سازگار با OpenAI (پیش‌فرض: آبان AI)
 * کلید API فقط روی سرور و رمزنگاری‌شده ذخیره می‌شود و هرگز به اپ فرستاده نمی‌شود.
 */

function q_ai_base(): string
{
    return rtrim(q_setting('ai_base_url', 'https://api.aban.ai/v1'), '/');
}

function q_ai_key(): string
{
    return q_decrypt(q_setting('ai_api_key', ''));
}

function q_ai_timeout(): int
{
    return max(15, min(300, (int)q_setting('ai_timeout', '120')));
}

/**
 * درخواست HTTP به سرویس AI
 * @return array{http:int, json:?array, raw:string, error:string}
 */
function q_ai_http(string $method, string $path, $payload = null, bool $multipart = false, ?int $timeout = null): array
{
    $key = q_ai_key();
    if ($key === '') {
        return ['http' => 0, 'json' => null, 'raw' => '', 'error' => 'کلید API هوش مصنوعی در پنل مدیریت تنظیم نشده است.'];
    }
    $url = preg_match('#^https?://#i', $path) ? $path : (q_ai_base() . '/' . ltrim($path, '/'));
    $ch = curl_init($url);
    $headers = ['Authorization: Bearer ' . $key, 'Accept: application/json'];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout ?? q_ai_timeout(),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
    ];
    if ($payload !== null) {
        if ($multipart) {
            $opts[CURLOPT_POSTFIELDS] = $payload;
        } else {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
        }
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) {
        return ['http' => 0, 'json' => null, 'raw' => '', 'error' => 'ارتباط با سرویس هوش مصنوعی برقرار نشد: ' . $err];
    }
    $json = json_decode((string)$raw, true);
    return ['http' => $http, 'json' => is_array($json) ? $json : null, 'raw' => (string)$raw, 'error' => ''];
}

/* ------------------------------ کش استخراج متن خطا ------------------------------ */

function q_ai_error_message(array $res, string $fallback = 'درخواست هوش مصنوعی ناموفق بود.'): string
{
    $j = $res['json'];
    if (is_array($j)) {
        $m = $j['error']['message'] ?? $j['message'] ?? $j['detail'] ?? '';
        if (is_string($m) && $m !== '') {
            return mb_substr($m, 0, 300);
        }
        if (isset($j['error']) && is_string($j['error']) && $j['error'] !== '') {
            return mb_substr($j['error'], 0, 300);
        }
    }
    if ($res['http'] === 401) {
        return 'کلید API هوش مصنوعی نامعتبر است.';
    }
    if ($res['http'] === 429) {
        return 'سهمیهٔ سرویس هوش مصنوعی موقتاً پر است؛ کمی بعد دوباره تلاش کنید.';
    }
    if ($res['http'] >= 500) {
        return 'سرویس هوش مصنوعی موقتاً در دسترس نیست.';
    }
    if ($res['error'] !== '') {
        return $res['error'];
    }
    return $fallback . ' (HTTP ' . $res['http'] . ')';
}

/* ------------------------------ فراخوانی‌های مدل ------------------------------ */

function q_ai_chat(string $model, string $system, string $user, ?int $timeout = null): string
{
    $messages = [];
    if ($system !== '') {
        $messages[] = ['role' => 'system', 'content' => $system];
    }
    $messages[] = ['role' => 'user', 'content' => $user];
    $res = q_ai_http('POST', '/chat/completions', [
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.4,
    ], false, $timeout);
    if ($res['http'] < 200 || $res['http'] >= 300) {
        throw new RuntimeException(q_ai_error_message($res));
    }
    $text = $res['json']['choices'][0]['message']['content'] ?? '';
    if (is_array($text)) { // برخی APIها آرایهٔ بخش‌ها برمی‌گردانند
        $parts = [];
        foreach ($text as $p) {
            $parts[] = is_array($p) ? (string)($p['text'] ?? '') : (string)$p;
        }
        $text = implode('', $parts);
    }
    if (!is_string($text) || trim($text) === '') {
        throw new RuntimeException('پاسخ خالی از سرویس هوش مصنوعی دریافت شد.');
    }
    return trim($text);
}

function q_ai_translate_text(string $text, string $targetLang): string
{
    $model = trim(q_setting('ai_translate_model', '')) ?: (trim(q_setting('ai_chat_model', '')) ?: '');
    if ($model === '') {
        throw new RuntimeException('مدل ترجمه در پنل مدیریت تنظیم نشده است.');
    }
    $langName = strtolower($targetLang) === 'en' ? 'English' : 'Persian (فارسی)';
    $system = 'You are a professional subtitle translator. Translate the given text into ' . $langName . ' naturally and accurately. Keep line breaks and timestamps intact. Output only the translation, with no extra explanation.';
    return q_ai_chat($model, $system, $text, 90);
}

/** ذخیرهٔ خروجی از پاسخ تصویری (b64_json یا url) */
function q_ai_save_image_result(array $json, string $outFile): string
{
    $item = $json['data'][0] ?? null;
    if (!is_array($item)) {
        throw new RuntimeException('پاسخ سرویس تصویری خالی بود.');
    }
    if (!empty($item['b64_json'])) {
        $bin = base64_decode((string)$item['b64_json'], true);
        if ($bin === false || $bin === '') {
            throw new RuntimeException('دادهٔ تصویر نامعتبر است.');
        }
        file_put_contents($outFile, $bin);
        return $outFile;
    }
    if (!empty($item['url'])) {
        $ch = curl_init((string)$item['url']);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3]);
        $bin = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($bin === false || $http < 200 || $http >= 300) {
            throw new RuntimeException('دریافت خروجی تصویر ناموفق بود.');
        }
        file_put_contents($outFile, $bin);
        return $outFile;
    }
    throw new RuntimeException('سرویس تصویری خروجی قابل‌ذخیره برنگرداند.');
}

function q_ext_from_mime(string $mime, string $default = 'bin'): string
{
    $map = [
        'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'audio/aac' => 'aac',
        'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov',
        'application/json' => 'json', 'application/zip' => 'zip', 'text/plain' => 'txt',
    ];
    $mime = strtolower(trim(explode(';', $mime)[0]));
    return $map[$mime] ?? $default;
}

/* ------------------------------ پردازش یک کار ------------------------------ */

function q_job_tool(string $slug): ?array
{
    $stmt = q_db()->prepare('SELECT * FROM ai_tools WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $t = $stmt->fetch();
    return $t ?: null;
}

/**
 * پردازش کار؛ نتیجه: ['ok'=>bool, 'result'=>array|null, 'error'=>string|null, 'output'=>string|null]
 */
function q_job_execute(array $job, array $tool): array
{
    $inputFile = $job['input_file'] ? QABCHI_STORAGE . '/uploads/' . basename((string)$job['input_file']) : null;
    if ($inputFile && !is_file($inputFile)) {
        $inputFile = null;
    }
    $toolModel = trim((string)($tool['model'] ?? ''));
    $kind = (string)$tool['kind'];
    $prompt = (string)($job['prompt'] ?? '');
    $params = json_decode((string)($job['params_json'] ?? ''), true) ?: [];

    switch ($kind) {
        case 'text': {
            $model = $toolModel ?: trim(q_setting('ai_chat_model', ''));
            if ($model === '') {
                throw new RuntimeException('مدل متنی در پنل مدیریت تنظیم نشده است.');
            }
            $system = (string)($tool['prompt_prefix'] ?? '');
            $text = q_ai_chat($model, $system !== '' ? $system : 'You are a helpful assistant for a mobile media editor app named Qabchi. Reply in the same language as the user.', $prompt);
            return ['ok' => true, 'result' => ['text' => $text], 'output' => null];
        }

        case 'stt': {
            if (!$inputFile) {
                throw new RuntimeException('فایل صوتی یا ویدیویی ارسال نشد.');
            }
            $model = $toolModel ?: trim(q_setting('ai_stt_model', ''));
            if ($model === '') {
                throw new RuntimeException('مدل تبدیل گفتار به متن در پنل مدیریت تنظیم نشده است.');
            }
            $primary = 'fa';
            if (!empty($params['language']) && in_array($params['language'], ['fa', 'en'], true)) {
                $primary = $params['language'];
            }
            $try = function (string $responseFormat) use ($inputFile, $model, $params) {
                $fields = [
                    'file' => new CURLFile($inputFile, mime_content_type($inputFile) ?: 'application/octet-stream', basename($inputFile)),
                    'model' => $model,
                    'response_format' => $responseFormat,
                ];
                if (!empty($params['language']) && in_array($params['language'], ['fa', 'en'], true)) {
                    $fields['language'] = $params['language'];
                }
                if (!empty($params['prompt'])) {
                    $fields['prompt'] = mb_substr((string)$params['prompt'], 0, 400);
                }
                return q_ai_http('POST', '/audio/transcriptions', $fields, true, max(120, q_ai_timeout()));
            };
            $res = $try('verbose_json');
            if ($res['http'] < 200 || $res['http'] >= 300) {
                $res2 = $try('json');
                if ($res2['http'] >= 200 && $res2['http'] < 300) {
                    $res = $res2;
                }
            }
            if ($res['http'] < 200 || $res['http'] >= 300) {
                throw new RuntimeException(q_ai_error_message($res, 'تبدیل گفتار به متن ناموفق بود.'));
            }
            $j = $res['json'];
            if (!is_array($j)) {
                $text = trim($res['raw']);
                if ($text === '') {
                    throw new RuntimeException('پاسخ خالی از سرویس گفتار دریافت شد.');
                }
                return ['ok' => true, 'result' => ['text' => $text, 'translated' => null, 'language' => $primary, 'segments' => []], 'output' => null];
            }
            $text = trim((string)($j['text'] ?? ''));
            if ($text === '') {
                throw new RuntimeException('متنی از فایل صوتی تشخیص داده نشد.');
            }
            $segments = [];
            foreach (($j['segments'] ?? []) as $seg) {
                if (!is_array($seg)) {
                    continue;
                }
                $segments[] = [
                    'start' => (float)($seg['start'] ?? 0),
                    'end' => (float)($seg['end'] ?? 0),
                    'text' => trim((string)($seg['text'] ?? '')),
                ];
            }
            $language = (string)($j['language'] ?? $primary);
            $translateTo = strtolower((string)($params['translate_to'] ?? ''));
            $translated = null;
            if (in_array($translateTo, ['fa', 'en'], true) && !str_starts_with(strtolower($language), $translateTo)) {
                if ($segments) {
                    $lines = [];
                    foreach ($segments as $i => $seg) {
                        $lines[] = '[' . $i . '] ' . $seg['text'];
                    }
                    $tr = q_ai_translate_text(implode("\n", $lines), $translateTo);
                    $outSegs = [];
                    foreach (explode("\n", $tr) as $line) {
                        if (preg_match('/^\[(\d+)\]\s*(.+)$/u', trim($line), $m)) {
                            $idx = (int)$m[1];
                            if (isset($segments[$idx])) {
                                $segments[$idx]['translated'] = trim($m[2]);
                            }
                        }
                    }
                    $translated = $tr;
                } else {
                    $translated = q_ai_translate_text($text, $translateTo);
                }
            }
            return ['ok' => true, 'result' => [
                'text' => $text,
                'translated' => $translated,
                'translate_to' => $translateTo ?: null,
                'language' => $language,
                'segments' => $segments,
            ], 'output' => null];
        }

        case 'image_gen': {
            $model = $toolModel ?: trim(q_setting('ai_image_model', ''));
            if ($model === '') {
                throw new RuntimeException('مدل تصویری در پنل مدیریت تنظیم نشده است.');
            }
            $payload = ['model' => $model, 'prompt' => $prompt, 'n' => 1];
            if (!empty($params['size']) && in_array($params['size'], ['1024x1024', '1024x1536', '1536x1024'], true)) {
                $payload['size'] = $params['size'];
            }
            $res = q_ai_http('POST', '/images/generations', $payload, false, max(120, q_ai_timeout()));
            if ($res['http'] < 200 || $res['http'] >= 300) {
                throw new RuntimeException(q_ai_error_message($res, 'تولید تصویر ناموفق بود.'));
            }
            $out = q_storage_path('outputs') . '/job_' . (int)$job['id'] . '.png';
            q_ai_save_image_result($res['json'] ?? [], $out);
            return ['ok' => true, 'result' => ['image' => true], 'output' => basename($out)];
        }

        case 'image_edit':
        case 'audio_edit': {
            // ورودی فایل لازم است؛ مسیر سرویس را پنل مدیریت تعیین می‌کند
            if (!$inputFile) {
                throw new RuntimeException('فایل ورودی ارسال نشد.');
            }
            $path = trim((string)($tool['endpoint_path'] ?? ''));
            if ($path === '') {
                throw new RuntimeException('سرویس این ابزار در پنل مدیریت تنظیم نشده است.');
            }
            $model = $toolModel ?: ($kind === 'image_edit' ? trim(q_setting('ai_image_model', '')) : '');
            $prefix = trim((string)($tool['prompt_prefix'] ?? ''));
            $fields = [
                'file' => new CURLFile($inputFile, mime_content_type($inputFile) ?: 'application/octet-stream', basename($inputFile)),
                'image' => new CURLFile($inputFile, mime_content_type($inputFile) ?: 'application/octet-stream', basename($inputFile)),
                'model' => $model,
                'prompt' => trim($prefix . ' ' . $prompt),
                'n' => '1',
                'response_format' => 'b64_json',
            ];
            foreach (['mask', 'size', 'voice', 'target_lang'] as $extra) {
                if (!empty($params[$extra]) && is_string($params[$extra])) {
                    $fields[$extra] = $params[$extra];
                }
            }
            if (!empty($params['mask_file'])) {
                $maskPath = QABCHI_STORAGE . '/uploads/' . basename((string)$params['mask_file']);
                if (is_file($maskPath)) {
                    $fields['mask'] = new CURLFile($maskPath, mime_content_type($maskPath) ?: 'image/png', basename($maskPath));
                }
            }
            $res = q_ai_http('POST', $path, $fields, true, max(120, q_ai_timeout()));
            if ($res['http'] < 200 || $res['http'] >= 300) {
                throw new RuntimeException(q_ai_error_message($res, 'پردازش فایل با هوش مصنوعی ناموفق بود.'));
            }
            $outBase = q_storage_path('outputs') . '/job_' . (int)$job['id'];
            if (is_array($res['json']) && isset($res['json']['data'][0])) {
                $item = $res['json']['data'][0];
                if (!empty($item['b64_json'])) {
                    $bin = base64_decode((string)$item['b64_json'], true);
                    if ($bin === false) {
                        throw new RuntimeException('دادهٔ خروجی نامعتبر است.');
                    }
                    $ext = q_ext_from_mime((string)($res['json']['output_format'] ?? ($kind === 'image_edit' ? 'image/png' : 'audio/mpeg')));
                    $out = $outBase . '.' . $ext;
                    file_put_contents($out, $bin);
                    return ['ok' => true, 'result' => ['file' => true], 'output' => basename($out)];
                }
                if (!empty($item['url'])) {
                    $ext = $kind === 'image_edit' ? 'png' : 'mp3';
                    $out = $outBase . '.' . $ext;
                    q_ai_save_image_result($res['json'], $out);
                    return ['ok' => true, 'result' => ['file' => true], 'output' => basename($out)];
                }
            }
            if (is_array($res['json']) && isset($res['json']['text'])) {
                return ['ok' => true, 'result' => ['text' => (string)$res['json']['text']], 'output' => null];
            }
            // پاسخ باینری خام (مثلاً خروجی صوتی)
            if ($res['raw'] !== '' && !is_array($res['json'])) {
                $ct = '';
                // نوع محتوا در json_http ذخیره نشده؛ حدس از امضای فایل
                $sig = substr($res['raw'], 0, 4);
                $ext = $kind === 'image_edit' ? 'png' : 'mp3';
                if ($sig === "\x89PNG") {
                    $ext = 'png';
                } elseif (substr($sig, 0, 2) === "\xFF\xD8") {
                    $ext = 'jpg';
                } elseif ($sig === 'RIFF') {
                    $ext = 'wav';
                } elseif ($sig === 'OggS') {
                    $ext = 'ogg';
                }
                $out = $outBase . '.' . $ext;
                file_put_contents($out, $res['raw']);
                return ['ok' => true, 'result' => ['file' => true], 'output' => basename($out)];
            }
            throw new RuntimeException('خروجی قابل‌ذخیره‌ای از سرویس دریافت نشد.');
        }

        case 'tts': {
            $model = $toolModel ?: trim(q_setting('ai_tts_model', ''));
            if ($model === '') {
                throw new RuntimeException('مدل تبدیل متن به گفتار در پنل مدیریت تنظیم نشده است.');
            }
            $payload = [
                'model' => $model,
                'input' => $prompt,
                'voice' => (string)($params['voice'] ?? 'alloy'),
                'response_format' => 'mp3',
            ];
            $res = q_ai_http('POST', '/audio/speech', $payload, false, max(90, q_ai_timeout()));
            if ($res['http'] < 200 || $res['http'] >= 300) {
                throw new RuntimeException(q_ai_error_message($res, 'تبدیل متن به گفتار ناموفق بود.'));
            }
            if ($res['json'] !== null && isset($res['json']['data'][0])) {
                $out = q_storage_path('outputs') . '/job_' . (int)$job['id'] . '.mp3';
                q_ai_save_image_result($res['json'], $out);
                return ['ok' => true, 'result' => ['file' => true], 'output' => basename($out)];
            }
            if ($res['raw'] === '') {
                throw new RuntimeException('خروجی صوتی خالی بود.');
            }
            $out = q_storage_path('outputs') . '/job_' . (int)$job['id'] . '.mp3';
            file_put_contents($out, $res['raw']);
            return ['ok' => true, 'result' => ['file' => true], 'output' => basename($out)];
        }

        case 'video_gen': {
            $path = trim((string)($tool['endpoint_path'] ?? ''));
            if ($path === '') {
                throw new RuntimeException('سرویس تولید ویدیو در پنل مدیریت تنظیم نشده است.');
            }
            $model = $toolModel ?: trim(q_setting('ai_video_model', ''));
            $fields = ['model' => $model, 'prompt' => $prompt];
            if (!empty($params['size']) && is_string($params['size'])) {
                $fields['size'] = $params['size'];
            }
            if ($inputFile) {
                $fields['file'] = new CURLFile($inputFile, mime_content_type($inputFile) ?: 'application/octet-stream', basename($inputFile));
            }
            $res = q_ai_http('POST', $path, $fields, true, max(180, q_ai_timeout()));
            if ($res['http'] < 200 || $res['http'] >= 300) {
                throw new RuntimeException(q_ai_error_message($res, 'تولید ویدیو ناموفق بود.'));
            }
            $out = q_storage_path('outputs') . '/job_' . (int)$job['id'] . '.mp4';
            if (is_array($res['json']) && isset($res['json']['data'][0]['url'])) {
                q_ai_save_image_result($res['json'], $out);
                return ['ok' => true, 'result' => ['file' => true], 'output' => basename($out)];
            }
            if ($res['raw'] !== '' && !is_array($res['json'])) {
                file_put_contents($out, $res['raw']);
                return ['ok' => true, 'result' => ['file' => true], 'output' => basename($out)];
            }
            throw new RuntimeException('خروجی ویدیویی قابل‌ذخیره‌ای دریافت نشد.');
        }

        default:
            throw new RuntimeException('نوع ابزار ناشناخته است.');
    }
}

/**
 * اجرای کار از صف (idempotent نسبت به وضعیت)
 */
function q_job_process(int $jobId): void
{
    $db = q_db();
    $stmt = $db->prepare('SELECT * FROM ai_jobs WHERE id = ?');
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();
    if (!$job || $job['status'] !== 'processing') {
        return;
    }
    $start = microtime(true);
    $tool = q_job_tool((string)$job['tool']);
    $ok = false;
    $result = null;
    $error = null;
    $output = null;
    try {
        if (!$tool) {
            throw new RuntimeException('ابزار تعریف‌نشده است.');
        }
        $r = q_job_execute($job, $tool);
        $ok = (bool)$r['ok'];
        $result = $r['result'];
        $output = $r['output'];
    } catch (Throwable $e) {
        $ok = false;
        $error = $e->getMessage();
    }
    $latency = (int)round((microtime(true) - $start) * 1000);
    if ($ok) {
        $db->prepare('UPDATE ai_jobs SET status = ?, result_json = ?, output_file = ?, error = NULL, latency_ms = ?, finished_at = ? WHERE id = ?')
            ->execute(['done', json_encode($result, JSON_UNESCAPED_UNICODE), $output, $latency, q_now(), $jobId]);
    } else {
        $db->prepare('UPDATE ai_jobs SET status = ?, error = ?, latency_ms = ?, finished_at = ? WHERE id = ?')
            ->execute(['failed', mb_substr((string)$error, 0, 1000), $latency, q_now(), $jobId]);
        // برگشت کردیت در صورت خطا
        if ((int)$job['credits_charged'] > 0) {
            $db->beginTransaction();
            $db->prepare('UPDATE users SET credits = credits + ? WHERE id = ?')->execute([(int)$job['credits_charged'], (int)$job['user_id']]);
            $db->prepare('INSERT INTO credit_ledger (user_id, delta, reason, admin_id, created_at) VALUES (?, ?, ?, NULL, ?)')
                ->execute([(int)$job['user_id'], (int)$job['credits_charged'], 'بازگشت کردیت کار ناموفق #' . $jobId, q_now()]);
            $db->prepare('UPDATE ai_jobs SET credits_charged = 0 WHERE id = ?')->execute([$jobId]);
            $db->commit();
        }
    }
}

/** برداشتن کارهای در صف و پردازش آن‌ها (برای cron یا after-response) */
function q_jobs_work(int $limit = 2): int
{
    $db = q_db();
    @set_time_limit(0);
    // کارهای گیرکردهٔ بیش از ۱۰ دقیقه را دوباره در صف بگذار
    $db->prepare("UPDATE ai_jobs SET status = 'failed', error = 'پردازش بیش از حد طول کشید.', finished_at = ? WHERE status = 'processing' AND created_at < ? AND attempts >= 3")
        ->execute([q_now(), gmdate('Y-m-d H:i:s', time() - 600)]);
    $db->prepare("UPDATE ai_jobs SET status = 'queued' WHERE status = 'processing' AND created_at < ? AND attempts < 3")
        ->execute([gmdate('Y-m-d H:i:s', time() - 600)]);

    $stmt = $db->prepare("SELECT id FROM ai_jobs WHERE status = 'queued' ORDER BY id ASC LIMIT " . (int)$limit);
    $stmt->execute();
    $ids = array_map('intval', array_column($stmt->fetchAll(), 'id'));
    $done = 0;
    foreach ($ids as $id) {
        // قفل اتمیک
        $claim = $db->prepare("UPDATE ai_jobs SET status = 'processing', attempts = attempts + 1, finished_at = NULL WHERE id = ? AND status = 'queued'");
        $claim->execute([$id]);
        if ($claim->rowCount() !== 1) {
            continue;
        }
        q_job_process($id);
        $done++;
    }
    return $done;
}

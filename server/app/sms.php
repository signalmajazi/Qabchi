<?php
declare(strict_types=1);

/**
 * کلاینت آی‌پی‌پنل (ippanel.com) — Edge API
 * مستندات: https://github.com/ippanelcom/Edge-Document
 * POST {base_url}/api/send
 */

function q_sms_log(string $phone, string $purpose, string $status, string $message, $response = null): void
{
    $stmt = q_db()->prepare('INSERT INTO sms_log (phone, purpose, provider, status, message, response, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)');
    $resp = $response === null ? null : (is_string($response) ? $response : json_encode($response, JSON_UNESCAPED_UNICODE));
    $stmt->execute([$phone, q_str($purpose, 40), 'ippanel', q_str($status, 20), q_str($message, 500), $resp === null ? null : mb_substr($resp, 0, 4000), q_now()]);
}

/**
 * ارسال پیامک با آی‌پی‌پنل
 * @return array{ok:bool, message:string, response:mixed, mode:string}
 */
function q_sms_send(string $phoneLocal, string $message, string $purpose = 'otp', array $patternParams = []): array
{
    $mode = q_setting('sms_mode', 'log'); // log | live
    $e164 = q_phone_e164($phoneLocal);

    if ($mode !== 'live') {
        q_sms_log($phoneLocal, $purpose, 'test', $message, ['mode' => 'log']);
        return ['ok' => true, 'message' => 'حالت آزمایشی: پیامک واقعی ارسال نشد.', 'response' => null, 'mode' => 'log'];
    }

    $token = q_decrypt(q_setting('sms_api_key', ''));
    if ($token === '') {
        q_sms_log($phoneLocal, $purpose, 'failed', $message, ['error' => 'sms_api_key missing']);
        return ['ok' => false, 'message' => 'کلید API آی‌پی‌پنل در پنل مدیریت تنظیم نشده است.', 'response' => null, 'mode' => 'live'];
    }

    $base = rtrim(q_setting('sms_base_url', 'https://edge.ippanel.com/v1'), '/');
    $from = trim(q_setting('sms_webservice_from', '') ?: q_setting('sms_sender', ''));
    $scheme = q_setting('sms_auth_scheme', 'raw');
    $authHeader = $scheme === 'bearer' ? ('Bearer ' . $token) : $token;

    $usePattern = q_setting('sms_pattern_enabled', '0') === '1' && trim(q_setting('sms_pattern_code', '')) !== '' && $purpose === 'otp';
    if ($usePattern) {
        // الگو: فقط یک گیرنده، پارامترها با نام فیلد الگو
        $paramName = q_setting('sms_pattern_param', 'code') ?: 'code';
        $body = [
            'sending_type' => 'pattern',
            'from_number' => $from,
            'code' => trim(q_setting('sms_pattern_code', '')),
            'recipients' => [$e164],
            'params' => [$paramName => (string)($patternParams['code'] ?? '')],
        ];
        $logMsg = 'pattern:' . $body['code'] . ' ' . json_encode($body['params'], JSON_UNESCAPED_UNICODE);
    } else {
        $body = [
            'sending_type' => 'webservice',
            'from_number' => $from,
            'message' => $message,
            'params' => ['recipients' => [$e164]],
        ];
        $logMsg = $message;
    }

    $ch = curl_init($base . '/api/send');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: ' . $authHeader,
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        q_sms_log($phoneLocal, $purpose, 'failed', $logMsg, ['curl_error' => $err]);
        return ['ok' => false, 'message' => 'ارتباط با سرویس پیامک برقرار نشد.', 'response' => null, 'mode' => 'live'];
    }
    $decoded = json_decode((string)$raw, true);
    $ok = $http >= 200 && $http < 300 && is_array($decoded) && (($decoded['meta']['status'] ?? false) === true);
    q_sms_log($phoneLocal, $purpose, $ok ? 'sent' : 'failed', $logMsg, ['http' => $http, 'body' => $decoded ?? mb_substr((string)$raw, 0, 1000)]);

    if ($ok) {
        return ['ok' => true, 'message' => 'پیامک ارسال شد.', 'response' => $decoded, 'mode' => 'live'];
    }
    $providerMsg = is_array($decoded) ? (string)($decoded['meta']['message'] ?? '') : '';
    return [
        'ok' => false,
        'message' => $providerMsg !== '' ? ('آی‌پی‌پنل: ' . $providerMsg) : 'ارسال پیامک ناموفق بود.',
        'response' => $decoded,
        'mode' => 'live',
    ];
}

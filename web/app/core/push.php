<?php
declare(strict_types=1);
/*
 * Push notifications through Firebase Cloud Messaging (HTTP v1).
 * No SDK needed: a service-account JWT is signed with OpenSSL and exchanged for an access token.
 * Every app install subscribes to the topic "all"; one request reaches every device (iOS via APNs + Android).
 */

const PUSH_TOPIC = 'all';

/** Creates the push tables on installs made before this feature existed. */
function ensure_push_schema(): void
{
    if (setting('schema_push', '') === '1') return;
    $sql = file_get_contents(ROOT . '/install/schema.sql');
    if ($sql && preg_match_all('~CREATE TABLE IF NOT EXISTS (device_tokens|push_notifications) \(.*?\) ENGINE=InnoDB[^;]*;~s', $sql, $m)) {
        foreach ($m[0] as $stmt) DB::pdo()->exec($stmt);
    } else {
        DB::pdo()->exec("CREATE TABLE IF NOT EXISTS device_tokens (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, token VARCHAR(255) NOT NULL, platform ENUM('ios','android') NOT NULL, lang VARCHAR(5) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uq_device_token (token)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        DB::pdo()->exec("CREATE TABLE IF NOT EXISTS push_notifications (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, body VARCHAR(300) NOT NULL, link VARCHAR(120) NULL, status ENUM('sent','failed') NOT NULL, response VARCHAR(500) NULL, sent_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    set_setting('schema_push', '1');
}

/** @return array|null decoded service account (project_id, client_email, private_key, token_uri) */
function fcm_account(): ?array
{
    $raw = (string)setting('fcm_service_account', '');
    if ($raw === '') return null;
    $j = json_decode($raw, true);
    if (!is_array($j) || empty($j['project_id']) || empty($j['client_email']) || empty($j['private_key'])) return null;
    return $j;
}

function b64url(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function http_post(string $url, string $body, array $headers): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$code, $res === false ? $err : (string)$res];
    }
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $body, 'timeout' => 20, 'ignore_errors' => true]]);
    $res = @file_get_contents($url, false, $ctx);
    $code = 0;
    foreach ($http_response_header ?? [] as $h) if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) $code = (int)$m[1];
    return [$code, (string)$res];
}

function fcm_access_token(array $sa): string
{
    $cache = json_decode((string)setting('fcm_token_cache', ''), true);
    if (is_array($cache) && ($cache['exp'] ?? 0) > time() + 60 && ($cache['sub'] ?? '') === $sa['client_email']) return $cache['token'];
    $now = time();
    $tokenUri = $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token';
    $jwt = b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . b64url(json_encode([
        'iss' => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => $tokenUri,
        'iat' => $now,
        'exp' => $now + 3600,
    ]));
    $key = openssl_pkey_get_private($sa['private_key']);
    if (!$key || !openssl_sign($jwt, $sig, $key, OPENSSL_ALGO_SHA256)) throw new RuntimeException('مفتاح حساب الخدمة غير صالح.');
    $jwt .= '.' . b64url($sig);
    [$code, $res] = http_post($tokenUri, http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]), ['Content-Type: application/x-www-form-urlencoded']);
    $j = json_decode($res, true);
    if ($code !== 200 || empty($j['access_token'])) throw new RuntimeException('تعذّر الحصول على صلاحية Firebase: ' . mb_substr($res, 0, 200));
    set_setting('fcm_token_cache', json_encode(['token' => $j['access_token'], 'exp' => $now + (int)($j['expires_in'] ?? 3600), 'sub' => $sa['client_email']]));
    return $j['access_token'];
}

/**
 * Send a notification to every device subscribed to the "all" topic.
 * $link is an in-app path such as /video/12, /article/3, /program/2.
 * @return array{0:bool,1:string} [ok, message]
 */
function push_send(string $title, string $body, ?string $link = null): array
{
    ensure_push_schema();
    $title = mb_substr(trim($title), 0, 120);
    $body = mb_substr(trim($body), 0, 300);
    $sa = fcm_account();
    if (!$sa) return [false, 'لم يتم إعداد Firebase بعد (الإعدادات ← الإشعارات).'];
    try {
        $token = fcm_access_token($sa);
        $msg = ['message' => [
            'topic' => PUSH_TOPIC,
            'notification' => ['title' => $title, 'body' => $body],
            'data' => ['link' => (string)$link],
            'android' => ['priority' => 'high', 'notification' => ['sound' => 'default', 'default_vibrate_timings' => true]],
            'apns' => ['headers' => ['apns-priority' => '10'], 'payload' => ['aps' => ['sound' => 'default']]],
        ]];
        [$code, $res] = http_post(
            'https://fcm.googleapis.com/v1/projects/' . rawurlencode($sa['project_id']) . '/messages:send',
            json_encode($msg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ['Content-Type: application/json; charset=utf-8', 'Authorization: Bearer ' . $token]
        );
        $ok = $code === 200;
        $out = $ok ? 'أُرسل الإشعار.' : 'فشل الإرسال (' . $code . '): ' . mb_substr($res, 0, 300);
    } catch (Throwable $e) {
        $ok = false;
        $out = $e->getMessage();
    }
    DB::insert('push_notifications', ['title' => $title, 'body' => $body, 'link' => $link ?: null, 'status' => $ok ? 'sent' : 'failed', 'response' => mb_substr($out, 0, 500), 'sent_by' => current_user()['id'] ?? null]);
    audit('إشعار: ' . $title . ($ok ? '' : ' (فشل)'));
    return [$ok, $out];
}

<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Baghdad');
mb_internal_encoding('UTF-8');

$cfgFile = ROOT . '/config/config.php';
if (!is_file($cfgFile)) {
    $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
    if ($isApi) {
        http_response_code(503);
        header('Content-Type: application/json');
        exit('{"ok":false,"error":"not_installed"}');
    }
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    header('Location: ' . $base . '/install/');
    exit;
}
define('CONFIG', require $cfgFile);

$debug = !empty(CONFIG['debug']);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-errors.log');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('ci_sess');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if ($https) header('Strict-Transport-Security: max-age=15552000');

require ROOT . '/app/core/core.php';
require ROOT . '/app/core/content.php';
require ROOT . '/app/core/mailer.php';
require ROOT . '/app/core/accounts.php';
require ROOT . '/app/core/push.php';
require ROOT . '/app/core/migrate.php';

set_exception_handler(function (Throwable $e) use ($debug) {
    error_log((string)$e);
    $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
    if ($isApi) json_error($debug ? $e->getMessage() : 'server_error', 500);
    http_response_code(500);
    echo $debug ? '<pre>' . e((string)$e) . '</pre>' : 'حدث خطأ غير متوقع. حاول لاحقاً.';
});

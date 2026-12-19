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

require ROOT . '/app/core/security.php';
$isApiRequest = (bool)preg_match('~/api(/|$)~', (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
send_security_headers($isApiRequest);
start_secure_session();

require ROOT . '/app/core/core.php';
require ROOT . '/app/core/storage.php';
require ROOT . '/app/core/importer.php';
require ROOT . '/app/core/content.php';
require ROOT . '/app/core/mailer.php';
require ROOT . '/app/core/accounts.php';
require ROOT . '/app/core/push.php';
require ROOT . '/app/core/migrate.php';
maybe_migrate();

set_exception_handler(function (Throwable $e) use ($debug) {
    error_log((string)$e);
    $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
    if ($isApi) json_error($debug ? $e->getMessage() : 'server_error', 500);
    http_response_code(500);
    echo $debug ? '<pre>' . e((string)$e) . '</pre>' : 'حدث خطأ غير متوقع. حاول لاحقاً.';
});

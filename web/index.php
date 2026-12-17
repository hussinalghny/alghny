<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$router = new Router();
require ROOT . '/app/controllers/api.php';
require ROOT . '/app/controllers/site.php';
require ROOT . '/app/controllers/admin.php';

// Path relative to the install folder (supports installing in a sub-directory).
$base = rtrim(parse_url(CONFIG['app_url'], PHP_URL_PATH) ?: '', '/');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base)) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE') $method = 'DELETE';

if (!$router->dispatch($method, $path)) {
    if (str_starts_with($path, '/api/')) json_error('not_found', 404);
    http_response_code(404);
    view('site/404', ['title' => 'الصفحة غير موجودة']);
}

<?php
declare(strict_types=1);
/* CLI: php app/cli/migrate.php — applies database upgrades after an update. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('ROOT', dirname(__DIR__, 2));
date_default_timezone_set('Asia/Baghdad');
if (!is_file(ROOT . '/config/config.php')) {
    fwrite(STDERR, "Not installed yet: open /install in the browser first.\n");
    exit(0);
}
define('CONFIG', require ROOT . '/config/config.php');
$_SERVER['REQUEST_METHOD'] = 'CLI';
require ROOT . '/app/core/core.php';
require ROOT . '/app/core/storage.php';
require ROOT . '/app/core/content.php';
require ROOT . '/app/core/push.php';
require ROOT . '/app/core/migrate.php';
$done = run_migrations();
echo $done ? 'Applied: ' . implode(', ', $done) . "\n" : "Database is up to date.\n";

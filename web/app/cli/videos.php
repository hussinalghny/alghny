<?php
declare(strict_types=1);
/*
 * CLI (run inside the site folder):
 *   php app/cli/videos.php faststart   fix local videos so iPhone/Safari start playing immediately
 *   php app/cli/videos.php migrate     fix + move local videos to Cloudflare R2 (R2 must be enabled in settings)
 * Safe to run again: finished videos are skipped. A local file is deleted only after R2 confirms the same size.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('ROOT', dirname(__DIR__, 2));
date_default_timezone_set('Asia/Baghdad');
if (!is_file(ROOT . '/config/config.php')) {
    fwrite(STDERR, "Not installed yet.\n");
    exit(1);
}
define('CONFIG', require ROOT . '/config/config.php');
$_SERVER['REQUEST_METHOD'] = 'CLI';
require ROOT . '/app/core/core.php';
require ROOT . '/app/core/storage.php';
set_time_limit(0);

$cmd = $argv[1] ?? '';
if (!in_array($cmd, ['faststart', 'migrate'], true)) {
    echo "Usage: php app/cli/videos.php faststart|migrate\n";
    exit(1);
}
if ($cmd === 'migrate' && !r2_conf()) {
    echo "R2 غير مفعّل. فعّله من لوحة التحكم ← الإعدادات ← تخزين الفيديو أولاً.\n";
    exit(1);
}

$rows = DB::all("SELECT id, title, file FROM videos WHERE source = 'upload' AND file LIKE 'uploads/videos/%' ORDER BY id");
echo count($rows) . " فيديو على الاستضافة\n";
$fixed = $moved = $failed = 0;
foreach ($rows as $i => $v) {
    $abs = ROOT . '/' . $v['file'];
    $label = sprintf('[%d/%d] #%d %s', $i + 1, count($rows), $v['id'], mb_substr($v['title'], 0, 40));
    if (!is_file($abs)) { echo "$label — الملف مفقود، تخطّي\n"; $failed++; continue; }
    if (!str_ends_with(strtolower($abs), '.webm') && mp4_needs_faststart($abs)) {
        if (mp4_faststart($abs)) { $fixed++; echo "$label — صُلّح (fast start)\n"; }
        else echo "$label — ما انصلح (ملف غير اعتيادي)، يبقى كما هو\n";
    }
    if ($cmd === 'migrate') {
        $mb = round(filesize($abs) / 1048576, 1);
        echo "$label — رفع {$mb}MB إلى R2... ";
        $err = null;
        $new = offload_video($v['file'], $err);
        if ($new === $v['file']) { echo "فشل: $err\n"; $failed++; continue; }
        DB::q('UPDATE videos SET file = ? WHERE id = ?', [$new, $v['id']]);
        $moved++;
        echo "✓\n";
    }
}
echo "\nانتهى: صُلّح $fixed" . ($cmd === 'migrate' ? " · انتقل إلى R2 $moved" : '') . " · مشاكل $failed\n";

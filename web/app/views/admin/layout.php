<?php
$me = current_user();
$path = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$base = rtrim(parse_url(CONFIG['app_url'], PHP_URL_PATH) ?: '', '/');
$rel = substr($path, strlen($base)) ?: '/';
$openReports = (int)DB::val("SELECT COUNT(*) FROM reports WHERE status = 'open'");
$pendingC = (int)DB::val("SELECT COUNT(*) FROM comments WHERE status = 'pending'");
$items = [
    ['admin', 'نظرة عامة', ['admin', 'editor', 'moderator'], 0],
    ['admin/videos', 'الفيديوهات', CONTENT_ROLES, 0],
    ['admin/programs', 'البرامج', CONTENT_ROLES, 0],
    ['admin/articles', 'المقالات', CONTENT_ROLES, 0],
    ['admin/categories', 'التصنيفات', CONTENT_ROLES, 0],
    ['admin/notifications', 'الإشعارات', CONTENT_ROLES, 0],
    ['admin/reports', 'البلاغات', MOD_ROLES, $openReports],
    ['admin/comments', 'التعليقات', MOD_ROLES, $pendingC],
    ['admin/users', 'المستخدمون', MOD_ROLES, 0],
    ['admin/words', 'الكلمات المحظورة', MOD_ROLES, 0],
    ['admin/pages', 'الصفحات', ADMIN_ONLY, 0],
    ['admin/settings', 'الإعدادات', ADMIN_ONLY, 0],
    ['admin/logs', 'سجل التدقيق', ADMIN_ONLY, 0],
];
$f = flash();
$roleL = ['admin' => 'مدير', 'editor' => 'محرر', 'moderator' => 'مشرف'];
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)"><meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="robots" content="noindex">
<title><?= e(($title ?? '') . ' — لوحة التحكم') ?></title>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<?php
$mobileTabs = [
    ['admin', 'الرئيسية', 'M3 10.5 12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z', ['admin', 'editor', 'moderator'], 0],
    ['admin/videos', 'الفيديوهات', 'M4 5h11a2 2 0 0 1 2 2v2l4-3v12l-4-3v2a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z', CONTENT_ROLES, 0],
    ['admin/articles', 'المقالات', 'M6 3h9l5 5v13H6zM14 3v6h6M9 13h8M9 17h8', CONTENT_ROLES, 0],
    ['admin/reports', 'البلاغات', 'M5 21V4h11l-1 4 4 4H6', MOD_ROLES, $openReports],
];
$cur = 'لوحة التحكم';
foreach ($items as [$href, $label]) { if ($href === 'admin' ? $rel === '/admin' : str_starts_with($rel, '/' . $href)) $cur = $label; }
?>
<header class="topbar">
  <button class="ic" id="menuBtn" aria-label="القائمة" aria-controls="side" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  <div class="tt"><?= e($title ?? $cur) ?></div>
  <a class="ic" href="<?= e(base_url('')) ?>" target="_blank" aria-label="فتح الموقع"><svg viewBox="0 0 24 24"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg></a>
</header>
<div class="scrim" id="scrim" hidden></div>
<div class="shell">
<aside class="side" id="side">
  <div class="sidehead"><a class="brand" href="<?= e(base_url('admin')) ?>"><img src="<?= asset('img/logo.png') ?>" alt=""><span><?= e(site_name()) ?></span></a>
  <button class="ic closeb" id="closeBtn" aria-label="إغلاق"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
  <nav>
  <?php foreach ($items as [$href, $label, $roles, $badge]): if (!in_array($me['role'], $roles, true)) continue;
    $on = $href === 'admin' ? $rel === '/admin' : str_starts_with($rel, '/' . $href); ?>
    <a class="<?= $on ? 'on' : '' ?>" href="<?= e(base_url($href)) ?>"><?= e($label) ?><?php if ($badge): ?><span class="bdg"><?= $badge ?></span><?php endif; ?></a>
  <?php endforeach; ?>
  </nav>
  <div class="who"><b><?= e($me['name']) ?></b><span><?= e($roleL[$me['role']] ?? '') ?></span>
    <a href="<?= e(base_url('')) ?>" target="_blank">فتح الموقع ↗</a>
    <span>الإصدار: <?= e(trim((string)@file_get_contents(ROOT . '/storage/version.txt')) ?: 'محلي') ?></span>
    <form method="post" action="<?= e(base_url('logout')) ?>"><?= csrf_field() ?><button>تسجيل الخروج</button></form></div>
</aside>
<main class="main">
  <?php if ($f): ?><div class="flash <?= e($f['t']) ?>" role="status"><?= e($f['m']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
</div>
<nav class="tabbar" aria-label="التنقل">
<?php foreach ($mobileTabs as [$href, $label, $icon, $roles, $badge]): if (!in_array($me['role'], $roles, true)) continue;
  $on = $href === 'admin' ? $rel === '/admin' : str_starts_with($rel, '/' . $href); ?>
  <a class="<?= $on ? 'on' : '' ?>" href="<?= e(base_url($href)) ?>"><span class="ti"><svg viewBox="0 0 24 24"><path d="<?= $icon ?>"/></svg><?php if ($badge): ?><i><?= $badge ?></i><?php endif; ?></span><?= e($label) ?></a>
<?php endforeach; ?>
  <button type="button" id="moreBtn"><span class="ti"><svg viewBox="0 0 24 24"><path d="M5 12h.01M12 12h.01M19 12h.01"/></svg><?php if ($pendingC): ?><i><?= $pendingC ?></i><?php endif; ?></span>المزيد</button>
</nav>
<script src="<?= asset('js/admin.js') ?>"></script>
</body></html>

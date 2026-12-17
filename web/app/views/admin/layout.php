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
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= e(($title ?? '') . ' — لوحة التحكم') ?></title>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<div class="shell">
<aside class="side">
  <a class="brand" href="<?= e(base_url('admin')) ?>"><img src="<?= asset('img/logo.png') ?>" alt=""><span><?= e(site_name()) ?></span></a>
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
  <?php if ($f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body></html>

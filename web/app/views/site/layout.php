<?php
require_once __DIR__ . '/_cards.php';
$me = current_user();
$siteName = site_name();
$pageTitle = isset($title) && $title !== $siteName ? $title . ' — ' . $siteName : $siteName;
$desc = $desc ?? setting('site_tagline', '');
$path = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$nav = ['' => 'الرئيسية', 'videos' => 'الفيديوهات', 'shorts' => 'قصيرة', 'programs' => 'البرامج', 'articles' => 'المقالات'];
$f = flash();
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex"><?php endif; ?>
<?php if (!empty($canonical)): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($title ?? $siteName) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="<?= e($og_type ?? 'website') ?>">
<?php if (!empty($canonical)): ?><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
<meta property="og:image" content="<?= e($og_image ?? base_url('assets/img/icon-512.png')) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#000000">
<?php if (function_exists('app_store_id') && ($asid = app_store_id())): ?><meta name="apple-itunes-app" content="app-id=<?= e($asid) ?>"><?php endif; ?>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="base" content="<?= e(rtrim(CONFIG['app_url'], '/')) ?>">
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<link rel="manifest" href="<?= e(base_url('manifest.webmanifest')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
</head>
<body data-auth="<?= $me ? '1' : '0' ?>">
<header class="hd">
  <div class="hd-in">
    <a class="brand" href="<?= e(base_url('')) ?>"><img src="<?= asset('img/logo.png') ?>" alt=""><span><?= e($siteName) ?></span></a>
    <nav class="nav"><?php foreach ($nav as $k => $l): $on = ('/' . $k === $path) || ($k !== '' && str_starts_with($path, '/' . $k)); ?><a href="<?= e(base_url($k)) ?>" class="<?= $on ? 'on' : '' ?>"><?= e($l) ?></a><?php endforeach; ?></nav>
    <form class="srch" action="<?= e(base_url('search')) ?>" method="get" role="search"><input type="search" name="q" placeholder="ابحث…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="بحث"></form>
    <?php if ($me): ?>
      <a class="me" href="<?= e(base_url('account')) ?>" title="حسابي"><?= avatar_html($me, 34) ?></a>
    <?php else: ?>
      <a class="btn sm" href="<?= e(base_url('login')) ?>">دخول</a>
    <?php endif; ?>
  </div>
</header>
<?php if ($f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endif; ?>
<main class="main"><?= $content ?></main>
<footer class="ft">
  <div class="ft-in">
    <div><a class="brand" href="<?= e(base_url('')) ?>"><img src="<?= asset('img/logo.png') ?>" alt=""><span><?= e($siteName) ?></span></a><p><?= e(setting('site_tagline', '')) ?></p></div>
    <?= function_exists('store_buttons') ? store_buttons('ft-stores') : '' ?>
    <nav>
      <a href="<?= e(base_url('page/about')) ?>">عن المنصة</a>
      <a href="<?= e(base_url('page/guidelines')) ?>">إرشادات المجتمع</a>
      <a href="<?= e(base_url('page/terms')) ?>">شروط الاستخدام</a>
      <a href="<?= e(base_url('page/privacy')) ?>">سياسة الخصوصية</a>
      <a href="<?= e(base_url('page/support')) ?>">الدعم والتواصل</a>
    </nav>
    <p class="cp">© <?= date('Y') ?> <?= e($siteName) ?> · <?= e(setting('contact_email', '')) ?></p>
    <a class="pby" href="https://ghanicode.com" target="_blank" rel="noopener" aria-label="Powered by Ghani Code">
      <span>Powered by</span>
      <img class="pby-l" src="<?= asset('img/ghanicode-black.png') ?>" alt="" width="66" height="30">
      <img class="pby-d" src="<?= asset('img/ghanicode-white.png') ?>" alt="" width="66" height="30">
      <b>Ghani Code</b>
    </a>
  </div>
</footer>
<div id="modal" class="modal" hidden></div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="<?= asset('js/site.js') ?>"></script>
</body>
</html>

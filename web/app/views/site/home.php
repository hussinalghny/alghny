<?php require_once __DIR__ . '/_cards.php'; ?>
<?php if ($featured): ?>
<a class="hero" href="<?= e(base_url('v/' . $featured['slug'])) ?>">
  <span class="th<?= $featured['thumbnail'] ? '' : ' ph' ?>"><?php if ($featured['thumbnail']): ?><img src="<?= e($featured['thumbnail']) ?>" alt=""><?php endif; ?></span>
  <span class="hero-tx"><span class="k">مميز<?= $featured['program'] ? ' · ' . e($featured['program']['title']) : '' ?></span><b><?= e($featured['title']) ?></b><span class="play">▶ شاهد الآن</span></span>
</a>
<?php else: ?>
<section class="intro"><h1><?= e(site_name()) ?></h1><p><?= e(setting('site_tagline', '')) ?></p></section>
<?php endif; ?>

<?php if ($shorts): ?>
<section class="sec"><div class="sh"><h2>قصيرة</h2><a href="<?= e(base_url('shorts')) ?>">عرض الكل</a></div><div class="rail">
<?php foreach ($shorts as $v) echo scard($v); ?></div></section>
<?php endif; ?>

<section class="sec"><div class="sh"><h2>أحدث الفيديوهات</h2><a href="<?= e(base_url('videos')) ?>">عرض الكل</a></div>
<?= $latest ? '<div class="grid">' . implode('', array_map('vcard', $latest)) . '</div>' : empty_state('لا توجد فيديوهات بعد.') ?></section>

<?php if ($programs): ?>
<section class="sec"><div class="sh"><h2>البرامج</h2><a href="<?= e(base_url('programs')) ?>">عرض الكل</a></div><div class="grid g4">
<?php foreach ($programs as $p) echo pcard($p); ?></div></section>
<?php endif; ?>

<section class="sec"><div class="sh"><h2>المقالات</h2><a href="<?= e(base_url('articles')) ?>">عرض الكل</a></div>
<?= $articles ? '<div class="alist">' . implode('', array_map(fn($a) => acard($a), $articles)) . '</div>' : empty_state('لا توجد مقالات بعد.') ?></section>
<?= app_badges() ?>

<?php require_once __DIR__ . '/_cards.php'; ?>
<section class="phero">
  <span class="th<?= $p['cover'] ? '' : ' ph' ?>"><?php if ($p['cover']): ?><img src="<?= e($p['cover']) ?>" alt=""><?php endif; ?></span>
  <div><span class="mt k">برنامج<?= $p['category'] ? ' · ' . e($p['category']) : '' ?></span><h1><?= e($p['title']) ?></h1>
  <?php if ($p['host']): ?><p class="mt">تقديم: <?= e($p['host']) ?></p><?php endif; ?>
  <?php if ($p['description']): ?><p><?= nl2br(e($p['description'])) ?></p><?php endif; ?>
  <p class="mt"><?= count($episodes) ?> حلقة</p>
  <?php if ($episodes): ?><a class="btn" href="<?= e(base_url('v/' . $episodes[0]['slug'])) ?>">▶ شاهد الحلقة الأولى</a><?php endif; ?></div>
</section>
<section class="sec"><div class="sh"><h2>الحلقات</h2></div>
<?= $episodes ? '<div class="grid">' . implode('', array_map('vcard', $episodes)) . '</div>' : empty_state('لا توجد حلقات منشورة بعد.') ?></section>

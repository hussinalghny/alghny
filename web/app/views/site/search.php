<?php require_once __DIR__ . '/_cards.php'; ?>
<div class="ph-hd"><h1>بحث</h1>
<form action="<?= e(base_url('search')) ?>" class="bigsearch"><input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث في الفيديوهات والبرامج والمقالات" autofocus><button class="btn">بحث</button></form></div>
<?php if ($q !== ''): $n = count($res['videos']) + count($res['articles']) + count($res['programs']); ?>
  <?php if (!$n): echo empty_state('لا نتائج لـ «' . $q . '».'); endif; ?>
  <?php if ($res['programs']): ?><section class="sec"><div class="sh"><h2>البرامج</h2></div><div class="grid g4"><?= implode('', array_map('pcard', $res['programs'])) ?></div></section><?php endif; ?>
  <?php if ($res['videos']): ?><section class="sec"><div class="sh"><h2>الفيديوهات</h2></div><div class="grid"><?= implode('', array_map('vcard', $res['videos'])) ?></div></section><?php endif; ?>
  <?php if ($res['articles']): ?><section class="sec"><div class="sh"><h2>المقالات</h2></div><div class="alist"><?= implode('', array_map(fn($a) => acard($a), $res['articles'])) ?></div></section><?php endif; ?>
<?php endif; ?>

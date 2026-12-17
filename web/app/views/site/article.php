<?php require_once __DIR__ . '/_cards.php'; ?>
<article class="read">
  <span class="mt k"><?= e($a['category'] ?? '') ?></span>
  <h1><?= e($a['title']) ?></h1>
  <p class="mt"><?= $a['author'] ? e($a['author']) . ' · ' : '' ?><?= e(date('Y/m/d', strtotime($a['published_at']))) ?> · <?= (int)$a['reading_minutes'] ?> د قراءة</p>
  <?php if ($a['cover']): ?><img class="cover" src="<?= e($a['cover']) ?>" alt=""><?php endif; ?>
  <div class="body"><?= $a['body_html'] ?></div>
  <?php $type = 'article'; $item = $a; require __DIR__ . '/_engage.php'; ?>
</article>
<?php if ($more): ?><section class="sec narrow"><div class="sh"><h2>اقرأ أيضاً</h2></div><div class="alist"><?php foreach ($more as $m) echo acard($m); ?></div></section><?php endif; ?>
<script>window.__comments = true;</script>

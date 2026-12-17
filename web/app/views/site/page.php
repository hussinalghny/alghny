<article class="read doc"><h1><?= e($p['title']) ?></h1><p class="mt">آخر تحديث: <?= e(date('Y/m/d', strtotime($p['updated_at']))) ?></p><div class="body"><?= $p['body_html'] ?></div></article>

<?php require_once __DIR__ . '/_cards.php'; ?>
<div class="ph-hd"><h1>المقالات</h1></div>
<?php if (!$items): echo empty_state('لا توجد مقالات بعد.'); else: ?>
<div class="alist"><?php foreach ($items as $i => $a) echo acard($a, $page === 1 && $i === 0); ?></div>
<?= pager($page, $more, 'articles') ?>
<?php endif; ?>

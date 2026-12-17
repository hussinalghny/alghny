<?php require_once __DIR__ . '/_cards.php'; ?>
<div class="ph-hd"><h1>الفيديوهات</h1>
<div class="chips"><a class="chip <?= $cat ? '' : 'on' ?>" href="<?= e(base_url('videos')) ?>">الكل</a><?php foreach ($cats as $c): ?><a class="chip <?= $cat === (int)$c['id'] ? 'on' : '' ?>" href="<?= e(base_url('videos?cat=' . $c['id'])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?><a class="chip" href="<?= e(base_url('shorts')) ?>">قصيرة ←</a></div></div>
<?= $items ? '<div class="grid">' . implode('', array_map('vcard', $items)) . '</div>' : empty_state('لا توجد فيديوهات.') ?>
<?= pager($page, $more, 'videos' . ($cat ? '?cat=' . $cat : '')) ?>

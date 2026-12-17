<?php require_once __DIR__ . '/_cards.php'; ?>
<div class="ph-hd"><h1>فيديوهات قصيرة</h1></div>
<?php if (!$items): echo empty_state('لا توجد فيديوهات قصيرة بعد.'); else: ?>
<div class="shorts" id="shorts">
<?php foreach ($items as $v): ?>
  <article class="short" data-id="<?= (int)$v['id'] ?>">
    <video src="<?= e($v['video_url']) ?>" <?= $v['thumbnail'] ? 'poster="' . e($v['thumbnail']) . '"' : '' ?> playsinline loop preload="metadata"></video>
    <div class="cap"><b><?= e($v['title']) ?></b><?php if ($v['description']): ?><p><?= e(mb_substr($v['description'], 0, 140)) ?></p><?php endif; ?></div>
    <div class="side">
      <button class="sbtn<?= $v['liked'] ? ' on' : '' ?>" data-like="video" data-id="<?= (int)$v['id'] ?>" aria-label="إعجاب"><?= icon('heart') ?><span data-count><?= fmt_num($v['likes']) ?></span></button>
      <a class="sbtn" href="<?= e(base_url('v/' . $v['slug'])) ?>#comments" aria-label="التعليقات"><?= icon('comment') ?><span><?= fmt_num($v['comments']) ?></span></a>
      <button class="sbtn<?= $v['saved'] ? ' on' : '' ?>" data-save="video" data-id="<?= (int)$v['id'] ?>" aria-label="حفظ"><?= icon('bookmark') ?></button>
      <button class="sbtn" data-share="<?= e($v['share_url']) ?>" aria-label="مشاركة"><?= icon('share') ?></button>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>التعليقات</h1><p class="sub">الوضع الحالي: <?= setting('comments_moderation', 'auto') === 'manual' ? 'مراجعة يدوية قبل النشر' : 'نشر تلقائي بعد فلترة الكلمات المحظورة' ?></p></div></div>
<div class="tools"><?php foreach (['pending' => 'بانتظار المراجعة', 'hidden' => 'مخفية', 'visible' => 'ظاهرة'] as $k => $l): ?><a class="chip <?= $st === $k ? 'on' : '' ?>" href="<?= e(base_url('admin/comments?status=' . $k)) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="rq">
<?php foreach ($rows as $c): ?><div class="rp"><div><b><?= e($c['name']) ?></b> <span class="sub">@<?= e($c['username']) ?> · <?= e(time_ago($c['created_at'])) ?><?= $c['ustatus'] === 'banned' ? ' · موقوف' : '' ?></span>
<p class="q"><?= nl2br(e($c['body'])) ?></p><span class="sub">على: <a href="<?= e(base_url(($c['target_type'] === 'video' ? 'v/' : 'a/') . $c['target_slug'])) ?>" target="_blank"><?= e($c['target_title'] ?? '—') ?></a></span></div>
<div class="bt"><?php if ($c['status'] !== 'visible') echo act_btn('admin/comments', ['id' => $c['id'], 'act' => 'visible', 'back' => $st], 'إظهار', true); ?>
<?php if ($c['status'] !== 'hidden') echo act_btn('admin/comments', ['id' => $c['id'], 'act' => 'hidden', 'back' => $st], 'إخفاء'); ?>
<?= act_btn('admin/comments', ['id' => $c['id'], 'act' => 'delete', 'back' => $st], 'حذف', false, 'حذف التعليق؟') ?>
<?= act_btn('admin/comments', ['id' => $c['id'], 'act' => 'ban', 'back' => $st], 'إيقاف الكاتب', false, 'إيقاف الحساب وإخفاء كل تعليقاته؟') ?></div></div><?php endforeach; ?>
<?php if (!$rows): ?><p class="sub">لا توجد تعليقات هنا.</p><?php endif; ?>
</div>

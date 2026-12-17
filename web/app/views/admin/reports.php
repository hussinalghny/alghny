<?php require_once __DIR__ . '/_ui.php'; $typeL = ['comment' => 'تعليق', 'user' => 'مستخدم', 'video' => 'فيديو', 'article' => 'مقال']; ?>
<div class="ahd"><div><h1>البلاغات</h1><p class="sub">تعهّد المنصة لمتجري Apple و Google: مراجعة البلاغات خلال 24 ساعة، وحذف المحتوى المسيء وإيقاف صاحبه.</p></div></div>
<div class="tools"><?php foreach (['open' => 'مفتوحة', 'resolved' => 'تمت المعالجة', 'dismissed' => 'متجاهلة'] as $k => $l): ?><a class="chip <?= $st === $k ? 'on' : '' ?>" href="<?= e(base_url('admin/reports?status=' . $k)) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="rq">
<?php foreach ($rows as $r): $t = $r['t']; $age = (time() - strtotime($r['created_at'])) / 3600; ?>
<div class="rp<?= $st === 'open' && $age > 20 ? ' late' : '' ?>"><div><span class="st"><?= e($typeL[$r['target_type']]) ?></span> <b><?= e(report_reasons()[$r['reason']] ?? $r['reason']) ?></b>
<p class="q"><?= isset($t['link']) ? '<a href="' . e(base_url($t['link'])) . '">' . e($t['label']) . '</a>' : e($t['label']) ?><?= isset($t['status']) && $t['status'] === 'hidden' ? ' <span class="sub">(مخفي تلقائياً)</span>' : '' ?></p>
<?php if ($r['details']): ?><p class="sub">«<?= e($r['details']) ?>»</p><?php endif; ?>
<span class="sub">من: <?= e($r['reporter_name'] ?? 'مستخدم محذوف') ?> · <?= e(time_ago($r['created_at'])) ?><?= $st === 'open' && $age > 20 ? ' · ⚠ يقترب من مهلة 24 ساعة' : '' ?><?= $r['resolution'] ? ' · ' . e($r['resolution']) . ' بواسطة ' . e($r['handler_name'] ?? '') : '' ?></span></div>
<?php if ($st === 'open'): ?><div class="bt">
  <?php if ($r['target_type'] === 'comment' && $t['exists']): ?><?= act_btn('admin/reports', ['id' => $r['id'], 'act' => 'remove'], 'حذف التعليق', true) ?><?php if (($t['status'] ?? '') === 'hidden') echo act_btn('admin/reports', ['id' => $r['id'], 'act' => 'restore'], 'إعادة إظهاره'); ?><?php endif; ?>
  <?php if (in_array($r['target_type'], ['video', 'article'], true)): ?><?= act_btn('admin/reports', ['id' => $r['id'], 'act' => 'hide_content'], 'أرشفة المحتوى', true) ?><?php endif; ?>
  <?php if (!empty($t['user_id'])): ?><?= act_btn('admin/reports', ['id' => $r['id'], 'act' => 'ban'], 'إيقاف الحساب', false, 'إيقاف الحساب وإخفاء تعليقاته؟') ?><?php endif; ?>
  <?= act_btn('admin/reports', ['id' => $r['id'], 'act' => 'dismiss'], 'تجاهل') ?>
</div><?php endif; ?></div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="sub">لا توجد بلاغات هنا.</p><?php endif; ?>
</div>

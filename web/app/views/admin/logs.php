<div class="ahd"><div><h1>سجل التدقيق</h1><p class="sub">آخر 300 إجراء إداري.</p></div></div>
<div class="tw"><table><thead><tr><th>الوقت</th><th>المنفّذ</th><th>الإجراء</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $l): ?><tr><td class="n"><?= e($l['created_at']) ?></td><td><?= e($l['name'] ?? '—') ?></td><td><?= e($l['action']) ?></td><td class="n" dir="ltr"><?= e($l['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>

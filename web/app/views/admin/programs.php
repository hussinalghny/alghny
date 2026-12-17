<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>البرامج</h1><p class="sub">البرنامج مجموعة حلقات. أضف الحلقات من صفحة الفيديوهات واختر البرنامج.</p></div><a class="ab k big" href="<?= e(base_url('admin/programs/new')) ?>">+ برنامج جديد</a></div>
<div class="tw"><table><thead><tr><th></th><th>البرنامج</th><th>المقدّم</th><th>الحلقات</th><th>الحالة</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr><td><?php if ($p['cover']): ?><img class="tn sq" src="<?= e(media_url($p['cover'])) ?>" alt=""><?php else: ?><span class="tn sq"></span><?php endif; ?></td>
<td><b><?= e($p['title']) ?></b></td><td><?= e($p['host_name'] ?? '') ?></td><td class="n"><?= (int)$p['eps'] ?></td><td><?= st_badge($p['status']) ?></td>
<td class="nw"><a class="ab" href="<?= e(base_url('admin/programs/' . $p['id'])) ?>">تعديل</a> <a class="ab" href="<?= e(base_url('admin/videos/new?program=' . $p['id'])) ?>">+ حلقة</a> <?= del_btn('admin/programs/' . $p['id'] . '/delete') ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="sub">لا توجد برامج.</td></tr><?php endif; ?>
</tbody></table></div>

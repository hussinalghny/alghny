<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>المقالات</h1></div><a class="ab k big" href="<?= e(base_url('admin/articles/new')) ?>">+ مقال جديد</a></div>
<div class="tools"><a class="chip <?= $st === '' ? 'on' : '' ?>" href="<?= e(base_url('admin/articles')) ?>">الكل</a><?php foreach (status_labels() as $k => $l): ?><a class="chip <?= $st === $k ? 'on' : '' ?>" href="<?= e(base_url('admin/articles?status=' . $k)) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="tw"><table><thead><tr><th>العنوان</th><th>الحالة</th><th>المشاهدات</th><th>التاريخ</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td><a href="<?= e(base_url('admin/articles/' . $a['id'])) ?>"><b><?= e($a['title']) ?></b></a><?= $a['featured'] ? ' <span class="sub">★</span>' : '' ?></td><td><?= st_badge($a['status']) ?></td>
<td class="n"><?= fmt_num((int)$a['views']) ?> · ♥ <?= (int)$a['likes_count'] ?> · 💬 <?= (int)$a['comments_count'] ?></td><td class="n"><?= e($a['published_at'] ? date('Y/m/d H:i', strtotime($a['published_at'])) : '—') ?></td>
<td class="nw"><a class="ab" href="<?= e(base_url('admin/articles/' . $a['id'])) ?>">تعديل</a> <?php if (in_array($a['status'], ['published', 'scheduled'], true)): ?><a class="ab" href="<?= e(base_url('a/' . $a['slug'])) ?>" target="_blank">عرض</a> <?php endif; ?><?= del_btn('admin/articles/' . $a['id'] . '/delete') ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="sub">لا توجد مقالات.</td></tr><?php endif; ?>
</tbody></table></div>

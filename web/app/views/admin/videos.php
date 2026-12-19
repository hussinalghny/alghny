<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>الفيديوهات</h1><p class="sub">الطويلة والقصيرة وحلقات البرامج</p></div><div class="bar" style="margin:0"><a class="ab big" href="<?= e(base_url('admin/import')) ?>">استيراد من رابط</a><a class="ab k big" href="<?= e(base_url('admin/videos/new')) ?>">+ فيديو جديد</a></div></div>
<form class="tools" method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="بحث بالعنوان">
  <select name="format"><option value="">كل الأنواع</option><option value="long" <?= $fm === 'long' ? 'selected' : '' ?>>طويل</option><option value="short" <?= $fm === 'short' ? 'selected' : '' ?>>قصير</option></select>
  <select name="status"><option value="">كل الحالات</option><?php foreach (status_labels() as $k => $l): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="ab">تصفية</button>
</form>
<div class="tw"><table><thead><tr><th></th><th>العنوان</th><th>النوع</th><th>الحالة</th><th>المشاهدات</th><th>التاريخ</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $v): ?><tr>
  <td><?php if ($v['thumbnail']): ?><img class="tn" src="<?= e(media_url($v['thumbnail'])) ?>" alt=""><?php else: ?><span class="tn"></span><?php endif; ?></td>
  <td><a href="<?= e(base_url('admin/videos/' . $v['id'])) ?>"><b><?= e($v['title']) ?></b></a><?php if ($v['program_title']): ?><div class="sub"><?= e($v['program_title']) ?><?= $v['episode'] ? ' · ح' . (int)$v['episode'] : '' ?></div><?php endif; ?><?= $v['featured'] ? '<div class="sub">★ مميز</div>' : '' ?></td>
  <td><?= $v['format'] === 'short' ? 'قصير' : 'طويل' ?></td>
  <td><?= st_badge($v['status']) ?></td>
  <td class="n"><?= fmt_num((int)$v['views']) ?> · ♥ <?= (int)$v['likes_count'] ?> · 💬 <?= (int)$v['comments_count'] ?></td>
  <td class="n"><?= e($v['published_at'] ? date('Y/m/d H:i', strtotime($v['published_at'])) : '—') ?></td>
  <td class="nw"><a class="ab" href="<?= e(base_url('admin/videos/' . $v['id'])) ?>">تعديل</a> <?php if (in_array($v['status'], ['published', 'scheduled'], true)): ?><a class="ab" href="<?= e(base_url('v/' . $v['slug'])) ?>" target="_blank">عرض</a> <?php endif; ?><?= del_btn('admin/videos/' . $v['id'] . '/delete') ?></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="sub">لا توجد فيديوهات. <a href="<?= e(base_url('admin/videos/new')) ?>">أضف أول فيديو</a></td></tr><?php endif; ?>
</tbody></table></div>

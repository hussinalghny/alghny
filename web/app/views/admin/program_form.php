<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1><?= e($title) ?></h1></div></div>
<form method="post" action="<?= e(base_url('admin/programs/save')) ?>" enctype="multipart/form-data" class="form narrow">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
  <label>اسم البرنامج<input name="title" value="<?= e($p['title'] ?? '') ?>" maxlength="160" required></label>
  <label>الوصف<textarea name="description" rows="4"><?= e($p['description'] ?? '') ?></textarea></label>
  <label>المقدّم<input name="host_name" value="<?= e($p['host_name'] ?? '') ?>"></label>
  <label>الغلاف (مربع 1:1)<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
  <?php if (!empty($p['cover'])): ?><img class="pv sq" src="<?= e(media_url($p['cover'])) ?>" alt=""><?php endif; ?>
  <label>التصنيف<select name="category_id"><option value="">—</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($p['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
  <label>الحالة<select name="status"><?php foreach (['published' => 'منشور', 'draft' => 'مسودة', 'archived' => 'مؤرشف'] as $k => $l): ?><option value="<?= $k ?>" <?= ($p['status'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
  <label>الترتيب<input type="number" name="sort" value="<?= (int)($p['sort'] ?? 0) ?>"></label>
  <div class="bar"><button class="ab k big">حفظ</button><a class="ab big" href="<?= e(base_url('admin/programs')) ?>">إلغاء</a></div>
</form>

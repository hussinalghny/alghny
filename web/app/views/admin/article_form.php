<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1><?= e($title) ?></h1></div></div>
<form method="post" action="<?= e(base_url('admin/articles/save')) ?>" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($a['id'] ?? 0) ?>">
  <div class="cols">
    <div class="col">
      <label>العنوان<input name="title" value="<?= e($a['title'] ?? '') ?>" maxlength="200" required></label>
      <label>الكاتب (يظهر للقرّاء — اتركه فارغاً لإخفائه)<input name="author_name" value="<?= e($a['author_name'] ?? '') ?>" maxlength="100" placeholder="اسم كاتب المقال"></label>
      <label>مقتطف (يظهر في القوائم)<textarea name="excerpt" rows="2" maxlength="400"><?= e($a['excerpt'] ?? '') ?></textarea></label>
      <label>النص<textarea name="body" rows="20" class="mono" required><?= e($a['body'] ?? '') ?></textarea></label>
      <p class="sub">التنسيق: سطر فارغ بين الفقرات · <code>## عنوان فرعي</code> · <code>**عريض**</code> · <code>- عنصر قائمة</code> · <code>[نص](https://رابط)</code></p>
    </div>
    <div class="col">
      <label>صورة الغلاف<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
      <?php if (!empty($a['cover'])): ?><img class="pv" src="<?= e(media_url($a['cover'])) ?>" alt=""><?php endif; ?>
      <label>التصنيف<select name="category_id"><option value="">—</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($a['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
      <label>الحالة<select name="status"><?php foreach (status_labels() as $k => $l): ?><option value="<?= $k ?>" <?= ($a['status'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label>موعد النشر (بتوقيت بغداد)<input type="datetime-local" name="published_at" value="<?= e(dt_local($a['published_at'] ?? null)) ?>"></label>
      <label class="ck"><input type="checkbox" name="featured" <?= !empty($a['featured']) ? 'checked' : '' ?>> مقال مميز</label>
      <label class="ck"><input type="checkbox" name="comments_enabled" <?= !empty($a['comments_enabled']) ? 'checked' : '' ?>> السماح بالتعليقات</label>
      <label class="ck"><input type="checkbox" name="notify" value="1"> إرسال إشعار للمستخدمين عند النشر</label>
      <label>عنوان الإشعار (اختياري)<input name="notify_title" maxlength="120" placeholder="مقال جديد"></label>
    </div>
  </div>
  <div class="bar"><button class="ab k big">حفظ</button><a class="ab big" href="<?= e(base_url('admin/articles')) ?>">إلغاء</a></div>
</form>

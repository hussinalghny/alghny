<?php require_once __DIR__ . '/_ui.php'; $id = (int)($v['id'] ?? 0); ?>
<div class="ahd"><div><h1><?= e($title) ?></h1><p class="sub">ارفع MP4 (H.264/AAC) لأفضل توافق مع iPhone، أو استخدم رابطاً مباشراً (MP4 أو HLS ‎.m3u8) أو يوتيوب للموقع فقط.</p></div></div>
<form method="post" action="<?= e(base_url('admin/videos/save')) ?>" enctype="multipart/form-data" class="form" id="vform">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <?php if (!empty($v['import_id'])): ?><input type="hidden" name="import_id" value="<?= e($v['import_id']) ?>">
  <div class="card" style="margin-bottom:18px"><b>مستورد من:</b> <a href="<?= e($v['import_url']) ?>" target="_blank" rel="noopener noreferrer" dir="ltr"><?= e(mb_strimwidth($v['import_url'], 0, 70, '…')) ?></a>
  <?php if (!empty($v['file'])): ?><p class="sub">✓ الفيديو انحمل. اختار البرنامج وراجع البيانات، وبعدها احفظ.</p><?php endif; ?>
  <?php foreach ($v['import_notes'] as $n): ?><p class="sub">⚠ <?= e($n) ?></p><?php endforeach; ?>
  <?php if (!empty($v['import_error'])): ?><p class="sub" dir="ltr" style="font-family:monospace;font-size:12px"><?= e($v['import_error']) ?></p><?php endif; ?></div><?php endif; ?>
  <div class="cols">
    <div class="col">
      <label>العنوان<input name="title" value="<?= e($v['title'] ?? '') ?>" maxlength="200" required></label>
      <label>الوصف<textarea name="description" rows="5" maxlength="5000"><?= e($v['description'] ?? '') ?></textarea></label>
      <div class="seg2"><label><input type="radio" name="format" value="long" <?= ($v['format'] ?? 'long') === 'long' ? 'checked' : '' ?>> فيديو طويل (أفقي)</label><label><input type="radio" name="format" value="short" <?= ($v['format'] ?? '') === 'short' ? 'checked' : '' ?>> فيديو قصير (عمودي)</label></div>
      <div class="seg2"><label><input type="radio" name="source" value="upload" <?= ($v['source'] ?? 'upload') === 'upload' ? 'checked' : '' ?>> رفع ملف</label><label><input type="radio" name="source" value="url" <?= ($v['source'] ?? '') === 'url' ? 'checked' : '' ?>> رابط</label></div>
      <div data-src="upload"><label>ملف الفيديو<?= !empty($v['file']) ? ' <span class="sub">(ارفع ملفاً جديداً لاستبدال الحالي)</span>' : '' ?><input type="file" name="file" accept="video/mp4,video/quicktime,video/webm,video/x-m4v" id="vfile"></label>
        <p class="sub">الحد المسموح في الاستضافة: <?= e(ini_get('upload_max_filesize')) ?> للملف و <?= e(ini_get('post_max_size')) ?> للطلب. تُستخرج المدة وصورة مصغّرة تلقائياً.</p>
        <div class="progress" hidden><i></i><span></span></div></div>
      <div data-src="url"><label>رابط الفيديو<input name="url" value="<?= e($v['url'] ?? '') ?>" dir="ltr" placeholder="https://cdn.example.com/video.mp4"></label></div>
      <?php if (!empty($v['import_id']) && !empty($v['file'])): ?><p class="sub">ملف الفيديو جاهز من الرابط (تكدر تختار ملف ثاني بداله).</p><?php endif; ?>
      <?php if (!empty($v['file']) || !empty($v['url'])): ?><video class="pv" src="<?= e(($v['source'] ?? '') === 'url' ? $v['url'] : media_url($v['file'])) ?>" controls preload="metadata"></video><?php endif; ?>
    </div>
    <div class="col">
      <label>الصورة المصغّرة<input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" id="vthumb"></label>
      <img class="pv" id="thumbpv" src="<?= e(media_url($v['thumbnail'] ?? null) ?? '') ?>" alt="" <?= empty($v['thumbnail']) ? 'hidden' : '' ?>>
      <label>المدة (دقائق:ثواني)<input name="duration" id="vdur" value="<?= e(!empty($v['duration']) ? fmt_duration((int)$v['duration']) : '') ?>" dir="ltr" placeholder="12:30"></label>
      <label>البرنامج<select name="program_id"><option value="">— بدون —</option><?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>" <?= (int)($v['program_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?></select></label>
      <label>رقم الحلقة<input type="number" name="episode" min="0" value="<?= e($v['episode'] ?? '') ?>"></label>
      <label>التصنيف<select name="category_id"><option value="">—</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($v['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
      <label>الحالة<select name="status"><?php foreach (status_labels() as $k => $l): ?><option value="<?= $k ?>" <?= ($v['status'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <label>موعد النشر (بتوقيت بغداد)<input type="datetime-local" name="published_at" value="<?= e(dt_local($v['published_at'] ?? null)) ?>"></label>
      <label class="ck"><input type="checkbox" name="featured" <?= !empty($v['featured']) ? 'checked' : '' ?>> إبراز في الصفحة الرئيسية</label>
      <label class="ck"><input type="checkbox" name="comments_enabled" <?= !empty($v['comments_enabled']) ? 'checked' : '' ?>> السماح بالتعليقات</label>
      <label class="ck"><input type="checkbox" name="notify" value="1"> إرسال إشعار للمستخدمين عند النشر</label>
      <label>عنوان الإشعار (اختياري)<input name="notify_title" maxlength="120" placeholder="فيديو جديد"></label>
    </div>
  </div>
  <div class="bar"><button class="ab k big" type="submit">حفظ</button><a class="ab big" href="<?= e(base_url('admin/videos')) ?>">إلغاء</a></div>
</form>

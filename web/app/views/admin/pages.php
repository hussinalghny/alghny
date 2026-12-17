<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>الصفحات</h1><p class="sub">روابط هذه الصفحات تُطلب في App Store Connect و Google Play Console (الخصوصية والدعم).</p></div></div>
<div class="tools"><?php foreach ($pages as $p): ?><a class="chip <?= ($cur['slug'] ?? '') === $p['slug'] ? 'on' : '' ?>" href="<?= e(base_url('admin/pages?p=' . $p['slug'])) ?>"><?= e($p['title']) ?></a><?php endforeach; ?></div>
<?php if ($cur): ?>
<p class="sub">الرابط العام: <a dir="ltr" href="<?= e(base_url('page/' . $cur['slug'])) ?>" target="_blank"><?= e(base_url('page/' . $cur['slug'])) ?></a></p>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($cur['slug']) ?>">
<label>العنوان<input name="title" value="<?= e($cur['title']) ?>" required></label>
<label>المحتوى<textarea name="body" rows="24" class="mono"><?= e($cur['body']) ?></textarea></label>
<div class="bar"><button class="ab k big">حفظ</button></div></form>
<?php endif; ?>

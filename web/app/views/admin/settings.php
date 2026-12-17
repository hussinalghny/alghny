<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>الإعدادات</h1></div></div>
<form method="post" class="form narrow"><?= csrf_field() ?>
<label>اسم المنصة<input name="site_name" value="<?= e($s['site_name']) ?>" required></label>
<label>الوصف المختصر<input name="site_tagline" value="<?= e($s['site_tagline']) ?>"></label>
<label>بريد الدعم<input type="email" name="contact_email" value="<?= e($s['contact_email']) ?>" dir="ltr" required></label>
<label>إشراف التعليقات<select name="comments_moderation"><option value="auto" <?= $s['comments_moderation'] === 'auto' ? 'selected' : '' ?>>نشر تلقائي بعد فلترة الكلمات المحظورة</option><option value="manual" <?= $s['comments_moderation'] === 'manual' ? 'selected' : '' ?>>مراجعة يدوية قبل النشر</option></select></label>
<label>إخفاء التعليق تلقائياً بعد عدد بلاغات<input type="number" name="report_autohide_threshold" min="1" value="<?= e($s['report_autohide_threshold']) ?>"></label>
<label>أقصى حجم للفيديو (MB)<input type="number" name="max_video_mb" min="10" value="<?= e($s['max_video_mb']) ?>"><span class="sub">حدود PHP الحالية: upload <?= e($limits['upload_max_filesize']) ?> · post <?= e($limits['post_max_size']) ?></span></label>
<label class="ck"><input type="checkbox" name="registration_open" <?= $s['registration_open'] === '1' ? 'checked' : '' ?>> التسجيل مفتوح للجميع</label>
<label>رابط التطبيق على App Store<input type="url" name="app_store_url" value="<?= e($s['app_store_url']) ?>" dir="ltr"></label>
<label>رابط التطبيق على Google Play<input type="url" name="play_store_url" value="<?= e($s['play_store_url']) ?>" dir="ltr"></label>
<div class="bar"><button class="ab k big">حفظ</button></div></form>
<div class="card" id="push" style="margin-top:26px"><h3>الإشعارات (Firebase Cloud Messaging)</h3>
<?php if ($fcm): ?><p>✓ مربوط بمشروع <code dir="ltr"><?= e($fcm['project_id']) ?></code></p><p class="sub" dir="ltr"><?= e($fcm['email']) ?></p><?php else: ?><p class="sub">غير مربوط. من Firebase Console ← Project settings ← Service accounts ← Generate new private key، ثم الصق محتوى ملف JSON هنا. يبقى المفتاح في قاعدة بياناتك ولا يظهر مرة أخرى.</p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?>
<?php foreach (SETTING_KEYS as $k): if ($k === 'registration_open') { if ($s[$k] === '1') echo '<input type="hidden" name="registration_open" value="1">'; continue; } ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($s[$k]) ?>"><?php endforeach; ?>
<label>ملف حساب الخدمة (JSON)<textarea name="fcm_service_account" rows="4" dir="ltr" placeholder='{"type": "service_account", ...}'></textarea></label>
<?php if ($fcm): ?><label class="ck"><input type="checkbox" name="fcm_remove" value="1"> فصل Firebase</label><?php endif; ?>
<div class="bar"><button class="ab k big">حفظ</button></div></form></div>
<div class="card" style="margin-top:26px"><h3>ربط التطبيق</h3><p class="sub">رابط الـ API الذي يُوضع في تطبيق iOS و Android:</p><code dir="ltr"><?= e(base_url('api')) ?></code></div>

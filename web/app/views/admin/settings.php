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
<label>رابط التطبيق على App Store<input type="url" name="app_store_url" value="<?= e($s['app_store_url']) ?>" dir="ltr" placeholder="https://apps.apple.com/app/id6848821407"></label>
<label>رابط التطبيق على Google Play<input type="url" name="play_store_url" value="<?= e($s['play_store_url']) ?>" dir="ltr" placeholder="https://play.google.com/store/apps/details?id=iq.clubiraqi.app"></label>
<label>رابط تحميل APK المباشر<input type="url" name="apk_url" value="<?= e($s['apk_url'] ?? '') ?>" dir="ltr" placeholder="آخر نسخة من GitHub تلقائياً"><span class="sub">اتركه فارغاً ليُستخدم آخر إصدار تلقائياً.</span></label>
<div class="bar"><button class="ab k big">حفظ</button></div></form>
<div class="card" id="push" style="margin-top:26px"><h3>الإشعارات (Firebase Cloud Messaging)</h3>
<?php if ($fcm): ?><p>✓ مربوط بمشروع <code dir="ltr"><?= e($fcm['project_id']) ?></code></p><p class="sub" dir="ltr"><?= e($fcm['email']) ?></p><?php else: ?><p class="sub">غير مربوط. من Firebase Console ← Project settings ← Service accounts ← Generate new private key، ثم الصق محتوى ملف JSON هنا. يبقى المفتاح في قاعدة بياناتك ولا يظهر مرة أخرى.</p><?php endif; ?>
<form method="post" class="form"><?= csrf_field() ?>
<?php foreach (SETTING_KEYS as $k): if ($k === 'registration_open') { if ($s[$k] === '1') echo '<input type="hidden" name="registration_open" value="1">'; continue; } ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($s[$k]) ?>"><?php endforeach; ?>
<label>ملف حساب الخدمة (JSON)<textarea name="fcm_service_account" rows="4" dir="ltr" placeholder='{"type": "service_account", ...}'></textarea></label>
<?php if ($fcm): ?><label class="ck"><input type="checkbox" name="fcm_remove" value="1"> فصل Firebase</label><?php endif; ?>
<div class="bar"><button class="ab k big">حفظ</button></div></form></div>
<div class="card" id="mail" style="margin-top:26px"><h3>البريد الإلكتروني (استعادة كلمة المرور)</h3>
<?php $smtpOn = $s['smtp_host'] !== ''; ?>
<p class="sub"><?= $smtpOn ? '✓ يُرسل البريد عبر SMTP: <span dir="ltr">' . e($s['smtp_host']) . '</span>' : 'يُرسل البريد حالياً عبر mail() في الخادم، وقد يصل إلى البريد المزعج (Spam). الأفضل ربط بريد حقيقي عبر SMTP.' ?></p>
<details <?= $smtpOn ? '' : 'open' ?>><summary class="sub" style="cursor:pointer;margin-bottom:12px">طريقة الإعداد على Hostinger</summary>
<ol class="sub" style="margin:0 0 14px;padding-inline-start:20px;line-height:1.9">
<li>من hPanel ← Emails أنشئ بريداً مثل <code dir="ltr">no-reply@<?= e(parse_url(CONFIG['app_url'], PHP_URL_HOST)) ?></code></li>
<li>الخادم: <code dir="ltr">smtp.hostinger.com</code> · المنفذ <code>465</code> · التشفير SSL</li>
<li>اسم المستخدم هو البريد نفسه، وكلمة المرور هي كلمة مرور هذا البريد.</li>
<li>احفظ ثم اضغط «حفظ وإرسال رسالة تجريبية».</li></ol></details>
<form method="post" action="<?= e(base_url('admin/settings/mail')) ?>" class="form" autocomplete="off"><?= csrf_field() ?>
<div class="cols" style="grid-template-columns:minmax(0,2fr) minmax(0,1fr)"><label>خادم SMTP<input name="smtp_host" value="<?= e($s['smtp_host']) ?>" dir="ltr" placeholder="smtp.hostinger.com" inputmode="url" autocapitalize="off"></label>
<label>المنفذ<input name="smtp_port" value="<?= e($s['smtp_port'] ?: '465') ?>" dir="ltr" inputmode="numeric"></label></div>
<label>التشفير<select name="smtp_secure"><?php foreach (['ssl' => 'SSL (منفذ 465)', 'tls' => 'STARTTLS (منفذ 587)', 'none' => 'بدون'] as $k => $l): ?><option value="<?= $k ?>" <?= ($s['smtp_secure'] ?: 'ssl') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
<label>اسم المستخدم (البريد)<input name="smtp_user" value="<?= e($s['smtp_user']) ?>" dir="ltr" type="email" autocapitalize="off" autocomplete="off"></label>
<label>كلمة مرور البريد<input name="smtp_pass" type="password" dir="ltr" autocomplete="new-password" placeholder="<?= $s['smtp_pass_set'] ? '•••••••• (محفوظة — اتركها فارغة للإبقاء عليها)' : '' ?>"></label>
<label>بريد الرد (اختياري)<input name="mail_from" value="<?= e($s['mail_from']) ?>" dir="ltr" type="email" placeholder="مثلاً بريدك الشخصي"><span class="sub">الرسائل تُرسل دائماً من البريد أعلاه؛ وإذا ردّ المستخدم تصل الردود إلى هذا العنوان.</span></label>
<label>اسم المُرسل<input name="mail_from_name" value="<?= e($s['mail_from_name']) ?>" placeholder="<?= e($s['site_name']) ?>"></label>
<?php if ($smtpOn): ?><label class="ck"><input type="checkbox" name="smtp_clear" value="1"> إلغاء SMTP والرجوع إلى mail()</label><?php endif; ?>
<div class="bar"><button class="ab k big" name="test" value="1">حفظ وإرسال رسالة تجريبية</button><button class="ab big">حفظ</button></div></form></div>
<div class="card" id="storage" style="margin-top:26px"><h3>تخزين الفيديو (Cloudflare R2)</h3>
<?php $r2On = $s['r2_enabled'] === '1'; ?>
<p class="sub"><?= $r2On ? '✓ مفعّل: الفيديوهات الجديدة ترتفع على R2 وتنعرض منه.' : 'غير مفعّل: الفيديوهات تنحفظ على الاستضافة.' ?> · على R2: <b><?= (int)$s['vid_r2'] ?></b> · على الاستضافة: <b><?= (int)$s['vid_local'] ?></b></p>
<?php if ($s['vid_local'] > 0 && $r2On): ?><p class="sub">لنقل الفيديوهات القديمة إلى R2 شغّل بالـ SSH داخل مجلد الموقع: <code dir="ltr">php app/cli/videos.php migrate</code></p><?php endif; ?>
<details <?= $r2On ? '' : 'open' ?>><summary class="sub" style="cursor:pointer;margin-bottom:12px">طريقة الإعداد</summary>
<ol class="sub" style="margin:0 0 14px;padding-inline-start:20px;line-height:1.9">
<li>بكلاودفلير ← R2 ← Create bucket، وسمّه مثلاً <code dir="ltr">clubiraqi</code>.</li>
<li>من صفحة R2 انسخ الـ <b>Account ID</b>.</li>
<li>R2 ← Manage API tokens ← Create API token، الصلاحية <b>Object Read &amp; Write</b> ومحددة على هذا الـ Bucket. انسخ Access Key ID و Secret Access Key (الـ Secret يطلع مرة وحدة).</li>
<li>اختياري ومستحسن: من إعدادات الـ Bucket ← Custom Domains اربط دومين مثل <code dir="ltr">media.<?= e(parse_url(CONFIG['app_url'], PHP_URL_HOST)) ?></code> وحطه بحقل الرابط العام، حتى تنعرض الفيديوهات من كاش كلاودفلير.</li>
<li>فعّل واحفظ. اللوحة تسوي فحص رفع وقراءة قبل ما تفعّل.</li></ol></details>
<form method="post" action="<?= e(base_url('admin/settings/storage')) ?>" class="form" autocomplete="off"><?= csrf_field() ?>
<label>Account ID<input name="r2_account_id" value="<?= e($s['r2_account_id']) ?>" dir="ltr" autocapitalize="off" spellcheck="false"></label>
<label>Access Key ID<input name="r2_access_key" value="<?= e($s['r2_access_key']) ?>" dir="ltr" autocapitalize="off" spellcheck="false" autocomplete="off"></label>
<label>Secret Access Key<input name="r2_secret" type="password" dir="ltr" autocomplete="new-password" placeholder="<?= $s['r2_secret_set'] ? '•••••••• (محفوظ — اتركه فارغاً للإبقاء عليه)' : '' ?>"></label>
<label>اسم الـ Bucket<input name="r2_bucket" value="<?= e($s['r2_bucket']) ?>" dir="ltr" autocapitalize="off" placeholder="clubiraqi"></label>
<label>الرابط العام (اختياري)<input name="r2_public_url" value="<?= e($s['r2_public_url']) ?>" dir="ltr" inputmode="url" autocapitalize="off" placeholder="https://media.<?= e(parse_url(CONFIG['app_url'], PHP_URL_HOST)) ?>"><span class="sub">إذا تركته فارغاً تنعرض الفيديوهات بروابط موقّعة مؤقتة، والـ Bucket يبقى خاص.</span></label>
<label class="ck"><input type="checkbox" name="r2_enabled" value="1" <?= $r2On ? 'checked' : '' ?>> تفعيل رفع الفيديوهات إلى R2</label>
<?php if ($s['r2_account_id'] !== ''): ?><label class="ck"><input type="checkbox" name="r2_clear" value="1"> فصل R2 ومسح بياناته</label><?php endif; ?>
<div class="bar"><button class="ab k big">فحص وحفظ</button></div></form></div>
<div class="card" style="margin-top:26px"><h3>ربط التطبيق</h3><p class="sub">رابط الـ API الذي يُوضع في تطبيق iOS و Android:</p><code dir="ltr"><?= e(base_url('api')) ?></code></div>

<?php require_once __DIR__ . '/_ui.php'; $ready = $tools['ytdlp']; ?>
<div class="ahd"><div><h1>استيراد فيديو من رابط</h1><p class="sub">الصق رابط يوتيوب أو إنستغرام: العنوان والوصف والصورة والفيديو ينسحبون تلقائياً، وأنت تختار البرنامج وتحفظ.</p></div><a class="ab big" href="<?= e(base_url('admin/videos')) ?>">رجوع</a></div>

<div class="card" id="imp" data-start="<?= e(base_url('admin/import/start')) ?>" data-status="<?= e(base_url('admin/import/status')) ?>" data-setup="<?= e(base_url('admin/import/setup')) ?>" data-tools="<?= e(base_url('admin/import/tools')) ?>" data-next="<?= e(base_url('admin/videos/new')) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <?php if (!$tools['can_run']): ?>
    <h3>خطوة وحدة قبل الاستخدام: مهمة كرون</h3>
    <p class="sub">الاستضافة ما تسمح للموقع يشغّل برامج التحميل مباشرة، فنشغّلها بمهمة كرون كل دقيقة.</p>
    <ol class="sub" style="padding-inline-start:20px;line-height:2">
      <li>hPanel ← <b>متقدم ← مهام الكرون (Cron Jobs)</b>.</li>
      <li>اختار «مخصص» (Custom) والصق هذا الأمر:</li>
    </ol>
    <code dir="ltr" style="display:block;padding:12px;user-select:all;word-break:break-all"><?= e($tools['cron']) ?></code>
    <ol class="sub" start="3" style="padding-inline-start:20px;line-height:2">
      <li>خلّي التوقيت <b>كل دقيقة</b> (* * * * *) واحفظ.</li>
      <li>انتظر دقيقة وحدّث هذه الصفحة.</li>
    </ol>
  <?php else: ?>
  <div id="imp-setup" <?= $ready ? 'hidden' : '' ?>>
    <p>الأداة تحتاج تجهيز لمرة وحدة (تنزيل برامج التحميل على الاستضافة، حوالي 150MB). تاخذ دقيقتين تقريباً.</p>
    <div class="bar"><button class="ab k big" type="button" id="imp-setup-btn" <?= $tools['setup_running'] ? 'disabled' : '' ?>><?= $tools['setup_running'] ? 'جاري التجهيز…' : 'تجهيز الأداة' ?></button></div>
    <pre class="sub" id="imp-setup-log" dir="ltr" style="white-space:pre-wrap;max-height:180px;overflow:auto" <?= $tools['setup_log'] === '' ? 'hidden' : '' ?>><?= e($tools['setup_log']) ?></pre>
  </div>
  <form id="imp-form" class="form" <?= $ready ? '' : 'hidden' ?>>
    <label>رابط الفيديو<input name="url" id="imp-url" dir="ltr" inputmode="url" autocapitalize="off" autocomplete="off" placeholder="https://www.youtube.com/watch?v=…  أو  https://www.instagram.com/reel/…" required></label>
    <div class="bar"><button class="ab k big" id="imp-go">استيراد</button></div>
    <?php if ($ready && (!$tools['ffmpeg'] || !$tools['deno'])): ?><p class="sub">ملاحظة: <?= !$tools['ffmpeg'] ? 'ffmpeg غير موجود، فيوتيوب ينحمل بجودة أقل. ' : '' ?><?= !$tools['deno'] ? 'deno غير موجود، وبعض فيديوهات يوتيوب ممكن ما تنحمل. ' : '' ?><a href="#" id="imp-resetup">إعادة التجهيز</a></p><?php endif; ?>
  </form>
  <div id="imp-run" hidden>
    <p id="imp-step">قراءة الرابط…</p>
    <p class="sub" id="imp-title"></p>
    <div class="progress"><i></i><span></span></div>
  </div>
  <p class="sub" id="imp-err" hidden style="color:#c0392b"></p>
  <?php endif; ?>
</div>
<?php if ($tools['can_run'] && $ready && has_role(current_user(), ['admin'])): ?>
<div class="card" style="margin-top:22px"><h3>تسجيل الدخول للمنصات (الكوكيز)</h3>
  <p class="sub"><?= $tools['cookies'] ? '✓ ملف الكوكيز موجود ويُستخدم بكل استيراد.' : 'يوتيوب وإنستغرام يحظرون سيرفرات الاستضافة إذا ما كان اكو تسجيل دخول. ضيف ملف كوكيز حتى يشتغل التحميل.' ?></p>
  <details <?= $tools['cookies'] ? '' : 'open' ?>><summary class="sub" style="cursor:pointer;margin-bottom:10px">شلون أطلّع ملف الكوكيز</summary>
  <ol class="sub" style="padding-inline-start:20px;line-height:1.9">
    <li>استخدم حساب يوتيوب/إنستغرام <b>ثانوي</b> مخصص للأداة، مو حسابك الشخصي.</li>
    <li>بمتصفح كروم على الكمبيوتر نصّب إضافة <b dir="ltr">Get cookies.txt LOCALLY</b>.</li>
    <li>سجّل دخول بيوتيوب (وإنستغرام إذا تحتاجه) بالحساب الثانوي.</li>
    <li>افتح youtube.com واضغط الإضافة ← Export، وكرر لـ instagram.com. اختار صيغة Netscape.</li>
    <li>ارفع الملف هنا، أو الصق محتواه. ملاحظة: الكوكيز تعطي صلاحية الحساب، فلا تدزها لأحد.</li>
  </ol></details>
  <form method="post" action="<?= e(base_url('admin/import/cookies')) ?>" enctype="multipart/form-data" class="form" autocomplete="off"><?= csrf_field() ?>
    <label>ملف cookies.txt<input type="file" name="cookies_file" accept=".txt,text/plain"></label>
    <label>أو الصق المحتوى<textarea name="cookies" rows="3" dir="ltr" placeholder="# Netscape HTTP Cookie File"></textarea></label>
    <?php if ($tools['cookies']): ?><label class="ck"><input type="checkbox" name="remove" value="1"> حذف ملف الكوكيز</label><?php endif; ?>
    <div class="bar"><button class="ab k big">حفظ</button></div>
  </form>
</div>
<?php endif; ?>
<p class="sub" style="margin-top:14px">استورد بس المحتوى الي تملكه أو عندك إذن بنشره. إذا المنصة منعت التحميل، الأداة تعبّي البيانات المتوفرة وتطلب منك ترفع ملف الفيديو بنفسك.</p>

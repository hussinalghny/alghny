<?php $old = $old ?? []; $fields = $fields ?? []; $o = fn($k) => e($old[$k] ?? ''); $fe = fn($k) => isset($fields[$k]) ? '<span class="ferr">' . e($fields[$k]) . '</span>' : ''; ?>
<section class="auth">
  <img class="alogo" src="<?= asset('img/logo.png') ?>" alt="">
  <?php if ($mode === 'login'): ?>
    <h1>تسجيل الدخول</h1>
    <?php if (!empty($error)): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>البريد الإلكتروني أو اسم المستخدم<input name="login" value="<?= $o('login') ?>" dir="ltr" autocomplete="username" required></label>
      <label>كلمة المرور<input type="password" name="password" dir="ltr" autocomplete="current-password" required></label>
      <button class="btn wide">دخول</button>
    </form>
    <p class="alt"><a href="<?= e(base_url('forgot')) ?>">نسيت كلمة المرور؟</a> · <a href="<?= e(base_url('register')) ?>">إنشاء حساب جديد</a></p>
  <?php elseif ($mode === 'register'): ?>
    <h1>إنشاء حساب</h1>
    <?php if (!empty($error)): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>الاسم<input name="name" value="<?= $o('name') ?>" maxlength="80" autocomplete="name" required><?= $fe('name') ?></label>
      <label>اسم المستخدم (إنجليزي)<input name="username" value="<?= $o('username') ?>" dir="ltr" maxlength="30" pattern="[A-Za-z0-9_.]{3,30}" autocomplete="username" required><?= $fe('username') ?></label>
      <label>البريد الإلكتروني<input type="email" name="email" value="<?= $o('email') ?>" dir="ltr" autocomplete="email" required><?= $fe('email') ?></label>
      <label>كلمة المرور (8 أحرف على الأقل)<input type="password" name="password" dir="ltr" minlength="8" autocomplete="new-password" required><?= $fe('password') ?></label>
      <label class="ck"><input type="checkbox" name="accept_terms" value="1" required> <span>أوافق على <a href="<?= e(base_url('page/terms')) ?>" target="_blank">شروط الاستخدام</a> و<a href="<?= e(base_url('page/guidelines')) ?>" target="_blank">إرشادات المجتمع</a> وأفهم أنه لا تسامح مع المحتوى المسيء.</span></label><?= $fe('accept_terms') ?>
      <button class="btn wide">إنشاء الحساب</button>
    </form>
    <p class="alt">لديك حساب؟ <a href="<?= e(base_url('login')) ?>">سجّل الدخول</a></p>
  <?php elseif ($mode === 'forgot'): ?>
    <h1>استعادة كلمة المرور</h1>
    <?php if (!empty($notice)): ?><p class="ok"><?= e($notice) ?></p><?php endif; ?>
    <form method="post" class="form"><?= csrf_field() ?><label>البريد الإلكتروني<input type="email" name="email" dir="ltr" required></label><button class="btn wide">إرسال الرابط</button></form>
    <p class="alt"><a href="<?= e(base_url('login')) ?>">العودة لتسجيل الدخول</a></p>
  <?php elseif (!empty($expired)): ?>
    <h1>انتهت صلاحية الرابط</h1>
    <p class="err">هذا الرابط استُخدم مسبقاً أو انتهت مدته (ساعة واحدة). اطلب رابطاً جديداً إذا احتجت.</p>
    <p class="alt"><a class="btn wide" href="<?= e(base_url('forgot')) ?>">طلب رابط جديد</a></p>
    <p class="alt"><a href="<?= e(base_url('login')) ?>">تسجيل الدخول</a></p>
  <?php else: ?>
    <h1>كلمة مرور جديدة</h1>
    <?php if (!empty($error)): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><label>كلمة المرور الجديدة<input type="password" name="password" dir="ltr" minlength="8" autocomplete="new-password" required></label><button class="btn wide">حفظ</button></form>
  <?php endif; ?>
</section>

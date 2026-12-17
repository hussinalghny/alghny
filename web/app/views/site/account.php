<?php require_once __DIR__ . '/_cards.php';
$tabs = ['profile' => 'الملف الشخصي', 'saved' => 'المحفوظات', 'blocked' => 'المحظورون', 'security' => 'كلمة المرور', 'delete' => 'حذف الحساب']; ?>
<section class="profile">
  <?= avatar_html($u, 84) ?>
  <div><h1><?= e($u['name']) ?></h1><p class="mt">@<?= e($u['username']) ?> · <?= e($u['email']) ?></p></div>
  <div class="pa"><?php if (in_array($u['role'], staff_roles(), true)): ?><a class="btn" href="<?= e(base_url('admin')) ?>">لوحة التحكم</a><?php endif; ?>
  <form method="post" action="<?= e(base_url('logout')) ?>"><?= csrf_field() ?><button class="btn ghost">تسجيل الخروج</button></form></div>
</section>
<nav class="tabs"><?php foreach ($tabs as $k => $l): ?><a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= e(base_url('account?tab=' . $k)) ?>"><?= e($l) ?></a><?php endforeach; ?></nav>
<div class="panel">
<?php if ($tab === 'saved'): ?>
  <?php if (!$savedVideos && !$savedArticles) echo empty_state('لم تحفظ شيئاً بعد.'); ?>
  <?php if ($savedVideos): ?><div class="grid"><?= implode('', array_map('vcard', $savedVideos)) ?></div><?php endif; ?>
  <?php if ($savedArticles): ?><div class="alist" style="margin-top:24px"><?= implode('', array_map(fn($a) => acard($a), $savedArticles)) ?></div><?php endif; ?>
<?php elseif ($tab === 'blocked'): ?>
  <?php if (!$blocked) echo empty_state('لم تحظر أحداً.'); ?>
  <?php foreach ($blocked as $b): ?><div class="row"><?= avatar_html($b, 40) ?><div class="grow"><b><?= e($b['name']) ?></b><span class="mt">@<?= e($b['username']) ?></span></div><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="unblock"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn ghost sm">إلغاء الحظر</button></form></div><?php endforeach; ?>
<?php elseif ($tab === 'security'): ?>
  <form method="post" class="form narrowf"><?= csrf_field() ?><input type="hidden" name="act" value="password">
    <label>كلمة المرور الحالية<input type="password" name="current" dir="ltr" autocomplete="current-password" required></label>
    <label>كلمة المرور الجديدة<input type="password" name="new" dir="ltr" minlength="8" autocomplete="new-password" required></label>
    <button class="btn">تغيير كلمة المرور</button></form>
<?php elseif ($tab === 'delete'): ?>
  <div class="danger"><h2>حذف الحساب نهائياً</h2><p>سيُحذف حسابك وتعليقاتك وإعجاباتك ومحفوظاتك فوراً، ولا يمكن التراجع.</p>
  <form method="post" class="form narrowf" onsubmit="return confirm('هل أنت متأكد؟ لا يمكن التراجع.')"><?= csrf_field() ?><input type="hidden" name="act" value="delete">
    <label>أدخل كلمة المرور للتأكيد<input type="password" name="password" dir="ltr" autocomplete="current-password" required></label>
    <button class="btn">حذف حسابي نهائياً</button></form></div>
<?php else: ?>
  <form method="post" enctype="multipart/form-data" class="form narrowf"><?= csrf_field() ?><input type="hidden" name="act" value="profile">
    <label>الصورة الشخصية<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label>
    <label>الاسم<input name="name" value="<?= e($u['name']) ?>" maxlength="80" required></label>
    <label>نبذة<textarea name="bio" rows="3" maxlength="300"><?= e($u['bio']) ?></textarea></label>
    <label>المحافظة<select name="governorate"><option value="">—</option><?php foreach (governorates() as $g): ?><option <?= $u['governorate'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></label>
    <button class="btn">حفظ</button></form>
<?php endif; ?>
</div>

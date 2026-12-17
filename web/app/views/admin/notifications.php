<?php require_once __DIR__ . '/_ui.php'; $n = array_column($devices, 'n', 'platform'); ?>
<div class="ahd"><div><h1>الإشعارات</h1><p class="sub">تصل لكل من فعّل الإشعارات في التطبيق (iPhone و Android). استخدمها للمحتوى الجديد والمهم فقط.</p></div></div>
<?php if (!$configured): ?><div class="flash err">لم يتم ربط Firebase بعد. <?php if (current_user()['role'] === 'admin'): ?><a href="<?= e(base_url('admin/settings#push')) ?>">الإعدادات ← الإشعارات</a><?php else: ?>اطلب من المدير إعداده.<?php endif; ?></div><?php endif; ?>
<div class="kpis"><div><b><?= (int)(($n['ios'] ?? 0) + ($n['android'] ?? 0)) ?></b><span>أجهزة مسجّلة</span></div><div><b><?= (int)($n['ios'] ?? 0) ?></b><span>iPhone</span></div><div><b><?= (int)($n['android'] ?? 0) ?></b><span>Android</span></div></div>
<div class="cards">
<div class="card c6">
<h3>إرسال إشعار</h3>
<form method="post" class="form"><?= csrf_field() ?>
  <label>العنوان<input name="title" maxlength="120" required placeholder="حلقة جديدة"></label>
  <label>النص<textarea name="body" rows="3" maxlength="300" required placeholder="شاهد الآن الحلقة الجديدة من برنامج…"></textarea></label>
  <label>يفتح عند الضغط<select name="link">
    <option value="">الصفحة الرئيسية</option>
    <optgroup label="فيديوهات"><?php foreach ($videos as $v): ?><option value="<?= $v['format'] === 'short' ? '/shorts?start=' : '/video/' ?><?= (int)$v['id'] ?>"><?= e($v['title']) ?></option><?php endforeach; ?></optgroup>
    <optgroup label="مقالات"><?php foreach ($articles as $a): ?><option value="/article/<?= (int)$a['id'] ?>"><?= e($a['title']) ?></option><?php endforeach; ?></optgroup>
    <optgroup label="برامج"><?php foreach ($programs as $p): ?><option value="/program/<?= (int)$p['id'] ?>"><?= e($p['title']) ?></option><?php endforeach; ?></optgroup>
  </select></label>
  <div class="bar"><button class="ab k big" <?= $configured ? '' : 'disabled' ?> onclick="return confirm('إرسال الإشعار لكل المستخدمين؟')">إرسال للجميع</button></div>
</form></div>
<div class="card c6"><h3>آخر الإشعارات</h3>
<?php if (!$history): ?><p class="sub">لم تُرسل إشعارات بعد.</p><?php endif; ?>
<?php foreach ($history as $h): ?><div class="li" style="display:block"><b><?= e($h['title']) ?></b> <?= $h['status'] === 'sent' ? '<span class="st st-published">أُرسل</span>' : '<span class="st st-rejected">فشل</span>' ?><div class="sub"><?= e($h['body']) ?></div><div class="sub"><?= e($h['created_at']) ?> · <?= e($h['name'] ?? '') ?><?= $h['status'] !== 'sent' ? ' · ' . e($h['response']) : '' ?></div></div><?php endforeach; ?>
</div></div>

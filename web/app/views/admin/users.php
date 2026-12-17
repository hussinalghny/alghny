<?php require_once __DIR__ . '/_ui.php'; $roleL = ['admin' => 'مدير', 'editor' => 'محرر', 'moderator' => 'مشرف', 'user' => 'مستخدم']; ?>
<div class="ahd"><div><h1>المستخدمون</h1></div></div>
<form class="tools" method="get"><input name="q" value="<?= e($q) ?>" placeholder="الاسم أو البريد أو اسم المستخدم"><select name="role"><option value="">الكل</option><?php foreach ($roleL + ['banned' => 'الموقوفون'] as $k => $l): ?><option value="<?= $k ?>" <?= ($_GET['role'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><button class="ab">بحث</button></form>
<div class="tw"><table><thead><tr><th>المستخدم</th><th>البريد</th><th>الدور</th><th>الحالة</th><th>تعليقات</th><th>الانضمام</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): $self = (int)$u['id'] === (int)$me['id']; ?><tr>
<td><b><?= e($u['name']) ?></b><?= $u['verified'] ? ' ✓' : '' ?><div class="sub">@<?= e($u['username']) ?></div></td><td dir="ltr" class="n"><?= e($u['email']) ?></td>
<td><?php if ($me['role'] === 'admin' && !$self): ?><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="role"><input type="hidden" name="id" value="<?= $u['id'] ?>"><select name="role" onchange="this.form.submit()"><?php foreach ($roleL as $k => $l): ?><option value="<?= $k ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form><?php else: echo e($roleL[$u['role']]); endif; ?></td>
<td><?= st_badge($u['status']) ?></td><td class="n"><?= (int)$u['ncomments'] ?></td><td class="n"><?= e(date('Y/m/d', strtotime($u['created_at']))) ?></td>
<td class="nw"><?php if (!$self): ?>
<?= $u['status'] === 'active' ? act_btn('admin/users', ['id' => $u['id'], 'act' => 'ban'], 'إيقاف', false, 'إيقاف الحساب؟') : act_btn('admin/users', ['id' => $u['id'], 'act' => 'unban'], 'تفعيل') ?>
<?php if ($me['role'] === 'admin'): ?><?= act_btn('admin/users', ['id' => $u['id'], 'act' => 'reset'], 'رابط كلمة مرور', false, 'إرسال رابط تعيين كلمة مرور جديدة إلى بريد المستخدم؟') ?><?= act_btn('admin/users', ['id' => $u['id'], 'act' => 'verify'], $u['verified'] ? 'إلغاء التوثيق' : 'توثيق') ?><?= act_btn('admin/users', ['id' => $u['id'], 'act' => 'delete'], 'حذف', false, 'حذف الحساب وكل بياناته نهائياً؟') ?><?php endif; ?>
<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if (count($rows) === 50): ?><p><a class="ab" href="?<?= e(http_build_query(['q' => $q, 'role' => $_GET['role'] ?? '', 'page' => $page + 1])) ?>">التالي ←</a></p><?php endif; ?>

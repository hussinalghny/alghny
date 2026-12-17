<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>التصنيفات</h1></div></div>
<form method="post" class="tools"><?= csrf_field() ?><input type="hidden" name="act" value="add"><input name="name" placeholder="تصنيف جديد" required><input type="number" name="sort" value="0" style="width:90px"><button class="ab k">إضافة</button></form>
<div class="tw"><table><thead><tr><th>الاسم</th><th>الترتيب</th><th>المحتوى</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $c): ?><tr><td colspan="2"><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="edit"><input type="hidden" name="id" value="<?= $c['id'] ?>"><input name="name" value="<?= e($c['name']) ?>"> <input type="number" name="sort" value="<?= (int)$c['sort'] ?>" style="width:80px"> <button class="ab">حفظ</button></form></td>
<td class="n"><?= (int)$c['n'] ?></td><td><?= act_btn('admin/categories', ['act' => 'delete', 'id' => $c['id']], 'حذف', false, 'حذف التصنيف؟') ?></td></tr><?php endforeach; ?>
</tbody></table></div>

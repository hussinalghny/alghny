<?php require_once __DIR__ . '/_ui.php'; ?>
<div class="ahd"><div><h1>الكلمات المحظورة</h1><p class="sub">يُرفض أي تعليق أو اسم يحتوي هذه الكلمات قبل نشره. المطابقة تتجاهل التشكيل وأشكال الألف والتاء المربوطة والتكرار.</p></div></div>
<form method="post" class="form narrow"><?= csrf_field() ?><label>أضف كلمات (كل كلمة في سطر أو مفصولة بفاصلة)<textarea name="words" rows="3"></textarea></label><div class="bar"><button class="ab k">إضافة</button></div></form>
<div class="wordlist"><?php foreach ($rows as $w): ?><span class="chip"><?= e($w['word']) ?> <form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $w['id'] ?>"><button aria-label="حذف">×</button></form></span><?php endforeach; ?></div>

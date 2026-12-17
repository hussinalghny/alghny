<?php require_once __DIR__ . '/_ui.php'; $max = max(1, max(array_column($series, 1))); ?>
<div class="ahd"><div><h1>نظرة عامة</h1><p class="sub"><?= e(date('Y/m/d')) ?> · <?= e(site_name()) ?></p></div>
<div class="acts"><?php if (has_role(current_user(), CONTENT_ROLES)): ?><a class="ab k big" href="<?= e(base_url('admin/videos/new')) ?>">+ فيديو</a><a class="ab big" href="<?= e(base_url('admin/articles/new')) ?>">+ مقال</a><?php endif; ?></div></div>
<div class="kpis"><?php foreach ($stats as [$l, $n, $s]): ?><div><b><?= e(fmt_num($n)) ?></b><span><?= e($l) ?></span><em><?= e($s) ?></em></div><?php endforeach; ?></div>
<div class="cards">
  <div class="card c8"><h3>تسجيلات المستخدمين — آخر 30 يوماً</h3>
    <div class="bars" role="img" aria-label="تسجيلات يومية"><?php foreach ($series as [$d, $n]): ?><span title="<?= e($d) ?>: <?= $n ?>" style="height:<?= max(2, round($n / $max * 100)) ?>%"></span><?php endforeach; ?></div>
    <div class="bx"><span><?= e(date('m/d', strtotime($series[0][0]))) ?></span><span>اليوم</span></div></div>
  <div class="card c4"><h3>بلاغات مفتوحة</h3>
    <?php if (!$reports): ?><p class="sub">لا توجد بلاغات مفتوحة.</p><?php endif; ?>
    <?php foreach ($reports as $r): ?><div class="li"><?= st_badge('open') ?> <span><?= e(report_reasons()[$r['reason']] ?? $r['reason']) ?></span> <span class="sub"><?= e(time_ago($r['created_at'])) ?></span></div><?php endforeach; ?>
    <?php if (has_role(current_user(), MOD_ROLES)): ?><a class="ab" href="<?= e(base_url('admin/reports')) ?>">فتح البلاغات</a><?php endif; ?></div>
  <div class="card c12"><h3>الأكثر مشاهدة</h3>
    <?php if (!$top) echo '<p class="sub">لا يوجد محتوى منشور بعد.</p>'; ?>
    <?php $tmax = max(1, (int)($top[0]['views'] ?? 1)); foreach ($top as $t): ?>
      <div class="hb"><span><?= e($t['title']) ?></span><i style="width:<?= round($t['views'] / $tmax * 100) ?>%"></i><span><?= e(fmt_num((int)$t['views'])) ?></span></div>
    <?php endforeach; ?></div>
</div>

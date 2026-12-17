<?php require_once __DIR__ . '/_cards.php'; ?>
<div class="watch">
  <div class="wmain">
    <div class="player<?= $v['format'] === 'short' ? ' vert' : '' ?>">
      <?php if ($v['video_url'] && preg_match('~(youtube\.com|youtu\.be)~', $v['video_url'])):
        preg_match('~(?:v=|youtu\.be/|embed/|shorts/)([\w-]{11})~', $v['video_url'], $m); ?>
        <iframe src="https://www.youtube-nocookie.com/embed/<?= e($m[1] ?? '') ?>" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen title="<?= e($v['title']) ?>"></iframe>
      <?php else: ?>
        <video src="<?= e($v['video_url']) ?>" <?= $v['thumbnail'] ? 'poster="' . e($v['thumbnail']) . '"' : '' ?> controls playsinline preload="metadata"></video>
      <?php endif; ?>
    </div>
    <?php if ($v['program']): ?><a class="mt k" href="<?= e(base_url('p/' . $v['program']['slug'])) ?>"><?= e($v['program']['title']) ?><?= $v['episode'] ? ' · الحلقة ' . (int)$v['episode'] : '' ?></a><?php elseif ($v['category']): ?><span class="mt k"><?= e($v['category']) ?></span><?php endif; ?>
    <h1 class="wt"><?= e($v['title']) ?></h1>
    <p class="mt"><?= fmt_num($v['views']) ?> مشاهدة · <?= e(time_ago($v['published_at'])) ?></p>
    <?php $type = 'video'; $item = $v; require __DIR__ . '/_engage.php'; ?>
    <?php if ($v['description']): ?><div class="desc"><?= nl2br(e($v['description'])) ?></div><?php endif; ?>
  </div>
  <aside class="wside">
    <h2><?= $v['program'] ? 'حلقات البرنامج' : 'فيديوهات أخرى' ?></h2>
    <div class="vlist"><?php foreach ($related as $r) echo vcard($r); ?></div>
  </aside>
</div>
<script>window.__comments = true;</script>

<?php require_once __DIR__ . '/_cards.php'; $me = current_user(); ?>
<section class="profile">
  <?= avatar_html($u, 96) ?>
  <div><h1><?= e($u['name']) ?></h1><p class="mt">@<?= e($u['username']) ?><?= $u['governorate'] ? ' · ' . e($u['governorate']) : '' ?></p><?php if ($u['bio']): ?><p><?= e($u['bio']) ?></p><?php endif; ?>
  <?php if ($me && (int)$me['id'] !== (int)$u['id']): ?>
    <div class="acts"><button class="abtn<?= $blocked ? ' on' : '' ?>" data-block="<?= (int)$u['id'] ?>"><span><?= $blocked ? 'إلغاء الحظر' : 'حظر' ?></span></button><button class="abtn" data-report="user" data-id="<?= (int)$u['id'] ?>"><?= icon('flag') ?><span>إبلاغ</span></button></div>
  <?php endif; ?></div>
</section>

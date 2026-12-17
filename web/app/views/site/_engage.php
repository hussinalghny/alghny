<?php
/** Like / save / share / report bar + comments. Needs $type ('video'|'article') and $item. */
$me = current_user();
?>
<div class="acts">
  <button class="abtn<?= $item['liked'] ? ' on' : '' ?>" data-like="<?= e($type) ?>" data-id="<?= (int)$item['id'] ?>"><?= icon('heart') ?><span data-count><?= fmt_num($item['likes']) ?></span></button>
  <a class="abtn" href="#comments"><?= icon('comment') ?><span><?= fmt_num($item['comments']) ?></span></a>
  <button class="abtn<?= $item['saved'] ? ' on' : '' ?>" data-save="<?= e($type) ?>" data-id="<?= (int)$item['id'] ?>"><?= icon('bookmark') ?><span>حفظ</span></button>
  <button class="abtn" data-share="<?= e($item['share_url']) ?>"><?= icon('share') ?><span>مشاركة</span></button>
  <button class="abtn" data-report="<?= e($type) ?>" data-id="<?= (int)$item['id'] ?>"><?= icon('flag') ?><span>إبلاغ</span></button>
</div>
<section class="comments" id="comments" data-type="<?= e($type) ?>" data-id="<?= (int)$item['id'] ?>">
  <h2>التعليقات <span class="mt"><?= (int)$item['comments'] ?></span></h2>
  <?php if (!$item['comments_enabled']): ?>
    <p class="mt">التعليقات مغلقة على هذا المحتوى.</p>
  <?php elseif ($me): ?>
    <form class="cform" data-comment-form>
      <?= avatar_html($me, 38) ?>
      <textarea name="body" rows="2" maxlength="1000" placeholder="أضف تعليقاً يلتزم بإرشادات المجتمع…" required></textarea>
      <button class="btn" type="submit">نشر</button>
    </form>
  <?php else: ?>
    <p class="login-cta"><a class="btn" href="<?= e(base_url('login?next=' . rawurlencode(ltrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/')))) ?>">سجّل الدخول للتعليق</a></p>
  <?php endif; ?>
  <div class="clist" data-list></div>
  <button class="btn ghost" data-more hidden>تعليقات أقدم</button>
</section>

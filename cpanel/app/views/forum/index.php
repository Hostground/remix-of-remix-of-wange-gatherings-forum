<?php forum_nav(); ?>
<h1>Forum</h1>
<p class="muted">Babbelen, vragen en helpen, zoals vroeger op café.<?php if (!current_user()): ?> <a href="/login">Log in</a> om mee te schrijven.<?php endif; ?></p>
<?php if (!$sections): ?><p class="empty">Er zijn nog geen categorieën.</p><?php endif; ?>
<?php foreach ($sections as $name => $cats): ?>
<section class="forum-section">
  <h2 class="forum-section-title"><?= e($name) ?></h2>
  <div class="table">
  <?php foreach ($cats as $c): $color = preg_match('/^#[0-9a-f]{6}$/i', $c['color']) ? $c['color'] : '#2f5d46'; ?>
    <div class="forum-cat">
      <a class="forum-cat-icon" href="/forum/c/<?= (int)$c['id'] ?>" style="background:<?= $color ?>" aria-hidden="true" tabindex="-1"><?= e($c['icon']) ?></a>
      <div class="forum-cat-main">
        <a class="forum-cat-name" href="/forum/c/<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
        <?php if ($c['description'] !== ''): ?><div class="muted"><?= e($c['description']) ?></div><?php endif; ?>
        <?php if ($c['children']): ?><div class="forum-subs"><?php foreach ($c['children'] as $ch): ?><a href="/forum/c/<?= (int)$ch['id'] ?>"><?= e($ch['icon']) ?> <?= e($ch['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
        <?php if ($c['show_latest'] > 0 && count($c['latest']) > 1): ?>
        <ul class="forum-latest"><?php foreach ($c['latest'] as $t): ?><li><a href="/forum/t/<?= (int)$t['id'] ?>"><?= current_user() && $t['unread'] ? '<span class="dot" title="Ongelezen">●</span> ' : '' ?><?= e($t['title']) ?></a> <span class="muted small"><?= e(fmt_date($t['last_post_at'])) ?></span></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </div>
      <div class="forum-cat-stats muted"><strong><?= (int)$c['topics'] ?></strong> onderwerpen<br><strong><?= (int)$c['posts'] ?></strong> berichten</div>
      <div class="forum-cat-last">
        <?php if ($c['latest']): $l = $c['latest'][0]; ?>
          <?= avatar(['name' => $l['author'] ?? '?', 'avatar' => $l['avatar']]) ?>
          <div><a href="/forum/t/<?= (int)$l['id'] ?>"><?= e(mb_strimwidth($l['title'], 0, 48, '…')) ?></a><br><span class="muted small">door <?= e($l['author'] ?? '') ?> · <?= e(fmt_date($l['last_post_at'])) ?></span></div>
        <?php else: ?><span class="muted small"><?= in_array((int)$c['id'], forum_allowed_ids('read'), true) ? 'Nog geen berichten' : 'Alleen voor leden' ?></span><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>

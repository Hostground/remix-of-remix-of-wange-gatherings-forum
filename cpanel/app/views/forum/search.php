<?php forum_nav(); ?>
<h1>Zoeken in het forum</h1>
<form method="get" action="/forum/zoeken" class="search-form" role="search">
  <input name="q" value="<?= e($term) ?>" placeholder="Zoekwoord" aria-label="Zoekwoord" maxlength="100">
  <input name="auteur" value="<?= e($author) ?>" placeholder="Auteur" aria-label="Auteur" maxlength="100">
  <select name="label" aria-label="Label"><option value="">Alle labels</option><?php foreach (FORUM_TAGS as $v => $l): ?><option value="<?= e($v) ?>" <?= $tag === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn">Zoeken</button>
</form>
<?php if ($term !== '' || $author !== '' || $tag !== ''): ?>
  <p class="muted"><?= count($results) ?><?= count($results) === 50 ? '+' : '' ?> resultaten</p>
  <?php if (!$results): ?><p class="empty">Niets gevonden. Probeer een ander woord.</p><?php endif; ?>
  <div class="table">
  <?php foreach ($results as $r): $plain = preg_replace('/\s+/', ' ', strip_tags((string)$r['body'])); $pos = $term !== '' ? mb_stripos($plain, $term) : false; $start = $pos === false ? 0 : max(0, $pos - 60); ?>
    <a class="row" href="/forum/t/<?= (int)$r['topic_id'] ?>#p<?= (int)$r['post_id'] ?>"><div><strong><?= e($r['title']) ?></strong><?php if (isset(FORUM_TAGS[$r['tag']])): ?> <span class="badge tag-<?= e($r['tag']) ?>"><?= FORUM_TAGS[$r['tag']] ?></span><?php endif; ?>
      <span class="muted small excerpt"><?= $start ? '…' : '' ?><?= e(mb_substr($plain, $start, 180)) ?>…</span></div>
      <div class="right muted small"><?= e($r['author']) ?><br><?= e($r['cat']) ?><br><?= e(fmt_date($r['created_at'], false)) ?></div></a>
  <?php endforeach; ?>
  </div>
<?php endif; ?>

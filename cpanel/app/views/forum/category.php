<?php forum_nav(); $cid=(int)$cat['id']; $qs=fn($p)=>'?'.http_build_query(['sorteer'=>$sort,'pagina'=>$p]); ?>
<nav class="crumbs" aria-label="Kruimelpad"><a href="/forum">Forum</a><?php if ($cat['parent_id']): ?> › <a href="/forum/c/<?= (int)$cat['parent_id'] ?>"><?= e($cat['parent_name']) ?></a><?php endif; ?> › <span><?= e($cat['name']) ?></span></nav>
<div class="section-head"><h1><?= e($cat['icon']) ?> <?= e($cat['name']) ?></h1><?php if ($canStart): ?><a class="btn" href="/forum/c/<?= $cid ?>/nieuw">Nieuw onderwerp</a><?php elseif (!current_user()): ?><a class="btn btn-ghost" href="/login?next=/forum/c/<?= $cid ?>/nieuw">Log in om te schrijven</a><?php endif; ?></div>
<?php if ($cat['description'] !== ''): ?><p class="muted"><?= e($cat['description']) ?></p><?php endif; ?>
<?php if ($subs): ?><div class="table mb"><?php foreach ($subs as $s): ?><a class="row" href="/forum/c/<?= (int)$s['id'] ?>"><div><?= e($s['icon']) ?> <strong><?= e($s['name']) ?></strong><br><span class="muted"><?= e($s['description']) ?></span></div><div class="right muted"><?= (int)$s['topics'] ?> onderwerpen</div></a><?php endforeach; ?></div><?php endif; ?>
<form class="sortbar" method="get"><label>Sorteren <select name="sorteer" onchange="this.form.submit()"><?php foreach (['activiteit'=>'Laatste activiteit','nieuw'=>'Nieuwste','reacties'=>'Meeste reacties'] as $v=>$l): ?><option value="<?= $v ?>" <?= $sort===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></label><noscript><button class="btn btn-sm">Toon</button></noscript></form>
<?php if (!$topics): ?><p class="empty">Nog geen onderwerpen in deze categorie.</p><?php endif; ?>
<div class="table">
<?php foreach ($topics as $t): ?>
  <a class="row<?= $t['hidden'] ? ' is-hidden' : '' ?>" href="/forum/t/<?= (int)$t['id'] ?>">
    <div><?= current_user() && $t['unread'] ? '<span class="dot" title="Ongelezen">●</span> ' : '' ?><?= $t['pinned'] ? '📌 ' : '' ?><?= $t['locked'] ? '🔒 ' : '' ?><strong><?= e($t['title']) ?></strong><?php if(isset(FORUM_TAGS[$t['tag']])): ?> <span class="badge tag-<?= e($t['tag']) ?>"><?= FORUM_TAGS[$t['tag']] ?></span><?php endif; ?><br><span class="muted">door <?= e($t['author']) ?></span></div>
    <div class="right muted"><?= max(0, (int)$t['replies']) ?> reacties<br><?= e(fmt_date($t['last_post_at'])) ?><?php if ($t['last_author']): ?> · <?= e($t['last_author']) ?><?php endif; ?></div>
  </a>
<?php endforeach; ?>
</div>
<?php if ($pages > 1): ?><nav class="pager" aria-label="Pagina's"><?php for ($i=1;$i<=$pages;$i++): ?><?= $i===$page ? '<span aria-current="page">'.$i.'</span>' : '<a href="'.e($qs($i)).'">'.$i.'</a>' ?><?php endfor; ?></nav><?php endif; ?>

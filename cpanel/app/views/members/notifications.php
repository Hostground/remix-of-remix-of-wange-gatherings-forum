<?php forum_nav(); ?><div class="section-head"><h1>Meldingen</h1><form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-ghost">Alles als gelezen markeren</button></form></div>
<?php if(!$notifications): ?><p class="empty">Geen meldingen.</p><?php endif; ?>
<?php foreach($notifications as $n): ?><a class="row" href="/forum/t/<?= (int)$n['topic_id'] ?>"><div><?= !$n['seen']?'● ':'' ?><?= e($n['text']) ?><br><span class="muted small"><?= e(fmt_date($n['created_at'])) ?></span></div></a><?php endforeach; ?>

<?php require __DIR__ . '/nav.php'; ?>
<div class="section-head"><h1>Evenementen</h1><a class="btn" href="/admin/events/nieuw">+ Nieuw evenement</a></div>
<table class="data"><tr><th>Datum</th><th>Titel</th><th>Status</th><th></th></tr>
<?php foreach ($events as $ev): ?>
<tr><td><?= e(date('d/m/Y H:i', strtotime($ev['starts_at']))) ?></td><td><?= e($ev['title']) ?></td>
<td><?= $ev['published'] ? 'Zichtbaar' : '<span class="muted">Verborgen</span>' ?></td>
<td class="right"><a href="/admin/events/<?= (int)$ev['id'] ?>">Bewerken</a> · <a href="/admin/events/<?= (int)$ev['id'] ?>/inschrijvingen">Inschrijvingen</a> · <a href="/admin/events/<?= (int)$ev['id'] ?>/fotos">Foto's</a>
<form method="post" action="/admin/events/verwijder" class="inline" onsubmit="return confirm('Evenement verwijderen?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$ev['id'] ?>"><button class="linkbtn danger">Verwijderen</button></form></td></tr>
<?php endforeach; ?>
</table>
<?php if (!$events): ?><p class="empty">Nog geen evenementen.</p><?php endif; ?>

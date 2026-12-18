<?php require __DIR__ . '/nav.php'; ?>
<h1>Nieuwsbrief</h1>
<p class="muted"><?= (int)$count ?> aangemelde ontvangers. Elke mail bevat een afmeldlink.</p>
<form method="post" class="form wide panel"><?= csrf_field() ?>
  <label>Onderwerp<input name="subject" required maxlength="200" value="<?= e($draft['subject']) ?>"></label>
  <label>Tekst<textarea name="body" rows="12" required><?= e($draft['body']) ?></textarea></label>
  <p><button class="btn btn-ghost" name="test" value="1">Stuur testversie naar mij</button>
  <button class="btn" onclick="return confirm('Nieuwsbrief versturen naar <?= (int)$count ?> leden?')">Versturen naar <?= (int)$count ?> leden</button></p>
</form>
<?php if ($sent): ?><h2>Eerder verstuurd</h2>
<table class="data"><tr><th>Datum</th><th>Onderwerp</th><th>Ontvangers</th><th>Door</th></tr>
<?php foreach ($sent as $n): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($n['created_at']))) ?></td><td><?= e($n['subject']) ?></td><td><?= (int)$n['recipients'] ?></td><td><?= e((string)$n['author']) ?></td></tr><?php endforeach; ?>
</table><?php endif; ?>

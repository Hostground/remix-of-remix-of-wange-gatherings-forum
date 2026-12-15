<div class="panel narrow">
<h1>Inschrijving annuleren</h1>
<?php if ($reg['status'] === 'geannuleerd'): ?><p>Deze inschrijving voor <strong><?= e($reg['title']) ?></strong> is al geannuleerd.</p><p><a class="btn" href="/events/<?= e($reg['slug']) ?>">Naar het evenement</a></p>
<?php else: ?>
<p>Wil je de inschrijving van <strong><?= e($reg['name']) ?></strong> (<?= (int)$reg['people'] ?> pers.) voor <strong><?= e($reg['title']) ?></strong> op <?= e(fmt_date($reg['starts_at'])) ?> annuleren?</p>
<form method="post"><?= csrf_field() ?><button class="btn">Ja, annuleren</button> <a class="btn btn-ghost" href="/events/<?= e($reg['slug']) ?>">Nee, terug</a></form>
<?php endif; ?>
</div>

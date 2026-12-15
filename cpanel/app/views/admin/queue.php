<?php require __DIR__ . '/nav.php'; ?>
<h1>Mailwachtrij</h1>
<div class="stats">
  <div class="stat"><b><?= (int)($stats['wacht'] ?? 0) ?></b>wachten</div>
  <div class="stat"><b><?= (int)($stats['verstuurd'] ?? 0) ?></b>verstuurd</div>
  <div class="stat"><b><?= (int)($stats['fout'] ?? 0) ?></b>mislukt</div>
  <div class="stat"><b><?= (int)($stats['overgeslagen'] ?? 0) ?></b>overgeslagen (afgemeld)</div>
</div>
<div class="panel">
<p>Meldingsmails en nieuwsbrieven worden in kleine delen verstuurd, zodat je mailserver ze niet weigert. Met een <strong>cron job</strong> in cPanel gebeurt dit automatisch (zie de handleiding). Zonder cron job klik je hier:</p>
<form method="post" class="inline"><?= csrf_field() ?><button class="btn">Verstuur volgende 40 mails</button></form>
<?php if (!empty($stats['fout'])): ?> <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="retry"><button class="btn btn-ghost">Mislukte opnieuw proberen</button></form><?php endif; ?>
</div>
<?php if ($errors): ?><h2>Laatste fouten</h2><table class="data"><tr><th>Datum</th><th>Soort</th><th>Onderwerp</th><th>Fout</th></tr>
<?php foreach ($errors as $r): ?><tr><td><?= e(date('d/m H:i', strtotime($r['created_at']))) ?></td><td><?= e($r['kind']) ?></td><td><?= e($r['subject']) ?></td><td><?= e($r['last_error']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>

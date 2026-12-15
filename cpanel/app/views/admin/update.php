<?php require __DIR__ . '/nav.php';
$st = (string)($state['status'] ?? '');
$kb = fn(int $b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' kB';
?>
<h1>Updates</h1>
<p class="muted">Geïnstalleerde versie <strong><?= e($installed['version']) ?></strong> · database versie <?= $schema === null ? '?' : (int)$schema ?> · PHP <?= e(PHP_VERSION) ?></p>
<?php foreach ($checks as $c): ?><div class="flash flash-err"><?= e($c) ?></div><?php endforeach; ?>
<?php if ($inWeb): ?><div class="flash flash-err">De privémap voor back-ups (<code><?= e($storage) ?></code>) ligt binnen de publieke map. Ze is afgeschermd met <code>.htaccess</code>, maar veiliger is een map buiten het web: zet in config.php <code>'storage_dir'</code> (zie LEESMIJ).</div><?php endif; ?>

<div class="panel" id="livelog" <?= $st === 'running' ? '' : 'hidden' ?>>
  <h2>Voortgang</h2>
  <p data-msg><?= $st === 'running' ? 'Er loopt een bewerking. Herlaad deze pagina over een minuut.' : '' ?></p>
  <pre class="log"><?= $st === 'running' ? e($log) : '' ?></pre>
</div>

<?php if ($plan): $n = count($plan['new']) + count($plan['changed']) + count($plan['removed']); ?>
<div class="panel">
  <h2>Pakket klaar om te installeren: versie <?= e($plan['to']) ?></h2>
  <p>Je hebt nu versie <?= e($plan['from']) ?>. Het pakket is gecontroleerd; er is nog niets gewijzigd.</p>
  <ul>
    <li><?= count($plan['changed']) ?> bestanden worden vervangen, <?= count($plan['new']) ?> toegevoegd, <?= count($plan['removed']) ?> verwijderd; <?= count($plan['same']) ?> zijn al gelijk.</li>
    <li>Database: <?= $plan['migrations'] ? 'wordt bijgewerkt van versie ' . (int)$plan['schema_from'] . ' naar ' . (int)$plan['schema_to'] . ' (' . e(implode(', ', $plan['migrations'])) . ')' : 'geen wijzigingen' ?>.</li>
    <li>Blijven onaangeroerd: <code>config.php</code>, alle foto's in <code>uploads</code>, de back-ups<?= in_array('public/.htaccess', $plan['kept'], true) ? ' en je bestaande <code>.htaccess</code>' : '' ?>.</li>
  </ul>
  <?php if ($n): ?><details><summary>Toon de <?= $n ?> bestanden</summary><pre class="log"><?php
    foreach (['changed' => 'vervangen ', 'new' => 'nieuw     ', 'removed' => 'verwijderd'] as $k => $label) foreach ($plan[$k] as $r) echo e($label . '  ' . $r) . "\n"; ?></pre></details><?php endif; ?>
  <?php if ($plan['problems']): ?>
    <?php foreach ($plan['problems'] as $p): ?><div class="flash flash-err"><?= e($p) ?></div><?php endforeach; ?>
    <p>Los dit eerst op. Daarna kan je het pakket installeren.</p>
  <?php else: ?>
    <p>Tijdens de installatie zien bezoekers kort een wachtpagina. Eerst wordt automatisch een back-up van database en programmabestanden gemaakt. Loopt er iets mis, dan wordt alles vanzelf teruggezet.</p>
  <?php endif; ?>
  <div class="actions">
    <?php if (!$plan['problems']): ?><form method="post" class="inline" data-live="/?bvw_log=<?= e($plan['id']) ?>" data-back="/admin/update" data-confirm="Versie <?= e($plan['to']) ?> nu installeren?"><?= csrf_field() ?><input type="hidden" name="a" value="apply"><input type="hidden" name="id" value="<?= e($plan['id']) ?>"><button class="btn">Update nu installeren</button></form><?php endif; ?>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="cancel"><input type="hidden" name="id" value="<?= e($plan['id']) ?>"><button class="btn btn-ghost">Annuleren</button></form>
  </div>
</div>
<?php else: ?>
<div class="panel">
  <h2>Nieuwe versie installeren</h2>
  <p>Kies het ZIP-bestand van de nieuwe versie (bv. <code>bende-van-wange-v6.zip</code>). Het wordt eerst volledig gecontroleerd; pas na jouw bevestiging wordt het geïnstalleerd.</p>
  <form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="a" value="upload">
    <label>ZIP-bestand (max. <?= e($maxUpload) ?>)<input type="file" name="package" accept=".zip,application/zip" required></label>
    <button class="btn">Uploaden en controleren</button>
  </form>
</div>
<?php endif; ?>

<?php if ($st !== '' && $st !== 'running'): ?>
<div class="panel">
  <h2>Laatste bewerking: <?= ($state['kind'] ?? '') === 'herstel' ? 'herstel' : 'update' ?></h2>
  <p class="flash <?= $st === 'done' ? 'flash-ok' : 'flash-err' ?>"><?= $st === 'done' ? 'Geslaagd' : ($st === 'failed' ? 'Mislukt. Alles is automatisch teruggezet; de website draait op de vorige versie.' : 'Mislukt en niet volledig teruggezet. Gebruik de noodherstelpagina.') ?><?= !empty($state['finished']) ? ' · ' . e(date('d-m-Y H:i', (int)$state['finished'])) : '' ?></p>
  <details <?= $st === 'done' ? '' : 'open' ?>><summary>Logboek</summary><pre class="log"><?= e($log) ?></pre></details>
</div>
<?php endif; ?>

<div class="panel">
  <h2>Back-ups op de server</h2>
  <p class="muted">Bij elke update wordt automatisch een back-up van de database en de programmabestanden bewaard in een privémap. De nieuwste <?= max(2, (int)cfg('app.keep_backups', 5)) ?> blijven staan. Foto's in <code>uploads</code> zitten er niet in en worden door een update ook nooit gewijzigd.</p>
  <?php if (!$backups): ?><p class="empty">Nog geen back-ups.</p><?php else: ?>
  <table class="data"><tr><th>Datum</th><th>Reden</th><th>Versie</th><th>Database</th><th></th></tr>
  <?php foreach ($backups as $b): ?><tr>
    <td><?= e(date('d-m-Y H:i', $b['created'])) ?></td><td><?= e($b['reason']) ?></td><td><?= e($b['version']) ?></td><td><?= $b['db'] ? e($kb($b['db_size'])) : 'niet inbegrepen' ?></td>
    <td class="actions">
      <form method="post" class="inline" data-live="/?bvw_log=<?= e($token) ?>" data-back="/admin/update" data-confirm="De website terugzetten naar de back-up van <?= e(date('d-m-Y H:i', $b['created'])) ?>? Alles wat daarna is toegevoegd of gewijzigd (leden, berichten, inschrijvingen) gaat verloren."><?= csrf_field() ?><input type="hidden" name="a" value="restore"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><input type="hidden" name="token" value="<?= e($token) ?>"><input type="hidden" name="files" value="1"><?php if ($b['db']): ?><input type="hidden" name="db" value="1"><?php endif; ?><button class="btn btn-sm btn-ghost">Terugzetten</button></form>
      <?php if ($b['db']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="download"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><button class="btn btn-sm btn-ghost">Download .sql</button></form><?php endif; ?>
      <form method="post" class="inline" data-confirm="Deze back-up definitief verwijderen?"><?= csrf_field() ?><input type="hidden" name="a" value="delete"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><button class="btn btn-sm btn-danger">Verwijder</button></form>
    </td></tr><?php endforeach; ?>
  </table>
  <?php endif; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="backup"><button class="btn btn-ghost">Nu een back-up maken</button></form>
</div>

<div class="panel">
  <h2>Als het toch misgaat</h2>
  <p>De noodherstelpagina <code>/recovery.php</code> werkt los van de rest van de website, ook als je niet meer kan inloggen. Je meldt je daar aan met de <code>recovery_key</code> uit <code>config.php</code> en kan er een back-up terugzetten, de onderhoudsmodus uitzetten of een pakket opnieuw uploaden.</p>
</div>
<script src="/assets/update.js?v=5" defer></script>

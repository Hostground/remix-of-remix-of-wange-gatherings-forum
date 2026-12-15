<?php require __DIR__ . '/nav.php'; ?>
<h1>Beheer</h1>
<div class="stats">
  <div class="stat"><b><?= (int)$stats['events'] ?></b>komende evenementen</div>
  <div class="stat"><b><?= (int)$stats['users'] ?></b>gebruikers</div>
  <div class="stat"><b><?= (int)$stats['topics'] ?></b>forumonderwerpen</div>
  <div class="stat"><b><?= (int)$stats['posts'] ?></b>berichten deze week</div>
</div>
<?php if ($isAdmin): ?><p><a class="btn" href="/admin/events/nieuw">+ Nieuw evenement</a></p><?php endif; ?>
<?php if ($isAdmin): $rel = json_decode((string)@file_get_contents(ROOT . '/app/release.json'), true); ?><p class="muted">Versie <?= e((string)($rel['version'] ?? '?')) ?> · <a href="/admin/update">Updates en back-ups</a></p><?php endif; ?>

<?php require __DIR__ . '/nav.php'; ?>
<a href="/admin/events" class="muted">← Evenementen</a>
<h1>Foto's: <?= e($ev['title']) ?></h1>
<form method="post" enctype="multipart/form-data" class="form wide panel"><?= csrf_field() ?>
  <label>Foto's toevoegen (meerdere tegelijk, max 30 per keer, elk max 5 MB)<input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp,image/gif"></label>
  <p class="muted small">Foto's worden automatisch verkleind. Veel foto's? Upload ze in delen van 20 à 30.</p>
  <p><button class="btn">Uploaden</button> <a class="btn btn-ghost" href="/events/<?= e($ev['slug']) ?>">Bekijk op de website</a></p>
</form>
<div class="admin-photos">
<?php foreach ($photos as $p): ?>
  <figure><img src="/uploads/<?= e($p['file']) ?>" alt="" loading="lazy">
    <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="a" value="caption"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input name="caption" maxlength="200" placeholder="Bijschrift" value="<?= e($p['caption']) ?>" aria-label="Bijschrift"><button class="linkbtn">Opslaan</button></form>
    <form method="post" onsubmit="return confirm('Foto verwijderen?')"><?= csrf_field() ?><input type="hidden" name="a" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="linkbtn danger">Verwijderen</button></form>
  </figure>
<?php endforeach; ?>
</div>
<?php if (!$photos): ?><p class="empty">Nog geen foto's voor dit evenement.</p><?php endif; ?>

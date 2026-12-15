<?php require __DIR__ . '/nav.php'; $dt = fn($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : ''; ?>
<h1><?= $ev['id'] ? 'Evenement bewerken' : 'Nieuw evenement' ?></h1>
<form method="post" enctype="multipart/form-data" class="form wide"><?= csrf_field() ?>
  <label>Titel<input name="title" required maxlength="200" value="<?= e($ev['title']) ?>"></label>
  <div class="cols">
    <label>Start<input type="datetime-local" name="starts_at" required value="<?= e($dt($ev['starts_at'])) ?>"></label>
    <label>Einde (optioneel)<input type="datetime-local" name="ends_at" value="<?= e($dt($ev['ends_at'])) ?>"></label>
  </div>
  <label>Locatie<input name="location" maxlength="200" value="<?= e($ev['location']) ?>"></label>
  <label>Korte samenvatting<input name="summary" maxlength="500" value="<?= e($ev['summary']) ?>"></label>
  <label>Beschrijving<textarea name="body" rows="10"><?= e($ev['body']) ?></textarea></label>
  <?php if ($ev['image']): ?><img src="/uploads/<?= e($ev['image']) ?>" alt="" class="thumb"><label class="check"><input type="checkbox" name="remove_image"> Afbeelding verwijderen</label><?php endif; ?>
  <label>Afbeelding (JPG/PNG/WEBP, max 5 MB)<input type="file" name="image" accept="image/*"></label>
  <fieldset class="panel"><legend>Inschrijvingen</legend>
    <label class="check"><input type="checkbox" name="registration_open" <?= $ev['registration_open'] ? 'checked' : '' ?>> Inschrijven via de website toestaan</label>
    <label>Maximum aantal personen (leeg = onbeperkt)<input type="number" name="capacity" min="1" max="65000" value="<?= e((string)($ev['capacity'] ?? '')) ?>"></label>
    <label>Keuzes, één per regel (optioneel, bv. Vlees / Vis / Veggie)<textarea name="reg_choices" rows="3"><?= e($ev['reg_choices']) ?></textarea></label>
  </fieldset>
  <label class="check"><input type="checkbox" name="published" <?= $ev['published'] ? 'checked' : '' ?>> Zichtbaar op de website</label>
  <p><button class="btn">Opslaan</button> <a href="/admin/events" class="btn btn-ghost">Annuleren</a></p>
</form>

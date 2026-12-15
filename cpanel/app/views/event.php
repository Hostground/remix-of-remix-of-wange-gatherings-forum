<?php $choices = reg_choices($ev); $left = $ev['capacity'] ? max(0, (int)$ev['capacity'] - $taken) : null; ?>
<article class="event-detail">
  <a href="/events" class="muted">← Alle evenementen</a>
  <h1><?= e($ev['title']) ?></h1>
  <p class="meta">📅 <?= e(fmt_date($ev['starts_at'])) ?><?php if ($ev['ends_at']): ?> tot <?= e(fmt_date($ev['ends_at'])) ?><?php endif; ?><?php if ($ev['location']): ?><br>📍 <?= e($ev['location']) ?><?php endif; ?></p>
  <p><a class="btn btn-ghost btn-sm" href="/events/<?= e($ev['slug']) ?>/agenda.ics">📆 Zet in mijn agenda</a></p>
  <?php if ($ev['image']): ?><img src="/uploads/<?= e($ev['image']) ?>" alt="" class="event-img"><?php endif; ?>
  <div class="prose"><?= nl2p($ev['body']) ?></div>

  <?php if (reg_is_open($ev) || $mine): ?>
  <section id="inschrijven" class="panel reg-panel">
    <h2>Inschrijven</h2>
    <?php if ($left !== null): ?><p class="muted"><?= $left ? "Nog $left van de " . (int)$ev['capacity'] . ' plaatsen vrij.' : 'Dit evenement is volzet.' ?></p><?php endif; ?>
    <?php if ($mine): ?><p class="flash flash-ok">Je bent ingeschreven met <?= (int)$mine['people'] ?> <?= $mine['people'] > 1 ? 'personen' : 'persoon' ?><?= $mine['choice'] !== '' ? ' (' . e($mine['choice']) . ')' : '' ?>.</p><?php endif; ?>
    <?php if (reg_is_open($ev) && ($left === null || $left > 0 || $mine)): ?>
    <form method="post" action="/events/<?= e($ev['slug']) ?>/inschrijven" class="form wide"><?= csrf_field() ?>
      <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="cols">
        <label>Naam<input name="name" required maxlength="100" value="<?= e($mine['name'] ?? $me['name'] ?? '') ?>"></label>
        <?php if ($me): ?><label>E-mail<input value="<?= e($me['email']) ?>" disabled></label>
        <?php else: ?><label>E-mail<input type="email" name="email" required maxlength="190"></label><?php endif; ?>
      </div>
      <div class="cols">
        <label>Aantal personen<input type="number" name="people" min="1" max="20" value="<?= (int)($mine['people'] ?? 1) ?>" required></label>
        <?php if ($choices): ?><label>Keuze<select name="choice" required><option value="">Kies…</option><?php foreach ($choices as $c): ?><option <?= ($mine['choice'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      </div>
      <label>Dieetwensen of opmerkingen<textarea name="remarks" rows="2" maxlength="1000"><?= e($mine['remarks'] ?? '') ?></textarea></label>
      <p><button class="btn"><?= $mine ? 'Inschrijving bijwerken' : 'Inschrijven' ?></button></p>
    </form>
    <?php endif; ?>
    <?php if ($mine): ?><form method="post" action="/events/<?= e($ev['slug']) ?>/uitschrijven" onsubmit="return confirm('Inschrijving annuleren?')"><?= csrf_field() ?><button class="linkbtn danger">Inschrijving annuleren</button></form><?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($photos): ?>
  <section class="gallery-section">
    <h2>Foto's</h2>
    <div class="gallery">
      <?php foreach ($photos as $p): ?><figure><a href="/uploads/<?= e($p['file']) ?>" class="photo-link"><img src="/uploads/<?= e($p['file']) ?>" alt="<?= e($p['caption']) ?>" loading="lazy" width="300" height="225"></a><?php if ($p['caption'] !== ''): ?><figcaption><?= e($p['caption']) ?></figcaption><?php endif; ?></figure><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</article>

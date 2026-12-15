<?php require __DIR__ . '/nav.php'; $okRegs = array_filter($regs, fn($r) => $r['status'] === 'ok'); $people = array_sum(array_column($okRegs, 'people')); ?>
<a href="/admin/events" class="muted">← Evenementen</a>
<div class="section-head"><h1>Inschrijvingen: <?= e($ev['title']) ?></h1><a class="btn" href="/admin/events/<?= (int)$ev['id'] ?>/inschrijvingen?csv=1">Download lijst (CSV)</a></div>
<p class="muted"><?= e(fmt_date($ev['starts_at'])) ?> · <?= count($okRegs) ?> inschrijvingen, <strong><?= (int)$people ?> personen</strong><?= $ev['capacity'] ? ' van ' . (int)$ev['capacity'] . ' plaatsen' : '' ?><?= $ev['registration_open'] ? '' : ' · inschrijven staat uit' ?></p>
<?php if ($totals && !($totals[0]['choice'] === '' && count($totals) === 1)): ?><p><?php foreach ($totals as $t): ?><span class="badge"><?= e($t['choice'] ?: 'geen keuze') ?>: <?= (int)$t['n'] ?></span> <?php endforeach; ?></p><?php endif; ?>
<table class="data"><tr><th>Naam</th><th>E-mail</th><th>Pers.</th><th>Keuze</th><th>Opmerkingen</th><th>Status</th><th></th></tr>
<?php foreach ($regs as $r): ?>
<tr class="<?= $r['status'] !== 'ok' ? 'is-hidden' : '' ?>"><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= (int)$r['people'] ?></td><td><?= e($r['choice']) ?></td><td><?= e($r['remarks']) ?></td><td><?= $r['status'] === 'ok' ? 'Ingeschreven' : 'Geannuleerd' ?></td>
<td class="right"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="<?= $r['status'] === 'ok' ? 'geannuleerd' : 'ok' ?>"><button class="linkbtn<?= $r['status'] === 'ok' ? ' danger' : '' ?>"><?= $r['status'] === 'ok' ? 'Annuleren' : 'Herstellen' ?></button></form></td></tr>
<?php endforeach; ?>
</table>
<?php if (!$regs): ?><p class="empty">Nog geen inschrijvingen.</p><?php endif; ?>

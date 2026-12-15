<?php require __DIR__ . '/nav.php'; ?>
<h1>Gebruikers</h1>
<form method="get" class="sortbar"><label>Toon <select name="groep" onchange="this.form.submit()"><option value="">Alle leden</option><?php foreach ($assignable as $g): ?><option value="<?= e($g['gkey']) ?>" <?= $groupFilter===$g['gkey']?'selected':'' ?>>Groep <?= e($g['name']) ?></option><?php endforeach; ?></select></label><noscript><button class="btn btn-sm">Filter</button></noscript> <span class="muted"><?= count($users) ?> gebruikers</span></form>
<table class="data"><tr><th>Naam</th><th>E-mail</th><th>Status</th><th>Rol</th><th>Groepen</th><th></th></tr>
<?php foreach ($users as $x): $self = (int)$x['id'] === (int)$me['id']; ?>
<tr class="<?= $x['blocked'] ? 'is-hidden' : '' ?>"><td><?= e($x['name']) ?></td><td><?= e($x['email']) ?></td>
<td><?= $x['blocked'] ? 'Geblokkeerd' : ($x['verified'] ? 'Actief' : 'Niet bevestigd') ?></td>
<td><?php if ($isAdmin && !$self): ?>
  <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="role"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
  <select name="role" onchange="this.form.submit()"><?php foreach (['' => 'Lid', 'moderator' => 'Moderator', 'admin' => 'Admin'] as $v => $l): ?><option value="<?= $v ?>" <?= ($x['roles'] ?? '') === $v || ($v === '' && !$x['roles']) ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form>
<?php else: ?><?= e($x['roles'] ?: 'Lid') ?><?php endif; ?></td>
<td><?php $mine = explode(',', (string)$x['member_groups']); if ($isAdmin && !$self): ?>
  <form method="post" class="inline group-form"><?= csrf_field() ?><input type="hidden" name="a" value="groups"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
  <?php foreach ($assignable as $g): ?><label class="check"><input type="checkbox" name="groups[<?= e($g['gkey']) ?>]" value="1" <?= in_array($g['gkey'], $mine, true) ? 'checked' : '' ?> onchange="this.form.submit()"><?= e($g['name']) ?></label><?php endforeach; ?>
  <noscript><button class="btn btn-sm">Opslaan</button></noscript></form>
<?php else: ?><?= group_badges($x['member_groups']) ?: '<span class="muted">–</span>' ?><?php endif; ?></td>
<td class="right"><?php if (!$self): ?>
  <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button name="a" value="block" class="linkbtn"><?= $x['blocked'] ? 'Deblokkeren' : 'Blokkeren' ?></button></form>
  <?php if ($isAdmin && !$x['verified']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button name="a" value="verify" class="linkbtn">Bevestigen</button></form><?php endif; ?>
  <?php if ($isAdmin): ?><form method="post" class="inline" onsubmit="return confirm('Gebruiker en al zijn berichten verwijderen?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button name="a" value="delete" class="linkbtn danger">Verwijderen</button></form><?php endif; ?>
<?php else: ?><span class="muted">jij</span><?php endif; ?></td></tr>
<?php endforeach; ?>
</table>

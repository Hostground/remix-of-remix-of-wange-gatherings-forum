<?php require __DIR__ . '/nav.php'; ?>
<h1>Forum beheren</h1>
<?php if ($isAdmin): ?>
<?php if ($edit): $isNew = !$edit['id']; $hasKids = false; foreach ($cats as $c) if ((int)$c['parent_id'] === (int)$edit['id'] && !$isNew) $hasKids = true; ?>
<p><a href="/admin/forum">← Alle categorieën</a></p>
<h2><?= $isNew ? 'Nieuwe categorie' : 'Categorie bewerken: ' . e($edit['name']) ?></h2>
<form method="post" class="form wide panel"><?= csrf_field() ?><input type="hidden" name="a" value="cat_save"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
<div class="grid2">
<label>Naam<input name="name" required maxlength="120" value="<?= e($edit['name']) ?>"></label>
<label>Volgorde<input name="sort_order" type="number" value="<?= (int)$edit['sort_order'] ?>"></label>
<label>Sectie<select name="section_id"><option value="">Geen sectie</option><?php foreach ($sections as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$edit['section_id']===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select><span class="muted small">Een subcategorie volgt automatisch de sectie van haar hoofdcategorie.</span></label>
<label>Hoort onder<select name="parent_id" <?= $hasKids ? 'disabled' : '' ?>><option value="">— Hoofdcategorie —</option><?php foreach ($cats as $c) if (!$c['parent_id'] && (int)$c['id'] !== (int)$edit['id']): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$edit['parent_id']===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endif; ?></select><?php if ($hasKids): ?><span class="muted small">Heeft zelf subcategorieën, blijft een hoofdcategorie.</span><?php endif; ?></label>
<label>Icoon of emoji<input name="icon" maxlength="16" value="<?= e($edit['icon']) ?>"></label>
<label>Kleur<input name="color" type="color" value="<?= e($edit['color']) ?>"></label>
<label>Recente onderwerpen op het overzicht<input name="show_latest" type="number" min="0" max="10" value="<?= (int)$edit['show_latest'] ?>"><span class="muted small">0 = niet tonen.</span></label>
</div>
<label>Omschrijving<input name="description" maxlength="300" value="<?= e($edit['description']) ?>"></label>
<fieldset class="panel"><legend>Rechten</legend>
<label class="check"><input type="checkbox" name="inherit" <?= $edit['inherit_permissions'] ? 'checked' : '' ?>>Rechten van de hoofdcategorie overnemen (alleen voor subcategorieën)</label>
<table class="data perm-table"><tr><th>Groep</th><?php foreach (FORUM_ACTIONS as $k => $l): ?><th><?= e($l) ?></th><?php endforeach; ?></tr>
<?php foreach (member_groups() as $g): ?><tr><th scope="row"><?= e($g['name']) ?></th><?php foreach (FORUM_ACTIONS as $k => $l): $guestWrite = $g['gkey']==='gast' && !in_array($k, ['view','read'], true); ?>
<td><input type="checkbox" aria-label="<?= e($g['name'].': '.$l) ?>" name="perm[<?= e($g['gkey']) ?>][<?= $k ?>]" value="1" <?= !empty($perms[$g['gkey']][$k]) ? 'checked' : '' ?> <?= $guestWrite ? 'disabled' : '' ?>></td><?php endforeach; ?></tr><?php endforeach; ?>
</table>
<p class="muted small">Leden in Kern of DBVW krijgen ook de rechten van Lid; de vinkjes tellen samen. Beheerders en moderators mogen altijd alles. Gasten kunnen nooit schrijven.</p>
</fieldset>
<button class="btn">Opslaan</button></form>
<?php if (!$isNew): $n = 0; foreach ($cats as $c) if ((int)$c['id']===(int)$edit['id']) $n = (int)$c['topics']; ?>
<form method="post" class="form panel" onsubmit="return confirm('Categorie verwijderen?')"><?= csrf_field() ?><input type="hidden" name="a" value="cat_delete"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
<h3>Categorie verwijderen</h3>
<?php if ($hasKids): ?><p class="muted">Verplaats of verwijder eerst de subcategorieën.</p>
<?php else: ?><?php if ($n): ?><label>Verplaats de <?= $n ?> onderwerpen naar<select name="move_to" required><option value="">Kies…</option><?php foreach ($cats as $c) if ((int)$c['id'] !== (int)$edit['id']): ?><option value="<?= (int)$c['id'] ?>"><?= $c['parent_id'] ? '— ' : '' ?><?= e($c['name']) ?></option><?php endif; ?></select></label><?php else: ?><p class="muted">Deze categorie is leeg.</p><?php endif; ?>
<button class="btn btn-ghost danger">Verwijderen</button><?php endif; ?></form>
<?php endif; ?>
<?php else: ?>
<h2>Secties</h2>
<table class="data"><tr><th>Volgorde</th><th>Naam</th><th>Categorieën</th><th></th></tr>
<?php foreach ($sections as $s): ?>
<tr><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
<td><input name="sort_order" type="number" value="<?= (int)$s['sort_order'] ?>" class="xs"></td><td><input name="name" value="<?= e($s['name']) ?>"></td><td><?= (int)$s['cats'] ?></td>
<td class="right"><button name="a" value="section_save" class="btn btn-sm">Opslaan</button> <?php if (!$s['cats']): ?><button name="a" value="section_delete" class="linkbtn danger">Verwijderen</button><?php endif; ?></td></form></tr>
<?php endforeach; ?>
<tr><form method="post"><?= csrf_field() ?><td><input name="sort_order" type="number" value="0" class="xs"></td><td><input name="name" placeholder="Nieuwe sectie"></td><td></td><td class="right"><button name="a" value="section_add" class="btn btn-sm">Toevoegen</button></td></form></tr>
</table>
<div class="section-head mt"><h2>Categorieën</h2><a class="btn btn-sm" href="/admin/forum?cat=0">Nieuwe categorie</a></div>
<table class="data"><tr><th>Categorie</th><th>Sectie</th><th>Onderwerpen</th><th>Rechten</th><th></th></tr>
<?php foreach ($cats as $c): ?>
<tr><td><?= $c['parent_id'] ? '<span class="muted">↳</span> ' : '' ?><?= e($c['icon']) ?> <?= e($c['name']) ?></td><td><?= e($c['section_name'] ?? '–') ?></td><td><?= (int)$c['topics'] ?></td>
<td class="small"><?= $c['parent_id'] && $c['inherit_permissions'] ? 'Overgenomen' : 'Eigen' ?></td><td class="right"><a class="btn btn-sm btn-ghost" href="/admin/forum?cat=<?= (int)$c['id'] ?>">Bewerken</a></td></tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
<?php if (!$edit): ?>
<h2 class="mt">Recente berichten</h2>
<table class="data"><tr><th>Wanneer</th><th>Wie</th><th>Onderwerp</th><th>Bericht</th></tr>
<?php foreach ($recent as $p): ?>
<tr class="<?= $p['hidden'] ? 'is-hidden' : '' ?>"><td><?= e(date('d/m H:i', strtotime($p['created_at']))) ?></td><td><?= e($p['author']) ?></td>
<td><a href="/forum/t/<?= (int)$p['topic_id'] ?>#p<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></td><td><?= e(mb_strimwidth($p['body'], 0, 90, '…')) ?></td></tr>
<?php endforeach; ?>
</table>
<?php endif; ?>

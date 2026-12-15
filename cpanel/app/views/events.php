<h1>Evenementen</h1>
<h2>Komende evenementen</h2>
<?php if (!$upcoming): ?><p class="empty">Momenteel staat er niets gepland.</p>
<?php else: ?><div class="grid"><?php foreach ($upcoming as $ev) require __DIR__ . '/partials_eventcard.php'; ?></div><?php endif; ?>
<?php if ($past): ?><h2 class="mt">Voorbij</h2><div class="grid past"><?php foreach ($past as $ev) require __DIR__ . '/partials_eventcard.php'; ?></div><?php endif; ?>

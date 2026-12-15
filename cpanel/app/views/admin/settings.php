<?php require __DIR__ . '/nav.php'; ?>
<h1>Instellingen</h1>
<div class="panel">
<h2>E-mail (SMTP)</h2>
<p class="muted">Server: <?= e(cfg('smtp.host')) ?>:<?= (int)cfg('smtp.port') ?> (<?= e(cfg('smtp.encryption') ?: 'geen') ?>) · afzender <?= e(cfg('smtp.from_email')) ?>.<br>Aanpassen doe je in <code>config.php</code> op de server.</p>
<form method="post" class="form"><?= csrf_field() ?>
  <label>Stuur een testmail naar<input type="email" name="to" required value="<?= e(current_user()['email']) ?>"></label>
  <button class="btn">Testmail versturen</button>
</form>
</div>

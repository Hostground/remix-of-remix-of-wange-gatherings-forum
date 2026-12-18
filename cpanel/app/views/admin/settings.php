<?php require __DIR__ . '/nav.php'; ?>
<h1>Instellingen</h1>
<div class="panel">
<h2>E-mail (SMTP)</h2>
<p class="muted">Server: <?= e(cfg('smtp.host')) ?>:<?= (int)cfg('smtp.port') ?> (<?= e(cfg('smtp.encryption') ?: 'geen') ?>) · afzender <?= e(cfg('smtp.from_email')) ?>.<br>Wijzigen in <code>config.php</code>.</p>
<form method="post" class="form"><?= csrf_field() ?>
  <label>Stuur een testmail naar<input type="email" name="to" required value="<?= e(current_user()['email']) ?>"></label>
  <button class="btn">Testmail versturen</button>
</form>
</div>
<div class="panel">
<h2>Cloudflare Turnstile</h2>
<p class="muted">Maak een Managed-widget in <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">Cloudflare</a> voor <?= e(cfg('app.url')) ?>. Zie de handleiding.</p>
<form method="post" class="form"><?= csrf_field() ?>
  <input type="hidden" name="action" value="turnstile">
  <label class="check"><input type="checkbox" name="turnstile_enabled" value="1" <?= setting('turnstile_enabled') === '1' ? 'checked' : '' ?>> Turnstile inschakelen</label>
  <label>Sitekey<input name="turnstile_site_key" maxlength="100" autocomplete="off" value="<?= e(setting('turnstile_site_key')) ?>"></label>
  <label>Secret key<input type="password" name="turnstile_secret_key" maxlength="100" autocomplete="new-password" value=""></label>
  <p class="muted"><?= setting('turnstile_secret_key') !== '' ? 'Sleutel opgeslagen. Leeg laten om te behouden.' : 'Nog geen sleutel opgeslagen.' ?></p>
  <fieldset><legend>Bescherm deze formulieren</legend>
  <?php foreach (turnstile_forms() as $form => $label): ?>
    <label class="check"><input type="checkbox" name="turnstile_<?= e($form) ?>" value="1" <?= setting('turnstile_' . $form, $form === 'login' ? '0' : '1') === '1' ? 'checked' : '' ?>> <?= e($label) ?></label>
  <?php endforeach; ?>
  </fieldset>
  <p class="muted">Test vóór je inloggen beschermt. Bij storingen worden beschermde formulieren geblokkeerd. Buitengesloten? Zie de handleiding.</p>
  <button class="btn">Turnstile-instellingen opslaan</button>
</form>
</div>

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
<div class="panel">
<h2>Cloudflare Turnstile</h2>
<p class="muted">Bescherm publieke formulieren tegen bots. Maak een widget in het <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">Cloudflare Turnstile-dashboard</a>, kies Managed en voeg de hostnaam van <?= e(cfg('app.url')) ?> toe. De hostnaam moet exact overeenkomen met de website-URL in config.php.</p>
<form method="post" class="form"><?= csrf_field() ?>
  <input type="hidden" name="action" value="turnstile">
  <label class="check"><input type="checkbox" name="turnstile_enabled" value="1" <?= setting('turnstile_enabled') === '1' ? 'checked' : '' ?>> Turnstile inschakelen</label>
  <label>Sitekey<input name="turnstile_site_key" maxlength="100" autocomplete="off" value="<?= e(setting('turnstile_site_key')) ?>"></label>
  <label>Secret key<input type="password" name="turnstile_secret_key" maxlength="100" autocomplete="new-password" value=""></label>
  <p class="muted"><?= setting('turnstile_secret_key') !== '' ? 'Secret key is opgeslagen. Laat dit veld leeg om de bestaande sleutel te behouden.' : 'Nog geen secret key opgeslagen.' ?> De geheime sleutel wordt nooit getoond.</p>
  <fieldset><legend>Bescherm deze formulieren</legend>
  <?php foreach (turnstile_forms() as $form => $label): ?>
    <label class="check"><input type="checkbox" name="turnstile_<?= e($form) ?>" value="1" <?= setting('turnstile_' . $form, $form === 'login' ? '0' : '1') === '1' ? 'checked' : '' ?>> <?= e($label) ?></label>
  <?php endforeach; ?>
  </fieldset>
  <p class="muted">Begin met registratie, contact en wachtwoord vergeten. Test dit vóór je ook inloggen beschermt. Zonder geslaagde controle wordt een beschermd formulier niet verwerkt, ook bij een storing. Via Instellingen kun je de bescherming weer uitschakelen; bij buitensluiting kan je hostingbeheerder turnstile_enabled in de tabel settings op 0 zetten.</p>
  <button class="btn">Turnstile-instellingen opslaan</button>
</form>
</div>

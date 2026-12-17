<div class="narrow">
<h1>Contact</h1>
<?php if ($sent): ?><div class="flash flash-ok">Bedankt! We hebben je bericht goed ontvangen.</div>
<?php else: ?>
<p class="muted">Vragen, ideeën of zin om mee te helpen? Laat het ons weten.</p>
<form method="post" class="form"><?= csrf_field() ?>
  <label>Naam<input name="name" required maxlength="100" value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>E-mail<input type="email" name="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Bericht<textarea name="message" rows="6" required maxlength="5000"><?= e($_POST['message'] ?? '') ?></textarea></label>
  <input name="website" class="hp" tabindex="-1" autocomplete="off">
  <?= turnstile_field('contact') ?>
  <button class="btn">Versturen</button>
</form>
<?php endif; ?>
</div>

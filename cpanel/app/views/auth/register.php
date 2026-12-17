<div class="narrow"><h1>Account aanmaken</h1>
<form method="post" class="form"><?= csrf_field() ?>
  <label>Naam (zichtbaar op het forum)<input name="name" required maxlength="100" value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>E-mail<input type="email" name="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Wachtwoord (min. 8 tekens)<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
  <?= turnstile_field('register') ?>
  <button class="btn">Registreren</button>
</form>
<p class="muted">Al een account? <a href="/login">Log in</a></p></div>

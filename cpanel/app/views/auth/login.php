<div class="narrow"><h1>Inloggen</h1>
<form method="post" class="form"><?= csrf_field() ?>
  <label>E-mail<input type="email" name="email" required autocomplete="email"></label>
  <label>Wachtwoord<input type="password" name="password" required autocomplete="current-password"></label>
  <?= turnstile_field('login') ?>
  <button class="btn">Inloggen</button>
</form>
<p class="muted"><a href="/wachtwoord-vergeten">Wachtwoord vergeten?</a> · Nog geen account? <a href="/registreren">Registreer</a></p></div>

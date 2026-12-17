<div class="narrow"><h1>Wachtwoord vergeten</h1>
<form method="post" class="form"><?= csrf_field() ?>
  <label>E-mail<input type="email" name="email" required></label>
  <?= turnstile_field('reset') ?>
  <button class="btn">Stuur mij een link</button>
</form></div>

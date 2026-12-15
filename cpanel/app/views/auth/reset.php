<div class="narrow"><h1>Nieuw wachtwoord</h1>
<form method="post" action="/wachtwoord-reset/<?= e($token) ?>" class="form"><?= csrf_field() ?>
  <label>Nieuw wachtwoord (min. 8 tekens)<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
  <button class="btn">Opslaan</button>
</form></div>

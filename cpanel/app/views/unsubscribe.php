<div class="panel narrow">
<h1>Mailvoorkeuren</h1>
<p>Hallo <?= e($u['name']) ?>, kies welke mails je van De Bende van Wange wil krijgen.</p>
<form method="post" class="form"><?= csrf_field() ?>
  <label class="check"><input type="checkbox" name="mail_replies" <?= $u['mail_replies'] ? 'checked' : '' ?>> Reacties op onderwerpen die ik volg</label>
  <label class="check"><input type="checkbox" name="mail_pm" <?= $u['mail_pm'] ? 'checked' : '' ?>> Nieuwe privéberichten</label>
  <label class="check"><input type="checkbox" name="newsletter" <?= $u['newsletter'] ? 'checked' : '' ?>> Nieuwsbrief</label>
  <p><button class="btn">Opslaan</button> <button class="btn btn-ghost" name="all" value="1">Afmelden voor alles</button></p>
</form>
</div>

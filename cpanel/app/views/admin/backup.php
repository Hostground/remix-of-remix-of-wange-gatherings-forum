<?php require __DIR__ . '/nav.php'; ?>
<h1>Back-up</h1>
<div class="panel">
<p>Download een volledige kopie van de database (leden, evenementen, inschrijvingen, forum, berichten) als <code>.sql</code>-bestand. Bewaar dit bestand veilig: het bevat persoonsgegevens.</p>
<p class="muted">Foto's in de map <code>uploads</code> zitten hier niet in; die kopieer je via Bestandsbeheer of de cPanel-back-up.</p>
<form method="post"><?= csrf_field() ?><button class="btn">Download back-up</button></form>
</div>
<div class="panel"><p>Back-ups op de server bewaren of terugzetten, en een nieuwe versie installeren, doe je onder <a href="/admin/update">Updates</a>.</p></div>

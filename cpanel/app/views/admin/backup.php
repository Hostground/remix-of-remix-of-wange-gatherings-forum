<?php require __DIR__ . '/nav.php'; ?>
<h1>Back-up</h1>
<div class="panel">
<p>Databaseback-up als <code>.sql</code>. Bevat persoonsgegevens: bewaar veilig.</p>
<p class="muted">Foto's niet inbegrepen. Kopieer <code>uploads</code> apart via cPanel.</p>
<form method="post"><?= csrf_field() ?><button class="btn">Download back-up</button></form>
</div>
<div class="panel"><p>Back-ups beheren en versies installeren: <a href="/admin/update">Updates</a>.</p></div>

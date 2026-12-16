<section class="hero">
  <div>
    <p class="eyebrow">vzw · Wange</p>
    <h1>Even tijd maken <em>voor elkaar.</em></h1>
    <p class="lead">“De Bende van Wange” is ontstaan uit een groep vrienden, allen opgegroeid in ons klein, gezellig dorpje. Nu de cafés dicht zijn en het zaaltje verdwenen is, brengen wij Wangenaren weer samen.</p>
    <p><a href="/events" class="btn">Bekijk de evenementen</a> <a href="/forum" class="btn btn-ghost">Naar het forum</a></p>
  </div>
  <img src="/assets/logo.png?v=20261216" alt="Logo De Bende van Wange" class="hero-logo" width="1410" height="567" fetchpriority="high">
</section>

<section>
  <div class="section-head"><h2>Binnenkort</h2><a href="/events">Alle evenementen →</a></div>
  <?php if (!$events): ?><p class="empty">Er staan nog geen nieuwe evenementen gepland. Hou deze pagina in de gaten!</p>
  <?php else: ?><div class="grid"><?php foreach ($events as $ev) require __DIR__ . '/partials_eventcard.php'; ?></div><?php endif; ?>
</section>

<section class="split">
  <div class="panel">
    <h2>Laatst op het forum</h2>
    <?php if (!$topics): ?><p class="muted">Nog geen berichten. Start jij het eerste gesprek?</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($topics as $t): ?><li><a href="/forum/t/<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a><span class="muted"><?= e($t['cat']) ?></span></li><?php endforeach; ?>
    </ul>
  </div>
  <div class="panel panel-accent">
    <h2>Doe mee</h2>
    <p>Maak een gratis account om mee te praten op het forum, ideeën te delen of een helpende hand te vragen.</p>
    <a href="/registreren" class="btn">Account aanmaken</a>
  </div>
</section>

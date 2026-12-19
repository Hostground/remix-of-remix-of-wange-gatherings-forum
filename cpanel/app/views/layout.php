<?php $u = current_user(); $site = cfg('app.name'); ?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ? "$title · $site" : "$site · samen gezellig in Wange") ?></title>
<meta name="description" content="<?= e(($title ?: 'Samen in Wange').' · Evenementen en ontmoetingen bij De Bende van Wange.') ?>">
<meta property="og:title" content="<?= e(($title ?: 'Samen in Wange').' · '.$site) ?>"><meta property="og:description" content="<?= e(($title ?: 'Samen in Wange').' · Evenementen en ontmoetingen bij De Bende van Wange.') ?>"><meta property="og:type" content="website"><meta name="twitter:card" content="summary_large_image">
<?php if(in_array($s0??'',['profiel','berichten','meldingen','admin'],true)): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<link rel="icon" type="image/png" href="/assets/favicon.png?v=20261216">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/style.css?v=5.2.1">
<script src="/assets/forum.js?v=5.2.1" defer></script>
<?php if(str_contains($content, 'class="editor"')): ?><script src="/assets/forum-editor.js?v=5.2.1" defer></script><?php endif; ?>
</head>
<body>
<header class="site-header">
  <div class="wrap nav">
    <a href="/" class="brand"><img src="/assets/logo.png?v=20261216" alt="" width="109" height="44"><span>De Bende<br>van Wange</span></a>
    <input type="checkbox" id="navtoggle" hidden><label for="navtoggle" class="burger" aria-label="Menu">☰</label>
    <nav>
      <a href="/events">Evenementen</a><a href="/forum">Forum</a><a href="/over-ons">Over ons</a><a href="/contact">Contact</a>
      <a class="homebase-link" href="https://beta.twangske.be/" target="_blank" rel="noopener noreferrer" title="Onze thuisbasis (opent in een nieuw tabblad)">OC T'Wangske<span class="sr-only"> (opent in een nieuw tabblad)</span></a>
      <?php if ($u): $counts=q('SELECT (SELECT COUNT(*) FROM notifications n JOIN forum_topics t ON t.id=n.topic_id WHERE n.user_id=? AND n.seen=0 AND t.hidden=0 AND t.category_id'.forum_in('read').') notif, (SELECT COUNT(*) FROM private_messages WHERE recipient_id=? AND seen=0) pm',[$u['id'],$u['id']])->fetch(); ?>
        <a href="/meldingen" title="Meldingen" aria-label="Meldingen">🔔<?= $counts['notif']?' ('.(int)$counts['notif'].')':'' ?></a><a href="/berichten" title="Privéberichten" aria-label="Privéberichten">✉<?= $counts['pm']?' ('.(int)$counts['pm'].')':'' ?></a><a href="/profiel" title="Mijn profiel" aria-label="Mijn profiel"><?= avatar($u) ?></a>
        <?php if (has_role('moderator')): ?><a href="/admin">Beheer</a><?php endif; ?>
        <form method="post" action="/logout" class="inline"><?= csrf_field() ?><button class="linkbtn">Uitloggen</button></form>
      <?php else: ?><a href="/login" class="btn btn-sm">Inloggen</a><?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap main">
<?php foreach (flash() as [$t, $m]): ?><div class="flash flash-<?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
<?= $content ?>
</main>
<footer class="site-footer"><div class="wrap">
  <p><strong>vzw De Bende van Wange</strong> · even tijd maken voor elkaar</p>
  <p><a href="/contact">Contact</a> · <a href="/forum">Forum</a> · © <?= date('Y') ?></p>
</div></footer>
<dialog id="photo-dialog"><button type="button" class="dialog-close" aria-label="Foto sluiten">×</button><img alt="Vergrote foto"></dialog>
</body></html>

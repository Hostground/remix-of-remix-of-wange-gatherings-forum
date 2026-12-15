<?php
declare(strict_types=1);
/* Noodherstelpagina van De Bende van Wange.
   Gegenereerd door "php dev/build.php" — bewerk dit bestand niet handmatig.
   Werkt volledig los van de rest van de website: geen sessie, geen database,
   geen bootstrap. Zo kan je herstellen wanneer de site zelf niet meer draait.
   Aanmelden met de "recovery_key" uit config.php. */

$PUBLIC_DIR = __DIR__;
$ROOT_DIR   = is_file(__DIR__ . '/app/bootstrap.php') ? __DIR__ : dirname(__DIR__);

$config = [];
$configFile = $ROOT_DIR . '/config.php';
$configOk = is_file($configFile);
if ($configOk) { $c = @require $configFile; if (is_array($c)) $config = $c; }

$recoveryKey = (string)($config['app']['recovery_key'] ?? '');
$keyOk = strlen($recoveryKey) >= 24;

/*BVW-ENGINE*/

/* ---------- Hulpfuncties ---------- */
function bvw_is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function bvw_self(): string { return (string)($_SERVER['SCRIPT_NAME'] ?? '/recovery.php'); }
function bvw_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 45); }

/** Leest het geldige aanmeldtoken, of null. */
function bvw_session(string $file): ?string
{
    $a = @json_decode((string)@file_get_contents($file), true);
    if (!is_array($a) || !isset($a['token'], $a['expires'])) return null;
    if ((int)$a['expires'] < time()) { @unlink($file); return null; }
    return (string)$a['token'];
}

function bvw_new_session(string $file): string
{
    $t = bin2hex(random_bytes(16));
    @file_put_contents($file, json_encode(['token' => $t, 'expires' => time() + 1800]), LOCK_EX);
    @chmod($file, 0600);
    return $t;
}

function bvw_too_many(string $file, string $ip, int $max, int $window): bool
{
    $a = @json_decode((string)@file_get_contents($file), true);
    if (!is_array($a)) $a = [];
    $now = time();
    $seen = array_values(array_filter((array)($a[$ip] ?? []), fn($t) => is_int($t) && $t > $now - $window));
    return count($seen) >= $max;
}

function bvw_hit(string $file, string $ip): void
{
    $a = @json_decode((string)@file_get_contents($file), true);
    if (!is_array($a)) $a = [];
    $a[$ip][] = time();
    @file_put_contents($file, json_encode($a), LOCK_EX);
}

function bvw_kb(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' kB'; }

/* ---------- Opstarten ---------- */
$storage = BvwUpdater::storageDir($config, $ROOT_DIR, $PUBLIC_DIR);
$sessionFile  = $storage . '/recovery-session';
$attemptsFile = $storage . '/recovery-attempts';

$up = new BvwUpdater($config, $ROOT_DIR, $PUBLIC_DIR);
$storageOk = true;
try { $up->ensureStorage(); } catch (Throwable $e) { $storageOk = false; }

$token = bvw_session($sessionFile);
$authed = $token !== null && hash_equals($token, (string)($_POST['s'] ?? $_GET['s'] ?? ''));

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

/* ---------- Live logboek ---------- */
if (isset($_GET['log']) && $authed) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($up->logChunk((int)($_GET['o'] ?? 0)));
    exit;
}

$error = null; $ok = null;

/* ---------- Aanmelden ---------- */
if (bvw_is_post() && !$authed && (string)($_POST['a'] ?? '') === 'login') {
    if (!$configOk) $error = 'config.php ontbreekt. Zet het bestand op de juiste plaats.';
    elseif (!$keyOk) $error = 'Noodherstel staat uit. Zet in config.php een "recovery_key" van minstens 24 tekens.';
    elseif (!$storageOk) $error = 'De privémap is niet schrijfbaar, dus kan er niet worden aangemeld.';
    elseif (bvw_too_many($attemptsFile, bvw_ip(), 8, 900)) $error = 'Te veel pogingen. Wacht 15 minuten en probeer opnieuw.';
    elseif (hash_equals($recoveryKey, (string)($_POST['key'] ?? ''))) {
        header('Location: ' . bvw_self() . '?s=' . bvw_new_session($sessionFile));
        exit;
    } else {
        bvw_hit($attemptsFile, bvw_ip());
        $error = 'Die sleutel klopt niet.';
    }
}

/* ---------- Acties (alleen na aanmelden) ---------- */
if (bvw_is_post() && $authed) {
    $a = (string)($_POST['a'] ?? '');
    try {
        if ($a === 'logout') {
            @unlink($sessionFile);
            header('Location: ' . bvw_self());
            exit;
        } elseif ($a === 'maintenance_off') { $up->maintenance(false); $ok = 'Onderhoudsmodus uit. De website is weer bereikbaar.'; }
        elseif ($a === 'maintenance_on')  { $up->maintenance(true);  $ok = 'Onderhoudsmodus aan. Bezoekers zien een wachtpagina.'; }
        elseif ($a === 'backup')          { $up->createBackup('Handmatig via noodherstel'); $ok = 'Back-up bewaard in de privémap.'; }
        elseif ($a === 'discard')         { $up->discard((string)($_POST['id'] ?? '')); $ok = 'Het klaargezette pakket is verwijderd.'; }
        elseif ($a === 'delete_backup')   { $up->deleteBackup((string)($_POST['id'] ?? '')); $ok = 'Back-up verwijderd.'; }
        elseif ($a === 'download') {
            $f = $up->backupDbFile((string)($_POST['id'] ?? ''));
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="bende-van-wange-' . preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['id'] ?? '')) . '.sql"');
            header('Content-Length: ' . filesize($f));
            readfile($f);
            exit;
        } elseif ($a === 'upload') {
            $f = $_FILES['package'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                throw new RuntimeException($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'Het bestand is groter dan de server toelaat (' . ini_get('upload_max_filesize') . ').' : 'Kies eerst een ZIP-bestand.');
            }
            $up->stage($f['tmp_name']);
            $ok = 'Het pakket is gecontroleerd en staat klaar. Er is nog niets aan de website gewijzigd.';
        } elseif ($a === 'apply') {
            $done = $up->apply((string)($_POST['id'] ?? ''));
            $st = (string)($up->state()['status'] ?? '');
            $ok = $done ? 'De update is geïnstalleerd.'
                : ($st === 'rollback_failed' ? 'Mislukt, en terugzetten lukte niet volledig. De website staat in onderhoudsmodus.' : 'Mislukt. Alles is automatisch teruggezet.');
        } elseif ($a === 'restore') {
            $done = $up->restore((string)($_POST['id'] ?? ''), isset($_POST['files']), isset($_POST['db']), (string)($_POST['s'] ?? ''));
            $st = (string)($up->state()['status'] ?? '');
            $ok = $done ? 'De back-up is teruggezet.'
                : ($st === 'rollback_failed' ? 'Mislukt, en terugzetten lukte niet volledig. De website staat in onderhoudsmodus.' : 'Mislukt. Er is niets teruggezet.');
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Onverwachte fout: ' . $e->getMessage();
    }
    if ($error === null && $ok === null) $error = 'Onbekende opdracht.';
    /* Na een lange bewerking toont de pagina het logboek; bij een korte actie gaan we verder. */
    if ($ok !== null && !in_array($a, ['apply', 'restore'], true)) {
        header('Location: ' . bvw_self() . '?s=' . urlencode((string)$token));
        exit;
    }
}

/* ---------- Weergave ---------- */
$state = $up->state();
$status = (string)($state['status'] ?? '');
$maintenance = $up->maintenance();
$backups = $authed ? $up->backups() : [];
$plan = null;
if ($authed && ($pending = $up->pending()) !== null) {
    try { $plan = $up->plan($pending); } catch (Throwable $e) { $up->discard($pending); }
}
$installed = $up->installed();
try { $schema = $up->schemaVersion(); } catch (Throwable $e) { $schema = null; }
$log = $authed ? $up->logChunk()['text'] : '';

$checks = [];
if (!$configOk) $checks[] = 'config.php ontbreekt in ' . $ROOT_DIR . '.';
if (!$keyOk) $checks[] = 'Zet in config.php een "recovery_key" van minstens 24 tekens.';
if (!$storageOk) $checks[] = 'De privémap is niet schrijfbaar: ' . $storage;
if (!class_exists('ZipArchive')) $checks[] = 'De PHP-extensie "zip" staat uit.';
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Noodherstel · De Bende van Wange</title>
<style>
:root{--ink:#1f2a24;--green:#2f5d46;--cream:#faf6ee;--line:#e2d9c8;--err:#a3341f;--ok:#2f5d46}
*{box-sizing:border-box}
body{margin:0;background:var(--cream);color:var(--ink);font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}
.wrap{max-width:880px;margin:0 auto;padding:28px 20px 64px}
h1{font-size:1.6rem;margin:0 0 4px;color:var(--green)}
h2{font-size:1.05rem;margin:0 0 10px}
p{margin:0 0 10px}
.sub{color:#6c7a70;font-size:.9rem;margin-bottom:22px}
.panel{background:#fff;border:1px solid var(--line);border-radius:10px;padding:18px 18px 16px;margin-bottom:16px}
.flash{border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:.95rem}
.flash-ok{background:#e8f2ea;color:var(--ok);border:1px solid #bfdccc}
.flash-err{background:#fbeae5;color:var(--err);border:1px solid #e8c3b8}
label{display:block;font-size:.9rem;margin-bottom:10px}
input[type=text],input[type=password],input[type=file]{width:100%;padding:9px 11px;border:1px solid var(--line);border-radius:7px;font:inherit;background:#fff}
.btn{display:inline-block;border:0;border-radius:7px;background:var(--green);color:#fff;padding:9px 15px;font:inherit;font-size:.92rem;cursor:pointer;text-decoration:none}
.btn-ghost{background:#fff;color:var(--green);border:1px solid var(--green)}
.btn-danger{background:var(--err)}
.btn-sm{padding:6px 11px;font-size:.85rem}
.actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
.inline{display:inline}
table{width:100%;border-collapse:collapse;font-size:.9rem}
th{text-align:left;font-weight:600;color:#6c7a70;padding:6px 8px;border-bottom:1px solid var(--line)}
td{padding:8px;border-bottom:1px solid #f0e9dc;vertical-align:top}
.log{background:#1f2a24;color:#e8f0ea;border-radius:8px;padding:12px;font:12px/1.5 ui-monospace,Menlo,Consolas,monospace;white-space:pre-wrap;word-break:break-word;max-height:280px;overflow:auto;margin:0}
.muted{color:#6c7a70;font-size:.88rem}
code{background:#f2ece0;padding:1px 5px;border-radius:4px;font-size:.85em}
ul{margin:0 0 10px;padding-left:20px}
</style>
</head>
<body>
<div class="wrap">
<h1>Noodherstel</h1>
<p class="sub">De Bende van Wange · deze pagina werkt los van de website, ook als die niet meer draait.</p>

<?php if ($error !== null): ?><div class="flash flash-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($ok !== null): ?><div class="flash flash-ok"><?= htmlspecialchars($ok, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<?php if (!$authed): ?>
<div class="panel">
  <h2>Aanmelden</h2>
  <p>Vul de <code>recovery_key</code> in uit <code>config.php</code>. Met die sleutel kan je een back-up terugzetten, de onderhoudsmodus uitzetten of een pakket opnieuw installeren.</p>
  <?php foreach ($checks as $c): ?><div class="flash flash-err"><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
  <form method="post" action="<?= htmlspecialchars(bvw_self(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="a" value="login">
    <label>Herstelsleutel<input type="password" name="key" autocomplete="off" required></label>
    <button class="btn" <?= ($keyOk && $configOk && $storageOk) ? '' : 'disabled' ?>>Aanmelden</button>
  </form>
</div>
<?php else: ?>

<div class="panel">
  <h2>Toestand</h2>
  <p class="muted">Versie <?= htmlspecialchars($installed['version'], ENT_QUOTES, 'UTF-8') ?> · databaseversie <?= $schema === null ? '?' : (int)$schema ?> · PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></p>
  <p><strong>Onderhoudsmodus:</strong> <?= $maintenance ? '<span style="color:var(--err)">aan — bezoekers zien een wachtpagina</span>' : 'uit' ?></p>
  <?php if ($status !== '' && $status !== 'idle'): ?>
  <p><strong>Laatste bewerking:</strong> <?= htmlspecialchars((string)($state['kind'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?><?= !empty($state['finished']) ? ' · ' . htmlspecialchars(date('d-m-Y H:i', (int)$state['finished']), ENT_QUOTES, 'UTF-8') : '' ?></p>
  <?php endif; ?>
  <div class="actions">
    <?php if ($maintenance): ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="maintenance_off"><button class="btn">Onderhoudsmodus uitzetten</button></form>
    <?php else: ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="maintenance_on"><button class="btn btn-ghost">Onderhoudsmodus aanzetten</button></form>
    <?php endif; ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="logout"><button class="btn btn-ghost">Afmelden</button></form>
  </div>
</div>

<div class="panel" id="livelog" <?= $status === 'running' ? '' : 'hidden' ?>>
  <h2>Voortgang</h2>
  <p data-msg><?= $status === 'running' ? 'Er loopt een bewerking. Laat dit venster open.' : '' ?></p>
  <pre class="log"><?= htmlspecialchars($status === 'running' ? $log : '', ENT_QUOTES, 'UTF-8') ?></pre>
</div>

<?php if ($plan): ?>
<div class="panel">
  <h2>Pakket klaar om te installeren: versie <?= htmlspecialchars($plan['to'], ENT_QUOTES, 'UTF-8') ?></h2>
  <p>Geïnstalleerd is versie <?= htmlspecialchars($plan['from'], ENT_QUOTES, 'UTF-8') ?>. Het pakket is gecontroleerd; er is nog niets gewijzigd.</p>
  <ul>
    <li><?= count($plan['changed']) ?> bestanden vervangen, <?= count($plan['new']) ?> toegevoegd, <?= count($plan['removed']) ?> verwijderd.</li>
    <li>Database: <?= $plan['migrations'] ? 'wordt bijgewerkt naar versie ' . (int)$plan['schema_to'] : 'geen wijzigingen' ?>.</li>
    <li>Blijven staan: <code>config.php</code>, foto's in <code>uploads</code> en de back-ups.</li>
  </ul>
  <?php foreach ($plan['problems'] as $p): ?><div class="flash flash-err"><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
  <div class="actions">
    <?php if (!$plan['problems']): ?>
    <form method="post" class="inline" data-live data-confirm="Versie <?= htmlspecialchars($plan['to'], ENT_QUOTES, 'UTF-8') ?> nu installeren?">
      <input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="apply"><input type="hidden" name="id" value="<?= htmlspecialchars($plan['id'], ENT_QUOTES, 'UTF-8') ?>">
      <button class="btn">Update nu installeren</button>
    </form>
    <?php endif; ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="discard"><input type="hidden" name="id" value="<?= htmlspecialchars($plan['id'], ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-ghost">Annuleren</button></form>
  </div>
</div>
<?php else: ?>
<div class="panel">
  <h2>Nieuwe versie installeren</h2>
  <p>Kies het ZIP-bestand van de nieuwe versie. Het wordt eerst volledig gecontroleerd; pas daarna installeer je het.</p>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="upload">
    <label>ZIP-bestand (max. <?= htmlspecialchars((string)ini_get('upload_max_filesize'), ENT_QUOTES, 'UTF-8') ?>)<input type="file" name="package" accept=".zip,application/zip" required></label>
    <button class="btn">Uploaden en controleren</button>
  </form>
</div>
<?php endif; ?>

<div class="panel">
  <h2>Back-ups op de server</h2>
  <?php if (!$backups): ?><p class="muted">Nog geen back-ups.</p><?php else: ?>
  <table>
    <tr><th>Datum</th><th>Reden</th><th>Versie</th><th>Database</th><th></th></tr>
    <?php foreach ($backups as $b): ?>
    <tr>
      <td><?= htmlspecialchars(date('d-m-Y H:i', $b['created']), ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= htmlspecialchars($b['reason'], ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= htmlspecialchars($b['version'], ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= $b['db'] ? htmlspecialchars(bvw_kb($b['db_size']), ENT_QUOTES, 'UTF-8') : 'niet inbegrepen' ?></td>
      <td>
        <div class="actions">
        <form method="post" class="inline" data-live data-confirm="Terugzetten naar <?= htmlspecialchars(date('d-m-Y H:i', $b['created']), ENT_QUOTES, 'UTF-8') ?>? Alles wat daarna is gewijzigd, gaat verloren.">
          <input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="restore"><input type="hidden" name="id" value="<?= htmlspecialchars($b['id'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="files" value="1"><?php if ($b['db']): ?><input type="hidden" name="db" value="1"><?php endif; ?>
          <button class="btn btn-sm">Terugzetten</button>
        </form>
        <?php if ($b['db']): ?>
        <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="download"><input type="hidden" name="id" value="<?= htmlspecialchars($b['id'], ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-ghost">Download .sql</button></form>
        <?php endif; ?>
        <form method="post" class="inline" data-confirm="Deze back-up definitief verwijderen?"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="delete_backup"><input type="hidden" name="id" value="<?= htmlspecialchars($b['id'], ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-danger">Verwijder</button></form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
  <div class="actions" style="margin-top:12px">
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="backup"><button class="btn btn-ghost btn-sm">Nu een back-up maken</button></form>
  </div>
</div>

<?php if ($log !== '' && $status !== 'running'): ?>
<div class="panel">
  <h2>Logboek van de laatste bewerking</h2>
  <pre class="log"><?= htmlspecialchars($log, ENT_QUOTES, 'UTF-8') ?></pre>
</div>
<?php endif; ?>

<?php endif; ?>
</div>
<script>
(function () {
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.confirm)) ev.preventDefault(); });
  });
  var box = document.getElementById('livelog');
  if (!box || !window.fetch || !window.FormData) return;
  var pre = box.querySelector('pre'), msg = box.querySelector('[data-msg]');
  document.querySelectorAll('form[data-live]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (f.dataset.confirm && !confirm(f.dataset.confirm)) return;
      var off = 0, sent = false, misses = 0;
      var url = location.pathname + '?s=' + encodeURIComponent((f.querySelector('[name=s]') || {}).value || '') + '&log=1';
      box.hidden = false; pre.textContent = ''; msg.textContent = 'Bezig… Laat dit venster open.';
      document.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
      box.scrollIntoView({ behavior: 'smooth', block: 'start' });
      fetch(location.pathname, { method: 'POST', body: new FormData(f), credentials: 'same-origin' })
        .catch(function () {}).then(function () { sent = true; });
      function done(status) {
        msg.textContent = status === 'done' ? 'Klaar.'
          : status === 'failed' ? 'Mislukt. Alles is automatisch teruggezet.'
          : 'Mislukt, en terugzetten lukte niet volledig. De website staat in onderhoudsmodus.';
        var a = document.createElement('a'); a.className = 'btn'; a.href = location.pathname + '?s=' + encodeURIComponent((f.querySelector('[name=s]') || {}).value || ''); a.textContent = 'Verder';
        var p = document.createElement('p'); p.appendChild(a); box.appendChild(p);
      }
      (function poll() {
        fetch(url + '&o=' + off, { credentials: 'same-origin', cache: 'no-store' })
          .then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
          .then(function (d) {
            if (d && typeof d.text === 'string') {
              pre.textContent += d.text; off = d.offset; pre.scrollTop = pre.scrollHeight;
              if (d.status && d.status !== 'running') return done(d.status);
            } else if (sent && ++misses > 2) { location.reload(); return; }
            setTimeout(poll, 1000);
          });
      })();
    });
  });
})();
</script>
</body>
</html>

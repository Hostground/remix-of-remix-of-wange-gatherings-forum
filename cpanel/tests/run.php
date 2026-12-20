<?php
declare(strict_types=1);
/* Regressiontests voor de veilige updater van De Bende van Wange.
   Gebruik:  php tests/run.php
   De tests werken zonder database. Is er een database ingesteld, dan worden ook
   de databasepaden getest.

   Omgevingsvariabelen voor de databasetests:
     BVW_TEST_DB_HOST  (standaard localhost)
     BVW_TEST_DB_PORT
     BVW_TEST_DB_NAME
     BVW_TEST_DB_USER
     BVW_TEST_DB_PASS
*/

$root = dirname(__DIR__);
require $root . '/app/updater.php';

$GLOBALS['pass'] = 0; $GLOBALS['fail'] = 0; $GLOBALS['skip'] = 0;

function ok(bool $cond, string $name): void
{
    if ($cond) { $GLOBALS['pass']++; echo "  ok    $name\n"; }
    else { $GLOBALS['fail']++; echo "  FAIL  $name\n"; }
}
function skip(string $name): void { $GLOBALS['skip']++; echo "  skip  $name\n"; }
/** Bestaat het bestand? Altijd na een clearstatcache, want de tests vergelijken toestanden die een ander proces heeft veranderd. */
function exists(string $file): bool { clearstatcache(); return is_file($file); }
function throws(callable $fn, string $name): void
{
    try { $fn(); ok(false, $name . ' — er kwam geen fout'); }
    catch (Throwable $e) { ok(true, $name); }
}

/* ---------- Hulp: een namaakinstallatie en een updatepakket ---------- */

function putFile(string $file, string $data): void
{
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0700, true);
    file_put_contents($file, $data);
}

/** De bestanden die een installatie en een pakket altijd bevatten. */
function baseFiles(string $root): array
{
    return [
        'app/bootstrap.php' => "<?php\n// bootstrap\n",
        'app/updater.php' => (string)file_get_contents($root . '/app/updater.php'),
        'public/index.php' => "<?php\n// webroot\n",
        'public/recovery.php' => (string)file_get_contents($root . '/public/recovery.php'),
        'public/.htaccess' => "Options -Indexes\n",
        'public/assets/style.css' => "body{color:#1f2a24}\n",
        'public/uploads/.htaccess' => "Require all denied\n",
        'vendor/PHPMailer/src/PHPMailer.php' => "<?php\n// phpmailer\n",
        'schema.sql' => "CREATE TABLE IF NOT EXISTS settings (name VARCHAR(64) PRIMARY KEY, value TEXT);\n",
        'upgrade-v5.sql' => "INSERT INTO settings (name,value) VALUES ('schema_version','5') ON DUPLICATE KEY UPDATE value='5';\n",
        'cron.php' => "<?php\n// cron\n",
    ];
}

function testConfig(): array
{
    return [
        'app' => ['name' => 'Test', 'url' => 'https://example.test', 'debug' => false,
                  'recovery_key' => 'test-sleutel-van-minstens-24-tekens', 'storage_dir' => '', 'keep_backups' => 3],
        'db' => ['host' => getenv('BVW_TEST_DB_HOST') ?: 'localhost',
                 'name' => getenv('BVW_TEST_DB_NAME') ?: '',
                 'user' => getenv('BVW_TEST_DB_USER') ?: '',
                 'pass' => getenv('BVW_TEST_DB_PASS') ?: '',
                 'port' => getenv('BVW_TEST_DB_PORT') ?: null],
        'smtp' => ['host' => '', 'port' => 25, 'encryption' => '', 'user' => '', 'pass' => '', 'from_email' => 'a@b.c', 'from_name' => 'Test'],
    ];
}

function writeConfig(string $dir): void
{
    putFile($dir . '/config.php', "<?php\nreturn " . var_export(testConfig(), true) . ";\n");
}

/** Schrijft een namaakinstallatie naar $dir. */
function makeInstall(string $dir, string $root): void
{
    if (is_dir($dir)) BvwUpdater::rrmdir($dir);
    @mkdir($dir, 0700, true);
    $files = baseFiles($root);
    $list = [];
    foreach ($files as $rel => $content) { putFile($dir . '/' . $rel, $content); $list[$rel] = hash('sha256', $content); }
    putFile($dir . '/app/release.json', json_encode([
        'name' => 'bende-van-wange', 'version' => '5.0.0', 'schema' => 5,
        'min_php' => '8.1', 'migrations' => ['5' => 'upgrade-v5.sql'], 'files' => $list,
    ], JSON_PRETTY_PRINT));
    writeConfig($dir);
}

/** Bouwt een ZIP-pakket. $files = rel => inhoud (zonder app/release.json). */
function makePackage(string $zipFile, array $files, string $version, int $schema, array $migrations = ['5' => 'upgrade-v5.sql']): void
{
    $list = [];
    foreach ($files as $rel => $content) if ($rel !== 'app/release.json') $list[$rel] = hash('sha256', $content);
    $release = json_encode(['name' => 'bende-van-wange', 'version' => $version, 'schema' => $schema,
                            'min_php' => '8.1', 'migrations' => $migrations, 'files' => $list], JSON_PRETTY_PRINT);
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('ZIP kan niet worden gemaakt.');
    $zip->addFromString('app/release.json', $release);
    foreach ($files as $rel => $content) if ($rel !== 'app/release.json') $zip->addFromString($rel, $content);
    $zip->close();
}

function packageFromInstall(string $root, string $zipFile, string $version, int $schema, array $changes = []): void
{
    $files = baseFiles($root);
    foreach ($changes as $rel => $content) $files[$rel] = $content;
    makePackage($zipFile, $files, $version, $schema);
}

/* ---------- Tests ---------- */

echo "\n== Padcontrole ==\n";
ok(BvwUpdater::nameError('../etc/passwd') !== null, 'pad dat buiten het pakket wijst wordt geweigerd');
ok(BvwUpdater::nameError('a//b.php') !== null, 'dubbel slash wordt geweigerd');
ok(BvwUpdater::nameError('.hidden') !== null, 'verborgen bestand wordt geweigerd');
ok(BvwUpdater::nameError('app/x.php') === null, 'normaal pakketpad wordt aanvaard');
ok(BvwUpdater::pathError('config.php') !== null, 'config.php mag niet in het pakket zitten');
ok(BvwUpdater::pathError('public/uploads/x.jpg') !== null, 'de map uploads is beschermd');
ok(BvwUpdater::pathError('public/app/x.php') !== null, 'beschermde naam in public wordt geweigerd');
ok(BvwUpdater::pathError('app/evil.php.jpg') !== null, 'dubbele extensie wordt geweigerd');
ok(BvwUpdater::pathError('app/evil.phtml') !== null, 'phtml wordt geweigerd');
ok(BvwUpdater::pathError('public/recovery.php') === null, 'public/recovery.php is een geldig pakketbestand');
ok(BvwUpdater::pathError('public/uploads/.htaccess') === null, 'public/uploads/.htaccess is toegestaan');

$tmp = sys_get_temp_dir() . '/bvw-tests-' . bin2hex(random_bytes(4));
@mkdir($tmp, 0700, true);
$install = $tmp . '/site';
makeInstall($install, $root);
$up = new BvwUpdater(testConfig(), $install, $install . '/public');

/* Is er een database ingesteld, zet die dan klaar: de updater weigert een installatie
   zolang de database de tabellen van de website niet bevat. */
$hasDb = (getenv('BVW_TEST_DB_NAME') ?: '') !== '' && (getenv('BVW_TEST_DB_USER') ?: '') !== '';
if ($hasDb && $up->dbOk()) {
    $up->importSql($install . '/schema.sql');
    $up->db()->exec("INSERT INTO settings (name,value) VALUES ('schema_version','5') ON DUPLICATE KEY UPDATE value='5'");
}

echo "\n== Beschermde bestanden ==\n";
ok($up->isProtected('config.php', $install . '/config.php') === true, 'config.php blijft behouden');
ok($up->isProtected('public/uploads/foto.jpg', $install . '/public/uploads/foto.jpg') === true, 'foto\'s in uploads blijven behouden');
ok($up->isProtected('public/.htaccess', $install . '/public/.htaccess') === true, 'bestaande .htaccess blijft behouden');
ok($up->isProtected('app/bootstrap.php', $install . '/app/bootstrap.php') === false, 'programmabestanden mogen wel vervangen worden');

echo "\n== Pakketcontrole ==\n";
$goodZip = $tmp . '/goed.zip';
packageFromInstall($root, $goodZip, '6.0.0', 5, ['app/bootstrap.php' => "<?php\n// bootstrap v6\n"]);
$plan = $up->stage($goodZip);
ok($plan['to'] === '6.0.0', 'een geldig pakket wordt geaccepteerd');
ok(in_array('app/bootstrap.php', $plan['changed'], true), 'het gewijzigde bestand staat in het plan');
ok($plan['problems'] === [] || !$up->dbOk(), 'een geldig pakket heeft geen problemen behalve de ontbrekende database');

$badZip = $tmp . '/slecht.zip';
packageFromInstall($root, $badZip, '6.0.0', 5);
$zip = new ZipArchive(); $zip->open($badZip);
$zip->addFromString('public/assets/extra.css', 'X');
$zip->close();
throws(fn() => $up->stage($badZip), 'een bestand dat niet in de bestandslijst staat wordt geweigerd');

$traversal = $tmp . '/traversal.zip';
$zip = new ZipArchive(); $zip->open($traversal, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('app/release.json', '{"name":"bende-van-wange","version":"6.0.0","schema":5,"min_php":"8.1","files":{}}');
$zip->addFromString('../buiten.txt', 'X');
$zip->close();
throws(fn() => $up->stage($traversal), 'een pad dat buiten de pakketmap wijst wordt geweigerd');

$missing = $tmp . '/ontbreekt.zip';
$files = baseFiles($root); unset($files['public/recovery.php']);
makePackage($missing, $files, '6.0.0', 5);
throws(fn() => $up->stage($missing), 'een pakket zonder public/recovery.php wordt geweigerd');

$corrupt = $tmp . '/corrupt.zip';
packageFromInstall($root, $corrupt, '6.0.0', 5, ['app/bootstrap.php' => "<?php\n// bootstrap v6\n"]);
$zip = new ZipArchive(); $zip->open($corrupt);
$zip->addFromString('app/bootstrap.php', "<?php\n// bootstrap v6 ANDERS\n");
$zip->close();
throws(fn() => $up->stage($corrupt), 'een pakket met een verkeerde controlesom wordt geweigerd');

$broken = $tmp . '/kapot.zip';
packageFromInstall($root, $broken, '6.0.0', 5, ['app/bootstrap.php' => "<?php\nif ( {\n"]);
throws(fn() => $up->stage($broken), 'een pakket met een PHP-fout wordt geweigerd');

$older = $tmp . '/ouder.zip';
packageFromInstall($root, $older, '4.0.0', 4);
ok($up->stage($older)['problems'] !== [], 'een ouder pakket wordt tegengehouden');

echo "\n== Onderhoudsmodus ==\n";
ok($up->maintenance(true) === true && $up->maintenance() === true, 'onderhoudsmodus kan aan');
ok($up->maintenance(false) === false && $up->maintenance() === false, 'onderhoudsmodus kan uit');

echo "\n== Back-up en terugzetten van bestanden ==\n";
$backupId = $up->createBackup('Testback-up', [], false);
ok(exists($install . '/storage/backups/' . $backupId . '/manifest.json'), 'back-up wordt in de privémap bewaard');
ok(count($up->backups()) === 1, 'de back-up staat in de lijst');
ok(!exists($install . '/storage/backups/' . $backupId . '/db.sql'), 'een back-up zonder database bevat geen SQL-bestand');

putFile($install . '/app/bootstrap.php', "<?php\n// kapot\n");
putFile($install . '/public/assets/style.css', "body{color:red}\n");
$up->restoreFiles($backupId);
ok((string)file_get_contents($install . '/app/bootstrap.php') === "<?php\n// bootstrap\n", 'een gewijzigd programmabestand wordt teruggezet');
ok((string)file_get_contents($install . '/public/assets/style.css') === "body{color:#1f2a24}\n", 'een gewijzigd css-bestand wordt teruggezet');

@unlink($install . '/public/assets/style.css');
$up->restoreFiles($backupId);
ok(exists($install . '/public/assets/style.css'), 'een verwijderd bestand komt uit de back-up terug');
ok(exists($install . '/public/recovery.php'), 'de noodherstelpagina blijft bij terugzetten staan');

putFile($install . '/config.php', "<?php\nreturn ['app' => ['name' => 'AANGEPAST']];\n");
putFile($install . '/public/uploads/foto.jpg', 'NIEUWEFOTO');
$up->restoreFiles($backupId);
ok(str_contains((string)file_get_contents($install . '/config.php'), 'AANGEPAST'), 'config.php wordt door terugzetten niet overschreven');
ok((string)file_get_contents($install . '/public/uploads/foto.jpg') === 'NIEUWEFOTO', 'foto\'s in uploads blijven bij terugzetten staan');

echo "\n== Back-upopruiming ==\n";
for ($i = 0; $i < 5; $i++) $up->createBackup('Extra ' . $i, [], false);
$up->prune();
ok(count($up->backups()) === 3, 'er blijven slechts de nieuwste back-ups over (keep_backups = 3)');

echo "\n== Installeren ==\n";
writeConfig($install);
packageFromInstall($root, $goodZip, '6.0.0', 5, ['app/bootstrap.php' => "<?php\n// bootstrap v6\n"]);
$pending = $up->stage($goodZip)['id'];
ok($up->pending() === $pending, 'het klaargezette pakket wordt gevonden');
$before = (string)file_get_contents($install . '/app/bootstrap.php');
$result = $up->apply($pending);
if ($up->dbOk()) {
    ok($result === true, 'met een database wordt het pakket geïnstalleerd');
    ok((string)file_get_contents($install . '/app/bootstrap.php') === "<?php\n// bootstrap v6\n", 'het nieuwe bestand staat op de server');
    ok($up->maintenance() === false, 'de onderhoudsmodus gaat na een geslaagde installatie uit');
} else {
    ok($result === false, 'zonder database weigert de installatie');
    ok((string)file_get_contents($install . '/app/bootstrap.php') === $before, 'de website draait nog op de vorige bestanden');
    ok($up->maintenance() === false, 'de onderhoudsmodus blijft niet aan na een geweigerde installatie');
}

echo "\n== Noodherstelpagina ==\n";
testRecoveryPage($install, $root);

/* ---------- Databasetests, alleen als er een database ingesteld is ---------- */
if ($hasDb) {
    echo "\n== Database ==\n";
    testDatabase($install, $root, $tmp);
} else {
    echo "\n== Database ==\n";
    skip('geen database ingesteld (BVW_TEST_DB_NAME / BVW_TEST_DB_USER); databasepaden niet getest');
}

/* ---------- Noodherstelpagina via een echte HTTP-server ---------- */
function testRecoveryPage(string $install, string $root): void
{
    writeConfig($install);
    $port = 8100 + random_int(0, 400);
    $log = '/tmp/bvw-recovery-' . $port . '.log';
    $cmd = sprintf('%s -S 127.0.0.1:%d -t %s >%s 2>&1 & echo $!',
        escapeshellarg(PHP_BINARY), $port, escapeshellarg($install . '/public'), escapeshellarg($log));
    $pid = (int)trim((string)shell_exec($cmd));
    $base = "http://127.0.0.1:$port/recovery.php";

    $ready = false;
    for ($i = 0; $i < 40; $i++) {
        $c = @fsockopen('127.0.0.1', $port, $e, $s, 0.25);
        if ($c) { fclose($c); $ready = true; break; }
        usleep(150000);
    }
    if (!$ready) { skip('de ingebouwde PHP-server kon niet starten'); return; }

    $get = fn(string $url): string => (string)@file_get_contents($url);
    $post = function (array $fields) use ($base): array {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($fields), 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 20,
        ]]);
        $body = (string)@file_get_contents($base, false, $ctx);
        $headers = $http_response_header ?? [];
        $code = (int)(preg_match('/HTTP\/[\d.]+ (\d+)/', $headers[0] ?? '', $m) ? $m[1] : 0);
        $loc = '';
        foreach ($headers as $h) if (stripos($h, 'location:') === 0) $loc = trim(substr($h, 9));
        return ['code' => $code, 'body' => $body, 'loc' => $loc];
    };

    $page = $get($base);
    ok(str_contains($page, 'Aanmelden'), 'de herstelpagina toont het aanmeldformulier');
    ok(!str_contains($page, 'test-sleutel-van-minstens-24-tekens'), 'de herstelsleutel staat niet in de pagina');

    $wrong = $post(['a' => 'login', 'key' => 'verkeerde-sleutel']);
    ok($wrong['code'] === 200 && str_contains($wrong['body'], 'klopt niet'), 'een verkeerde sleutel wordt geweigerd');

    $right = $post(['a' => 'login', 'key' => 'test-sleutel-van-minstens-24-tekens']);
    ok($right['code'] === 302 && str_contains($right['loc'], 's='), 'de juiste sleutel geeft een sessie');
    preg_match('/[?&]s=([a-f0-9]{32})/', $right['loc'], $m);
    $token = $m[1] ?? '';

    $admin = $get("$base?s=$token");
    ok(str_contains($admin, 'Back-ups op de server'), 'na aanmelden verschijnt het beheerscherm');
    ok(str_contains($admin, 'Onderhoudsmodus'), 'na aanmelden kan de onderhoudsmodus bediend worden');
    ok(str_contains($admin, 'Nieuwe versie installeren') || str_contains($admin, 'Pakket klaar'), 'na aanmelden kan een pakket geïnstalleerd worden');

    $noToken = $post(['a' => 'maintenance_on', 's' => 'x']);
    ok(!exists($install . '/storage/maintenance.flag'), 'een opdracht zonder geldige sessie zet onderhoudsmodus niet aan');

    $rawLog = $get("$base?log=1");
    ok(!str_contains($rawLog, '"status"'), 'het logboek zonder sessie geeft geen inhoud');

    $post(['a' => 'maintenance_on', 's' => $token]);
    ok(exists($install . '/storage/maintenance.flag'), 'via de herstelpagina gaat onderhoudsmodus aan');
    $post(['a' => 'maintenance_off', 's' => $token]);
    ok(!exists($install . '/storage/maintenance.flag'), 'via de herstelpagina gaat onderhoudsmodus uit');

    $logJson = $get("$base?s=$token&log=1");
    ok(str_contains($logJson, '"status"'), 'het live logboek bereikt de herstelpagina');

    $out = $post(['a' => 'logout', 's' => $token]);
    ok($out['code'] === 302, 'afmelden werkt');
    ok(!str_contains($get("$base?s=$token"), 'Back-ups op de server'), 'na afmelden is de sessie weg');

    if ($pid > 0) exec('kill ' . $pid . ' 2>/dev/null');
    @unlink($log);
}

function testDatabase(string $install, string $root, string $tmp): void
{
    $up = new BvwUpdater(testConfig(), $install, $install . '/public');
    if (!$up->dbOk()) { skip('database niet bereikbaar'); return; }

    $up->importSql($install . '/schema.sql');
    $up->db()->exec("INSERT INTO settings (name,value) VALUES ('schema_version','5') ON DUPLICATE KEY UPDATE value='5'");
    ok($up->schemaVersion() === 5, 'de databaseversie wordt uit de tabel settings gelezen');

    $id = $up->createBackup('Met database');
    ok(exists($install . '/storage/backups/' . $id . '/db.sql'), 'de back-up bevat een databasebestand');
    ok(str_contains((string)file_get_contents($install . '/storage/backups/' . $id . '/db.sql'), '-- einde back-up'), 'het databasebestand is volledig afgesloten');

    $up->db()->exec("INSERT INTO settings (name,value) VALUES ('test','na back-up')");
    $up->restoreDb($id);
    ok($up->db()->query("SELECT 1 FROM settings WHERE name='test'")->fetchColumn() === false, 'een rij die na de back-up kwam, is weer weg');

    $zip = $tmp . '/met-db.zip';
    packageFromInstall($root, $zip, '7.0.0', 5, ['app/bootstrap.php' => "<?php\n// bootstrap v7\n"]);
    $plan = $up->stage($zip);
    ok($plan['problems'] === [], 'met een bereikbare database heeft een geldig pakket geen problemen');
    ok($up->apply($plan['id']) === true, 'het pakket wordt geïnstalleerd');
    ok((string)file_get_contents($install . '/app/bootstrap.php') === "<?php\n// bootstrap v7\n", 'het nieuwe bestand staat op de server');
    ok($up->schemaVersion() === 5, 'de databaseversie klopt na de installatie');
}

/* Turnstile draait geïsoleerd met een tijdelijke SQLite-instellingentabel. */
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/turnstile.php'), $turnstileExit);
ok($turnstileExit === 0, 'Turnstile-regressietests geslaagd');

passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/editor.php'), $editorExit);
ok($editorExit === 0, 'Forumeditor-opmaak en beveiliging geslaagd');
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/editor-loading.php'), $loadingExit);
ok($loadingExit === 0, 'Editor laden via echte paginaweergave geslaagd');

passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/forum-indeling.php'), $forumExit);
ok($forumExit === 0, 'Forumindeling-regressietests geslaagd (met aparte testdatabase indien ingesteld)');

/* ---------- Samenvatting ---------- */
BvwUpdater::rrmdir($tmp);
printf("\n%d ok, %d fout, %d overgeslagen\n", $GLOBALS['pass'], $GLOBALS['fail'], $GLOBALS['skip']);
exit($GLOBALS['fail'] > 0 ? 1 : 0);

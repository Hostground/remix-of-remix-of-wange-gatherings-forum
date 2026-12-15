<?php
declare(strict_types=1);
/* Bouwt het downloadbare updatepakket van De Bende van Wange.
   Gebruik: php dev/package.php
            php dev/package.php /pad/naar/naam.zip

   Het pakket bevat de programmabestanden, de databasebestanden en de handleiding,
   maar geen tests en geen privémap. In app/release.json binnen het pakket komt de
   lijst met controlesommen te staan; zonder die lijst wijst de updater het pakket af. */

$root = dirname(__DIR__);
require $root . '/app/updater.php';

$meta = BvwUpdater::readRelease($root . '/app/release.json');
if ($meta === null) { fwrite(STDERR, "app/release.json is onleesbaar.\n"); exit(1); }

$out = $argv[1] ?? $root . '/bende-van-wange-v' . $meta['version'] . '.zip';

/** Verzamelt de bestanden van een map, als paden zoals in het pakket. */
function collect(string $base, string $prefix): array
{
    if (!is_dir($base)) return [];
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile() || $f->isLink()) continue;
        $out[] = $prefix . '/' . str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1));
    }
    sort($out);
    return $out;
}

$files = [];
foreach (['app', 'vendor', 'public', 'dev'] as $d) $files = array_merge($files, collect($root . '/' . $d, $d));
foreach (['schema.sql', 'config.sample.php', 'cron.php', 'LEESMIJ.md'] as $f) if (is_file($root . '/' . $f)) $files[] = $f;
foreach (glob($root . '/upgrade-*.sql') ?: [] as $f) $files[] = basename($f);

/* Uitzoeken wat er niet in een pakket thuishoort. */
$files = array_values(array_unique(array_filter($files, function (string $r) {
    if ($r === 'app/release.json') return false;                     // die wordt hieronder zelf.generated
    if (str_starts_with($r, 'tests/')) return false;                 // tests hoeven niet mee
    if (str_starts_with($r, 'storage/')) return false;               // privémap
    if (str_starts_with($r, 'public/uploads/') && $r !== 'public/uploads/.htaccess') return false;
    if (str_ends_with($r, '.zip') || str_ends_with($r, '.bvw-new')) return false;
    return true;
})));
sort($files);

/* Eerst controleren of elk pad mag, voordat er iets geschreven wordt. */
$refused = [];
foreach ($files as $r) {
    if (($e = BvwUpdater::nameError($r)) !== null || ($e = BvwUpdater::pathError($r)) !== null) $refused[] = "$r ($e)";
}
if ($refused) { fwrite(STDERR, "Deze bestanden horen niet in het pakket:\n  " . implode("\n  ", $refused) . "\n"); exit(1); }

$hashes = [];
foreach ($files as $r) $hashes[$r] = hash_file('sha256', $root . '/' . $r);

$release = json_encode([
    'name' => BvwUpdater::PACKAGE, 'version' => $meta['version'], 'schema' => $meta['schema'],
    'min_php' => $meta['min_php'], 'migrations' => $meta['migrations'], 'files' => $hashes,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { fwrite(STDERR, "Kan $out niet schrijven.\n"); exit(1); }
$zip->addFromString('app/release.json', $release);
foreach ($files as $r) $zip->addFromString($r, (string)file_get_contents($root . '/' . $r));
$zip->close();

/* Nakijken: het pakket moet zichzelf kunnen controleren. */
$check = new ZipArchive();
if ($check->open($out) !== true) { fwrite(STDERR, "Het gebouwde pakket is niet leesbaar.\n"); exit(1); }
$rel = json_decode((string)$check->getFromName('app/release.json'), true);
$problems = [];
foreach (BvwUpdater::REQUIRED as $r) if ($check->statName($r) === false) $problems[] = "ontbreekt: $r";
foreach ((array)$rel['files'] as $r => $h) {
    $c = $check->getFromName($r);
    if ($c === false) { $problems[] = "ontbreekt in de zip: $r"; continue; }
    if (!hash_equals($h, hash('sha256', $c))) $problems[] = "controlesom klopt niet: $r";
}
for ($i = 0; $i < $check->numFiles; $i++) {
    $n = (string)$check->statIndex($i)['name'];
    if ($n !== 'app/release.json' && !isset($rel['files'][$n])) $problems[] = "staat niet in de bestandslijst: $n";
}
$check->close();

if ($problems) { fwrite(STDERR, "Het pakket deugt niet:\n  " . implode("\n  ", $problems) . "\n"); @unlink($out); exit(1); }

printf("%s\n%d bestanden, versie %s, databaseversie %d, %s\n",
    $out, count($files) + 1, $rel['version'], $rel['schema'], number_format((int)filesize($out) / 1024, 1, ',', '.') . ' kB');

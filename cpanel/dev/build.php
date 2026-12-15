<?php
declare(strict_types=1);
/* Bouwt public/recovery.php: de noodherstelpagina met een ingebouwde kopie van
   de updater-engine uit app/updater.php.
   Gebruik: php dev/build.php   (elke keer na wijzigingen in app/updater.php) */

$root = dirname(__DIR__);
$srcFile = $root . '/app/updater.php';
$tplFile = $root . '/dev/recovery-ui.php';
$outFile = $root . '/public/recovery.php';

$src = @file_get_contents($srcFile);
$tpl = @file_get_contents($tplFile);
if ($src === false) { fwrite(STDERR, "Kan $srcFile niet lezen.\n"); exit(1); }
if ($tpl === false) { fwrite(STDERR, "Kan $tplFile niet lezen.\n"); exit(1); }

$begin = '/*BVW-ENGINE-BEGIN*/';
$end   = '/*BVW-ENGINE-END*/';
$i = strpos($src, $begin);
$j = strpos($src, $end);
if ($i === false || $j === false || $j < $i) { fwrite(STDERR, "De engine-markers ontbreken in app/updater.php.\n"); exit(1); }

$engine = substr($src, $i, $j + strlen($end) - $i);
if (!str_contains($engine, 'final class BvwUpdater')) { fwrite(STDERR, "De engine bevat de klasse BvwUpdater niet.\n"); exit(1); }
if (!str_contains($tpl, '/*BVW-ENGINE*/')) { fwrite(STDERR, "Het sjabloon mist de marker /*BVW-ENGINE*/.\n"); exit(1); }

$out = str_replace('/*BVW-ENGINE*/', $engine, $tpl);
if (substr_count($out, 'final class BvwUpdater') !== 1) { fwrite(STDERR, "De engine is niet precies één keer ingebed.\n"); exit(1); }

if (@file_put_contents($outFile, $out) === false) { fwrite(STDERR, "Kan $outFile niet schrijven.\n"); exit(1); }

$lint = [];
exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($outFile) . ' 2>&1', $lint, $code);
if ($code !== 0) { @unlink($outFile); fwrite(STDERR, "Het gegenereerde bestand bevat een fout:\n" . implode("\n", $lint) . "\n"); exit(1); }

printf("public/recovery.php is bijgewerkt (%d bytes, engine %d regels).\n", strlen($out), substr_count($engine, "\n"));

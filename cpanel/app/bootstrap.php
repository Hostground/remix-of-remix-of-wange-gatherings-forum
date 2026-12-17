<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$configFile = ROOT . '/config.php';
if (!is_file($configFile)) { http_response_code(500); exit('config.php ontbreekt. Kopieer config.sample.php naar config.php.'); }
$GLOBALS['config'] = require $configFile;

/* Onderhoudsmodus en live logboek van updates. Staat bewust vóór sessie en database:
   het moet blijven werken terwijl een update de rest van de site vervangt. */
function bvw_storage_dir(): string {   // zelfde regel als BvwUpdater::storageDir()
    $s = (string)($GLOBALS['config']['app']['storage_dir'] ?? '');
    if ($s !== '') return rtrim($s, '/\\');
    $pub = defined('PUBLIC_DIR') ? PUBLIC_DIR : ROOT;
    if (@realpath(ROOT) !== @realpath($pub) || @is_dir(ROOT . '/storage')) return ROOT . '/storage';
    $up = dirname(ROOT) . '/bvw-storage';
    return (@is_dir($up) || @is_writable(dirname(ROOT))) ? $up : ROOT . '/storage';
}
if (PHP_SAPI !== 'cli') {
    $bvwStore = bvw_storage_dir();
    if (isset($_GET['bvw_log']) && is_string($_GET['bvw_log'])) {
        $st = json_decode((string)@file_get_contents($bvwStore . '/state.json'), true);
        header('Content-Type: application/json'); header('Cache-Control: no-store');
        if (!is_array($st) || !isset($st['id']) || strlen($_GET['bvw_log']) < 16 || !hash_equals((string)$st['id'], $_GET['bvw_log'])) { http_response_code(404); exit('{}'); }
        $log = (string)@file_get_contents($bvwStore . '/update.log');
        $o = max(0, (int)($_GET['o'] ?? 0)); if ($o > strlen($log)) $o = 0;
        exit(json_encode(['status' => (string)($st['status'] ?? ''), 'offset' => strlen($log), 'text' => substr($log, $o)], JSON_INVALID_UTF8_SUBSTITUTE));
    }
    if (is_file($bvwStore . '/maintenance.flag')) {
        http_response_code(503); header('Retry-After: 120'); header('Cache-Control: no-store');
        exit('<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Even geduld</title><body style="font-family:system-ui,sans-serif;background:#faf6ee;color:#1f2a24;display:grid;place-items:center;min-height:100vh;margin:0;text-align:center;padding:24px"><div><h1 style="color:#2f5d46">We zijn zo terug</h1><p>De website van De Bende van Wange wordt even bijgewerkt.<br>Probeer het over enkele minuten opnieuw.</p></div></body></html>');
    }
    unset($bvwStore);
}

ini_set('display_errors', cfg('app.debug') ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set('Europe/Brussels');

session_name('bvw_session');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
if (PHP_SAPI !== 'cli') session_start();

require __DIR__ . '/helpers.php';
require __DIR__ . '/turnstile.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/community.php';
require __DIR__ . '/forum_perms.php';
require __DIR__ . '/features.php';

function cfg(string $key, $default = null) {
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $k) { if (!is_array($v) || !array_key_exists($k, $v)) return $default; $v = $v[$k]; }
    return $v;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . cfg('db.host') . (cfg('db.port') ? ';port=' . (int)cfg('db.port') : '') . ';dbname=' . cfg('db.name') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, cfg('db.user'), cfg('db.pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/turnstile.php';
function cfg(string $key): string { return 'https://example.test'; }
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function db(): PDO { static $db; return $db ??= new PDO('sqlite::memory:'); }
function q(string $sql, array $params = []): PDOStatement {
    $sql = str_replace('ON DUPLICATE KEY UPDATE value=VALUES(value)', 'ON CONFLICT(name) DO UPDATE SET value=excluded.value', $sql);
    $st = db()->prepare($sql); $st->execute($params); return $st;
}
db()->exec('CREATE TABLE settings(name TEXT PRIMARY KEY,value TEXT NOT NULL)');
$pass = 0;
function check(bool $ok, string $label): void { global $pass; if (!$ok) throw new RuntimeException($label); $pass++; echo "ok $label\n"; }
$c = ['enabled'=>true, 'site'=>'site-test-key', 'secret'=>'secret-test-key', 'hostname'=>'example.test'];
$good = fn() => ['success'=>true, 'hostname'=>'example.test', 'action'=>'register'];
check(turnstile_check($c, 'token', 'register', $good), 'geldige hostnaam en actie aanvaard');
check(turnstile_check(array_replace($c, ['enabled'=>false]), '', 'register', fn()=>throw new Exception()), 'uitgeschakeld slaat verificatie over');
foreach (['', [], str_repeat('x', 2049)] as $token) check(!turnstile_check($c, $token, 'register', $good), 'ontbrekend of ongeldig token geweigerd');
check(!turnstile_check(array_replace($c, ['secret'=>'']), 'token', 'register', $good), 'ingeschakeld zonder sleutel blokkeert');
check(!turnstile_check($c, 'token', 'login', $good), 'token van ander formulier geweigerd');
check(!turnstile_check(array_replace($c, ['hostname'=>'other.test']), 'token', 'register', $good), 'token van andere website geweigerd');
check(!turnstile_check($c, 'token', 'register', fn()=>['success'=>false,'error-codes'=>['timeout-or-duplicate']]), 'verlopen of hergebruikt token geweigerd');
check(!turnstile_check($c, 'token', 'register', fn()=>null), 'ongeldig dienstantwoord blokkeert');
check(!turnstile_check($c, 'token', 'register', fn()=>throw new Exception()), 'netwerkstoring blokkeert');
check(!turnstile_check($c, 'token', 'register', fn()=>['success'=>'true','hostname'=>'example.test','action'=>'register']), 'geen truthy success omzeiling');
check(turnstile_field('register') === '', 'standaard uitgeschakeld');
try { turnstile_save(['turnstile_enabled'=>'1']); check(false, 'ontbrekende sleutels geweigerd'); }
catch (RuntimeException $e) { check(setting('turnstile_enabled') === '', 'ongeldige instellingen niet opgeslagen'); }
turnstile_save(['turnstile_enabled'=>'1','turnstile_site_key'=>'site-test-key','turnstile_secret_key'=>'secret-test-key','turnstile_register'=>'1']);
check(turnstile_config('register')['enabled'], 'instellingen persistent opgeslagen en cache ververst');
check(!turnstile_config('login')['enabled'], 'inloggen alleen als geselecteerd');
check(str_contains(turnstile_field('register'), 'data-action="register"'), 'widget gebruikt formulieractie');
check(!str_contains(turnstile_field('register'), 'secret-test-key'), 'widget bevat geen secret');
turnstile_save(['turnstile_site_key'=>'site-test-key']);
check(setting('turnstile_secret_key') === 'secret-test-key', 'leeg secretveld behoudt bestaande sleutel');
check(!turnstile_config('register')['enabled'], 'uitschakelen opgeslagen');
echo "$pass Turnstile-tests geslaagd\n";

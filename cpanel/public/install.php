<?php
// EENMALIG: maakt de eerste beheerder aan. Verwijder dit bestand daarna!
declare(strict_types=1);
define('PUBLIC_DIR', __DIR__);
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';
$hasAdmin = (bool)q("SELECT 1 FROM user_roles WHERE role='admin' LIMIT 1")->fetch();
$msg = '';
if (!$hasAdmin && is_post()) {
    csrf_check();
    $name = input('name', 100); $email = mb_strtolower(input('email', 190)); $pw = (string)($_POST['password'] ?? '');
    if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10) $msg = 'Geldige naam, e-mail en een wachtwoord van minstens 10 tekens vereist.';
    else {
        q('INSERT INTO users (email,name,password_hash,verified) VALUES (?,?,?,1)', [$email, $name, password_hash($pw, PASSWORD_DEFAULT)]);
        q("INSERT INTO user_roles (user_id,role) VALUES (?, 'admin')", [(int)db()->lastInsertId()]);
        $hasAdmin = true; $msg = 'Beheerder aangemaakt.';
    }
}
?><!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Installatie</title><link rel="stylesheet" href="/assets/style.css">
<main class="wrap main narrow"><h1>Installatie</h1>
<?php if ($msg): ?><div class="flash <?= $hasAdmin ? 'flash-ok' : 'flash-err' ?>"><?= e($msg) ?></div><?php endif; ?>
<?php if ($hasAdmin): ?><p><strong>Verwijder nu <code>install.php</code> van de server.</strong></p><p><a class="btn" href="/login">Naar inloggen</a></p>
<?php else: ?><form method="post" class="form"><?= csrf_field() ?>
<label>Naam<input name="name" required></label><label>E-mail<input type="email" name="email" required></label>
<label>Wachtwoord (min. 10 tekens)<input type="password" name="password" required minlength="10"></label><button class="btn">Beheerder aanmaken</button></form><?php endif; ?></main>

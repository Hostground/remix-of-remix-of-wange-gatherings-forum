<?php
declare(strict_types=1);
require __DIR__ . '/view-fixture.php';

// $s0 bestaat alleen bij de aanroeper, niet binnen view(): reproduceert de fout.
$s0 = 'forum';
$new = render_fixture('new');
$messages = render_fixture('messages');
$plain = render_fixture('plain');
$checks = [
    'editor wordt geladen via echte view-functie' => substr_count($new, '/assets/forum-editor.js?v=5.2.1') === 1,
    'gedeelde editor wordt ook bij privéberichten geladen' => substr_count($messages, '/assets/forum-editor.js?v=5.2.1') === 1,
    'pagina zonder editor laadt geen editorbundel' => !str_contains($plain, '/assets/forum-editor.js'),
];
foreach ($checks as $name => $ok) echo ($ok ? 'ok' : 'FOUT') . " $name\n";
exit(in_array(false, $checks, true) ? 1 : 0);
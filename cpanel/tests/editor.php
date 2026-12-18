<?php
declare(strict_types=1);
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
require dirname(__DIR__) . '/app/community.php';
$checks = [
    'vet' => str_contains(render_post('**Hallo**'), '<strong>Hallo</strong>'),
    'cursief' => str_contains(render_post('*Hallo*'), '<em>Hallo</em>'),
    'combinatie' => str_contains(render_post('***Hallo***'), '<strong><em>Hallo</em></strong>'),
    'lijst' => render_post("- Een\n- Twee") === '<ul><li>Een</li><li>Twee</li></ul>',
    'citaat' => str_contains(render_post('> Een antwoord'), '<blockquote>Een antwoord<br></blockquote>'),
    'veilige link' => str_contains(render_post('[Thuisbasis](https://beta.twangske.be/)'), 'href="https://beta.twangske.be/"'),
    'geen script' => !str_contains(render_post('<script>alert(1)</script>'), '<script>'),
    'geen HTML' => !str_contains(render_post('<img src=x onerror=alert(1)>'), '<img'),
    'geen scriptlink' => !str_contains(render_post('[Klik](javascript:alert(1))'), '<a '),
];
foreach ($checks as $name => $ok) { echo ($ok ? 'ok' : 'FOUT') . " $name\n"; }
exit(in_array(false, $checks, true) ? 1 : 0);

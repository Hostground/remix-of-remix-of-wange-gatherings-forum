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
    'emoji' => render_post('Hallo 😀') === 'Hallo 😀<br>',
    'koppen' => render_post('## Agenda') === '<h2>Agenda</h2>',
    'tussenkop' => render_post('### Drank') === '<h3>Drank</h3>',
    'doorstrepen' => render_post('~~Geregeld~~') === '<s>Geregeld</s><br>',
    'nummerlijst' => render_post("1. Een\n2. Twee") === '<ol start="1"><li>Een</li><li>Twee</li></ol>',
    'inline code' => render_post('`**geen vet**`') === '<code>**geen vet**</code><br>',
    'codeblok veilig' => render_post("```\n<script>\n**geen vet**\n```") === '<pre><code>&lt;script&gt;'."\n".'**geen vet**</code></pre>',
    'auteurcitaat' => str_contains(render_post("> Jan schreef:\n> Hallo"), '<blockquote>Jan schreef:<br>Hallo<br></blockquote>'),
    'video zonder iframe' => str_contains(render_post('[video](https://youtu.be/dQw4w9WgXcQ)'), 'data-video-url="https://www.youtube.com/watch?v=dQw4w9WgXcQ"') && !str_contains(render_post('[video](https://youtu.be/dQw4w9WgXcQ)'), '<iframe'),
    'vimeo' => forum_video_url('https://player.vimeo.com/video/123456') === 'https://vimeo.com/123456',
    'videohost veilig' => forum_video_url('https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ') === null,
    'array video-id' => forum_video_url('https://youtube.com/watch?v[]=test') === null,
    'geen script' => !str_contains(render_post('<script>alert(1)</script>'), '<script>'),
    'geen HTML' => !str_contains(render_post('<img src=x onerror=alert(1)>'), '<img'),
    'geen scriptlink' => !str_contains(render_post('[Klik](javascript:alert(1))'), '<a '),
];
foreach ($checks as $name => $ok) { echo ($ok ? 'ok' : 'FOUT') . " $name\n"; }
exit(in_array(false, $checks, true) ? 1 : 0);

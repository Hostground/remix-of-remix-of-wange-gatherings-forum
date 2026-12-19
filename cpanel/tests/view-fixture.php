<?php
declare(strict_types=1);
// Lokale weergavetest: echte helpers en templates, zonder ledengegevens of MySQL.
require dirname(__DIR__) . '/app/helpers.php';
function cfg(string $key): string { return 'De Bende van Wange'; }
function forum_nav(): void { echo '<nav aria-label="Forum"><a href="/forum">Categorieën</a></nav>'; }
function avatar(array $user): string { return '<span class="avatar initials">T</span>'; }
const FORUM_TAGS = ['idee' => 'Idee'];

function render_fixture(string $page): string {
    ob_start();
    switch ($page) {
        case 'new':
            view('forum/new', ['cat' => ['id' => 1, 'name' => 'Zoekertjes & hulp'], 'canUpload' => true], 'Nieuw onderwerp');
            break;
        case 'messages':
            view('members/messages', ['other' => ['id' => 1, 'name' => 'Testlid'], 'members' => [], 'messages' => [], 'conversations' => []], 'Privéberichten');
            break;
        default:
            view('404', [], 'Niet gevonden');
    }
    return (string)ob_get_clean();
}
<?php
declare(strict_types=1);
/* Uitbreiding v3: inschrijvingen, agenda, mailwachtrij, nieuwsbrief en back-up. */

function reg_choices(array $ev): array {
    return array_values(array_filter(array_map(fn($v) => mb_substr(trim($v), 0, 100), explode("\n", (string)($ev['reg_choices'] ?? '')))));
}
function reg_taken(int $eventId): int {
    return (int)q("SELECT COALESCE(SUM(people),0) FROM event_registrations WHERE event_id=? AND status='ok'", [$eventId])->fetchColumn();
}
function reg_is_open(array $ev): bool {
    return !empty($ev['registration_open']) && strtotime((string)$ev['starts_at']) > time();
}
/** Valideert een inschrijving; geeft een foutmelding terug of null. */
function reg_validate(array $ev, string $name, string $email, int $people, string $choice, int $alreadyMine = 0): ?string {
    if (!reg_is_open($ev)) return 'Inschrijven is voor dit evenement niet (meer) mogelijk.';
    if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Vul een geldige naam en e-mailadres in.';
    if ($people < 1 || $people > 20) return 'Kies tussen 1 en 20 personen.';
    $choices = reg_choices($ev);
    if ($choices && !in_array($choice, $choices, true)) return 'Maak een keuze uit de lijst.';
    if (!empty($ev['capacity'])) {
        $left = (int)$ev['capacity'] - reg_taken((int)$ev['id']) + $alreadyMine;
        if ($people > $left) return $left > 0 ? "Er zijn nog maar $left plaatsen vrij." : 'Dit evenement is volzet.';
    }
    return null;
}

/* ---------- Agenda (.ics) ---------- */
function ics_escape(string $s): string { return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $s); }
function ics_fold(string $line): string {
    $out = ''; while (strlen($line) > 74) { $cut = 74; while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) $cut--; $out .= substr($line, 0, $cut) . "\r\n "; $line = substr($line, $cut); }
    return $out . $line;
}
function event_ics(array $ev): string {
    $utc = new DateTimeZone('UTC');
    $start = (new DateTime($ev['starts_at']))->setTimezone($utc);
    $end = $ev['ends_at'] ? (new DateTime($ev['ends_at']))->setTimezone($utc) : (clone $start)->modify('+3 hours');
    $host = parse_url((string)cfg('app.url'), PHP_URL_HOST) ?: 'debendevanwange.be';
    $link = cfg('app.url') . '/events/' . $ev['slug'];
    $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//De Bende van Wange//NL', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'BEGIN:VEVENT',
        'UID:event-' . (int)$ev['id'] . '@' . $host, 'DTSTAMP:' . gmdate('Ymd\THis\Z'),
        'DTSTART:' . $start->format('Ymd\THis\Z'), 'DTEND:' . $end->format('Ymd\THis\Z'),
        'SUMMARY:' . ics_escape($ev['title']), 'LOCATION:' . ics_escape((string)$ev['location']),
        'DESCRIPTION:' . ics_escape(trim(($ev['summary'] ?: '') . "\n" . $link)),
        'URL:' . $link, 'END:VEVENT', 'END:VCALENDAR'];
    return implode("\r\n", array_map('ics_fold', $lines)) . "\r\n";
}

/* ---------- CSV ---------- */
function csv_cell($v): string {
    $v = (string)$v;
    if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) $v = "'" . $v;   // geen formules in Excel
    return '"' . str_replace('"', '""', $v) . '"';
}

/* ---------- Mail ---------- */
function unsub_url(int $userId): string {
    $tok = q('SELECT unsub_token FROM users WHERE id=?', [$userId])->fetchColumn();
    if (!$tok) {
        q('UPDATE users SET unsub_token=? WHERE id=? AND unsub_token IS NULL', [bin2hex(random_bytes(16)), $userId]);
        $tok = q('SELECT unsub_token FROM users WHERE id=?', [$userId])->fetchColumn();
    }
    return cfg('app.url') . '/afmelden/' . $tok;
}
function queue_mail(?int $userId, string $email, string $subject, string $body, string $kind): void {
    if ($userId) $body .= "\n\n--\nDeze mail krijg je als lid van De Bende van Wange. Mailvoorkeuren aanpassen of afmelden:\n" . unsub_url($userId);
    q('INSERT INTO mail_queue(user_id,to_email,subject,body,kind) VALUES(?,?,?,?,?)', [$userId, $email, mb_substr($subject, 0, 200), $body, $kind]);
}
/** Mailt volgers van een onderwerp (behalve de schrijver) bij een nieuwe reactie. */
function queue_reply_mails(array $topic, int $authorId, string $authorName, int $postId): void {
    $rows = q('SELECT u.id,u.email,u.name FROM forum_follows f JOIN users u ON u.id=f.user_id WHERE f.topic_id=? AND u.id<>? AND u.mail_replies=1 AND u.blocked=0 AND u.verified=1', [$topic['id'], $authorId])->fetchAll();
    foreach ($rows as $r) if (forum_user_can((int)$r['id'], (int)$topic['category_id'], 'read')) queue_mail((int)$r['id'], $r['email'], 'Nieuwe reactie: ' . $topic['title'], "Hallo {$r['name']},\n\n$authorName reageerde op \"{$topic['title']}\".\nLees mee: " . cfg('app.url') . "/forum/t/{$topic['id']}#p$postId", 'reply');
}
/** Toestemming wordt vlak voor verzending opnieuw gecontroleerd. */
function consent_ok(array $row): bool {
    if ($row['kind'] === 'system' || !$row['user_id']) return true;
    $u = q('SELECT mail_replies,mail_pm,newsletter,blocked,verified FROM users WHERE id=?', [$row['user_id']])->fetch();
    if (!$u || $u['blocked'] || !$u['verified']) return false;
    return match ($row['kind']) { 'reply' => (bool)$u['mail_replies'], 'pm' => (bool)$u['mail_pm'], 'newsletter' => (bool)$u['newsletter'], default => true };
}
/** Verwerkt een batch uit de wachtrij. Geeft [verstuurd, mislukt, overgeslagen] terug. */
function process_mail_queue(int $limit = 50, ?callable $sender = null): array {
    $sender ??= 'send_mail';
    $n = [0, 0, 0];
    $rows = q("SELECT * FROM mail_queue WHERE status='wacht' OR (status='fout' AND attempts<3) ORDER BY id LIMIT " . max(1, min(500, $limit)))->fetchAll();
    foreach ($rows as $r) {
        // Claim de rij zodat een gelijktijdige cron hem niet dubbel verstuurt.
        if (!q('UPDATE mail_queue SET attempts=attempts+1 WHERE id=? AND attempts=?', [$r['id'], $r['attempts']])->rowCount()) continue;
        if (!consent_ok($r)) { q("UPDATE mail_queue SET status='overgeslagen' WHERE id=?", [$r['id']]); $n[2]++; continue; }
        $GLOBALS['last_mail_error'] = '';
        if ($sender($r['to_email'], $r['subject'], $r['body'])) { q("UPDATE mail_queue SET status='verstuurd',sent_at=NOW(),last_error='' WHERE id=?", [$r['id']]); $n[0]++; }
        else { q("UPDATE mail_queue SET status='fout',last_error=? WHERE id=?", [mb_substr((string)($GLOBALS['last_mail_error'] ?: 'onbekend'), 0, 255), $r['id']]); $n[1]++; }
    }
    q("DELETE FROM mail_queue WHERE status IN('verstuurd','overgeslagen') AND created_at < NOW() - INTERVAL 60 DAY");
    return $n;
}

/* ---------- Back-up ---------- */
function backup_sql(callable $out): void {
    $pdo = db();
    $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
    $out("-- Back-up De Bende van Wange, " . date('c') . "\n-- Terugzetten: phpMyAdmin > Importeren (bij voorkeur in een lege database).\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$t, $type]) {
        if ($type !== 'BASE TABLE') continue;
        $qt = '`' . str_replace('`', '``', $t) . '`';
        $out("DROP TABLE IF EXISTS $qt;\n" . $pdo->query("SHOW CREATE TABLE $qt")->fetch(PDO::FETCH_NUM)[1] . ";\n");
        $st = $pdo->query("SELECT * FROM $qt", PDO::FETCH_NUM);
        $batch = [];
        while ($row = $st->fetch()) {
            $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row)) . ')';
            if (count($batch) >= 200) { $out("INSERT INTO $qt VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; }
        }
        if ($batch) $out("INSERT INTO $qt VALUES\n" . implode(",\n", $batch) . ";\n");
        $out("\n");
    }
    $out("SET FOREIGN_KEY_CHECKS=1;\n");
    $pdo->exec('COMMIT');
}
function stream_backup(): never {
    @set_time_limit(0);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="bende-van-wange-' . date('Y-m-d-His') . '.sql"');
    header('Cache-Control: no-store');
    backup_sql(function (string $s) { echo $s; flush(); });
    exit;
}

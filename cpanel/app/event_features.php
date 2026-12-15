<?php
declare(strict_types=1);
/* Evenementpagina, inschrijven, agenda-export, annuleren en afmelden voor mails. */

if ($s0 === 'afmelden') {
    $u = $s1 !== '' ? q('SELECT id,name,mail_replies,mail_pm,newsletter FROM users WHERE unsub_token=?', [$s1])->fetch() : null;
    if (!$u) { flash('Deze afmeldlink is ongeldig.', 'err'); redirect(''); }
    if (is_post()) {
        csrf_check();
        if (isset($_POST['all'])) q('UPDATE users SET mail_replies=0,mail_pm=0,newsletter=0 WHERE id=?', [$u['id']]);
        else q('UPDATE users SET mail_replies=?,mail_pm=?,newsletter=? WHERE id=?', [isset($_POST['mail_replies']) ? 1 : 0, isset($_POST['mail_pm']) ? 1 : 0, isset($_POST['newsletter']) ? 1 : 0, $u['id']]);
        flash('Je mailvoorkeuren zijn opgeslagen.');
        redirect('afmelden/' . $s1);
    }
    view('unsubscribe', ['u' => $u], 'Mailvoorkeuren');
    return;
}

if ($s0 === 'inschrijving') {   // /inschrijving/annuleren/{token}
    $reg = ($s1 === 'annuleren' && $s2 !== '') ? q('SELECT r.*,e.title,e.slug,e.starts_at FROM event_registrations r JOIN events e ON e.id=r.event_id WHERE r.cancel_hash=?', [hash('sha256', $s2)])->fetch() : null;
    if (!$reg) { flash('Deze annuleerlink is ongeldig.', 'err'); redirect('events'); }
    if (is_post()) {
        csrf_check();
        q("UPDATE event_registrations SET status='geannuleerd' WHERE id=?", [$reg['id']]);
        flash('Je inschrijving voor ' . $reg['title'] . ' is geannuleerd.');
        redirect('events/' . $reg['slug']);
    }
    view('registration_cancel', compact('reg'), 'Inschrijving annuleren');
    return;
}

// Vanaf hier: /events/{slug}[/agenda.ics|/inschrijven|/uitschrijven]
if ($s2 === 'agenda.ics') {
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $ev['slug'] . '.ics"');
    echo event_ics($ev);
    exit;
}

$me = current_user();
$mine = $me ? (q("SELECT * FROM event_registrations WHERE event_id=? AND email=? AND status='ok'", [$ev['id'], mb_strtolower($me['email'])])->fetch() ?: null) : null;

if ($s2 === 'inschrijven') {
    if (!is_post()) redirect('events/' . $ev['slug']);
    csrf_check();
    $back = 'events/' . $ev['slug'] . '#inschrijven';
    if (input('website') !== '') redirect($back);   // honeypot
    $name = input('name', 100); $email = mb_strtolower($me ? $me['email'] : input('email', 190));
    $people = (int)($_POST['people'] ?? 1); $choice = input('choice', 100); $remarks = input('remarks', 1000);
    $existing = q('SELECT * FROM event_registrations WHERE event_id=? AND email=?', [$ev['id'], $email])->fetch() ?: null;
    if ($existing && $existing['status'] === 'ok' && !$me) {
        // Gasten overschrijven geen bestaande inschrijving; wijzigen gaat via de link in hun mail of na inloggen.
        flash('Dit e-mailadres is al ingeschreven. Annuleren kan via de link in je bevestigingsmail.', 'err');
        redirect($back);
    }
    $err = rate_limited('register_event', 10, 60) ? 'Te veel inschrijvingen. Probeer later opnieuw.'
        : reg_validate($ev, $name, $email, $people, $choice, ($existing && $existing['status'] === 'ok') ? (int)$existing['people'] : 0);
    if ($err) { flash($err, 'err'); redirect($back); }
    rate_hit('register_event');
    $raw = bin2hex(random_bytes(24)); $hash = hash('sha256', $raw);
    if ($existing) q("UPDATE event_registrations SET name=?,people=?,choice=?,remarks=?,status='ok',cancel_hash=?,user_id=COALESCE(user_id,?) WHERE id=?", [$name, $people, $choice, $remarks, $hash, $me['id'] ?? null, $existing['id']]);
    else q('INSERT INTO event_registrations(event_id,user_id,name,email,people,choice,remarks,cancel_hash) VALUES(?,?,?,?,?,?,?,?)', [$ev['id'], $me['id'] ?? null, $name, $email, $people, $choice, $remarks, $hash]);
    $base = cfg('app.url');
    send_mail($email, 'Inschrijving bevestigd: ' . $ev['title'],
        "Hallo $name,\n\nJe bent ingeschreven voor {$ev['title']} op " . fmt_date($ev['starts_at']) . ($ev['location'] ? " in {$ev['location']}" : '') . ".\n"
        . "Aantal personen: $people" . ($choice !== '' ? "\nKeuze: $choice" : '') . ($remarks !== '' ? "\nOpmerkingen: $remarks" : '')
        . "\n\nZet het in je agenda: $base/events/{$ev['slug']}/agenda.ics\nAnnuleren: $base/inschrijving/annuleren/$raw\n\nTot dan!\nDe Bende van Wange");
    flash($existing ? 'Je inschrijving is bijgewerkt. Je krijgt een bevestiging per mail.' : 'Je bent ingeschreven! Je krijgt een bevestiging per mail.');
    redirect($back);
}
if ($s2 === 'uitschrijven') {
    csrf_check();
    if ($mine) { q("UPDATE event_registrations SET status='geannuleerd' WHERE id=?", [$mine['id']]); flash('Je inschrijving is geannuleerd.'); }
    redirect('events/' . $ev['slug'] . '#inschrijven');
}
if ($s2 !== '') not_found();

$photos = q('SELECT * FROM event_photos WHERE event_id=? ORDER BY id', [$ev['id']])->fetchAll();
$taken = reg_taken((int)$ev['id']);
view('event', compact('ev', 'photos', 'taken', 'mine', 'me'), $ev['title']);

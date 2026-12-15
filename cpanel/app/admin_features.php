<?php
declare(strict_types=1);
/* Beheer v3: inschrijvingen, foto's, nieuwsbrief, mailwachtrij en back-up. Alleen voor beheerders. */
if (!has_role('admin')) { http_response_code(403); exit('Alleen voor beheerders.'); }

if ($s1 === 'events' && $s3 === 'inschrijvingen') {
    if (is_post()) {
        csrf_check();
        $st = input('status', 20) === 'ok' ? 'ok' : 'geannuleerd';
        q('UPDATE event_registrations SET status=? WHERE id=? AND event_id=?', [$st, (int)($_POST['id'] ?? 0), $ev['id']]);
        flash('Inschrijving bijgewerkt.');
        redirect('admin/events/' . $ev['id'] . '/inschrijvingen');
    }
    $regs = q('SELECT * FROM event_registrations WHERE event_id=? ORDER BY status, created_at', [$ev['id']])->fetchAll();
    if (isset($_GET['csv'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inschrijvingen-' . $ev['slug'] . '.csv"');
        echo "\xEF\xBB\xBF" . implode(';', array_map('csv_cell', ['Naam', 'E-mail', 'Personen', 'Keuze', 'Opmerkingen', 'Status', 'Ingeschreven op'])) . "\r\n";
        foreach ($regs as $r) echo implode(';', array_map('csv_cell', [$r['name'], $r['email'], $r['people'], $r['choice'], $r['remarks'], $r['status'], $r['created_at']])) . "\r\n";
        exit;
    }
    $totals = q("SELECT choice, SUM(people) n FROM event_registrations WHERE event_id=? AND status='ok' GROUP BY choice ORDER BY choice", [$ev['id']])->fetchAll();
    view('admin/registrations', compact('ev', 'regs', 'totals'), 'Inschrijvingen');
    return;
}

if ($s1 === 'events' && $s3 === 'fotos') {
    if (is_post()) {
        csrf_check();
        $a = input('a', 10);
        if ($a === 'delete') {
            $f = q('SELECT file FROM event_photos WHERE id=? AND event_id=?', [(int)($_POST['id'] ?? 0), $ev['id']])->fetchColumn();
            if ($f) { q('DELETE FROM event_photos WHERE id=?', [(int)$_POST['id']]); @unlink(PUBLIC_DIR . '/uploads/' . basename($f)); flash('Foto verwijderd.'); }
        } elseif ($a === 'caption') {
            q('UPDATE event_photos SET caption=? WHERE id=? AND event_id=?', [input('caption', 200), (int)($_POST['id'] ?? 0), $ev['id']]);
            flash('Bijschrift opgeslagen.');
        } else {
            $f = $_FILES['photos'] ?? null; $ok = 0; $errs = [];
            if ($f && is_array($f['name'])) {
                foreach ($f['name'] as $i => $_) {
                    if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                    if ($ok >= 30) { $errs[] = 'Maximaal 30 foto’s per keer; de rest is niet opgeslagen.'; break; }
                    try {
                        $file = save_forum_image(['tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]], 1600);
                        q('INSERT INTO event_photos(event_id,file) VALUES(?,?)', [$ev['id'], $file]); $ok++;
                    } catch (RuntimeException $e) { $errs[] = $e->getMessage(); }
                }
            }
            if ($ok) flash("$ok foto('s) toegevoegd.");
            foreach (array_unique($errs) as $m) flash($m, 'err');
            if (!$ok && !$errs) flash('Kies minstens één foto. Zijn de foto’s samen te groot? Upload dan in kleinere delen.', 'err');
        }
        redirect('admin/events/' . $ev['id'] . '/fotos');
    }
    $photos = q('SELECT * FROM event_photos WHERE event_id=? ORDER BY id', [$ev['id']])->fetchAll();
    view('admin/photos', compact('ev', 'photos'), "Foto's");
    return;
}

if ($s1 === 'nieuwsbrief') {
    $count = (int)q('SELECT COUNT(*) FROM users WHERE newsletter=1 AND verified=1 AND blocked=0')->fetchColumn();
    if (is_post()) {
        csrf_check();
        $subject = input('subject', 200); $body = input('body', 50000);
        if (mb_strlen($subject) < 3 || mb_strlen($body) < 10) { flash('Vul een onderwerp en tekst in.', 'err'); $_SESSION['nb_draft'] = compact('subject', 'body'); }
        elseif (isset($_POST['test'])) {
            $ok = send_mail($me['email'], '[TEST] ' . $subject, $body . "\n\n--\n(Testversie: alleen naar jou verstuurd.)");
            flash($ok ? 'Testversie verstuurd naar ' . $me['email'] . '.' : 'Testmail mislukt: ' . ($GLOBALS['last_mail_error'] ?? ''), $ok ? 'ok' : 'err');
            $_SESSION['nb_draft'] = compact('subject', 'body');
        } else {
            db()->beginTransaction();
            q('INSERT INTO newsletters(subject,body,created_by,recipients) VALUES(?,?,?,?)', [$subject, $body, $me['id'], $count]);
            foreach (q('SELECT id,email,name FROM users WHERE newsletter=1 AND verified=1 AND blocked=0')->fetchAll() as $r)
                queue_mail((int)$r['id'], $r['email'], $subject, "Hallo {$r['name']},\n\n" . $body, 'newsletter');
            db()->commit();
            unset($_SESSION['nb_draft']);
            flash("Nieuwsbrief klaargezet voor $count leden. Hij wordt in delen verstuurd via de mailwachtrij.");
            redirect('admin/mailwachtrij');
        }
        redirect('admin/nieuwsbrief');
    }
    $draft = $_SESSION['nb_draft'] ?? ['subject' => '', 'body' => ''];
    $sent = q('SELECT n.*,u.name author FROM newsletters n LEFT JOIN users u ON u.id=n.created_by ORDER BY n.id DESC LIMIT 20')->fetchAll();
    view('admin/newsletter', compact('count', 'draft', 'sent'), 'Nieuwsbrief');
    return;
}

if ($s1 === 'mailwachtrij') {
    if (is_post()) {
        csrf_check();
        if (input('a', 10) === 'retry') { q("UPDATE mail_queue SET status='wacht',attempts=0 WHERE status='fout'"); flash('Mislukte mails opnieuw in de wachtrij gezet.'); }
        else { [$s, $f, $k] = process_mail_queue(40); flash("Batch verwerkt: $s verstuurd, $f mislukt, $k overgeslagen (afgemeld)."); }
        redirect('admin/mailwachtrij');
    }
    $stats = q('SELECT status, COUNT(*) n FROM mail_queue GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    $errors = q("SELECT subject,kind,last_error,created_at FROM mail_queue WHERE status='fout' ORDER BY id DESC LIMIT 20")->fetchAll();
    view('admin/queue', compact('stats', 'errors'), 'Mailwachtrij');
    return;
}

if ($s1 === 'backup') {
    if (is_post()) { csrf_check(); stream_backup(); }
    view('admin/backup', [], 'Back-up');
    return;
}
not_found();

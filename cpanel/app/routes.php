<?php
declare(strict_types=1);

$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/', '/');
$seg = $path === '' ? [] : explode('/', $path);
$s0 = $seg[0] ?? ''; $s1 = $seg[1] ?? ''; $s2 = $seg[2] ?? ''; $s3 = $seg[3] ?? '';

switch ($s0) {
case '':
    $events = q('SELECT * FROM events WHERE published=1 AND COALESCE(ends_at,starts_at) >= NOW() ORDER BY starts_at LIMIT 3')->fetchAll();
    $topics = q('SELECT t.id,t.title,t.last_post_at,c.name cat FROM forum_topics t JOIN forum_categories c ON c.id=t.category_id WHERE t.hidden=0 AND t.category_id'.forum_in('read').' ORDER BY t.last_post_at DESC LIMIT 5')->fetchAll();
    view('home', compact('events', 'topics'));
    break;

case 'over-ons':
    view('about', [], 'Over ons');
    break;

case 'events':
    if ($s1 !== '') {
        $ev = q('SELECT * FROM events WHERE slug=? AND published=1', [$s1])->fetch();
        if (!$ev) not_found();
        require __DIR__ . '/event_features.php';
    } else {
        $upcoming = q('SELECT * FROM events WHERE published=1 AND COALESCE(ends_at,starts_at) >= NOW() ORDER BY starts_at')->fetchAll();
        $past = q('SELECT * FROM events WHERE published=1 AND COALESCE(ends_at,starts_at) < NOW() ORDER BY starts_at DESC LIMIT 24')->fetchAll();
        view('events', compact('upcoming', 'past'), 'Evenementen');
    }
    break;

case 'inschrijving':
case 'afmelden':
    require __DIR__ . '/event_features.php';
    break;

case 'contact':
    $sent = false;
    if (is_post()) {
        csrf_check();
        $name = input('name', 100); $email = input('email', 190); $msg = input('message', 5000);
        if (input('website') !== '') { $sent = true; }                       // honeypot
        elseif (rate_limited('contact', 5, 60)) flash('Te veel berichten. Probeer later opnieuw.', 'err');
        elseif (!turnstile_verify('contact')) flash('De spamcontrole is niet gelukt. Probeer opnieuw.', 'err');
        elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 5) flash('Vul alle velden correct in.', 'err');
        else {
            rate_hit('contact');
            $ok = send_mail(cfg('app.contact_to'), 'Contactformulier: ' . $name, "Van: $name <$email>\n\n$msg", $email);
            $ok ? $sent = true : flash('Versturen mislukt. Probeer later opnieuw.', 'err');
        }
    }
    view('contact', compact('sent'), 'Contact');
    break;

/* ---------------- Accounts ---------------- */
case 'registreren':
    if (is_post()) {
        csrf_check();
        $name = input('name', 100); $email = mb_strtolower(input('email', 190)); $pw = (string)($_POST['password'] ?? '');
        if (rate_limited('register', 5, 60)) flash('Te veel pogingen. Probeer later opnieuw.', 'err');
        elseif (!turnstile_verify('register')) flash('De spamcontrole is niet gelukt. Probeer opnieuw.', 'err');
        elseif (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Vul een geldige naam en e-mail in.', 'err');
        elseif (strlen($pw) < 8) flash('Wachtwoord moet minstens 8 tekens hebben.', 'err');
        elseif (q('SELECT 1 FROM users WHERE email=?', [$email])->fetch()) flash('Er bestaat al een account met dit e-mailadres.', 'err');
        else {
            rate_hit('register');
            q('INSERT INTO users (email,name,password_hash) VALUES (?,?,?)', [$email, $name, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int)db()->lastInsertId();
            $tok = make_token('email_verifications', $uid, 48);
            send_mail($email, 'Bevestig je account', "Hallo $name,\n\nBevestig je account via deze link:\n" . cfg('app.url') . "/bevestigen/$tok\n\nTot binnenkort!\nDe Bende van Wange");
            flash('Bijna klaar! Check je mailbox om je account te bevestigen.');
            redirect('login');
        }
    }
    view('auth/register', [], 'Registreren');
    break;

case 'bevestigen':
    $uid = use_token('email_verifications', $s1);
    if ($uid) { q('UPDATE users SET verified=1 WHERE id=?', [$uid]); flash('Je account is bevestigd. Je kan nu inloggen.'); }
    else flash('Deze link is ongeldig of verlopen.', 'err');
    redirect('login');

case 'login':
    if (is_post()) {
        csrf_check();
        $email = mb_strtolower(input('email', 190)); $pw = (string)($_POST['password'] ?? '');
        if (rate_limited('login', 8, 15)) flash('Te veel pogingen. Wacht 15 minuten.', 'err');
        elseif (!turnstile_verify('login')) flash('De spamcontrole is niet gelukt. Probeer opnieuw.', 'err');
        else {
            $u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
            if (!$u || !password_verify($pw, $u['password_hash'])) { rate_hit('login'); flash('E-mail of wachtwoord klopt niet.', 'err'); }
            elseif ($u['blocked']) flash('Dit account is geblokkeerd.', 'err');
            elseif (!$u['verified']) flash('Bevestig eerst je e-mailadres via de link in je mailbox.', 'err');
            else {
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
                login_user((int)$u['id']);
                $next = (string)($_GET['next'] ?? '');
                redirect(preg_match('#^/[^/\\\\]#', $next) ? $next : '');
            }
        }
    }
    view('auth/login', [], 'Inloggen');
    break;

case 'logout':
    csrf_check();
    session_destroy();
    redirect('');

case 'wachtwoord-vergeten':
    if (is_post()) {
        csrf_check();
        $email = mb_strtolower(input('email', 190));
        if (!turnstile_verify('reset')) { flash('De spamcontrole is niet gelukt. Probeer opnieuw.', 'err'); redirect('wachtwoord-vergeten'); }
        if (!rate_limited('reset', 5, 60)) {
            rate_hit('reset');
            $u = q('SELECT id,name FROM users WHERE email=?', [$email])->fetch();
            if ($u) {
                $tok = make_token('password_resets', (int)$u['id'], 2);
                send_mail($email, 'Nieuw wachtwoord instellen', "Hallo {$u['name']},\n\nStel een nieuw wachtwoord in via:\n" . cfg('app.url') . "/wachtwoord-reset/$tok\n\nDeze link is 2 uur geldig. Heb je dit niet gevraagd? Negeer deze mail.");
            }
        }
        flash('Als dit adres bij ons gekend is, krijg je een mail met een link.');
        redirect('login');
    }
    view('auth/forgot', [], 'Wachtwoord vergeten');
    break;

case 'wachtwoord-reset':
    if (is_post()) {
        csrf_check();
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) < 8) { flash('Wachtwoord moet minstens 8 tekens hebben.', 'err'); }
        else {
            $uid = use_token('password_resets', $s1);
            if ($uid) { q('UPDATE users SET password_hash=?, verified=1 WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $uid]); flash('Wachtwoord aangepast. Je kan nu inloggen.'); }
            else flash('Deze link is ongeldig of verlopen.', 'err');
            redirect('login');
        }
    }
    view('auth/reset', ['token' => $s1], 'Nieuw wachtwoord');
    break;

/* ---------------- Forum ---------------- */
case 'profiel':
case 'meldingen':
case 'berichten':
    if ($s0 === 'berichten' && $s1 === '' && !empty($_GET['recipient'])) { require_login(); redirect('berichten/' . (int)$_GET['recipient']); }
    require __DIR__ . '/members.php';
    break;

case 'forum':
    require __DIR__ . '/forum.php';
    break;

/* ---------------- Admin ---------------- */
case 'admin':
    require __DIR__ . '/admin.php';
    break;

default:
    not_found();
}

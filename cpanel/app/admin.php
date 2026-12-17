<?php
declare(strict_types=1);
$me = require_role('moderator');
$isAdmin = has_role('admin');
$need = function () use ($isAdmin) { if (!$isAdmin) { http_response_code(403); exit('Alleen voor beheerders.'); } };

switch ($s1) {
case '':
    $stats = [
        'events' => q('SELECT COUNT(*) FROM events WHERE starts_at >= NOW()')->fetchColumn(),
        'users'  => q('SELECT COUNT(*) FROM users')->fetchColumn(),
        'topics' => q('SELECT COUNT(*) FROM forum_topics')->fetchColumn(),
        'posts'  => q('SELECT COUNT(*) FROM forum_posts WHERE created_at > NOW() - INTERVAL 7 DAY')->fetchColumn(),
    ];
    view('admin/dashboard', compact('stats', 'isAdmin'), 'Beheer');
    break;

case 'events':
    $need();
    if ($s2 === '') {
        $events = q('SELECT * FROM events ORDER BY starts_at DESC')->fetchAll();
        view('admin/events', compact('events'), 'Evenementen beheren');
        break;
    }
    if ($s2 !== 'nieuw' && ctype_digit($s2) && in_array($s3, ['inschrijvingen', 'fotos'], true)) {
        $ev = q('SELECT * FROM events WHERE id=?', [(int)$s2])->fetch() ?: not_found();
        require __DIR__ . '/admin_features.php';
        break;
    }
    if ($s2 === 'verwijder' && is_post()) {
        csrf_check();
        $img = q('SELECT image FROM events WHERE id=?', [(int)$_POST['id']])->fetchColumn();
        foreach (q('SELECT file FROM event_photos WHERE event_id=?', [(int)$_POST['id']])->fetchAll(PDO::FETCH_COLUMN) as $f) @unlink(PUBLIC_DIR . '/uploads/' . basename($f));
        q('DELETE FROM events WHERE id=?', [(int)$_POST['id']]);
        if ($img) @unlink(PUBLIC_DIR . '/uploads/' . basename($img));
        flash('Evenement verwijderd.');
        redirect('admin/events');
    }
    $ev = $s2 === 'nieuw' ? ['id' => 0, 'title' => '', 'starts_at' => date('Y-m-d 19:00'), 'ends_at' => null, 'location' => 'Wange', 'summary' => '', 'body' => '', 'image' => null, 'published' => 1, 'registration_open' => 0, 'capacity' => null, 'reg_choices' => '']
        : (q('SELECT * FROM events WHERE id=?', [(int)$s2])->fetch() ?: not_found());
    if (is_post()) {
        csrf_check();
        $d = ['title' => input('title', 200), 'starts_at' => input('starts_at', 20), 'ends_at' => input('ends_at', 20) ?: null,
              'location' => input('location', 200), 'summary' => input('summary', 500), 'body' => input('body', 50000), 'published' => isset($_POST['published']) ? 1 : 0,
              'registration_open' => isset($_POST['registration_open']) ? 1 : 0, 'capacity' => ((int)($_POST['capacity'] ?? 0)) ?: null,
              'reg_choices' => implode("\n", array_slice(array_unique(array_filter(array_map(fn($v) => mb_substr(trim($v), 0, 100), explode("\n", input('reg_choices', 2000))))), 0, 10))];
        $ev = array_merge($ev, $d);
        try {
            if ($d['title'] === '' || !strtotime($d['starts_at'])) throw new RuntimeException('Titel en startdatum zijn verplicht.');
            $d['starts_at'] = date('Y-m-d H:i:s', strtotime($d['starts_at']));
            if ($d['ends_at']) $d['ends_at'] = date('Y-m-d H:i:s', strtotime($d['ends_at']));
            $img = handle_upload('image');
            if ($img) { if ($ev['image']) @unlink(PUBLIC_DIR . '/uploads/' . basename($ev['image'])); $d['image'] = $img; }
            elseif (isset($_POST['remove_image']) && $ev['image']) { @unlink(PUBLIC_DIR . '/uploads/' . basename($ev['image'])); $d['image'] = null; }
            if ($ev['id']) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($d)));
                q("UPDATE events SET $set WHERE id=?", [...array_values($d), $ev['id']]);
            } else {
                $base = slugify($d['title']) . '-' . date('Y', strtotime($d['starts_at'])); $slug = $base; $i = 2;
                while (q('SELECT 1 FROM events WHERE slug=?', [$slug])->fetch()) $slug = $base . '-' . $i++;
                $d['slug'] = $slug;
                q('INSERT INTO events (' . implode(',', array_keys($d)) . ') VALUES (' . rtrim(str_repeat('?,', count($d)), ',') . ')', array_values($d));
            }
            flash('Evenement opgeslagen.');
            redirect('admin/events');
        } catch (RuntimeException $ex) { flash($ex->getMessage(), 'err'); }
    }
    view('admin/event_form', compact('ev'), $ev['id'] ? 'Evenement bewerken' : 'Nieuw evenement');
    break;

case 'forum':
    if (is_post()) {
        csrf_check(); $need();
        $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0); $back = 'admin/forum';
        try {
            if ($a === 'section_add' && input('name') !== '') q('INSERT INTO forum_sections (name,sort_order) VALUES (?,?)', [input('name', 120), (int)($_POST['sort_order'] ?? 0)]);
            if ($a === 'section_save') q('UPDATE forum_sections SET name=?,sort_order=? WHERE id=?', [input('name', 120), (int)($_POST['sort_order'] ?? 0), $id]);
            if ($a === 'section_delete') {
                if (q('SELECT 1 FROM forum_categories WHERE section_id=?', [$id])->fetchColumn()) throw new RuntimeException('Verplaats eerst de categorieën uit deze sectie.');
                q('DELETE FROM forum_sections WHERE id=?', [$id]);
            }
            if ($a === 'cat_save') {
                $name = input('name', 120); if ($name === '') throw new RuntimeException('Geef de categorie een naam.');
                $parent = (int)($_POST['parent_id'] ?? 0) ?: null; $section = (int)($_POST['section_id'] ?? 0) ?: null;
                if ($parent) {
                    $pr = q('SELECT id,parent_id,section_id FROM forum_categories WHERE id=?', [$parent])->fetch();
                    if (!$pr || $pr['parent_id'] || $parent === $id) throw new RuntimeException('Kies een hoofdcategorie als bovenliggende categorie.');
                    if ($id && q('SELECT 1 FROM forum_categories WHERE parent_id=?', [$id])->fetchColumn()) throw new RuntimeException('Deze categorie heeft zelf subcategorieën en kan geen subcategorie worden.');
                    $section = $pr['section_id'];
                }
                if ($section && !q('SELECT 1 FROM forum_sections WHERE id=?', [$section])->fetchColumn()) $section = null;
                $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($_POST['color'] ?? '')) ? strtolower($_POST['color']) : '#2f5d46';
                $icon = input('icon', 16) ?: '💬';
                $vals = [$name, input('description', 300), (int)($_POST['sort_order'] ?? 0), $section, $parent, $icon, $color, max(0, min(10, (int)($_POST['show_latest'] ?? 3))), $parent && isset($_POST['inherit']) ? 1 : 0];
                db()->beginTransaction();
                if ($id) q('UPDATE forum_categories SET name=?,description=?,sort_order=?,section_id=?,parent_id=?,icon=?,color=?,show_latest=?,inherit_permissions=? WHERE id=?', array_merge($vals, [$id]));
                else { q('INSERT INTO forum_categories (name,description,sort_order,section_id,parent_id,icon,color,show_latest,inherit_permissions) VALUES (?,?,?,?,?,?,?,?,?)', $vals); $id = (int)db()->lastInsertId(); }
                if ($id) q('UPDATE forum_categories SET section_id=? WHERE parent_id=?', [$section, $id]);
                forum_save_permissions($id, (array)($_POST['perm'] ?? []));
                db()->commit();
                $back = 'admin/forum?cat=' . $id;
            }
            if ($a === 'cat_delete') {
                if (q('SELECT 1 FROM forum_categories WHERE parent_id=?', [$id])->fetchColumn()) throw new RuntimeException('Verplaats of verwijder eerst de subcategorieën.');
                $n = (int)q('SELECT COUNT(*) FROM forum_topics WHERE category_id=?', [$id])->fetchColumn();
                $to = (int)($_POST['move_to'] ?? 0);
                if ($n && ($to === $id || !q('SELECT 1 FROM forum_categories WHERE id=?', [$to])->fetchColumn())) throw new RuntimeException("Deze categorie bevat $n onderwerpen. Kies naar welke categorie ze verhuizen.");
                db()->beginTransaction();
                if ($n) q('UPDATE forum_topics SET category_id=? WHERE category_id=?', [$to, $id]);
                q('DELETE FROM forum_categories WHERE id=?', [$id]);
                db()->commit();
            }
            flash('Opgeslagen.');
        } catch (RuntimeException $ex) { if (db()->inTransaction()) db()->rollBack(); flash($ex->getMessage(), 'err'); if ($id && $a === 'cat_save') $back = 'admin/forum?cat=' . $id; }
        redirect($back);
    }
    $sections = q('SELECT s.*,(SELECT COUNT(*) FROM forum_categories c WHERE c.section_id=s.id) cats FROM forum_sections s ORDER BY sort_order,name')->fetchAll();
    $cats = q('SELECT c.*,s.name section_name,(SELECT COUNT(*) FROM forum_topics t WHERE t.category_id=c.id) topics FROM forum_categories c LEFT JOIN forum_sections s ON s.id=c.section_id ORDER BY COALESCE(s.sort_order,999999),COALESCE(c.parent_id,c.id),c.parent_id IS NOT NULL,c.sort_order,c.name')->fetchAll();
    $edit = null; $perms = FORUM_DEFAULT_PERMS;
    if (isset($_GET['cat'])) {
        $edit = (int)$_GET['cat'] ? q('SELECT * FROM forum_categories WHERE id=?', [(int)$_GET['cat']])->fetch() : null;
        $edit = $edit ?: ['id' => 0, 'name' => '', 'description' => '', 'sort_order' => 0, 'section_id' => $sections[0]['id'] ?? null, 'parent_id' => null, 'icon' => '💬', 'color' => '#2f5d46', 'show_latest' => 3, 'inherit_permissions' => 1, 'topics' => 0];
        if ($edit['id']) foreach (q('SELECT * FROM forum_category_permissions WHERE category_id=?', [$edit['id']])->fetchAll() as $r)
            foreach (FORUM_ACTIONS as $k => $_) $perms[$r['gkey']][$k] = (int)$r['can_' . $k];
    }
    $recent = q('SELECT p.id,p.body,p.hidden,p.created_at,p.topic_id,t.title,u.name author FROM forum_posts p JOIN forum_topics t ON t.id=p.topic_id JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 30')->fetchAll();
    view('admin/forum', compact('sections', 'cats', 'edit', 'perms', 'recent', 'isAdmin'), 'Forum beheren');
    break;

case 'gebruikers':
    if (is_post()) {
        csrf_check();
        $uid = (int)$_POST['id']; $a = $_POST['a'] ?? '';
        if ($uid === (int)$me['id']) { flash('Je kan je eigen account hier niet aanpassen.', 'err'); redirect('admin/gebruikers'); }
        if ($a === 'block') q('UPDATE users SET blocked=1-blocked WHERE id=?', [$uid]);
        if ($a === 'verify') { $need(); q('UPDATE users SET verified=1 WHERE id=?', [$uid]); }
        if ($a === 'role') {
            $need();
            q('DELETE FROM user_roles WHERE user_id=?', [$uid]);
            $r = $_POST['role'] ?? '';
            if (in_array($r, ['admin', 'moderator'], true)) q('INSERT INTO user_roles (user_id,role) VALUES (?,?)', [$uid, $r]);
        }
        if ($a === 'delete') { $need(); q('DELETE FROM users WHERE id=?', [$uid]); }
        if ($a === 'groups') {
            $need();
            q("DELETE ug FROM user_groups ug JOIN member_groups g ON g.gkey=ug.gkey WHERE ug.user_id=? AND g.assignable=1", [$uid]);
            foreach (q('SELECT gkey FROM member_groups WHERE assignable=1')->fetchAll(PDO::FETCH_COLUMN) as $g)
                if (!empty($_POST['groups'][$g])) q('INSERT IGNORE INTO user_groups (user_id,gkey) VALUES (?,?)', [$uid, $g]);
        }
        flash('Gebruiker aangepast.');
        redirect('admin/gebruikers');
    }
    $groupFilter = (string)($_GET['groep'] ?? '');
    $assignable = q('SELECT * FROM member_groups WHERE assignable=1 ORDER BY sort_order')->fetchAll();
    if (!in_array($groupFilter, array_column($assignable, 'gkey'), true)) $groupFilter = '';
    $users = q("SELECT u.*, (SELECT GROUP_CONCAT(role) FROM user_roles r WHERE r.user_id=u.id) roles, (SELECT GROUP_CONCAT(gkey) FROM user_groups g WHERE g.user_id=u.id) member_groups FROM users u"
        . ($groupFilter !== '' ? ' WHERE EXISTS(SELECT 1 FROM user_groups g WHERE g.user_id=u.id AND g.gkey=?)' : '') . " ORDER BY u.created_at DESC", $groupFilter !== '' ? [$groupFilter] : [])->fetchAll();
    view('admin/users', compact('users', 'isAdmin', 'me', 'assignable', 'groupFilter'), 'Gebruikers');
    break;

case 'nieuwsbrief':
case 'mailwachtrij':
case 'backup':
    $need();
    require __DIR__ . '/admin_features.php';
    break;

case 'update':
    $need();
    require __DIR__ . '/admin_update.php';
    break;

case 'instellingen':
    $need();
    if (is_post()) {
        csrf_check();
        if (input('action', 40) === 'turnstile') {
            try { turnstile_save($_POST); flash('Turnstile-instellingen opgeslagen.'); }
            catch (RuntimeException $e) { flash($e->getMessage(), 'err'); }
            redirect('admin/instellingen');
        }
        $to = input('to', 190);
        if (filter_var($to, FILTER_VALIDATE_EMAIL) && send_mail($to, 'Testmail De Bende van Wange', "De SMTP-instellingen werken!"))
            flash('Testmail verstuurd naar ' . $to . '.');
        else flash('Testmail mislukt: ' . ($GLOBALS['last_mail_error'] ?? 'ongeldig adres'), 'err');
        redirect('admin/instellingen');
    }
    view('admin/settings', [], 'Instellingen');
    break;

default:
    not_found();
}

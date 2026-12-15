<?php
declare(strict_types=1);

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function q(string $sql, array $p = []): PDOStatement { $st = db()->prepare($sql); $st->execute($p); return $st; }
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function input(string $k, int $max = 10000): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }

function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!is_post() || !hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) { http_response_code(419); exit('Ongeldige sessie. Ga terug en probeer opnieuw.'); }
}

/* ---------- Auth ---------- */
function current_user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = q('SELECT id,email,name,verified,blocked,avatar,bio FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null;
            if ($u && ($u['blocked'] || !$u['verified'])) { $u = null; unset($_SESSION['uid']); }
            if ($u) $u['roles'] = q('SELECT role FROM user_roles WHERE user_id=?', [$u['id']])->fetchAll(PDO::FETCH_COLUMN);
        }
    }
    return $u;
}
function has_role(string $role): bool { $u = current_user(); return $u && (in_array($role, $u['roles'], true) || in_array('admin', $u['roles'], true)); }
function require_login(): array { $u = current_user(); if (!$u) { flash('Log eerst in.', 'err'); redirect('login?next=' . urlencode($_SERVER['REQUEST_URI'])); } return $u; }
function require_role(string $role): array { $u = require_login(); if (!has_role($role)) { http_response_code(403); exit('Geen toegang.'); } return $u; }
function login_user(int $id): void { session_regenerate_id(true); $_SESSION['uid'] = $id; }

/* ---------- Rate limit ---------- */
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 45); }
function rate_limited(string $action, int $max, int $minutes): bool {
    q('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
    $n = (int)q('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND action=? AND created_at > NOW() - INTERVAL ' . (int)$minutes . ' MINUTE', [client_ip(), $action])->fetchColumn();
    return $n >= $max;
}
function rate_hit(string $action): void { q('INSERT INTO login_attempts (ip,action) VALUES (?,?)', [client_ip(), $action]); }

/* ---------- Tokens ---------- */
function make_token(string $table, int $userId, int $hours): string {
    $raw = bin2hex(random_bytes(32));
    q("DELETE FROM $table WHERE user_id=?", [$userId]);
    q("INSERT INTO $table (token_hash,user_id,expires_at) VALUES (?,?,NOW() + INTERVAL $hours HOUR)", [hash('sha256', $raw), $userId]);
    return $raw;
}
function use_token(string $table, string $raw): ?int {
    $h = hash('sha256', $raw);
    $id = q("SELECT user_id FROM $table WHERE token_hash=? AND expires_at > NOW()", [$h])->fetchColumn();
    q("DELETE FROM $table WHERE token_hash=?", [$h]);
    return $id ? (int)$id : null;
}

/* ---------- Misc ---------- */
function slugify(string $s): string {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s ?: 'event';
}
function fmt_date(string $dt, bool $time = true): string {
    $d = new DateTime($dt);
    $days = ['zondag','maandag','dinsdag','woensdag','donderdag','vrijdag','zaterdag'];
    $months = ['januari','februari','maart','april','mei','juni','juli','augustus','september','oktober','november','december'];
    $s = $days[(int)$d->format('w')] . ' ' . $d->format('j') . ' ' . $months[(int)$d->format('n') - 1] . ' ' . $d->format('Y');
    return $time ? $s . ' om ' . $d->format('H:i') : $s;
}
function nl2p(string $text): string { return nl2br(e($text)); }

function view(string $name, array $data = [], string $title = ''): void {
    extract($data);
    ob_start(); require __DIR__ . '/views/' . $name . '.php'; $content = ob_get_clean();
    require __DIR__ . '/views/layout.php';
}
function not_found(): never { http_response_code(404); view('404', [], 'Niet gevonden'); exit; }

function handle_upload(string $field): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) throw new RuntimeException('Upload mislukt of groter dan 5 MB.');
    $info = @getimagesize($f['tmp_name']);
    $ext = match ($info['mime'] ?? '') { 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', default => null };
    if (!$ext) throw new RuntimeException('Alleen JPG, PNG, WEBP of GIF toegestaan.');
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], PUBLIC_DIR . '/uploads/' . $name)) throw new RuntimeException('Kon bestand niet opslaan.');
    return $name;
}

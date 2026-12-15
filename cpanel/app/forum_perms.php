<?php
declare(strict_types=1);
/* Forum v4: ledengroepen en rechten per categorie. */

const FORUM_ACTIONS = ['view' => 'Zien', 'read' => 'Lezen', 'start' => 'Onderwerp starten', 'reply' => 'Reageren', 'upload' => "Foto's"];
const FORUM_DEFAULT_PERMS = [
    'gast' => ['view' => 1, 'read' => 1, 'start' => 0, 'reply' => 0, 'upload' => 0],
    'lid'  => ['view' => 1, 'read' => 1, 'start' => 1, 'reply' => 1, 'upload' => 1],
    'kern' => ['view' => 1, 'read' => 1, 'start' => 1, 'reply' => 1, 'upload' => 1],
    'dbvw' => ['view' => 1, 'read' => 1, 'start' => 1, 'reply' => 1, 'upload' => 1],
];

function member_groups(): array {
    static $g = null;
    return $g ??= q('SELECT * FROM member_groups ORDER BY sort_order')->fetchAll();
}

/** Groepen van een gebruiker: gast zonder account, anders lid + toegekende groepen. */
function user_group_keys(?int $userId): array {
    if (!$userId) return ['gast'];
    return array_merge(['lid'], q('SELECT gkey FROM user_groups WHERE user_id=?', [$userId])->fetchAll(PDO::FETCH_COLUMN));
}

/** Rechtentabel per categorie, na overerving: [cat_id => [gkey => [action => 0/1]]]. */
function forum_perm_table(): array {
    static $t = null;
    if ($t !== null) return $t;
    $cats = q('SELECT id,parent_id,inherit_permissions FROM forum_categories')->fetchAll();
    $raw = [];
    foreach (q('SELECT * FROM forum_category_permissions')->fetchAll() as $r)
        foreach (FORUM_ACTIONS as $a => $_) $raw[(int)$r['category_id']][$r['gkey']][$a] = (int)$r['can_' . $a];
    $t = [];
    foreach ($cats as $c) {
        $src = ($c['parent_id'] && $c['inherit_permissions']) ? (int)$c['parent_id'] : (int)$c['id'];
        $t[(int)$c['id']] = $raw[$src] ?? [];
    }
    return $t;
}

function forum_user_can(?int $userId, int $catId, string $action, ?array $groups = null, ?bool $isMod = null): bool {
    $table = forum_perm_table();
    if (!isset($table[$catId])) return false;
    if ($isMod ?? ($userId && (bool)q("SELECT 1 FROM user_roles WHERE user_id=? AND role IN('admin','moderator')", [$userId])->fetchColumn())) return true;
    $groups ??= user_group_keys($userId);
    foreach ($groups as $g) {
        $p = $table[$catId][$g] ?? [];
        // Lezen of schrijven vraagt altijd dat je de categorie ook mag zien.
        if (!empty($p[$action]) && ($action === 'view' || (!empty($p['view']) && ($action === 'read' || !empty($p['read']))))) return true;
    }
    return false;
}

/** Rechten van de huidige bezoeker. */
function forum_can(int $catId, string $action): bool {
    static $ctx = null;
    $u = current_user();
    $ctx ??= [$u ? (int)$u['id'] : null, user_group_keys($u ? (int)$u['id'] : null), has_role('moderator')];
    return forum_user_can($ctx[0], $catId, $action, $ctx[1], $ctx[2]);
}

/** Id's van categorieën waarvoor de huidige bezoeker $action mag. */
function forum_allowed_ids(string $action = 'read'): array {
    return array_values(array_filter(array_keys(forum_perm_table()), fn($id) => forum_can($id, $action)));
}

/** Veilig SQL-fragment "IN (…)" met enkel gehele getallen. */
function forum_in(string $action = 'read'): string {
    $ids = forum_allowed_ids($action);
    return ' IN (' . ($ids ? implode(',', array_map('intval', $ids)) : '0') . ')';
}

function forum_save_permissions(int $catId, array $post): void {
    foreach (member_groups() as $g) {
        $k = $g['gkey']; $v = [];
        foreach (FORUM_ACTIONS as $a => $_) $v[] = empty($post[$k][$a]) ? 0 : 1;
        if ($k === 'gast') { $v[2] = $v[3] = $v[4] = 0; } // gasten kunnen niet schrijven
        q('INSERT INTO forum_category_permissions (category_id,gkey,can_view,can_read,can_start,can_reply,can_upload) VALUES (?,?,?,?,?,?,?)
           ON DUPLICATE KEY UPDATE can_view=VALUES(can_view),can_read=VALUES(can_read),can_start=VALUES(can_start),can_reply=VALUES(can_reply),can_upload=VALUES(can_upload)',
          array_merge([$catId, $k], $v));
    }
}

function group_badges(?string $csv): string {
    if (!$csv) return '';
    $names = array_column(member_groups(), 'name', 'gkey'); $out = '';
    foreach (explode(',', $csv) as $k) if (isset($names[$k])) $out .= ' <span class="badge badge-group">' . e($names[$k]) . '</span>';
    return $out;
}

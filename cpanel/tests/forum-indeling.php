<?php
declare(strict_types=1);
/* Local MySQL regression tests. Use an empty, disposable BVW_FORUM_TEST_DB_NAME. */
if (!getenv('BVW_FORUM_TEST_DB_NAME')) { echo "skip forumindeling: geen aparte testdatabase ingesteld\n"; exit(0); }
$phase = $argv[1] ?? '';
if (!in_array($phase, ['fresh', 'upgrade'], true)) {
    foreach (['fresh','upgrade'] as $p) {
        passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__FILE__).' '.$p, $exit);
        if ($exit !== 0) exit($exit);
    }
    exit(0);
}
$root = dirname(__DIR__);
require $root.'/app/updater.php';
$db = new PDO('mysql:host='.(getenv('BVW_TEST_DB_HOST') ?: '127.0.0.1').';port='.(getenv('BVW_TEST_DB_PORT') ?: '3306').';dbname='.getenv('BVW_FORUM_TEST_DB_NAME').';charset=utf8mb4', getenv('BVW_TEST_DB_USER') ?: 'root', getenv('BVW_TEST_DB_PASS') ?: '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
function q(string $sql, array $args=[]): PDOStatement { global $db; $s=$db->prepare($sql); $s->execute($args); return $s; }
function check(bool $ok, string $name): void { if (!$ok) throw new RuntimeException($name); echo "ok $name\n"; }
function sql(string $text): void { global $db; $f=fopen('php://temp','w+'); fwrite($f,$text); rewind($f); foreach (BvwUpdater::sqlStatements($f) as $s) $db->exec($s); fclose($f); }
$db->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) $db->exec('DROP TABLE `'.str_replace('`','``',$t).'`');
$db->exec('SET FOREIGN_KEY_CHECKS=1');
$schema=file_get_contents($root.'/schema.sql');
if ($phase==='upgrade') {
    $schema=substr($schema,0,strpos($schema,'-- Forumindeling v5.3.0'));
    $schema.="INSERT INTO forum_sections (id,name,sort_order) VALUES (1,'Algemeen',1),(8,'Eigen sectie',8);\n";
    $schema.="INSERT INTO forum_categories (id,name,description,section_id) VALUES (1,'Algemeen','Babbelen over alles wat Wange aangaat',1),(2,'Evenementen','Vragen en ideeën over onze activiteiten',1),(3,'Zoekertjes & hulp','Een helpende hand vragen of aanbieden',1),(8,'Financiën & Rekeningen','Eigen categorie',8);\n";
    $schema.="INSERT INTO forum_category_permissions SELECT c.id,g.gkey,1,1,IF(g.gkey='gast',0,1),IF(g.gkey='gast',0,1),IF(g.gkey='gast',0,1) FROM forum_categories c CROSS JOIN member_groups g;\n";
    $schema.="UPDATE forum_category_permissions SET can_view=0,can_read=0 WHERE category_id=1 AND gkey='gast';\nINSERT INTO settings VALUES ('schema_version','5');\n";
}
sql($schema);
if ($phase==='upgrade') {
    q("INSERT INTO users (id,email,name,password_hash) VALUES (1,'fixture@example.test','Testlid','unused')");
    q("INSERT INTO forum_topics (id,category_id,user_id,title) VALUES (1,1,1,'Bestaand onderwerp')");
    q("INSERT INTO forum_posts (id,topic_id,user_id,body) VALUES (1,1,1,'Bestaand bericht')");
    sql(file_get_contents($root.'/upgrade-v6.sql'));
    check(q('SELECT category_id FROM forum_topics WHERE id=1')->fetchColumn()==1 && q('SELECT body FROM forum_posts WHERE id=1')->fetchColumn()==='Bestaand bericht','upgrade behoudt onderwerp, categorie-ID en bericht');
    check(q("SELECT can_view FROM forum_category_permissions WHERE category_id=1 AND gkey='gast'")->fetchColumn()==0,'upgrade verruimt bestaande publieke rechten niet');
    check(q('SELECT section_id FROM forum_categories WHERE id=8')->fetchColumn()==8,'eigen gelijknamige categorie blijft behouden');
}
require $root.'/app/forum_perms.php';
$expected=['Dorpsplein'=>4,'Ledenruimte'=>4,'Kern & Bestuur'=>3];
foreach ($expected as $section=>$n) {
    $cats=q('SELECT c.id FROM forum_categories c JOIN forum_sections s ON s.id=c.section_id WHERE s.name=?',[$section])->fetchAll(PDO::FETCH_COLUMN);
    check(count($cats)===$n,"$phase: $section heeft $n categorieën");
    foreach ($cats as $id) foreach (['gast','lid','kern','dbvw'] as $g) foreach (array_keys(FORUM_ACTIONS) as $a) {
        $want=$section==='Dorpsplein' ? ($g!=='gast' || in_array($a,['view','read'],true)) : ($section==='Ledenruimte' ? $g!=='gast' : $g==='kern');
        if ($phase==='upgrade' && (int)$id===1 && $g==='gast') $want=false;
        $groups=$g==='gast' ? ['gast'] : array_unique(['lid',$g]);
        check(forum_user_can($g==='gast'?null:1,(int)$id,$a,$groups,false)===$want,"$section / $id / $g / $a");
    }
}
$before=q('SELECT * FROM forum_categories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$rights=q('SELECT * FROM forum_category_permissions ORDER BY category_id,gkey')->fetchAll(PDO::FETCH_ASSOC);
sql(file_get_contents($root.'/upgrade-v6.sql'));
check($before===q('SELECT * FROM forum_categories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC),'herhaalde upgrade maakt geen dubbele categorieën');
check($rights===q('SELECT * FROM forum_category_permissions ORDER BY category_id,gkey')->fetchAll(PDO::FETCH_ASSOC),'herhaalde upgrade behoudt rechten');
check(q("SELECT value FROM settings WHERE name='schema_version'")->fetchColumn()==='6','databaseversie is 6');

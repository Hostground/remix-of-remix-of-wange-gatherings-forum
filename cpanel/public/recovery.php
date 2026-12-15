<?php
declare(strict_types=1);
/* Noodherstelpagina van De Bende van Wange.
   Gegenereerd door "php dev/build.php" — bewerk dit bestand niet handmatig.
   Werkt volledig los van de rest van de website: geen sessie, geen database,
   geen bootstrap. Zo kan je herstellen wanneer de site zelf niet meer draait.
   Aanmelden met de "recovery_key" uit config.php. */

$PUBLIC_DIR = __DIR__;
$ROOT_DIR   = is_file(__DIR__ . '/app/bootstrap.php') ? __DIR__ : dirname(__DIR__);

$config = [];
$configFile = $ROOT_DIR . '/config.php';
$configOk = is_file($configFile);
if ($configOk) { $c = @require $configFile; if (is_array($c)) $config = $c; }

$recoveryKey = (string)($config['app']['recovery_key'] ?? '');
$keyOk = strlen($recoveryKey) >= 24;

/*BVW-ENGINE-BEGIN*/
final class BvwUpdater
{
    public const PACKAGE = 'bende-van-wange';
    public const MAX_FILES = 3000;
    public const MAX_TOTAL = 83886080;   // 80 MB uitgepakt
    public const MAX_FILE = 20971520;    // 20 MB per bestand
    public const MAX_RATIO = 150;        // uitgepakt / zip, tegen zip-bommen
    public const EXT = ['php', 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'md', 'sql', 'txt', 'json', 'woff2'];
    public const BARE = ['.htaccess', 'LICENSE'];
    public const REQUIRED = ['app/release.json', 'app/bootstrap.php', 'app/updater.php', 'public/index.php', 'public/recovery.php', 'schema.sql'];

    public array $config;
    public string $root;
    public string $public;
    public string $storage;
    /** @var callable|null Testhaak: wordt bij elke stap aangeroepen met de stapnaam. */
    public $hook = null;
    private ?PDO $pdo = null;
    /** Lopende bewerking, nodig om terug te zetten als PHP onverwacht stopt. */
    private ?array $txn = null;
    private $lock = null;

    public function __construct(array $config, string $root, string $public)
    {
        $this->config = $config;
        $this->root = rtrim($root, '/\\');
        $this->public = rtrim($public, '/\\');
        $this->storage = self::storageDir($config, $this->root, $this->public);
    }

    /** Privémap voor back-ups, logboek en onderhoudsvlag. Zelfde regel als bvw_storage_dir() in app/bootstrap.php. */
    public static function storageDir(array $config, string $root, string $public): string
    {
        $s = (string)($config['app']['storage_dir'] ?? '');
        if ($s !== '') return rtrim($s, '/\\');
        $in = $root . '/storage';
        if (@realpath($root) !== @realpath($public) || @is_dir($in)) return $in;
        // Alles staat in de publieke map: bewaar back-ups bij voorkeur één map hoger, buiten het web.
        $up = dirname($root) . '/bvw-storage';
        return (@is_dir($up) || @is_writable(dirname($root))) ? $up : $in;
    }

    private static function fail(string $m): never { throw new RuntimeException($m); }

    /* ---------- Opslag, logboek, status ---------- */
    public function ensureStorage(): void
    {
        foreach (['', '/backups', '/staging'] as $d) {
            $p = $this->storage . $d;
            if (!is_dir($p) && !@mkdir($p, 0700, true) && !is_dir($p)) self::fail('De privémap kan niet worden aangemaakt: ' . $p);
        }
        if (!is_writable($this->storage)) self::fail('De privémap is niet schrijfbaar: ' . $this->storage);
        if (!is_file($this->storage . '/.htaccess')) @file_put_contents($this->storage . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        if (!is_file($this->storage . '/index.html')) @file_put_contents($this->storage . '/index.html', '');
    }

    private static function put(string $file, string $data): void
    {
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $data) !== strlen($data) || !@rename($tmp, $file)) { @unlink($tmp); self::fail('Schrijven mislukt: ' . basename($file)); }
    }

    public function log(string $m): void
    {
        @file_put_contents($this->storage . '/update.log', '[' . date('H:i:s') . '] ' . $m . "\n", FILE_APPEND | LOCK_EX);
    }

    public function state(): array
    {
        $j = @file_get_contents($this->storage . '/state.json');
        $a = is_string($j) ? json_decode($j, true) : null;
        return is_array($a) ? $a : [];
    }

    private function setState(array $change): void
    {
        self::put($this->storage . '/state.json', json_encode($change + $this->state() + ['status' => 'idle']));
    }

    /** Nieuwe logregels vanaf $offset, voor de live weergave. */
    public function logChunk(int $offset = 0): array
    {
        $f = $this->storage . '/update.log';
        clearstatcache(true, $f);
        $size = is_file($f) ? (int)filesize($f) : 0;
        if ($offset < 0 || $offset > $size) $offset = 0;
        $text = $size > $offset ? (string)file_get_contents($f, false, null, $offset, 200000) : '';
        $s = $this->state();
        return ['status' => (string)($s['status'] ?? 'idle'), 'offset' => $offset + strlen($text), 'text' => $text, 'kind' => (string)($s['kind'] ?? ''), 'maintenance' => $this->maintenance()];
    }

    public function maintenance(?bool $on = null): bool
    {
        $f = $this->storage . '/maintenance.flag';
        if ($on === true) { $this->ensureStorage(); if (@file_put_contents($f, (string)time()) === false) self::fail('Onderhoudsmodus kan niet worden aangezet.'); }
        elseif ($on === false && is_file($f) && !@unlink($f)) self::fail('Onderhoudsmodus kan niet worden uitgezet.');
        clearstatcache(true, $f);
        return is_file($f);
    }

    private function acquire(string $token, string $kind): void
    {
        if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $token)) self::fail('Ongeldige bewerking.');
        $this->ensureStorage();
        $this->lock = fopen($this->storage . '/lock', 'c');
        if (!$this->lock || !flock($this->lock, LOCK_EX | LOCK_NB)) { $this->lock = null; self::fail('Er loopt al een update of herstel. Wacht tot die klaar is.'); }
        @set_time_limit(0);
        @ignore_user_abort(true);
        @file_put_contents($this->storage . '/update.log', '');
        self::put($this->storage . '/state.json', json_encode(['id' => $token, 'kind' => $kind, 'status' => 'running', 'step' => 'start', 'started' => time()]));
    }

    private function release(): void
    {
        if ($this->lock) { flock($this->lock, LOCK_UN); fclose($this->lock); $this->lock = null; }
    }

    /** Loopt er op dit moment echt een update of herstel? (Een afgebroken proces laat de vergrendeling los.) */
    public function isRunning(): bool
    {
        $fh = @fopen($this->storage . '/lock', 'c');
        if (!$fh) return false;
        $free = flock($fh, LOCK_EX | LOCK_NB);
        if ($free) flock($fh, LOCK_UN);
        fclose($fh);
        return !$free;
    }

    private function step(string $name, string $message): void
    {
        $this->setState(['step' => $name]);
        $this->log($message);
        if ($this->hook) ($this->hook)($name, $this);
    }

    /* ---------- Versie en database ---------- */
    public static function readRelease(string $file): ?array
    {
        $j = @file_get_contents($file);
        $a = is_string($j) ? json_decode($j, true) : null;
        if (!is_array($a)) return null;
        if (($a['name'] ?? '') !== self::PACKAGE) self::fail('Dit is geen pakket van De Bende van Wange.');
        if (!is_string($a['version'] ?? null) || !preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $a['version'])) self::fail('Het pakket heeft geen geldig versienummer.');
        if (!is_int($a['schema'] ?? null) || $a['schema'] < 1 || $a['schema'] > 999) self::fail('Het pakket heeft geen geldige databaseversie.');
        $files = [];
        foreach ((array)($a['files'] ?? []) as $n => $h) {
            if (!is_string($n) || self::nameError($n) || !is_string($h) || !preg_match('/^[a-f0-9]{64}$/', $h)) self::fail('De bestandslijst van het pakket is ongeldig.');
            $files[$n] = $h;
        }
        $mig = [];
        foreach ((array)($a['migrations'] ?? []) as $v => $f) {
            if (!ctype_digit((string)$v) || !is_string($f) || !preg_match('/^[A-Za-z0-9._-]+\.sql$/', $f)) self::fail('De lijst met database-upgrades is ongeldig.');
            $mig[(int)$v] = $f;
        }
        $min = (string)($a['min_php'] ?? '8.1');
        if (!preg_match('/^\d+\.\d+(\.\d+)?$/', $min)) self::fail('Het pakket vermeldt een ongeldige PHP-versie.');
        return ['name' => self::PACKAGE, 'version' => $a['version'], 'schema' => $a['schema'], 'min_php' => $min, 'files' => $files, 'migrations' => $mig];
    }

    /** De nu geïnstalleerde versie. Zonder release.json is het een installatie van vóór versie 5. */
    public function installed(): array
    {
        try { $r = self::readRelease($this->root . '/app/release.json'); } catch (RuntimeException) { $r = null; }
        return $r ?? ['name' => self::PACKAGE, 'version' => '4.0.0', 'schema' => 4, 'min_php' => '8.1', 'files' => [], 'migrations' => []];
    }

    public function db(): PDO
    {
        if (!$this->pdo) $this->pdo = $this->connect(true);
        return $this->pdo;
    }

    private function connect(bool $buffered): PDO
    {
        $d = (array)($this->config['db'] ?? []);
        return new PDO('mysql:host=' . ($d['host'] ?? 'localhost') . (isset($d['port']) ? ';port=' . (int)$d['port'] : '') . ';dbname=' . ($d['name'] ?? '') . ';charset=utf8mb4', (string)($d['user'] ?? ''), (string)($d['pass'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => $buffered,
        ]);
    }

    public function dbOk(): bool
    {
        try { $this->db()->query('SELECT 1'); return true; } catch (Throwable) { $this->pdo = null; return false; }
    }

    public function schemaVersion(): int
    {
        $t = $this->db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('settings', $t, true)) {
            $v = $this->db()->query("SELECT value FROM settings WHERE name='schema_version'")->fetchColumn();
            if ($v !== false && ctype_digit((string)$v)) return (int)$v;
        }
        foreach (['forum_sections' => 4, 'mail_queue' => 3, 'forum_reactions' => 2] as $table => $v) if (in_array($table, $t, true)) return $v;
        if (!in_array('users', $t, true)) self::fail('De database bevat de tabellen van de website niet.');
        return 1;
    }

    /* ---------- Pakketcontrole ---------- */
    public static function nameError(string $n): ?string
    {
        if ($n === '' || strlen($n) > 200 || !preg_match('#^[A-Za-z0-9._\-/]+$#', $n)) return 'ongeldige tekens of te lange naam';
        if ($n[0] === '/' || str_contains($n, '//')) return 'absoluut of dubbel pad';
        foreach (explode('/', rtrim($n, '/')) as $seg) {
            if ($seg === '.' || $seg === '..') return 'pad dat buiten het pakket wijst';
            if ($seg[0] === '.' && $seg !== '.htaccess') return 'verborgen bestand';
            if (str_ends_with($seg, '.')) return 'ongeldige naam';
        }
        return null;
    }

    /** Controleert een pad binnen het pakket (zonder de pakketmap ervoor). */
    public static function pathError(string $rel): ?string
    {
        $seg = explode('/', $rel);
        $base = (string)end($seg);
        if (!in_array($base, self::BARE, true) && !in_array(strtolower(pathinfo($base, PATHINFO_EXTENSION)), self::EXT, true)) return 'bestandstype niet toegestaan';
        if (preg_match('/\.(php\d?|phtml|phar|pht|cgi|pl|py|sh)\./i', $base)) return 'dubbele extensie';
        if (count($seg) === 1) return preg_match('/\.(md|sql|php|txt)$/', $base) && $base !== 'config.php' ? null : 'niet toegestaan in de hoofdmap';
        if (!in_array($seg[0], ['app', 'vendor', 'public', 'dev'], true)) return 'onbekende map';
        if ($seg[0] === 'public') {
            if (in_array($seg[1], ['app', 'vendor', 'storage', 'bvw-storage', 'dev', 'config.php', 'cron.php'], true)) return 'beschermde naam';
            if ($seg[1] === 'uploads' && $rel !== 'public/uploads/.htaccess') return 'de map uploads is beschermd';
        }
        return null;
    }

    /** Waar een pakketbestand op de server terechtkomt; null = wordt niet geïnstalleerd (documentatie, SQL, dev). */
    public function target(string $rel): ?string
    {
        if (str_starts_with($rel, 'public/')) return $rel === 'public/install.php' ? null : $this->public . '/' . substr($rel, 7);
        if (str_starts_with($rel, 'app/') || str_starts_with($rel, 'vendor/') || $rel === 'cron.php') return $this->root . '/' . $rel;
        return null;
    }

    /** Bestanden die een update of herstel nooit overschrijft of wist. */
    public function isProtected(string $rel, string $target): bool
    {
        if ($rel === 'public/.htaccess') return is_file($target);   // cPanel zet hier eigen regels in
        if (str_starts_with($rel, 'public/uploads/')) return $rel !== 'public/uploads/.htaccess';
        if (basename($target) === 'config.php' && dirname($target) === $this->root) return true;
        return str_starts_with($target, $this->storage . '/');
    }

    private function stagingDir(string $id): string
    {
        if (!preg_match('/^\d{8}-\d{6}-[a-f0-9]{32}$/', $id)) self::fail('Ongeldig pakketnummer.');
        $d = $this->storage . '/staging/' . $id;
        if (!is_file($d . '/files/app/release.json')) self::fail('Dit pakket is niet (meer) aanwezig. Upload het opnieuw.');
        return $d;
    }

    /** Controleert een geüpload ZIP-bestand volledig en pakt het uit in een privé-wachtmap. Wijzigt de website niet. */
    public function stage(string $zipFile): array
    {
        $this->ensureStorage();
        if (!class_exists('ZipArchive')) self::fail('De PHP-extensie "zip" staat uit. Zet ze aan in cPanel > Select PHP Version.');
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::RDONLY) !== true) self::fail('Dit is geen geldig ZIP-bestand.');
        $id = date('Ymd-His') . '-' . bin2hex(random_bytes(16));
        $dir = $this->storage . '/staging/' . $id;
        try {
            $n = $zip->numFiles;
            if ($n < 1 || $n > self::MAX_FILES) self::fail('Het ZIP-bestand bevat te veel of geen bestanden.');
            $entries = []; $total = 0; $withPrefix = 0;
            for ($i = 0; $i < $n; $i++) {
                $st = $zip->statIndex($i);
                $name = (string)($st['name'] ?? '');
                if (($err = self::nameError($name)) !== null) self::fail('Geweigerd: "' . preg_replace('/[^\x20-\x7e]/', '?', substr($name, 0, 80)) . '" (' . $err . ').');
                $opsys = 0; $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX) {
                    $type = ($attr >> 16) & 0170000;
                    if ($type !== 0 && $type !== 0100000 && $type !== 0040000) self::fail('Geweigerd: "' . $name . '" is een koppeling of speciaal bestand.');
                }
                if (($st['encryption_method'] ?? 0) !== 0) self::fail('Geweigerd: het ZIP-bestand is versleuteld.');
                if (str_starts_with($name, self::PACKAGE . '/')) $withPrefix++;
                if (str_ends_with($name, '/')) continue;
                if ($st['size'] > self::MAX_FILE) self::fail('Geweigerd: "' . $name . '" is te groot.');
                $total += $st['size'];
                if ($total > self::MAX_TOTAL) self::fail('Geweigerd: het pakket is uitgepakt te groot.');
                $entries[$name] = $st['size'];
            }
            if ($total > max(1, (int)filesize($zipFile)) * self::MAX_RATIO) self::fail('Geweigerd: het ZIP-bestand is verdacht sterk samengeperst.');
            if ($withPrefix !== 0 && $withPrefix !== $n) self::fail('Geweigerd: het ZIP-bestand bevat bestanden buiten de map "' . self::PACKAGE . '".');
            $cut = $withPrefix ? strlen(self::PACKAGE) + 1 : 0;
            $files = []; $seen = [];
            foreach ($entries as $name => $size) {
                $rel = substr($name, $cut);
                if (($err = self::pathError($rel)) !== null) self::fail('Geweigerd: "' . $rel . '" (' . $err . ').');
                if (isset($seen[strtolower($rel)])) self::fail('Geweigerd: "' . $rel . '" komt twee keer voor.');
                $seen[strtolower($rel)] = true;
                $files[$rel] = [$name, $size];
            }
            foreach (self::REQUIRED as $r) if (!isset($files[$r])) self::fail('Dit is geen volledig updatepakket: "' . $r . '" ontbreekt.');

            $written = 0;
            foreach ($files as $rel => [$name, $size]) {
                $dest = $dir . '/files/' . $rel;
                if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0700, true) && !is_dir(dirname($dest))) self::fail('Uitpakken mislukt: map kan niet worden aangemaakt.');
                $in = $zip->getStream($name);
                $out = @fopen($dest, 'wb');
                if (!$in || !$out) self::fail('Uitpakken mislukt: ' . $rel);
                $w = 0;
                while (!feof($in)) {
                    $c = fread($in, 65536);
                    if ($c === false || $c === '') break;
                    $w += strlen($c); $written += strlen($c);
                    if ($w > self::MAX_FILE || $written > self::MAX_TOTAL) self::fail('Geweigerd: het pakket is groter dan het zelf aangeeft.');
                    if (fwrite($out, $c) !== strlen($c)) self::fail('Uitpakken mislukt: schijf vol?');
                }
                fclose($in); fclose($out);
                if ($w !== $size) self::fail('Het ZIP-bestand is beschadigd: ' . $rel);
            }
            $zip->close(); $zip = null;

            $rel = self::readRelease($dir . '/files/app/release.json') ?? self::fail('app/release.json in het pakket is onleesbaar.');
            foreach ($files as $r => $_) {
                if ($r === 'app/release.json') continue;
                if (!isset($rel['files'][$r])) self::fail('Geweigerd: "' . $r . '" staat niet in de bestandslijst van het pakket.');
                if (!hash_equals($rel['files'][$r], (string)hash_file('sha256', $dir . '/files/' . $r))) self::fail('Het pakket is beschadigd: de controlesom van "' . $r . '" klopt niet.');
            }
            foreach ($rel['files'] as $r => $_) if (!isset($files[$r])) self::fail('Het pakket is onvolledig: "' . $r . '" ontbreekt.');
            if (function_exists('token_get_all')) {
                foreach ($files as $r => $_) {
                    if (!str_ends_with($r, '.php')) continue;
                    try { token_get_all((string)file_get_contents($dir . '/files/' . $r), TOKEN_PARSE); }
                    catch (Throwable $e) { self::fail('Het pakket bevat een fout in "' . $r . '": ' . $e->getMessage()); }
                }
            }
            if (version_compare(PHP_VERSION, $rel['min_php'], '<')) self::fail('Dit pakket vraagt PHP ' . $rel['min_php'] . ' of hoger; de server draait ' . PHP_VERSION . '.');
            // Oude wachtmappen opruimen: er is maar één pakket tegelijk in behandeling.
            foreach ((array)@scandir($this->storage . '/staging') as $old) if ($old !== '.' && $old !== '..' && $old !== $id) self::rrmdir($this->storage . '/staging/' . $old);
            return $this->plan($id);
        } catch (Throwable $e) {
            if ($zip) @$zip->close();
            self::rrmdir($dir);
            throw $e;
        }
    }

    public function discard(string $id): void
    {
        if (preg_match('/^\d{8}-\d{6}-[a-f0-9]{32}$/', $id)) self::rrmdir($this->storage . '/staging/' . $id);
    }

    /** Het laatst geüploade pakket dat nog op installatie wacht. */
    public function pending(): ?string
    {
        $all = array_values(array_filter((array)@scandir($this->storage . '/staging', SCANDIR_SORT_DESCENDING), fn($d) => is_string($d) && is_file($this->storage . '/staging/' . $d . '/files/app/release.json')));
        return $all[0] ?? null;
    }

    /** Wat een installatie zou doen, plus alles wat haar tegenhoudt. Wijzigt niets. */
    public function plan(string $id): array
    {
        $dir = $this->stagingDir($id);
        $rel = self::readRelease($dir . '/files/app/release.json') ?? self::fail('Het pakket is onleesbaar.');
        $old = $this->installed();
        $p = ['id' => $id, 'from' => $old['version'], 'to' => $rel['version'], 'schema_from' => null, 'schema_to' => $rel['schema'],
              'new' => [], 'changed' => [], 'same' => [], 'kept' => [], 'removed' => [], 'migrations' => [], 'problems' => []];
        foreach (array_merge(array_keys($rel['files']), ['app/release.json']) as $r) {
            if (($t = $this->target($r)) === null) continue;
            if ($this->isProtected($r, $t)) { $p['kept'][] = $r; continue; }
            if (!is_file($t)) $p['new'][] = $r;
            elseif (hash_file('sha256', $t) === hash_file('sha256', $dir . '/files/' . $r)) $p['same'][] = $r;
            else $p['changed'][] = $r;
        }
        foreach (array_keys($old['files']) as $r) {
            if (!isset($rel['files'][$r]) && ($t = $this->target($r)) !== null && is_file($t) && !$this->isProtected($r, $t)) $p['removed'][] = $r;
        }
        if (version_compare(PHP_VERSION, $rel['min_php'], '<')) $p['problems'][] = 'De server draait PHP ' . PHP_VERSION . '; dit pakket vraagt ' . $rel['min_php'] . ' of hoger.';
        if (version_compare($rel['version'], $old['version'], '<')) $p['problems'][] = 'Dit pakket (' . $rel['version'] . ') is ouder dan de geïnstalleerde versie (' . $old['version'] . '). Gebruik een back-up om terug te keren.';
        if (!$this->dbOk()) $p['problems'][] = 'De database is niet bereikbaar, dus er kan geen back-up worden gemaakt.';
        else {
            try {
                $p['schema_from'] = $this->schemaVersion();
                if ($p['schema_from'] > $rel['schema']) $p['problems'][] = 'De database is nieuwer (versie ' . $p['schema_from'] . ') dan dit pakket (versie ' . $rel['schema'] . ').';
                for ($v = $p['schema_from'] + 1; $v <= $rel['schema']; $v++) {
                    $f = $rel['migrations'][$v] ?? '';
                    if ($f === '' || !is_file($dir . '/files/' . $f)) $p['problems'][] = 'Het pakket mist de database-upgrade naar versie ' . $v . '.';
                    else $p['migrations'][$v] = $f;
                }
            } catch (Throwable $e) { $p['problems'][] = $e->getMessage(); }
        }
        $dirs = [];
        foreach (array_merge($p['new'], $p['changed'], $p['removed']) as $r) {
            $d = dirname((string)$this->target($r));
            while (!is_dir($d) && $d !== dirname($d)) $d = dirname($d);
            $dirs[$d] = true;
        }
        foreach (array_keys($dirs) as $d) if (!is_writable($d)) $p['problems'][] = 'Geen schrijfrechten op de map ' . $d . '.';
        try { $this->ensureStorage(); } catch (Throwable $e) { $p['problems'][] = $e->getMessage(); }
        $free = @disk_free_space($this->storage);
        if (is_float($free) && $free < 50 * 1048576) $p['problems'][] = 'Er is minder dan 50 MB vrije schijfruimte.';
        return $p;
    }

    /* ---------- Installeren ---------- */
    /** Installeert een gecontroleerd pakket. Geeft true terug bij succes; bij een fout wordt alles teruggezet. */
    public function apply(string $id): bool
    {
        $dir = $this->stagingDir($id);
        $this->acquire($id, 'update');
        $this->txn = ['backup' => null, 'files' => false, 'db' => false, 'added' => []];
        register_shutdown_function(function () {
            if ($this->txn === null) return;
            $this->log('FOUT: het proces is onverwacht gestopt.');
            $this->rollback();
        });
        try {
            $this->step('controle', 'Pakket opnieuw controleren…');
            $plan = $this->plan($id);
            if ($plan['problems']) self::fail(implode(' ', $plan['problems']));
            $rel = self::readRelease($dir . '/files/app/release.json');
            foreach ($rel['files'] as $r => $h) if (!hash_equals($h, (string)@hash_file('sha256', $dir . '/files/' . $r))) self::fail('Het klaargezette pakket is gewijzigd: ' . $r);
            $this->log('Versie ' . $plan['from'] . ' → ' . $plan['to'] . ': ' . count($plan['new']) . ' nieuw, ' . count($plan['changed']) . ' gewijzigd, ' . count($plan['removed']) . ' te verwijderen, ' . count($plan['kept']) . ' beschermd.');

            $this->step('onderhoud', 'Onderhoudsmodus aan: bezoekers zien een wachtpagina.');
            $this->maintenance(true);

            $this->step('backup', 'Back-up maken van database en programmabestanden…');
            $this->txn['backup'] = $this->createBackup('Voor update naar ' . $plan['to'], array_merge($plan['changed'], $plan['removed']));
            $this->log('Back-up ' . $this->txn['backup'] . ' is klaar.');

            $this->step('database', $plan['migrations'] ? 'Database bijwerken…' : 'Database: geen wijzigingen nodig.');
            $this->txn['db'] = true;
            foreach ($plan['migrations'] as $v => $f) { $this->log('  ' . $f); $this->importSql($dir . '/files/' . $f); }
            $this->db()->prepare("INSERT INTO settings (name,value) VALUES ('schema_version',?) ON DUPLICATE KEY UPDATE value=VALUES(value)")->execute([(string)$plan['schema_to']]);

            $this->step('bestanden', 'Programmabestanden vervangen…');
            $this->txn['added'] = $plan['new'];
            $this->txn['files'] = true;
            $this->installFiles($dir, $plan);

            $this->step('nacontrole', 'Installatie nakijken…');
            foreach (array_merge($plan['new'], $plan['changed'], $plan['same']) as $r) {
                if (hash_file('sha256', (string)$this->target($r)) !== hash_file('sha256', $dir . '/files/' . $r)) self::fail('Nacontrole mislukt: ' . $r . ' is niet correct geschreven.');
            }
            if ($this->schemaVersion() !== $plan['schema_to']) self::fail('Nacontrole mislukt: de databaseversie klopt niet.');
            self::resetCache();

            $this->txn = null;
            $this->maintenance(false);
            $this->log('Onderhoudsmodus uit.');
            self::rrmdir($dir);
            $this->prune();
            $this->log('KLAAR: versie ' . $plan['to'] . ' is geïnstalleerd.');
            $this->setState(['status' => 'done', 'step' => 'klaar', 'finished' => time(), 'version' => $plan['to']]);
            return true;
        } catch (Throwable $e) {
            $this->log('FOUT: ' . $e->getMessage());
            $this->rollback();
            return false;
        } finally {
            $this->release();
        }
    }

    /** Zet terug wat een mislukte update al had gewijzigd. */
    private function rollback(): void
    {
        $t = $this->txn;
        $this->txn = null;
        if ($t === null) return;
        try {
            if ($t['backup'] === null) $this->log('Er was nog niets gewijzigd.');
            else {
                if ($t['files']) {
                    $this->log('Programmabestanden terugzetten…');
                    foreach ($t['added'] as $r) if ($r !== 'public/recovery.php') $this->removeFile($r);
                    $this->restoreFiles($t['backup']);
                }
                if ($t['db']) { $this->log('Database terugzetten…'); $this->restoreDb($t['backup']); }
            }
            $this->maintenance(false);
            $this->log('TERUGGEZET: de website draait opnieuw op de vorige versie.');
            $this->setState(['status' => 'failed', 'finished' => time()]);
        } catch (Throwable $e) {
            $this->log('TERUGZETTEN MISLUKT: ' . $e->getMessage());
            $this->log('De website blijft in onderhoudsmodus. Gebruik de noodherstelpagina (recovery.php) en zet back-up ' . ($t['backup'] ?? '?') . ' terug.');
            try { $this->setState(['status' => 'rollback_failed', 'finished' => time()]); } catch (Throwable) {}
        }
    }

    private function installFiles(string $dir, array $plan): void
    {
        $temps = [];
        try {
            foreach (array_merge($plan['new'], $plan['changed']) as $r) {
                $t = (string)$this->target($r);
                if (!is_dir(dirname($t)) && !@mkdir(dirname($t), 0755, true) && !is_dir(dirname($t))) self::fail('Map kan niet worden aangemaakt voor ' . $r);
                $tmp = $t . '.bvw-new';
                if (!@copy($dir . '/files/' . $r, $tmp)) self::fail('Schrijven mislukt: ' . $r);
                $temps[$r] = $tmp;
                if (hash_file('sha256', $tmp) !== hash_file('sha256', $dir . '/files/' . $r)) self::fail('Schrijven mislukt (schijf vol?): ' . $r);
                @chmod($tmp, is_file($t) ? (fileperms($t) & 0777) : 0644);
            }
            if ($this->hook) ($this->hook)('bestanden-klaargezet', $this);
            $half = intdiv(count($temps), 2);
            foreach ($temps as $r => $tmp) {
                if (!@rename($tmp, (string)$this->target($r))) self::fail('Vervangen mislukt: ' . $r);
                unset($temps[$r]);
                if (count($temps) === $half && $this->hook) ($this->hook)('bestanden-halverwege', $this);
            }
            foreach ($plan['removed'] as $r) $this->removeFile($r);
        } finally {
            foreach ($temps as $tmp) @unlink($tmp);
        }
    }

    private function removeFile(string $rel): void
    {
        $t = (string)$this->target($rel);
        if (is_file($t) && !@unlink($t)) self::fail('Verwijderen mislukt: ' . $rel);
        // Ruim lege submappen op, maar nooit de hoofdmappen zelf.
        $stop = [$this->root, $this->public, $this->root . '/app', $this->root . '/vendor', $this->public . '/assets', $this->public . '/uploads'];
        for ($d = dirname($t), $i = substr_count($rel, '/'); $i > 0 && !in_array($d, $stop, true); $i--, $d = dirname($d)) if (!@rmdir($d)) break;
    }

    private static function resetCache(): void
    {
        clearstatcache(true);
        if (function_exists('opcache_reset')) @opcache_reset();
    }

    /* ---------- Back-ups ---------- */
    private static function walk(string $base): array
    {
        $out = [];
        if (!is_dir($base)) return $out;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) if ($f->isFile() && !$f->isLink()) $out[] = str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1));
        sort($out);
        return $out;
    }

    /** Alle programmabestanden van de site, als paden zoals in het pakket. Nooit uploads, config.php of de privémap. */
    public function snapshotList(array $extra = []): array
    {
        $list = $extra;
        foreach (['app', 'vendor'] as $d) foreach (self::walk($this->root . '/' . $d) as $f) $list[] = $d . '/' . $f;
        foreach (self::walk($this->public . '/assets') as $f) $list[] = 'public/assets/' . $f;
        foreach (['cron.php', 'public/index.php', 'public/recovery.php', 'public/.htaccess', 'public/uploads/.htaccess'] as $f) $list[] = $f;
        foreach (array_keys($this->installed()['files']) as $f) $list[] = $f;
        $out = [];
        foreach (array_unique($list) as $r) {
            if (self::nameError($r) !== null || str_ends_with($r, '.bvw-new') || ($t = $this->target($r)) === null || !is_file($t)) continue;
            if (str_starts_with($t, $this->storage . '/')) continue;
            $out[] = $r;
        }
        sort($out);
        return $out;
    }

    private function backupDir(string $id): string
    {
        if (!preg_match('/^\d{8}-\d{6}-[a-f0-9]{12}$/', $id)) self::fail('Ongeldige back-up.');
        $d = $this->storage . '/backups/' . $id;
        if (!is_file($d . '/manifest.json')) self::fail('Deze back-up bestaat niet (meer).');
        return $d;
    }

    /** Maakt een privé-back-up van de programmabestanden en (standaard) de database. Geeft het back-upnummer terug. */
    public function createBackup(string $reason, array $extra = [], bool $withDb = true): string
    {
        $this->ensureStorage();
        $id = date('Ymd-His') . '-' . bin2hex(random_bytes(6));
        $dir = $this->storage . '/backups/' . $id;
        try {
            $files = $this->snapshotList($extra);
            foreach ($files as $r) {
                $dest = $dir . '/files/' . $r;
                if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0700, true) && !is_dir(dirname($dest))) self::fail('Back-up mislukt: map kan niet worden aangemaakt.');
                if (!@copy((string)$this->target($r), $dest)) self::fail('Back-up mislukt bij ' . $r . ' (schijf vol?).');
            }
            $schema = null;
            if ($withDb) { $this->dumpDb($dir . '/db.sql'); $schema = $this->schemaVersion(); }
            self::put($dir . '/manifest.json', json_encode(['id' => $id, 'created' => time(), 'reason' => mb_substr($reason, 0, 120), 'version' => $this->installed()['version'], 'schema' => $schema, 'db' => $withDb, 'files' => $files]));
            return $id;
        } catch (Throwable $e) {
            self::rrmdir($dir);
            throw $e;
        }
    }

    /** Lijst van back-ups, nieuwste eerst. */
    public function backups(): array
    {
        $out = [];
        foreach ((array)@scandir($this->storage . '/backups', SCANDIR_SORT_DESCENDING) as $id) {
            if (!is_string($id) || !preg_match('/^\d{8}-\d{6}-[a-f0-9]{12}$/', $id)) continue;
            $m = json_decode((string)@file_get_contents($this->storage . '/backups/' . $id . '/manifest.json'), true);
            if (!is_array($m)) continue;
            $db = $this->storage . '/backups/' . $id . '/db.sql';
            $out[] = ['id' => $id, 'created' => (int)($m['created'] ?? 0), 'reason' => (string)($m['reason'] ?? ''), 'version' => (string)($m['version'] ?? '?'),
                      'schema' => $m['schema'] ?? null, 'db' => is_file($db), 'db_size' => is_file($db) ? (int)filesize($db) : 0, 'files' => count((array)($m['files'] ?? []))];
        }
        usort($out, fn($a, $b) => [$b['created'], $b['id']] <=> [$a['created'], $a['id']]);
        return $out;
    }

    public function backupDbFile(string $id): string
    {
        $f = $this->backupDir($id) . '/db.sql';
        if (!is_file($f)) self::fail('Deze back-up bevat geen database.');
        return $f;
    }

    public function deleteBackup(string $id): void { self::rrmdir($this->backupDir($id)); }

    /** Bewaart de nieuwste back-ups en wist oudere. */
    public function prune(): void
    {
        $keep = max(2, (int)($this->config['app']['keep_backups'] ?? 5));
        foreach (array_slice($this->backups(), $keep) as $b) { self::rrmdir($this->storage . '/backups/' . $b['id']); $this->log('Oude back-up ' . $b['id'] . ' opgeruimd.'); }
    }

    /** Zet een back-up terug (bestanden en/of database) met onderhoudsmodus en logboek. */
    public function restore(string $backupId, bool $files, bool $db, string $token): bool
    {
        $dir = $this->backupDir($backupId);
        if (!$files && !$db) self::fail('Kies wat je wil terugzetten.');
        if ($db && !is_file($dir . '/db.sql')) self::fail('Deze back-up bevat geen database.');
        $this->acquire($token, 'herstel');
        try {
            $this->step('onderhoud', 'Onderhoudsmodus aan.');
            $this->maintenance(true);
            try { $this->log('Veiligheidskopie van de huidige toestand: ' . $this->createBackup('Voor terugzetten van ' . $backupId, [], $this->dbOk()) . '.'); }
            catch (Throwable $e) { $this->log('Let op: geen veiligheidskopie van de huidige toestand (' . $e->getMessage() . ').'); }
            if ($files) { $this->step('bestanden', 'Programmabestanden terugzetten…'); $this->restoreFiles($backupId); }
            if ($db) { $this->step('database', 'Database terugzetten…'); $this->restoreDb($backupId); }
            $this->maintenance(false);
            $this->log('KLAAR: back-up ' . $backupId . ' is teruggezet. Onderhoudsmodus uit.');
            $this->setState(['status' => 'done', 'step' => 'klaar', 'finished' => time()]);
            return true;
        } catch (Throwable $e) {
            $this->log('FOUT: ' . $e->getMessage());
            $this->log('De website blijft in onderhoudsmodus. Los de oorzaak op en probeer opnieuw via de noodherstelpagina.');
            try { $this->setState(['status' => 'rollback_failed', 'finished' => time()]); } catch (Throwable) {}
            return false;
        } finally {
            $this->release();
        }
    }

    /** Brengt de programmabestanden terug naar de toestand van de back-up. Beschermde bestanden blijven staan. */
    public function restoreFiles(string $backupId): void
    {
        $dir = $this->backupDir($backupId);
        $m = json_decode((string)file_get_contents($dir . '/manifest.json'), true);
        $keep = array_flip((array)($m['files'] ?? []));
        if (!$keep) self::fail('Deze back-up bevat geen programmabestanden.');
        foreach ($keep as $r => $_) if (self::nameError((string)$r) !== null || !is_file($dir . '/files/' . $r)) self::fail('De back-up is onvolledig: ' . $r);
        // Bestanden die pas na de back-up zijn toegevoegd, horen niet bij die versie.
        foreach (array_merge(array_keys($this->installed()['files']), ['app/release.json']) as $r) {
            if ($r === 'public/recovery.php') continue;   // de noodherstelpagina blijft altijd staan
            if (!isset($keep[$r]) && ($t = $this->target($r)) !== null && is_file($t) && !$this->isProtected($r, $t)) $this->removeFile($r);
        }
        foreach ($keep as $r => $_) {
            $t = $this->target((string)$r);
            if ($t === null || ($this->isProtected((string)$r, $t) && is_file($t))) continue;
            if (!is_dir(dirname($t)) && !@mkdir(dirname($t), 0755, true) && !is_dir(dirname($t))) self::fail('Map kan niet worden aangemaakt voor ' . $r);
            if (!@copy($dir . '/files/' . $r, $t . '.bvw-new') || !@rename($t . '.bvw-new', $t)) { @unlink($t . '.bvw-new'); self::fail('Terugzetten mislukt: ' . $r); }
        }
        foreach ([$this->root . '/app', $this->root . '/vendor', $this->public . '/assets'] as $d) foreach (self::walk($d) as $f) if (str_ends_with($f, '.bvw-new')) @unlink($d . '/' . $f);
        foreach ((array)glob($this->public . '/*.bvw-new') as $f) @unlink((string)$f);
        foreach ((array)glob($this->root . '/*.bvw-new') as $f) @unlink((string)$f);
        self::resetCache();
    }

    /** Vervangt de volledige database door de inhoud van de back-up. */
    public function restoreDb(string $backupId): void
    {
        $file = $this->backupDbFile($backupId);
        $fh = fopen($file, 'rb');
        fseek($fh, -64, SEEK_END);
        $tail = (string)fread($fh, 64);
        fclose($fh);
        if (!str_contains($tail, '-- einde back-up')) self::fail('Het databasebestand van deze back-up is onvolledig.');
        $pdo = $this->db();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$t, $type]) {
            $pdo->exec(($type === 'VIEW' ? 'DROP VIEW ' : 'DROP TABLE ') . '`' . str_replace('`', '``', $t) . '`');
        }
        $this->importSql($file);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    /** Schrijft een consistente momentopname van de database naar een bestand. */
    public function dumpDb(string $file): void
    {
        $meta = $this->db();
        $pdo = $this->connect(false);
        $fh = @fopen($file, 'wb') ?: self::fail('Databaseback-up kan niet worden geschreven.');
        $w = function (string $s) use ($fh) { if (fwrite($fh, $s) !== strlen($s)) self::fail('Databaseback-up mislukt (schijf vol?).'); };
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $w('-- Back-up De Bende van Wange, ' . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        foreach ($meta->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$t, $type]) {
            if ($type !== 'BASE TABLE') continue;
            $qt = '`' . str_replace('`', '``', $t) . '`';
            $w("DROP TABLE IF EXISTS $qt;\n" . $meta->query("SHOW CREATE TABLE $qt")->fetch(PDO::FETCH_NUM)[1] . ";\n");
            $st = $pdo->query("SELECT * FROM $qt");
            $batch = [];
            while ($row = $st->fetch(PDO::FETCH_NUM)) {
                $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $meta->quote((string)$v), $row)) . ')';
                if (count($batch) >= 200) { $w("INSERT INTO $qt VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; }
            }
            $st->closeCursor();
            if ($batch) $w("INSERT INTO $qt VALUES\n" . implode(",\n", $batch) . ";\n");
            $w("\n");
        }
        $w("SET FOREIGN_KEY_CHECKS=1;\n-- einde back-up\n");
        $pdo->exec('COMMIT');
        if (!fclose($fh)) self::fail('Databaseback-up mislukt.');
    }

    /** Voert alle opdrachten uit een SQL-bestand uit. */
    public function importSql(string $file): void
    {
        $fh = @fopen($file, 'rb') ?: self::fail('SQL-bestand is onleesbaar: ' . basename($file));
        try {
            foreach (self::sqlStatements($fh) as $s) {
                try { $this->db()->exec($s); }
                catch (PDOException $e) { self::fail('Databasefout in ' . basename($file) . ': ' . $e->getMessage() . ' — bij: ' . mb_substr(preg_replace('/\s+/', ' ', $s), 0, 90)); }
            }
        } finally { fclose($fh); }
    }

    /** Splitst een SQL-stroom in losse opdrachten; houdt rekening met aanhalingstekens en commentaar. */
    public static function sqlStatements($fh): Generator
    {
        $buf = ''; $i = 0; $q = ''; $eof = false;
        $fill = function () use (&$buf, &$eof, $fh): bool {
            if ($eof) return false;
            $c = fread($fh, 65536);
            if ($c === false || $c === '') { $eof = true; return false; }
            $buf .= $c;
            return true;
        };
        for (;;) {
            if ($i >= strlen($buf) - 2 && $fill()) continue;
            $n = strlen($buf);
            if ($i >= $n) break;
            if ($q !== '') {
                $i += strcspn($buf, $q === '`' ? '`' : $q . '\\', $i);
                if ($i >= $n) continue;
                if ($buf[$i] === '\\') { $i += 2; continue; }
                if (($buf[$i + 1] ?? '') === $q) { $i += 2; continue; }
                $q = ''; $i++;
                continue;
            }
            $i += strcspn($buf, "'\"`;-#/", $i);
            if ($i >= $n) continue;
            $c = $buf[$i]; $d = $buf[$i + 1] ?? '';
            if ($c === ';') {
                $s = trim(substr($buf, 0, $i));
                $buf = substr($buf, $i + 1); $i = 0;
                if ($s !== '') yield $s;
            } elseif ($c === "'" || $c === '"' || $c === '`') { $q = $c; $i++; }
            elseif ($c === '#' || ($c === '-' && $d === '-' && ($buf[$i + 2] ?? "\n") <= ' ')) {
                $e = strpos($buf, "\n", $i);
                if ($e === false) { if ($fill()) continue; $e = strlen($buf); }
                $buf = substr($buf, 0, $i) . substr($buf, $e);
            } elseif ($c === '/' && $d === '*') {
                $e = strpos($buf, '*/', $i + 2);
                if ($e === false) { if ($fill()) continue; $e = strlen($buf) - 2; }
                $buf = substr($buf, 0, $i) . ' ' . substr($buf, $e + 2);
            } else $i++;
        }
        $s = trim($buf);
        if ($s !== '') yield $s;
    }

    public static function rrmdir(string $dir): void
    {
        if (!is_dir($dir) || is_link($dir)) { @unlink($dir); return; }
        foreach ((array)scandir($dir) as $f) {
            if ($f === '.' || $f === '..') continue;
            $p = $dir . '/' . $f;
            is_dir($p) && !is_link($p) ? self::rrmdir($p) : @unlink($p);
        }
        @rmdir($dir);
    }
}
/*BVW-ENGINE-END*/

/* ---------- Hulpfuncties ---------- */
function bvw_is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function bvw_self(): string { return (string)($_SERVER['SCRIPT_NAME'] ?? '/recovery.php'); }
function bvw_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 45); }

/** Leest het geldige aanmeldtoken, of null. */
function bvw_session(string $file): ?string
{
    $a = @json_decode((string)@file_get_contents($file), true);
    if (!is_array($a) || !isset($a['token'], $a['expires'])) return null;
    if ((int)$a['expires'] < time()) { @unlink($file); return null; }
    return (string)$a['token'];
}

function bvw_new_session(string $file): string
{
    $t = bin2hex(random_bytes(16));
    @file_put_contents($file, json_encode(['token' => $t, 'expires' => time() + 1800]), LOCK_EX);
    @chmod($file, 0600);
    return $t;
}

function bvw_too_many(string $file, string $ip, int $max, int $window): bool
{
    $a = @json_decode((string)@file_get_contents($file), true);
    if (!is_array($a)) $a = [];
    $now = time();
    $seen = array_values(array_filter((array)($a[$ip] ?? []), fn($t) => is_int($t) && $t > $now - $window));
    return count($seen) >= $max;
}

function bvw_hit(string $file, string $ip): void
{
    $a = @json_decode((string)@file_get_contents($file), true);
    if (!is_array($a)) $a = [];
    $a[$ip][] = time();
    @file_put_contents($file, json_encode($a), LOCK_EX);
}

function bvw_kb(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' kB'; }

/* ---------- Opstarten ---------- */
$storage = BvwUpdater::storageDir($config, $ROOT_DIR, $PUBLIC_DIR);
$sessionFile  = $storage . '/recovery-session';
$attemptsFile = $storage . '/recovery-attempts';

$up = new BvwUpdater($config, $ROOT_DIR, $PUBLIC_DIR);
$storageOk = true;
try { $up->ensureStorage(); } catch (Throwable $e) { $storageOk = false; }

$token = bvw_session($sessionFile);
$authed = $token !== null && hash_equals($token, (string)($_POST['s'] ?? $_GET['s'] ?? ''));

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

/* ---------- Live logboek ---------- */
if (isset($_GET['log']) && $authed) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($up->logChunk((int)($_GET['o'] ?? 0)));
    exit;
}

$error = null; $ok = null;

/* ---------- Aanmelden ---------- */
if (bvw_is_post() && !$authed && (string)($_POST['a'] ?? '') === 'login') {
    if (!$configOk) $error = 'config.php ontbreekt. Zet het bestand op de juiste plaats.';
    elseif (!$keyOk) $error = 'Noodherstel staat uit. Zet in config.php een "recovery_key" van minstens 24 tekens.';
    elseif (!$storageOk) $error = 'De privémap is niet schrijfbaar, dus kan er niet worden aangemeld.';
    elseif (bvw_too_many($attemptsFile, bvw_ip(), 8, 900)) $error = 'Te veel pogingen. Wacht 15 minuten en probeer opnieuw.';
    elseif (hash_equals($recoveryKey, (string)($_POST['key'] ?? ''))) {
        header('Location: ' . bvw_self() . '?s=' . bvw_new_session($sessionFile));
        exit;
    } else {
        bvw_hit($attemptsFile, bvw_ip());
        $error = 'Die sleutel klopt niet.';
    }
}

/* ---------- Acties (alleen na aanmelden) ---------- */
if (bvw_is_post() && $authed) {
    $a = (string)($_POST['a'] ?? '');
    try {
        if ($a === 'logout') {
            @unlink($sessionFile);
            header('Location: ' . bvw_self());
            exit;
        } elseif ($a === 'maintenance_off') { $up->maintenance(false); $ok = 'Onderhoudsmodus uit. De website is weer bereikbaar.'; }
        elseif ($a === 'maintenance_on')  { $up->maintenance(true);  $ok = 'Onderhoudsmodus aan. Bezoekers zien een wachtpagina.'; }
        elseif ($a === 'backup')          { $up->createBackup('Handmatig via noodherstel'); $ok = 'Back-up bewaard in de privémap.'; }
        elseif ($a === 'discard')         { $up->discard((string)($_POST['id'] ?? '')); $ok = 'Het klaargezette pakket is verwijderd.'; }
        elseif ($a === 'delete_backup')   { $up->deleteBackup((string)($_POST['id'] ?? '')); $ok = 'Back-up verwijderd.'; }
        elseif ($a === 'download') {
            $f = $up->backupDbFile((string)($_POST['id'] ?? ''));
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="bende-van-wange-' . preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['id'] ?? '')) . '.sql"');
            header('Content-Length: ' . filesize($f));
            readfile($f);
            exit;
        } elseif ($a === 'upload') {
            $f = $_FILES['package'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                throw new RuntimeException($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'Het bestand is groter dan de server toelaat (' . ini_get('upload_max_filesize') . ').' : 'Kies eerst een ZIP-bestand.');
            }
            $up->stage($f['tmp_name']);
            $ok = 'Het pakket is gecontroleerd en staat klaar. Er is nog niets aan de website gewijzigd.';
        } elseif ($a === 'apply') {
            $done = $up->apply((string)($_POST['id'] ?? ''));
            $st = (string)($up->state()['status'] ?? '');
            $ok = $done ? 'De update is geïnstalleerd.'
                : ($st === 'rollback_failed' ? 'Mislukt, en terugzetten lukte niet volledig. De website staat in onderhoudsmodus.' : 'Mislukt. Alles is automatisch teruggezet.');
        } elseif ($a === 'restore') {
            $done = $up->restore((string)($_POST['id'] ?? ''), isset($_POST['files']), isset($_POST['db']), (string)($_POST['s'] ?? ''));
            $st = (string)($up->state()['status'] ?? '');
            $ok = $done ? 'De back-up is teruggezet.'
                : ($st === 'rollback_failed' ? 'Mislukt, en terugzetten lukte niet volledig. De website staat in onderhoudsmodus.' : 'Mislukt. Er is niets teruggezet.');
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Onverwachte fout: ' . $e->getMessage();
    }
    if ($error === null && $ok === null) $error = 'Onbekende opdracht.';
    /* Na een lange bewerking toont de pagina het logboek; bij een korte actie gaan we verder. */
    if ($ok !== null && !in_array($a, ['apply', 'restore'], true)) {
        header('Location: ' . bvw_self() . '?s=' . urlencode((string)$token));
        exit;
    }
}

/* ---------- Weergave ---------- */
$state = $up->state();
$status = (string)($state['status'] ?? '');
$maintenance = $up->maintenance();
$backups = $authed ? $up->backups() : [];
$plan = null;
if ($authed && ($pending = $up->pending()) !== null) {
    try { $plan = $up->plan($pending); } catch (Throwable $e) { $up->discard($pending); }
}
$installed = $up->installed();
try { $schema = $up->schemaVersion(); } catch (Throwable $e) { $schema = null; }
$log = $authed ? $up->logChunk()['text'] : '';

$checks = [];
if (!$configOk) $checks[] = 'config.php ontbreekt in ' . $ROOT_DIR . '.';
if (!$keyOk) $checks[] = 'Zet in config.php een "recovery_key" van minstens 24 tekens.';
if (!$storageOk) $checks[] = 'De privémap is niet schrijfbaar: ' . $storage;
if (!class_exists('ZipArchive')) $checks[] = 'De PHP-extensie "zip" staat uit.';
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Noodherstel · De Bende van Wange</title>
<style>
:root{--ink:#1f2a24;--green:#2f5d46;--cream:#faf6ee;--line:#e2d9c8;--err:#a3341f;--ok:#2f5d46}
*{box-sizing:border-box}
body{margin:0;background:var(--cream);color:var(--ink);font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}
.wrap{max-width:880px;margin:0 auto;padding:28px 20px 64px}
h1{font-size:1.6rem;margin:0 0 4px;color:var(--green)}
h2{font-size:1.05rem;margin:0 0 10px}
p{margin:0 0 10px}
.sub{color:#6c7a70;font-size:.9rem;margin-bottom:22px}
.panel{background:#fff;border:1px solid var(--line);border-radius:10px;padding:18px 18px 16px;margin-bottom:16px}
.flash{border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:.95rem}
.flash-ok{background:#e8f2ea;color:var(--ok);border:1px solid #bfdccc}
.flash-err{background:#fbeae5;color:var(--err);border:1px solid #e8c3b8}
label{display:block;font-size:.9rem;margin-bottom:10px}
input[type=text],input[type=password],input[type=file]{width:100%;padding:9px 11px;border:1px solid var(--line);border-radius:7px;font:inherit;background:#fff}
.btn{display:inline-block;border:0;border-radius:7px;background:var(--green);color:#fff;padding:9px 15px;font:inherit;font-size:.92rem;cursor:pointer;text-decoration:none}
.btn-ghost{background:#fff;color:var(--green);border:1px solid var(--green)}
.btn-danger{background:var(--err)}
.btn-sm{padding:6px 11px;font-size:.85rem}
.actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
.inline{display:inline}
table{width:100%;border-collapse:collapse;font-size:.9rem}
th{text-align:left;font-weight:600;color:#6c7a70;padding:6px 8px;border-bottom:1px solid var(--line)}
td{padding:8px;border-bottom:1px solid #f0e9dc;vertical-align:top}
.log{background:#1f2a24;color:#e8f0ea;border-radius:8px;padding:12px;font:12px/1.5 ui-monospace,Menlo,Consolas,monospace;white-space:pre-wrap;word-break:break-word;max-height:280px;overflow:auto;margin:0}
.muted{color:#6c7a70;font-size:.88rem}
code{background:#f2ece0;padding:1px 5px;border-radius:4px;font-size:.85em}
ul{margin:0 0 10px;padding-left:20px}
</style>
</head>
<body>
<div class="wrap">
<h1>Noodherstel</h1>
<p class="sub">De Bende van Wange · deze pagina werkt los van de website, ook als die niet meer draait.</p>

<?php if ($error !== null): ?><div class="flash flash-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($ok !== null): ?><div class="flash flash-ok"><?= htmlspecialchars($ok, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<?php if (!$authed): ?>
<div class="panel">
  <h2>Aanmelden</h2>
  <p>Vul de <code>recovery_key</code> in uit <code>config.php</code>. Met die sleutel kan je een back-up terugzetten, de onderhoudsmodus uitzetten of een pakket opnieuw installeren.</p>
  <?php foreach ($checks as $c): ?><div class="flash flash-err"><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
  <form method="post" action="<?= htmlspecialchars(bvw_self(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="a" value="login">
    <label>Herstelsleutel<input type="password" name="key" autocomplete="off" required></label>
    <button class="btn" <?= ($keyOk && $configOk && $storageOk) ? '' : 'disabled' ?>>Aanmelden</button>
  </form>
</div>
<?php else: ?>

<div class="panel">
  <h2>Toestand</h2>
  <p class="muted">Versie <?= htmlspecialchars($installed['version'], ENT_QUOTES, 'UTF-8') ?> · databaseversie <?= $schema === null ? '?' : (int)$schema ?> · PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></p>
  <p><strong>Onderhoudsmodus:</strong> <?= $maintenance ? '<span style="color:var(--err)">aan — bezoekers zien een wachtpagina</span>' : 'uit' ?></p>
  <?php if ($status !== '' && $status !== 'idle'): ?>
  <p><strong>Laatste bewerking:</strong> <?= htmlspecialchars((string)($state['kind'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?><?= !empty($state['finished']) ? ' · ' . htmlspecialchars(date('d-m-Y H:i', (int)$state['finished']), ENT_QUOTES, 'UTF-8') : '' ?></p>
  <?php endif; ?>
  <div class="actions">
    <?php if ($maintenance): ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="maintenance_off"><button class="btn">Onderhoudsmodus uitzetten</button></form>
    <?php else: ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="maintenance_on"><button class="btn btn-ghost">Onderhoudsmodus aanzetten</button></form>
    <?php endif; ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="logout"><button class="btn btn-ghost">Afmelden</button></form>
  </div>
</div>

<div class="panel" id="livelog" <?= $status === 'running' ? '' : 'hidden' ?>>
  <h2>Voortgang</h2>
  <p data-msg><?= $status === 'running' ? 'Er loopt een bewerking. Laat dit venster open.' : '' ?></p>
  <pre class="log"><?= htmlspecialchars($status === 'running' ? $log : '', ENT_QUOTES, 'UTF-8') ?></pre>
</div>

<?php if ($plan): ?>
<div class="panel">
  <h2>Pakket klaar om te installeren: versie <?= htmlspecialchars($plan['to'], ENT_QUOTES, 'UTF-8') ?></h2>
  <p>Geïnstalleerd is versie <?= htmlspecialchars($plan['from'], ENT_QUOTES, 'UTF-8') ?>. Het pakket is gecontroleerd; er is nog niets gewijzigd.</p>
  <ul>
    <li><?= count($plan['changed']) ?> bestanden vervangen, <?= count($plan['new']) ?> toegevoegd, <?= count($plan['removed']) ?> verwijderd.</li>
    <li>Database: <?= $plan['migrations'] ? 'wordt bijgewerkt naar versie ' . (int)$plan['schema_to'] : 'geen wijzigingen' ?>.</li>
    <li>Blijven staan: <code>config.php</code>, foto's in <code>uploads</code> en de back-ups.</li>
  </ul>
  <?php foreach ($plan['problems'] as $p): ?><div class="flash flash-err"><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
  <div class="actions">
    <?php if (!$plan['problems']): ?>
    <form method="post" class="inline" data-live data-confirm="Versie <?= htmlspecialchars($plan['to'], ENT_QUOTES, 'UTF-8') ?> nu installeren?">
      <input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="apply"><input type="hidden" name="id" value="<?= htmlspecialchars($plan['id'], ENT_QUOTES, 'UTF-8') ?>">
      <button class="btn">Update nu installeren</button>
    </form>
    <?php endif; ?>
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="discard"><input type="hidden" name="id" value="<?= htmlspecialchars($plan['id'], ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-ghost">Annuleren</button></form>
  </div>
</div>
<?php else: ?>
<div class="panel">
  <h2>Nieuwe versie installeren</h2>
  <p>Kies het ZIP-bestand van de nieuwe versie. Het wordt eerst volledig gecontroleerd; pas daarna installeer je het.</p>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="upload">
    <label>ZIP-bestand (max. <?= htmlspecialchars((string)ini_get('upload_max_filesize'), ENT_QUOTES, 'UTF-8') ?>)<input type="file" name="package" accept=".zip,application/zip" required></label>
    <button class="btn">Uploaden en controleren</button>
  </form>
</div>
<?php endif; ?>

<div class="panel">
  <h2>Back-ups op de server</h2>
  <?php if (!$backups): ?><p class="muted">Nog geen back-ups.</p><?php else: ?>
  <table>
    <tr><th>Datum</th><th>Reden</th><th>Versie</th><th>Database</th><th></th></tr>
    <?php foreach ($backups as $b): ?>
    <tr>
      <td><?= htmlspecialchars(date('d-m-Y H:i', $b['created']), ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= htmlspecialchars($b['reason'], ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= htmlspecialchars($b['version'], ENT_QUOTES, 'UTF-8') ?></td>
      <td><?= $b['db'] ? htmlspecialchars(bvw_kb($b['db_size']), ENT_QUOTES, 'UTF-8') : 'niet inbegrepen' ?></td>
      <td>
        <div class="actions">
        <form method="post" class="inline" data-live data-confirm="Terugzetten naar <?= htmlspecialchars(date('d-m-Y H:i', $b['created']), ENT_QUOTES, 'UTF-8') ?>? Alles wat daarna is gewijzigd, gaat verloren.">
          <input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="restore"><input type="hidden" name="id" value="<?= htmlspecialchars($b['id'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="files" value="1"><?php if ($b['db']): ?><input type="hidden" name="db" value="1"><?php endif; ?>
          <button class="btn btn-sm">Terugzetten</button>
        </form>
        <?php if ($b['db']): ?>
        <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="download"><input type="hidden" name="id" value="<?= htmlspecialchars($b['id'], ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-ghost">Download .sql</button></form>
        <?php endif; ?>
        <form method="post" class="inline" data-confirm="Deze back-up definitief verwijderen?"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="delete_backup"><input type="hidden" name="id" value="<?= htmlspecialchars($b['id'], ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-sm btn-danger">Verwijder</button></form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
  <div class="actions" style="margin-top:12px">
    <form method="post" class="inline"><input type="hidden" name="s" value="<?= htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="a" value="backup"><button class="btn btn-ghost btn-sm">Nu een back-up maken</button></form>
  </div>
</div>

<?php if ($log !== '' && $status !== 'running'): ?>
<div class="panel">
  <h2>Logboek van de laatste bewerking</h2>
  <pre class="log"><?= htmlspecialchars($log, ENT_QUOTES, 'UTF-8') ?></pre>
</div>
<?php endif; ?>

<?php endif; ?>
</div>
<script>
(function () {
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.confirm)) ev.preventDefault(); });
  });
  var box = document.getElementById('livelog');
  if (!box || !window.fetch || !window.FormData) return;
  var pre = box.querySelector('pre'), msg = box.querySelector('[data-msg]');
  document.querySelectorAll('form[data-live]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (f.dataset.confirm && !confirm(f.dataset.confirm)) return;
      var off = 0, sent = false, misses = 0;
      var url = location.pathname + '?s=' + encodeURIComponent((f.querySelector('[name=s]') || {}).value || '') + '&log=1';
      box.hidden = false; pre.textContent = ''; msg.textContent = 'Bezig… Laat dit venster open.';
      document.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
      box.scrollIntoView({ behavior: 'smooth', block: 'start' });
      fetch(location.pathname, { method: 'POST', body: new FormData(f), credentials: 'same-origin' })
        .catch(function () {}).then(function () { sent = true; });
      function done(status) {
        msg.textContent = status === 'done' ? 'Klaar.'
          : status === 'failed' ? 'Mislukt. Alles is automatisch teruggezet.'
          : 'Mislukt, en terugzetten lukte niet volledig. De website staat in onderhoudsmodus.';
        var a = document.createElement('a'); a.className = 'btn'; a.href = location.pathname + '?s=' + encodeURIComponent((f.querySelector('[name=s]') || {}).value || ''); a.textContent = 'Verder';
        var p = document.createElement('p'); p.appendChild(a); box.appendChild(p);
      }
      (function poll() {
        fetch(url + '&o=' + off, { credentials: 'same-origin', cache: 'no-store' })
          .then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
          .then(function (d) {
            if (d && typeof d.text === 'string') {
              pre.textContent += d.text; off = d.offset; pre.scrollTop = pre.scrollHeight;
              if (d.status && d.status !== 'running') return done(d.status);
            } else if (sent && ++misses > 2) { location.reload(); return; }
            setTimeout(poll, 1000);
          });
      })();
    });
  });
})();
</script>
</body>
</html>

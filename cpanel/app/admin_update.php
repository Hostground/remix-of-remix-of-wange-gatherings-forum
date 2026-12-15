<?php
declare(strict_types=1);
/* Beheer v5: updates via ZIP-upload, privé-back-ups en terugzetten. Alleen voor beheerders. */
if (!has_role('admin')) { http_response_code(403); exit('Alleen voor beheerders.'); }
require_once __DIR__ . '/updater.php';
$up = new BvwUpdater($GLOBALS['config'], ROOT, PUBLIC_DIR);

if (is_post()) {
    csrf_check();
    $a = input('a', 20);
    try {
        if ($a === 'upload') {
            $f = $_FILES['package'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                throw new RuntimeException($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'Het bestand is groter dan de server toelaat (' . ini_get('upload_max_filesize') . ').' : 'Kies eerst een ZIP-bestand.');
            }
            $up->stage($f['tmp_name']);
            flash('Het pakket is gecontroleerd en staat klaar. Er is nog niets aan de website gewijzigd.');
        } elseif ($a === 'cancel') {
            $up->discard(input('id', 60));
            flash('Het klaargezette pakket is verwijderd.');
        } elseif ($a === 'apply' || $a === 'restore') {
            session_write_close();   // anders blokkeert deze lange aanvraag het live logboek
            $ok = $a === 'apply' ? $up->apply(input('id', 60)) : $up->restore(input('id', 40), isset($_POST['files']), isset($_POST['db']), input('token', 64));
            // Toon hier geen gewone pagina: de programmabestanden zijn net vervangen.
            if (!$ok && ($up->state()['status'] ?? '') === 'rollback_failed') {
                header('Content-Type: text/plain; charset=utf-8');
                exit("De bewerking is mislukt en de website staat in onderhoudsmodus.\nOpen /recovery.php (noodherstel) om een back-up terug te zetten.\n\n" . $up->logChunk()['text']);
            }
            header('Location: /admin/update');
            exit;
        } elseif ($a === 'backup') {
            $up->createBackup('Handmatig door ' . $me['name']);
            flash('Back-up bewaard in de privémap op de server.');
        } elseif ($a === 'delete') {
            $up->deleteBackup(input('id', 40));
            flash('Back-up verwijderd.');
        } elseif ($a === 'download') {
            $file = $up->backupDbFile(input('id', 40));
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="bende-van-wange-' . input('id', 40) . '.sql"');
            header('Content-Length: ' . filesize($file));
            header('Cache-Control: no-store');
            readfile($file);
            exit;
        }
    } catch (Throwable $e) {
        if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
        flash($e instanceof RuntimeException ? $e->getMessage() : 'Onverwachte fout: ' . $e->getMessage(), 'err');
    }
    redirect('admin/update');
}

$installed = $up->installed();
$checks = [];
try { $up->ensureStorage(); } catch (Throwable $e) { $checks[] = $e->getMessage(); }
if (!class_exists('ZipArchive')) $checks[] = 'De PHP-extensie "zip" staat uit. Zet ze aan in cPanel → Select PHP Version.';
if (strlen((string)cfg('app.recovery_key', '')) < 24) $checks[] = 'Noodherstel staat uit: zet in config.php een "recovery_key" van minstens 24 tekens (zie LEESMIJ). Zonder die sleutel kan je bij een mislukte update niet zelf herstellen.';
if (!is_file(PUBLIC_DIR . '/recovery.php')) $checks[] = 'Het bestand recovery.php ontbreekt in de publieke map.';
try { $schema = $up->schemaVersion(); } catch (Throwable) { $schema = null; }
$plan = null;
if (($pending = $up->pending()) !== null) {
    try { $plan = $up->plan($pending); } catch (Throwable $e) { $up->discard($pending); }
}
view('admin/update', [
    'installed' => $installed, 'schema' => $schema, 'checks' => $checks, 'plan' => $plan, 'backups' => $up->backups(),
    'state' => $up->state(), 'log' => $up->logChunk()['text'], 'storage' => $up->storage,
    'inWeb' => str_starts_with($up->storage . '/', PUBLIC_DIR . '/'),
    'token' => bin2hex(random_bytes(16)), 'maxUpload' => (string)ini_get('upload_max_filesize'),
], 'Updates');

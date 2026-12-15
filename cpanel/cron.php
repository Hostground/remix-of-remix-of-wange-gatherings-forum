<?php
// Mailwachtrij versturen via een cPanel cron job, bv. elke 5 minuten:
//   /usr/local/bin/php /home/GEBRUIKER/PAD/NAAR/cron.php
// Werkt alleen vanaf de commandoregel, niet via de browser.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('PUBLIC_DIR', is_dir(__DIR__ . '/public') ? __DIR__ . '/public' : __DIR__);
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/app/bootstrap.php';
if (is_file(bvw_storage_dir() . '/maintenance.flag')) exit(date('c') . " onderhoudsmodus: niets verstuurd\n");
[$sent, $failed, $skipped] = process_mail_queue((int)($argv[1] ?? 50));
echo date('c') . " verstuurd=$sent mislukt=$failed overgeslagen=$skipped\n";

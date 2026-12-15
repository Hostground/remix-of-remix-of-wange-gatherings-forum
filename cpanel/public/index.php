<?php
declare(strict_types=1);
define('PUBLIC_DIR', __DIR__);
// Standaard staan app/, vendor/ en config.php één map boven public_html.
// Staat alles in dezelfde map? Pas dan het pad hieronder aan naar __DIR__ . '/app/bootstrap.php'.
$bootstrap = is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';
require $bootstrap;
require dirname($bootstrap) . '/routes.php';

<?php
// Kopieer naar config.php en vul in.
return [
    'app' => [
        'name'     => 'De Bende van Wange',
        'url'      => 'https://www.debendevanwange.be', // zonder slash op het einde
        'debug'    => false,
        'contact_to' => 'info@debendevanwange.be',
        // Sleutel voor de noodherstelpagina /recovery.php. Kies zelf minstens 24 willekeurige tekens
        // en bewaar ze veilig. Leeg = noodherstel uitgeschakeld.
        'recovery_key' => '',
        // Privémap voor back-ups en het updatelogboek. Leeg = automatisch (buiten de publieke map waar dat kan).
        'storage_dir'  => '',
        // Aantal back-ups dat na een update bewaard blijft.
        'keep_backups' => 5,
    ],
    'db' => [
        'host' => 'localhost',
        'name' => 'cpaneluser_bende',
        'user' => 'cpaneluser_bende',
        'pass' => '',
    ],
    'smtp' => [
        'host'       => 'mail.debendevanwange.be',
        'port'       => 465,
        'encryption' => 'ssl',   // 'ssl', 'tls' of ''
        'user'       => 'noreply@debendevanwange.be',
        'pass'       => '',
        'from_email' => 'noreply@debendevanwange.be',
        'from_name'  => 'De Bende van Wange',
    ],
];

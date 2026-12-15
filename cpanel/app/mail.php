<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;

require_once ROOT . '/vendor/PHPMailer/src/Exception.php';
require_once ROOT . '/vendor/PHPMailer/src/PHPMailer.php';
require_once ROOT . '/vendor/PHPMailer/src/SMTP.php';

function send_mail(string $to, string $subject, string $text, ?string $replyTo = null): bool {
    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host = cfg('smtp.host');
        $m->Port = (int)cfg('smtp.port');
        $m->SMTPAuth = cfg('smtp.user') !== '';
        $m->Username = cfg('smtp.user');
        $m->Password = cfg('smtp.pass');
        $enc = cfg('smtp.encryption');
        $m->SMTPSecure = $enc === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($enc === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
        if ($enc === '') $m->SMTPAutoTLS = false;
        $m->CharSet = 'UTF-8';
        $m->setFrom(cfg('smtp.from_email'), cfg('smtp.from_name'));
        $m->addAddress($to);
        if ($replyTo) $m->addReplyTo($replyTo);
        $m->Subject = $subject;
        $m->Body = $text;
        $m->send();
        return true;
    } catch (Throwable $ex) {
        error_log('Mail fout: ' . $m->ErrorInfo);
        $GLOBALS['last_mail_error'] = $m->ErrorInfo;
        return false;
    }
}

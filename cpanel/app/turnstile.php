<?php
declare(strict_types=1);

/* Only public settings are rendered. Secrets never return to an input or log. */
function setting(string $name, string $default = ''): string {
    if (!isset($GLOBALS['bvw_settings'])) $GLOBALS['bvw_settings'] = q('SELECT name,value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return (string)($GLOBALS['bvw_settings'][$name] ?? $default);
}
function turnstile_forms(): array {
    return ['register' => 'Registratie', 'contact' => 'Contactformulier', 'reset' => 'Wachtwoord vergeten', 'login' => 'Inloggen'];
}
function turnstile_config(string $form): array {
    return ['enabled' => setting('turnstile_enabled') === '1' && setting('turnstile_' . $form, $form === 'login' ? '0' : '1') === '1',
        'site' => setting('turnstile_site_key'), 'secret' => setting('turnstile_secret_key'),
        'hostname' => strtolower((string)parse_url((string)cfg('app.url'), PHP_URL_HOST))];
}
function turnstile_field(string $form): string {
    $c = turnstile_config($form);
    if (!$c['enabled']) return '';
    return '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><div class="cf-turnstile" data-sitekey="' . e($c['site']) . '" data-action="' . e($form) . '" data-size="flexible"></div><p class="muted">Spamcontrole door Cloudflare. Lukt de controle niet? Vernieuw deze pagina en probeer opnieuw.</p>';
}
function turnstile_response_valid(array $result, string $hostname, string $form): bool {
    return $hostname !== '' && ($result['success'] ?? null) === true
        && is_string($result['hostname'] ?? null) && strtolower($result['hostname']) === $hostname
        && ($result['action'] ?? null) === $form;
}
function turnstile_check(array $config, mixed $token, string $form, callable $verify): bool {
    if (!$config['enabled']) return true;
    if ($config['site'] === '' || $config['secret'] === '' || $config['hostname'] === ''
        || !is_string($token) || trim($token) === '' || strlen($token) > 2048) return false;
    try { $result = $verify($config['secret'], $token); }
    catch (Throwable $e) { return false; }
    return is_array($result) && turnstile_response_valid($result, $config['hostname'], $form);
}
function turnstile_siteverify(string $secret, string $token): ?array {
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $body = http_build_query(['secret' => $secret, 'response' => $token]);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8, CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']]);
        $raw = curl_exec($ch); $status = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($status !== 200 || !is_string($raw)) return null;
    } else {
        $context = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $body, 'timeout' => 8, 'follow_location' => 0],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $raw = @file_get_contents($url, false, $context);
        if (!is_string($raw)) return null;
    }
    $result = json_decode($raw, true);
    return is_array($result) ? $result : null;
}
function turnstile_verify(string $form): bool {
    return turnstile_check(turnstile_config($form), $_POST['cf-turnstile-response'] ?? '', $form, 'turnstile_siteverify');
}
function turnstile_save(array $post): void {
    $enabled = isset($post['turnstile_enabled']);
    $site = trim(is_string($post['turnstile_site_key'] ?? null) ? $post['turnstile_site_key'] : '');
    $secret = trim(is_string($post['turnstile_secret_key'] ?? null) ? $post['turnstile_secret_key'] : '');
    if ($secret === '') $secret = setting('turnstile_secret_key');
    if (($site !== '' && !preg_match('/^[A-Za-z0-9_-]{10,100}$/D', $site)) || ($secret !== '' && !preg_match('/^[A-Za-z0-9_-]{10,100}$/D', $secret))) throw new RuntimeException('Vul geldige Cloudflare-sleutels in.');
    if ($enabled && ($site === '' || $secret === '' || !parse_url((string)cfg('app.url'), PHP_URL_HOST))) throw new RuntimeException('Vul beide sleutels in en controleer de website-URL in config.php voordat je Turnstile inschakelt.');
    $values = ['turnstile_enabled' => $enabled ? '1' : '0', 'turnstile_site_key' => $site, 'turnstile_secret_key' => $secret];
    foreach (turnstile_forms() as $form => $label) $values['turnstile_' . $form] = isset($post['turnstile_' . $form]) ? '1' : '0';
    db()->beginTransaction();
    try {
        foreach ($values as $name => $value) q('INSERT INTO settings (name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)', [$name, $value]);
        db()->commit(); unset($GLOBALS['bvw_settings']);
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
}

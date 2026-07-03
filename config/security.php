<?php
// Shorthand htmlspecialchars — à utiliser sur TOUT affichage de variable
function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// Redirection sûre — refuse toute URL externe
function safe_redirect(string $url, string $default = '/ticketbj/index.php'): never {
    if (!preg_match('#^/ticketbj/#', $url)) {
        $url = $default;
    }
    header('Location: ' . $url);
    exit;
}

// ── CSRF ──────────────────────────────────────────────────────────────────────

// Retourne le token CSRF de la session (le génère si absent)
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_global'])) {
        $_SESSION['csrf_global'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_global'];
}

// Retourne le champ HTML caché à insérer dans un formulaire
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// Vérifie le token — arrête la requête si invalide, logue la tentative
function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        security_log('CSRF', 'Token invalide — formulaire forgé possible');
        http_response_code(403);
        die('Requête invalide. Revenez en arrière et réessayez.');
    }
    // Régénérer après chaque validation
    $_SESSION['csrf_global'] = bin2hex(random_bytes(32));
}

// ── LOGGING SÉCURITÉ ──────────────────────────────────────────────────────────

function security_log(string $type, string $detail): void {
    $logFile = __DIR__ . '/../logs/security.log';
    if (!is_dir(dirname($logFile))) mkdir(dirname($logFile), 0750, true);
    $ip   = $_SERVER['REMOTE_ADDR'] ?? '?';
    $uri  = $_SERVER['REQUEST_URI'] ?? '?';
    $line = date('Y-m-d H:i:s') . " [$type] IP=$ip URI=$uri | $detail" . PHP_EOL;
    file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

// ── BLOCAGE BOTS / CURL ───────────────────────────────────────────────────────

function block_bots(): void {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $blocked = ['curl/', 'libwww-perl', 'python-requests', 'Go-http-client', 'Wget/', 'masscan', 'sqlmap', 'nikto', 'scanner'];
    foreach ($blocked as $bot) {
        if (stripos($ua, $bot) !== false) {
            security_log('BOT_BLOCKED', 'User-Agent: ' . substr($ua, 0, 120));
            http_response_code(403);
            exit('Accès refusé.');
        }
    }
}
block_bots();

// En-têtes de sécurité HTTP envoyés sur chaque page
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' cdn.jsdelivr.net fonts.googleapis.com; font-src 'self' fonts.gstatic.com cdn.jsdelivr.net; img-src 'self' data: api.qrserver.com; connect-src 'self'");

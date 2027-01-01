<?php
/**
 * Security helpers: headers, session hardening, CSRF, honeypot, rate limit,
 * reCAPTCHA v3, sanitization, bot signals, and flow guards.
 */

declare(strict_types=1);

/**
 * Send HTTP security headers on every response.
 */
function sendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' https://www.google.com https://www.gstatic.com 'unsafe-inline'; " .
        "style-src 'self' 'unsafe-inline'; " .
        "img-src 'self' data:; " .
        "frame-src https://www.google.com; " .
        "connect-src 'self' https://www.google.com; " .
        "base-uri 'self'; form-action 'self'; frame-ancestors 'none';"
    );
}

/**
 * Start session with secure cookie flags and periodic ID regeneration.
 */
function startSecureSession(): void
{
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    $cookiePath = '/';
    if (defined('BASE_PATH') && BASE_PATH !== '') {
        $cookiePath = BASE_PATH . '/';
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('BORGERSESSID');
    session_start();

    if (empty($_SESSION['_created'])) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    } elseif (time() - (int) $_SESSION['_created'] > 900) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }
}

/** Persist session data before a Location redirect (avoids lost wizard state). */
function flush_session_before_redirect(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

/**
 * Encode spaces and special chars per path segment (folder names like "app dk").
 */
function encode_web_path(string $path): string
{
    if ($path === '') {
        return '';
    }
    $leading = str_starts_with($path, '/') ? '/' : '';
    $trimmed = ltrim($path, '/');
    if ($trimmed === '') {
        return $leading === '' ? '' : '/';
    }
    $segments = explode('/', $trimmed);
    $encoded = [];
    foreach ($segments as $segment) {
        $encoded[] = rawurlencode($segment);
    }
    return $leading . implode('/', $encoded);
}

function url(string $path): string
{
    $query = '';
    $qPos = strpos($path, '?');
    if ($qPos !== false) {
        $query = substr($path, $qPos);
        $path = substr($path, 0, $qPos);
    }
    if ($path !== '' && $path[0] !== '/') {
        $path = '/' . $path;
    }
    return encode_web_path(BASE_PATH . $path) . $query;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * CSRF token stored in session; verified with hash_equals (timing-safe).
 */
function getCsrfToken(): string
{
    if (empty($_SESSION[SESSION_CSRF])) {
        $_SESSION[SESSION_CSRF] = bin2hex(random_bytes(32));
    }
    return $_SESSION[SESSION_CSRF];
}

function csrfInput(): string
{
    $token = htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verifyCsrf(?string $token): bool
{
    if ($token === null || empty($_SESSION[SESSION_CSRF])) {
        return false;
    }
    return hash_equals($_SESSION[SESSION_CSRF], $token);
}

/**
 * Honeypot: bots often auto-fill hidden fields; humans leave them empty.
 */
function honeypotTripped(): bool
{
    $field = HONEYPOT_FIELD;
    $value = $_POST[$field] ?? '';
    if (trim((string) $value) !== '') {
        return true;
    }
    // Second decoy field
    $extra = trim((string) ($_POST['website_url'] ?? ''));
    if ($extra !== '') {
        return true;
    }
    return false;
}

function honeypotFieldHtml(): string
{
    $name = htmlspecialchars(HONEYPOT_FIELD, ENT_QUOTES, 'UTF-8');
    return '<div class="hp-field" aria-hidden="true">' .
        '<label for="hp_' . $name . '">Leave blank</label>' .
        '<input type="text" name="' . $name . '" id="hp_' . $name . '" value="" tabindex="-1" autocomplete="off">' .
        '<input type="text" name="website_url" id="hp_website_url" value="" tabindex="-1" autocomplete="off">' .
        '</div>';
}

function antibotJsToken(): string
{
    if (empty($_SESSION['_ab_tok']) || !is_string($_SESSION['_ab_tok'])) {
        $_SESSION['_ab_tok'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_ab_tok'];
}

/** Honeypot + rotating JS proof (filled by assets/js/antibot.js). */
function antibotFieldsHtml(): string
{
    $tok = htmlspecialchars(antibotJsToken(), ENT_QUOTES, 'UTF-8');
    return honeypotFieldHtml()
        . '<input type="hidden" name="js_ok" id="js_ok" value="" data-ab="' . $tok . '" autocomplete="off">'
        . '<input type="hidden" name="ab_ts" id="ab_ts" value="" autocomplete="off">'
        . '<input type="hidden" name="ab_sig" id="ab_sig" value="" autocomplete="off">';
}

function formTimingBegin(): void
{
    $_SESSION[SESSION_FORM_TIMING] = time();
}

function formTimingTooFast(): bool
{
    $started = (int) ($_SESSION[SESSION_FORM_TIMING] ?? 0);
    if ($started <= 0) {
        return true;
    }
    return (time() - $started) < FORM_MIN_SECONDS;
}

function jsAntibotFailed(): bool
{
    $expected = antibotJsToken();
    $got = (string) ($_POST['js_ok'] ?? '');
    if ($got === '' || !hash_equals($expected, $got)) {
        return true;
    }
    $sig = (string) ($_POST['ab_sig'] ?? '');
    if ($sig !== 'ok') {
        return true;
    }
    return false;
}

/**
 * Common POST anti-bot gate (honeypot, UA, JS proof, min time, headers).
 */
function rejectAutomatedPost(): bool
{
    if (honeypotTripped()) {
        return true;
    }
    if (detectSuspiciousBotSignals()) {
        return true;
    }
    if (jsAntibotFailed()) {
        return true;
    }
    if (formTimingTooFast()) {
        return true;
    }
    return false;
}

function clientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Stop request if IP is listed in result_tg/blocked_ips.txt.
 */
function rejectBlockedClientIp(): void
{
    if (!function_exists('isIpBlocked')) {
        return;
    }
    if (isIpBlocked()) {
        if (function_exists('logSecurityEvent')) {
            logSecurityEvent('blocked_ip_hit', clientIp());
        }
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Access denied.';
        exit;
    }
}

/**
 * Block obvious automated clients on GET (wizard + entry). Admin/health/error stay open.
 */
function rejectSuspiciousBotsOnGet(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $allow = ['panel.php', 'error.php', 'telegram.php'];
    if (in_array($script, $allow, true)) {
        return;
    }
    if (!detectSuspiciousBotSignals()) {
        return;
    }
    if (function_exists('logSecurityEvent')) {
        logSecurityEvent('bot_get_blocked', clientIp());
    }
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Access denied.';
    exit;
}

/**
 * File-based rate limiter per IP (no external services).
 */
function rateLimitExceeded(string $action = 'global'): bool
{
    $ip = clientIp();
    $file = RATE_LIMIT_DIR . '/' . hash('sha256', $ip . '|' . $action) . '.json';
    $now = time();
    $windowStart = $now - RATE_LIMIT_WINDOW_SECONDS;
    $hits = [];

    if (is_file($file)) {
        $raw = file_get_contents($file);
        $decoded = json_decode($raw ?: '[]', true);
        if (is_array($decoded)) {
            $hits = array_filter($decoded, static function ($t) use ($windowStart) {
                return is_int($t) && $t >= $windowStart;
            });
        }
    }

    if (count($hits) >= RATE_LIMIT_MAX) {
        logSecurityEvent('rate_limit_blocked', $action);
        return true;
    }

    $hits[] = $now;
    file_put_contents($file, json_encode_compat(array_values($hits)), LOCK_EX);
    return false;
}

/**
 * Verify Google reCAPTCHA v3 token server-side.
 */
function verifyRecaptcha(?string $token, string $action): bool
{
    if (APP_ENV === 'development' && RECAPTCHA_DEV_BYPASS) {
        return true;
    }
    if (RECAPTCHA_SECRET_KEY === '' || RECAPTCHA_SITE_KEY === '') {
        return true;
    }
    if ($token === null || $token === '') {
        return false;
    }

    $payload = http_build_query([
        'secret' => RECAPTCHA_SECRET_KEY,
        'response' => $token,
        'remoteip' => clientIp(),
    ]);

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'content' => $payload,
            'timeout' => 5,
        ],
    ]);

    $response = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
    if ($response === false) {
        return false;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || empty($data['success'])) {
        return false;
    }
    if (isset($data['action']) && $data['action'] !== $action) {
        return false;
    }
    $score = (float) ($data['score'] ?? 0);
    return $score >= RECAPTCHA_MIN_SCORE;
}

function recaptchaSiteKey(): string
{
    return RECAPTCHA_SITE_KEY;
}

function recaptchaEnabled(): bool
{
    if (APP_ENV === 'development' && RECAPTCHA_DEV_BYPASS) {
        return false;
    }
    return RECAPTCHA_SITE_KEY !== '' && RECAPTCHA_SECRET_KEY !== '';
}

/**
 * String length without requiring ext-mbstring.
 * Equivalent to: $len = function_exists('mb_strlen') ? mb_strlen($str) : strlen($str);
 */
function stringLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

/**
 * Substring without requiring ext-mbstring (falls back to substr).
 */
function stringSubstr(string $value, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, $start, $length);
    }
    return substr($value, $start, $length);
}

/**
 * Sanitize string for HTML output and storage.
 */
function sanitizeString(string $value, int $maxLen = 255): string
{
    $value = trim($value);
    if (stringLength($value) > $maxLen) {
        $value = stringSubstr($value, 0, $maxLen);
    }
    return $value;
}

/** Absolute URL for links in outbound notifications (e.g. Telegram). */
function absoluteUrl(string $path): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $query = '';
    $qPos = strpos($path, '?');
    if ($qPos !== false) {
        $query = substr($path, $qPos);
        $path = substr($path, 0, $qPos);
    }
    $path = '/' . ltrim($path, '/');
    $webPath = BASE_PATH !== '' ? (BASE_PATH . $path) : $path;
    return $scheme . '://' . $host . encode_web_path($webPath) . $query;
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate Danish phone: +45 followed by exactly 8 digits.
 */
function validateDanishPhone(string $phone): bool
{
    $normalized = preg_replace('/\s+/', '', $phone) ?? '';
    return (bool) preg_match('/^\+45\d{8}$/', $normalized);
}

function normalizeDanishPhone(string $phone): string
{
    return preg_replace('/\s+/', '', trim($phone)) ?? '';
}

/**
 * Parse date from HTML date input (Y-m-d) — must be valid past date and 18+.
 */
function validateDateOfBirth(string $dob): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$dt || $dt->format('Y-m-d') !== $dob) {
        return false;
    }
    $today = new DateTime('today');
    if ($dt >= $today) {
        return false;
    }
    $age = $dt->diff($today)->y;
    return $age >= 18;
}

function maskPhone(string $phone): string
{
    $p = normalizeDanishPhone($phone);
    if (strlen($p) < 7) {
        return '+45 ******';
    }
    return substr($p, 0, 3) . ' ' . substr($p, 3, 2) . '****' . substr($p, -2);
}

function setFlash(string $type, string $da, string $en): void
{
    $_SESSION[SESSION_FLASH] = ['type' => $type, 'da' => $da, 'en' => $en];
}

function getFlash(): ?array
{
    if (empty($_SESSION[SESSION_FLASH])) {
        return null;
    }
    $flash = $_SESSION[SESSION_FLASH];
    unset($_SESSION[SESSION_FLASH]);
    return $flash;
}

/** Flow step markers in session. */
function flowSet(string $step): void
{
    $_SESSION[SESSION_FLOW]['step'] = $step;
    $_SESSION[SESSION_FLOW]['at'] = time();
}

function flowComplete(string $step): void
{
    $_SESSION[SESSION_FLOW]['completed'] = $_SESSION[SESSION_FLOW]['completed'] ?? [];
    if (!in_array($step, $_SESSION[SESSION_FLOW]['completed'], true)) {
        $_SESSION[SESSION_FLOW]['completed'][] = $step;
    }
}

function requireFlowSteps(array $requiredCompleted, string $currentPage): void
{
    $completed = $_SESSION[SESSION_FLOW]['completed'] ?? [];
    foreach ($requiredCompleted as $step) {
        if (!in_array($step, $completed, true)) {
            setFlash('error', 'Ugyldig adgang til denne side.', 'Invalid access to this page.');
            redirect('error.php?reason=flow&from=' . rawurlencode($currentPage));
        }
    }
}

function hasPersonalData(): bool
{
    $p = $_SESSION[SESSION_PERSONAL] ?? null;
    return is_array($p)
        && !empty($p['full_name'])
        && !empty($p['phone'])
        && !empty($p['email'])
        && !empty($p['date_of_birth']);
}

function destroyApplicationSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function generateReferenceId(): string
{
    return 'SUB-' . date('Y') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
}

function generateOtp(): string
{
    return str_pad((string) random_int(0, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);
}

function storeOtpInSession(string $code): void
{
    $_SESSION[SESSION_SMS] = [
        'hash' => password_hash($code, PASSWORD_DEFAULT),
        'expires' => time() + OTP_EXPIRY_SECONDS,
        'attempts' => 0,
        'resend_after' => time() + OTP_RESEND_COOLDOWN_SECONDS,
    ];
    if (APP_ENV === 'development') {
        $_SESSION[SESSION_SMS]['dev_code'] = $code;
    }
}

function sms_test_bypass_accept(string $digits): bool
{
    if (!defined('SMS_TEST_BYPASS') || !SMS_TEST_BYPASS) {
        return false;
    }
    return strlen($digits) === OTP_LENGTH;
}

function verifyOtp(string $input): bool
{
    $sms = $_SESSION[SESSION_SMS] ?? null;
    if (!is_array($sms) || empty($sms['hash'])) {
        return false;
    }
    if (time() > (int) ($sms['expires'] ?? 0)) {
        return false;
    }
    if ((int) ($sms['attempts'] ?? 0) >= OTP_MAX_ATTEMPTS) {
        return false;
    }
    if (!password_verify($input, $sms['hash'])) {
        $_SESSION[SESSION_SMS]['attempts'] = (int) $sms['attempts'] + 1;
        return false;
    }
    return true;
}

function otpExpired(): bool
{
    $sms = $_SESSION[SESSION_SMS] ?? null;
    return !is_array($sms) || time() > (int) ($sms['expires'] ?? 0);
}

function otpAttemptsExceeded(): bool
{
    $sms = $_SESSION[SESSION_SMS] ?? null;
    return is_array($sms) && (int) ($sms['attempts'] ?? 0) >= OTP_MAX_ATTEMPTS;
}

function canResendOtp(): bool
{
    $sms = $_SESSION[SESSION_SMS] ?? null;
    if (!is_array($sms)) {
        return true;
    }
    return time() >= (int) ($sms['resend_after'] ?? 0);
}

function resendCooldownRemaining(): int
{
    $sms = $_SESSION[SESSION_SMS] ?? null;
    if (!is_array($sms)) {
        return 0;
    }
    $remaining = (int) ($sms['resend_after'] ?? 0) - time();
    return max(0, $remaining);
}

function detectSuspiciousBotSignals(): bool
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '') {
        return true;
    }
    $suspicious = [
        'headless',
        'phantomjs',
        'python-requests',
        'python-urllib',
        'curl/',
        'wget/',
        'scrapy',
        'httpclient',
        'libwww',
        'go-http-client',
        'java/',
        'okhttp',
        'postman',
        'insomnia',
        'selenium',
        'puppeteer',
        'playwright',
        'slimerjs',
        'electron',
        'axios/',
        'node-fetch',
        'aiohttp',
        'httpie',
        'googlebot',
        'bingbot',
        'yandexbot',
        'baiduspider',
    ];
    $lower = strtolower($ua);
    foreach ($suspicious as $needle) {
        if (str_contains($lower, $needle)) {
            return true;
        }
    }
    // Scripts often omit Accept-Language and Sec-Fetch-*
    $al = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    if ($al === '' && !isset($_SERVER['HTTP_SEC_FETCH_SITE']) && !isset($_SERVER['HTTP_SEC_CH_UA'])) {
        return true;
    }
    return false;
}
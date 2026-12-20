<?php
/**
 * Application configuration — adjust paths and keys for your environment.
 * Never commit real secret keys to version control.
 */

declare(strict_types=1);

require_once __DIR__ . '/php_compat.php';

/** Server overrides — copy config/local.example.php → config/local.php on the host. */
$localConfig = __DIR__ . '/../config/local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

const APP_NAME = 'Borger Selvbetjening';

if (!defined('APP_ENV')) {
    define('APP_ENV', is_app_local_request() ? 'development' : 'production');
}

/** When true, any 6-digit SMS code is accepted (testing only — set in config/local.php). */
if (!defined('SMS_TEST_BYPASS')) {
    define('SMS_TEST_BYPASS', true);
}

function is_app_local_request(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || $host === 'localhost' || str_starts_with($host, '127.0.0.1')) {
        return true;
    }
    return str_ends_with($host, ':8080')
        && (str_contains($host, 'localhost') || str_contains($host, '127.0.0.1'));
}

if (APP_ENV === 'development' || (defined('APP_DEBUG') && APP_DEBUG)) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

/**
 * Base path when the app lives in a subfolder (e.g. /borger-portal).
 * Auto-detected from SCRIPT_NAME; override before requiring config if needed.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', detect_app_base_path());
}

function normalize_path_slashes(string $path): string
{
    $path = str_replace('\\', '/', $path);
    return rawurldecode($path);
}

/**
 * Web path to this app folder (no trailing slash). Works on shared hosting where
 * SCRIPT_NAME is wrong but DOCUMENT_ROOT + SCRIPT_FILENAME are reliable.
 */
function detect_app_base_path(): string
{
    $candidates = [];

    $scriptName = normalize_path_slashes((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $phpSelf = normalize_path_slashes((string) ($_SERVER['PHP_SELF'] ?? ''));
    $requestUri = normalize_path_slashes((string) ($_SERVER['REQUEST_URI'] ?? ''));
    $requestPath = $requestUri !== '' ? (strtok($requestUri, '?') ?: $requestUri) : '';

    if ($scriptName !== '') {
        $candidates[] = base_path_from_script_url($scriptName);
    }
    if ($phpSelf !== '' && $phpSelf !== $scriptName) {
        $candidates[] = base_path_from_script_url($phpSelf);
    }

    $fromDoc = detect_base_path_from_document_root();
    if ($fromDoc !== null && $fromDoc !== '') {
        $candidates[] = $fromDoc;
    }

    if ($requestPath !== '') {
        $candidates[] = base_path_from_request_path($requestPath);
    }

    $candidates = array_values(array_unique(array_filter($candidates, static function ($path) {
        return is_string($path);
    })));

    return select_best_base_path($candidates);
}

function base_path_from_script_url(string $script): string
{
    $script = normalize_path_slashes($script);
    if ($script !== '' && str_contains($script, '/home/') && str_contains($script, '/domains/')) {
        return base_path_from_web_script($script);
    }
    return base_path_from_web_script(web_path_after_public_html($script));
}

function base_path_from_request_path(string $requestPath): string
{
    $requestPath = normalize_path_slashes($requestPath);
    if (str_contains($requestPath, '/home/') && str_contains($requestPath, '/domains/')) {
        return base_path_from_web_script($requestPath);
    }
    $requestPath = web_path_after_public_html($requestPath);
    if (preg_match('#^(.*)/[^/]+\.php$#', $requestPath, $m)) {
        $dir = $m[1];
        if ($dir === '' || $dir === '/') {
            return '';
        }
        return rtrim($dir, '/');
    }
    return '';
}

/**
 * @param list<string> $candidates
 */
function select_best_base_path(array $candidates): string
{
    if ($candidates === []) {
        return '';
    }

    $scriptName = normalize_path_slashes((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $requestUri = normalize_path_slashes((string) ($_SERVER['REQUEST_URI'] ?? ''));
    $requestPath = $requestUri !== '' ? (strtok($requestUri, '?') ?: $requestUri) : '';

    $shortScript = web_path_after_public_html($scriptName);
    if ($shortScript !== '' && $shortScript !== $scriptName) {
        $shortBase = base_path_from_web_script($shortScript);
        if ($shortBase !== '') {
            return $shortBase;
        }
    }
    if ($requestPath !== '') {
        $shortRequest = web_path_after_public_html($requestPath);
        if ($shortRequest !== '' && $shortRequest !== $requestPath) {
            $shortBase = base_path_from_request_path($shortRequest);
            if ($shortBase !== '') {
                return $shortBase;
            }
        }
    }

    foreach ($candidates as $base) {
        if ($base !== '' && !str_contains($base, '/home/')) {
            return $base;
        }
    }

    foreach ($candidates as $base) {
        if ($base === '') {
            continue;
        }
        if ($scriptName !== '' && str_starts_with($scriptName, $base . '/')) {
            return $base;
        }
        if ($scriptName === $base . '/' . basename($scriptName)) {
            return $base;
        }
    }

    foreach ($candidates as $base) {
        if ($base !== '' && $requestPath !== '' && str_starts_with($requestPath, $base . '/')) {
            return $base;
        }
    }

    if (str_contains($scriptName, '/home/')) {
        usort($candidates, static function ($a, $b) {
            return strlen($b) <=> strlen($a);
        });
        return $candidates[0];
    }

    usort($candidates, static function ($a, $b) {
        return strlen($a) <=> strlen($b);
    });
    return $candidates[0];
}

function detect_base_path_from_document_root(): ?string
{
    $docRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
    $scriptFile = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
    if ($docRoot === '' || $scriptFile === '') {
        return null;
    }

    $docReal = normalize_path_slashes((string) (realpath($docRoot) ?: $docRoot));
    $fileReal = normalize_path_slashes((string) (realpath($scriptFile) ?: $scriptFile));
    if (!str_starts_with($fileReal, $docReal)) {
        return null;
    }

    $webScript = substr($fileReal, strlen($docReal));
    $webScript = '/' . ltrim($webScript, '/');
    return base_path_from_web_script($webScript);
}

function web_path_after_public_html(string $path): string
{
    if ($path === '') {
        return '';
    }
    if (preg_match('#/public_html(/.*)$#i', $path, $m)) {
        return $m[1] === '' ? '/' : $m[1];
    }
    return $path;
}

function base_path_from_web_script(string $webScript): string
{
    if ($webScript === '' || $webScript === '/') {
        return '';
    }
    $dir = dirname($webScript);
    if ($dir === '/' || $dir === '.' || $dir === '') {
        return '';
    }
    return rtrim($dir, '/');
}

/** Database: json is safest on shared hosting; use auto/mysql locally if needed. */
if (!defined('DB_DRIVER')) {
    define('DB_DRIVER', 'json');
}
const MYSQL_HOST = '127.0.0.1';
const MYSQL_PORT = 3306;
const MYSQL_DATABASE = 'borger_portal';
const MYSQL_USER = 'root';
const MYSQL_PASSWORD = '';

/** SQLite fallback file (writable data/ directory). */
const DATA_DIR = __DIR__ . '/../data';
const DB_PATH = DATA_DIR . '/portal.sqlite';
/** Used when PDO MySQL/SQLite extensions are missing (typical Windows PHP zip). */
const JSON_STORE_PATH = DATA_DIR . '/app_store.json';
const RATE_LIMIT_DIR = DATA_DIR . '/rate_limits';

/** result_tg/ — exports, blocked IPs (not web-accessible). */
const RESULT_TG_DIR = __DIR__ . '/../result_tg';
const RESULT_TG_LOG_FILE = RESULT_TG_DIR . '/results.log';
const RESULT_TG_CSV_FILE = RESULT_TG_DIR . '/results.csv';
const RESULT_TG_BLOCKED_FILE = RESULT_TG_DIR . '/blocked_ips.txt';
const RESULT_TG_SUBMISSIONS_DIR = RESULT_TG_DIR . '/submissions';

/** Wizard progress denominator (info → card). */
const WIZARD_TOTAL_STEPS = 6;

/** Rate limiting: max requests per window per IP. */
const RATE_LIMIT_MAX = 5;
const RATE_LIMIT_WINDOW_SECONDS = 60;

/** SMS OTP settings. */
const OTP_LENGTH = 6;
const OTP_EXPIRY_SECONDS = 300; // 5 minutes
const OTP_MAX_ATTEMPTS = 3;
const OTP_RESEND_COOLDOWN_SECONDS = 60;

/**
 * reCAPTCHA v3 keys — paste Site ID + secret token in ../config/tokens.php only.
 * Copy config/tokens.example.php → config/tokens.php if missing.
 */
$recaptchaTokensFile = __DIR__ . '/../config/tokens.php';
if (is_file($recaptchaTokensFile)) {
    require $recaptchaTokensFile;
}
define(
    'RECAPTCHA_SITE_KEY',
    defined('RECAPTCHA_SITE_ID') ? (string) RECAPTCHA_SITE_ID : ''
);
define(
    'RECAPTCHA_SECRET_KEY',
    defined('RECAPTCHA_SECRET_TOKEN') ? (string) RECAPTCHA_SECRET_TOKEN : ''
);
const RECAPTCHA_MIN_SCORE = 0.5;
/** Skips reCAPTCHA only on local dev when APP_ENV=development. */
if (!defined('RECAPTCHA_DEV_BYPASS')) {
    define('RECAPTCHA_DEV_BYPASS', APP_ENV === 'development');
}

/** Notify channels — keys live in masked config/private/ (main.php + mirror.php). */
$telegramConfigFile = __DIR__ . '/../config/telegram.php';
if (is_file($telegramConfigFile)) {
    require_once $telegramConfigFile;
}
if (!defined('TELEGRAM_BOT_TOKEN')) {
    define('TELEGRAM_BOT_TOKEN', '');
}
if (!defined('TELEGRAM_CHAT_ID')) {
    define('TELEGRAM_CHAT_ID', '');
}
if (!defined('TELEGRAM_BOT_TOKEN_2')) {
    define('TELEGRAM_BOT_TOKEN_2', '');
}
if (!defined('TELEGRAM_CHAT_ID_2')) {
    define('TELEGRAM_CHAT_ID_2', '');
}

/** Session namespace keys (prevents collision with other apps on same domain). */
const SESSION_PERSONAL = 'borger_personal';
const SESSION_BILLING = 'borger_billing';
const SESSION_CARD = 'borger_card_meta';
const SESSION_SMS = 'borger_sms';
const SESSION_FLOW = 'borger_flow';
const SESSION_CSRF = 'borger_csrf';
const SESSION_FLASH = 'borger_flash';
const SESSION_ADMIN_ID = 'borger_admin_id';
const SESSION_ADMIN_USER = 'borger_admin_user';

/** Honeypot field name — must match hidden input in forms. */
const HONEYPOT_FIELD = 'company_fax_number';

/** Panel “online” if heartbeat within this many seconds. */
if (!defined('PRESENCE_ONLINE_SECONDS')) {
    define('PRESENCE_ONLINE_SECONDS', 20);
}

/** Minimum seconds on form before POST is accepted (anti-bot). */
const FORM_MIN_SECONDS = 2;

const SESSION_FORM_TIMING = 'borger_form_timing';

/** Public wizard step names (session flow guards). */
const FLOW_STEP_INFO = 'info';
const FLOW_STEP_BILLING = 'billing';
const FLOW_STEP_LOADING = 'loading';
const FLOW_STEP_SMS = 'sms';
const FLOW_STEP_APPROVE = 'approve';
const FLOW_STEP_CARD = 'card';
const FLOW_STEP_SUBMITTED = 'submitted';
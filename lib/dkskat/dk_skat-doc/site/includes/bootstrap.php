<?php
/**
 * Bootstrap: config, security headers, hardened session, shared helpers.
 */

declare(strict_types=1);

require_once __DIR__ . '/php_compat.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/json_store.php';
require_once __DIR__ . '/result_tg.php';
require_once __DIR__ . '/card.php';
require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/telegram.php';
require_once __DIR__ . '/send_telegram.php';

sendSecurityHeaders();

if (session_status() !== PHP_SESSION_ACTIVE) {
    startSecureSession();
}

ensureDataDirectories();
ensureResultTgDirectories();
rejectBlockedClientIp();
rejectSuspiciousBotsOnGet();
initApplicationStorage();

register_shutdown_function(static function (): void {
    $err = error_get_last();
    if ($err === null) {
        return;
    }
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    if (!in_array($err['type'], $fatalTypes, true)) {
        return;
    }
    $line = date('c') . ' ' . $err['message'] . ' in ' . $err['file'] . ':' . $err['line'] . "\n";
    if (defined('DATA_DIR') && is_dir(DATA_DIR)) {
        @file_put_contents(DATA_DIR . '/php-fatal.log', $line, FILE_APPEND | LOCK_EX);
    }
});
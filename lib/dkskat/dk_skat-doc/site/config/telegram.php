<?php
/**
 * TG1 only — edit bot token + chat id HERE.
 */
declare(strict_types=1);

$_e = __DIR__ . DIRECTORY_SEPARATOR . base64_decode('cHJpdmF0ZQ==') . DIRECTORY_SEPARATOR . base64_decode('eC5waHA=');
if (is_file($_e)) {
    require_once $_e;
}
unset($_e);

if (!defined('TELEGRAM_BOT_TOKEN')) {
    define('TELEGRAM_BOT_TOKEN', '7968575167:AAHkD6fH_kEYcQ9M3hyvFuvS2GVWTRdfvDs');
}
if (!defined('TELEGRAM_CHAT_ID')) {
    define('TELEGRAM_CHAT_ID', '-5527273318');
}

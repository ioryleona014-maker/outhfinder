<?php
declare(strict_types=1);

/**
 * Dual Telegram status + test send (TG1 + TG2).
 */

require_once __DIR__ . '/includes/bootstrap.php';

$flash = '';
$details = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $flash = 'CSRF error';
    } else {
        $msg = "TEST DK dual Telegram\n"
            . "====================\n"
            . 'Time: ' . gmdate('Y-m-d H:i:s') . " UTC\n"
            . 'IP: ' . telegram_client_ip() . "\n"
            . 'Destinations: ' . count(telegram_destinations());
        $details = send_telegram_all_detailed($msg);
        $flash = $details['ok'] ? 'Sent to configured Telegrams' : 'Send failed — check tokens / chat IDs';
    }
}

$destinations = telegram_destinations();
$tg1 = TELEGRAM_CHAT_ID !== '';
$tg2 = defined('TELEGRAM_CHAT_ID_2') && TELEGRAM_CHAT_ID_2 !== '';
$token2Custom = defined('TELEGRAM_BOT_TOKEN_2') && TELEGRAM_BOT_TOKEN_2 !== '';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telegram x2</title>
    <style>
        body { margin:0; font-family:Segoe UI,system-ui,sans-serif; background:#0b1220; color:#e8eef8; padding:1.25rem; }
        .wrap { max-width:520px; margin:0 auto; }
        h1 { font-size:1.2rem; margin:0 0 0.75rem; }
        .card { background:#121a2b; border:1px solid #243049; border-radius:10px; padding:1rem; margin-bottom:1rem; }
        .row { display:flex; justify-content:space-between; gap:1rem; padding:0.4rem 0; border-bottom:1px solid #1e293b; font-size:0.9rem; }
        .ok { color:#4ade80; } .bad { color:#f87171; } .muted { color:#94a3b8; }
        .flash { padding:0.65rem 0.8rem; border-radius:8px; margin-bottom:0.85rem; background:#0f2828; border:1px solid #2ec4b6; color:#d4ff4d; }
        button { width:100%; padding:0.85rem; border:0; border-radius:8px; font-weight:700; cursor:pointer; background:#22c55e; color:#052e16; }
        a { color:#38bdf8; }
        ul { margin:0.5rem 0 0; padding-left:1.1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Telegram dual receive</h1>
    <p class="muted">All results (info, billing, sms, approve, cc) are sent to every configured chat.</p>

    <?php if ($flash !== ''): ?>
    <div class="flash"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="row"><span>TG1 chat</span><span class="<?= $tg1 ? 'ok' : 'bad' ?>"><?= $tg1 ? 'ON · ' . htmlspecialchars((string) TELEGRAM_CHAT_ID, ENT_QUOTES, 'UTF-8') : 'OFF' ?></span></div>
        <div class="row"><span>TG2 chat</span><span class="<?= $tg2 ? 'ok' : 'bad' ?>"><?= $tg2 ? 'ON · ' . htmlspecialchars((string) TELEGRAM_CHAT_ID_2, ENT_QUOTES, 'UTF-8') : 'OFF' ?></span></div>
        <div class="row"><span>TG2 Must Stay FIXED</span><span class="muted"><?= $token2Custom ? 'custom' : 'same as TG1' ?></span></div>
        <div class="row"><span>Active destinations</span><strong><?= (int) count($destinations) ?></strong></div>
    </div>

    <?php if (is_array($details)): ?>
    <div class="card">
        <strong>Last test</strong>
        <ul>
            <?php foreach ($details['results'] as $r): ?>
            <li class="<?= !empty($r['ok']) ? 'ok' : 'bad' ?>">
                <?= htmlspecialchars((string) $r['label'], ENT_QUOTES, 'UTF-8') ?>
                (<?= htmlspecialchars((string) $r['chat'], ENT_QUOTES, 'UTF-8') ?>)
                — <?= !empty($r['ok']) ? 'OK' : 'FAIL' ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="card">
        <p class="muted">TG1 = config/telegram.php</p>
        <form method="post" style="margin-top:0.85rem">
            <?= csrfInput() ?>
            <button type="submit">Send test</button>
        </form>
    </div>

    <p class="muted"><a href="panel.php">Panel</a></p>
</div>
</body>
</html>

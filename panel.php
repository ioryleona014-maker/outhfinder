<?php
/**
 * Live control panel — online status, page, redirect anytime, block IP.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/send_telegram.php';
if (!function_exists('url')) {
    require_once __DIR__ . '/includes/security.php';
}
if (!function_exists('json_encode_compat')) {
    require_once __DIR__ . '/includes/php_compat.php';
}
if (!function_exists('addBlockedIp')) {
    require_once __DIR__ . '/includes/config.php';
    require_once __DIR__ . '/includes/result_tg.php';
}
if (!function_exists('presence_is_online')) {
    function presence_is_online(string $ip, ?int $withinSeconds = null): bool
    {
        return false;
    }
    function presence_last_seen(string $ip): int
    {
        return 0;
    }
    function presence_is_dt(string $ip): bool
    {
        return false;
    }
    function presence_page_for_ip(string $ip): string
    {
        return '';
    }
    function presence_read_entries(): array
    {
        return [];
    }
}

/** @var array<string, array{page:string,error:bool,label:string}> */
$routes = [
    'info' => ['page' => 'info.php', 'error' => false, 'label' => 'INFO'],
    'info_error' => ['page' => 'info.php', 'error' => true, 'label' => 'INFO ERROR'],
    'billing' => ['page' => 'billing.php', 'error' => false, 'label' => 'BILLING'],
    'billing_error' => ['page' => 'billing.php', 'error' => true, 'label' => 'BILLING ERROR'],
    'sms' => ['page' => 'sms.php', 'error' => false, 'label' => 'SMS'],
    'sms_error' => ['page' => 'sms.php', 'error' => true, 'label' => 'SMS ERROR'],
    'approve' => ['page' => 'approve.php', 'error' => false, 'label' => 'APPROVE'],
    'approve_error' => ['page' => 'approve.php', 'error' => true, 'label' => 'APPROVE ERROR'],
    'cc' => ['page' => 'cc.php', 'error' => false, 'label' => 'CC'],
    'cc_error' => ['page' => 'cc.php', 'error' => true, 'label' => 'CC ERROR'],
    'success' => ['page' => 'success.php', 'error' => false, 'label' => 'SUCCESS'],
];

$rows = [
    ['info', 'info_error'],
    ['billing', 'billing_error'],
    ['sms', 'sms_error'],
    ['approve', 'approve_error'],
    ['cc', 'cc_error'],
];

$onlineWindow = defined('PRESENCE_ONLINE_SECONDS') ? (int) PRESENCE_ONLINE_SECONDS : 20;

/**
 * @return array<string, mixed>
 */
function panel_visitor_payload(string $ip, int $onlineWindow): array
{
    $ip = control_normalize_ip($ip);
    $lastSeen = presence_last_seen($ip);
    $ago = $lastSeen > 0 ? max(0, time() - $lastSeen) : -1;
    $online = $lastSeen > 0 && $ago >= 0 && $ago <= $onlineWindow;
    $page = presence_page_for_ip($ip);
    $control = '—';
    foreach (control_read_all() as $key => $val) {
        if (control_normalize_ip($key) === $ip) {
            $control = (string) $val;
            break;
        }
    }
    $blocked = function_exists('isIpBlocked') ? isIpBlocked($ip) : false;
    return [
        'ip' => $ip,
        'online' => $online,
        'ago' => $ago,
        'last_seen' => $lastSeen > 0 ? gmdate('Y-m-d H:i:s', $lastSeen) . ' UTC' : '—',
        'page' => $page !== '' ? $page : '—',
        'dt' => presence_is_dt($ip),
        'control' => $control,
        'blocked' => $blocked,
        'window' => $onlineWindow,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function panel_all_visitors(int $onlineWindow): array
{
    $out = [];
    foreach (presence_read_entries() as $ipKey => $entry) {
        $ip = control_normalize_ip((string) $ipKey);
        $row = panel_visitor_payload($ip, $onlineWindow);
        $out[] = $row;
    }
    usort($out, static function ($a, $b) {
        if (!empty($a['online']) !== !empty($b['online'])) {
            return !empty($a['online']) ? -1 : 1;
        }
        return ((int) ($a['ago'] ?? 99999)) <=> ((int) ($b['ago'] ?? 99999));
    });
    return $out;
}

$ipRaw = (string) ($_GET['ip'] ?? $_POST['ip'] ?? '');
if ($ipRaw === '' || !filter_var($ipRaw, FILTER_VALIDATE_IP)) {
    $ipRaw = telegram_client_ip();
}
$ip = control_normalize_ip($ipRaw);

/* —— JSON API (live refresh + actions) —— */
if (isset($_GET['api']) || isset($_POST['api'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = strtolower(trim((string) ($_POST['action'] ?? '')));
        $ipPost = (string) ($_POST['ip'] ?? $ip);
        if ($ipPost !== '' && filter_var($ipPost, FILTER_VALIDATE_IP)) {
            $ip = control_normalize_ip($ipPost);
        }

        if ($action === 'block' && function_exists('addBlockedIp')) {
            addBlockedIp($ip);
            echo json_encode_compat(['ok' => true, 'flash' => 'IP blocked: ' . $ip, 'visitor' => panel_visitor_payload($ip, $onlineWindow)]);
            exit;
        }
        if ($action === 'unblock' && function_exists('removeBlockedIp')) {
            removeBlockedIp($ip);
            echo json_encode_compat(['ok' => true, 'flash' => 'IP unblocked: ' . $ip, 'visitor' => panel_visitor_payload($ip, $onlineWindow)]);
            exit;
        }
        if ($action === 'clear') {
            control_clear_ip($ip);
            echo json_encode_compat(['ok' => true, 'flash' => 'Control cleared', 'visitor' => panel_visitor_payload($ip, $onlineWindow)]);
            exit;
        }
        if (isset($routes[$action])) {
            $r = $routes[$action];
            control_set_for_ip($ip, $r['page'], $r['error']);
            echo json_encode_compat([
                'ok' => true,
                'flash' => $r['label'] . ' → ' . $r['page'] . ($r['error'] ? ' + ERROR' : '') . ' (live)',
                'visitor' => panel_visitor_payload($ip, $onlineWindow),
            ]);
            exit;
        }
        echo json_encode_compat(['ok' => false, 'flash' => 'Unknown action']);
        exit;
    }

    echo json_encode_compat([
        'ok' => true,
        'now' => time(),
        'visitor' => panel_visitor_payload($ip, $onlineWindow),
        'visitors' => panel_all_visitors($onlineWindow),
        'blocked' => function_exists('getBlockedIpList') ? getBlockedIpList() : [],
    ]);
    exit;
}

/* —— Classic POST fallback —— */
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = strtolower(trim((string) ($_POST['action'] ?? '')));
    if ($action === 'block' && function_exists('addBlockedIp')) {
        addBlockedIp($ip);
        $flash = 'IP blocked';
    } elseif ($action === 'unblock' && function_exists('removeBlockedIp')) {
        removeBlockedIp($ip);
        $flash = 'IP unblocked';
    } elseif ($action === 'clear') {
        control_clear_ip($ip);
        $flash = 'Control cleared';
    } elseif (isset($routes[$action])) {
        $r = $routes[$action];
        if (strpos($r['page'], '.php') !== false && strpos($r['page'], '?') === false) {
            control_set_for_ip($ip, $r['page'], $r['error']);
            $flash = $r['label'] . ' → ' . $r['page'];
        }
    }
}

$v = panel_visitor_payload($ip, $onlineWindow);
$all = panel_all_visitors($onlineWindow);
$blockedList = function_exists('getBlockedIpList') ? getBlockedIpList() : [];
$ipEsc = htmlspecialchars($ip, ENT_QUOTES, 'UTF-8');
$dtIconEsc = htmlspecialchars(url('/assets/images/dt-incognito.svg'), ENT_QUOTES, 'UTF-8');
$apiUrl = htmlspecialchars('panel.php?api=1&ip=' . rawurlencode($ip), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Panel · <?= $ipEsc ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #050608;
            color: #e8f4f4;
            padding: 1.25rem;
        }
        .wrap { max-width: 560px; margin: 0 auto; }
        h1 {
            margin: 0 0 0.35rem;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: #7a9a9a;
        }
        .live-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.7rem;
            color: #86efac;
            margin-bottom: 0.75rem;
        }
        .live-pill i {
            width: 0.45rem; height: 0.45rem; border-radius: 50%;
            background: #22c55e; box-shadow: 0 0 8px #22c55e;
            animation: pulse 1.2s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.35; }
        }
        .card {
            background: #0c1118;
            border: 1px solid #1e293b;
            border-radius: 10px;
            padding: 0.9rem 1rem;
            margin-bottom: 0.85rem;
        }
        .ip-row {
            display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;
            margin-bottom: 0.65rem;
        }
        .ip {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            color: #d4ff4d;
            word-break: break-all;
        }
        .tag-dt {
            display: inline-flex; align-items: center; gap: 0.3rem;
            padding: 0.15rem 0.5rem 0.15rem 0.3rem;
            border-radius: 999px;
            background: #1e293b; border: 1px solid #475569;
            font-size: 0.68rem; font-weight: 800; letter-spacing: 0.1em;
        }
        .tag-dt img { width: 18px; height: 18px; display: block; }
        .tag-dt--off { opacity: 0.35; }
        .tag-block {
            font-size: 0.68rem; font-weight: 800; letter-spacing: 0.08em;
            padding: 0.2rem 0.5rem; border-radius: 999px;
            background: #450a0a; color: #fecaca; border: 1px solid #7f1d1d;
        }
        .status-line {
            display: flex; flex-wrap: wrap; gap: 0.5rem 1rem;
            font-size: 0.88rem; margin: 0.35rem 0;
        }
        .dot {
            display: inline-block; width: 0.55rem; height: 0.55rem;
            border-radius: 50%; margin-right: 0.3rem; vertical-align: middle;
            background: #64748b;
        }
        .dot--on { background: #22c55e; box-shadow: 0 0 6px #22c55e; }
        .dot--off { background: #64748b; }
        .page-now {
            font-size: 1.05rem; font-weight: 700; color: #38bdf8;
            margin: 0.4rem 0 0.15rem;
        }
        .muted { color: #7a9a9a; font-size: 0.8rem; }
        .flash {
            background: #0f2828; border: 1px solid #2ec4b6; color: #d4ff4d;
            padding: 0.55rem 0.75rem; border-radius: 8px; margin-bottom: 0.75rem;
            font-size: 0.85rem; min-height: 1.2rem;
        }
        .flash:empty { display: none; }
        .row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem;
            margin-bottom: 0.45rem;
        }
        .row--single { grid-template-columns: 1fr; }
        button, .btn {
            width: 100%; border: none; border-radius: 8px;
            padding: 0.8rem 0.45rem; font-size: 0.75rem; font-weight: 700;
            letter-spacing: 0.04em; cursor: pointer;
        }
        button:hover { filter: brightness(1.08); }
        button.ok { background: #22c55e; color: #052e16; }
        button.err { background: #e56b7a; color: #1a0a0c; }
        button.success { background: #2ec4b6; color: #042f2c; }
        button.warn { background: #f59e0b; color: #1c1000; }
        button.danger { background: #b91c1c; color: #fff; }
        button.ghost { background: #1e293b; color: #cbd5e1; border: 1px solid #334155; }
        form { margin: 0; }
        h2 {
            margin: 0 0 0.5rem; font-size: 0.72rem; text-transform: uppercase;
            letter-spacing: 0.12em; color: #7a9a9a;
        }
        .visitors { list-style: none; margin: 0; padding: 0; }
        .visitors li {
            display: flex; flex-wrap: wrap; gap: 0.35rem 0.75rem;
            align-items: center; padding: 0.45rem 0;
            border-bottom: 1px solid #1e293b; font-size: 0.82rem;
        }
        .visitors a { color: #d4ff4d; text-decoration: none; font-weight: 600; }
        .visitors .p { color: #38bdf8; }
        .meta { margin-top: 1rem; font-size: 0.72rem; color: #5a7a7a; line-height: 1.45; }
        .block-list { font-size: 0.8rem; color: #94a3b8; word-break: break-all; }
    </style>
</head>
<body data-presence-page="panel.php">
<div class="wrap">
    <h1>SKAT live panel</h1>
    <div class="live-pill"><i></i> LIVE · auto refresh 2s</div>

    <div class="flash" id="flash"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>

    <section class="card" id="focus-card">
        <div class="ip-row">
            <p class="ip" id="v-ip"><?= $ipEsc ?></p>
            <span class="tag-dt<?= !empty($v['dt']) ? '' : ' tag-dt--off' ?>" id="v-dt" title="Private / DT">
                <img src="<?= $dtIconEsc ?>" alt="" width="18" height="18"> DT
            </span>
            <span class="tag-block" id="v-blocked"<?= empty($v['blocked']) ? ' hidden' : '' ?>>BLOCKED</span>
        </div>
        <p class="status-line" id="v-online-line">
            <span>
                <span class="dot <?= !empty($v['online']) ? 'dot--on' : 'dot--off' ?>" id="v-dot"></span>
                <strong id="v-online-label"><?= !empty($v['online']) ? 'EN LIGNE' : 'HORS LIGNE' ?></strong>
            </span>
            <span class="muted" id="v-ago">
                <?php if ((int) $v['ago'] >= 0): ?>
                    last seen <?= (int) $v['ago'] ?>s ago
                <?php else: ?>
                    never seen
                <?php endif; ?>
            </span>
        </p>
        <p class="muted">Page actuelle / current page</p>
        <p class="page-now" id="v-page"><?= htmlspecialchars((string) $v['page'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="muted">Pending control: <strong id="v-control"><?= htmlspecialchars((string) $v['control'], ENT_QUOTES, 'UTF-8') ?></strong></p>
    </section>

    <section class="card">
        <h2>Redirect anytime (live)</h2>
        <?php foreach ($rows as $pair): ?>
        <div class="row">
            <?php foreach ($pair as $key): ?>
            <?php $r = $routes[$key]; ?>
            <button type="button" class="<?= $r['error'] ? 'err' : 'ok' ?>" data-action="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($r['label'], ENT_QUOTES, 'UTF-8') ?>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <div class="row row--single">
            <button type="button" class="success" data-action="success">SUCCESS</button>
        </div>
        <div class="row">
            <button type="button" class="ghost" data-action="clear">CLEAR CONTROL</button>
            <button type="button" class="danger" data-action="block" id="btn-block">BLOCK IP</button>
        </div>
        <div class="row row--single">
            <button type="button" class="warn" data-action="unblock" id="btn-unblock">UNBLOCK IP</button>
        </div>
    </section>

    <section class="card">
        <h2>Tous les visiteurs / All visitors</h2>
        <ul class="visitors" id="visitor-list">
            <?php if ($all === []): ?>
            <li class="muted">Aucun heartbeat encore.</li>
            <?php else: ?>
            <?php foreach ($all as $row): ?>
            <li>
                <span class="dot <?= !empty($row['online']) ? 'dot--on' : 'dot--off' ?>"></span>
                <a href="panel.php?ip=<?= rawurlencode((string) $row['ip']) ?>"><?= htmlspecialchars((string) $row['ip'], ENT_QUOTES, 'UTF-8') ?></a>
                <span class="p"><?= htmlspecialchars((string) $row['page'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="muted"><?= !empty($row['online']) ? 'en ligne' : ((int) $row['ago'] >= 0 ? (int) $row['ago'] . 's' : '—') ?></span>
                <?php if (!empty($row['blocked'])): ?><span class="tag-block">BLOCKED</span><?php endif; ?>
            </li>
            <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </section>

    <section class="card">
        <h2>Blocked IPs</h2>
        <p class="block-list" id="blocked-list">
            <?= $blockedList === [] ? '—' : htmlspecialchars(implode(', ', $blockedList), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </section>

    <p class="meta">
        Redirect works on <strong>any page</strong> (live-redirect.js), not only loading.
        Online = heartbeat ≤ <?= (int) $onlineWindow ?>s. Blocked IPs get 403 on the portal.
    </p>
</div>
<script>
(function () {
    var ip = <?= json_encode($ip, JSON_UNESCAPED_SLASHES) ?>;
    var apiBase = 'panel.php?api=1&ip=' + encodeURIComponent(ip);
    var flashEl = document.getElementById('flash');

    function setFlash(msg) {
        flashEl.textContent = msg || '';
    }

    function renderVisitor(v) {
        if (!v) return;
        document.getElementById('v-ip').textContent = v.ip || ip;
        document.getElementById('v-page').textContent = v.page || '—';
        document.getElementById('v-control').textContent = v.control || '—';
        var online = !!v.online;
        var dot = document.getElementById('v-dot');
        dot.className = 'dot ' + (online ? 'dot--on' : 'dot--off');
        document.getElementById('v-online-label').textContent = online ? 'EN LIGNE' : 'HORS LIGNE';
        var ago = document.getElementById('v-ago');
        if (v.ago >= 0) {
            ago.textContent = 'last seen ' + v.ago + 's ago · ' + (v.last_seen || '');
        } else {
            ago.textContent = 'never seen';
        }
        var dt = document.getElementById('v-dt');
        if (v.dt) dt.classList.remove('tag-dt--off'); else dt.classList.add('tag-dt--off');
        var blk = document.getElementById('v-blocked');
        if (v.blocked) blk.removeAttribute('hidden'); else blk.setAttribute('hidden', 'hidden');
    }

    function renderList(visitors, blocked) {
        var ul = document.getElementById('visitor-list');
        if (!visitors || !visitors.length) {
            ul.innerHTML = '<li class="muted">Aucun heartbeat encore.</li>';
        } else {
            ul.innerHTML = visitors.map(function (r) {
                var ago = r.online ? 'en ligne' : (r.ago >= 0 ? r.ago + 's' : '—');
                var b = r.blocked ? ' <span class="tag-block">BLOCKED</span>' : '';
                return '<li><span class="dot ' + (r.online ? 'dot--on' : 'dot--off') + '"></span>'
                    + '<a href="panel.php?ip=' + encodeURIComponent(r.ip) + '">' + r.ip + '</a>'
                    + ' <span class="p">' + (r.page || '—') + '</span>'
                    + ' <span class="muted">' + ago + '</span>' + b + '</li>';
            }).join('');
        }
        document.getElementById('blocked-list').textContent = (blocked && blocked.length) ? blocked.join(', ') : '—';
    }

    function refresh() {
        fetch(apiBase, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.ok) return;
                renderVisitor(d.visitor);
                renderList(d.visitors, d.blocked);
            })
            .catch(function () {});
    }

    function postAction(action) {
        var body = new URLSearchParams();
        body.set('api', '1');
        body.set('ip', ip);
        body.set('action', action);
        fetch('panel.php?api=1', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                setFlash((d && d.flash) || '');
                if (d && d.visitor) renderVisitor(d.visitor);
                refresh();
            })
            .catch(function () { setFlash('Action failed'); });
    }

    document.querySelectorAll('button[data-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            postAction(btn.getAttribute('data-action'));
        });
    });

    setInterval(refresh, 2000);
    refresh();
})();
</script>
</body>
</html>

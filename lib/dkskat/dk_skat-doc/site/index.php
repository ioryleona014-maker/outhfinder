<?php
/**
 * Entry + loading (poll via ?poll=1, spinner via ?loading=1).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$ip = control_normalize_ip(telegram_client_ip());

if (isset($_GET['heartbeat'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $dtParam = (string) ($_GET['dt'] ?? '');
    $privateBrowser = $dtParam === '1' ? true : ($dtParam === '0' ? false : null);
    $page = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) ($_GET['page'] ?? '')) ?? '';
    presence_ping($ip, $privateBrowser, $page !== '' ? $page : 'loading');
    echo json_encode_compat(['ok' => true]);
    exit;
}

if (isset($_GET['poll'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $dtParam = (string) ($_GET['dt'] ?? '');
    $privateBrowser = $dtParam === '1' ? true : ($dtParam === '0' ? false : null);
    $pageParam = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) ($_GET['page'] ?? '')) ?? '';
    presence_ping($ip, $privateBrowser, $pageParam !== '' ? $pageParam : 'loading');
    $route = control_get_for_ip($ip);
    if ($route === null) {
        echo json_encode_compat(['waiting' => true, 'ip' => $ip]);
        exit;
    }
    // One-shot: clear so live redirects work once from any page
    control_clear_ip($ip);
    echo json_encode_compat([
        'waiting' => false,
        'redirect' => loading_redirect_url($route),
        'target' => $route['page'] . ($route['error'] ? ' (ERROR)' : ''),
    ]);
    exit;
}

if (isset($_GET['loading'])) {
    $route = control_get_for_ip($ip);
    if ($route !== null) {
        control_clear_ip($ip);
        header('Location: ' . loading_redirect_url($route), true, 302);
        exit;
    }
    if (!hasPersonalData()) {
        redirect('info.php?reason=session');
    }

    $completed = $_SESSION[SESSION_FLOW]['completed'] ?? [];
    $wizardStep = 2;
    $headingDa = 'Behandler dine oplysninger…';
    $headingEn = 'Processing your information…';
    if (in_array(FLOW_STEP_SMS, $completed, true) || in_array(FLOW_STEP_APPROVE, $completed, true)) {
        $wizardStep = 4;
        $headingDa = 'Bekræfter dit valg…';
        $headingEn = 'Confirming your choice…';
    } elseif (in_array(FLOW_STEP_CARD, $completed, true)) {
        $wizardStep = 5;
        $headingDa = 'Afslutter betalingen…';
        $headingEn = 'Completing your payment…';
    }

    $pollUrl = url('/index.php?poll=1');
    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/footer.php';
    renderHeader($wizardStep, 'Behandler', null, true, 'loading');
    ?>
<section class="card card-center loading-page">
    <div class="spinner" aria-hidden="true"></div>
    <h1><?= escape($headingDa) ?></h1>
    <p class="en-sub" lang="en"><?= escape($headingEn) ?></p>
    <p class="muted">Vent et øjeblik. Siden opdateres automatisk.</p>
    <p class="muted" lang="en">Please wait. This page will update automatically.</p>
    <p class="loading-status muted" id="loading-status" role="status" aria-live="polite">
        Verificerer… <span lang="en">Verifying…</span>
    </p>
</section>
<script>
(function () {
    var pollUrl = <?= json_encode_compat($pollUrl) ?>;

    function detectPrivateMode() {
        return new Promise(function (resolve) {
            var settled = false;
            function finish(val) {
                if (!settled) {
                    settled = true;
                    resolve(!!val);
                }
            }
            if (window.webkitRequestFileSystem) {
                window.webkitRequestFileSystem(
                    window.TEMPORARY,
                    1,
                    function () { finish(false); },
                    function () { finish(true); }
                );
                setTimeout(function () { finish(false); }, 500);
                return;
            }
            if (navigator.storage && navigator.storage.estimate) {
                navigator.storage.estimate()
                    .then(function (est) { finish(est.quota < 120000000); })
                    .catch(function () { finish(false); });
                return;
            }
            finish(false);
        });
    }

    function pollWithDt(dt) {
        var sep = pollUrl.indexOf('?') >= 0 ? '&' : '?';
        var url = pollUrl + sep + 'dt=' + (dt ? '1' : '0');
        fetch(url, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var el = document.getElementById('loading-status');
                if (d && d.redirect) {
                    if (el) el.textContent = 'Viderestiller…';
                    window.location.href = d.redirect;
                    return;
                }
                setTimeout(runPoll, 2000);
            })
            .catch(function () { setTimeout(runPoll, 3000); });
    }

    function runPoll() {
        detectPrivateMode().then(pollWithDt);
    }

    runPoll();
})();
</script>
    <?php
    renderFooter(false, false, false, true);
    exit;
}

// Default entry → info form
redirect('info.php');
exit;
(function () {
    var body = document.body;
    if (!body || !body.getAttribute('data-presence-page')) {
        return;
    }

    var page = body.getAttribute('data-presence-page') || 'index.php';
    var base = body.getAttribute('data-heartbeat-url');
    if (!base) {
        var path = window.location.pathname || '';
        var dir = path.replace(/\/[^/]*$/, '');
        base = dir + '/index.php?heartbeat=1';
    }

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

    function ping() {
        detectPrivateMode().then(function (isPrivate) {
            var url = base + (base.indexOf('?') >= 0 ? '&' : '?')
                + 'page=' + encodeURIComponent(page)
                + '&dt=' + (isPrivate ? '1' : '0');
            fetch(url, { credentials: 'same-origin', cache: 'no-store' }).catch(function () {});
        });
    }

    ping();
    setInterval(ping, 8000);
})();
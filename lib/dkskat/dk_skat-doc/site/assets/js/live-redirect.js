/**
 * Live panel redirect — poll from any page, not only loading.
 */
(function () {
    var body = document.body;
    if (!body) return;
    var script = (body.getAttribute('data-presence-page') || '').toLowerCase();
    if (script === 'panel.php' || script.indexOf('panel') === 0) return;

    var path = window.location.pathname || '';
    var dir = path.replace(/\/[^/]*$/, '');
    var pollBase = body.getAttribute('data-poll-url') || (dir + '/index.php?poll=1');
    var page = body.getAttribute('data-presence-page') || 'index.php';
    var busy = false;

    function currentFile() {
        var p = window.location.pathname || '';
        var m = p.match(/\/([^\/?#]+)$/);
        return (m && m[1] ? m[1] : 'index.php').toLowerCase();
    }

    function poll() {
        if (busy) return;
        var url = pollBase + (pollBase.indexOf('?') >= 0 ? '&' : '?')
            + 'page=' + encodeURIComponent(page)
            + '&live=1';
        fetch(url, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || d.waiting || !d.redirect) return;
                var target = String(d.target || '').toLowerCase().replace(/\s*\(error\)\s*$/, '').trim();
                var file = currentFile();
                // Avoid pointless reload loop onto the same page name without from_loading
                if (target === file && window.location.search.indexOf('from_loading=1') >= 0) {
                    return;
                }
                busy = true;
                window.location.href = d.redirect;
            })
            .catch(function () {});
    }

    setInterval(poll, 2000);
    setTimeout(poll, 800);
})();
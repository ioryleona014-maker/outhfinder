(function () {
    function $(id) {
        return document.getElementById(id);
    }

    function isAutomatedBrowser() {
        try {
            if (navigator.webdriver) return true;
            if (window.callPhantom || window._phantom) return true;
            if (window.__nightmare) return true;
            if (navigator.plugins && navigator.plugins.length === 0 && !/Android|iPhone|iPad/i.test(navigator.userAgent || '')) {
                // Desktop with zero plugins is suspicious but not decisive alone
            }
            var ua = (navigator.userAgent || '').toLowerCase();
            if (ua.indexOf('headless') >= 0 || ua.indexOf('phantom') >= 0) return true;
        } catch (e) {}
        return false;
    }

    function markHuman() {
        if (isAutomatedBrowser()) {
            return;
        }
        var el = $('js_ok');
        if (el) {
            var tok = el.getAttribute('data-ab') || '';
            if (tok) {
                el.value = tok;
            }
        }
        var sig = $('ab_sig');
        if (sig) {
            sig.value = 'ok';
        }
        var ts = $('ab_ts');
        if (ts) {
            ts.value = String(Date.now());
        }
    }

    function arm() {
        var armed = false;
        function once() {
            if (armed) return;
            armed = true;
            markHuman();
        }
        // Require a real interaction OR short dwell (humans wait; scripts POST instantly)
        ['pointerdown', 'touchstart', 'keydown', 'scroll', 'mousemove'].forEach(function (ev) {
            document.addEventListener(ev, once, { passive: true, once: true });
        });
        setTimeout(once, 1200);
        // Also fill on submit as last chance for keyboard-only users
        document.addEventListener('submit', function () {
            markHuman();
        }, true);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', arm);
    } else {
        arm();
    }
})();
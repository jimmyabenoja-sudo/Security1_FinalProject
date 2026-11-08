(function () {
    'use strict';

    var config = window.REALESTATE_SESSION;
    if (!config || !config.idleTimeout) {
        return;
    }

    var idleTimeout = Math.max(1, parseInt(config.idleTimeout, 10) || 0);
    var warningSeconds = Math.max(0, Math.min(
        parseInt(config.warningSeconds, 10) || 0,
        Math.max(0, idleTimeout - 1)
    ));
    var pingUrl = config.pingUrl || 'session_ping.php';
    var logoutUrl = config.logoutUrl || 'logout.php?timeout=1';
    var manualLogoutUrl = config.manualLogoutUrl || 'logout.php';
    var loginUrl = config.loginUrl || 'login.php';

    var lastActivity = Date.now();
    var lastPing = 0;
    var pingInFlight = false;
    var warningEl = null;
    var countdownEl = null;
    var redirecting = false;

    function remainingSeconds() {
        var elapsed = Math.floor((Date.now() - lastActivity) / 1000);
        return Math.max(0, idleTimeout - elapsed);
    }

    function formatSeconds(total) {
        total = Math.max(0, Math.floor(total));
        var minutes = Math.floor(total / 60);
        var seconds = total % 60;

        return minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
    }

    function redirectToLogin() {
        if (redirecting) {
            return;
        }

        redirecting = true;
        window.location.href = loginUrl;
    }

    function redirectToLogout() {
        if (redirecting) {
            return;
        }

        redirecting = true;
        window.location.href = logoutUrl;
    }

    function ping() {
        if (redirecting || pingInFlight) {
            return;
        }

        var now = Date.now();
        if (now - lastPing < 15000) {
            return;
        }

        lastPing = now;
        pingInFlight = true;

        fetch(pingUrl, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(function (response) {
                if (response.status === 401) {
                    redirectToLogin();
                    return null;
                }

                if (!response.ok) {
                    throw new Error('Session ping failed');
                }

                return response.json();
            })
            .then(function (data) {
                if (!data) {
                    return;
                }

                if (data.expired || !data.authenticated) {
                    redirectToLogin();
                    return;
                }

                lastActivity = Date.now();
            })
            .catch(function () {
                // The server still enforces the timeout. A transient network
                // error should not immediately sign the user out.
            })
            .finally(function () {
                pingInFlight = false;
            });
    }

    function ensureWarning() {
        if (warningEl) {
            return;
        }

        warningEl = document.createElement('div');
        warningEl.id = 'sessionTimeoutWarning';
        warningEl.className = 'session-timeout-warning';
        warningEl.setAttribute('role', 'alertdialog');
        warningEl.setAttribute('aria-modal', 'true');
        warningEl.setAttribute('aria-labelledby', 'sessionTimeoutTitle');
        warningEl.setAttribute('aria-hidden', 'true');
        warningEl.innerHTML = ''
            + '<div class="session-timeout-card">'
            + '  <h2 id="sessionTimeoutTitle">Are you still there?</h2>'
            + '  <p>Your session will expire in <strong id="sessionTimeoutCountdown">0:00</strong> due to inactivity.</p>'
            + '  <div class="session-timeout-actions">'
            + '    <button type="button" class="btn btn-primary" id="sessionStayBtn">Stay signed in</button>'
            + '    <a class="btn btn-secondary" href="' + manualLogoutUrl + '">Log out now</a>'
            + '  </div>'
            + '</div>';

        document.body.appendChild(warningEl);
        countdownEl = document.getElementById('sessionTimeoutCountdown');

        var stayButton = document.getElementById('sessionStayBtn');
        if (stayButton) {
            stayButton.addEventListener('click', function () {
                lastActivity = Date.now();
                hideWarning();
                ping();
            });
        }
    }

    function showWarning(secondsLeft) {
        ensureWarning();
        if (countdownEl) {
            countdownEl.textContent = formatSeconds(secondsLeft);
        }
        warningEl.classList.add('is-visible');
        warningEl.setAttribute('aria-hidden', 'false');
    }

    function hideWarning() {
        if (!warningEl) {
            return;
        }

        warningEl.classList.remove('is-visible');
        warningEl.setAttribute('aria-hidden', 'true');
    }

    function onActivity(event) {
        if (redirecting) {
            return;
        }

        // Do not race a Log-out link with a session ping. The ping would
        // arrive after logout.php destroys the session and redirect the user
        // to the inactivity message instead of the normal logout destination.
        if (event && event.type === 'click') {
            var target = event.target;
            var link = target && target.closest ? target.closest('a') : null;
            var href = link ? (link.getAttribute('href') || '') : '';

            if (/(^|\/)logout\.php(?:[?#]|$)/.test(href)) {
                return;
            }
        }

        lastActivity = Date.now();
        hideWarning();
        ping();
    }

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart', 'pointerdown'].forEach(function (eventName) {
        document.addEventListener(eventName, onActivity, { passive: true });
    });

    function tick() {
        if (redirecting) {
            return;
        }

        var remaining = remainingSeconds();

        if (remaining <= 0) {
            redirectToLogout();
            return;
        }

        if (remaining <= warningSeconds) {
            showWarning(remaining);
        } else {
            hideWarning();
        }

        window.setTimeout(tick, 1000);
    }

    // After logout, do not let the browser restore a protected page from the
    // back/forward cache. Reloading makes the server check the session again.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    // Once the page is leaving, ignore any in-flight ping responses.
    window.addEventListener('pagehide', function () {
        redirecting = true;
    });

    tick();
})();

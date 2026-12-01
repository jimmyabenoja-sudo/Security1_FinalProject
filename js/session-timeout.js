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

    // Keep the server's activity timestamp fresh enough for short idle
    // timeouts (for example 15 seconds) without pinging on every event.
    var pingInterval = Math.min(15000, Math.max(1000, Math.floor(idleTimeout * 1000 / 15)));

    var lastActivity = Date.now();
    var lastPing = 0;
    var pingInFlight = false;
    var pendingStay = false;
    var warningEl = null;
    var countdownEl = null;
    var stayButtonEl = null;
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

    function ping(force, action) {
        if (redirecting) {
            return;
        }

        if (pingInFlight) {
            // A normal ping is already refreshing the session. A "stay"
            // request must not be dropped, so queue it for when that finishes.
            if (action === 'stay') {
                pendingStay = true;
            }
            return;
        }

        var now = Date.now();
        if (!force && now - lastPing < pingInterval) {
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
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: action === 'stay' ? 'action=stay' : ''
        })
            .then(function (response) {
                if (response.status === 401) {
                    // If the person just chose "Stay signed in", the queued
                    // stay request (with its small grace window) gets a chance
                    // to renew the session instead of sending them to login.
                    if (!pendingStay) {
                        redirectToLogin();
                    }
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
                    if (!pendingStay) {
                        redirectToLogin();
                    }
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

                if (pendingStay && !redirecting) {
                    pendingStay = false;
                    ping(true, 'stay');
                }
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
        stayButtonEl = stayButton;
        if (stayButton) {
            stayButton.addEventListener('click', function () {
                lastActivity = Date.now();
                hideWarning();
                // The explicit choice renews the session on the server and
                // never sends the person to the login page.
                ping(true, 'stay');
            });
        }

        // Keep keyboard focus inside the dialog so the page behind it cannot
        // be operated while the user has not made a choice.
        warningEl.addEventListener('keydown', function (event) {
            if (event.key !== 'Tab') {
                return;
            }

            var focusables = warningEl.querySelectorAll('button, a[href]');
            if (!focusables.length) {
                return;
            }

            var first = focusables[0];
            var last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    function showWarning(secondsLeft) {
        ensureWarning();

        var wasVisible = warningEl.classList.contains('is-visible');

        if (countdownEl) {
            countdownEl.textContent = formatSeconds(secondsLeft);
        }
        warningEl.classList.add('is-visible');
        warningEl.setAttribute('aria-hidden', 'false');

        // Put the choice in front of the user: the dialog is now modal, so
        // only an explicit "Stay signed in" keeps the session alive.
        if (!wasVisible && stayButtonEl) {
            stayButtonEl.focus();
        }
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

        // Once the "Are you still there?" dialog is open, no other input may
        // extend the session. The user has to choose: click "Stay signed in",
        // click "Log out now", or let the countdown reach zero and be signed
        // out automatically.
        if (warningEl && warningEl.classList.contains('is-visible')) {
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

    // Only deliberate input keeps the session alive. Pointer movement alone is
    // not activity, so the "Are you still there?" warning still appears when the
    // mouse is merely moved around the page.
    ['keydown', 'click', 'scroll', 'touchstart', 'pointerdown'].forEach(function (eventName) {
        document.addEventListener(eventName, onActivity, { passive: true });
    });

    function syncWarning() {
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
    }

    function tick() {
        if (redirecting) {
            return;
        }

        syncWarning();
        window.setTimeout(tick, 1000);
    }

    // Background tabs throttle timers, so re-check the clock as soon as the
    // page becomes visible again instead of waiting for the next tick.
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            syncWarning();
        }
    });

    window.addEventListener('focus', syncWarning);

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

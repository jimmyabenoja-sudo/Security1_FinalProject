/**
 * Admin security monitoring dashboard.
 *
 * The page is server-rendered for the initial view. This script keeps the
 * summary, chart, top IPs, flags, and recent events current by polling the JSON
 * endpoint every 60 seconds. All log-derived values are inserted with
 * textContent / DOM nodes, never as raw HTML.
 */
(function () {
    'use strict';

    var config = window.ADMIN_MONITORING || {};
    var initial = config.initial || {};
    var endpoint = config.endpoint || 'admin_dashboard_data.php';
    var refreshInterval = 60000;
    var chart = null;
    var refreshing = false;
    var stopped = false;

    function byId(id) {
        return document.getElementById(id);
    }

    function setText(id, value) {
        var node = byId(id);

        if (node) {
            node.textContent = String(value);
        }
    }

    function formatNumber(value) {
        var number = Number(value);

        if (!isFinite(number)) {
            return '0';
        }

        return number.toLocaleString();
    }

    function setStatus(message, tone) {
        var node = byId('monitoring-refresh-status');

        if (!node) {
            return;
        }

        node.textContent = message;
        node.className = 'security-live-status security-live-status-' + (tone || 'muted');
    }

    function clearNode(node) {
        while (node && node.firstChild) {
            node.removeChild(node.firstChild);
        }
    }

    function element(tag, className, text) {
        var node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined && text !== null) {
            node.textContent = String(text);
        }

        return node;
    }

    function emptyRow(columnCount, message) {
        var row = document.createElement('tr');
        var cell = element('td', 'security-empty-cell', message);
        cell.colSpan = columnCount;
        row.appendChild(cell);

        return row;
    }

    function mutedDash() {
        return element('span', 'security-muted', '\u2014');
    }

    function initChart(hourly) {
        var canvas = byId('failedLoginsChart');
        var fallback = byId('chart-fallback');

        if (!canvas) {
            return;
        }

        if (typeof window.Chart === 'undefined') {
            if (fallback) {
                fallback.hidden = false;
            }

            return;
        }

        if (fallback) {
            fallback.hidden = true;
        }

        var labels = (hourly || []).map(function (bucket) {
            return bucket.label;
        });
        var counts = (hourly || []).map(function (bucket) {
            return Number(bucket.count) || 0;
        });

        if (chart) {
            chart.data.labels = labels;
            chart.data.datasets[0].data = counts;
            chart.update();
            return;
        }

        chart = new window.Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Failed log-ins',
                    data: counts,
                    backgroundColor: 'rgba(220, 38, 38, 0.72)',
                    hoverBackgroundColor: 'rgba(185, 28, 28, 0.9)',
                    borderColor: '#b91c1c',
                    borderWidth: 1,
                    borderRadius: 5,
                    maxBarThickness: 30
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 250
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                var value = context.parsed.y || 0;
                                return value + (value === 1 ? ' failed log-in' : ' failed log-ins');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#64748b',
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 12,
                            font: {
                                size: 10
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 1,
                        ticks: {
                            precision: 0,
                            color: '#64748b'
                        },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.18)'
                        }
                    }
                }
            }
        });
    }

    function renderSummary(summary) {
        summary = summary || {};

        setText('summary-login-success', formatNumber(summary.login_success));
        setText('summary-login-failed', formatNumber(summary.login_failed));
        setText('summary-accounts-locked', formatNumber(summary.accounts_locked));
        setText('summary-ips-blocked', formatNumber(summary.ips_blocked));
        setText('summary-otp-sent', formatNumber(summary.otp_sent));
        setText('summary-otp-failed', formatNumber(summary.otp_failed));
        setText('summary-otp-total', formatNumber(summary.otp_total));
        setText('summary-alert-sent', formatNumber(summary.alert_emails_sent));
        setText('summary-events-today', formatNumber(summary.events_today));
        setText('summary-alert-failed-foot', 'Failed today: ' + formatNumber(summary.alert_emails_failed));
    }

    function renderTopIps(rows) {
        var body = byId('top-ips-body');

        if (!body) {
            return;
        }

        clearNode(body);
        rows = rows || [];

        if (!rows.length) {
            body.appendChild(emptyRow(4, 'No failed sign-ins or denied admin attempts in the last 24 hours.'));
            return;
        }

        rows.forEach(function (row) {
            var tr = document.createElement('tr');

            var ipCell = document.createElement('td');
            ipCell.appendChild(element('code', 'security-ip', row.ip_address || 'Unknown'));

            var failuresCell = document.createElement('td');
            failuresCell.appendChild(element('strong', '', formatNumber(row.failures)));

            var lastSeenCell = element('td', 'security-nowrap', row.last_seen_display || row.last_seen || '\u2014');

            var blockedCell = document.createElement('td');

            if (row.blocked) {
                blockedCell.appendChild(element('span', 'security-badge security-badge-danger', 'Blocked'));
                if (row.blocked_until_display) {
                    blockedCell.appendChild(document.createTextNode(' '));
                    blockedCell.appendChild(element('span', 'security-muted', 'until ' + row.blocked_until_display));
                }
            } else {
                blockedCell.appendChild(element('span', 'security-badge security-badge-neutral', 'No'));
            }

            tr.appendChild(ipCell);
            tr.appendChild(failuresCell);
            tr.appendChild(lastSeenCell);
            tr.appendChild(blockedCell);
            body.appendChild(tr);
        });
    }

    function renderFlags(flags) {
        var list = byId('flags-list');

        if (!list) {
            return;
        }

        clearNode(list);
        flags = flags || [];

        if (!flags.length) {
            list.appendChild(element('div', 'security-empty', 'No flags have been raised yet.'));
            return;
        }

        flags.forEach(function (flag) {
            var card = element('div', 'security-flag');
            var head = element('div', 'security-flag-head');
            var tone = flag.severity_tone || String(flag.severity || 'low').toLowerCase();
            var severityLabel = String(flag.severity || 'low');
            severityLabel = severityLabel.charAt(0).toUpperCase() + severityLabel.slice(1);

            head.appendChild(element('span', 'security-severity security-severity-' + tone, severityLabel));

            if (flag.flag_type) {
                head.appendChild(element('span', 'security-flag-type', flag.flag_type));
            }

            card.appendChild(head);
            card.appendChild(element('div', 'security-flag-title', flag.title || 'Security flag'));

            if (flag.details_text) {
                card.appendChild(element('p', 'security-flag-details', flag.details_text));
            }

            var meta = element('div', 'security-flag-meta');

            if (flag.ip_address) {
                var ipMeta = document.createElement('span');
                ipMeta.appendChild(document.createTextNode('IP '));
                ipMeta.appendChild(element('code', 'security-ip', flag.ip_address));
                meta.appendChild(ipMeta);
            }

            if (flag.username) {
                meta.appendChild(element('span', '', 'User ' + flag.username));
            }

            meta.appendChild(element('span', '', flag.time_display || flag.created_at || '\u2014'));
            card.appendChild(meta);
            list.appendChild(card);
        });
    }

    function renderEvents(events) {
        var body = byId('events-body');

        if (!body) {
            return;
        }

        clearNode(body);
        events = events || [];

        setText('event-count', formatNumber(events.length) + ' shown');

        if (!events.length) {
            body.appendChild(emptyRow(5, 'No events match the current filters.'));
            return;
        }

        events.forEach(function (event) {
            var tr = document.createElement('tr');

            tr.appendChild(element('td', 'security-nowrap', event.time_display || event.created_at || '\u2014'));

            var eventCell = document.createElement('td');
            eventCell.appendChild(element(
                'span',
                'security-event-badge security-tone-' + (event.tone || 'neutral'),
                event.action || 'UNKNOWN'
            ));
            tr.appendChild(eventCell);

            var usernameCell = document.createElement('td');
            if (event.username) {
                usernameCell.textContent = event.username;
            } else {
                usernameCell.appendChild(mutedDash());
            }
            tr.appendChild(usernameCell);

            var ipCell = document.createElement('td');
            if (event.ip_address) {
                ipCell.appendChild(element('code', 'security-ip', event.ip_address));
            } else {
                ipCell.appendChild(mutedDash());
            }
            tr.appendChild(ipCell);

            var detailsCell = element('td', 'security-event-details-cell');

            if (event.details_text) {
                var details = document.createElement('details');
                details.className = 'security-details';
                details.appendChild(element('summary', '', 'Details'));
                details.appendChild(element('pre', '', event.details_text));
                detailsCell.appendChild(details);
            } else {
                detailsCell.appendChild(mutedDash());
            }

            if (event.user_agent) {
                var agent = element('div', 'security-user-agent', event.user_agent);
                agent.title = event.user_agent;
                detailsCell.appendChild(agent);
            }

            tr.appendChild(detailsCell);
            body.appendChild(tr);
        });
    }

    function refresh() {
        if (refreshing || stopped) {
            return;
        }

        refreshing = true;
        setStatus('Refreshing…', 'muted');

        fetch(endpoint + window.location.search, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json'
            }
        })
            .then(function (response) {
                if (response.status === 403) {
                    stopped = true;
                    setStatus('Session expired — sign in again.', 'danger');
                    return null;
                }

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                return response.json();
            })
            .then(function (payload) {
                if (!payload) {
                    return;
                }

                if (payload.ok !== true) {
                    stopped = true;
                    setStatus('Session expired — sign in again.', 'danger');
                    return;
                }

                renderSummary(payload.summary);
                initChart(payload.hourly_failures || []);
                renderTopIps(payload.top_ips || []);
                renderFlags(payload.flags || []);
                renderEvents(payload.events || []);

                setText('monitoring-last-updated', payload.generated_at_display || payload.generated_at || 'just now');
                setStatus('Live · next refresh in 60s', 'ok');
            })
            .catch(function (error) {
                setStatus('Refresh failed. Retrying in 60s.', 'danger');
                if (window.console && console.warn) {
                    console.warn('Security dashboard refresh failed:', error);
                }
            })
            .finally(function () {
                refreshing = false;
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initChart(initial.hourly_failures || []);
        setStatus('Live · next refresh in 60s', 'ok');

        var refreshButton = byId('security-refresh-now');
        if (refreshButton) {
            refreshButton.addEventListener('click', refresh);
        }

        window.setInterval(refresh, refreshInterval);
    });

    // Exposed for manual smoke-testing from the browser console.
    window.AdminMonitoring = {
        refresh: refresh
    };
}());

<?php
/**
 * Admin security monitoring dashboard.
 *
 * Access: accounts with users.role = 'admin', signed in through the same
 * login.php + email OTP flow as buyers and sellers. The page itself is
 * read-only. Opening it appends ADMIN_VIEWED_DASHBOARD; a non-admin attempt
 * appends ADMIN_ACCESS_DENIED.
 */

$page_title = 'Security Monitoring';

// The dashboard handles its own idle-timeout check so an unauthorized request
// can still render the 403 view and write ADMIN_ACCESS_DENIED.
define('SESSION_SECURITY_NO_ENFORCE', true);

require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/admin_monitoring.php';

session_security_no_cache_headers();

$admin_status = admin_session_status($conn, true);

if (!$admin_status['ok']) {
    admin_log_access_denied($conn, $admin_status['reason']);

    if ($admin_status['expired']) {
        admin_logout_session();
    }

    http_response_code(403);
    $page_title = 'Access Denied';
    $show_admin_nav = false;
    include 'includes/admin_header.php';
    ?>
    <div class="admin-card security-denied-card">
        <div class="security-denied-mark">403</div>
        <h1>Access denied</h1>
        <p>You do not have permission to view the security monitoring dashboard.</p>
        <p class="security-denied-note">
            Only accounts with the administrator role can open this page. This attempt has been logged.
            Administrators sign in through the same login page as buyers and sellers, with email OTP verification.
        </p>
        <div class="security-denied-actions">
            <a class="btn btn-primary" href="index.php">Return to site</a>
            <a class="btn btn-secondary" href="login.php">Sign in</a>
        </div>
    </div>
    <?php
    include 'includes/admin_footer.php';
    exit();
}

$filters = [
    'from' => trim((string) ($_GET['from'] ?? '')),
    'to' => trim((string) ($_GET['to'] ?? '')),
    'event' => trim((string) ($_GET['event'] ?? '')),
    'username' => trim((string) ($_GET['username'] ?? '')),
    'ip' => trim((string) ($_GET['ip'] ?? '')),
];

// Watching the audit log is itself an audited event. This is an INSERT only.
activity_log($conn, 'ADMIN_VIEWED_DASHBOARD', [
    'user_id' => $_SESSION['user_id'] ?? null,
    'username' => $_SESSION['username'] ?? null,
    'role' => $_SESSION['role'] ?? null,
    'filters' => $filters,
], $_SESSION['user_id'] ?? null, $_SESSION['username'] ?? null);

$dashboard = admin_monitoring_payload($conn, $filters);
$summary = $dashboard['summary'];
$hourly = $dashboard['hourly_failures'];
$top_ips = $dashboard['top_ips'];
$flags = $dashboard['flags'];
$events = $dashboard['events'];
$event_types = $dashboard['event_types'];

$show_admin_nav = true;
include 'includes/admin_header.php';
?>

<div class="security-dashboard-head">
    <div class="security-dashboard-title">
        <div class="portal-tag security-tag">Security Monitoring</div>
        <h1>Activity Log Dashboard</h1>
        <p>Read-only view of sign-ins, OTP activity, lockouts, IP blocks, and alert emails.</p>
    </div>
    <div class="security-live-panel">
        <div class="security-live-row">
            <span class="security-live-dot" aria-hidden="true"></span>
            <strong>Live</strong>
            <span>Auto-refresh every 60s</span>
        </div>
        <div class="security-live-meta">
            Last updated: <span id="monitoring-last-updated"><?php echo htmlspecialchars($dashboard['generated_at_display']); ?></span>
        </div>
        <div class="security-live-status" id="monitoring-refresh-status">Waiting for first refresh…</div>
        <div class="security-live-events">
            Events today: <strong id="summary-events-today"><?php echo number_format((int) $summary['events_today']); ?></strong>
        </div>
        <button type="button" class="btn btn-secondary security-refresh-button" id="security-refresh-now">
            Refresh now
        </button>
    </div>
</div>

<div class="security-readonly-banner">
    <span class="security-readonly-lock" aria-hidden="true">&#128274;</span>
    Read-only: there are no edit, delete, or clear-log controls. Every event is appended to the audit trail.
</div>

<div class="admin-stat-grid security-summary-grid">
    <div class="admin-stat security-stat security-stat-success">
        <div class="admin-stat-label">Successful log-ins</div>
        <div class="admin-stat-value" id="summary-login-success"><?php echo number_format((int) $summary['login_success']); ?></div>
        <div class="admin-stat-foot">Today &middot; includes admin sign-ins</div>
    </div>
    <div class="admin-stat security-stat security-stat-danger">
        <div class="admin-stat-label">Failed log-ins</div>
        <div class="admin-stat-value" id="summary-login-failed"><?php echo number_format((int) $summary['login_failed']); ?></div>
        <div class="admin-stat-foot">Today &middot; includes admin failures</div>
    </div>
    <div class="admin-stat security-stat security-stat-warning">
        <div class="admin-stat-label">Accounts locked now</div>
        <div class="admin-stat-value" id="summary-accounts-locked"><?php echo number_format((int) $summary['accounts_locked']); ?></div>
        <div class="admin-stat-foot">Active database lockouts</div>
    </div>
    <div class="admin-stat security-stat security-stat-critical">
        <div class="admin-stat-label">IPs blocked now</div>
        <div class="admin-stat-value" id="summary-ips-blocked"><?php echo number_format((int) $summary['ips_blocked']); ?></div>
        <div class="admin-stat-foot">Active address blocks</div>
    </div>
    <div class="admin-stat security-stat security-stat-info">
        <div class="admin-stat-label">OTPs sent</div>
        <div class="admin-stat-value" id="summary-otp-sent"><?php echo number_format((int) $summary['otp_sent']); ?></div>
        <div class="admin-stat-foot">Today</div>
    </div>
    <div class="admin-stat security-stat security-stat-danger">
        <div class="admin-stat-label">OTPs failed</div>
        <div class="admin-stat-value" id="summary-otp-failed"><?php echo number_format((int) $summary['otp_failed']); ?></div>
        <div class="admin-stat-foot">Failed verification attempts today</div>
    </div>
    <div class="admin-stat security-stat security-stat-neutral">
        <div class="admin-stat-label">OTP total</div>
        <div class="admin-stat-value" id="summary-otp-total"><?php echo number_format((int) $summary['otp_total']); ?></div>
        <div class="admin-stat-foot">Sent + failed today</div>
    </div>
    <div class="admin-stat security-stat security-stat-success">
        <div class="admin-stat-label">Alert emails sent</div>
        <div class="admin-stat-value" id="summary-alert-sent"><?php echo number_format((int) $summary['alert_emails_sent']); ?></div>
        <div class="admin-stat-foot" id="summary-alert-failed-foot">
            Failed today: <?php echo number_format((int) $summary['alert_emails_failed']); ?>
        </div>
    </div>
</div>

<div class="security-card security-chart-card">
    <div class="security-card-head">
        <div>
            <h2>Failed log-ins per hour</h2>
            <p>Last 24 hours &middot; server time</p>
        </div>
        <div class="security-card-note">Includes admin sign-in failures</div>
    </div>
    <div class="security-chart-wrap">
        <canvas id="failedLoginsChart" role="img" aria-label="Bar chart of failed log-ins per hour for the last 24 hours"></canvas>
        <div class="security-empty" id="chart-fallback" hidden>Chart.js could not be loaded. The hourly data is still available in the audit log.</div>
    </div>
</div>

<div class="security-two-column">
    <div class="security-card">
        <div class="security-card-head">
            <div>
                <h2>Top IP addresses</h2>
                <p>Most failed sign-ins and denied admin attempts in 24 hours</p>
            </div>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table security-table">
                <thead>
                    <tr>
                        <th>IP address</th>
                        <th>Failures</th>
                        <th>Last seen</th>
                        <th>Blocked</th>
                    </tr>
                </thead>
                <tbody id="top-ips-body">
                    <?php if (!$top_ips): ?>
                        <tr>
                            <td colspan="4" class="security-empty-cell">No failed sign-ins or denied admin attempts in the last 24 hours.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($top_ips as $ip): ?>
                            <tr>
                                <td><code class="security-ip"><?php echo htmlspecialchars($ip['ip_address']); ?></code></td>
                                <td><strong><?php echo number_format((int) $ip['failures']); ?></strong></td>
                                <td class="security-nowrap"><?php echo htmlspecialchars($ip['last_seen_display']); ?></td>
                                <td>
                                    <?php if ($ip['blocked']): ?>
                                        <span class="security-badge security-badge-danger">Blocked</span>
                                        <?php if (!empty($ip['blocked_until_display'])): ?>
                                            <span class="security-muted">until <?php echo htmlspecialchars($ip['blocked_until_display']); ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="security-badge security-badge-neutral">No</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="security-card">
        <div class="security-card-head">
            <div>
                <h2>Flags</h2>
                <p>Findings written by the monitoring script</p>
            </div>
        </div>
        <div class="security-flag-list" id="flags-list">
            <?php if (!$flags): ?>
                <div class="security-empty">No flags have been raised yet.</div>
            <?php else: ?>
                <?php foreach ($flags as $flag): ?>
                    <div class="security-flag">
                        <div class="security-flag-head">
                            <span class="security-severity security-severity-<?php echo htmlspecialchars($flag['severity_tone']); ?>">
                                <?php echo htmlspecialchars(ucfirst($flag['severity'])); ?>
                            </span>
                            <span class="security-flag-type"><?php echo htmlspecialchars($flag['flag_type']); ?></span>
                        </div>
                        <div class="security-flag-title"><?php echo htmlspecialchars($flag['title']); ?></div>
                        <?php if (!empty($flag['details_text'])): ?>
                            <p class="security-flag-details"><?php echo htmlspecialchars($flag['details_text']); ?></p>
                        <?php endif; ?>
                        <div class="security-flag-meta">
                            <?php if (!empty($flag['ip_address'])): ?>
                                <span>IP <code class="security-ip"><?php echo htmlspecialchars($flag['ip_address']); ?></code></span>
                            <?php endif; ?>
                            <?php if (!empty($flag['username'])): ?>
                                <span>User <?php echo htmlspecialchars($flag['username']); ?></span>
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($flag['time_display']); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="security-card security-events-card">
    <div class="security-card-head">
        <div>
            <h2>Recent events</h2>
            <p>Latest 50 matching entries from the append-only activity log</p>
        </div>
        <div class="security-card-note" id="event-count"><?php echo number_format(count($events)); ?> shown</div>
    </div>

    <form method="get" action="admin_dashboard.php" class="security-filters">
        <div class="security-filter-field">
            <label for="filter-from">From date</label>
            <input type="date" id="filter-from" name="from" value="<?php echo htmlspecialchars($filters['from']); ?>">
        </div>
        <div class="security-filter-field">
            <label for="filter-to">To date</label>
            <input type="date" id="filter-to" name="to" value="<?php echo htmlspecialchars($filters['to']); ?>">
        </div>
        <div class="security-filter-field">
            <label for="filter-event">Event type</label>
            <select id="filter-event" name="event">
                <option value="">All events</option>
                <?php foreach ($event_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filters['event'] === $type ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($type); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="security-filter-field">
            <label for="filter-username">Username</label>
            <input type="text" id="filter-username" name="username" maxlength="50" placeholder="Exact username" value="<?php echo htmlspecialchars($filters['username']); ?>">
        </div>
        <div class="security-filter-field">
            <label for="filter-ip">IP address</label>
            <input type="text" id="filter-ip" name="ip" maxlength="45" placeholder="Exact IP" value="<?php echo htmlspecialchars($filters['ip']); ?>">
        </div>
        <div class="security-filter-actions">
            <button type="submit" class="btn btn-primary">Apply filters</button>
            <a class="btn btn-secondary" href="admin_dashboard.php">Reset</a>
        </div>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table security-table security-events-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Event</th>
                    <th>Username</th>
                    <th>IP address</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody id="events-body">
                <?php if (!$events): ?>
                    <tr>
                        <td colspan="5" class="security-empty-cell">No events match the current filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td class="security-nowrap"><?php echo htmlspecialchars($event['time_display']); ?></td>
                            <td>
                                <span class="security-event-badge security-tone-<?php echo htmlspecialchars($event['tone']); ?>">
                                    <?php echo htmlspecialchars($event['action']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($event['username'])): ?>
                                    <?php echo htmlspecialchars($event['username']); ?>
                                <?php else: ?>
                                    <span class="security-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($event['ip_address'])): ?>
                                    <code class="security-ip"><?php echo htmlspecialchars($event['ip_address']); ?></code>
                                <?php else: ?>
                                    <span class="security-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="security-event-details-cell">
                                <?php if (!empty($event['details_text'])): ?>
                                    <details class="security-details">
                                        <summary>Details</summary>
                                        <pre><?php echo htmlspecialchars($event['details_text']); ?></pre>
                                    </details>
                                <?php else: ?>
                                    <span class="security-muted">&mdash;</span>
                                <?php endif; ?>
                                <?php if (!empty($event['user_agent'])): ?>
                                    <div class="security-user-agent" title="<?php echo htmlspecialchars($event['user_agent']); ?>">
                                        <?php echo htmlspecialchars($event['user_agent']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
window.ADMIN_MONITORING = {
    endpoint: 'admin_dashboard_data.php',
    initial: <?php
        echo json_encode(
            $dashboard,
            JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
            | JSON_INVALID_UTF8_SUBSTITUTE
        );
    ?>
};
</script>
<script src="js/chart.umd.min.js"></script>
<script src="js/admin-monitoring.js?v=<?php echo filemtime(__DIR__ . '/js/admin-monitoring.js'); ?>"></script>
<?php include 'includes/admin_footer.php'; ?>

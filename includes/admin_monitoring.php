<?php
/**
 * Read-only security monitoring queries.
 *
 * Everything in this file is SELECT-only against activity_logs. The append-only
 * audit trail is written by includes/activity_log.php.
 */

require_once __DIR__ . '/activity_log.php';

function admin_monitoring_event_types_known()
{
    return [
        'LOGIN_SUCCESS',
        'LOGIN_FAILED',
        'LOGOUT',
        'ADMIN_LOGIN_SUCCESS',
        'ADMIN_LOGIN_FAILED',
        'ADMIN_ACCESS_DENIED',
        'ADMIN_VIEWED_DASHBOARD',
        'ADMIN_LOGOUT',
        'OTP_SENT',
        'OTP_VERIFIED',
        'OTP_FAILED',
        'ACCOUNT_LOCKED',
        'ALERT_EMAIL_SENT',
        'ALERT_EMAIL_FAILED',
        'IP_BLOCKED',
        'SECURITY_FLAG_CREATED',
        'USER_REGISTERED',
        'ACCOUNT_VERIFIED',
        'PASSWORD_CHANGED',
    ];
}

function admin_monitoring_event_types(PDO $conn)
{
    $types = admin_monitoring_event_types_known();

    try {
        $rows = $conn->query('SELECT DISTINCT action FROM activity_logs ORDER BY action ASC')
            ->fetchAll(PDO::FETCH_COLUMN);

        foreach ($rows as $action) {
            $action = trim((string) $action);

            if ($action !== '' && !in_array($action, $types, true)) {
                $types[] = $action;
            }
        }
    } catch (Throwable $e) {
        // Keep the built-in list when the table is unavailable.
    }

    sort($types);

    return $types;
}

function admin_monitoring_format_datetime($value)
{
    $value = trim((string) $value);

    if ($value === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    if ($timestamp === false) {
        return $value;
    }

    return date('M j, Y g:i A', $timestamp);
}

function admin_monitoring_details_text($details, $limit = 220)
{
    $details = trim((string) $details);

    if ($details === '') {
        return '';
    }

    $decoded = json_decode($details, true);

    if (is_array($decoded)) {
        $parts = [];

        foreach ($decoded as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            } elseif ($value === null) {
                $value = 'null';
            }

            $parts[] = $key . ': ' . (string) $value;
        }

        $details = implode(' · ', $parts);
    }

    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($details, 'UTF-8') > $limit) {
            return mb_substr($details, 0, $limit, 'UTF-8') . '…';
        }

        return $details;
    }

    if (strlen($details) > $limit) {
        return substr($details, 0, $limit) . '…';
    }

    return $details;
}

function admin_monitoring_event_tone($action)
{
    $action = strtoupper((string) $action);

    if (strpos($action, 'FAILED') !== false
        || strpos($action, 'DENIED') !== false
        || strpos($action, 'BLOCKED') !== false) {
        return 'danger';
    }

    if (strpos($action, 'SUCCESS') !== false || $action === 'OTP_VERIFIED') {
        return 'success';
    }

    if (strpos($action, 'LOCKED') !== false) {
        return 'warning';
    }

    if (strpos($action, 'OTP') !== false) {
        return 'info';
    }

    if (strpos($action, 'ADMIN') !== false) {
        return 'admin';
    }

    return 'neutral';
}

function admin_monitoring_severity_tone($severity)
{
    switch (strtolower((string) $severity)) {
        case 'critical':
            return 'critical';
        case 'high':
            return 'high';
        case 'medium':
            return 'medium';
        default:
            return 'low';
    }
}

function admin_monitoring_summary(PDO $conn)
{
    $summary = [
        'login_success' => 0,
        'login_failed' => 0,
        'accounts_locked' => 0,
        'ips_blocked' => 0,
        'otp_sent' => 0,
        'otp_failed' => 0,
        'otp_total' => 0,
        'alert_emails_sent' => 0,
        'alert_emails_failed' => 0,
        'events_today' => 0,
    ];

    try {
        $row = $conn->query(
            "SELECT
                SUM(action IN ('LOGIN_SUCCESS', 'ADMIN_LOGIN_SUCCESS')) AS login_success,
                SUM(action IN ('LOGIN_FAILED', 'ADMIN_LOGIN_FAILED')) AS login_failed,
                SUM(action = 'ALERT_EMAIL_SENT') AS alert_emails_sent,
                SUM(action = 'ALERT_EMAIL_FAILED') AS alert_emails_failed,
                COUNT(*) AS events_today
             FROM activity_logs
             WHERE created_at >= CURDATE()
               AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)"
        )->fetch(PDO::FETCH_ASSOC);

        if (is_array($row)) {
            foreach (['login_success', 'login_failed', 'alert_emails_sent', 'alert_emails_failed', 'events_today'] as $key) {
                $summary[$key] = (int) ($row[$key] ?? 0);
            }
        }
    } catch (Throwable $e) {
        // Leave zeroes when the audit table is unavailable.
    }

    try {
        $summary['accounts_locked'] = (int) $conn->query(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE locked_until IS NOT NULL AND locked_until > NOW()'
        )->fetchColumn();
    } catch (Throwable $e) {
        // Leave at zero.
    }

    try {
        $summary['ips_blocked'] = (int) $conn->query(
            'SELECT COUNT(*)
             FROM blocked_ips
             WHERE blocked_until IS NULL OR blocked_until > NOW()'
        )->fetchColumn();
    } catch (Throwable $e) {
        // Leave at zero.
    }

    // otp_codes.created_at is stored in UTC; the dashboard reports Asia/Manila
    // "today" because that is the application's operating timezone.
    try {
        $row = $conn->query(
            "SELECT COUNT(*) AS sent, COALESCE(SUM(attempts), 0) AS failed
             FROM otp_codes
             WHERE DATE(CONVERT_TZ(created_at, '+00:00', '+08:00')) = CURDATE()"
        )->fetch(PDO::FETCH_ASSOC);

        if (is_array($row)) {
            $summary['otp_sent'] = (int) ($row['sent'] ?? 0);
            $summary['otp_failed'] = (int) ($row['failed'] ?? 0);
            $summary['otp_total'] = $summary['otp_sent'] + $summary['otp_failed'];
        }
    } catch (Throwable $e) {
        // Leave at zero.
    }

    return $summary;
}

function admin_monitoring_hourly_failures(PDO $conn)
{
    $now_sql = date('Y-m-d H:i:s');

    try {
        $now_sql = (string) $conn->query('SELECT NOW()')->fetchColumn();
    } catch (Throwable $e) {
        // Fall back to PHP time.
    }

    $anchor = new DateTimeImmutable($now_sql);
    $anchor = $anchor->setTime((int) $anchor->format('H'), 0, 0);

    $buckets = [];

    for ($i = 23; $i >= 0; $i--) {
        $hour = $anchor->modify('-' . $i . ' hours');
        $key = $hour->format('Y-m-d H:00:00');
        $buckets[$key] = [
            'key' => $key,
            'label' => $hour->format('H:00'),
            'count' => 0,
        ];
    }

    try {
        $stmt = $conn->query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS hour_bucket,
                    COUNT(*) AS failures
             FROM activity_logs
             WHERE action IN ('LOGIN_FAILED', 'ADMIN_LOGIN_FAILED')
               AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
             GROUP BY hour_bucket
             ORDER BY hour_bucket ASC"
        );

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $key = (string) ($row['hour_bucket'] ?? '');

            if (isset($buckets[$key])) {
                $buckets[$key]['count'] = (int) $row['failures'];
            }
        }
    } catch (Throwable $e) {
        // Return an empty 24-hour series.
    }

    return array_values($buckets);
}

function admin_monitoring_ip_block(PDO $conn, $ip_address)
{
    try {
        $stmt = $conn->prepare(
            'SELECT blocked_until
             FROM blocked_ips
             WHERE ip_address = ?
               AND (blocked_until IS NULL OR blocked_until > NOW())
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([(string) $ip_address]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function admin_monitoring_top_ips(PDO $conn, $limit = 5)
{
    $limit = max(1, min(20, (int) $limit));
    $rows = [];

    try {
        $stmt = $conn->query(
            "SELECT ip_address,
                    COUNT(*) AS failures,
                    MIN(created_at) AS first_seen,
                    MAX(created_at) AS last_seen
             FROM activity_logs
             WHERE action IN ('LOGIN_FAILED', 'ADMIN_LOGIN_FAILED', 'ADMIN_ACCESS_DENIED')
               AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
               AND ip_address IS NOT NULL
               AND ip_address <> ''
             GROUP BY ip_address
             ORDER BY failures DESC, ip_address ASC
             LIMIT $limit"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }

    foreach ($rows as &$row) {
        $block = admin_monitoring_ip_block($conn, $row['ip_address']);
        $row['blocked'] = (bool) $block;
        $row['blocked_until'] = $block['blocked_until'] ?? null;
        $row['blocked_until_display'] = $block ? admin_monitoring_format_datetime($block['blocked_until']) : '';
        $row['last_seen_display'] = admin_monitoring_format_datetime($row['last_seen'] ?? '');
    }
    unset($row);

    return $rows;
}

function admin_monitoring_flags(PDO $conn, $limit = 10)
{
    $limit = max(1, min(50, (int) $limit));

    try {
        $rows = $conn->query(
            "SELECT id, flag_type, severity, title, details, ip_address, username, created_at
             FROM security_flags
             ORDER BY created_at DESC, id DESC
             LIMIT $limit"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }

    foreach ($rows as &$row) {
        $row['details_text'] = admin_monitoring_details_text($row['details'] ?? '', 260);
        $row['time_display'] = admin_monitoring_format_datetime($row['created_at'] ?? '');
        $row['severity_tone'] = admin_monitoring_severity_tone($row['severity'] ?? 'low');
    }
    unset($row);

    return $rows;
}

function admin_monitoring_recent_events(PDO $conn, array $filters = [], $limit = 50)
{
    $where = [];
    $params = [];

    $from = trim((string) ($filters['from'] ?? ''));
    $to = trim((string) ($filters['to'] ?? ''));
    $event = trim((string) ($filters['event'] ?? ''));
    $username = trim((string) ($filters['username'] ?? ''));
    $ip = trim((string) ($filters['ip'] ?? ''));

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'created_at >= ?';
        $params[] = $from . ' 00:00:00';
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'created_at <= ?';
        $params[] = $to . ' 23:59:59';
    }

    if ($event !== '') {
        $where[] = 'action = ?';
        $params[] = substr($event, 0, 64);
    }

    if ($username !== '') {
        $where[] = 'username = ?';
        $params[] = substr($username, 0, 50);
    }

    if ($ip !== '') {
        $where[] = 'ip_address = ?';
        $params[] = substr($ip, 0, 45);
    }

    $limit = max(1, min(200, (int) $limit));

    $sql = 'SELECT id, user_id, username, action, details, ip_address, user_agent, created_at
            FROM activity_logs';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= " ORDER BY created_at DESC, id DESC LIMIT $limit";

    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }

    foreach ($rows as &$row) {
        $row['details_text'] = admin_monitoring_details_text($row['details'] ?? '');
        $row['time_display'] = admin_monitoring_format_datetime($row['created_at'] ?? '');
        $row['tone'] = admin_monitoring_event_tone($row['action'] ?? '');
    }
    unset($row);

    return $rows;
}

function admin_monitoring_payload(PDO $conn, array $filters = [])
{
    $now_sql = date('Y-m-d H:i:s');

    try {
        $now_sql = (string) $conn->query('SELECT NOW()')->fetchColumn();
    } catch (Throwable $e) {
        // Fall back to PHP time.
    }

    return [
        'ok' => true,
        'generated_at' => $now_sql,
        'generated_at_display' => admin_monitoring_format_datetime($now_sql),
        'summary' => admin_monitoring_summary($conn),
        'hourly_failures' => admin_monitoring_hourly_failures($conn),
        'top_ips' => admin_monitoring_top_ips($conn, 5),
        'flags' => admin_monitoring_flags($conn, 10),
        'events' => admin_monitoring_recent_events($conn, $filters, 50),
        'event_types' => admin_monitoring_event_types($conn),
        'filters' => $filters,
    ];
}

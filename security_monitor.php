<?php
/**
 * Security monitoring job.
 *
 * Run from the command line, for example:
 *   D:\Xampp\php\php.exe security_monitor.php
 *   D:\Xampp\php\php.exe security_monitor.php --dry-run
 *
 * Findings are appended to security_flags. IPs that exceed the failed-login
 * threshold are written to blocked_ips and enforced by config/db.php on the next
 * request. This script never updates or deletes activity_logs; it only appends
 * monitoring events through activity_log().
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Access denied. Run this script from the command line.\n";
    exit(1);
}

define('SESSION_SECURITY_NO_ENFORCE', true);

require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$dry_run = in_array('--dry-run', $argv ?? [], true);
$config = session_security_config();
$failure_threshold = max(1, (int) ($config['ip_block_threshold'] ?? 10));
$block_minutes = max(1, (int) ($config['ip_block_minutes'] ?? 1440));
$now_display = date('Y-m-d H:i:s');

echo "Security monitor started at $now_display\n";
echo $dry_run ? "Mode: DRY RUN (no rows will be written)\n" : "Mode: LIVE\n";
echo "Threshold: $failure_threshold failures in 24 hours\n";
echo "Block duration: $block_minutes minutes\n\n";

/**
 * Return true when a matching flag was already recorded recently.
 */
function security_monitor_recent_flag_exists(
    PDO $conn,
    $flag_type,
    $ip_address = null,
    $username = null,
    $hours = 24
) {
    $sql = 'SELECT COUNT(*)
            FROM security_flags
            WHERE flag_type = ?
              AND created_at >= DATE_SUB(NOW(), INTERVAL ' . max(1, (int) $hours) . ' HOUR)';
    $params = [(string) $flag_type];

    if ($ip_address !== null && $ip_address !== '') {
        $sql .= ' AND ip_address = ?';
        $params[] = (string) $ip_address;
    }

    if ($username !== null && $username !== '') {
        $sql .= ' AND username = ?';
        $params[] = (string) $username;
    }

    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Append a finding unless the same finding was already recorded in the last day.
 */
function security_monitor_add_flag(
    PDO $conn,
    $flag_type,
    $severity,
    $title,
    $details,
    $ip_address = null,
    $username = null,
    $dry_run = false
) {
    if (security_monitor_recent_flag_exists($conn, $flag_type, $ip_address, $username, 24)) {
        return false;
    }

    $severity = in_array($severity, ['low', 'medium', 'high', 'critical'], true)
        ? $severity
        : 'medium';

    if ($dry_run) {
        echo "[dry-run] Flag: $title\n";
        return true;
    }

    try {
        $stmt = $conn->prepare(
            'INSERT INTO security_flags
                (flag_type, severity, title, details, ip_address, username, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            substr((string) $flag_type, 0, 64),
            $severity,
            substr((string) $title, 0, 255),
            (string) $details,
            $ip_address !== null && $ip_address !== '' ? substr((string) $ip_address, 0, 45) : null,
            $username !== null && $username !== '' ? substr((string) $username, 0, 50) : null,
        ]);

        activity_log($conn, 'SECURITY_FLAG_CREATED', [
            'flag_type' => $flag_type,
            'severity' => $severity,
            'title' => $title,
            'details' => $details,
        ], null, $username, $ip_address);

        echo "[flag] $title\n";

        return true;
    } catch (Throwable $e) {
        echo "[error] Could not add flag: " . $e->getMessage() . "\n";
        return false;
    }
}

function security_monitor_is_loopback($ip_address)
{
    $ip_address = trim((string) $ip_address);

    return $ip_address === '::1'
        || $ip_address === '127.0.0.1'
        || strpos($ip_address, '127.') === 0;
}

$flags_added = 0;
$ips_blocked = 0;
$ips_evaluated = 0;

/* --------------------------------------------------------------------------
   1. Brute-force IPs and IP blocking
   -------------------------------------------------------------------------- */
echo "Checking failed-login IPs...\n";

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
         HAVING COUNT(*) >= $failure_threshold
         ORDER BY failures DESC"
    );
    $failure_ips = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $failure_ips = [];
    echo "[error] Could not read failure IPs: " . $e->getMessage() . "\n";
}

foreach ($failure_ips as $row) {
    $ip_address = (string) $row['ip_address'];
    $failures = (int) $row['failures'];
    $ips_evaluated++;

    $details = $failures . ' failed sign-in/access events between '
        . $row['first_seen'] . ' and ' . $row['last_seen'] . '.';

    if (security_monitor_is_loopback($ip_address)) {
        // Keep local development usable. The finding is still recorded.
        if (security_monitor_add_flag(
            $conn,
            'BRUTE_FORCE_IP',
            'high',
            'Loopback IP exceeded the failure threshold',
            $details . ' Loopback addresses are not blocked automatically.',
            $ip_address,
            null,
            $dry_run
        )) {
            $flags_added++;
        }

        echo "[info] Skipping block for loopback address $ip_address\n";
        continue;
    }

    try {
        $blocked_until = (string) $conn->query(
            'SELECT DATE_ADD(NOW(), INTERVAL ' . $block_minutes . ' MINUTE)'
        )->fetchColumn();
    } catch (Throwable $e) {
        $blocked_until = date('Y-m-d H:i:s', strtotime('+' . $block_minutes . ' minutes'));
    }

    if ($dry_run) {
        echo "[dry-run] Would block $ip_address until $blocked_until ($failures failures)\n";
    } else {
        try {
            $stmt = $conn->prepare(
                'INSERT INTO blocked_ips (ip_address, reason, blocked_until, created_at)
                 VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE
                    reason = VALUES(reason),
                    blocked_until = VALUES(blocked_until)'
            );
            $stmt->execute([
                $ip_address,
                'Exceeded failed-login threshold in 24 hours',
                $blocked_until,
            ]);

            activity_log($conn, 'IP_BLOCKED', [
                'ip_address' => $ip_address,
                'failures_24h' => $failures,
                'threshold' => $failure_threshold,
                'blocked_until' => $blocked_until,
            ], null, null, $ip_address);

            $ips_blocked++;
            echo "[block] $ip_address until $blocked_until ($failures failures)\n";
        } catch (Throwable $e) {
            echo "[error] Could not block $ip_address: " . $e->getMessage() . "\n";
        }
    }

    if (security_monitor_add_flag(
        $conn,
        'BRUTE_FORCE_IP',
        'high',
        'Brute-force IP blocked',
        $details . ' The address is blocked until ' . $blocked_until . '.',
        $ip_address,
        null,
        $dry_run
    )) {
        $flags_added++;
    }
}

if (!$failure_ips) {
    echo "No IPs reached the failure threshold.\n";
}

/* --------------------------------------------------------------------------
   2. Active account lockouts
   -------------------------------------------------------------------------- */
echo "\nChecking active account lockouts...\n";

try {
    $locked_accounts = $conn->query(
        "SELECT username,
                consecutive_failures,
                locked_until,
                TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS seconds_left
         FROM login_attempts
         WHERE locked_until IS NOT NULL AND locked_until > NOW()
         ORDER BY locked_until DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $locked_accounts = [];
    echo "[error] Could not read lockouts: " . $e->getMessage() . "\n";
}

foreach ($locked_accounts as $lock) {
    $details = 'Account "' . $lock['username'] . '" has '
        . (int) $lock['consecutive_failures'] . ' consecutive failures and is locked until '
        . $lock['locked_until'] . ' ('
        . max(0, (int) $lock['seconds_left']) . ' seconds remaining).';

    if (security_monitor_add_flag(
        $conn,
        'ACCOUNT_LOCKED',
        'medium',
        'Account lockout active',
        $details,
        null,
        (string) $lock['username'],
        $dry_run
    )) {
        $flags_added++;
    }
}

if (!$locked_accounts) {
    echo "No active account lockouts.\n";
}

/* --------------------------------------------------------------------------
   3. OTP failure spike
   -------------------------------------------------------------------------- */
echo "\nChecking OTP failures...\n";

try {
    $otp_failures = (int) $conn->query(
        "SELECT COUNT(*)
         FROM activity_logs
         WHERE action = 'OTP_FAILED'
           AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    )->fetchColumn();
} catch (Throwable $e) {
    $otp_failures = 0;
    echo "[error] Could not read OTP failures: " . $e->getMessage() . "\n";
}

if ($otp_failures >= 5) {
    if (security_monitor_add_flag(
        $conn,
        'OTP_FAILURE_SPIKE',
        'medium',
        'OTP failure spike',
        $otp_failures . ' OTP failures were recorded in the last 24 hours.',
        null,
        null,
        $dry_run
    )) {
        $flags_added++;
    }
} else {
    echo "OTP failures below spike threshold ($otp_failures in 24 hours).\n";
}

/* --------------------------------------------------------------------------
   4. Alert email failures
   -------------------------------------------------------------------------- */
echo "\nChecking alert email failures...\n";

try {
    $alert_failures = (int) $conn->query(
        "SELECT COUNT(*)
         FROM activity_logs
         WHERE action = 'ALERT_EMAIL_FAILED'
           AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    )->fetchColumn();
} catch (Throwable $e) {
    $alert_failures = 0;
    echo "[error] Could not read alert failures: " . $e->getMessage() . "\n";
}

if ($alert_failures > 0) {
    if (security_monitor_add_flag(
        $conn,
        'ALERT_EMAIL_FAILURES',
        'high',
        'Security alert emails failed',
        $alert_failures . ' alert email(s) failed to send in the last 24 hours.',
        null,
        null,
        $dry_run
    )) {
        $flags_added++;
    }
} else {
    echo "No alert email failures.\n";
}

/* --------------------------------------------------------------------------
   5. Repeated denied admin dashboard access
   -------------------------------------------------------------------------- */
echo "\nChecking denied admin access...\n";

try {
    $denied_rows = $conn->query(
        "SELECT ip_address, COUNT(*) AS attempts
         FROM activity_logs
         WHERE action = 'ADMIN_ACCESS_DENIED'
           AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
           AND ip_address IS NOT NULL
           AND ip_address <> ''
         GROUP BY ip_address
         HAVING COUNT(*) >= 3
         ORDER BY attempts DESC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $denied_rows = [];
    echo "[error] Could not read denied access attempts: " . $e->getMessage() . "\n";
}

foreach ($denied_rows as $row) {
    $details = $row['attempts'] . ' denied admin dashboard attempts from '
        . $row['ip_address'] . ' in the last 24 hours.';

    if (security_monitor_add_flag(
        $conn,
        'ADMIN_ACCESS_DENIED_ATTEMPTS',
        'high',
        'Repeated admin dashboard access denied',
        $details,
        (string) $row['ip_address'],
        null,
        $dry_run
    )) {
        $flags_added++;
    }
}

if (!$denied_rows) {
    echo "No repeated admin access-denied pattern.\n";
}

echo "\nSummary\n";
echo "-------\n";
echo "Failure IPs evaluated: $ips_evaluated\n";
echo "IPs blocked: $ips_blocked\n";
echo "Flags added: $flags_added\n";
echo "Finished at " . date('Y-m-d H:i:s') . "\n";

if ($dry_run) {
    echo "Dry run complete. No rows were written.\n";
}

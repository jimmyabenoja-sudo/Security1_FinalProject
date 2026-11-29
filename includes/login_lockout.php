<?php
/**
 * Shared progressive login/recovery lockout logic.
 *
 * The login form and the forgot-password security-question step both count
 * failures in the same login_attempts table and use the same tiers.
 */

require_once __DIR__ . '/security_alerts.php';
require_once __DIR__ . '/activity_log.php';

/**
 * Return the current lockout row for a username, including its live lock state.
 */
function login_lockout_get(PDO $conn, $username)
{
    $stmt = $conn->prepare(
        "SELECT id, consecutive_failures, alerted_tier,
                (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked,
                TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS seconds_left
         FROM login_attempts
         WHERE username = ?
         ORDER BY id DESC
         LIMIT 1"
    );
    $stmt->execute([(string) $username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

/**
 * Return the lockout duration for a failure count, or 0 when no lock is due.
 *
 * Locks happen at consecutive failures 3, 6 and 9. After that the third-tier
 * duration repeats every third failure.
 */
function login_lockout_seconds($failures, $d1_seconds)
{
    $failures = max(0, (int) $failures);
    $d1_seconds = max(0, (int) $d1_seconds);

    if ($failures < 3 || $failures % 3 !== 0) {
        return 0;
    }

    $tier = min(3, intdiv($failures, 3));

    if ($tier === 1) {
        return 15 + $d1_seconds;
    }

    if ($tier === 2) {
        return 30 + (2 * $d1_seconds);
    }

    return 60 + (4 * $d1_seconds);
}

/**
 * Record a failed credential or security-answer check and apply a progressive
 * lock when due.
 *
 * When a real account reaches a new lockout tier, the owner is emailed once for
 * that tier. Nonexistent usernames are still rate-limited, but no email is sent
 * because there is no real owner to warn.
 */
function login_record_failure(PDO $conn, $username, $attempt, $d1_seconds, $user = null)
{
    $failures = ($attempt ? (int) $attempt['consecutive_failures'] : 0) + 1;
    $lock_seconds = login_lockout_seconds($failures, $d1_seconds);

    if ($lock_seconds > 0) {
        if ($attempt) {
            $stmt = $conn->prepare(
                "UPDATE login_attempts
                 SET consecutive_failures = ?,
                     locked_until = DATE_ADD(NOW(), INTERVAL $lock_seconds SECOND),
                     last_attempt = NOW()
                 WHERE id = ?"
            );
            $stmt->execute([$failures, $attempt['id']]);
            $attempt_id = (int) $attempt['id'];
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO login_attempts (username, consecutive_failures, locked_until, last_attempt)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL $lock_seconds SECOND), NOW())"
            );
            $stmt->execute([$username, $failures]);
            $attempt_id = (int) $conn->lastInsertId();
        }

        $_SESSION['login_lockout'] = [
            'username' => (string) $username,
            'locked_until' => time() + $lock_seconds,
            'failures' => $failures,
        ];

        activity_log($conn, 'ACCOUNT_LOCKED', [
            'failures' => $failures,
            'lock_seconds' => $lock_seconds,
            'locked_until' => date('Y-m-d H:i:s', time() + $lock_seconds),
            'account_exists' => is_array($user),
        ], $user['id_number'] ?? null, $username);

        // Tier 1 = failures 3, tier 2 = failures 6, tier 3 = failures 9+.
        // Only alert when this failure streak has not already alerted this tier.
        $tier = min(3, intdiv($failures, 3));
        $alerted_tier = $attempt ? (int) ($attempt['alerted_tier'] ?? 0) : 0;

        if (is_array($user) && $tier > $alerted_tier) {
            try {
                $alert = security_alert_send_lockout($conn, $user, $tier, $failures);
            } catch (Throwable $e) {
                error_log('Lockout alert failed: ' . $e->getMessage());
                $alert = ['ok' => false];
            }

            if ($alert['ok'] && $attempt_id > 0) {
                try {
                    $conn->prepare('UPDATE login_attempts SET alerted_tier = ? WHERE id = ?')
                        ->execute([$tier, $attempt_id]);
                } catch (Throwable $e) {
                    error_log('Could not record lockout alert tier: ' . $e->getMessage());
                }
            }
        }

        return [
            'locked' => true,
            'failures' => $failures,
            'lock_seconds' => $lock_seconds,
            'attempts_left' => 0,
        ];
    }

    if ($attempt) {
        $stmt = $conn->prepare(
            'UPDATE login_attempts
             SET consecutive_failures = ?, locked_until = NULL, last_attempt = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$failures, $attempt['id']]);
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO login_attempts (username, consecutive_failures, last_attempt)
             VALUES (?, ?, NOW())'
        );
        $stmt->execute([$username, $failures]);
    }

    unset($_SESSION['login_lockout']);

    // Locks fall on every third consecutive failure, so the attempts left
    // before the next lock are the remainder of that three-step cycle.
    return [
        'locked' => false,
        'failures' => $failures,
        'lock_seconds' => 0,
        'attempts_left' => max(0, 3 - ($failures % 3)),
    ];
}

<?php
/**
 * Login and session security settings.
 *
 * Lockout:
 *   every third consecutive failure (3, 6, 9, ...) -> 15 seconds.
 *
 * The lock duration is fixed so the countdown never grows between attempts or
 * accounts. d1_seconds is kept for backward compatibility with older callers
 * but no longer changes the lock duration. Set idle_timeout_seconds to the
 * assigned idle-timeout value in seconds. The warning is shown
 * idle_warning_seconds before the timeout.
 *
 * Security monitoring:
 *   ip_block_threshold  - failures in 24 hours before an IP is blocked
 *   ip_block_minutes    - how long a blocked IP stays blocked
 *   enforce_ip_blocks   - set false only for local debugging
 */
return [
    'd1_seconds' => 4,
    'idle_timeout_seconds' => 15,
    'idle_warning_seconds' => 5,
    'ip_block_threshold' => 10,
    'ip_block_minutes' => 1440,
    'enforce_ip_blocks' => true,
];

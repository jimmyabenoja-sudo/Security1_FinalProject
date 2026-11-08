<?php
/**
 * Login and session security settings.
 *
 * Progressive lockout thresholds:
 *   failure 3  -> 15 + D1 seconds
 *   failure 6  -> 30 + (2 x D1) seconds
 *   failure 9  -> 60 + (4 x D1) seconds
 *
 * The values below use the example seed D1 = 4. Change d1_seconds to your
 * assigned seed if it is different. Set idle_timeout_minutes to your assigned
 * idle-timeout seed; it is a plain number of minutes. The warning is shown
 * idle_warning_seconds before the timeout.
 *
 * Security monitoring:
 *   ip_block_threshold  - failures in 24 hours before an IP is blocked
 *   ip_block_minutes    - how long a blocked IP stays blocked
 *   enforce_ip_blocks   - set false only for local debugging
 */
return [
    'd1_seconds' => 4,
    'idle_timeout_minutes' => 10,
    'idle_warning_seconds' => 60,
    'ip_block_threshold' => 10,
    'ip_block_minutes' => 1440,
    'enforce_ip_blocks' => true,
];

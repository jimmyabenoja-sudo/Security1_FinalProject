<?php
/**
 * Password-recovery session helpers.
 *
 * The recovery flow keeps only the minimum state it needs on the server:
 * which username was identified, the three questions to display, and a
 * one-time token that ties the question form to this session.
 */

require_once __DIR__ . '/login_lockout.php';

/**
 * Plausible security questions used to build a per-username decoy set.
 */
function password_reset_question_pool()
{
    return [
        'What was the name of your first pet?',
        'What city were you born in?',
        'What was the model of your first car?',
        'What was your childhood nickname?',
        "What is your mother's maiden name?",
        'What was the name of your first school?',
        'What is the name of your favorite teacher?',
        'What was your first job?',
        'What is your favorite book?',
        'What street did you grow up on?',
        'What was your favorite food as a child?',
        'What was the name of your best childhood friend?',
        'What is your favorite vacation destination?',
        'What was the make of your first phone?',
        'What is the name of your first employer?',
        'What was your favorite sports team as a child?',
    ];
}

/**
 * Plausible questions shown for a username that does not exist.
 *
 * The set is deterministic for a username, so repeated probes of the same
 * missing account return the same questions, while different missing accounts
 * do not share one recognizable decoy set. The answers are never checked
 * against a stored hash because there is no account.
 */
function password_reset_decoy_questions($username = '')
{
    $pool = password_reset_question_pool();
    $key = strtolower(trim((string) $username));

    if ($key === '') {
        return array_slice($pool, 0, 3);
    }

    $hash = hash('sha256', 'realestate-recovery-question:' . $key);
    $picked = [];

    for ($i = 0; $i < 32 && count($picked) < 3; $i++) {
        $index = hexdec(substr($hash, $i * 2, 2)) % count($pool);

        if (!in_array($index, $picked, true)) {
            $picked[] = $index;
        }
    }

    // Safe fallback if a hash ever produced too few distinct indexes.
    for ($i = 0; count($picked) < 3 && $i < count($pool); $i++) {
        if (!in_array($i, $picked, true)) {
            $picked[] = $i;
        }
    }

    $questions = [];

    foreach ($picked as $index) {
        $questions[] = $pool[$index];
    }

    return $questions;
}

/**
 * A fixed bcrypt hash used only to keep missing-account answer checks as slow
 * as real-account answer checks. Its result is deliberately ignored.
 */
function password_reset_dummy_answer_hash()
{
    return '$2y$10$DHi8.IDyN3BkjQwXgxPJSOUAf3e7rEDIQR9u.9Ik3JUVx9IiWFDiy';
}

/**
 * Return the account's own three questions, or decoys when there is no account.
 */
function password_reset_questions_for($user, $username = '')
{
    if (is_array($user)) {
        $questions = [];

        for ($i = 1; $i <= 3; $i++) {
            $question = trim((string) ($user['auth_question' . $i] ?? ''));

            if ($question === '') {
                $questions = [];
                break;
            }

            $questions[] = $question;
        }

        if (count($questions) === 3) {
            return $questions;
        }
    }

    return password_reset_decoy_questions($username);
}

/**
 * Start a new recovery session after the username/CAPTCHA step.
 */
function password_reset_start($username, $user = null)
{
    $_SESSION['password_reset'] = [
        'step' => 'question',
        'username' => (string) $username,
        'user_id' => is_array($user) ? (string) ($user['id_number'] ?? '') : '',
        'questions' => password_reset_questions_for($user, $username),
        'started_at' => time(),
        'flow_token' => bin2hex(random_bytes(16)),
    ];

    return $_SESSION['password_reset'];
}

/**
 * Return the active recovery state, or null when it is missing or expired.
 */
function password_reset_current()
{
    if (!isset($_SESSION['password_reset']) || !is_array($_SESSION['password_reset'])) {
        return null;
    }

    $reset = $_SESSION['password_reset'];
    $started_at = (int) ($reset['started_at'] ?? 0);
    $questions = $reset['questions'] ?? null;

    if (
        ($reset['step'] ?? '') !== 'question'
        || $started_at <= 0
        || time() - $started_at > 1800
        || empty($reset['username'])
        || empty($reset['flow_token'])
        || !is_array($questions)
        || count($questions) !== 3
    ) {
        unset($_SESSION['password_reset']);
        return null;
    }

    return $reset;
}

function password_reset_clear()
{
    unset($_SESSION['password_reset']);
}

function password_reset_token_valid($token)
{
    $reset = password_reset_current();

    return $reset
        && is_string($token)
        && hash_equals($reset['flow_token'], $token);
}

/**
 * Return the OTP-verified reset state, or null when it is missing or expired.
 *
 * This is set only after a correct reset OTP. It is what allows the Change
 * Password page to open without a current-password field.
 */
function password_reset_verified_current($max_age_seconds = 900)
{
    if (!isset($_SESSION['password_reset_verified']) || !is_array($_SESSION['password_reset_verified'])) {
        return null;
    }

    $verified = $_SESSION['password_reset_verified'];
    $verified_at = (int) ($verified['verified_at'] ?? 0);

    if (
        $verified_at <= 0
        || time() - $verified_at > max(60, (int) $max_age_seconds)
        || empty($verified['user_id'])
        || empty($verified['username'])
    ) {
        unset($_SESSION['password_reset_verified']);
        return null;
    }

    return $verified;
}

function password_reset_clear_verified()
{
    unset($_SESSION['password_reset_verified']);
}

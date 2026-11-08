<?php
/**
 * Server-side Google reCAPTCHA v2 verification.
 */

function recaptcha_config()
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/../config/recaptcha.php';
    }

    return $config;
}

function recaptcha_site_key()
{
    $config = recaptcha_config();

    return (string) ($config['site_key'] ?? '');
}

function recaptcha_enabled()
{
    $config = recaptcha_config();

    return $config['site_key'] !== '' && $config['secret_key'] !== '';
}

/**
 * Render the reCAPTCHA widget plus a small client-side guard.
 *
 * The guard is only for user experience. The server still verifies every
 * token, so removing the widget or the JavaScript cannot bypass it.
 */
function recaptcha_widget()
{
    if (!recaptcha_enabled()) {
        return '<div class="alert alert-error" role="alert" style="margin:12px 0;">'
            . 'reCAPTCHA is not configured. Please contact the administrator.'
            . '</div>';
    }

    $site_key = htmlspecialchars(recaptcha_site_key(), ENT_QUOTES, 'UTF-8');

    return '<div class="recaptcha-wrap">'
        . '<div class="g-recaptcha" data-sitekey="' . $site_key . '"></div>'
        . '<script src="https://www.google.com/recaptcha/api.js" async defer></script>'
        . '<script>'
        . '(function(){'
        . 'var form=document.currentScript.closest("form");'
        . 'if(!form){return;}'
        . 'form.addEventListener("submit",function(event){'
        . 'var field=form.querySelector(\'textarea[name="g-recaptcha-response"]\');'
        . 'if(!field||!field.value.trim()){'
        . 'event.preventDefault();'
        . 'event.stopImmediatePropagation();'
        . 'alert("Please complete the reCAPTCHA verification.");'
        . '}'
        . '});'
        . '})();'
        . '</script>'
        . '</div>';
}

/**
 * Verify a reCAPTCHA token with Google.
 *
 * Returns ['ok' => bool, 'error' => string].
 */
function recaptcha_verify($token, $remote_ip = null)
{
    $config = recaptcha_config();

    if (!recaptcha_enabled()) {
        return [
            'ok' => false,
            'error' => 'reCAPTCHA is not configured. Please contact the administrator.',
        ];
    }

    $token = is_string($token) ? trim($token) : '';
    if ($token === '') {
        return [
            'ok' => false,
            'error' => 'Please complete the reCAPTCHA verification.',
        ];
    }

    $post = [
        'secret' => (string) $config['secret_key'],
        'response' => $token,
    ];

    if (is_string($remote_ip) && filter_var($remote_ip, FILTER_VALIDATE_IP)) {
        $post['remoteip'] = $remote_ip;
    }

    $body = http_build_query($post);
    $url = (string) ($config['verify_url'] ?? 'https://www.google.com/recaptcha/api/siteverify');
    $timeout = max(1, (int) ($config['timeout'] ?? 10));
    $raw = false;

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw = curl_exec($curl);
        $curl_error = curl_error($curl);
        $http_status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($raw === false || $http_status < 200 || $http_status >= 300) {
            error_log('reCAPTCHA verification request failed: ' . $curl_error);
            return [
                'ok' => false,
                'error' => 'We could not verify the reCAPTCHA right now. Please try again.',
            ];
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $body,
                'timeout' => $timeout,
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);

        if ($raw === false) {
            error_log('reCAPTCHA verification request failed: file_get_contents');
            return [
                'ok' => false,
                'error' => 'We could not verify the reCAPTCHA right now. Please try again.',
            ];
        }
    }

    $data = json_decode($raw, true);

    if (!is_array($data)) {
        error_log('reCAPTCHA verification returned invalid JSON.');
        return [
            'ok' => false,
            'error' => 'We could not verify the reCAPTCHA right now. Please try again.',
        ];
    }

    if (!empty($data['success'])) {
        return ['ok' => true, 'error' => ''];
    }

    $error_codes = $data['error-codes'] ?? [];
    if (is_array($error_codes) && $error_codes) {
        error_log('reCAPTCHA verification failed: ' . implode(', ', $error_codes));
    }

    return [
        'ok' => false,
        'error' => 'reCAPTCHA verification failed. Please try again.',
    ];
}

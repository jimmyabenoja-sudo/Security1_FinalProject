<?php
/**
 * Lightweight letter CAPTCHA.
 *
 * This replaces the Google reCAPTCHA checkbox on the public forms. The code is
 * stored in the session, shown as spaced letters, and verified server-side
 * before login, registration, or password recovery continues.
 */

function captcha_generate_code($length = 5)
{
    // Remove letters that are easy to confuse: I and O.
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $max = strlen($letters) - 1;
    $code = '';

    for ($i = 0; $i < $length; $i++) {
        $code .= $letters[random_int(0, $max)];
    }

    return $code;
}

function captcha_refresh()
{
    $code = captcha_generate_code(5);

    $_SESSION['letter_captcha'] = [
        'code' => $code,
        'expires' => time() + 600,
        'attempts' => 0,
    ];

    return $code;
}

function captcha_ensure_code()
{
    $captcha = $_SESSION['letter_captcha'] ?? null;

    if (is_array($captcha)
        && !empty($captcha['code'])
        && (int) ($captcha['expires'] ?? 0) >= time()) {
        return (string) $captcha['code'];
    }

    return captcha_refresh();
}

function captcha_letters_html($code)
{
    $letters = str_split(strtoupper((string) $code));
    $rotations = [-7, 5, -4, 8, -6, 4, -8];
    $html = '';

    foreach ($letters as $index => $letter) {
        $rotation = $rotations[$index % count($rotations)];
        $html .= '<span style="transform: rotate(' . $rotation . 'deg);">'
            . htmlspecialchars($letter, ENT_QUOTES, 'UTF-8')
            . '</span>';
    }

    return $html;
}

function captcha_widget()
{
    if (isset($_GET['captcha_refresh'])) {
        captcha_refresh();
    }

    $code = captcha_ensure_code();

    return '<div class="letter-captcha">'
        . '<div class="letter-captcha-head">'
        . '<label class="letter-captcha-label" for="captcha_code">Type the letters you see</label>'
        . '<button type="button" class="letter-captcha-refresh" data-captcha-refresh>New letters</button>'
        . '</div>'
        . '<div class="letter-captcha-row">'
        . '<div class="letter-captcha-code" data-captcha-code>' . captcha_letters_html($code) . '</div>'
        . '<div class="letter-captcha-input-wrap">'
        . '<input type="text" id="captcha_code" name="captcha_code" class="form-input letter-captcha-input"'
        . ' placeholder="e.g. KMTAB" maxlength="5" autocomplete="off"'
        . ' autocapitalize="characters" spellcheck="false" aria-describedby="captcha_hint" required>'
        . '<div class="letter-captcha-hint" id="captcha_hint">Letters only. Not case-sensitive.</div>'
        . '</div>'
        . '</div>'
        . '<script>'
        . '(function(){'
        . 'var script=document.currentScript;'
        . 'var box=script?script.closest(".letter-captcha"):null;'
        . 'if(!box){return;}'
        . 'var btn=box.querySelector("[data-captcha-refresh]");'
        . 'var codeBox=box.querySelector("[data-captcha-code]");'
        . 'if(!btn||!codeBox){return;}'
        . 'btn.addEventListener("click",function(){'
        . 'if(btn.disabled){return;}'
        . 'btn.disabled=true;'
        . 'btn.textContent="Loading...";'
        . 'fetch("captcha_refresh.php",{headers:{"Accept":"application/json"},cache:"no-store"})'
        . '.then(function(response){if(!response.ok){throw new Error("HTTP "+response.status);}return response.json();})'
        . '.then(function(data){if(!data||!data.ok||!data.html){throw new Error("Invalid response");}codeBox.innerHTML=data.html;})'
        . '.catch(function(){window.location.reload();})'
        . '.finally(function(){btn.disabled=false;btn.textContent="New letters";});'
        . '});'
        . '})();'
        . '</script>'
        . '</div>';
}

function captcha_verify($input)
{
    $captcha = $_SESSION['letter_captcha'] ?? null;

    if (!is_array($captcha)
        || empty($captcha['code'])
        || (int) ($captcha['expires'] ?? 0) < time()) {
        return [
            'ok' => false,
            'error' => 'The CAPTCHA expired. Please refresh the page and try again.',
        ];
    }

    $input = is_string($input) ? trim($input) : '';
    $input = strtoupper(preg_replace('/\s+/', '', $input));
    $expected = strtoupper((string) $captcha['code']);
    $attempts = (int) ($captcha['attempts'] ?? 0);

    if ($input === '' || !preg_match('/^[A-Z]+$/', $input) || !hash_equals($expected, $input)) {
        $attempts++;

        if ($attempts >= 5) {
            unset($_SESSION['letter_captcha']);
            return [
                'ok' => false,
                'error' => 'Too many incorrect CAPTCHA attempts. New letters will be shown.',
            ];
        }

        $_SESSION['letter_captcha']['attempts'] = $attempts;

        return [
            'ok' => false,
            'error' => 'The CAPTCHA letters did not match. Please try again.',
        ];
    }

    unset($_SESSION['letter_captcha']);

    return ['ok' => true, 'error' => ''];
}

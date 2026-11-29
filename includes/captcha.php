<?php
/**
 * Lightweight distorted letter CAPTCHA.
 *
 * The code is stored in the session and drawn as an SVG made from rectangles,
 * so the image source does not contain the plain letters. The server verifies
 * the answer before login, registration, or password recovery continues.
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

function captcha_widget()
{
    if (isset($_GET['captcha_refresh'])) {
        captcha_refresh();
    }

    captcha_ensure_code();
    $nonce = time() . '-' . random_int(1000, 9999);
    $image_url = 'captcha_image.php?t=' . rawurlencode($nonce);

    return '<div class="letter-captcha">'
        . '<div class="letter-captcha-head">'
        . '<label class="letter-captcha-label" for="captcha_code">Type the distorted letters</label>'
        . '<button type="button" class="letter-captcha-refresh" data-captcha-refresh>New letters</button>'
        . '</div>'
        . '<div class="letter-captcha-row">'
        . '<div class="letter-captcha-image-wrap">'
        . '<img class="letter-captcha-image" data-captcha-image src="'
        . htmlspecialchars($image_url, ENT_QUOTES, 'UTF-8')
        . '" alt="Distorted CAPTCHA letters" width="260" height="90">'
        . '</div>'
        . '<div class="letter-captcha-input-wrap">'
        . '<input type="text" id="captcha_code" name="captcha_code" data-captcha-input'
        . ' class="form-input letter-captcha-input" placeholder="e.g. KMTAB" maxlength="5"'
        . ' autocomplete="off" autocapitalize="characters" spellcheck="false"'
        . ' aria-describedby="captcha_hint" required>'
        . '<div class="letter-captcha-actions">'
        . '<button type="button" class="letter-captcha-verify" data-captcha-verify>Verify CAPTCHA</button>'
        . '<span class="letter-captcha-status" data-captcha-status role="status" aria-live="polite"></span>'
        . '</div>'
        . '<div class="letter-captcha-hint" id="captcha_hint">Letters only, not case-sensitive. Verify them before you continue.</div>'
        . '</div>'
        . '</div>'
        . '<script>'
        . '(function(){'
        . 'var script=document.currentScript;'
        . 'var box=script?script.closest(".letter-captcha"):null;'
        . 'if(!box){return;}'
        . 'var img=box.querySelector("[data-captcha-image]");'
        . 'var input=box.querySelector("[data-captcha-input]");'
        . 'var refresh=box.querySelector("[data-captcha-refresh]");'
        . 'var verify=box.querySelector("[data-captcha-verify]");'
        . 'var status=box.querySelector("[data-captcha-status]");'
        . 'var form=box.closest("form");'
        . 'var verified=false;'
        . 'function setStatus(message,type){'
        . 'if(!status){return;}'
        . 'status.textContent=message||"";'
        . 'status.classList.remove("is-correct","is-wrong","is-checking");'
        . 'if(type){status.classList.add(type);}'
        . '}'
        . 'function blockSubmit(){'
        . 'if(input&&!input.value.trim()){'
        . 'setStatus("Enter the letters shown in the image first.","is-wrong");'
        . 'if(box.scrollIntoView){box.scrollIntoView({block:"nearest",behavior:"smooth"});}'
        . 'input.focus();'
        . 'return;'
        . '}'
        . 'setStatus("Verify the CAPTCHA letters before continuing.","is-wrong");'
        . 'if(box.scrollIntoView){box.scrollIntoView({block:"nearest",behavior:"smooth"});}'
        . 'if(verify){verify.focus();}else if(input){input.focus();}'
        . '}'
        . 'function setVerified(value){'
        . 'verified=!!value;'
        . 'box.setAttribute("data-captcha-verified",verified?"1":"0");'
        . '}'
        . 'function refreshImage(keepStatus){'
        . 'if(!refresh){return;}'
        . 'refresh.disabled=true;'
        . 'refresh.textContent="Loading...";'
        . 'fetch("captcha_refresh.php",{headers:{"Accept":"application/json"},cache:"no-store"})'
        . '.then(function(response){if(!response.ok){throw new Error("HTTP "+response.status);}return response.json();})'
        . '.then(function(data){'
        . 'if(!data||!data.ok||!data.image_url){throw new Error("Invalid response");}'
        . 'if(img){img.src=data.image_url;}'
        . 'if(input){input.value="";input.focus();}'
        . 'if(!keepStatus){setStatus("","");}'
        . 'setVerified(false);'
        . '})'
        . '.catch(function(){window.location.reload();})'
        . '.finally(function(){refresh.disabled=false;refresh.textContent="New letters";});'
        . '}'
        . 'function verifyCode(){'
        . 'if(!input||!verify){return;}'
        . 'var value=input.value.trim();'
        . 'if(value===""){setStatus("Enter the letters first.","is-wrong");input.focus();return;}'
        . 'verify.disabled=true;'
        . 'verify.textContent="Checking...";'
        . 'setStatus("Checking...","is-checking");'
        . 'fetch("captcha_verify.php",{'
        . 'method:"POST",'
        . 'headers:{"Accept":"application/json","Content-Type":"application/x-www-form-urlencoded;charset=UTF-8"},'
        . 'body:"captcha_code="+encodeURIComponent(value),'
        . 'cache:"no-store"'
        . '})'
        . '.then(function(response){if(!response.ok){throw new Error("HTTP "+response.status);}return response.json();})'
        . '.then(function(data){'
        . 'if(data&&data.ok){setVerified(true);setStatus(data.message||"CAPTCHA is correct.","is-correct");return;}'
        . 'var message=(data&&data.message)||"CAPTCHA is incorrect.";'
        . 'setVerified(false);'
        . 'setStatus(message,"is-wrong");'
        . 'if(data&&data.reset){refreshImage(true);}'
        . '})'
        . '.catch(function(){setStatus("Could not verify the CAPTCHA. Please try again.","is-wrong");})'
        . '.finally(function(){verify.disabled=false;verify.textContent="Verify CAPTCHA";});'
        . '}'
        . 'if(form){'
        . 'form.addEventListener("submit",function(event){'
        . 'if(verified){return;}'
        . 'event.preventDefault();'
        . 'event.stopImmediatePropagation();'
        . 'blockSubmit();'
        . '},true);'
        . 'form.addEventListener("click",function(event){'
        . 'var target=event.target;'
        . 'var btn=target&&target.closest?target.closest("button[type=submit],input[type=submit]"):null;'
        . 'if(!btn||verified){return;}'
        . 'event.preventDefault();'
        . 'event.stopImmediatePropagation();'
        . 'blockSubmit();'
        . '},true);'
        . '}'
        . 'if(refresh){refresh.addEventListener("click",function(){refreshImage(false);});}'
        . 'if(verify){verify.addEventListener("click",verifyCode);}'
        . 'if(input){input.addEventListener("input",function(){setStatus("","");if(verified){setVerified(false);}});}'
        . 'setVerified(false);'
        . '})();'
        . '</script>'
        . '</div>';
}

function captcha_verify($input, $consume = true)
{
    $captcha = $_SESSION['letter_captcha'] ?? null;

    if (!is_array($captcha)
        || empty($captcha['code'])
        || (int) ($captcha['expires'] ?? 0) < time()) {
        return [
            'ok' => false,
            'error' => 'The CAPTCHA expired. Please click New letters and try again.',
            'reset' => true,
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
                'error' => 'Too many incorrect CAPTCHA attempts. A new challenge will be shown.',
                'reset' => true,
            ];
        }

        $_SESSION['letter_captcha']['attempts'] = $attempts;

        return [
            'ok' => false,
            'error' => 'The CAPTCHA letters did not match. Please try again.',
            'reset' => false,
        ];
    }

    if ($consume) {
        unset($_SESSION['letter_captcha']);
    }

    return ['ok' => true, 'error' => '', 'reset' => false];
}

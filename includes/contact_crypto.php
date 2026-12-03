<?php
/**
 * Field-level encryption for users.contact_number (protection 13).
 *
 * The number is sealed with AES-256-GCM. A fresh 12-byte IV is generated for
 * every value and the 16-byte authentication tag is stored with the ciphertext,
 * so a modified value is refused instead of silently decrypted.
 *
 * Stored format: enc:v1:<base64(iv | tag | ciphertext)>
 *
 * The 32-byte key lives in config/contact_key.local.php, which is ignored by
 * git. Values written before encryption was added are returned unchanged by
 * contact_decrypt() so existing rows keep working until they are re-saved.
 */

function contact_crypto_key(): string
{
    static $key = null;

    if ($key !== null) {
        return $key;
    }

    $local = __DIR__ . '/../config/contact_key.local.php';

    if (is_file($local)) {
        $value = require $local;
        if (is_string($value) && $value !== '') {
            $decoded = base64_decode($value, true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $key = $decoded;
            }
        }
        throw new RuntimeException('Contact encryption key is not a valid 32-byte base64 value.');
    }

    $env = getenv('REALSTATE_CONTACT_KEY');
    if (is_string($env) && $env !== '') {
        $decoded = base64_decode($env, true);
        if ($decoded !== false && strlen($decoded) === 32) {
            return $key = $decoded;
        }
    }

    throw new RuntimeException('Contact encryption key is missing. Create config/contact_key.local.php.');
}

/**
 * Encrypt a contact number. Empty values stay empty.
 */
function contact_encrypt(string $plain): string
{
    $plain = trim($plain);

    if ($plain === '') {
        return '';
    }

    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', contact_crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);

    if ($cipher === false) {
        throw new RuntimeException('Contact number could not be encrypted.');
    }

    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

/**
 * Decrypt a stored contact number. Legacy plaintext is returned unchanged.
 */
function contact_decrypt(?string $stored): string
{
    $stored = (string) $stored;

    if ($stored === '' || strpos($stored, 'enc:v1:') !== 0) {
        return $stored;
    }

    $raw = base64_decode(substr($stored, 7), true);

    if ($raw === false || strlen($raw) < 29) {
        return '';
    }

    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);

    $plain = openssl_decrypt($cipher, 'aes-256-gcm', contact_crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);

    return $plain === false ? '' : $plain;
}

/**
 * True when a stored value is already encrypted.
 */
function contact_is_encrypted(?string $stored): bool
{
    return strpos((string) $stored, 'enc:v1:') === 0;
}

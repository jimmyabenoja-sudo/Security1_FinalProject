<?php
/**
 * SMTP settings used by PHPMailer.
 *
 * Local development (Mailpit / MailHog):
 *   Host: 127.0.0.1
 *   Port: 1025
 *   Authentication: none
 *   Encryption: none
 *
 * Gmail:
 *   1. Turn on 2-Step Verification for the Google account.
 *   2. Create an App Password (normal passwords do not work with SMTP).
 *   3. Set MAIL_HOST=smtp.gmail.com, MAIL_PORT=587, MAIL_ENCRYPTION=tls,
 *      MAIL_USERNAME=your.address@gmail.com, MAIL_PASSWORD=the app password,
 *      and MAIL_FROM_ADDRESS=your.address@gmail.com.
 *
 * You can set these as environment variables, or edit the fallback values
 * below. Never commit a real App Password to source control.
 */
$config = [
    'host' => getenv('MAIL_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('MAIL_PORT') ?: 1025),
    'username' => getenv('MAIL_USERNAME') ?: '',
    'password' => getenv('MAIL_PASSWORD') ?: '',
    'encryption' => getenv('MAIL_ENCRYPTION') ?: '',
    'from_email' => getenv('MAIL_FROM_ADDRESS') ?: '',
    'from_name' => getenv('MAIL_FROM_NAME') ?: 'RealEstate',
    'timeout' => 15,
];

// Optional local override file. Put Gmail/App Password settings there instead
// of committing them to the main configuration.
$local_file = __DIR__ . '/mail.local.php';
if (is_file($local_file)) {
    $local = require $local_file;

    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

if ($config['from_email'] === '') {
    $config['from_email'] = $config['username'] !== ''
        ? $config['username']
        : 'no-reply@realestate.local';
}

$config['port'] = (int) $config['port'];
$config['timeout'] = (int) $config['timeout'];

return $config;

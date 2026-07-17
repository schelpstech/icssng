<?php
declare(strict_types=1);

require __DIR__ . '/../smtp-mailer.php';

$mailer = new SmtpMailer([
    'host' => '127.0.0.1',
    'port' => 25252,
    'encryption' => 'none',
    'auth' => false,
    'username' => '',
    'password' => '',
    'timeout' => 5,
]);
$mailer->send(
    'website@example.org',
    'ICSS Website',
    'enquiries@example.org',
    'visitor@example.net',
    'Test Visitor',
    '[ICSS Website] SMTP smoke test',
    "SMTP integration test.\r\n.Line beginning with a dot."
);
echo "SMTP smoke test passed.\n";

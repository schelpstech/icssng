<?php
declare(strict_types=1);

putenv('ICSS_ENV_FILE=' . __DIR__ . '/fixtures/smtp.env');
$config = require __DIR__ . '/../mail-config.php';

$expected = [
    $config['recipient'] === 'enquiries@example.org',
    $config['contact_copy'] === 'icssresponse@gmail.com',
    $config['from_email'] === 'website@example.org',
    $config['from_name'] === 'ICSS Website Test',
    $config['smtp']['host'] === '127.0.0.1',
    $config['smtp']['port'] === 25252,
    $config['smtp']['encryption'] === 'none',
    $config['smtp']['auth'] === false,
    $config['smtp']['timeout'] === 5,
];

if (in_array(false, $expected, true)) {
    fwrite(STDERR, "Environment configuration smoke test failed.\n");
    exit(1);
}
echo "Environment configuration smoke test passed.\n";

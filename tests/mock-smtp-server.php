<?php
declare(strict_types=1);

$server = stream_socket_server('tcp://127.0.0.1:25252', $errno, $error);
if ($server === false) {
    fwrite(STDERR, "Mock SMTP server failed: {$error}\n");
    exit(1);
}
echo "Ready\n";
$client = stream_socket_accept($server, 60);
if ($client === false) {
    fclose($server);
    exit(2);
}

fwrite($client, "220 mock.icss.local ESMTP ready\r\n");
$inData = false;
$expected = getenv('ICSS_EXPECT_RCPT') ?: '';
$recipients = [];
while (($line = fgets($client)) !== false) {
    $command = rtrim($line, "\r\n");
    if ($inData) {
        if ($command === '.') {
            $inData = false;
            fwrite($client, "250 2.0.0 queued\r\n");
        }
        continue;
    }
    if (str_starts_with($command, 'EHLO ')) {
        fwrite($client, "250-mock.icss.local\r\n250 8BITMIME\r\n");
    } elseif (str_starts_with($command, 'RCPT TO:')) {
        $recipients[] = trim(substr($command, 8), ' <>');
        fwrite($client, "250 2.1.0 accepted\r\n");
    } elseif (str_starts_with($command, 'MAIL FROM:')) {
        fwrite($client, "250 2.1.0 accepted\r\n");
    } elseif ($command === 'DATA') {
        if ($expected !== '' && strcasecmp(implode(',', $recipients), $expected) !== 0) {
            fwrite($client, "550 unexpected recipients\r\n");
            exit(3);
        }
        $inData = true;
        fwrite($client, "354 End data with <CR><LF>.<CR><LF>\r\n");
    } elseif ($command === 'QUIT') {
        fwrite($client, "221 2.0.0 bye\r\n");
        break;
    } else {
        fwrite($client, "500 unsupported command\r\n");
    }
}
fclose($client);
fclose($server);

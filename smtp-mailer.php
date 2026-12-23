<?php
declare(strict_types=1);

final class SmtpMailer
{
    /** @var resource|null */
    private $socket = null;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function send(string $fromEmail, string $fromName, string $toEmail, string $replyEmail, string $replyName, string $subject, string $body, ?string $blindCopy = null): void
    {
        $this->connect();
        try {
            $hostname = preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
            $this->command('EHLO ' . $hostname, [250]);

            if ($this->config['encryption'] === 'tls') {
                $this->command('STARTTLS', [220]);
                $crypto = stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new RuntimeException('Unable to establish an encrypted SMTP connection.');
                }
                $this->command('EHLO ' . $hostname, [250]);
            }

            if ($this->config['auth']) {
                $this->command('AUTH LOGIN', [334]);
                $this->command(base64_encode($this->config['username']), [334], true);
                $this->command(base64_encode($this->config['password']), [235], true);
            }

            $this->command('MAIL FROM:<' . $fromEmail . '>', [250]);
            $this->command('RCPT TO:<' . $toEmail . '>', [250, 251]);
            if ($blindCopy !== null && strcasecmp($blindCopy, $toEmail) !== 0) {
                $this->command('RCPT TO:<' . $blindCopy . '>', [250, 251]);
            }
            $this->command('DATA', [354]);

            $message = $this->buildMessage($fromEmail, $fromName, $toEmail, $replyEmail, $replyName, $subject, $body);
            $message = preg_replace('/(?m)^\./', '..', $message) ?? $message;
            fwrite($this->socket, $message . "\r\n.\r\n");
            $this->expect([250]);
            $this->command('QUIT', [221]);
        } finally {
            if (is_resource($this->socket)) {
                fclose($this->socket);
            }
            $this->socket = null;
        }
    }

    private function connect(): void
    {
        $host = $this->config['host'];
        $port = $this->config['port'];
        $prefix = $this->config['encryption'] === 'ssl' ? 'ssl://' : '';
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'allow_self_signed' => false,
        ]]);
        $errno = 0;
        $error = '';
        $this->socket = @stream_socket_client(
            $prefix . $host . ':' . $port,
            $errno,
            $error,
            $this->config['timeout'],
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($this->socket)) {
            throw new RuntimeException('Could not connect to the SMTP server.');
        }
        stream_set_timeout($this->socket, $this->config['timeout']);
        $this->expect([220]);
    }

    private function command(string $command, array $expected, bool $sensitive = false): string
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('SMTP connection is unavailable.');
        }
        if (fwrite($this->socket, $command . "\r\n") === false) {
            throw new RuntimeException('Could not write to the SMTP server.');
        }
        return $this->expect($expected, $sensitive);
    }

    private function expect(array $expected, bool $sensitive = false): string
    {
        $response = '';
        do {
            $line = fgets($this->socket, 515);
            if ($line === false) {
                $meta = stream_get_meta_data($this->socket);
                throw new RuntimeException(($meta['timed_out'] ?? false) ? 'The SMTP server timed out.' : 'The SMTP server closed the connection.');
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            $detail = $sensitive ? 'authentication rejected' : trim(preg_replace('/\s+/', ' ', $response) ?? '');
            throw new RuntimeException('SMTP error ' . $code . ': ' . $detail);
        }
        return $response;
    }

    private function buildMessage(string $fromEmail, string $fromName, string $toEmail, string $replyEmail, string $replyName, string $subject, string $body): string
    {
        $clean = static fn(string $value): string => trim(preg_replace('/[\r\n]+/', ' ', $value) ?? '');
        $encode = static fn(string $value): string => mb_encode_mimeheader($clean($value), 'UTF-8', 'B', "\r\n");
        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'From: ' . $encode($fromName) . ' <' . $fromEmail . '>',
            'To: <' . $toEmail . '>',
            'Reply-To: ' . $encode($replyName) . ' <' . $replyEmail . '>',
            'Subject: ' . $encode($subject),
            'X-Mailer: ICSS Website SMTP',
        ];
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        return implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $body);
    }
}

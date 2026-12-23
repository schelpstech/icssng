<?php
declare(strict_types=1);

/** Load a small, dependency-free .env file. Real server environment variables win. */
function loadIcssEnv(string $path): void
{
    if (!is_readable($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key) || getenv($key) !== false) {
            continue;
        }

        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        } else {
            $value = preg_replace('/\s+#.*$/', '', $value) ?? $value;
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

$envFile = getenv('ICSS_ENV_FILE') ?: __DIR__ . '/.env';
loadIcssEnv($envFile);

$env = static function (string $name, string $default = ''): string {
    $value = getenv($name);
    return $value === false ? $default : trim($value);
};

return [
    'recipient' => $env('ICSS_CONTACT_EMAIL'),
    'contact_copy' => $env('ICSS_CONTACT_COPY_EMAIL', 'icssresponse@gmail.com'),
    'from_email' => $env('ICSS_FROM_EMAIL'),
    'from_name' => $env('ICSS_FROM_NAME', 'ICSS Website'),
    'smtp' => [
        'host' => $env('ICSS_SMTP_HOST'),
        'port' => (int) $env('ICSS_SMTP_PORT', '587'),
        'encryption' => strtolower($env('ICSS_SMTP_ENCRYPTION', 'tls')),
        'auth' => filter_var($env('ICSS_SMTP_AUTH', 'true'), FILTER_VALIDATE_BOOL),
        'username' => $env('ICSS_SMTP_USERNAME'),
        'password' => $env('ICSS_SMTP_PASSWORD'),
        'timeout' => max(5, min(30, (int) $env('ICSS_SMTP_TIMEOUT', '15'))),
    ],
];

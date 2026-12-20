<?php
declare(strict_types=1);

function loadEnv(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }
        $_ENV[$key] = $val;
        putenv("$key=$val");
    }
}

loadEnv(__DIR__ . '/../.env');

function env(string $key, string $default = ''): string
{
    // Prioritas: file .env (sudah ada di $_ENV), lalu variabel environment sistem/Docker (getenv)
    if (isset($_ENV[$key])) {
        return (string) $_ENV[$key];
    }
    $fromSystem = getenv($key);
    return $fromSystem !== false ? (string) $fromSystem : $default;
}

function updateEnvValue(string $key, string $newValue): bool
{
    $envPath = __DIR__ . '/../.env';
    if (!is_file($envPath)) {
        return false;
    }
    $content = (string) file_get_contents($envPath);
    $pattern = '/^' . preg_quote($key, '/') . '=.*/m';
    $replacement = $key . '=' . $newValue;

    if (preg_match($pattern, $content)) {
        $content = (string) preg_replace_callback($pattern, static fn(): string => $replacement, $content, 1);
    } else {
        $content .= PHP_EOL . $replacement . PHP_EOL;
    }

    $_ENV[$key] = $newValue;
    putenv("$key=$newValue");
    return file_put_contents($envPath, $content) !== false;
}
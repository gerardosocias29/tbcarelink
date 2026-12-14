<?php

/**
 * Lightweight .env loader for TB CareLink.
 */
function loadEnvFile(string $path): void
{
    static $loaded = [];

    if (isset($loaded[$path]) || !is_file($path)) {
        return;
    }

    $loaded[$path] = true;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            continue;
        }

        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $name = trim(substr($trimmed, 0, $eqPos));
        $value = trim(substr($trimmed, $eqPos + 1));

        if (
            strlen($value) >= 2 &&
            (
                ($value[0] === '"' && $value[strlen($value) - 1] === '"') ||
                ($value[0] === "'" && $value[strlen($value) - 1] === "'")
            )
        ) {
            $value = substr($value, 1, -1);
        }

        if ($name !== '' && !array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
            putenv("$name=$value");
        }
    }
}

function envValue(string $key, $default = null)
{
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }

    $val = getenv($key);
    return $val !== false ? $val : $default;
}

loadEnvFile(dirname(__DIR__) . '/.env');

function appBasePath(): string
{
    static $basePath = null;
    if ($basePath !== null) {
        return $basePath;
    }

    $appUrl = (string) envValue('APP_URL', '');
    if ($appUrl !== '') {
        $path = parse_url($appUrl, PHP_URL_PATH);
        $basePath = $path ? rtrim($path, '/') : '';
        return $basePath;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(dirname(__DIR__));
    if ($docRoot && $appRoot && strpos($appRoot, $docRoot) === 0) {
        $rel = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
        $basePath = $rel === '' ? '' : '/' . ltrim($rel, '/');
        return $basePath;
    }

    $basePath = '';
    return $basePath;
}

function appUrl(string $path = ''): string
{
    $cleanPath = '/' . ltrim($path, '/');
    return appBasePath() . $cleanPath;
}

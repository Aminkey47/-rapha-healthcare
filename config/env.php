<?php

declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';

if (!is_file($envFile)) {
    throw new RuntimeException('.env file was not found.');
}

$variables = parse_ini_file($envFile, false, INI_SCANNER_RAW);

if ($variables === false) {
    throw new RuntimeException('Unable to load environment configuration.');
}

foreach ($variables as $key => $value) {
    if (getenv($key) === false) {
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

function env_value(string $key, mixed $default = null): mixed
{
    $value = getenv($key);

    return $value === false ? $default : $value;
}

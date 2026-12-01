<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

define('APP_NAME', env_value('APP_NAME', 'Rapha Healthcare'));
define('APP_ENV', env_value('APP_ENV', 'local'));

define(
    'APP_DEBUG',
    filter_var(env_value('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN)
);

define('APP_URL', rtrim(env_value('APP_URL', 'http://localhost'), '/'));

define('APP_ROOT', dirname(__DIR__));
define('PUBLIC_PATH', APP_ROOT . '/public');

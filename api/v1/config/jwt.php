<?php
declare(strict_types=1);

$env = static function (string $name) {
    $v = getenv($name);
    if ($v !== false && $v !== '') {
        return $v;
    }

    if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
        return $_ENV[$name];
    }

    if (isset($_SERVER[$name]) && $_SERVER[$name] !== '') {
        return $_SERVER[$name];
    }

    return '';
};

return [
    'secret'         => $env('JWT_SECRET'),
    'issuer'         => $env('JWT_ISSUER'),
    'expire_minutes' => (int) ($env('JWT_EXPIRE_MINUTES') ?: 60),
];

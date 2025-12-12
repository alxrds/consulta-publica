<?php
declare(strict_types=1);

$env = static function (string $name) {
    $v = getenv($name);
    if ($v !== false && $v !== '') {
        return $v;
    }

    if (!empty($_ENV[$name])) {
        return $_ENV[$name];
    }

    if (!empty($_SERVER[$name])) {
        return $_SERVER[$name];
    }

    return '';
};

return [
    'base_url' => 'https://api-publica.datajud.cnj.jus.br/',
    'api_key'  => $env('DATAJUD_API_KEY'),
];

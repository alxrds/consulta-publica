<?php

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
    "api_key" => $env('OPENAI_API_KEY'),
];

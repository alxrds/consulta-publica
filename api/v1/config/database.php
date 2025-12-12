<?php
return [
    'host'   => getenv('DB_HOST') ?: 'localhost',
    'dbname' => getenv('DB_NAME') ?: '',
    'user'   => getenv('DB_USER') ?: '',
    'pass'   => getenv('DB_PASS') ?: '',
];

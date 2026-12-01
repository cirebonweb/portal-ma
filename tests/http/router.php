<?php

// Router CLI uji saja; tidak dipasang pada public/ atau route aplikasi.
if (PHP_SAPI !== 'cli-server' || getenv('PORTAL_HTTP_TEST') !== 'portal_ma_test') {
    http_response_code(403);
    exit;
}
foreach ([
    'CI_ENVIRONMENT' => 'development',
    'app.baseURL' => getenv('PORTAL_HTTP_BASE'),
    'database.default.hostname' => getenv('PORTAL_HTTP_HOST'),
    'database.default.database' => 'portal_ma_test',
    'database.default.strictOn' => 'true',
    'database.default.username' => getenv('PORTAL_HTTP_USER'),
    'database.default.password' => getenv('PORTAL_HTTP_PASSWORD'),
    'printingdevelopment.accountIds' => getenv('PORTAL_HTTP_ACCOUNTS'),
] as $key => $value) {
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv("$key=$value");
}
return require dirname(__DIR__, 2) . '/vendor/codeigniter4/framework/system/rewrite.php';
<?php

declare(strict_types=1);

// Standalone HTTP regression: hanya portal_ma_test, tanpa bootstrap/seed database operasional.
$root = dirname(__DIR__, 2);
$host = getenv('PORTAL_TEST_DB_HOST') ?: '127.0.0.1';
$username = getenv('PORTAL_TEST_DB_USER') ?: 'root';
$passwordDb = getenv('PORTAL_TEST_DB_PASSWORD') ?: '';
$pdo = new PDO("mysql:host=$host;dbname=portal_ma_test;charset=utf8mb4", $username, $passwordDb, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'portal_ma_test') {
    throw new RuntimeException('Target tidak aman.');
}
$count = 0;
$ids = [];
$cookies = [];
$tokens = [];
$password = bin2hex(random_bytes(18));
$port = random_int(18000, 19999);
$base = "http://127.0.0.1:$port";
$log = tempnam(sys_get_temp_dir(), 'ma9c-server-');
$environment = array_merge(getenv(), [
    'PORTAL_HTTP_TEST' => 'portal_ma_test', 'PORTAL_HTTP_BASE' => "$base/", 'PORTAL_HTTP_HOST' => $host,
    'PORTAL_HTTP_USER' => $username, 'PORTAL_HTTP_PASSWORD' => $passwordDb,
]);
$server = null;

function check(bool $ok, string $label): void
{
    global $count;
    if (! $ok) {
        throw new RuntimeException('FAIL ' . $label);
    }
    ++$count;
    echo "PASS $label\n";
}

function request(string $cookie, string $path, ?array $data = null, bool $csrf = true): array
{
    global $base, $tokens;
    $ch = curl_init($base . $path);
    $headers = ['X-Requested-With: XMLHttpRequest'];
    if ($csrf && isset($tokens[$cookie])) {
        $headers[] = 'X-CSRF-TOKEN: ' . $tokens[$cookie];
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers]);
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, array_filter($data, static fn ($value) => $value instanceof CURLFile) ? $data : http_build_query($data));
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        throw new RuntimeException(curl_error($ch));
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    return [$status, substr($raw, 0, $size), substr($raw, $size)];
}

function post(string $cookie, string $path, array $data): array
{
    [$status, , $body] = request($cookie, $path, $data);
    $json = json_decode($body, true);
    check($status === 200 && is_array($json), "$path HTTP JSON");

    return $json;
}

function fixture(string $group): array
{
    global $pdo, $ids, $password;
    $name = 'ma9c' . bin2hex(random_bytes(6));
    $pdo->prepare('INSERT INTO users(username,active,created_at) VALUES(?,1,NOW())')->execute([$name]);
    $id = (int) $pdo->lastInsertId();
    $ids[] = $id;
    $email = "$name@example.test";
    $pdo->prepare("INSERT INTO auth_identities(user_id,type,secret,secret2,created_at) VALUES(?,'email_password',?,?,NOW())")
        ->execute([$id, $email, password_hash($password, PASSWORD_DEFAULT)]);
    $pdo->prepare('INSERT INTO auth_groups_users(user_id,`group`,created_at) VALUES(?,?,NOW())')->execute([$id, $group]);
    $pdo->prepare('INSERT INTO user_profil(user_id,dibuat,dirubah) VALUES(?,NOW(),NOW())')->execute([$id]);

    return [$id, $email];
}

function login(string $email): string
{
    global $cookies, $tokens, $password;
    $cookie = tempnam(sys_get_temp_dir(), 'ma9c-cookie-');
    $cookies[] = $cookie;
    [$status, $headers, $body] = request($cookie, '/login');
    check($status === 200 && str_contains($headers, 'no-store'), 'login no-store');
    preg_match('/name="csrf_test_name"\s+value="([^"]+)"/', $body, $match);
    check(isset($match[1]), 'login CSRF form');
    $tokens[$cookie] = $match[1];
    [$status] = request($cookie, '/login', ['email' => $email, 'password' => $password]);
    check($status === 303, 'fixture authenticated');
    [$status, $headers, $body] = request($cookie, '/');
    check($status === 200 && str_contains($headers, 'no-store'), 'dashboard authenticated/no-store');
    preg_match('/name="csrf-token" content="([^"]+)"/', $body, $match);
    check(isset($match[1]), 'dashboard AJAX CSRF meta');
    $tokens[$cookie] = $match[1];

    return $cookie;
}

try {
    $accounts = [];
    foreach (['superadmin', 'developer', 'user', 'cs', 'beta', 'desainer', 'operator', 'kepala_produksi', 'admin_keuangan', 'admin_printing', 'admin_advertising', 'supervisor_advertising', 'supervisor', 'manajemen'] as $group) {
        $accounts[$group] = fixture($group);
    }
    $environment['PORTAL_HTTP_ACCOUNTS'] = implode(',', [$accounts['developer'][0], $accounts['supervisor'][0], $accounts['cs'][0], $accounts['desainer'][0], $accounts['manajemen'][0], $accounts['admin_keuangan'][0], $accounts['operator'][0]]);
    $server = proc_open([PHP_BINARY, '-d', 'variables_order=EGPCS', '-S', "127.0.0.1:$port", '-t', "$root/public",
        "$root/tests/http/router.php"],
        [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $root, $environment);
    if (! is_resource($server)) {
        throw new RuntimeException('Server tidak berjalan.');
    }
    for ($i = 0; $i < 40; ++$i) {
        $socket = @fsockopen('127.0.0.1', $port);
        if ($socket) { fclose($socket); break; }
        usleep(100000);
    }
    $anon = tempnam(sys_get_temp_dir(), 'ma9c-anon-');
    $cookies[] = $anon;
    [$status] = request($anon, '/');
    check(in_array($status, [302, 401], true), 'anonymous cannot access dashboard');
    [$status] = request($anon, '/register');
    check($status === 404, 'registration route disabled');
    [$status] = request($anon, '/login', ['email' => 'nobody@example.test', 'password' => 'invalid'], false);
    check($status === 403, 'login without CSRF denied');
    $sessions = [];
    foreach ($accounts as $group => [$id, $email]) {
        $sessions[$group] = login($email);
        [$status] = request($sessions[$group], '/vendor/user-list');
        check($status === (in_array($group, ['superadmin', 'developer'], true) ? 200 : 403), "$group CORE direct URL");
    }
    if (in_array('--pickup-only', $argv, true)) {
        require __DIR__ . '/pickup.php';
        echo "SUCCESS: $count HTTP assertions; target portal_ma_test\n";
        return;
    }
    if (in_array('--offer-only', $argv, true)) {
        require __DIR__ . '/offer.php';
        echo "SUCCESS: $count HTTP assertions; target portal_ma_test\n";
        return;
    }
    $owner = $sessions['superadmin'];
    $target = $accounts['user'][0];
    [$status] = request($owner, '/vendor/user-list/get-id', ['id' => $target], false);
    check($status === 403, 'CORE AJAX missing CSRF denied');
    $valid = $tokens[$owner];
    $tokens[$owner] = 'invalid';
    [$status] = request($owner, '/vendor/user-list/get-id', ['id' => $target]);
    check($status === 403, 'CORE AJAX invalid CSRF denied');
    $tokens[$owner] = $valid;
    for ($i = 0; $i < 2; ++$i) {
        check(post($owner, '/vendor/user-list/get-id', ['id' => $target])['success'] === true, 'valid session token reusable across requests');
    }
    [$status, , $html] = request($owner, '/vendor/user-list');
    foreach (['beta', 'desainer', 'operator', 'kepala_produksi', 'admin_keuangan'] as $retired) {
        check(! preg_match('/<option[^>]+value="' . $retired . '"/', $html), "$retired not offered for assignment");
        check(post($owner, '/vendor/user-list/update-grup', ['id' => $target, 'group' => [$retired]])['success'] === false, "$retired backend assignment denied");
    }
    foreach (['admin_printing', 'supervisor_advertising', 'user'] as $active) {
        check(post($owner, '/vendor/user-list/update-grup', ['id' => $target, 'group' => [$active]])['success'] === true, "$active single-group assignment");
        $groups = $pdo->query("SELECT `group` FROM auth_groups_users WHERE user_id=$target")->fetchAll(PDO::FETCH_COLUMN);
        check($groups === [$active], 'one persisted group');
    }
    check(post($sessions['developer'], '/vendor/user-list/update-grup', ['id' => $target, 'group' => ['cs']])['success'] === false, 'Programmer cannot assign business group');
    [$status] = request($owner, '/vendor/user-list/update-grup');
    check($status === 404, 'mutation GET not routed');
    if (getenv('PORTAL_BROWSER_MODULE') && getenv('PORTAL_BROWSER_EXECUTABLE')) {
        $name = 'ma9c' . bin2hex(random_bytes(6));
        $browserResult = tempnam(sys_get_temp_dir(), 'ma9c-browser-');
        $browserEnvironment = array_merge($environment, [
            'PORTAL_BROWSER_EMAIL' => $accounts['superadmin'][1], 'PORTAL_BROWSER_PASSWORD' => $password,
            'PORTAL_BROWSER_NEW_NAME' => $name, 'PORTAL_BROWSER_RESULT' => $browserResult,
        ]);
        try {
            $browser = proc_open(['node', "$root/tests/http/core-browser.cjs"], [STDIN, STDOUT, STDERR], $browserPipes, $root, $browserEnvironment);
            check(is_resource($browser) && proc_close($browser) === 0, 'browser CORE/Select2/CSRF');
            $browserEnvironment['PORTAL_BROWSER_EMAIL'] = $accounts['developer'][1];
            $browser = proc_open(['node', "$root/tests/http/consumer-browser.cjs"], [STDIN, STDOUT, STDERR], $browserPipes, $root, $browserEnvironment);
            check(is_resource($browser) && proc_close($browser) === 0, 'browser P1-a/Select2/CSRF');
            $browserEnvironment['PORTAL_BROWSER_EMAIL'] = $accounts['supervisor'][1];
            $browser = proc_open(['node', "$root/tests/http/product-browser.cjs"], [STDIN, STDOUT, STDERR], $browserPipes, $root, $browserEnvironment);
            check(is_resource($browser) && proc_close($browser) === 0, 'browser P1-c/H19/H20');
        } finally {
            $pdo->prepare('DELETE FROM dp_produk WHERE nama=?')->execute([$name]);
            $pdo->prepare('DELETE FROM dp_finishing WHERE nama=?')->execute([$name]);
            $pdo->prepare('DELETE FROM dp_bahan_jenis WHERE kode=?')->execute([$name]);
            $pdo->prepare('DELETE FROM mesin_tipe WHERE nama=?')->execute([$name]);
            $pdo->prepare('DELETE FROM konsumen WHERE nama=?')->execute([$name]);
            $pdo->prepare('DELETE FROM konsumen_tipe WHERE nama=?')->execute([$name]);
            $created = $pdo->prepare('SELECT id FROM users WHERE username=?');
            $created->execute([$name]);
            $newId = $created->fetchColumn();
            if ($newId !== false) { $ids[] = (int) $newId; }
            if (is_file($browserResult)) { unlink($browserResult); }
        }
    }
    require __DIR__ . '/master-consumer.php';
    require __DIR__ . '/master-material.php';
    require __DIR__ . '/master-product.php';
    require __DIR__ . '/master-price.php';
    require __DIR__ . '/nota.php';
    require __DIR__ . '/payment.php';
    require __DIR__ . '/report.php';
    require __DIR__ . '/nota-changes.php';
    require __DIR__ . '/pickup.php';
    require __DIR__ . '/offer.php';
    foreach ($sessions as $group => $cookie) {
        [$status, $headers, $body] = request($cookie, '/');
        check($status === 200 && str_contains($headers, 'no-store') && str_contains($body, explode('@', $accounts[$group][1])[0]), "$group isolated private response");
        [$status] = request($cookie, '/profil');
        check($status === 200, "$group CORE profile");
        [$status] = request($cookie, '/logout');
        check($status === 302, "$group logout");
        [$status] = request($cookie, '/');
        check(in_array($status, [302, 401], true), "$group logged-out private URL denied");
    }
    echo "SUCCESS: $count HTTP assertions; target portal_ma_test\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    foreach ($ids as $id) {
        $pdo->prepare('DELETE FROM auth_logins WHERE user_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    }
    foreach ($cookies as $cookie) { if (is_file($cookie)) { unlink($cookie); } }
    if (is_file($log)) { unlink($log); }
}
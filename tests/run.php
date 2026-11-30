<?php

/** php tests/run.php --no-coverage : runner lintas OS, tanpa mengubah php.ini global. */
$root = dirname(__DIR__);
$command = [PHP_BINARY];
if (! extension_loaded('sqlite3')) {
    $command[] = '-d';
    $command[] = 'extension=sqlite3';
}
array_push($command, $root . '/vendor/phpunit/phpunit/phpunit', ...array_slice($argv, 1));
$process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $root);
if (! is_resource($process)) {
    throw new RuntimeException('Tidak dapat menjalankan PHPUnit.');
}
exit(proc_close($process));
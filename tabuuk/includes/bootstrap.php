<?php
$config = require __DIR__ . '/../config.php';
define('ROOT', dirname(__DIR__));
define('IDLE', (int) $config['idle_seconds']);
date_default_timezone_set($config['timezone']);

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/validate.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/permissions.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/crud.php';
require __DIR__ . '/accounts.php';
require __DIR__ . '/delete.php';
require __DIR__ . '/results.php';

try {
    db_connect($config);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database-ka lama xiriiri karo. Hubi in MySQL socdo, database/tabuuk_school.sql la import gareeyay, iyo config.php.');
}

start_session();
send_security_headers();
check_csrf();

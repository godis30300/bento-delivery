<?php
require dirname(__DIR__) . '/db.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
try {
    database()->query('SELECT token FROM orders LIMIT 1');
    echo '{"status":"ok"}';
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"status":"unavailable"}';
}

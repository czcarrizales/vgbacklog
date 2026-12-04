<?php

if (getenv('DB_HOST')) {
    // Local Docker development through SSH tunnel
    $pdo = new PDO(
        'mysql:host=' . getenv('DB_HOST')
            . ';port=' . (getenv('DB_PORT') ?: '3306')
            . ';dbname=' . getenv('DB_NAME')
            . ';charset=utf8mb4',
        getenv('DB_USER'),
        getenv('DB_PASSWORD')
    );
} else {
    // Direct connection on Artemis
    $pdo = require dirname(__DIR__, 2)
        . '/vgbacklog-config.php';
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

return $pdo;
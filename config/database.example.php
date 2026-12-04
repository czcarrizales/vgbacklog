<?php

return new PDO(
    'mysql:host=localhost;dbname=vgbacklog;charset=utf8mb4',
    'YOUR_DATABASE_USERNAME',
    'YOUR_DATABASE_PASSWORD',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);
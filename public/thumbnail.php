<?php
require __DIR__ . '/includes/auth.php';
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
if (!$id || empty($_SESSION['user_id'])) {
    http_response_code(404);
    exit;
}
session_write_close();
$pdo = require __DIR__ . '/includes/database.php';
$stmt = $pdo->prepare('SELECT Thumbnail FROM Game_Thumbnail WHERE GameID = ?');
$stmt->execute([$id]);
$image = $stmt->fetchColumn();
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
if ($image === false) {
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="90" height="128"><rect width="90" height="128" fill="#e2e8f0"/><text x="45" y="68" font-size="12" text-anchor="middle" fill="#475569">No cover</text></svg>';
    exit;
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . strlen($image));
echo $image;

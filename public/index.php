<?php
try {
    $pdo = require __DIR__ . '/includes/database.php';
    $gameCount = $pdo->query("SELECT COUNT(*) FROM Game")->fetchColumn();
} catch (Throwable $e) {
    $gameCount = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>VGBacklog</title>
</head>
<body>
    <h1>VGBacklog</h1>

    <?php if ($gameCount !== null): ?>
        <p>Database connected successfully!</p>
        <p>Total games: <?= number_format($gameCount) ?></p>
    <?php else: ?>
        <p>Database connection failed.</p>
    <?php endif; ?>
</body>
</html>
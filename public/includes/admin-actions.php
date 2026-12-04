<?php

if (!isset($pdo, $user) || !isAdmin($user)) {
    http_response_code(403);
    exit('Access denied.');
}

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !in_array($action, ['add_game', 'edit_game'], true)) {
    return;
}

verifyCsrf();

try {
    $name = $_POST['game_name'] ?? '';

    if (!is_string($name)) {
        throw new InvalidArgumentException('Invalid game name.');
    }

    $name = trim($name);

    if (!preg_match('/\A.{1,200}\z/us', $name)) {
        throw new InvalidArgumentException(
            'Game name must contain 1–200 characters.'
        );
    }

    $earlyAccess = $_POST['early_access'] ?? '0';

    if (!in_array($earlyAccess, ['0', '1'], true)) {
        throw new InvalidArgumentException(
            'Invalid Early Access value.'
        );
    }

    $idOptions = [
        'options' => [
            'min_range' => 1,
            'max_range' => 4294967295
        ]
    ];

    if ($action === 'add_game') {
        if ((int) $user['PermissionLevel'] < 2) {
            http_response_code(403);
            exit('Insufficient permissions.');
        }

        $platformId = filter_var(
            $_POST['platform_id'] ?? '',
            FILTER_VALIDATE_INT,
            $idOptions
        );

        if (!$platformId) {
            throw new InvalidArgumentException(
                'Select a valid platform.'
            );
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO Game (Name, EarlyAccess, AdminID)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([
            $name,
            $earlyAccess,
            $user['AdminID']
        ]);

        $gameId = $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO Played_On (GameID, PlatformID)
             VALUES (?, ?)'
        );

        $stmt->execute([$gameId, $platformId]);

        $pdo->commit();

        $_SESSION['admin_success'] = 'Game added successfully.';

    } else {
        $gameId = filter_var(
            $_POST['game_id'] ?? '',
            FILTER_VALIDATE_INT,
            $idOptions
        );

        if (!$gameId) {
            throw new InvalidArgumentException('Invalid game ID.');
        }

        $stmt = $pdo->prepare(
            'SELECT GameID FROM Game WHERE GameID = ?'
        );

        $stmt->execute([$gameId]);

        if (!$stmt->fetch()) {
            throw new InvalidArgumentException('Game not found.');
        }

        $stmt = $pdo->prepare(
            'UPDATE Game
             SET Name = ?, EarlyAccess = ?
             WHERE GameID = ?'
        );

        $stmt->execute([
            $name,
            $earlyAccess,
            $gameId
        ]);

        $_SESSION['admin_success'] = 'Game updated successfully.';
    }

} catch (InvalidArgumentException $e) {
    $_SESSION['admin_error'] = $e->getMessage();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['admin_error'] = 'Unable to save game.';
}

header(
    'Location: index.php?' . http_build_query([
        'page' => 'admin',
        'q' => $name ?? ''
    ]),
    true,
    303
);

exit;
<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !in_array($action, ['update_library', 'delete_library'], true)) {
    return;
}

verifyCsrf();

try {
    $idOptions = [
        'options' => [
            'min_range' => 1,
            'max_range' => 4294967295
        ]
    ];

    $gameId = filter_var(
        $_POST['game_id'] ?? '',
        FILTER_VALIDATE_INT,
        $idOptions
    );

    $platformId = filter_var(
        $_POST['platform_id'] ?? '',
        FILTER_VALIDATE_INT,
        $idOptions
    );

    if (!$gameId || !$platformId) {
        throw new InvalidArgumentException(
            'Invalid game or platform.'
        );
    }

    $keys = [
        $user['UserID'],
        $gameId,
        $platformId
    ];

    // Verify that the entry belongs to this user
    $stmt = $pdo->prepare(
        'SELECT GameID
         FROM Library
         WHERE UserID = ?
           AND GameID = ?
           AND PlatformID = ?'
    );

    $stmt->execute($keys);

    if (!$stmt->fetch()) {
        throw new InvalidArgumentException(
            'Library entry not found.'
        );
    }

    if ($action === 'update_library') {
        $playTime = filter_var(
            $_POST['playtime'] ?? '',
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 0,
                'max_range' => 4294967295
            ]]
        );

        if ($playTime === false) {
            throw new InvalidArgumentException(
                'Playtime (minutes) must be a nonnegative whole number.'
            );
        }

        $lastPlayed = $_POST['last_played'] ?? '';
        $date = null;

        if ($lastPlayed !== '') {
            if (!is_string($lastPlayed)) {
                throw new InvalidArgumentException(
                    'Invalid last played date.'
                );
            }

            $parsed = DateTime::createFromFormat(
                '!Y-m-d\TH:i',
                $lastPlayed
            );

            if (!$parsed
                || $parsed->format('Y-m-d\TH:i') !== $lastPlayed
                || (int) $parsed->format('Y') < 1000) {
                throw new InvalidArgumentException(
                    'Invalid last played date.'
                );
            }

            $date = $parsed->format('Y-m-d H:i:s');
        }

        $stmt = $pdo->prepare(
            'CALL sp_update_library_entry(?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            ...$keys,
            $playTime,
            $date
        ]);

        $stmt->closeCursor();

        $_SESSION['library_success'] = 'Game updated.';

    } else {
        $stmt = $pdo->prepare(
            'CALL sp_delete_library_entry(?, ?, ?)'
        );

        $stmt->execute($keys);
        $stmt->closeCursor();

        $_SESSION['library_success'] =
            'Game removed from your library.';
    }

} catch (InvalidArgumentException $e) {
    $_SESSION['library_error'] = $e->getMessage();

} catch (PDOException $e) {
    $_SESSION['library_error'] =
        'Unable to modify the library entry.';
}

 $query = ['page' => 'library'];
foreach (['sort', 'dir', 'generate_report', 'start_date', 'end_date'] as $key) {
    if (is_string($_GET[$key] ?? null)) $query[$key] = $_GET[$key];
}
header('Location: index.php?' . http_build_query($query), true, 303);
exit;
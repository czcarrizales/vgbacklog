<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !in_array($action, ['save_platform', 'remove_platform'], true)) {
    return;
}

verifyCsrf();

try {
    $platformId = filter_var(
        $_POST['platform_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 4294967295
        ]]
    );

    if (!$platformId) {
        throw new InvalidArgumentException(
            'Invalid platform.'
        );
    }

    if ($action === 'save_platform') {
        $model = $_POST['model'] ?? '';

        if (!is_string($model)
            || !preg_match('/\A.{0,100}\z/us', $model)) {
            throw new InvalidArgumentException(
                'Model must be 100 characters or fewer.'
            );
        }

        $model = trim($model);

        $stmt = $pdo->prepare(
            'INSERT INTO User_Model
                (UserID, PlatformID, Model)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                Model = VALUES(Model)'
        );

        $stmt->execute([
            $user['UserID'],
            $platformId,
            $model !== '' ? $model : null
        ]);

        $_SESSION['profile_success'] = 'Platform saved.';

    } else {
        $stmt = $pdo->prepare(
            'DELETE FROM User_Model
             WHERE UserID = ?
               AND PlatformID = ?'
        );

        $stmt->execute([
            $user['UserID'],
            $platformId
        ]);

        $_SESSION['profile_success'] = $stmt->rowCount()
            ? 'Platform removed.'
            : 'Platform was not found.';
    }

} catch (InvalidArgumentException $e) {
    $_SESSION['profile_error'] = $e->getMessage();

} catch (PDOException $e) {
    $_SESSION['profile_error'] =
        'Unable to modify your platforms.';
}

header('Location: index.php?page=profile', true, 303);
exit;
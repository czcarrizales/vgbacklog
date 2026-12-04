<?php

require __DIR__ . '/includes/auth.php';
$pdo = require __DIR__ . '/includes/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare(
            'SELECT UserID, Password
             FROM User
             WHERE Username = ?'
        );

        $stmt->execute([$username]);
        $account = $stmt->fetch();

        if ($account && password_verify(
            $password,
            $account['Password']
        )) {
            session_regenerate_id(true);

            $_SESSION = [
                'user_id' => $account['UserID']
            ];

            header('Location: index.php', true, 303);
            exit;
        }

        $error = 'Invalid username or password.';
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();

        header('Location: index.php', true, 303);
        exit;
    }
}

$user = currentUser($pdo);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>VGBacklog</title>
</head>
<body>

    <h1>VGBacklog</h1>

    <?php if (!$user): ?>

        <h2>Log In</h2>

        <?php if ($error): ?>
            <p style="color: red;">
                <?= escape($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action"
                   value="login">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <p>
                <label>
                    Username<br>
                    <input type="text" name="username"
                           autocomplete="username" required>
                </label>
            </p>

            <p>
                <label>
                    Password<br>
                    <input type="password" name="password"
                           autocomplete="current-password"
                           required>
                </label>
            </p>

            <button type="submit">Log In</button>
        </form>

    <?php else: ?>

        <p>Welcome, <?= escape($user['Username']) ?>!</p>

        <?php if (isAdmin($user)): ?>

            <h2>Admin Dashboard</h2>

            <p>Permission Level:
                <?= escape($user['PermissionLevel']) ?>
            </p>

        <?php else: ?>

            <h2>My Library</h2>

            <p>Regular User</p>

        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action"
                   value="logout">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <button type="submit">Log Out</button>
        </form>

    <?php endif; ?>

</body>
</html>
<?php

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';

$pdo = require __DIR__ . '/includes/database.php';

header('Cache-Control: no-store');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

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

if (!$user) {
    renderHeader('Log In');
?>
    <div class="login-panel">
        <h2>Log In</h2>

        <?php if ($error): ?>
            <p class="error"><?= escape($error) ?></p>
        <?php endif; ?>

        <form method="POST" action="index.php">
            <input type="hidden" name="action" value="login">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <p>
                <label for="username">Username</label>
                <input id="username" type="text"
                       name="username"
                       autocomplete="username" required>
            </p>

            <p>
                <label for="password">Password</label>
                <input id="password" type="password"
                       name="password"
                       autocomplete="current-password"
                       required>
            </p>

            <button type="submit">Log In</button>
        </form>
    </div>
<?php
    renderFooter();
    exit;
}

$pages = [
    'library' => 'My Library',
    'catalog' => 'Game Catalog',
    'statistics' => 'Game Statistics',
    'details' => 'Game Details',
    'profile' => 'My Profile',
    'admin' => 'Admin Dashboard'
];

$page = $_GET['page']
    ?? (isAdmin($user) ? 'admin' : 'library');

if (!is_string($page) || !isset($pages[$page])) {
    http_response_code(404);
    renderHeader('Page Not Found', $user);
    echo '<h2>Page not found.</h2>';
    renderFooter();
    exit;
}

if ($page === 'admin' && !isAdmin($user)) {
    http_response_code(403);
    renderHeader('Access Denied', $user);
    echo '<h2>Access denied.</h2>';
    renderFooter();
    exit;
}

if ($page === 'catalog'
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'add_library') {

    $gameId = filter_var(
        $_POST['game_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 4294967295
        ]]
    );

    $platformId = filter_var(
        $_POST['platform_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => [
            'min_range' => 1,
            'max_range' => 4294967295
        ]]
    );

    if (!$gameId || !$platformId) {
        $_SESSION['catalog_error'] =
            'Invalid game or platform.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'CALL sp_add_library_entry(?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $user['UserID'],
                $gameId,
                $platformId,
                0,
                null
            ]);

            $stmt->closeCursor();

            header(
                'Location: index.php?page=library',
                true,
                303
            );
            exit;

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $_SESSION['catalog_error'] =
                    'This game and platform are already in your library.';
            } else {
                $_SESSION['catalog_error'] =
                    'Unable to add this game.';
            }
        }
    }

    $query = http_build_query([
        'page' => 'catalog',
        'q' => $_GET['q'] ?? '',
        'platform' => $_GET['platform'] ?? 0,
        'genres' => is_array($_GET['genres'] ?? null) ? array_values(array_filter($_GET['genres'], 'is_string')) : [],
        'grouped' => ($_GET['grouped'] ?? '1') === '0' ? '0' : '1',
        'p' => $_GET['p'] ?? 1,
        'sort' => $_GET['sort'] ?? '',
        'dir' => $_GET['dir'] ?? ''
    ]);

    header('Location: index.php?' . $query, true, 303);
    exit;
}

if ($page === 'library') {
    require __DIR__ . '/includes/library-actions.php';
}

if ($page === 'profile') {
    require __DIR__ . '/includes/profile-actions.php';
}

if ($page === 'admin') {
    require __DIR__ . '/includes/admin-actions.php';
}

renderHeader($pages[$page], $user, $page);

?>

<h2><?= escape($pages[$page]) ?></h2>

<?php if ($page === 'admin'): ?>

    <?php require __DIR__ . '/pages/admin.php'; ?>

<?php elseif ($page === 'library'): ?>

    <?php require __DIR__ . '/pages/library.php'; ?>

<?php elseif ($page === 'catalog'): ?>

    <?php require __DIR__ . '/pages/catalog.php'; ?>

<?php elseif ($page === 'statistics'): ?>

    <?php require __DIR__ . '/pages/statistics.php'; ?>

<?php elseif ($page === 'details'): ?>

    <?php require __DIR__ . '/pages/details.php'; ?>

<?php elseif ($page === 'profile'): ?>

    <?php require __DIR__ . '/pages/profile.php'; ?>

<?php endif; ?>

<?php renderFooter(); ?>
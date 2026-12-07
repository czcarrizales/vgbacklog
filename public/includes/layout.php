<?php

function renderHeader($title, $user = null, $page = '') {
    $links = [
        'library' => 'My Library',
        'catalog' => 'Catalog',
        'statistics' => 'Statistics',
        'profile' => 'Profile'
    ];

    if (isAdmin($user)) {
        $links['admin'] = 'Admin Dashboard';
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> | VGBacklog</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header>
    <div class="header-content">
        <h1>VGBacklog</h1>

        <?php if ($user): ?>
            <div class="account">
                <span><?= escape($user['Username']) ?></span>

                <form method="POST" action="index.php">
                    <input type="hidden" name="action"
                           value="logout">

                    <input type="hidden" name="csrf_token"
                           value="<?= escape(csrfToken()) ?>">

                    <button type="submit">Log Out</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>

<?php if ($user): ?>
    <nav>
        <?php foreach ($links as $key => $label): ?>
            <a href="index.php?page=<?= escape($key) ?>"
               class="<?= $page === $key ? 'active' : '' ?>">
                <?= escape($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<main>
<?php
}

function renderFooter() {
?>
</main>
</body>
</html>
<?php
}
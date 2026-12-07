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
<html lang="en" data-theme="<?= escape(appearanceTheme($user ? ($user['Theme'] ?? null) : ($_COOKIE['vgbacklog_theme'] ?? null))) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> | VGBacklog</title>
    <link rel="stylesheet" href="assets/style.css?v=appearance2">
</head>
<body>

<header>
    <div class="header-content">
        <h1 class="brand"><svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true"><rect width="32" height="32" rx="7" fill="currentColor"/><path d="M10 9h12c3 0 5 3 6 11l-4 4-5-5h-6l-5 5-4-4c1-8 3-11 6-11z" fill="var(--header)"/><path d="M11 12v6m-3-3h6" stroke="currentColor" stroke-width="2"/><circle cx="22" cy="13" r="1.5" fill="currentColor"/><circle cx="25" cy="16" r="1.5" fill="currentColor"/></svg><span>VGBacklog</span></h1>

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
    <nav><div class="nav-content">
        <?php foreach ($links as $key => $label): ?>
            <a href="index.php?page=<?= escape($key) ?>"
               class="<?= $page === $key ? 'active' : '' ?>">
                <?= escape($label) ?>
            </a>
        <?php endforeach; ?>
    </div></nav>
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
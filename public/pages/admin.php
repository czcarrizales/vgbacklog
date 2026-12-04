<?php

if (!isset($pdo, $user) || !isAdmin($user)) {
    http_response_code(403);
    exit('Access denied.');
}

$level = (int) $user['PermissionLevel'];
$search = $_GET['q'] ?? '';

$search = is_string($search) ? trim($search) : '';

$pageNumber = max(1, (int) ($_GET['p'] ?? 1));
$pageSize = 25;

$stmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM Game
     WHERE Name LIKE ?'
);

$stmt->execute(['%' . $search . '%']);

$total = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $pageSize));
$pageNumber = min($pageNumber, $totalPages);
$offset = ($pageNumber - 1) * $pageSize;

$stmt = $pdo->prepare(
    "SELECT GameID, Name, EarlyAccess
     FROM Game
     WHERE Name LIKE ?
     ORDER BY Name, GameID
     LIMIT $pageSize OFFSET $offset"
);

$stmt->execute(['%' . $search . '%']);
$games = $stmt->fetchAll();

$platforms = $pdo->query(
    'SELECT PlatformID, Name
     FROM Platform
     ORDER BY Name'
)->fetchAll();

$error = $_SESSION['admin_error'] ?? '';
$success = $_SESSION['admin_success'] ?? '';

unset(
    $_SESSION['admin_error'],
    $_SESSION['admin_success']
);

function adminUrl($number, $search) {
    return 'index.php?' . http_build_query([
        'page' => 'admin',
        'q' => $search,
        'p' => $number
    ]);
}

?>

<p>
    <strong>Permission Level:</strong>
    <?= escape($level) ?>
</p>

<?php if ($error): ?>
    <p class="error"><?= escape($error) ?></p>
<?php endif; ?>

<?php if ($success): ?>
    <p class="success"><?= escape($success) ?></p>
<?php endif; ?>

<?php if ($level >= 2): ?>

    <section class="feature-section">

        <h2>Add Game</h2>

        <form method="POST"
              action="index.php?page=admin"
              class="report-form">

            <input type="hidden"
                   name="action"
                   value="add_game">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <div>
                <label for="game-name">Game Name</label>

                <input type="text"
                       id="game-name"
                       name="game_name"
                       maxlength="200"
                       required>
            </div>

            <div>
                <label for="initial-platform">
                    Initial Platform
                </label>

                <select id="initial-platform"
                        name="platform_id" required>

                    <option value="">Select Platform</option>

                    <?php foreach ($platforms as $platform): ?>

                        <option value="<?= escape($platform['PlatformID']) ?>">
                            <?= escape($platform['Name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <label for="early-access">Early Access</label>

                <select id="early-access" name="early_access">
                    <option value="0">No</option>
                    <option value="1">Yes</option>
                </select>
            </div>

            <button type="submit">Add Game</button>

        </form>

    </section>

<?php endif; ?>

<section class="feature-section">

    <h2>Manage Existing Games</h2>

    <form method="GET"
          action="index.php"
          class="search-bar">

        <input type="hidden" name="page" value="admin">

        <input type="search"
               name="q"
               placeholder="Search games..."
               value="<?= escape($search) ?>">

        <button type="submit">Search</button>

        <a href="index.php?page=admin">Clear</a>

    </form>

    <p><?= number_format($total) ?> matching games</p>

    <?php if (!$games): ?>

        <div class="empty-state">
            No matching games found.
        </div>

    <?php else: ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Game ID</th>
                        <th>Game Name</th>
                        <th>Early Access</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($games as $game): ?>

                        <?php
                        $formId = 'game-' . $game['GameID'];
                        ?>

                        <tr>
                            <td><?= escape($game['GameID']) ?></td>

                            <td>
                                <input type="text"
                                       name="game_name"
                                       class="admin-name-input"
                                       form="<?= escape($formId) ?>"
                                       maxlength="200"
                                       required
                                       value="<?= escape($game['Name']) ?>">
                            </td>

                            <td>
                                <select name="early_access"
                                        form="<?= escape($formId) ?>">

                                    <option value="0"
                                        <?= (int) $game['EarlyAccess'] === 0
                                            ? 'selected' : '' ?>>
                                        No
                                    </option>

                                    <option value="1"
                                        <?= (int) $game['EarlyAccess'] === 1
                                            ? 'selected' : '' ?>>
                                        Yes
                                    </option>

                                </select>
                            </td>

                            <td>
                                <form method="POST"
                                      id="<?= escape($formId) ?>"
                                      action="index.php?page=admin">

                                    <input type="hidden"
                                           name="action"
                                           value="edit_game">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="game_id"
                                           value="<?= escape($game['GameID']) ?>">

                                    <button type="submit">
                                        Save
                                    </button>

                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">

            <?php if ($pageNumber > 1): ?>

                <a href="<?= escape(adminUrl(
                    $pageNumber - 1, $search
                )) ?>">Previous</a>

            <?php endif; ?>

            <span>
                Page <?= $pageNumber ?> of <?= $totalPages ?>
            </span>

            <?php if ($pageNumber < $totalPages): ?>

                <a href="<?= escape(adminUrl(
                    $pageNumber + 1, $search
                )) ?>">Next</a>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</section>
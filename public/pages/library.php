<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$stmt = $pdo->prepare(
    'SELECT *
     FROM vw_library_statistics
     WHERE UserID = ?'
);

$stmt->execute([$user['UserID']]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT *
     FROM vw_user_library
     WHERE UserID = ?
     ORDER BY GameName, PlatformName'
);

$stmt->execute([$user['UserID']]);
$games = $stmt->fetchAll();

$error = $_SESSION['library_error'] ?? '';
$success = $_SESSION['library_success'] ?? '';

unset(
    $_SESSION['library_error'],
    $_SESSION['library_success']
);

?>

<?php if ($error): ?>
    <p class="error"><?= escape($error) ?></p>
<?php endif; ?>

<?php if ($success): ?>
    <p class="success"><?= escape($success) ?></p>
<?php endif; ?>

<div class="stats-grid">

    <div class="stat-card">
        <span>Library Entries</span>
        <strong>
            <?= number_format($stats['TotalEntries']) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span>Unique Games</span>
        <strong>
            <?= number_format($stats['UniqueGames']) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span>Platforms</span>
        <strong>
            <?= number_format($stats['TotalPlatforms']) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span>Total Playtime</span>
        <strong>
            <?= number_format($stats['TotalPlayTime']) ?>
        </strong>
    </div>

</div>

<p>
    Last played:
    <?= escape($stats['LastPlayed'] ?? 'Never') ?>
</p>

<p>
    <a class="button-link" href="index.php?page=catalog">
        Browse Catalog
    </a>
</p>

<?php if (!$games): ?>

    <div class="empty-state">
        <h3>Your library is empty.</h3>
        <p>Add games from the catalog to get started.</p>
    </div>

<?php else: ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Game</th>
                    <th>Platform</th>
                    <th>Playtime</th>
                    <th>Last Played</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($games as $game): ?>

                    <?php
                    $formId = 'edit-'
                        . $game['GameID'] . '-'
                        . $game['PlatformID'];

                    $lastPlayed = $game['LastTimePlayed']
                        ? date(
                            'Y-m-d\TH:i',
                            strtotime($game['LastTimePlayed'])
                        )
                        : '';
                    ?>

                    <tr>
                        <td><?= escape($game['GameName']) ?></td>

                        <td><?= escape($game['PlatformName']) ?></td>

                        <td>
                            <input type="number"
                                   name="playtime"
                                   form="<?= escape($formId) ?>"
                                   class="playtime-input"
                                   min="0"
                                   max="4294967295"
                                   step="1"
                                   required
                                   value="<?= escape($game['PlayTime']) ?>">
                        </td>

                        <td>
                            <input type="datetime-local"
                                   name="last_played"
                                   form="<?= escape($formId) ?>"
                                   value="<?= escape($lastPlayed) ?>">
                        </td>

                        <td>
                            <div class="row-actions">

                                <form method="POST"
                                      id="<?= escape($formId) ?>"
                                      action="index.php?page=library">

                                    <input type="hidden"
                                           name="action"
                                           value="update_library">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="game_id"
                                           value="<?= escape($game['GameID']) ?>">

                                    <input type="hidden"
                                           name="platform_id"
                                           value="<?= escape($game['PlatformID']) ?>">

                                    <button type="submit">
                                        Save
                                    </button>

                                </form>

                                <form method="POST"
                                      action="index.php?page=library"
                                      onsubmit="return confirm('Remove this game from your library?');">

                                    <input type="hidden"
                                           name="action"
                                           value="delete_library">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="game_id"
                                           value="<?= escape($game['GameID']) ?>">

                                    <input type="hidden"
                                           name="platform_id"
                                           value="<?= escape($game['PlatformID']) ?>">

                                    <button type="submit"
                                            class="danger-button">
                                        Remove
                                    </button>

                                </form>

                            </div>
                        </td>
                    </tr>

                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>

<?php

require __DIR__ . '/library-report.php';
require __DIR__ . '/library-history.php';

?>
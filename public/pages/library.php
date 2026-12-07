<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../includes/table-sort.php';
$columns = ['GameName' => 'Game', 'PlatformName' => 'Platform', 'PlayTime' => 'Playtime (minutes)', 'LastTimePlayed' => 'Last Played'];
[$sort, $direction] = tableSort($columns);
$missingOrder = '';
if (in_array($sort, ['LastTimePlayed'], true)) {
    $missingOrder = "($sort IS NULL) ASC, ";
}
$order = ($sort ? $missingOrder . $sort . ' ' . strtoupper($direction) . ', ' : '') . 'GameName, PlatformName, GameID, PlatformID';

$libraryQuery = ['page' => 'library', 'sort' => $sort, 'dir' => $direction];
foreach (['generate_report', 'start_date', 'end_date'] as $key) {
    if (is_string($_GET[$key] ?? null)) $libraryQuery[$key] = $_GET[$key];
}
$libraryUrl = 'index.php?' . http_build_query($libraryQuery);

$stmt = $pdo->prepare(
    'SELECT *
     FROM vw_library_statistics
     WHERE UserID = ?'
);

$stmt->execute([$user['UserID']]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare(
    "SELECT *
     FROM vw_user_library
     WHERE UserID = ?
     ORDER BY $order"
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
        <span><svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="14" rx="2"/><path d="M8 9h8M8 13h8"/></svg>Library Entries</span>
        <strong>
            <?= number_format($stats['TotalEntries']) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span><svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10c3 0 5 3 5 8l-3 3-4-4H9l-4 4-3-3c0-5 2-8 5-8zM7 9v5M4.5 11.5h5M16 10h.1M19 13h.1"/></svg>Unique Games</span>
        <strong>
            <?= number_format($stats['UniqueGames']) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span><svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v4M7 21h10"/></svg>Platforms</span>
        <strong>
            <?= number_format($stats['TotalPlatforms']) ?>
        </strong>
    </div>

    <div class="stat-card">
        <span><svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/></svg>Total Playtime (minutes)</span>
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
                    <?php foreach ($columns as $column => $label) { sortHeading($column, $label, $sort, $direction, $libraryQuery); } ?>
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
                        <td>
                            <a class="community-game" href="index.php?page=details&amp;id=<?= escape($game['GameID']) ?>">
                                <img src="thumbnail.php?id=<?= escape($game['GameID']) ?>" alt="" width="45" height="64" loading="lazy">
                                <span><?= escape($game['GameName']) ?></span>
                            </a>
                        </td>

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
                                      action="<?= escape($libraryUrl) ?>">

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
                                      action="<?= escape($libraryUrl) ?>"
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
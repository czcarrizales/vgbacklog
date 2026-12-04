<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$search = trim((string) ($_GET['q'] ?? ''));
$platform = max(0, (int) ($_GET['platform'] ?? 0));
$pageNumber = max(1, (int) ($_GET['p'] ?? 1));
$pageSize = 25;

$where = ['GameName LIKE ?'];
$params = ['%' . $search . '%'];

if ($platform > 0) {
    $where[] = 'PlatformID = ?';
    $params[] = $platform;
}

$whereSql = implode(' AND ', $where);

// Retrieve available platforms
$platforms = $pdo->query(
    'SELECT PlatformID, Name
     FROM Platform
     ORDER BY Name'
)->fetchAll();

// Count matching results
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM vw_game_catalog
     WHERE $whereSql"
);

$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $pageSize));
$pageNumber = min($pageNumber, $totalPages);
$offset = ($pageNumber - 1) * $pageSize;

// Retrieve one page of results
$stmt = $pdo->prepare(
    "SELECT *
     FROM vw_game_catalog
     WHERE $whereSql
     ORDER BY GameName, PlatformName, GameID, PlatformID
     LIMIT $pageSize OFFSET $offset"
);

$stmt->execute($params);
$games = $stmt->fetchAll();

function catalogUrl($number, $search, $platform) {
    return 'index.php?' . http_build_query([
        'page' => 'catalog',
        'q' => $search,
        'platform' => $platform,
        'p' => $number
    ]);
}

$error = $_SESSION['catalog_error'] ?? '';
unset($_SESSION['catalog_error']);

?>

<?php if ($error): ?>
    <p class="error"><?= escape($error) ?></p>
<?php endif; ?>

<form method="GET" action="index.php" class="search-bar">

    <input type="hidden" name="page" value="catalog">

    <input type="search" name="q"
           placeholder="Search games..."
           value="<?= escape($search) ?>">

    <select name="platform">
        <option value="0">All Platforms</option>

        <?php foreach ($platforms as $item): ?>
            <option
                value="<?= escape($item['PlatformID']) ?>"
                <?= $platform === (int) $item['PlatformID']
                    ? 'selected' : '' ?>>
                <?= escape($item['Name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Search</button>

    <a href="index.php?page=catalog">Clear</a>

</form>

<p><?= number_format($total) ?> matching releases</p>

<?php if (!$games): ?>

    <div class="empty-state">
        No matching games found.
    </div>

<?php else: ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Game</th>
                    <th>Platform</th>
                    <th>Release Date</th>
                    <th>Publisher</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($games as $game): ?>
                    <tr>
                        <td>
    <a href="index.php?page=details&amp;id=<?= escape($game['GameID']) ?>">
        <?= escape($game['GameName']) ?>
    </a>
</td>

                        <td><?= escape($game['PlatformName']) ?></td>

                        <td><?= escape(
                            $game['ReleaseDate'] ?? 'Unknown'
                        ) ?></td>

                        <td><?= escape(
                            $game['PublisherName'] ?? 'Unknown'
                        ) ?></td>

                        <td>
                            <form method="POST"
                                  action="<?= escape(catalogUrl(
                                      $pageNumber, $search, $platform
                                  )) ?>">

                                <input type="hidden"
                                       name="action"
                                       value="add_library">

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
                                    + Add to Library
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
            <a href="<?= escape(catalogUrl(
                $pageNumber - 1, $search, $platform
            )) ?>">Previous</a>
        <?php endif; ?>

        <span>
            Page <?= $pageNumber ?> of <?= $totalPages ?>
        </span>

        <?php if ($pageNumber < $totalPages): ?>
            <a href="<?= escape(catalogUrl(
                $pageNumber + 1, $search, $platform
            )) ?>">Next</a>
        <?php endif; ?>

    </div>

<?php endif; ?>
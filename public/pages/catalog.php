<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$search = trim((string) ($_GET['q'] ?? ''));
$platform = max(0, (int) ($_GET['platform'] ?? 0));
$pageNumber = max(1, (int) ($_GET['p'] ?? 1));
$pageSize = 25;
// Default to grouped mode; an explicit 0 selects individual releases.
$grouped = ($_GET['grouped'] ?? '1') !== '0';

require_once __DIR__ . '/../includes/table-sort.php';
$columns = ['GameName' => 'Game', 'PlatformName' => 'Platform', 'ReleaseDate' => 'Release Date', 'PublisherName' => 'Publisher'];
if ($grouped) {
    $columns['PlatformName'] = 'Platforms';
    $columns['ReleaseDate'] = 'First Release';
    $columns['PublisherName'] = 'Publishers';
}
[$sort, $direction] = tableSort($columns);
$missingOrder = '';
if (in_array($sort, ['ReleaseDate'], true)) {
    $missingOrder = "($sort IS NULL) ASC, ";
} elseif (in_array($sort, ['PublisherName'], true)) {
    $missingOrder = "($sort IS NULL OR LOWER(TRIM($sort)) IN ('', 'unknown', 'n/a', 'unavailable')) ASC, ";
}
$order = ($sort ? $missingOrder . $sort . ' ' . strtoupper($direction) . ', ' : '') . ($grouped ? 'GameName, GameID' : 'GameName, PlatformName, GameID, PlatformID');



$availableGenres = $pdo->query('SELECT DISTINCT GenreType FROM Genre ORDER BY GenreType')->fetchAll(PDO::FETCH_COLUMN);
$requested = $_GET['genres'] ?? [];
$genres = is_array($requested) ? array_values(array_intersect($availableGenres, array_filter($requested, 'is_string'))) : [];
$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = 'GameName LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($genres) {
    // Match any selected genre, without multiplying platform release rows.
    $marks = implode(', ', array_fill(0, count($genres), '?'));
    $where[] = "GameID IN (SELECT GameID FROM Genre WHERE GenreType IN ($marks))";
    $params = array_merge($params, $genres);
}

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
    "SELECT " . ($grouped ? "COUNT(DISTINCT GameID)" : "COUNT(*)") . "
     FROM vw_game_catalog
     WHERE $whereSql"
);

$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $pageSize));
$pageNumber = min($pageNumber, $totalPages);
$offset = ($pageNumber - 1) * $pageSize;

// Aggregate only in grouped mode. Filters apply to matching releases first.
if ($grouped) {
    // Keep long platform/publisher lists intact (session setting only).
    $pdo->exec('SET SESSION group_concat_max_len = 65535');
    $sql = "SELECT GameID, GameName,
                   GROUP_CONCAT(DISTINCT PlatformName ORDER BY PlatformName SEPARATOR ', ') AS PlatformName,
                   MIN(ReleaseDate) AS ReleaseDate,
                   GROUP_CONCAT(DISTINCT CASE
                       WHEN LOWER(TRIM(PublisherName)) NOT IN ('', 'unknown', 'n/a', 'unavailable')
                       THEN PublisherName END ORDER BY PublisherName SEPARATOR ', ') AS PublisherName
            FROM vw_game_catalog
            WHERE $whereSql
            GROUP BY GameID, GameName
            ORDER BY $order
            LIMIT $pageSize OFFSET $offset";
} else {
    $sql = "SELECT * FROM vw_game_catalog WHERE $whereSql
            ORDER BY $order LIMIT $pageSize OFFSET $offset";
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$games = $stmt->fetchAll();

// Get platform IDs for this page in one query, not one query per game.
$releaseChoices = [];
if ($grouped && $games) {
    $ids = array_column($games, 'GameID');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $choiceSql = "SELECT DISTINCT GameID, PlatformID, PlatformName
                  FROM vw_game_catalog WHERE GameID IN ($marks)";
    if ($platform > 0) {
        $choiceSql .= ' AND PlatformID = ?';
        $ids[] = $platform;
    }
    $stmt = $pdo->prepare($choiceSql . ' ORDER BY PlatformName, PlatformID');
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $release) {
        $releaseChoices[$release['GameID']][] = $release;
    }
}

function catalogUrl($number, $search, $platform) {
    global $sort, $direction, $grouped, $genres;
    return 'index.php?' . http_build_query([
        'page' => 'catalog',
        'q' => $search,
        'platform' => $platform,
        'genres' => $genres,
        'grouped' => $grouped ? '1' : '0',
        'p' => $number,
        'sort' => $sort, 'dir' => $direction
    ]);
}

$error = $_SESSION['catalog_error'] ?? '';
unset($_SESSION['catalog_error']);

?>

<?php if ($error): ?>
    <p class="error"><?= escape($error) ?></p>
<?php endif; ?>

<style>
.catalog-filters { display:grid; grid-template-columns:minmax(0, 1.6fr) minmax(0, 1fr) max-content max-content max-content; align-items:start; gap:8px 12px; margin-bottom:12px; }
.catalog-filters > input[type=search], .catalog-filters > select, .catalog-filters > details > summary, .catalog-filters > button { width:100%; height:36px; min-width:0; box-sizing:border-box; margin:0; }
.catalog-filters > .genre-picker > summary { white-space:nowrap; }
.catalog-filters > .catalog-clear { align-self:center; grid-column:5; grid-row:1; }
.catalog-filters > .catalog-group { grid-column:2 / 4; display:flex; align-items:center; gap:6px; margin:2px 0 0; font-size:14px; }
.catalog-group input[type=checkbox] { margin:0; width:auto; }
@media(max-width:750px) {
    .catalog-filters { grid-template-columns:minmax(0,1fr) minmax(0,1fr) max-content; }
    .catalog-filters > input[type=search] { grid-column:1 / -1; }
    .catalog-filters > .catalog-group { grid-column:1 / 3; }
    .catalog-filters > .catalog-clear { grid-column:3; grid-row:3; justify-self:center; }
}
</style>
<form method="GET" action="index.php" class="catalog-filters">

    <input type="hidden" name="page" value="catalog">
    <input type="hidden" name="sort" value="<?= escape($sort) ?>">
    <input type="hidden" name="dir" value="<?= escape($direction) ?>">

    <input type="search" name="q"
           placeholder="Search games..."
           value="<?= escape($search) ?>">

    <select name="platform" aria-label="Platform">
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
    <details class="genre-picker">
        <summary>Genres (<?= $genres ? count($genres) . ' selected' : 'all' ?>)</summary>
        <div class="genre-options">
            <?php foreach ($availableGenres as $genre): ?>
                <label><input type="checkbox" name="genres[]" value="<?= escape($genre) ?>" <?= in_array($genre, $genres, true) ? 'checked' : '' ?>> <?= escape($genre) ?></label>
            <?php endforeach; ?>
        </div>
    </details>
    <button type="submit">Search</button>
    <a class="catalog-clear" href="index.php?page=catalog&amp;grouped=<?= $grouped ? 1 : 0 ?>">Clear</a>
    <label class="catalog-group">
        <input type="hidden" name="grouped" value="0">
        <input type="checkbox" name="grouped" value="1" <?= $grouped ? 'checked' : '' ?> onchange="this.form.submit()">
        Group by Game
    </label>

</form>

<p><?= number_format($total) ?> matching <?= $grouped ? 'games' : 'releases' ?></p>

<?php if (!$games): ?>

    <div class="empty-state">
        No matching games found.
    </div>

<?php else: ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <?php foreach ($columns as $column => $label) { sortHeading($column, $label, $sort, $direction, ['page' => 'catalog', 'q' => $search, 'platform' => $platform, 'genres' => $genres, 'grouped' => $grouped ? '1' : '0']); } ?>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($games as $game): ?>
                    <tr>
                        <td>
                            <a class="community-game" href="index.php?page=details&amp;id=<?= escape($game['GameID']) ?>">
                                <img src="thumbnail.php?id=<?= escape($game['GameID']) ?>" alt="" width="45" height="64" loading="lazy">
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

                                <?php $choices = $grouped ? ($releaseChoices[$game['GameID']] ?? []) : [$game]; ?>
                                <?php if (count($choices) > 1): ?>
                                    <select name="platform_id" required aria-label="Platform for <?= escape($game['GameName']) ?>" style="max-width:100%; margin-bottom:4px;">
                                        <option value="">Choose platform</option>
                                        <?php foreach ($choices as $choice): ?>
                                            <option value="<?= escape($choice['PlatformID']) ?>"><?= escape($choice['PlatformName']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($choices): ?>
                                    <input type="hidden" name="platform_id" value="<?= escape($choices[0]['PlatformID']) ?>">
                                <?php endif; ?>

                                <button type="submit" <?= !$choices ? 'disabled' : '' ?>>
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
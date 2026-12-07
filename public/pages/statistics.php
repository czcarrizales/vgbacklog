<?php
if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$columns = [
    'GameName' => 'Game', 'Genres' => 'Genres',
    'TotalOwners' => 'Total owners', 'NeverPlayedPercent' => 'Never played (%)',
    'AvgPlayTimeHours' => 'Avg. playtime (hours)',
    'ActivePlayers30Days' => 'Active players (30 days)',
    'AvgDaysSinceLastPlayed' => 'Avg. days since last played'
];
$ranges = [
    'never' => ['NeverPlayedPercent', 'Never played (%)', 100, '0.01'],
    'hours' => ['AvgPlayTimeHours', 'Avg. playtime (hours)', null, '0.01'],
    'active' => ['ActivePlayers30Days', 'Active players (30 days)', null, '1'],
    'days' => ['AvgDaysSinceLastPlayed', 'Avg. days since last played', null, '0.01']
];
function statsInput($key) {
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
$search = statsInput('q');
$sort = statsInput('sort');
$direction = statsInput('dir');
if (!isset($columns[$sort]) || !in_array($direction, ['asc', 'desc'], true)) {
    $sort = $direction = '';
}
$missingOrder = '';
if (in_array($sort, ['NeverPlayedPercent', 'AvgPlayTimeHours', 'AvgDaysSinceLastPlayed'], true)) {
    $missingOrder = "($sort IS NULL) ASC, ";
} elseif (in_array($sort, ['Genres'], true)) {
    $missingOrder = "($sort IS NULL OR LOWER(TRIM($sort)) IN ('', 'unknown', 'n/a', 'unavailable')) ASC, ";
}
$order = ($sort ? $missingOrder . $sort . ' ' . strtoupper($direction) . ', ' : '') . 'GameName, GameID';
$availableGenres = $pdo->query('SELECT DISTINCT GenreType FROM Genre ORDER BY GenreType')->fetchAll(PDO::FETCH_COLUMN);
$requested = $_GET['genres'] ?? [];
$genres = is_array($requested) ? array_values(array_intersect($availableGenres, array_filter($requested, 'is_string'))) : [];
$where = ['GameName LIKE ?'];
$params = ['%' . $search . '%'];
if ($genres) {
    $placeholders = implode(', ', array_fill(0, count($genres), '?'));
    $where[] = "EXISTS (SELECT 1 FROM Genre ge WHERE ge.GameID = s.GameID AND ge.GenreType IN ($placeholders))";
    $params = array_merge($params, $genres);
}
$values = [];
$errors = [];
foreach ($ranges as $key => [$column, $label, $max, $step]) {
    foreach (['min' => '>=', 'max' => '<='] as $bound => $operator) {
        $field = $key . '_' . $bound;
        $value = statsInput($field);
        $values[$field] = $value;
        if ($value === '') continue;
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0 || ($max !== null && (float) $value > $max) || ($step === '1' && floor((float) $value) != (float) $value)) {
            $errors[] = "Invalid $label $bound.";
            continue;
        }
        $where[] = "$column $operator ?";
        $params[] = $value;
    }
    if (is_numeric($values[$key . '_min']) && is_numeric($values[$key . '_max']) && (float) $values[$key . '_min'] > (float) $values[$key . '_max']) {
        $errors[] = "$label: minimum exceeds maximum.";
    }
}
$query = array_merge(['page' => 'statistics', 'q' => $search, 'genres' => $genres, 'sort' => $sort, 'dir' => $direction], $values);
function statsUrl($query, $changes = []) {
    return 'index.php?' . http_build_query(array_merge($query, $changes));
}
$pageSize = 25;
$pageNumber = max(1, (int) statsInput('p'));
$total = 0;
$games = [];
if (!$errors) {
    $whereSql = implode(' AND ', $where);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vw_game_statistics s WHERE $whereSql");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $pageNumber = min($pageNumber, max(1, (int) ceil($total / $pageSize)));
    $offset = ($pageNumber - 1) * $pageSize;
    $stmt = $pdo->prepare("SELECT s.* FROM vw_game_statistics s WHERE $whereSql ORDER BY $order LIMIT $pageSize OFFSET $offset");
    $stmt->execute($params);
    $games = $stmt->fetchAll();
}
$totalPages = max(1, (int) ceil($total / $pageSize));
?>
<form method="GET" action="index.php" class="community-filters">
    <input type="hidden" name="page" value="statistics">
    <input type="hidden" name="sort" value="<?= escape($sort) ?>">
    <input type="hidden" name="dir" value="<?= escape($direction) ?>">
    <div class="search-bar">
        <input type="search" name="q" aria-label="Game name" placeholder="Search games..." value="<?= escape($search) ?>">
        <details class="genre-picker">
            <summary>Genres (<?= $genres ? count($genres) . ' selected' : 'all' ?>)</summary>
            <div class="genre-options">
                <?php foreach ($availableGenres as $genre): ?>
                    <label><input type="checkbox" name="genres[]" value="<?= escape($genre) ?>" <?= in_array($genre, $genres, true) ? 'checked' : '' ?>> <?= escape($genre) ?></label>
                <?php endforeach; ?>
            </div>
        </details>
    </div>
    <div class="community-ranges">
        <?php foreach ($ranges as $key => [$column, $label, $max, $step]): ?>
            <fieldset><legend><?= escape($label) ?></legend>
                <?php foreach (['min', 'max'] as $bound): $field = $key . '_' . $bound; ?>
                    <input type="number" name="<?= escape($field) ?>" aria-label="<?= escape($label . ' ' . $bound) ?>" placeholder="<?= ucfirst($bound) ?>" min="0" step="<?= $step ?>" <?= $max !== null ? 'max="100"' : '' ?> value="<?= escape($values[$field]) ?>">
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
    </div>
    <div class="search-bar"><button type="submit">Search</button><a class="button-link" href="index.php?page=statistics">Reset</a></div>
</form>
<?php foreach ($errors as $error): ?><p class="error"><?= escape($error) ?></p><?php endforeach; ?>
<?php if (!$errors): ?>
<p><?= number_format($total) ?> matching games</p>
<?php if (!$games): ?>
    <p class="empty-state">No matching games.</p>
<?php else: ?>
<div class="table-container">
<table class="community-table">
    <thead><tr>
        <?php foreach ($columns as $column => $label):
            $state = $sort === $column ? $direction : '';
            $next = $state === 'asc' ? 'desc' : ($state === 'desc' ? '' : 'asc');
        ?>
        <th scope="col" aria-sort="<?= $state === 'asc' ? 'ascending' : ($state === 'desc' ? 'descending' : 'none') ?>"><a href="<?= escape(statsUrl($query, ['sort' => $next ? $column : '', 'dir' => $next, 'p' => 1])) ?>"><?= escape($label) ?> <span aria-hidden="true"><?= $state === 'asc' ? '&#9650;' : ($state === 'desc' ? '&#9660;' : '&#8597;') ?></span></a></th>
        <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($games as $game): ?>
        <tr>
            <td><a class="community-game" href="index.php?page=details&amp;id=<?= escape($game['GameID']) ?>"><img src="thumbnail.php?id=<?= escape($game['GameID']) ?>" alt="" width="45" height="64" loading="lazy"><?= escape($game['GameName']) ?></a></td>
            <?php foreach (array_slice(array_keys($columns), 1) as $column): ?>
                <td><?= escape($game[$column] ?? 'N/A') ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<div class="pagination">
    <?php if ($pageNumber > 1): ?><a href="<?= escape(statsUrl($query, ['p' => $pageNumber - 1])) ?>">Previous</a><?php endif; ?>
    <span>Page <?= $pageNumber ?> of <?= $totalPages ?></span>
    <?php if ($pageNumber < $totalPages): ?><a href="<?= escape(statsUrl($query, ['p' => $pageNumber + 1])) ?>">Next</a><?php endif; ?>
</div>
<?php endif; endif; ?>

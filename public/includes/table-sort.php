<?php
// Only predefined column names and directions may enter ORDER BY.
function tableSort(array $columns): array {
    $sort = $_GET['sort'] ?? '';
    $dir = $_GET['dir'] ?? '';
    if (!is_string($sort) || !isset($columns[$sort]) || !in_array($dir, ['asc', 'desc'], true)) {
        return ['', ''];
    }
    return [$sort, $dir];
}
function sortHeading($column, $label, $sort, $dir, array $query): void {
    $state = $sort === $column ? $dir : '';
    $next = $state === 'asc' ? 'desc' : ($state === 'desc' ? '' : 'asc');
    $query['sort'] = $next ? $column : '';
    $query['dir'] = $next;
    $query['p'] = 1;
    $url = 'index.php?' . http_build_query($query);
    $aria = $state === 'asc' ? 'ascending' : ($state === 'desc' ? 'descending' : 'none');
    $arrow = $state === 'asc' ? '&#9650;' : ($state === 'desc' ? '&#9660;' : '&#8597;');
    echo '<th class="sortable-heading" scope="col" aria-sort="' . $aria . '"><a href="' . escape($url) . '">' . escape($label) . ' <span aria-hidden="true">' . $arrow . '</span></a></th>';
}

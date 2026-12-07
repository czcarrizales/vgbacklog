<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$startDate = $_GET['start_date'] ?? date('Y-01-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$reportRequested = isset($_GET['generate_report']);
$report = [];
$reportError = '';

function validReportDate($value) {
    if (!is_string($value)) {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);

    return $date
        && $date->format('Y-m-d') === $value
        && (int) $date->format('Y') >= 1000;
}

if ($reportRequested) {
    if (!validReportDate($startDate)
        || !validReportDate($endDate)) {

        $reportError = 'Please enter valid dates.';

    } elseif ($startDate > $endDate) {

        $reportError =
            'Start date cannot be after the end date.';

    } else {
        try {
            $stmt = $pdo->prepare(
                'CALL sp_genre_activity_statistics(?, ?, ?)'
            );

            $stmt->execute([
                $user['UserID'],
                $startDate,
                $endDate
            ]);

            $report = $stmt->fetchAll();
            $stmt->closeCursor();

        } catch (PDOException $e) {
            $reportError = 'Unable to generate report.';
        }
    }
}

?>

<section class="feature-section" id="genre-report">

    <h2>Genre Activity Report</h2>

    <p class="no-print">
        View games in your current library grouped by genre,
        based on their most recent played date.
    </p>

    <form method="GET" action="index.php"
          class="report-form no-print">

        <input type="hidden" name="page" value="library">
        <input type="hidden" name="sort" value="<?= escape($sort) ?>">
        <input type="hidden" name="dir" value="<?= escape($direction) ?>">
        <input type="hidden" name="generate_report" value="1">

        <div>
            <label for="start-date">Start Date</label>

            <input type="date"
                   id="start-date"
                   name="start_date"
                   required
                   value="<?= escape(
                       is_string($startDate) ? $startDate : ''
                   ) ?>">
        </div>

        <div>
            <label for="end-date">End Date</label>

            <input type="date"
                   id="end-date"
                   name="end_date"
                   required
                   value="<?= escape(
                       is_string($endDate) ? $endDate : ''
                   ) ?>">
        </div>

        <button type="submit">Generate Report</button>

    </form>

    <?php if ($reportError): ?>

        <p class="error"><?= escape($reportError) ?></p>

    <?php elseif ($reportRequested): ?>

        <div class="report-results">

            <h3>VGBacklog — Genre Activity Statistics</h3>

            <p>User: <?= escape($user['Username']) ?></p>

            <p>
                Reporting period:
                <?= escape($startDate) ?>
                through
                <?= escape($endDate) ?>
            </p>

            <?php if (!$report): ?>

                <p>No games match this date range.</p>

            <?php else: ?>

                <table>
                    <thead>
                        <tr>
                            <th>Genre</th>
                            <th>Unique Games</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($report as $row): ?>
                            <tr>
                                <td><?= escape(
                                    $row['GenreType']
                                ) ?></td>

                                <td><?= number_format(
                                    $row['TotalGames']
                                ) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <p>
                    Games belonging to multiple genres may
                    appear in multiple categories.
                </p>

            <?php endif; ?>

            <button type="button"
                    class="no-print"
                    onclick="window.print()">
                Print / Save as PDF
            </button>

        </div>

    <?php endif; ?>

</section>
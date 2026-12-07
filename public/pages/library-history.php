<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$stmt = $pdo->prepare(
    'SELECT h.*,
            g.Name AS GameName,
            p.Name AS PlatformName
     FROM Library_History h
     LEFT JOIN Game g ON h.GameID = g.GameID
     LEFT JOIN Platform p ON h.PlatformID = p.PlatformID
     WHERE h.UserID = ?
     ORDER BY h.ActionTime DESC, h.HistoryID DESC
     LIMIT 20'
);

$stmt->execute([$user['UserID']]);
$history = $stmt->fetchAll();

?>

<section class="feature-section" id="library-history">

    <h2>Recent Activity</h2>

    <?php if (!$history): ?>

        <p>No recent library activity.</p>

    <?php else: ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date and Time</th>
                        <th>Game</th>
                        <th>Platform</th>
                        <th>Action</th>
                        <th>Playtime Change (minutes)</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($history as $event): ?>

                        <tr>
                            <td><?= escape(
                                $event['ActionTime']
                            ) ?></td>

                            <td><?= escape(
                                $event['GameName']
                                ?? 'Game #' . $event['GameID']
                            ) ?></td>

                            <td><?= escape(
                                $event['PlatformName']
                                ?? 'Platform #' . $event['PlatformID']
                            ) ?></td>

                            <td>
                                <?php
                                echo escape(match (
                                    $event['ActionType']
                                ) {
                                    'INSERT' => 'Added',
                                    'UPDATE' => 'Updated',
                                    'DELETE' => 'Removed',
                                    default => $event['ActionType']
                                });
                                ?>
                            </td>

                            <td>
                                <?= escape(
                                    $event['OldPlayTime'] ?? '—'
                                ) ?>
                                &rarr;
                                <?= escape(
                                    $event['NewPlayTime'] ?? '—'
                                ) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p>Showing up to 20 recent events.</p>

    <?php endif; ?>

</section>
<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

$gameId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => [
        'min_range' => 1,
        'max_range' => 4294967295
    ]]
);

if (!$gameId) {
    echo '<p class="error">Invalid game ID.</p>';
    return;
}

// Basic game information
$stmt = $pdo->prepare(
    'SELECT GameID, Name, EarlyAccess
     FROM Game
     WHERE GameID = ?'
);

$stmt->execute([$gameId]);
$game = $stmt->fetch();

if (!$game) {
    echo '<p class="error">Game not found.</p>';
    return;
}

// Genres
$stmt = $pdo->prepare(
    'SELECT GenreType
     FROM Genre
     WHERE GameID = ?
     ORDER BY GenreType'
);

$stmt->execute([$gameId]);
$genres = $stmt->fetchAll();

// Platform releases and publishers
$stmt = $pdo->prepare(
    'SELECT c.*, p.Address AS PublisherAddress
     FROM vw_game_catalog c
     LEFT JOIN Publisher p
         ON c.PublisherID = p.PublisherID
     WHERE c.GameID = ?
     ORDER BY c.PlatformName'
);

$stmt->execute([$gameId]);
$releases = $stmt->fetchAll();

// Associated development studios
$stmt = $pdo->prepare(
    'SELECT s.StudioID, s.Name, c.Focus
     FROM Creates c
     JOIN Dev_Studio s ON c.StudioID = s.StudioID
     WHERE c.GameID = ?
     ORDER BY s.Name'
);

$stmt->execute([$gameId]);
$studios = $stmt->fetchAll();

// Studio addresses
$stmt = $pdo->prepare(
    'SELECT a.StudioID, a.Address
     FROM Creates c
     JOIN Studio_Address a
         ON c.StudioID = a.StudioID
     WHERE c.GameID = ?
     ORDER BY a.Address'
);

$stmt->execute([$gameId]);

$addresses = [];

foreach ($stmt->fetchAll() as $row) {
    $addresses[$row['StudioID']][] = $row['Address'];
}

// Developers associated with the studios
$stmt = $pdo->prepare(
    'SELECT w.StudioID, d.Fname, d.Lname, d.Role
     FROM Creates c
     JOIN Works_For w ON c.StudioID = w.StudioID
     JOIN Developer d ON w.DevID = d.DevID
     WHERE c.GameID = ?
     ORDER BY d.Fname, d.Lname'
);

$stmt->execute([$gameId]);

$developers = [];

foreach ($stmt->fetchAll() as $row) {
    $developers[$row['StudioID']][] = $row;
}

function displayBoolean($value) {
    if ($value === null) {
        return 'Unknown';
    }

    return (int) $value === 1 ? 'Yes' : 'No';
}

?>

<p>
    <a href="index.php?page=catalog">
        &larr; Back to Catalog
    </a>
</p>

<div class="game-details-heading">
    <img src="thumbnail.php?id=<?= escape($gameId) ?>" alt="Game cover" width="90" height="128">
    <div>
<h2><?= escape($game['Name']) ?></h2>

<p>
    Early Access:
    <?= escape(displayBoolean($game['EarlyAccess'])) ?>
</p>

<div class="genre-list">
    <?php foreach ($genres as $genre): ?>
        <span class="genre-tag">
            <?= escape($genre['GenreType']) ?>
        </span>
    <?php endforeach; ?>

    <?php if (!$genres): ?>
        <p>No genres recorded.</p>
    <?php endif; ?>
</div>

    </div>
</div>

<section class="feature-section">

    <h2>Platform Releases</h2>

    <?php if (!$releases): ?>

        <p>No platform releases recorded.</p>

    <?php else: ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Platform</th>
                        <th>Release Date</th>
                        <th>Publisher</th>
                        <th>Multiplayer</th>
                        <th>Online Support</th>
                        <th>Patch</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($releases as $release): ?>

                        <tr>
                            <td><?= escape(
                                $release['PlatformName']
                            ) ?></td>

                            <td><?= escape(
                                $release['ReleaseDate'] ?? 'Unknown'
                            ) ?></td>

                            <td>
                                <?= escape(
                                    $release['PublisherName']
                                    ?? 'Unknown'
                                ) ?>

                                <?php if ($release['PublisherAddress']): ?>
                                    <br>
                                    <small>
                                        <?= escape(
                                            $release['PublisherAddress']
                                        ) ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td><?= escape(displayBoolean(
                                $release['Multiplayer']
                            )) ?></td>

                            <td><?= escape(displayBoolean(
                                $release['OnlinePlaySupport']
                            )) ?></td>

                            <td><?= escape(
                                $release['Patch'] ?? 'Unknown'
                            ) ?></td>

                            <td>
                                <form method="POST"
                                      action="index.php?page=catalog">

                                    <input type="hidden"
                                           name="action"
                                           value="add_library">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="game_id"
                                           value="<?= escape($gameId) ?>">

                                    <input type="hidden"
                                           name="platform_id"
                                           value="<?= escape($release['PlatformID']) ?>">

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

    <?php endif; ?>

</section>

<section class="feature-section">

    <h2>Development Studios</h2>

    <?php if (!$studios): ?>

        <p>No development studios recorded.</p>

    <?php else: ?>

        <?php foreach ($studios as $studio): ?>

            <div class="studio-card">

                <h3><?= escape($studio['Name']) ?></h3>

                <p>
                    Focus:
                    <?= escape($studio['Focus'] ?? 'Unknown') ?>
                </p>

                <h4>Studio Addresses</h4>

                <?php if (empty($addresses[$studio['StudioID']])): ?>

                    <p>No addresses recorded.</p>

                <?php else: ?>

                    <ul>
                        <?php foreach (
                            $addresses[$studio['StudioID']] as $address
                        ): ?>

                            <li><?= escape($address) ?></li>

                        <?php endforeach; ?>
                    </ul>

                <?php endif; ?>

                <h4>Associated Developers</h4>

                <?php if (empty($developers[$studio['StudioID']])): ?>

                    <p>No developers recorded for this studio.</p>

                <?php else: ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach (
                                $developers[$studio['StudioID']] as $developer
                            ): ?>

                                <tr>
                                    <td><?= escape(trim(
                                        $developer['Fname'] . ' '
                                        . ($developer['Lname'] ?? '')
                                    )) ?></td>

                                    <td><?= escape(
                                        $developer['Role'] ?? 'Unknown'
                                    ) ?></td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>
                    </table>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>
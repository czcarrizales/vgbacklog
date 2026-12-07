<?php

if (!isset($pdo, $user) || !$user) {
    http_response_code(403);
    exit('Access denied.');
}

// Account information
$stmt = $pdo->prepare(
    'SELECT Username, Email, DOB
     FROM User
     WHERE UserID = ?'
);

$stmt->execute([$user['UserID']]);
$profile = $stmt->fetch();

// Owned platforms
$stmt = $pdo->prepare(
    'SELECT p.PlatformID, p.Name, um.Model
     FROM User_Model um
     JOIN Platform p
         ON um.PlatformID = p.PlatformID
     WHERE um.UserID = ?
     ORDER BY p.Name'
);

$stmt->execute([$user['UserID']]);
$ownedPlatforms = $stmt->fetchAll();

// Available platforms
$platforms = $pdo->query(
    'SELECT PlatformID, Name
     FROM Platform
     ORDER BY Name'
)->fetchAll();

$error = $_SESSION['profile_error'] ?? '';
$success = $_SESSION['profile_success'] ?? '';

unset(
    $_SESSION['profile_error'],
    $_SESSION['profile_success']
);

?>

<?php if ($error): ?>
    <p class="error"><?= escape($error) ?></p>
<?php endif; ?>

<?php if ($success): ?>
    <p class="success"><?= escape($success) ?></p>
<?php endif; ?>

<section>

    <h3>Account Information</h3>

    <p>
        <strong>Username:</strong>
        <?= escape($profile['Username']) ?>
    </p>

    <p>
        <strong>Email:</strong>
        <?= escape($profile['Email']) ?>
    </p>

    <p>
        <strong>Date of Birth:</strong>
        <?= escape($profile['DOB']) ?>
    </p>

    <p>
        <strong>Account Type:</strong>
        <?= isAdmin($user)
            ? 'Administrator'
            : 'Regular User' ?>
    </p>

</section>

<section class="feature-section appearance-section" id="appearance">
    <h2>Appearance</h2>
    <p class="muted">Choose a theme for your account.</p>
    <form method="POST" action="index.php?page=profile" id="appearance-form">
        <input type="hidden" name="action" value="save_theme">
        <input type="hidden" name="csrf_token" value="<?= escape(csrfToken()) ?>">
        <div class="theme-choices">
            <?php foreach (appearanceThemes() as $key => $label): ?>
                <label class="theme-choice">
                    <input type="radio" name="theme" value="<?= escape($key) ?>" <?= appearanceTheme($user['Theme'] ?? null) === $key ? 'checked' : '' ?>>
                    <span class="theme-preview" data-theme="<?= escape($key) ?>" aria-hidden="true">
                        <span class="preview-header">VGBacklog</span>
                        <span class="preview-cards"><i></i><i></i><i></i></span>
                        <span class="preview-table"><i></i><i></i><i></i></span>
                    </span>
                    <span><?= escape($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <span class="muted" id="appearance-status" aria-live="polite">Your choice saves automatically.</span>
        <noscript><button type="submit">Save Appearance</button></noscript>
    </form>
    <script>
    (function () {
        const form = document.getElementById('appearance-form');
        const status = document.getElementById('appearance-status');
        const radios = Array.from(form.querySelectorAll('input[name="theme"]'));
        let saved = form.querySelector('input[name="theme"]:checked').value;
        let desired = saved;
        let saving = false;

        async function saveTheme() {
            if (saving) return;
            saving = true;
            status.textContent = 'Saving appearance...';
            try {
                while (desired !== saved) {
                    const theme = desired;
                    const data = new FormData(form);
                    data.set('theme', theme);
                    data.set('response_format', 'json');
                    const response = await fetch(form.getAttribute('action'), {
                        method: 'POST', body: data, credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!response.ok || response.redirected) throw new Error('Save failed');
                    const result = await response.json();
                    if (!result.ok) throw new Error('Save failed');
                    saved = theme;
                }
                status.textContent = 'Appearance saved.';
            } catch (error) {
                desired = saved;
                document.documentElement.dataset.theme = saved;
                radios.forEach(radio => { radio.checked = radio.value === saved; });
                status.textContent = 'Unable to confirm appearance save. Please try again.';
            } finally {
                saving = false;
            }
        }

        radios.forEach(radio => radio.addEventListener('change', function () {
            if (!radio.checked) return;
            desired = radio.value;
            document.documentElement.dataset.theme = desired;
            saveTheme();
        }));
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const checked = form.querySelector('input[name="theme"]:checked');
            if (checked) {
                desired = checked.value;
                document.documentElement.dataset.theme = desired;
                saveTheme();
            }
        });
    })();
    </script>
</section>

<section class="feature-section">

    <h2>My Platforms</h2>

    <?php if (!$ownedPlatforms): ?>

        <p>You have not added any platforms.</p>

    <?php else: ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Platform</th>
                        <th>Model</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($ownedPlatforms as $item): ?>

                        <tr>
                            <td><?= escape($item['Name']) ?></td>

                            <td><?= escape(
                                $item['Model'] ?? 'Not specified'
                            ) ?></td>

                            <td>
                                <form method="POST"
                                      action="index.php?page=profile"
                                      onsubmit="return confirm('Remove this platform?');">

                                    <input type="hidden"
                                           name="action"
                                           value="remove_platform">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="platform_id"
                                           value="<?= escape($item['PlatformID']) ?>">

                                    <button type="submit"
                                            class="danger-button">
                                        Remove
                                    </button>

                                </form>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

    <h3>Add or Update Platform</h3>

    <p>
        Select a new platform to add it, or select an
        existing platform to update its model.
    </p>

    <form method="POST"
          action="index.php?page=profile"
          class="report-form">

        <input type="hidden"
               name="action"
               value="save_platform">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape(csrfToken()) ?>">

        <div>
            <label for="owned-platform">Platform</label>

            <select id="owned-platform"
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
            <label for="model">Model (Optional)</label>

            <input id="model"
                   type="text"
                   name="model"
                   maxlength="100"
                   placeholder="e.g. Slim">
        </div>

        <button type="submit">Save Platform</button>

    </form>

</section>
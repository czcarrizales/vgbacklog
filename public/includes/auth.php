<?php

session_name('vgbacklog_session');

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax'
]);

session_start();

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function currentUser($pdo) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT u.UserID, u.Username, u.Theme,
                a.AdminID, a.PermissionLevel
         FROM User u
         LEFT JOIN Admin a ON u.UserID = a.UserID
         WHERE u.UserID = ?'
    );

    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    if ($user) {
        rememberAppearance($user['Theme'] ?? null);
    }
    return $user;
}

function isAdmin($user) {
    return $user
        && in_array(
            (int) $user['PermissionLevel'],
            [1, 2, 3],
            true
        );
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrf() {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token)
        || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Invalid request.');
    }
}

function appearanceThemes() {
    return ['midnight' => 'Midnight', 'arcade' => 'Arcade', 'forest' => 'Forest', 'light' => 'Light'];
}

function appearanceTheme($value) {
    return is_string($value) && isset(appearanceThemes()[$value]) ? $value : 'midnight';
}


function rememberAppearance($value) {
    $theme = appearanceTheme($value);
    if (($_COOKIE['vgbacklog_theme'] ?? null) === $theme) {
        return;
    }
    setcookie('vgbacklog_theme', $theme, [
        'expires' => time() + 31536000,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

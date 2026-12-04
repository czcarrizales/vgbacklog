<?php

if (PHP_SAPI !== 'cli') {
    exit;
}

$pdo = require __DIR__ . '/../public/includes/database.php';

$accounts = [
    [
        'username' => 'vgbacklog_demo_user',
        'email' => 'vgbacklog_demo_user@example.invalid',
        'admin' => false
    ],
    [
        'username' => 'vgbacklog_demo_admin',
        'email' => 'vgbacklog_demo_admin@example.invalid',
        'admin' => true
    ]
];

try {
    $pdo->beginTransaction();

    $insertUser = $pdo->prepare(
        'INSERT INTO User (Username, Password, Email, DOB)
         VALUES (?, ?, ?, ?)'
    );

    $insertAdmin = $pdo->prepare(
        'INSERT INTO Admin (PermissionLevel, UserID)
         VALUES (?, ?)'
    );

    foreach ($accounts as &$account) {
        $account['password'] = bin2hex(random_bytes(3));

        $hash = password_hash(
            $account['password'],
            PASSWORD_DEFAULT
        );

        $insertUser->execute([
            $account['username'],
            $hash,
            $account['email'],
            '1990-01-01'
        ]);

        $account['id'] = $pdo->lastInsertId();

        if ($account['admin']) {
            $insertAdmin->execute([
                3,
                $account['id']
            ]);
        }
    }

    unset($account);

    $pdo->commit();

    foreach ($accounts as $account) {
        echo "User ID: {$account['id']}\n";
        echo "Username: {$account['username']}\n";
        echo "Password: {$account['password']}\n\n";
    }

    echo "Demo accounts created successfully.\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Account creation failed. Changes rolled back.\n";
    exit(1);
}
<?php
/**
 * One-click installer.
 *
 * Creates the database, all tables and seeds the default admin + settings.
 * Safe to re-run (uses IF NOT EXISTS / upserts). Delete this file in
 * production once the system is set up.
 */
require_once __DIR__ . '/config/database.php';

$messages = [];
$error    = null;

try {
    // 1) Create the database using a connection without a selected DB.
    $server = db(false);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`
                   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $messages[] = 'Database "' . DB_NAME . '" ready.';

    // 2) Run the schema file (everything except the CREATE DATABASE / USE lines,
    //    which the PDO connection handles already).
    $pdo = db();
    $sql = file_get_contents(__DIR__ . '/database.sql');

    // Strip the leading CREATE DATABASE / USE statements; run the rest.
    $sql = preg_replace('/CREATE DATABASE.*?;/is', '', $sql, 1);
    $sql = preg_replace('/USE\s+`?\w+`?\s*;/i', '', $sql, 1);

    $pdo->exec($sql);
    $messages[] = 'Tables created and seed data inserted.';

    // 3) Make sure the default admin password is correct (idempotent).
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO admins (username, password) VALUES (\'admin\', ?)
         ON DUPLICATE KEY UPDATE password = VALUES(password)'
    );
    $stmt->execute([$hash]);
    $messages[] = 'Default admin ensured (username: admin / password: admin123).';

    // 4) Create the QR upload folder.
    $qrDir = __DIR__ . '/uploads/qrcodes';
    if (!is_dir($qrDir)) {
        @mkdir($qrDir, 0775, true);
    }
    $messages[] = 'Upload folder ready: /uploads/qrcodes';
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install &middot; QR Attendance</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen grid place-items-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-8">
        <h1 class="text-2xl font-bold text-slate-800 mb-1">QR Attendance — Installer</h1>
        <p class="text-slate-500 text-sm mb-6">Sets up the database and default admin account.</p>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 text-sm">
                <p class="font-semibold mb-1">Installation failed</p>
                <p><?= htmlspecialchars($error) ?></p>
                <p class="mt-2 text-red-600">Check your MySQL credentials in <code>config/database.php</code> and that MySQL is running.</p>
            </div>
        <?php else: ?>
            <ul class="space-y-2 mb-6">
                <?php foreach ($messages as $m): ?>
                    <li class="flex items-start gap-2 text-sm text-slate-700">
                        <span class="text-green-600 mt-0.5">&#10003;</span><?= htmlspecialchars($m) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-4 text-sm text-indigo-800 mb-6">
                <p class="font-semibold">Setup complete!</p>
                <p>Login with <b>admin</b> / <b>admin123</b>. Remember to delete <code>install.php</code> afterwards.</p>
            </div>
            <a href="index.php" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-5 py-2.5 rounded-lg">
                Go to Login &rarr;
            </a>
        <?php endif; ?>
    </div>
</body>
</html>

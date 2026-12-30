<?php
declare(strict_types=1);

/**
 * One-time Admin Seed Script (CLI Recommended)
 * --------------------------------------------------------------------------
 * Per Savourly security policy:
 *  - NO admin passwords are ever hardcoded in this repository.
 *  - Run via terminal and pass emails + interactive password prompts,
 *    OR remove this file after creating the 3 admin accounts!
 *
 * Usage:
 *   D:\xampp\php\php.exe database/seed_admins.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Security Policy: Run seed_admins.php from the command line only, then remove it.');
}

require_once dirname(__DIR__) . '/config/database.php';

$pdo = db();
if (!$pdo) {
    fwrite(STDERR, "ERROR: Could not connect to MySQL. Start MySQL in XAMPP and import database/schema.sql first.\n");
    exit(1);
}

$admins = [
    ['name' => 'Syeda Shafia Haider', 'email' => ''],
    ['name' => 'Jannat Tauseef Butt', 'email' => ''],
    ['name' => 'Minahil Masood', 'email' => ''],
];

echo "=== Savourly Secure Admin Seeder (password_hash) ===\n";
foreach ($admins as $admin) {
    echo "\nAdmin: {$admin['name']}\n";
    echo "Enter admin email (leave blank to skip): ";
    $email = strtolower(trim((string)fgets(STDIN)));
    if ($email === '') {
        continue;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "  Skipped: Invalid email format.\n";
        continue;
    }
    echo "Enter password (min 8 chars): ";
    $pass = trim((string)fgets(STDIN));
    if (strlen($pass) < 8) {
        echo "  Skipped: Password must be at least 8 characters.\n";
        continue;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (full_name, email, password_hash, role, plan, status)
         VALUES (:name, :email, :hash, 'admin', 'premium', 'active')
         ON DUPLICATE KEY UPDATE
           full_name = VALUES(full_name),
           password_hash = VALUES(password_hash),
           role = 'admin',
           plan = 'premium',
           status = 'active'"
    );
    $stmt->execute([':name' => $admin['name'], ':email' => $email, ':hash' => $hash]);
    echo "  OK: {$admin['name']} ({$email}) saved securely with password_hash().\n";
}

echo "\nDone! Remember to delete or archive database/seed_admins.php in production.\n";

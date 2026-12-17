<?php
/*
 * Creates a staff account from the command line.
 * Usage: php tools/create_staff.php "Full Name" username "Password"
 */
if (PHP_SAPI !== 'cli') {
    exit("Run this script from the command line.\n");
}

require_once __DIR__ . '/config.php';

[, $name, $username, $password] = array_pad($argv, 4, null);

if (!$name || !$username || !$password || strlen($password) < 8) {
    exit("Usage: php tools/create_staff.php \"Full Name\" username \"Password (at least 8 characters)\"\n");
}

try {
    $stmt = db()->prepare('INSERT INTO staff (full_name, username, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
    echo "Staff account '$username' created.\n";
} catch (PDOException $e) {
    echo "Could not create the account. The username may already exist.\n";
}
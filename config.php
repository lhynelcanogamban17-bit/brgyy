<?php
/*
 * SETTINGS: change these values to match your setup.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'barangay_simple_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('BASE_URL', '/brgy');   // folder under the web root ('' if the app is in the root)
define('BARANGAY_NAME', 'Barangay San Rafael, Bato');
define('MUNICIPALITY', 'Municipality of Camarines Sur');

define('MAX_PER_SLOT', 5);      // bookings allowed per time slot per day
define('MAX_DAYS_AHEAD', 14);   // how many days ahead a resident can book

// Time slots offered to residents: stored value => label shown
const TIME_SLOTS = [
    '08:00' => '8:00 AM - 9:00 AM',
    '09:00' => '9:00 AM - 10:00 AM',
    '10:00' => '10:00 AM - 11:00 AM',
    '13:00' => '1:00 PM - 2:00 PM',
    '14:00' => '2:00 PM - 3:00 PM',
    '15:00' => '3:00 PM - 4:00 PM',
];

date_default_timezone_set('Asia/Manila');

/** Returns the database connection (one per page request). */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }
    return $pdo;
}
<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // Change to your MySQL username
define('DB_PASS', '');             // Change to your MySQL password
define('DB_NAME', 'rent_management');

// Create connection
function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");
    return $conn;
}

// Nepali months
function getNepaliMonths() {
    return [
        'Baishakh 2083',
        'Jestha 2083',
        'Ashadh 2083',
        'Shrawan 2083',
        'Bhadra 2083',
        'Ashwin 2083',
        'Kartik 2083',
        'Mangsir 2083',
        'Poush 2083',
        'Magh 2083',
        'Falgun 2083',
        'Chaitra 2083'
    ];
}

// Session check
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: /auth/login.php');
        exit;
    }
}
?>

<?php
// Database configuration
$host = 'localhost'; // Database host
$db = 'fja_database'; // Database name
$user = 'root'; // Database username
$pass = ''; // Database password
$charset = 'utf8mb4'; // Character set

// Data Source Name (DSN)
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Enable exceptions for error handling
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Default fetch mode to associative array
    PDO::ATTR_EMULATE_PREPARES   => false, // Disable emulation of prepared statements
];

try {
    // Create a new PDO instance
    $conn = new PDO($dsn, $user, $pass, $options);
    // Uncomment the line below to check the connection
    // echo "Connected successfully";
} catch (\PDOException $e) {
    // Handle connection error
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>

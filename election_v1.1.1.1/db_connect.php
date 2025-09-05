<?php
// --- Database Connection ---
// Secure this file! Ideally, it should be stored outside of the public web root.

// IMPORTANT: Replace with your actual database credentials.
// For production, use environment variables or a .env file instead of hardcoding credentials in the script.
// Example:
// define('DB_SERVER', getenv('DB_SERVER'));
// define('DB_USERNAME', getenv('DB_USERNAME'));
// define('DB_PASSWORD', getenv('DB_PASSWORD'));
// define('DB_NAME', getenv('DB_NAME'));
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'election_db');

// Attempt to connect to MySQL database
// Use XAMPP's MySQL socket path
$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, 3306, '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock');

// Check connection
if($mysqli === false){
    // Stop the script and display a generic error message.
    // In a production environment, you might log the detailed error
    // instead of displaying it.
    die("ERROR: Could not connect to the database. Please try again later.");
}

// Set character set to utf8mb4 for full Unicode support
$mysqli->set_charset("utf8mb4");

// Start a session to manage user state across pages (e.g., error messages)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>

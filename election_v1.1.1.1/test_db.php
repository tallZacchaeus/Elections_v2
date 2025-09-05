<?php
// Test database connection
require_once 'db_connect.php';

echo "<h2>Database Connection Test</h2>";

// Test connection
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
} else {
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
}

// Test tables exist
$tables = ['voters', 'candidates', 'votes'];
foreach ($tables as $table) {
    $result = $mysqli->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' missing</p>";
    }
}

// Count records
$voters_count = $mysqli->query("SELECT COUNT(*) as count FROM voters")->fetch_assoc()['count'];
$candidates_count = $mysqli->query("SELECT COUNT(*) as count FROM candidates")->fetch_assoc()['count'];

echo "<h3>Data Summary:</h3>";
echo "<p>Voters: $voters_count</p>";
echo "<p>Candidates: $candidates_count</p>";

// Show sample data
echo "<h3>Sample Voters:</h3>";
// Show sample voters (without first_name)
$result = $mysqli->query("SELECT matric_number, lga FROM voters LIMIT 5");
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Matric Number</th><th>LGA</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['matric_number']}</td><td>{$row['lga']}</td></tr>";
}
echo "</table>";

echo "<h3>Sample Candidates:</h3>";
// Show sample candidates (with nickname and profile picture)
$result = $mysqli->query("SELECT name, nickname, position, profile_picture FROM candidates LIMIT 5");
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Name</th><th>Nickname</th><th>Position</th><th>Profile Picture</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['name']}</td><td>{$row['nickname']}</td><td>{$row['position']}</td><td><img src='" . htmlspecialchars($row['profile_picture']) . "' width='40'></td></tr>";
}
echo "</table>";

$mysqli->close();
?>

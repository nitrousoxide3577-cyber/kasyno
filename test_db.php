<?php
$conn = new mysqli('localhost', 'root', '', 'kasyno');

if ($conn->connect_error) {
    die('Connection Error: ' . $conn->connect_error);
}

echo "✅ Connected to database\n\n";

// Show current columns
$result = $conn->query('SHOW COLUMNS FROM users');
if ($result) {
    echo "Current columns in users table:\n";
    while ($row = $result->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}

$conn->close();
echo "\n✅ Test complete\n";
?>

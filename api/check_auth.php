<?php
require 'config.php';

if (isAuthenticated()) {
    $userId = getCurrentUserId();

    $userId = (int)$userId;
    $result = $conn->query("SELECT username, email, role, balance FROM users WHERE id = {$userId} LIMIT 1");

    if ($result && ($row = $result->fetch_assoc())) {
        sendResponse(true, [
            'user_id' => $userId,
            'username' => $row['username'],
            'email' => $row['email'],
            'role' => $row['role'],
            'balance' => (float)$row['balance']
        ]);
    }
}

sendResponse(false, null, 'Not authenticated', 200);
$conn->close();
?>

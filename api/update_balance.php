<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['amount'])) {
    sendResponse(false, null, 'Missing amount', 400);
}

// Validate amount
$amountValidation = validateAmount($data['amount'], 'Amount');
if (!$amountValidation['valid']) {
    sendResponse(false, null, $amountValidation['error'], 400);
}
$amount = $amountValidation['value'];

$userId = getCurrentUserId();

// Get current balance with prepared statement
$stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    sendResponse(false, null, 'User not found', 404);
}

$newBalance = max(0, floatval($row['balance']) + $amount);

// Update balance with prepared statement
$stmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("di", $newBalance, $userId);

if ($stmt->execute()) {
    // Get updated user data
    $userStmt = $conn->prepare("SELECT id, username, email, balance, role FROM users WHERE id = ?");
    if (!$userStmt) {
        sendResponse(false, null, 'Database error', 500);
    }
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $user = $userResult->fetch_assoc();
    $userStmt->close();
    
    // Also update session balance
    $_SESSION['balance'] = (float)$user['balance'];
    
    sendResponse(true, ['user' => $user]);
} else {
    sendResponse(false, null, 'Failed to update balance', 500);
}

$stmt->close();
$conn->close();

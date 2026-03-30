<?php
require '../config.php';

if (!isAdmin()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['user_id'])) {
    sendResponse(false, null, 'Missing user_id', 400);
}

$userValidation = validateInteger($data['user_id'], 'user_id');
if (!$userValidation['valid']) {
    sendResponse(false, null, $userValidation['error'], 400);
}
$userId = $userValidation['value'];

if ($userId === getCurrentUserId()) {
    sendResponse(false, null, 'Cannot delete your own account', 403);
}

// Verify user exists
$checkStmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
if (!$checkStmt) {
    sendResponse(false, null, 'Database error', 500);
}
$checkStmt->bind_param("i", $userId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();
$checkStmt->close();

if ($checkResult->num_rows === 0) {
    sendResponse(false, null, 'User not found', 404);
}

// Delete user (cascades to game_history via FK)
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("i", $userId);

if ($stmt->execute()) {
    sendResponse(true, ['message' => 'User deleted successfully']);
} else {
    sendResponse(false, null, 'Failed to delete user', 500);
}

$stmt->close();
$conn->close();

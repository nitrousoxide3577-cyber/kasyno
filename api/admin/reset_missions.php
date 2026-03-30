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

// Reset missions data to empty JSON object
$emptyMissions = '{}';
$updateStmt = $conn->prepare("UPDATE users SET missions_data = ? WHERE id = ?");
if (!$updateStmt) {
    sendResponse(false, null, 'Database error', 500);
}

$updateStmt->bind_param("si", $emptyMissions, $userId);

if ($updateStmt->execute()) {
    sendResponse(true, ['message' => 'Missions reset successfully']);
} else {
    sendResponse(false, null, 'Failed to reset missions', 500);
}

$updateStmt->close();
$conn->close();
?>

<?php
require '../config.php';

if (!isAdmin()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['user_id']) || !isset($data['new_password'])) {
    sendResponse(false, null, 'Missing user_id or new_password', 400);
}

$userValidation = validateInteger($data['user_id'], 'user_id');
if (!$userValidation['valid']) {
    sendResponse(false, null, $userValidation['error'], 400);
}
$userId = $userValidation['value'];

if ($userId === getCurrentUserId()) {
    sendResponse(false, null, 'Cannot reset your own password from admin panel', 403);
}

// Validate new password
$passwordValidation = validatePassword($data['new_password']);
if (!$passwordValidation['valid']) {
    sendResponse(false, null, $passwordValidation['error'], 400);
}
$newPassword = password_hash($passwordValidation['value'], PASSWORD_DEFAULT);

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

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("si", $newPassword, $userId);

if ($stmt->execute()) {
    sendResponse(true, ['message' => 'Password reset successfully']);
} else {
    sendResponse(false, null, 'Failed to reset password', 500);
}

$stmt->close();
$conn->close();

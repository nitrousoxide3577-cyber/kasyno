<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['current_password']) || !isset($data['new_password'])) {
    sendResponse(false, null, 'Missing required fields: current_password, new_password', 400);
}

// Validate current password format
$currentPasswordValidation = validateString($data['current_password'], 1, 255, 'Current password');
if (!$currentPasswordValidation['valid']) {
    sendResponse(false, null, $currentPasswordValidation['error'], 400);
}

// Validate new password
$newPasswordValidation = validatePassword($data['new_password']);
if (!$newPasswordValidation['valid']) {
    sendResponse(false, null, $newPasswordValidation['error'], 400);
}

$userId = getCurrentUserId();
$currentPassword = $currentPasswordValidation['value'];
$newPassword = $newPasswordValidation['value'];

// Check if new password is same as current
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row || !password_verify($currentPassword, $row['password'])) {
    sendResponse(false, null, 'Current password is incorrect', 401);
}

// Verify new password is different from current
if (password_verify($newPassword, $row['password'])) {
    sendResponse(false, null, 'New password must be different from current password', 400);
}

$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("si", $hashedPassword, $userId);

if ($stmt->execute()) {
    sendResponse(true, ['message' => 'Password changed successfully']);
} else {
    sendResponse(false, null, 'Failed to change password', 500);
}

$stmt->close();
$conn->close();

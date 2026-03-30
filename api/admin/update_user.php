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

$hasUpdates = false;
$updateFields = [];
$types = "";
$params = [];

if (isset($data['balance'])) {
    $balanceValidation = validateAmount($data['balance'], 'balance', false);
    if (!$balanceValidation['valid']) {
        sendResponse(false, null, $balanceValidation['error'], 400);
    }
    $updateFields[] = "balance = ?";
    $types .= "d";
    $params[] = $balanceValidation['value'];
    $hasUpdates = true;
}

if (isset($data['role'])) {
    if (!in_array($data['role'], ['user', 'admin'])) {
        sendResponse(false, null, 'Invalid role. Must be "user" or "admin"', 400);
    }
    $updateFields[] = "role = ?";
    $types .= "s";
    $params[] = $data['role'];
    $hasUpdates = true;
}

if (isset($data['level'])) {
    $levelValidation = validateInteger($data['level'], 'level', true, 0, 200);
    if (!$levelValidation['valid']) {
        sendResponse(false, null, $levelValidation['error'], 400);
    }
    $updateFields[] = "level = ?";
    $types .= "i";
    $params[] = $levelValidation['value'];
    $hasUpdates = true;
}

if (isset($data['xp_total'])) {
    $xpValidation = validateInteger($data['xp_total'], 'xp_total', false, 0);
    if (!$xpValidation['valid']) {
        sendResponse(false, null, $xpValidation['error'], 400);
    }
    $updateFields[] = "xp_total = ?";
    $types .= "i";
    $params[] = $xpValidation['value'];
    $hasUpdates = true;
}

if (!$hasUpdates) {
    sendResponse(false, null, 'No updates provided', 400);
}

$params[] = $userId;
$types .= "i";

$query = "UPDATE users SET " . implode(", ", $updateFields) . " WHERE id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}

call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $params));

if ($stmt->execute()) {
    sendResponse(true, ['message' => 'User updated successfully']);
} else {
    sendResponse(false, null, 'Failed to update user', 500);
}

$stmt->close();

$conn->close();
?>

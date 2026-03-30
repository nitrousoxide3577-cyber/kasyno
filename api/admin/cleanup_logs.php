<?php
require '../config.php';

if (!isAdmin()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$data = json_decode(file_get_contents('php://input'), true);
$mode = isset($data['mode']) ? $data['mode'] : 'old';

// Validate mode
if (!in_array($mode, ['old', 'overflow', 'user', 'all'])) {
    sendResponse(false, null, 'Invalid mode. Must be: old, overflow, user, or all', 400);
}

$deleted = 0;

if ($mode === 'old') {
    // Delete logs older than N days
    $days = isset($data['days']) ? intval($data['days']) : 30;
    if ($days < 1) $days = 1;
    if ($days > 365) $days = 365; // Cap at 1 year
    
    $stmt = $conn->prepare("DELETE FROM game_history WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
    if (!$stmt) {
        sendResponse(false, null, 'Database error', 500);
    }
    $stmt->bind_param("i", $days);
    if ($stmt->execute()) {
        $deleted = $stmt->affected_rows;
    }
    $stmt->close();
    
} elseif ($mode === 'overflow') {
    // Keep only the latest N logs
    $keep = isset($data['keep']) ? intval($data['keep']) : 1000;
    if ($keep < 1) $keep = 1000;
    if ($keep > 100000) $keep = 100000;
    
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM game_history");
    if (!$countStmt) {
        sendResponse(false, null, 'Database error', 500);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $total = $countResult->fetch_assoc()['total'];
    $countStmt->close();
    
    if ($total > $keep) {
        $toDelete = $total - $keep;
        $stmt = $conn->prepare("
            DELETE FROM game_history 
            WHERE id NOT IN (
                SELECT id FROM (
                    SELECT id FROM game_history 
                    ORDER BY created_at DESC 
                    LIMIT ?
                ) AS recent
            )
        ");
        if (!$stmt) {
            sendResponse(false, null, 'Database error', 500);
        }
        $stmt->bind_param("i", $keep);
        if ($stmt->execute()) {
            $deleted = $stmt->affected_rows;
        }
        $stmt->close();
    }
    
} elseif ($mode === 'user') {
    // Delete all logs for a specific user
    if (!isset($data['user_id'])) {
        sendResponse(false, null, 'Missing user_id', 400);
    }
    
    $userValidation = validateInteger($data['user_id'], 'user_id');
    if (!$userValidation['valid']) {
        sendResponse(false, null, $userValidation['error'], 400);
    }
    $userId = $userValidation['value'];
    
    $stmt = $conn->prepare("DELETE FROM game_history WHERE user_id = ?");
    if (!$stmt) {
        sendResponse(false, null, 'Database error', 500);
    }
    $stmt->bind_param("i", $userId);
    if ($stmt->execute()) {
        $deleted = $stmt->affected_rows;
    }
    $stmt->close();
    
} elseif ($mode === 'all') {
    // Delete ALL logs - require explicit confirmation
    if (!isset($data['confirm']) || $data['confirm'] !== true) {
        sendResponse(false, null, 'Deleting all logs requires confirm: true', 400);
    }
    
    $stmt = $conn->prepare("DELETE FROM game_history");
    if (!$stmt) {
        sendResponse(false, null, 'Database error', 500);
    }
    if ($stmt->execute()) {
        $deleted = $stmt->affected_rows;
    }
    $stmt->close();
}

// Get remaining count
$remainStmt = $conn->prepare("SELECT COUNT(*) as remaining FROM game_history");
if (!$remainStmt) {
    sendResponse(false, null, 'Database error', 500);
}
$remainStmt->execute();
$remainResult = $remainStmt->get_result();
$remaining = $remainResult->fetch_assoc()['remaining'];
$remainStmt->close();

sendResponse(true, ['deleted' => (int)$deleted, 'remaining' => (int)$remaining, 'mode' => $mode]);
$conn->close();

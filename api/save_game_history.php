<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['game_name']) || !isset($data['bet_amount']) || !isset($data['win_amount'])) {
    sendResponse(false, null, 'Missing required fields: game_name, bet_amount, win_amount', 400);
}

// Validate game name
$gameValidation = validateString($data['game_name'], 1, 50, 'Game name');
if (!$gameValidation['valid']) {
    sendResponse(false, null, $gameValidation['error'], 400);
}
$gameName = $gameValidation['value'];

// Validate bet amount
$betValidation = validateAmount($data['bet_amount'], 'Bet amount', false);
if (!$betValidation['valid']) {
    sendResponse(false, null, $betValidation['error'], 400);
}
$betAmount = $betValidation['value'];

// Validate win amount
$winValidation = validateAmount($data['win_amount'], 'Win amount', false);
if (!$winValidation['valid']) {
    sendResponse(false, null, $winValidation['error'], 400);
}
$winAmount = $winValidation['value'];

$userId = getCurrentUserId();

// Insert game history with prepared statement
$stmt = $conn->prepare("INSERT INTO game_history (user_id, game_name, bet_amount, win_amount) VALUES (?, ?, ?, ?)");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("isdd", $userId, $gameName, $betAmount, $winAmount);

if ($stmt->execute()) {
    $stmt->close();
    
    // Auto-cleanup: keep only last 1000 logs per user
    $cleanupStmt = $conn->prepare("
        DELETE FROM game_history 
        WHERE user_id = ? 
        AND id NOT IN (
            SELECT id FROM (
                SELECT id FROM game_history 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 1000
            ) AS recent
        )
    ");
    if ($cleanupStmt) {
        $cleanupStmt->bind_param("ii", $userId, $userId);
        $cleanupStmt->execute();
        $cleanupStmt->close();
    }
    
    sendResponse(true, ['message' => 'Game history saved successfully']);
} else {
    sendResponse(false, null, 'Failed to save game history', 500);
}

$stmt->close();
$conn->close();

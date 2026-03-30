<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$userId = getCurrentUserId();

$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_games,
        SUM(CASE WHEN win_amount > bet_amount THEN 1 ELSE 0 END) as wins,
        SUM(CASE WHEN win_amount <= bet_amount THEN 1 ELSE 0 END) as losses,
        SUM(bet_amount) as total_bet,
        SUM(win_amount - bet_amount) as net_profit
    FROM game_history WHERE user_id = ?
");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// Format stats
if ($stats) {
    $stats['total_games'] = (int)($stats['total_games'] ?? 0);
    $stats['wins'] = (int)($stats['wins'] ?? 0);
    $stats['losses'] = (int)($stats['losses'] ?? 0);
    $stats['total_bet'] = (float)($stats['total_bet'] ?? 0);
    $stats['net_profit'] = (float)($stats['net_profit'] ?? 0);
}

// Get recent games
$allowedLimits = [10, 25, 50, 100];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
if (!in_array($limit, $allowedLimits)) {
    $limit = 10;
}

$historyStmt = $conn->prepare("
    SELECT game_name, bet_amount, win_amount, created_at 
    FROM game_history 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT ?
");
if (!$historyStmt) {
    sendResponse(false, null, 'Database error', 500);
}
$historyStmt->bind_param("ii", $userId, $limit);
$historyStmt->execute();
$historyResult = $historyStmt->get_result();

$history = [];
while ($row = $historyResult->fetch_assoc()) {
    $row['bet_amount'] = (float)$row['bet_amount'];
    $row['win_amount'] = (float)$row['win_amount'];
    $history[] = $row;
}
$historyStmt->close();

sendResponse(true, ['stats' => $stats, 'history' => $history]);
$conn->close();

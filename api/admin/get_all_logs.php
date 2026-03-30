<?php
require '../config.php';

if (!isAdmin()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$data = json_decode(file_get_contents('php://input'), true);
$limit = isset($data['limit']) ? intval($data['limit']) : 100;
$offset = isset($data['offset']) ? intval($data['offset']) : 0;
$userId = isset($data['user_id']) ? intval($data['user_id']) : null;

// Validate pagination
if ($limit < 1 || $limit > 1000) $limit = 100;
if ($offset < 0) $offset = 0;

// Count total logs
if ($userId) {
    $userValidation = validateInteger($userId, 'user_id');
    if (!$userValidation['valid']) {
        sendResponse(false, null, $userValidation['error'], 400);
    }
    $userId = $userValidation['value'];

    $countQuery = "SELECT COUNT(*) as total FROM game_history WHERE user_id = " . (int)$userId;
    $countResult = $conn->query($countQuery);
    if (!$countResult) {
        sendResponse(false, null, 'Database error', 500);
    }
    $countRow = $countResult->fetch_assoc();
    $total = (int)($countRow['total'] ?? 0);
} else {
    $countResult = $conn->query("SELECT COUNT(*) as total FROM game_history");
    if (!$countResult) {
        sendResponse(false, null, 'Database error', 500);
    }
    $countRow = $countResult->fetch_assoc();
    $total = (int)($countRow['total'] ?? 0);
}

// Get logs with pagination
if ($userId) {
    $logsQuery = "
        SELECT gh.id, gh.user_id, u.username, gh.game_name, gh.bet_amount, gh.win_amount,
               (gh.bet_amount - gh.win_amount) as house_profit, gh.created_at
        FROM game_history gh
        LEFT JOIN users u ON gh.user_id = u.id
        WHERE gh.user_id = " . (int)$userId . "
        ORDER BY gh.created_at DESC
        LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
} else {
    $logsQuery = "
        SELECT gh.id, gh.user_id, u.username, gh.game_name, gh.bet_amount, gh.win_amount,
               (gh.bet_amount - gh.win_amount) as house_profit, gh.created_at
        FROM game_history gh
        LEFT JOIN users u ON gh.user_id = u.id
        ORDER BY gh.created_at DESC
        LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
}

$result = $conn->query($logsQuery);
if (!$result) {
    sendResponse(false, null, 'Database error', 500);
}

$logs = [];
while ($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['user_id'] = (int)$row['user_id'];
    $row['bet_amount'] = (float)$row['bet_amount'];
    $row['win_amount'] = (float)$row['win_amount'];
    $row['house_profit'] = (float)$row['house_profit'];
    $logs[] = $row;
}

// Get summary stats
$statsQuery = "
    SELECT 
        COUNT(*) as total_games,
        SUM(bet_amount) as total_bets,
        SUM(win_amount) as total_payouts,
        SUM(bet_amount - win_amount) as house_profit
    FROM game_history
";
$statsResult = $conn->query($statsQuery);
if (!$statsResult) {
    sendResponse(false, null, 'Database error', 500);
}
$stats = $statsResult->fetch_assoc();

// Format stats
if ($stats) {
    $stats['total_bets'] = (float)($stats['total_bets'] ?? 0);
    $stats['total_payouts'] = (float)($stats['total_payouts'] ?? 0);
    $stats['house_profit'] = (float)($stats['house_profit'] ?? 0);
}

sendResponse(true, ['logs' => $logs, 'total' => (int)$total, 'limit' => $limit, 'offset' => $offset, 'stats' => $stats]);
$conn->close();

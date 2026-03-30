<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$userId = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Save achievements
    $data = json_decode(file_get_contents('php://input'), true);
    $achievementsJson = isset($data['achievements_data']) ? json_encode($data['achievements_data']) : '{}';
    
    $stmt = $conn->prepare('UPDATE users SET achievements_data = ? WHERE id = ?');
    $stmt->bind_param('si', $achievementsJson, $userId);
    $stmt->execute();
    $stmt->close();
    
    sendResponse(true);
} else {
    // GET - load achievements
    $stmt = $conn->prepare('SELECT achievements_data FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    $achievements = $row['achievements_data'] ? json_decode($row['achievements_data'], true) : [];
    
    // Also get stats needed for checking achievements
    $statsStmt = $conn->prepare('
        SELECT 
            COUNT(*) as total_games,
            SUM(CASE WHEN win_amount > bet_amount THEN 1 ELSE 0 END) as wins,
            SUM(bet_amount) as total_wagered,
            MAX(win_amount) as biggest_win,
            SUM(win_amount - bet_amount) as net_profit
        FROM game_history WHERE user_id = ?
    ');
    $statsStmt->bind_param('i', $userId);
    $statsStmt->execute();
    $stats = $statsStmt->get_result()->fetch_assoc();
    $statsStmt->close();
    
    // Per-game stats
    $gameStmt = $conn->prepare('
        SELECT game_name,
            COUNT(*) as plays,
            SUM(CASE WHEN win_amount > bet_amount THEN 1 ELSE 0 END) as wins,
            MAX(win_amount) as max_win
        FROM game_history WHERE user_id = ?
        GROUP BY game_name
    ');
    $gameStmt->bind_param('i', $userId);
    $gameStmt->execute();
    $gameResult = $gameStmt->get_result();
    $gameStats = [];
    while ($row = $gameResult->fetch_assoc()) {
        $gameStats[$row['game_name']] = $row;
    }
    $gameStmt->close();
    
    // Get user level
    $lvlStmt = $conn->prepare('SELECT level, daily_login_streak FROM users WHERE id = ?');
    $lvlStmt->bind_param('i', $userId);
    $lvlStmt->execute();
    $lvlRow = $lvlStmt->get_result()->fetch_assoc();
    $lvlStmt->close();
    
    sendResponse(true, [
        'achievements' => $achievements,
        'stats' => [
            'total_games' => (int)($stats['total_games'] ?? 0),
            'wins' => (int)($stats['wins'] ?? 0),
            'total_wagered' => (float)($stats['total_wagered'] ?? 0),
            'biggest_win' => (float)($stats['biggest_win'] ?? 0),
            'net_profit' => (float)($stats['net_profit'] ?? 0),
            'level' => (int)($lvlRow['level'] ?? 0),
            'login_streak' => (int)($lvlRow['daily_login_streak'] ?? 0),
            'games_played' => (int)($stats['total_games'] ?? 0),
            'games_breakdown' => $gameStats
        ]
    ]);
}
?>

<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$userId = getCurrentUserId();

// Get daily profit/loss for last 30 days
$dailyStmt = $conn->prepare('
    SELECT DATE(created_at) as day,
           SUM(win_amount - bet_amount) as daily_profit,
           SUM(bet_amount) as daily_wagered,
           COUNT(*) as games_count
    FROM game_history 
    WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
');
$dailyStmt->bind_param('i', $userId);
$dailyStmt->execute();
$dailyResult = $dailyStmt->get_result();
$dailyData = [];
while ($row = $dailyResult->fetch_assoc()) {
    $dailyData[] = [
        'day' => $row['day'],
        'profit' => (float)$row['daily_profit'],
        'wagered' => (float)$row['daily_wagered'],
        'games' => (int)$row['games_count']
    ];
}
$dailyStmt->close();

// Games distribution
$gamesStmt = $conn->prepare('
    SELECT game_name, COUNT(*) as count
    FROM game_history WHERE user_id = ?
    GROUP BY game_name ORDER BY count DESC
');
$gamesStmt->bind_param('i', $userId);
$gamesStmt->execute();
$gamesResult = $gamesStmt->get_result();
$gamesDist = [];
while ($row = $gamesResult->fetch_assoc()) {
    $gamesDist[] = [
        'game' => $row['game_name'],
        'count' => (int)$row['count']
    ];
}
$gamesStmt->close();

// Win rate per game
$winRateStmt = $conn->prepare('
    SELECT game_name,
           COUNT(*) as total,
           SUM(CASE WHEN win_amount > bet_amount THEN 1 ELSE 0 END) as wins
    FROM game_history WHERE user_id = ?
    GROUP BY game_name
');
$winRateStmt->bind_param('i', $userId);
$winRateStmt->execute();
$winRateResult = $winRateStmt->get_result();
$winRates = [];
while ($row = $winRateResult->fetch_assoc()) {
    $winRates[] = [
        'game' => $row['game_name'],
        'total' => (int)$row['total'],
        'wins' => (int)$row['wins'],
        'rate' => $row['total'] > 0 ? round(($row['wins'] / $row['total']) * 100, 1) : 0
    ];
}
$winRateStmt->close();

sendResponse(true, [
    'daily' => $dailyData,
    'games_distribution' => $gamesDist,
    'win_rates' => $winRates
]);
?>

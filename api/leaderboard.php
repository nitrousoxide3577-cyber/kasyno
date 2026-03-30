<?php
require 'config.php';

// Get leaderboard data - public endpoint
$type = isset($_GET['type']) ? $_GET['type'] : 'balance';
$allowedTypes = ['balance', 'wins', 'wagered', 'level', 'profit'];

if (!in_array($type, $allowedTypes)) {
    $type = 'balance';
}

$limit = 10;

switch ($type) {
    case 'balance':
        $stmt = $conn->prepare("SELECT id, username, balance, level, vip_rank FROM users WHERE role <> 'admin' AND username <> 'user' ORDER BY balance DESC LIMIT ?");
        break;
    case 'level':
        $stmt = $conn->prepare("SELECT id, username, balance, level, vip_rank FROM users WHERE role <> 'admin' AND username <> 'user' ORDER BY level DESC, xp_total DESC LIMIT ?");
        break;
    case 'wagered':
        $stmt = $conn->prepare("SELECT id, username, balance, level, vip_rank, total_wagered FROM users WHERE role <> 'admin' AND username <> 'user' ORDER BY total_wagered DESC LIMIT ?");
        break;
    case 'wins':
        $stmt = $conn->prepare(" 
            SELECT u.id, u.username, u.balance, u.level, u.vip_rank,
                   COUNT(CASE WHEN gh.win_amount > gh.bet_amount THEN 1 END) as wins
            FROM users u
            LEFT JOIN game_history gh ON u.id = gh.user_id
            WHERE u.role <> 'admin' AND u.username <> 'user'
            GROUP BY u.id
            ORDER BY wins DESC
            LIMIT ?
        ");
        break;
    case 'profit':
        $stmt = $conn->prepare(" 
            SELECT u.id, u.username, u.balance, u.level, u.vip_rank,
                   COALESCE(SUM(CASE WHEN gh.win_amount > gh.bet_amount THEN gh.win_amount - gh.bet_amount ELSE 0 END), 0) as profit
            FROM users u
            LEFT JOIN game_history gh ON u.id = gh.user_id
            WHERE u.role <> 'admin' AND u.username <> 'user'
            GROUP BY u.id
            ORDER BY profit DESC
            LIMIT ?
        ");
        break;
}

if (!$stmt) {
    sendResponse(false, null, 'Database error: ' . $conn->error, 500);
}

$stmt->bind_param('i', $limit);
$stmt->execute();
$result = $stmt->get_result();

$leaderboard = [];
$rank = 1;
while ($row = $result->fetch_assoc()) {
    $leaderboard[] = [
        'rank' => $rank++,
        'username' => $row['username'],
        'balance' => (float)($row['balance'] ?? 0),
        'level' => (int)($row['level'] ?? 0),
        'vip_rank' => $row['vip_rank'] ?? 'Bronze',
        'wins' => (int)($row['wins'] ?? 0),
        'profit' => (float)($row['profit'] ?? 0),
        'wagered' => (float)($row['total_wagered'] ?? 0),
    ];
}
$stmt->close();

sendResponse(true, ['leaderboard' => $leaderboard, 'type' => $type]);
?>

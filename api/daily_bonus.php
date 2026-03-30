<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$userId = getCurrentUserId();

// Get user's daily login info
$stmt = $conn->prepare('SELECT daily_login_streak, last_daily_claim FROM users WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$streak = (int)($row['daily_login_streak'] ?? 0);
$lastClaim = $row['last_daily_claim'];

$canClaim = true;
$hoursLeft = 0;

if ($lastClaim) {
    $lastTime = strtotime($lastClaim);
    $now = time();
    $hoursSince = ($now - $lastTime) / 3600;
    
    if ($hoursSince < 24) {
        $canClaim = false;
        $hoursLeft = ceil(24 - $hoursSince);
    } elseif ($hoursSince > 48) {
        // Streak broken - reset
        $streak = 0;
    }
}

// Calculate reward based on streak
function getDailyReward($streak) {
    $rewards = [1, 1.5, 2, 3, 4, 5, 7.5, 10, 12.5, 15, 17.5, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65, 70, 80, 90, 100, 110, 120, 130, 140, 150];
    $index = min($streak, count($rewards) - 1);
    return $rewards[$index];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canClaim) {
        sendResponse(false, null, 'Already claimed today. Come back in ' . $hoursLeft . ' hours.');
    }
    
    $newStreak = $streak + 1;
    $reward = getDailyReward($newStreak - 1);
    
    $stmt = $conn->prepare('UPDATE users SET daily_login_streak = ?, last_daily_claim = NOW(), balance = balance + ? WHERE id = ?');
    $stmt->bind_param('idi', $newStreak, $reward, $userId);
    $stmt->execute();
    $stmt->close();
    
    // Get updated balance
    $stmt = $conn->prepare('SELECT balance FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $balRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    sendResponse(true, [
        'streak' => $newStreak,
        'reward' => $reward,
        'new_balance' => (float)$balRow['balance'],
        'next_reward' => getDailyReward($newStreak)
    ]);
} else {
    // GET - return status
    sendResponse(true, [
        'streak' => $streak,
        'can_claim' => $canClaim,
        'hours_left' => $hoursLeft,
        'current_reward' => getDailyReward($streak),
        'next_reward' => getDailyReward($streak + 1)
    ]);
}
?>

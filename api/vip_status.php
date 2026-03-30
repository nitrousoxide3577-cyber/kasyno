<?php
require 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$userId = getCurrentUserId();

// Get user's total wagered and calculate VIP rank
$stmt = $conn->prepare('SELECT total_wagered, vip_rank FROM users WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totalWagered = (float)($row['total_wagered'] ?? 0);
$currentRank = $row['vip_rank'] ?? 'Bronze';

// VIP tiers
function getVipRank($wagered) {
    if ($wagered >= 500000) return 'Diamond';
    if ($wagered >= 100000) return 'Platinum';
    if ($wagered >= 25000) return 'Gold';
    if ($wagered >= 5000) return 'Silver';
    return 'Bronze';
}

function getVipPerks($rank) {
    $perks = [
        'Bronze' => ['cashback' => 0, 'xp_bonus' => 0, 'daily_bonus' => 0],
        'Silver' => ['cashback' => 0.5, 'xp_bonus' => 5, 'daily_bonus' => 10],
        'Gold' => ['cashback' => 1, 'xp_bonus' => 10, 'daily_bonus' => 25],
        'Platinum' => ['cashback' => 2, 'xp_bonus' => 20, 'daily_bonus' => 50],
        'Diamond' => ['cashback' => 3, 'xp_bonus' => 30, 'daily_bonus' => 100],
    ];
    return $perks[$rank] ?? $perks['Bronze'];
}

function getNextRankThreshold($wagered) {
    $thresholds = [5000, 25000, 100000, 500000];
    foreach ($thresholds as $t) {
        if ($wagered < $t) return $t;
    }
    return null; // Max rank
}

$newRank = getVipRank($totalWagered);

// Update rank if changed
if ($newRank !== $currentRank) {
    $stmt = $conn->prepare('UPDATE users SET vip_rank = ? WHERE id = ?');
    $stmt->bind_param('si', $newRank, $userId);
    $stmt->execute();
    $stmt->close();
}

$perks = getVipPerks($newRank);
$nextThreshold = getNextRankThreshold($totalWagered);

sendResponse(true, [
    'rank' => $newRank,
    'total_wagered' => $totalWagered,
    'perks' => $perks,
    'next_rank_at' => $nextThreshold,
    'progress' => $nextThreshold ? min(1, $totalWagered / $nextThreshold) : 1
]);
?>

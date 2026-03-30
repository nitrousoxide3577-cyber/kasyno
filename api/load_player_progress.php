<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

$stmt = $conn->prepare('SELECT xp_total, level, selected_currency, missions_data, daily_login_streak, last_daily_claim, vip_rank, total_wagered FROM users WHERE id = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit;
}

$missionsData = $row['missions_data'] ? json_decode($row['missions_data'], true) : null;

echo json_encode([
    'success' => true,
    'data' => [
        'xp_total' => (int)($row['xp_total'] ?? 0),
        'level' => (int)($row['level'] ?? 0),
        'selected_currency' => $row['selected_currency'] ?: 'USD',
        'missions_data' => $missionsData,
        'daily_login_streak' => (int)($row['daily_login_streak'] ?? 0),
        'last_daily_claim' => $row['last_daily_claim'],
        'vip_rank' => $row['vip_rank'] ?? 'Bronze',
        'total_wagered' => (float)($row['total_wagered'] ?? 0)
    ]
]);
?>

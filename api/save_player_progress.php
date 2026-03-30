<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = (int)$_SESSION['user_id'];

$xpTotal = isset($data['xp_total']) ? (int)$data['xp_total'] : 0;
$level = isset($data['level']) ? (int)$data['level'] : 0;
$selectedCurrency = isset($data['selected_currency']) ? $data['selected_currency'] : 'USD';
$missionsData = isset($data['missions_data']) ? json_encode($data['missions_data']) : null;

$stmt = $conn->prepare('UPDATE users SET xp_total = ?, level = ?, selected_currency = ?, missions_data = ? WHERE id = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param('iissi', $xpTotal, $level, $selectedCurrency, $missionsData, $userId);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}
$stmt->close();
?>

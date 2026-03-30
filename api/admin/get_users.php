<?php
require '../config.php';

if (!isAdmin()) {
    sendResponse(false, null, 'Unauthorized', 401);
}

$stmt = $conn->prepare("SELECT id, username, email, balance, role, level, xp_total, created_at FROM users ORDER BY created_at DESC");
if (!$stmt) {
    sendResponse(false, null, 'Database error', 500);
}

$stmt->execute();
$stmt->bind_result($id, $username, $email, $balance, $role, $level, $xpTotal, $createdAt);

$users = [];
while ($stmt->fetch()) {
    $users[] = [
        'id' => (int)$id,
        'username' => $username,
        'email' => $email,
        'balance' => (float)$balance,
        'role' => $role,
        'level' => (int)$level,
        'xp_total' => (int)$xpTotal,
        'created_at' => $createdAt,
    ];
}

$stmt->close();
sendResponse(true, ['users' => $users]);
$conn->close();
